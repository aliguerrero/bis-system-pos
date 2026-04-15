<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    public function index(): View
    {
        return view('inventario.proveedores.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('proveedores as p');

        if (Schema::hasTable('producto_proveedores')) {
            $summary = DB::table('producto_proveedores')
                ->selectRaw('proveedor_id')
                ->selectRaw('COUNT(DISTINCT producto_id) as productos_total')
                ->selectRaw('SUM(CASE WHEN es_principal = 1 THEN 1 ELSE 0 END) as principales_total')
                ->groupBy('proveedor_id');

            $query->leftJoinSub($summary, 'pp', static function ($join): void {
                $join->on('pp.proveedor_id', '=', 'p.id');
            });
        }

        $query->select([
            'p.id',
            'p.rif',
            'p.razon_social',
            'p.email',
            'p.telefono',
            'p.direccion',
            'p.categoria',
            'p.activo',
            'p.created_at',
            'p.updated_at',
        ]);

        if (Schema::hasTable('producto_proveedores')) {
            $query
                ->selectRaw('COALESCE(pp.productos_total, 0) as productos_total')
                ->selectRaw('COALESCE(pp.principales_total, 0) as principales_total');
        } else {
            $query
                ->selectRaw('0 as productos_total')
                ->selectRaw('0 as principales_total');
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('p.rif', 'like', "%{$search}%")
                    ->orWhere('p.razon_social', 'like', "%{$search}%")
                    ->orWhere('p.email', 'like', "%{$search}%")
                    ->orWhere('p.telefono', 'like', "%{$search}%")
                    ->orWhere('p.categoria', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('p.activo')
            ->orderBy('p.razon_social')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (object $row): array {
            $activo = (bool) $row->activo;
            $email = trim((string) ($row->email ?? ''));
            $telefono = trim((string) ($row->telefono ?? ''));
            $direccion = trim((string) ($row->direccion ?? ''));
            $categoria = trim((string) ($row->categoria ?? ''));

            return [
                'id' => (int) $row->id,
                'rif' => trim((string) $row->rif),
                'razon_social' => trim((string) $row->razon_social),
                'email' => $email !== '' ? $email : null,
                'telefono' => $telefono !== '' ? $telefono : null,
                'direccion' => $direccion !== '' ? $direccion : null,
                'categoria' => $categoria !== '' ? $categoria : null,
                'activo' => $activo,
                'estado' => $activo ? 'Activo' : 'Inactivo',
                'estado_badge' => $activo ? 'is-success' : 'is-danger',
                'productos_total' => (int) ($row->productos_total ?? 0),
                'principales_total' => (int) ($row->principales_total ?? 0),
                'creado_el' => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
                'actualizado_el' => $row->updated_at ? date('d/m/Y H:i', strtotime((string) $row->updated_at)) : null,
            ];
        })->values();

        return response()->json([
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
            'summary' => [
                'total_proveedores' => (int) DB::table('proveedores')->count('id'),
                'total_productos' => Schema::hasTable('producto_proveedores')
                    ? (int) DB::table('producto_proveedores')->distinct()->count('producto_id')
                    : 0,
            ],
        ]);
    }

    public function options(): JsonResponse
    {
        $categorias = DB::table('proveedores')
            ->whereNotNull('categoria')
            ->whereRaw("TRIM(categoria) <> ''")
            ->orderBy('categoria')
            ->pluck('categoria')
            ->map(static fn ($value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values();

        return response()->json([
            'categorias' => $categorias,
        ]);
    }

    public function products(Proveedor $proveedor): JsonResponse
    {
        if (!Schema::hasTable('producto_proveedores')) {
            return response()->json([
                'ok' => true,
                'proveedor' => [
                    'id' => (int) $proveedor->id,
                    'rif' => trim((string) $proveedor->rif),
                    'razon_social' => trim((string) $proveedor->razon_social),
                    'activo' => (bool) $proveedor->activo,
                    'estado' => (bool) $proveedor->activo ? 'Activo' : 'Inactivo',
                    'productos_total' => 0,
                ],
                'rows' => [],
            ]);
        }

        $rows = DB::table('producto_proveedores as pp')
            ->join('productos as p', 'p.id', '=', 'pp.producto_id')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->where('pp.proveedor_id', '=', (int) $proveedor->id)
            ->orderByDesc('pp.es_principal')
            ->orderByDesc('pp.activo')
            ->orderBy('p.nombre')
            ->get([
                'pp.producto_id',
                'pp.codigo_proveedor',
                'pp.costo_referencia',
                'pp.moneda as proveedor_moneda',
                'pp.plazo_entrega_dias',
                'pp.es_principal',
                'pp.activo as proveedor_activo',
                'p.sku',
                'p.nombre',
                'p.unidad',
                'p.moneda as producto_moneda',
                'p.precio_base',
                'p.activo as producto_activo',
                'c.nombre as categoria_nombre',
            ])
            ->map(function (object $row): array {
                $precioProveedor = round((float) ($row->costo_referencia ?? 0), 2);
                $monedaProveedor = $this->normalizeCurrency($row->proveedor_moneda ?? 'USD', 'USD');
                $tasaProveedorVes = $this->resolveRateToVes($monedaProveedor);
                $precioProveedorVes = null;
                if ($monedaProveedor === 'VES') {
                    $precioProveedorVes = round($precioProveedor, 2);
                    $tasaProveedorVes = 1.0;
                } elseif ($tasaProveedorVes !== null && $tasaProveedorVes > 0) {
                    $precioProveedorVes = round($precioProveedor * $tasaProveedorVes, 2);
                }

                $precioVenta = round((float) ($row->precio_base ?? 0), 2);
                $monedaVenta = $this->normalizeCurrency($row->producto_moneda ?? 'VES', 'VES');
                $tasaVentaVes = $this->resolveRateToVes($monedaVenta);
                $precioVentaVes = null;
                if ($monedaVenta === 'VES') {
                    $precioVentaVes = round($precioVenta, 2);
                    $tasaVentaVes = 1.0;
                } elseif ($tasaVentaVes !== null && $tasaVentaVes > 0) {
                    $precioVentaVes = round($precioVenta * $tasaVentaVes, 2);
                }

                $productoActivo = (bool) ($row->producto_activo ?? false);
                $relacionActiva = (bool) ($row->proveedor_activo ?? false);
                $estado = 'No disponible';
                $estadoBadge = 'is-danger';
                if ($productoActivo && $relacionActiva) {
                    $estado = 'Disponible';
                    $estadoBadge = 'is-success';
                } elseif ($productoActivo || $relacionActiva) {
                    $estado = 'Parcial';
                    $estadoBadge = 'is-warning';
                }

                return [
                    'producto_id' => (int) $row->producto_id,
                    'sku' => trim((string) $row->sku),
                    'nombre' => trim((string) $row->nombre),
                    'unidad' => $row->unidad !== null && trim((string) $row->unidad) !== ''
                        ? trim((string) $row->unidad)
                        : null,
                    'categoria' => $row->categoria_nombre !== null && trim((string) $row->categoria_nombre) !== ''
                        ? trim((string) $row->categoria_nombre)
                        : null,
                    'codigo_proveedor' => $row->codigo_proveedor !== null && trim((string) $row->codigo_proveedor) !== ''
                        ? trim((string) $row->codigo_proveedor)
                        : null,
                    'plazo_entrega_dias' => $row->plazo_entrega_dias !== null ? (int) $row->plazo_entrega_dias : null,
                    'es_principal' => (bool) $row->es_principal,
                    'producto_activo' => $productoActivo,
                    'relacion_activa' => $relacionActiva,
                    'estado' => $estado,
                    'estado_badge' => $estadoBadge,
                    'precio_proveedor' => number_format($precioProveedor, 2, '.', ''),
                    'precio_proveedor_label' => number_format($precioProveedor, 2, ',', '.'),
                    'moneda_proveedor' => $monedaProveedor,
                    'tasa_proveedor_ves' => $tasaProveedorVes !== null ? number_format($tasaProveedorVes, 2, '.', '') : null,
                    'tasa_proveedor_ves_label' => $tasaProveedorVes !== null ? number_format($tasaProveedorVes, 2, ',', '.') : null,
                    'precio_proveedor_ves' => $precioProveedorVes !== null ? number_format($precioProveedorVes, 2, '.', '') : null,
                    'precio_proveedor_ves_label' => $precioProveedorVes !== null ? number_format($precioProveedorVes, 2, ',', '.') : 'N/D',
                    'precio_venta' => number_format($precioVenta, 2, '.', ''),
                    'precio_venta_label' => number_format($precioVenta, 2, ',', '.'),
                    'moneda_venta' => $monedaVenta,
                    'tasa_venta_ves' => $tasaVentaVes !== null ? number_format($tasaVentaVes, 2, '.', '') : null,
                    'tasa_venta_ves_label' => $tasaVentaVes !== null ? number_format($tasaVentaVes, 2, ',', '.') : null,
                    'precio_venta_ves' => $precioVentaVes !== null ? number_format($precioVentaVes, 2, '.', '') : null,
                    'precio_venta_ves_label' => $precioVentaVes !== null ? number_format($precioVentaVes, 2, ',', '.') : 'N/D',
                ];
            })
            ->values();

        return response()->json([
            'ok' => true,
            'proveedor' => [
                'id' => (int) $proveedor->id,
                'rif' => trim((string) $proveedor->rif),
                'razon_social' => trim((string) $proveedor->razon_social),
                'email' => $proveedor->email !== null ? trim((string) $proveedor->email) : null,
                'telefono' => $proveedor->telefono !== null ? trim((string) $proveedor->telefono) : null,
                'activo' => (bool) $proveedor->activo,
                'estado' => (bool) $proveedor->activo ? 'Activo' : 'Inactivo',
                'productos_total' => $rows->count(),
            ],
            'rows' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);

        try {
            $id = (int) DB::table('proveedores')->insertGetId([
                'rif' => $payload['rif'],
                'razon_social' => $payload['razon_social'],
                'email' => $payload['email'],
                'telefono' => $payload['telefono'],
                'direccion' => $payload['direccion'],
                'categoria' => $payload['categoria'],
                'activo' => $payload['activo'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo crear el proveedor.'),
            ], 409);
        }

        $after = $this->snapshotProveedor($id);
        $this->writeAudit($request, 'insert', $id, null, $after, 'Creacion de proveedor.');

        return response()->json([
            'ok' => true,
            'message' => 'Proveedor registrado correctamente.',
            'data' => ['id' => $id],
        ], 201);
    }

    public function update(Request $request, Proveedor $proveedor): JsonResponse
    {
        $id = (int) $proveedor->id;
        $before = $this->snapshotProveedor($id);
        $payload = $this->validatePayload($request, $proveedor);

        try {
            DB::table('proveedores')
                ->where('id', '=', $id)
                ->update([
                    'rif' => $payload['rif'],
                    'razon_social' => $payload['razon_social'],
                    'email' => $payload['email'],
                    'telefono' => $payload['telefono'],
                    'direccion' => $payload['direccion'],
                    'categoria' => $payload['categoria'],
                    'activo' => $payload['activo'],
                    'updated_at' => now(),
                ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el proveedor.'),
            ], 409);
        }

        $after = $this->snapshotProveedor($id);
        $this->writeAudit($request, 'update', $id, $before, $after, 'Actualizacion de proveedor.');

        return response()->json([
            'ok' => true,
            'message' => 'Proveedor actualizado correctamente.',
        ]);
    }

    public function destroy(Request $request, Proveedor $proveedor): JsonResponse
    {
        $id = (int) $proveedor->id;
        $before = $this->snapshotProveedor($id);

        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El proveedor seleccionado no existe.',
            ], 404);
        }

        $blockingRelations = $this->resolveBlockingDeleteRelations($id);
        if ($blockingRelations !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede eliminar porque el proveedor tiene relaciones activas que afectarian la integridad de los datos.',
                'relations' => $blockingRelations,
                'can_deactivate' => (bool) $proveedor->activo,
            ], 409);
        }

        try {
            DB::table('proveedores')->where('id', '=', $id)->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar el proveedor.'),
                'can_deactivate' => (bool) $proveedor->activo,
            ], 409);
        }

        $this->writeAudit($request, 'delete', $id, $before, null, 'Eliminacion de proveedor.');

        return response()->json([
            'ok' => true,
            'message' => 'Proveedor eliminado correctamente.',
        ]);
    }

    public function deactivate(Request $request, Proveedor $proveedor): JsonResponse
    {
        if (! $proveedor->activo) {
            return response()->json([
                'ok' => true,
                'message' => 'El proveedor ya estaba desactivado.',
            ]);
        }

        $id = (int) $proveedor->id;
        $before = $this->snapshotProveedor($id);

        try {
            DB::beginTransaction();

            $proveedor->forceFill([
                'activo' => false,
            ])->save();

            $this->writeAudit(
                $request,
                'update',
                $id,
                $before,
                $this->snapshotProveedor($id),
                'Desactivacion de proveedor por bloqueo de eliminacion.'
            );

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo desactivar el proveedor en este momento.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Proveedor desactivado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?Proveedor $current = null): array
    {
        $rules = [
            'rif' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9\\-\\.]+$/',
                Rule::unique('proveedores', 'rif')->ignore($current?->id),
            ],
            'razon_social' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'string', 'max:150', 'email:rfc'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:120'],
            'activo' => ['nullable', 'boolean'],
        ];

        $messages = [
            'rif.required' => 'El RIF es obligatorio.',
            'rif.max' => 'El RIF no puede superar 20 caracteres.',
            'rif.regex' => 'El formato de RIF es invalido.',
            'rif.unique' => 'Ya existe un proveedor con ese RIF.',
            'razon_social.required' => 'La razon social es obligatoria.',
            'razon_social.max' => 'La razon social no puede superar 150 caracteres.',
            'email.email' => 'El correo electronico no es valido.',
            'email.max' => 'El correo electronico no puede superar 150 caracteres.',
            'telefono.max' => 'El telefono no puede superar 50 caracteres.',
            'direccion.max' => 'La direccion no puede superar 255 caracteres.',
            'categoria.max' => 'La categoria no puede superar 120 caracteres.',
            'activo.boolean' => 'El estado del proveedor es invalido.',
        ];

        $validated = $request->validate($rules, $messages);

        $rif = strtoupper(str_replace(' ', '', trim((string) ($validated['rif'] ?? ''))));
        $razonSocial = trim((string) ($validated['razon_social'] ?? ''));
        $email = isset($validated['email']) ? trim((string) $validated['email']) : '';
        $telefono = isset($validated['telefono']) ? trim((string) $validated['telefono']) : '';
        $direccion = isset($validated['direccion']) ? trim((string) $validated['direccion']) : '';
        $categoria = isset($validated['categoria']) ? trim((string) $validated['categoria']) : '';

        return [
            'rif' => $rif,
            'razon_social' => $razonSocial,
            'email' => $email !== '' ? Str::lower($email) : null,
            'telefono' => $telefono !== '' ? $telefono : null,
            'direccion' => $direccion !== '' ? $direccion : null,
            'categoria' => $categoria !== '' ? $categoria : null,
            'activo' => array_key_exists('activo', $validated)
                ? filter_var($validated['activo'], FILTER_VALIDATE_BOOLEAN)
                : true,
        ];
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        $lower = Str::lower($message);
        if (str_contains($lower, 'duplicate') && str_contains($lower, 'rif')) {
            return 'Ya existe un proveedor con ese RIF.';
        }
        if (str_contains($lower, 'foreign key')) {
            return 'No se pudo completar la operacion por una restriccion de integridad referencial.';
        }

        return $message;
    }

    /**
     * @return array<int, array{table: string, label: string}>
     */
    private function resolveBlockingDeleteRelations(int $proveedorId): array
    {
        $relations = [];
        $checks = [
            [
                'table' => 'producto_proveedores',
                'column' => 'proveedor_id',
                'label' => 'Productos vinculados al proveedor',
            ],
        ];

        foreach ($checks as $check) {
            $table = (string) $check['table'];
            $column = (string) $check['column'];
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::table($table)->where($column, '=', $proveedorId)->exists()) {
                $relations[] = [
                    'table' => $table,
                    'label' => (string) $check['label'],
                ];
            }
        }

        return $relations;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotProveedor(int $id): ?array
    {
        $row = DB::table('proveedores')
            ->where('id', '=', $id)
            ->first([
                'id',
                'rif',
                'razon_social',
                'email',
                'telefono',
                'direccion',
                'categoria',
                'activo',
                'created_at',
                'updated_at',
            ]);

        if ($row === null) {
            return null;
        }

        $productosTotal = 0;
        if (Schema::hasTable('producto_proveedores')) {
            $productosTotal = (int) DB::table('producto_proveedores')
                ->where('proveedor_id', '=', $id)
                ->distinct()
                ->count('producto_id');
        }

        return [
            'id' => (int) $row->id,
            'rif' => trim((string) $row->rif),
            'razon_social' => trim((string) $row->razon_social),
            'email' => $row->email !== null ? trim((string) $row->email) : null,
            'telefono' => $row->telefono !== null ? trim((string) $row->telefono) : null,
            'direccion' => $row->direccion !== null ? trim((string) $row->direccion) : null,
            'categoria' => $row->categoria !== null ? trim((string) $row->categoria) : null,
            'activo' => (bool) $row->activo,
            'productos_total' => $productosTotal,
            'created_at' => $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : null,
            'updated_at' => $row->updated_at ? date('Y-m-d H:i:s', strtotime((string) $row->updated_at)) : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(
        Request $request,
        string $action,
        int $recordId,
        ?array $before,
        ?array $after,
        string $detail
    ): void {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $roleId = $this->resolveRoleId($userId);

        $auditData = [
            'tabla' => 'proveedores',
            'registro_id' => $recordId,
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'inventario.proveedores',
                'route' => $request->path(),
                'method' => $request->method(),
                'record_id' => $recordId,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_log', 'rol_id')) {
            $auditData['rol_id'] = $roleId;
        }

        $availableColumns = array_flip(Schema::getColumnListing('audit_log'));
        $insertData = array_intersect_key($auditData, $availableColumns);
        if ($insertData === []) {
            return;
        }

        DB::table('audit_log')->insert($insertData);
    }

    private function resolveRoleId(?int $userId): ?int
    {
        if ($userId === null || !Schema::hasTable('user_roles') || !Schema::hasColumn('user_roles', 'user_id')) {
            return null;
        }

        $roleColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleColumn = 'rol_id';
        }
        if ($roleColumn === null) {
            return null;
        }

        $roleId = DB::table('user_roles')->where('user_id', '=', $userId)->value($roleColumn);
        if ($roleId === null) {
            return null;
        }

        return (int) $roleId;
    }

    private function normalizeCurrency(?string $value, string $fallback = 'VES'): string
    {
        $currency = strtoupper(trim((string) $value));
        if ($currency === '' || $currency === 'VEF') {
            return strtoupper($fallback);
        }

        return $currency;
    }

    private function resolveRateToVes(string $currency): ?float
    {
        $from = $this->normalizeCurrency($currency, 'VES');
        if ($from === 'VES') {
            return 1.0;
        }

        $directQuery = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', $from)
            ->where('moneda_destino', '=', 'VES');
        if (Schema::hasColumn('tasas_cambio', 'aprobado')) {
            $directQuery->where('aprobado', '=', 1);
        } elseif (Schema::hasColumn('tasas_cambio', 'activo')) {
            $directQuery->where('activo', '=', 1);
        }

        $direct = $directQuery
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($direct !== null && (float) $direct > 0) {
            return round((float) $direct, 2);
        }

        $inverseQuery = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $from);
        if (Schema::hasColumn('tasas_cambio', 'aprobado')) {
            $inverseQuery->where('aprobado', '=', 1);
        } elseif (Schema::hasColumn('tasas_cambio', 'activo')) {
            $inverseQuery->where('activo', '=', 1);
        }

        $inverse = $inverseQuery
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($inverse !== null && (float) $inverse > 0) {
            return round(1 / (float) $inverse, 2);
        }

        return null;
    }
}
