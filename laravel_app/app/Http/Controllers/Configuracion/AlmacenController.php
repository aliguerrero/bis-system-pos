<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Almacen;
use App\Models\Sucursal;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlmacenController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = Almacen::query()
            ->select([
                'almacenes.id',
                'almacenes.sucursal_id',
                'almacenes.codigo',
                'almacenes.nombre',
                'almacenes.direccion',
                'almacenes.activo',
                'almacenes.created_at',
                'sucursales.nombre as sucursal_nombre',
                'sucursales.codigo as sucursal_codigo',
            ])
            ->join('sucursales', 'sucursales.id', '=', 'almacenes.sucursal_id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('almacenes.codigo', 'like', "%{$search}%")
                    ->orWhere('almacenes.nombre', 'like', "%{$search}%")
                    ->orWhere('almacenes.direccion', 'like', "%{$search}%")
                    ->orWhere('sucursales.nombre', 'like', "%{$search}%")
                    ->orWhere('sucursales.codigo', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('almacenes.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (object $almacen): array {
            return [
                'id' => (int) $almacen->id,
                'sucursal_id' => (int) $almacen->sucursal_id,
                'sucursal' => trim((string) $almacen->sucursal_nombre),
                'sucursal_codigo' => trim((string) $almacen->sucursal_codigo),
                'codigo' => trim((string) $almacen->codigo),
                'nombre' => trim((string) $almacen->nombre),
                'direccion' => $almacen->direccion !== null ? trim((string) $almacen->direccion) : null,
                'activo' => (bool) $almacen->activo,
                'estado' => (bool) $almacen->activo ? 'Activo' : 'Inactivo',
                'creado_el' => $almacen->created_at ? date('d/m/Y H:i', strtotime((string) $almacen->created_at)) : null,
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'codigo', 'label' => 'Codigo'],
                ['key' => 'nombre', 'label' => 'Almacen'],
                ['key' => 'sucursal', 'label' => 'Sucursal'],
                ['key' => 'direccion', 'label' => 'Direccion'],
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
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'codigo' => ['required', 'string', 'max:50', Rule::unique('almacenes', 'codigo')],
            'nombre' => ['required', 'string', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'sucursal_id.required' => 'La sucursal es obligatoria.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'codigo.required' => 'El codigo es obligatorio.',
            'codigo.unique' => 'Ya existe un almacen con ese codigo.',
            'nombre.required' => 'El nombre del almacen es obligatorio.',
        ]);

        $almacen = Almacen::query()->create([
            'sucursal_id' => (int) $payload['sucursal_id'],
            'codigo' => trim((string) $payload['codigo']),
            'nombre' => trim((string) $payload['nombre']),
            'direccion' => isset($payload['direccion']) ? trim((string) $payload['direccion']) : null,
            'activo' => (bool) ($payload['activo'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Almacen creado correctamente.',
            'data' => ['id' => $almacen->id],
        ], 201);
    }

    public function update(Request $request, Almacen $almacen): JsonResponse
    {
        $payload = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('almacenes', 'codigo')->ignore($almacen->id),
            ],
            'nombre' => ['required', 'string', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'sucursal_id.required' => 'La sucursal es obligatoria.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'codigo.required' => 'El codigo es obligatorio.',
            'codigo.unique' => 'Ya existe un almacen con ese codigo.',
            'nombre.required' => 'El nombre del almacen es obligatorio.',
        ]);

        $almacen->fill([
            'sucursal_id' => (int) $payload['sucursal_id'],
            'codigo' => trim((string) $payload['codigo']),
            'nombre' => trim((string) $payload['nombre']),
            'direccion' => isset($payload['direccion']) ? trim((string) $payload['direccion']) : null,
            'activo' => (bool) ($payload['activo'] ?? false),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Almacen actualizado correctamente.',
        ]);
    }

    public function destroy(Almacen $almacen): JsonResponse
    {
        try {
            $almacen->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar el almacen porque tiene movimientos asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Almacen eliminado correctamente.',
        ]);
    }
}

