<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\ListaPrecio;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListaPrecioController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));

        $query = ListaPrecio::query()->select([
            'id',
            'nombre',
            'moneda',
            'descripcion',
            'activo',
            'created_at',
        ])->selectSub(function ($builder): void {
            $builder
                ->from('lista_precios_items')
                ->selectRaw('COUNT(*)')
                ->whereColumn('lista_precios_items.lista_id', 'listas_precios.id');
        }, 'items_total');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('nombre', 'like', "%{$search}%")
                    ->orWhere('moneda', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (ListaPrecio $lista): array {
            $totalItems = (int) ($lista->items_total ?? 0);

            return [
                'id' => (int) $lista->id,
                'nombre' => trim((string) $lista->nombre),
                'moneda' => strtoupper(trim((string) $lista->moneda)),
                'descripcion' => $lista->descripcion !== null && trim((string) $lista->descripcion) !== ''
                    ? trim((string) $lista->descripcion)
                    : null,
                'items_total' => $totalItems,
                'items_label' => $totalItems === 1 ? '1 producto' : sprintf('%d productos', $totalItems),
                'activo' => (bool) $lista->activo,
                'estado' => (bool) $lista->activo ? 'Activa' : 'Inactiva',
                'creado_el' => optional($lista->created_at)->format('d/m/Y H:i'),
            ];
        })->values();

        return response()->json([
            'columns' => [
                ['key' => 'nombre', 'label' => 'Lista de precios'],
                ['key' => 'moneda', 'label' => 'Moneda'],
                ['key' => 'items_label', 'label' => 'Productos'],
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
        $payload = $this->validatePayload($request);

        $lista = ListaPrecio::query()->create([
            'nombre' => trim((string) $payload['nombre']),
            'moneda' => strtoupper(trim((string) $payload['moneda'])),
            'descripcion' => isset($payload['descripcion']) && trim((string) $payload['descripcion']) !== ''
                ? trim((string) $payload['descripcion'])
                : null,
            'activo' => (bool) ($payload['activo'] ?? true),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Lista de precios creada correctamente.',
            'data' => ['id' => $lista->id],
        ], 201);
    }

    public function update(Request $request, ListaPrecio $listaPrecio): JsonResponse
    {
        $payload = $this->validatePayload($request, $listaPrecio);

        $listaPrecio->fill([
            'nombre' => trim((string) $payload['nombre']),
            'moneda' => strtoupper(trim((string) $payload['moneda'])),
            'descripcion' => isset($payload['descripcion']) && trim((string) $payload['descripcion']) !== ''
                ? trim((string) $payload['descripcion'])
                : null,
            'activo' => (bool) ($payload['activo'] ?? false),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Lista de precios actualizada correctamente.',
        ]);
    }

    public function destroy(ListaPrecio $listaPrecio): JsonResponse
    {
        try {
            $listaPrecio->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar la lista de precios porque tiene registros asociados.',
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Lista de precios eliminada correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?ListaPrecio $current = null): array
    {
        $uniqueNameByCurrency = Rule::unique('listas_precios', 'nombre')
            ->where(static function ($query) use ($request): void {
                $query->where('moneda', strtoupper(trim((string) $request->input('moneda'))));
            });

        if ($current !== null) {
            $uniqueNameByCurrency = $uniqueNameByCurrency->ignore($current->id);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:120', $uniqueNameByCurrency],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre de la lista de precios es obligatorio.',
            'nombre.unique' => 'Ya existe una lista de precios con ese nombre en la misma moneda.',
            'moneda.required' => 'La moneda es obligatoria.',
            'moneda.regex' => 'El codigo de moneda tiene formato invalido.',
            'descripcion.max' => 'La descripcion no puede superar 1000 caracteres.',
        ]);
    }
}
