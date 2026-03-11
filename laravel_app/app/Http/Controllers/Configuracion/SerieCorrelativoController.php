<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\SerieCorrelativo;
use App\Models\Sucursal;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SerieCorrelativoController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const DOC_TYPES = [
        'factura' => 'Factura',
        'factura_simplificada' => 'Factura simplificada',
        'nota_credito' => 'Nota de credito',
        'nota_debito' => 'Nota de debito',
        'ticket' => 'Ticket',
    ];

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = SerieCorrelativo::query()
            ->select([
                'series_correlativos.id',
                'series_correlativos.sucursal_id',
                'series_correlativos.terminal',
                'series_correlativos.tipo_documento',
                'series_correlativos.prefijo',
                'series_correlativos.correlativo_actual',
                'series_correlativos.longitud',
                'series_correlativos.activo',
                'series_correlativos.created_at',
                'sucursales.nombre as sucursal_nombre',
                'sucursales.codigo as sucursal_codigo',
            ])
            ->join('sucursales', 'sucursales.id', '=', 'series_correlativos.sucursal_id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('series_correlativos.terminal', 'like', "%{$search}%")
                    ->orWhere('series_correlativos.tipo_documento', 'like', "%{$search}%")
                    ->orWhere('series_correlativos.prefijo', 'like', "%{$search}%")
                    ->orWhere('series_correlativos.correlativo_actual', 'like', "%{$search}%")
                    ->orWhere('sucursales.nombre', 'like', "%{$search}%")
                    ->orWhere('sucursales.codigo', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('series_correlativos.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (object $serie): array {
            $tipoRaw = trim((string) $serie->tipo_documento);
            $tipoLabel = self::DOC_TYPES[$tipoRaw] ?? 'Documento';
            $prefijo = $serie->prefijo !== null ? trim((string) $serie->prefijo) : '';
            $correlativoActual = (int) $serie->correlativo_actual;
            $longitud = (int) $serie->longitud;
            $siguiente = str_pad((string) max(0, $correlativoActual + 1), max(1, $longitud), '0', STR_PAD_LEFT);

            return [
                'id' => (int) $serie->id,
                'sucursal_id' => (int) $serie->sucursal_id,
                'sucursal' => trim((string) $serie->sucursal_nombre),
                'sucursal_codigo' => trim((string) $serie->sucursal_codigo),
                'terminal' => trim((string) $serie->terminal),
                'tipo_documento' => $tipoRaw,
                'tipo_documento_label' => $tipoLabel,
                'prefijo' => $prefijo !== '' ? $prefijo : null,
                'correlativo_actual' => $correlativoActual,
                'correlativo_actual_label' => number_format($correlativoActual, 0, ',', '.'),
                'longitud' => $longitud,
                'siguiente_label' => ($prefijo !== '' ? $prefijo . '-' : '') . $siguiente,
                'activo' => (bool) $serie->activo,
                'estado' => (bool) $serie->activo ? 'Activo' : 'Inactivo',
                'creado_el' => $serie->created_at ? date('d/m/Y H:i', strtotime((string) $serie->created_at)) : null,
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'terminal', 'label' => 'Terminal'],
                ['key' => 'tipo_documento_label', 'label' => 'Documento'],
                ['key' => 'sucursal', 'label' => 'Sucursal'],
                ['key' => 'prefijo', 'label' => 'Prefijo'],
                ['key' => 'correlativo_actual_label', 'label' => 'Correlativo actual'],
                ['key' => 'longitud', 'label' => 'Longitud'],
                ['key' => 'estado', 'label' => 'Estado'],
            ],
            'rows' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'q' => $search,
            ],
            'meta' => [
                'tipo_documento_options' => $this->documentTypeOptions(),
            ],
        ]);
    }

    public function branches(): JsonResponse
    {
        $rows = Sucursal::query()
            ->select(['id', 'codigo', 'nombre', 'activo'])
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get()
            ->map(static function (Sucursal $sucursal): array {
                return [
                    'id' => $sucursal->id,
                    'codigo' => $sucursal->codigo,
                    'nombre' => $sucursal->nombre,
                    'activo' => (bool) $sucursal->activo,
                    'label' => trim(sprintf('%s | %s', (string) $sucursal->codigo, (string) $sucursal->nombre)),
                ];
            })
            ->values();

        return response()->json([
            'rows' => $rows,
            'doc_types' => $this->documentTypeOptions(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'terminal' => [
                'required',
                'string',
                'max:50',
                Rule::unique('series_correlativos', 'terminal')->where(
                    static fn ($query) => $query
                        ->where('sucursal_id', (int) $request->input('sucursal_id'))
                        ->where('tipo_documento', (string) $request->input('tipo_documento'))
                ),
            ],
            'tipo_documento' => ['required', Rule::in(array_keys(self::DOC_TYPES))],
            'prefijo' => ['nullable', 'string', 'max:20'],
            'correlativo_actual' => ['required', 'integer', 'min:0'],
            'longitud' => ['required', 'integer', 'between:1,20'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'sucursal_id.required' => 'La sucursal es obligatoria.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'terminal.required' => 'La terminal es obligatoria.',
            'terminal.unique' => 'Ya existe una serie para esa sucursal, terminal y tipo de documento.',
            'tipo_documento.required' => 'Debes seleccionar un tipo de documento.',
            'tipo_documento.in' => 'El tipo de documento no es valido.',
            'correlativo_actual.required' => 'El correlativo actual es obligatorio.',
            'correlativo_actual.integer' => 'El correlativo actual debe ser un entero.',
            'correlativo_actual.min' => 'El correlativo actual no puede ser negativo.',
            'longitud.required' => 'La longitud es obligatoria.',
            'longitud.integer' => 'La longitud debe ser un entero.',
            'longitud.between' => 'La longitud debe estar entre 1 y 20.',
        ]);

        $serie = SerieCorrelativo::query()->create([
            'sucursal_id' => (int) $payload['sucursal_id'],
            'terminal' => trim((string) $payload['terminal']),
            'tipo_documento' => (string) $payload['tipo_documento'],
            'prefijo' => isset($payload['prefijo']) && trim((string) $payload['prefijo']) !== ''
                ? trim((string) $payload['prefijo'])
                : null,
            'correlativo_actual' => (int) $payload['correlativo_actual'],
            'longitud' => (int) $payload['longitud'],
            'activo' => (bool) ($payload['activo'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Serie creada correctamente.',
            'data' => ['id' => $serie->id],
        ], 201);
    }

    public function update(Request $request, SerieCorrelativo $serieCorrelativo): JsonResponse
    {
        $payload = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'terminal' => [
                'required',
                'string',
                'max:50',
                Rule::unique('series_correlativos', 'terminal')
                    ->where(static fn ($query) => $query
                        ->where('sucursal_id', (int) $request->input('sucursal_id'))
                        ->where('tipo_documento', (string) $request->input('tipo_documento')))
                    ->ignore($serieCorrelativo->id),
            ],
            'tipo_documento' => ['required', Rule::in(array_keys(self::DOC_TYPES))],
            'prefijo' => ['nullable', 'string', 'max:20'],
            'correlativo_actual' => ['required', 'integer', 'min:0'],
            'longitud' => ['required', 'integer', 'between:1,20'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'sucursal_id.required' => 'La sucursal es obligatoria.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'terminal.required' => 'La terminal es obligatoria.',
            'terminal.unique' => 'Ya existe una serie para esa sucursal, terminal y tipo de documento.',
            'tipo_documento.required' => 'Debes seleccionar un tipo de documento.',
            'tipo_documento.in' => 'El tipo de documento no es valido.',
            'correlativo_actual.required' => 'El correlativo actual es obligatorio.',
            'correlativo_actual.integer' => 'El correlativo actual debe ser un entero.',
            'correlativo_actual.min' => 'El correlativo actual no puede ser negativo.',
            'longitud.required' => 'La longitud es obligatoria.',
            'longitud.integer' => 'La longitud debe ser un entero.',
            'longitud.between' => 'La longitud debe estar entre 1 y 20.',
        ]);

        $serieCorrelativo->fill([
            'sucursal_id' => (int) $payload['sucursal_id'],
            'terminal' => trim((string) $payload['terminal']),
            'tipo_documento' => (string) $payload['tipo_documento'],
            'prefijo' => isset($payload['prefijo']) && trim((string) $payload['prefijo']) !== ''
                ? trim((string) $payload['prefijo'])
                : null,
            'correlativo_actual' => (int) $payload['correlativo_actual'],
            'longitud' => (int) $payload['longitud'],
            'activo' => (bool) ($payload['activo'] ?? false),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Serie actualizada correctamente.',
        ]);
    }

    public function destroy(SerieCorrelativo $serieCorrelativo): JsonResponse
    {
        try {
            $serieCorrelativo->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la serie porque tiene documentos asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Serie eliminada correctamente.',
        ]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function documentTypeOptions(): array
    {
        $rows = [];
        foreach (self::DOC_TYPES as $key => $label) {
            $rows[] = ['value' => $key, 'label' => $label];
        }

        return $rows;
    }
}
