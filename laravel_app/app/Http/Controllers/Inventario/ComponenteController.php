<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\ProductoComponente;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComponenteController extends Controller
{
    public function index(): View
    {
        return view('inventario.componentes.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('producto_componentes as pc')
            ->join('productos as padre', 'padre.id', '=', 'pc.producto_padre_id')
            ->join('productos as componente', 'componente.id', '=', 'pc.producto_componente_id')
            ->select([
                'pc.id',
                'pc.producto_padre_id',
                'pc.producto_componente_id',
                'pc.cantidad',
                'pc.merma_pct',
                'pc.created_at',
                'padre.sku as padre_sku',
                'padre.nombre as padre_nombre',
                'padre.unidad as padre_unidad',
                'padre.activo as padre_activo',
                'componente.sku as componente_sku',
                'componente.nombre as componente_nombre',
                'componente.unidad as componente_unidad',
                'componente.activo as componente_activo',
            ]);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('padre.sku', 'like', "%{$search}%")
                    ->orWhere('padre.nombre', 'like', "%{$search}%")
                    ->orWhere('componente.sku', 'like', "%{$search}%")
                    ->orWhere('componente.nombre', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('pc.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(static function (object $row): array {
            $cantidad = round((float) $row->cantidad, 4);
            $merma = round((float) $row->merma_pct, 2);
            $consumo = round($cantidad * (1 + ($merma / 100)), 4);
            $padreActivo = (bool) $row->padre_activo;
            $componenteActivo = (bool) $row->componente_activo;
            $esValido = $padreActivo && $componenteActivo;

            return [
                'id' => (int) $row->id,
                'producto_padre_id' => (int) $row->producto_padre_id,
                'producto_componente_id' => (int) $row->producto_componente_id,
                'cantidad' => number_format($cantidad, 4, '.', ''),
                'cantidad_label' => number_format($cantidad, 4, ',', '.'),
                'merma_pct' => number_format($merma, 2, '.', ''),
                'merma_pct_label' => number_format($merma, 2, ',', '.') . ' %',
                'consumo_real' => number_format($consumo, 4, '.', ''),
                'consumo_real_label' => number_format($consumo, 4, ',', '.'),
                'padre_sku' => trim((string) $row->padre_sku),
                'padre_nombre' => trim((string) $row->padre_nombre),
                'padre_unidad' => $row->padre_unidad !== null ? trim((string) $row->padre_unidad) : null,
                'padre_activo' => $padreActivo,
                'componente_sku' => trim((string) $row->componente_sku),
                'componente_nombre' => trim((string) $row->componente_nombre),
                'componente_unidad' => $row->componente_unidad !== null ? trim((string) $row->componente_unidad) : null,
                'componente_activo' => $componenteActivo,
                'estado' => $esValido ? 'Vigente' : 'Revisar',
                'vigente' => $esValido,
                'creado_el' => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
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
        ]);
    }

    public function options(): JsonResponse
    {
        $barcodeColumn = collect([
            'codigo_barras',
            'codigo_barra',
            'barcode',
        ])->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));
        $qrColumn = collect([
            'codigo_qr',
            'qr_code',
            'qr_texto',
            'qr_valor',
        ])->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));

        $baseColumns = ['id', 'sku', 'nombre', 'activo'];
        if ($barcodeColumn !== null) {
            $baseColumns[] = $barcodeColumn;
        }
        if ($qrColumn !== null && $qrColumn !== $barcodeColumn) {
            $baseColumns[] = $qrColumn;
        }

        $padres = DB::table('productos')
            ->where('tipo_producto', '=', 'compuesto')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get($baseColumns)
            ->map(static function ($row) use ($barcodeColumn, $qrColumn): array {
                $barcode = null;
                if ($barcodeColumn !== null) {
                    $barcodeValue = trim((string) ($row->{$barcodeColumn} ?? ''));
                    $barcode = $barcodeValue !== '' ? $barcodeValue : null;
                }

                $qr = null;
                if ($qrColumn !== null) {
                    $qrValue = trim((string) ($row->{$qrColumn} ?? ''));
                    $qr = $qrValue !== '' ? $qrValue : null;
                }

                return [
                    'id' => (int) $row->id,
                    'sku' => trim((string) $row->sku),
                    'nombre' => trim((string) $row->nombre),
                    'codigo_barras' => $barcode,
                    'codigo_qr' => $qr,
                    'activo' => (bool) $row->activo,
                    'label' => trim((string) $row->sku) . ' | ' . trim((string) $row->nombre),
                ];
            })->values();

        $componentColumns = ['id', 'sku', 'nombre', 'unidad', 'activo'];
        if ($barcodeColumn !== null) {
            $componentColumns[] = $barcodeColumn;
        }
        if ($qrColumn !== null && $qrColumn !== $barcodeColumn) {
            $componentColumns[] = $qrColumn;
        }
        $componentes = DB::table('productos')
            ->where('tipo_producto', '=', 'simple')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get($componentColumns)
            ->map(static function ($row) use ($barcodeColumn, $qrColumn): array {
                $barcode = null;
                if ($barcodeColumn !== null) {
                    $barcodeValue = trim((string) ($row->{$barcodeColumn} ?? ''));
                    $barcode = $barcodeValue !== '' ? $barcodeValue : null;
                }

                $qr = null;
                if ($qrColumn !== null) {
                    $qrValue = trim((string) ($row->{$qrColumn} ?? ''));
                    $qr = $qrValue !== '' ? $qrValue : null;
                }

                return [
                    'id' => (int) $row->id,
                    'sku' => trim((string) $row->sku),
                    'nombre' => trim((string) $row->nombre),
                    'unidad' => $row->unidad !== null && trim((string) $row->unidad) !== ''
                        ? trim((string) $row->unidad)
                        : null,
                    'codigo_barras' => $barcode,
                    'codigo_qr' => $qr,
                    'activo' => (bool) $row->activo,
                    'label' => trim((string) $row->sku) . ' | ' . trim((string) $row->nombre),
                ];
            })->values();

        return response()->json([
            'padres' => $padres,
            'componentes' => $componentes,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);

        try {
            $componente = ProductoComponente::query()->create($payload);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo crear el componente de producto.'),
            ], 409);
        }

        $after = $this->snapshotRelacion((int) $componente->id);
        $this->writeAudit(
            $request,
            'insert',
            (int) $componente->id,
            null,
            $after,
            'Creacion de componente para producto compuesto.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Componente registrado correctamente.',
            'data' => ['id' => (int) $componente->id],
        ], 201);
    }

    public function update(Request $request, ProductoComponente $componente): JsonResponse
    {
        $payload = $this->validatePayload($request, $componente);
        $before = $this->snapshotRelacion((int) $componente->id);

        try {
            $componente->fill($payload)->save();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el componente de producto.'),
            ], 409);
        }

        $after = $this->snapshotRelacion((int) $componente->id);
        $this->writeAudit(
            $request,
            'update',
            (int) $componente->id,
            $before,
            $after,
            'Actualizacion de componente para producto compuesto.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Componente actualizado correctamente.',
        ]);
    }

    public function destroy(Request $request, ProductoComponente $componente): JsonResponse
    {
        $id = (int) $componente->id;
        $before = $this->snapshotRelacion($id);

        try {
            $componente->delete();
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar el componente de producto.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'delete',
            $id,
            $before,
            null,
            'Eliminacion de componente para producto compuesto.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Componente eliminado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?ProductoComponente $current = null): array
    {
        $payload = $request->validate([
            'producto_padre_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(
                    static fn ($query) => $query->where('tipo_producto', 'compuesto')
                ),
            ],
            'producto_componente_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(
                    static fn ($query) => $query->where('tipo_producto', 'simple')
                ),
            ],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'merma_pct' => ['nullable', 'numeric', 'between:0,100'],
        ], [
            'producto_padre_id.required' => 'Debes seleccionar un producto compuesto.',
            'producto_padre_id.exists' => 'El producto padre debe existir y ser de tipo compuesto.',
            'producto_componente_id.required' => 'Debes seleccionar un componente.',
            'producto_componente_id.exists' => 'El componente debe existir y ser de tipo simple.',
            'cantidad.required' => 'La cantidad del componente es obligatoria.',
            'cantidad.numeric' => 'La cantidad debe ser numerica.',
            'cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'merma_pct.numeric' => 'La merma debe ser numerica.',
            'merma_pct.between' => 'La merma debe estar entre 0 y 100.',
        ]);

        $padreId = (int) $payload['producto_padre_id'];
        $componenteId = (int) $payload['producto_componente_id'];
        if ($padreId === $componenteId) {
            throw ValidationException::withMessages([
                'producto_componente_id' => 'El componente no puede ser el mismo producto compuesto.',
            ]);
        }

        $exists = ProductoComponente::query()
            ->where('producto_padre_id', '=', $padreId)
            ->where('producto_componente_id', '=', $componenteId)
            ->when(
                $current !== null,
                static fn ($builder) => $builder->where('id', '<>', (int) $current->id)
            )
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'producto_componente_id' => 'Este componente ya esta asociado al producto compuesto seleccionado.',
            ]);
        }

        return [
            'producto_padre_id' => $padreId,
            'producto_componente_id' => $componenteId,
            'cantidad' => round((float) $payload['cantidad'], 4),
            'merma_pct' => isset($payload['merma_pct']) && trim((string) $payload['merma_pct']) !== ''
                ? round((float) $payload['merma_pct'], 2)
                : 0.00,
        ];
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        $messageLower = Str::lower($message);
        if (str_contains($messageLower, 'uniq_producto_componente')) {
            return 'Este componente ya esta registrado para el producto compuesto seleccionado.';
        }
        if (str_contains($messageLower, 'foreign key')) {
            return 'No se pudo completar la operacion por una restriccion de integridad referencial.';
        }

        return $message;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotRelacion(int $id): ?array
    {
        $row = DB::table('producto_componentes as pc')
            ->join('productos as padre', 'padre.id', '=', 'pc.producto_padre_id')
            ->join('productos as componente', 'componente.id', '=', 'pc.producto_componente_id')
            ->where('pc.id', '=', $id)
            ->first([
                'pc.id',
                'pc.producto_padre_id',
                'pc.producto_componente_id',
                'pc.cantidad',
                'pc.merma_pct',
                'padre.sku as padre_sku',
                'padre.nombre as padre_nombre',
                'componente.sku as componente_sku',
                'componente.nombre as componente_nombre',
            ]);

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'producto_padre_id' => (int) $row->producto_padre_id,
            'producto_padre' => trim((string) $row->padre_sku) . ' | ' . trim((string) $row->padre_nombre),
            'producto_componente_id' => (int) $row->producto_componente_id,
            'producto_componente' => trim((string) $row->componente_sku) . ' | ' . trim((string) $row->componente_nombre),
            'cantidad' => number_format((float) $row->cantidad, 4, '.', ''),
            'merma_pct' => number_format((float) $row->merma_pct, 2, '.', ''),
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
        $rolId = null;
        if (
            $userId !== null
            && Schema::hasTable('user_roles')
            && Schema::hasColumn('user_roles', 'user_id')
            && Schema::hasColumn('user_roles', 'rol_id')
        ) {
            $rol = DB::table('user_roles')->where('user_id', '=', $userId)->value('rol_id');
            if ($rol !== null) {
                $rolId = (int) $rol;
            }
        }

        $auditData = [
            'tabla' => 'producto_componentes',
            'registro_id' => $recordId,
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'inventario.componentes',
                'route' => $request->path(),
                'method' => $request->method(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_log', 'rol_id')) {
            $auditData['rol_id'] = $rolId;
        }

        $availableColumns = array_flip(Schema::getColumnListing('audit_log'));
        $insertData = array_intersect_key($auditData, $availableColumns);
        if ($insertData === []) {
            return;
        }

        DB::table('audit_log')->insert($insertData);
    }
}
