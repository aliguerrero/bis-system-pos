<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\ProductoCategoria;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductoCategoriaController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = ProductoCategoria::query()->select([
            'id',
            'nombre',
            'descripcion',
            'activo',
            'created_at',
        ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('nombre', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (ProductoCategoria $categoria): array {
            return [
                'id' => (int) $categoria->id,
                'nombre' => trim((string) $categoria->nombre),
                'descripcion' => $categoria->descripcion !== null && trim((string) $categoria->descripcion) !== ''
                    ? trim((string) $categoria->descripcion)
                    : null,
                'activo' => (bool) $categoria->activo,
                'estado' => (bool) $categoria->activo ? 'Activa' : 'Inactiva',
                'creado_el' => optional($categoria->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'nombre', 'label' => 'Categoria'],
                ['key' => 'descripcion', 'label' => 'Descripcion'],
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
        $payload = $request->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('producto_categorias', 'nombre')],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la categoria es obligatorio.',
            'nombre.unique' => 'Ya existe una categoria con ese nombre.',
            'descripcion.max' => 'La descripcion no puede superar 255 caracteres.',
        ]);

        $categoria = ProductoCategoria::query()->create([
            'nombre' => trim((string) $payload['nombre']),
            'descripcion' => isset($payload['descripcion']) && trim((string) $payload['descripcion']) !== ''
                ? trim((string) $payload['descripcion'])
                : null,
            'activo' => (bool) ($payload['activo'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Categoria creada correctamente.',
            'data' => ['id' => $categoria->id],
        ], 201);
    }

    public function update(Request $request, ProductoCategoria $productoCategoria): JsonResponse
    {
        $payload = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('producto_categorias', 'nombre')->ignore($productoCategoria->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la categoria es obligatorio.',
            'nombre.unique' => 'Ya existe una categoria con ese nombre.',
            'descripcion.max' => 'La descripcion no puede superar 255 caracteres.',
        ]);

        $productoCategoria->fill([
            'nombre' => trim((string) $payload['nombre']),
            'descripcion' => isset($payload['descripcion']) && trim((string) $payload['descripcion']) !== ''
                ? trim((string) $payload['descripcion'])
                : null,
            'activo' => (bool) ($payload['activo'] ?? false),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Categoria actualizada correctamente.',
        ]);
    }

    public function destroy(ProductoCategoria $productoCategoria): JsonResponse
    {
        try {
            $productoCategoria->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la categoria porque tiene productos asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Categoria eliminada correctamente.',
        ]);
    }
}
