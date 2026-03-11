<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\IgtfRegla;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IgtfReglaController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = IgtfRegla::query()->select([
            'id',
            'nombre',
            'porcentaje',
            'moneda',
            'descripcion',
            'vigencia_inicio',
            'vigencia_fin',
            'activo',
            'created_at',
        ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('nombre', 'like', "%{$search}%")
                    ->orWhere('moneda', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%")
                    ->orWhere('porcentaje', 'like', "%{$search}%")
                    ->orWhere('vigencia_inicio', 'like', "%{$search}%")
                    ->orWhere('vigencia_fin', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('vigencia_inicio')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (IgtfRegla $regla): array {
            $inicioIso = optional($regla->vigencia_inicio)->format('Y-m-d');
            $finIso = optional($regla->vigencia_fin)->format('Y-m-d');
            $inicioLabel = optional($regla->vigencia_inicio)->format('d/m/Y');
            $finLabel = optional($regla->vigencia_fin)->format('d/m/Y');

            return [
                'id' => (int) $regla->id,
                'nombre' => trim((string) $regla->nombre),
                'porcentaje' => number_format((float) $regla->porcentaje, 2, '.', ''),
                'porcentaje_label' => number_format((float) $regla->porcentaje, 2, ',', '.') . ' %',
                'moneda' => strtoupper(trim((string) $regla->moneda)),
                'descripcion' => $regla->descripcion !== null ? trim((string) $regla->descripcion) : null,
                'vigencia_inicio' => $inicioIso,
                'vigencia_fin' => $finIso,
                'vigencia_inicio_label' => $inicioLabel,
                'vigencia_fin_label' => $finLabel,
                'vigencia_label' => $inicioLabel
                    ? $inicioLabel . ($finLabel ? " al {$finLabel}" : ' en adelante')
                    : '-',
                'estado' => $regla->activo ? 'Activa' : 'Inactiva',
                'activo' => (bool) $regla->activo,
                'creado_el' => optional($regla->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'nombre', 'label' => 'Regla'],
                ['key' => 'porcentaje_label', 'label' => 'Tasa'],
                ['key' => 'moneda', 'label' => 'Moneda'],
                ['key' => 'vigencia_label', 'label' => 'Vigencia'],
                ['key' => 'estado', 'label' => 'Estado'],
                ['key' => 'creado_el', 'label' => 'Creada el'],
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
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $moneda = $this->normalizeCurrency((string) $request->input('moneda', ''));

        $payload = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('igtf_reglas', 'nombre')->where(
                    static fn ($query) => $query
                        ->whereRaw('UPPER(TRIM(moneda)) = ?', [$moneda])
                        ->whereDate('vigencia_inicio', (string) $request->input('vigencia_inicio'))
                ),
            ],
            'porcentaje' => ['required', 'numeric', 'between:0,100'],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'vigencia_inicio' => ['required', 'date'],
            'vigencia_fin' => ['nullable', 'date', 'after_or_equal:vigencia_inicio'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la regla es obligatorio.',
            'nombre.unique' => 'Ya existe una regla con ese nombre, moneda y fecha de inicio.',
            'porcentaje.required' => 'La tasa IGTF es obligatoria.',
            'porcentaje.numeric' => 'La tasa IGTF debe ser numerica.',
            'porcentaje.between' => 'La tasa IGTF debe estar entre 0 y 100.',
            'moneda.required' => 'La moneda es obligatoria.',
            'moneda.regex' => 'La moneda solo puede contener letras, numeros, punto, guion o guion bajo.',
            'vigencia_inicio.required' => 'La fecha de inicio es obligatoria.',
            'vigencia_fin.after_or_equal' => 'La fecha fin no puede ser menor a la fecha inicio.',
        ]);

        $activo = (bool) ($payload['activo'] ?? true);
        $inicio = (string) $payload['vigencia_inicio'];
        $fin = isset($payload['vigencia_fin']) && $payload['vigencia_fin'] !== ''
            ? (string) $payload['vigencia_fin']
            : null;

        if ($activo && $this->hasActiveOverlap($moneda, $inicio, $fin)) {
            return response()->json([
                'message' => 'Ya existe una regla IGTF activa que se solapa en ese periodo para la misma moneda.',
                'errors' => [
                    'vigencia_inicio' => ['Ya existe una regla IGTF activa que se solapa en ese periodo para la misma moneda.'],
                ],
            ], 422);
        }

        $regla = IgtfRegla::query()->create([
            'nombre' => trim((string) $payload['nombre']),
            'porcentaje' => (float) $payload['porcentaje'],
            'moneda' => $moneda,
            'descripcion' => isset($payload['descripcion']) ? trim((string) $payload['descripcion']) : null,
            'vigencia_inicio' => $inicio,
            'vigencia_fin' => $fin,
            'activo' => $activo,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Regla IGTF creada correctamente.',
            'data' => ['id' => $regla->id],
        ], 201);
    }

    public function update(Request $request, IgtfRegla $igtfRegla): JsonResponse
    {
        $moneda = $this->normalizeCurrency((string) $request->input('moneda', ''));

        $payload = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('igtf_reglas', 'nombre')
                    ->where(static fn ($query) => $query
                        ->whereRaw('UPPER(TRIM(moneda)) = ?', [$moneda])
                        ->whereDate('vigencia_inicio', (string) $request->input('vigencia_inicio')))
                    ->ignore($igtfRegla->id),
            ],
            'porcentaje' => ['required', 'numeric', 'between:0,100'],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'vigencia_inicio' => ['required', 'date'],
            'vigencia_fin' => ['nullable', 'date', 'after_or_equal:vigencia_inicio'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la regla es obligatorio.',
            'nombre.unique' => 'Ya existe una regla con ese nombre, moneda y fecha de inicio.',
            'porcentaje.required' => 'La tasa IGTF es obligatoria.',
            'porcentaje.numeric' => 'La tasa IGTF debe ser numerica.',
            'porcentaje.between' => 'La tasa IGTF debe estar entre 0 y 100.',
            'moneda.required' => 'La moneda es obligatoria.',
            'moneda.regex' => 'La moneda solo puede contener letras, numeros, punto, guion o guion bajo.',
            'vigencia_inicio.required' => 'La fecha de inicio es obligatoria.',
            'vigencia_fin.after_or_equal' => 'La fecha fin no puede ser menor a la fecha inicio.',
        ]);

        $activo = (bool) ($payload['activo'] ?? false);
        $inicio = (string) $payload['vigencia_inicio'];
        $fin = isset($payload['vigencia_fin']) && $payload['vigencia_fin'] !== ''
            ? (string) $payload['vigencia_fin']
            : null;

        if ($activo && $this->hasActiveOverlap($moneda, $inicio, $fin, (int) $igtfRegla->id)) {
            return response()->json([
                'message' => 'Ya existe una regla IGTF activa que se solapa en ese periodo para la misma moneda.',
                'errors' => [
                    'vigencia_inicio' => ['Ya existe una regla IGTF activa que se solapa en ese periodo para la misma moneda.'],
                ],
            ], 422);
        }

        $igtfRegla->fill([
            'nombre' => trim((string) $payload['nombre']),
            'porcentaje' => (float) $payload['porcentaje'],
            'moneda' => $moneda,
            'descripcion' => isset($payload['descripcion']) ? trim((string) $payload['descripcion']) : null,
            'vigencia_inicio' => $inicio,
            'vigencia_fin' => $fin,
            'activo' => $activo,
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Regla IGTF actualizada correctamente.',
        ]);
    }

    public function destroy(IgtfRegla $igtfRegla): JsonResponse
    {
        try {
            $igtfRegla->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la regla IGTF porque tiene movimientos asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Regla IGTF eliminada correctamente.',
        ]);
    }

    private function normalizeCurrency(string $value): string
    {
        $normalized = strtoupper(trim($value));

        return $normalized !== '' ? $normalized : 'VES';
    }

    private function hasActiveOverlap(string $moneda, string $inicio, ?string $fin, ?int $ignoreId = null): bool
    {
        $query = IgtfRegla::query()
            ->where('activo', 1)
            ->whereRaw('UPPER(TRIM(moneda)) = ?', [strtoupper(trim($moneda))]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($fin !== null && $fin !== '') {
            $query->whereDate('vigencia_inicio', '<=', $fin);
        }

        $query->where(static function ($builder) use ($inicio): void {
            $builder
                ->whereNull('vigencia_fin')
                ->orWhereDate('vigencia_fin', '>=', $inicio);
        });

        return $query->exists();
    }
}
