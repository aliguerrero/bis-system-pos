<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Sucursal;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class SucursalController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('config.maestras.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = Sucursal::query()->select([
            'id',
            'codigo',
            'nombre',
            'direccion',
            'activo',
            'created_at',
        ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('codigo', 'like', "%{$search}%")
                    ->orWhere('nombre', 'like', "%{$search}%")
                    ->orWhere('direccion', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (Sucursal $sucursal): array {
            return [
                'id' => $sucursal->id,
                'codigo' => $sucursal->codigo,
                'nombre' => $sucursal->nombre,
                'direccion' => $sucursal->direccion,
                'estado' => $sucursal->activo ? 'Activa' : 'Inactiva',
                'activo' => $sucursal->activo,
                'creada_el' => optional($sucursal->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'codigo', 'label' => 'Codigo'],
                ['key' => 'nombre', 'label' => 'Sucursal'],
                ['key' => 'direccion', 'label' => 'Direccion'],
                ['key' => 'estado', 'label' => 'Estado'],
                ['key' => 'creada_el', 'label' => 'Creada el'],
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
            'codigo' => ['required', 'string', 'max:20', Rule::unique('sucursales', 'codigo')],
            'nombre' => ['required', 'string', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'codigo.required' => 'El codigo es obligatorio.',
            'codigo.unique' => 'Ya existe una sucursal con ese codigo.',
            'nombre.required' => 'El nombre es obligatorio.',
        ]);

        $sucursal = Sucursal::query()->create([
            'codigo' => trim((string) $payload['codigo']),
            'nombre' => trim((string) $payload['nombre']),
            'direccion' => isset($payload['direccion']) ? trim((string) $payload['direccion']) : null,
            'activo' => (bool) ($payload['activo'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Sucursal creada correctamente.',
            'data' => ['id' => $sucursal->id],
        ], 201);
    }

    public function update(Request $request, Sucursal $sucursal): JsonResponse
    {
        $payload = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:20',
                Rule::unique('sucursales', 'codigo')->ignore($sucursal->id),
            ],
            'nombre' => ['required', 'string', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'codigo.required' => 'El codigo es obligatorio.',
            'codigo.unique' => 'Ya existe una sucursal con ese codigo.',
            'nombre.required' => 'El nombre es obligatorio.',
        ]);

        $sucursal->fill([
            'codigo' => trim((string) $payload['codigo']),
            'nombre' => trim((string) $payload['nombre']),
            'direccion' => isset($payload['direccion']) ? trim((string) $payload['direccion']) : null,
            'activo' => (bool) ($payload['activo'] ?? false),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Sucursal actualizada correctamente.',
        ]);
    }

    public function destroy(Sucursal $sucursal): JsonResponse
    {
        try {
            $sucursal->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la sucursal porque tiene registros asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Sucursal eliminada correctamente.',
        ]);
    }
}
