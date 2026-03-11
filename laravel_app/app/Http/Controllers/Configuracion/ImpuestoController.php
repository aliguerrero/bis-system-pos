<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Impuesto;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ImpuestoController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = Impuesto::query()->select([
            'id',
            'nombre',
            'tipo',
            'porcentaje',
            'activo',
            'created_at',
        ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('nombre', 'like', "%{$search}%")
                    ->orWhere('tipo', 'like', "%{$search}%")
                    ->orWhere('porcentaje', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (Impuesto $impuesto): array {
            $tipoRaw = trim((string) $impuesto->tipo);
            $tipo = match ($tipoRaw) {
                'iva' => 'IVA',
                'exento' => 'Exento',
                default => 'Otro',
            };

            return [
                'id' => $impuesto->id,
                'nombre' => trim((string) $impuesto->nombre),
                'tipo' => $tipoRaw,
                'tipo_label' => $tipo,
                'porcentaje' => number_format((float) $impuesto->porcentaje, 2, '.', ''),
                'porcentaje_label' => number_format((float) $impuesto->porcentaje, 2, ',', '.') . ' %',
                'estado' => $impuesto->activo ? 'Activo' : 'Inactivo',
                'activo' => (bool) $impuesto->activo,
                'creado_el' => optional($impuesto->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'nombre', 'label' => 'Impuesto'],
                ['key' => 'tipo_label', 'label' => 'Tipo'],
                ['key' => 'porcentaje_label', 'label' => 'Tasa'],
                ['key' => 'estado', 'label' => 'Estado'],
                ['key' => 'creado_el', 'label' => 'Creado el'],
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
        $payload = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('impuestos', 'nombre')->where(
                    static fn ($query) => $query->where('tipo', (string) $request->input('tipo'))
                ),
            ],
            'tipo' => ['required', Rule::in(['iva', 'exento', 'otro'])],
            'porcentaje' => ['required', 'numeric', 'between:0,999.99'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre del impuesto es obligatorio.',
            'nombre.unique' => 'Ya existe un impuesto con ese nombre y tipo.',
            'tipo.required' => 'Debes seleccionar un tipo de impuesto.',
            'tipo.in' => 'El tipo seleccionado no es valido.',
            'porcentaje.required' => 'La tasa es obligatoria.',
            'porcentaje.numeric' => 'La tasa debe ser numerica.',
            'porcentaje.between' => 'La tasa debe estar entre 0 y 999.99.',
        ]);

        $porcentaje = (float) $payload['porcentaje'];
        if ((string) $payload['tipo'] === 'exento') {
            $porcentaje = 0.00;
        }

        $impuesto = Impuesto::query()->create([
            'nombre' => trim((string) $payload['nombre']),
            'tipo' => (string) $payload['tipo'],
            'porcentaje' => $porcentaje,
            'activo' => (bool) ($payload['activo'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Impuesto creado correctamente.',
            'data' => ['id' => $impuesto->id],
        ], 201);
    }

    public function update(Request $request, Impuesto $impuesto): JsonResponse
    {
        $payload = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('impuestos', 'nombre')
                    ->where(static fn ($query) => $query->where('tipo', (string) $request->input('tipo')))
                    ->ignore($impuesto->id),
            ],
            'tipo' => ['required', Rule::in(['iva', 'exento', 'otro'])],
            'porcentaje' => ['required', 'numeric', 'between:0,999.99'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre del impuesto es obligatorio.',
            'nombre.unique' => 'Ya existe un impuesto con ese nombre y tipo.',
            'tipo.required' => 'Debes seleccionar un tipo de impuesto.',
            'tipo.in' => 'El tipo seleccionado no es valido.',
            'porcentaje.required' => 'La tasa es obligatoria.',
            'porcentaje.numeric' => 'La tasa debe ser numerica.',
            'porcentaje.between' => 'La tasa debe estar entre 0 y 999.99.',
        ]);

        $porcentaje = (float) $payload['porcentaje'];
        if ((string) $payload['tipo'] === 'exento') {
            $porcentaje = 0.00;
        }

        $impuesto->fill([
            'nombre' => trim((string) $payload['nombre']),
            'tipo' => (string) $payload['tipo'],
            'porcentaje' => $porcentaje,
            'activo' => (bool) ($payload['activo'] ?? false),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Impuesto actualizado correctamente.',
        ]);
    }

    public function destroy(Impuesto $impuesto): JsonResponse
    {
        try {
            $impuesto->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar el impuesto porque tiene registros asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Impuesto eliminado correctamente.',
        ]);
    }
}

