<?php


namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\InventoryNumberFormatter;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class MovimientoController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const TYPES = ['entrada', 'salida', 'ajuste', 'transferencia'];

    private const POS_MANAGED_TYPE = 'salida';

    public function index(): View
    {
        return view('inventario.movimientos.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('inventario_movimientos as m')
            ->join('almacenes as a', 'a.id', '=', 'm.almacen_id')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->join('productos as p', 'p.id', '=', 'm.producto_id')
            ->leftJoin('producto_categorias as c', 'c.id', '=', 'p.categoria_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.usuario_id')
            ->select([
                'm.id',
                'm.almacen_id',
                'm.producto_id',
                'm.tipo',
                'm.motivo',
                'm.referencia_documento',
                'm.cantidad',
                'm.costo_unitario',
                'm.total',
                'm.usuario_id',
                'm.created_at',
                'a.codigo as almacen_codigo',
                'a.nombre as almacen_nombre',
                'a.activo as almacen_activo',
                'su.codigo as sucursal_codigo',
                'su.nombre as sucursal_nombre',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'p.moneda as producto_moneda',
                'p.activo as producto_activo',
                'c.nombre as categoria_nombre',
                'u.username as usuario_username',
            ])
            ->selectRaw("TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) as usuario_nombre");

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('a.codigo', 'like', "%{$search}%")
                    ->orWhere('a.nombre', 'like', "%{$search}%")
                    ->orWhere('su.codigo', 'like', "%{$search}%")
                    ->orWhere('su.nombre', 'like', "%{$search}%")
                    ->orWhere('p.sku', 'like', "%{$search}%")
                    ->orWhere('p.nombre', 'like', "%{$search}%")
                    ->orWhere('m.tipo', 'like', "%{$search}%")
                    ->orWhere('m.motivo', 'like', "%{$search}%")
                    ->orWhere('m.referencia_documento', 'like', "%{$search}%")
                    ->orWhere('u.username', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('m.created_at')
            ->orderByDesc('m.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (object $row): array {
            $tipo = trim((string) $row->tipo);
            $unit = $row->producto_unidad !== null && trim((string) $row->producto_unidad) !== ''
                ? trim((string) $row->producto_unidad)
                : null;
            $storedQuantity = InventoryNumberFormatter::roundQuantity((float) $row->cantidad, $unit);
            $signedQuantity = InventoryNumberFormatter::roundQuantity($this->signedQuantity($tipo, $storedQuantity, $unit), $unit);
            $costoUnitario = InventoryNumberFormatter::roundMoney((float) ($row->costo_unitario ?? 0));
            $total = InventoryNumberFormatter::roundMoney((float) ($row->total ?? 0));
            $moneda = strtoupper(trim((string) ($row->producto_moneda ?? 'VES')));
            if ($moneda === '' || $moneda === 'VEF') {
                $moneda = 'VES';
            }

            $tipoBadge = 'is-success';
            if ($tipo === 'salida') {
                $tipoBadge = 'is-danger';
            } elseif ($tipo === 'ajuste') {
                $tipoBadge = 'is-warning';
            } elseif ($tipo === 'transferencia') {
                $tipoBadge = 'is-neutral';
            }

            $estadoStock = 'ok';
            if ($signedQuantity < 0) {
                $estadoStock = 'salida';
            } elseif ($signedQuantity === 0.0) {
                $estadoStock = 'neutral';
            }

            $usuarioNombre = trim((string) ($row->usuario_nombre ?? ''));
            if ($usuarioNombre === '') {
                $usuarioNombre = trim((string) ($row->usuario_username ?? ''));
            }
            if ($usuarioNombre === '') {
                $usuarioNombre = 'Sistema';
            }

            return [
                'id' => (int) $row->id,
                'almacen_id' => (int) $row->almacen_id,
                'producto_id' => (int) $row->producto_id,
                'tipo' => $tipo,
                'tipo_label' => $this->typeLabel($tipo),
                'tipo_badge' => $tipoBadge,
                'estado_stock' => $estadoStock,
                'motivo' => $row->motivo !== null && trim((string) $row->motivo) !== ''
                    ? trim((string) $row->motivo)
                    : null,
                'referencia_documento' => $row->referencia_documento !== null && trim((string) $row->referencia_documento) !== ''
                    ? trim((string) $row->referencia_documento)
                    : null,
                'cantidad' => InventoryNumberFormatter::formatQuantity($storedQuantity, $unit),
                'cantidad_signed' => InventoryNumberFormatter::formatQuantity($signedQuantity, $unit),
                'cantidad_label' => ($signedQuantity > 0 ? '+' : ($signedQuantity < 0 ? '-' : ''))
                    . InventoryNumberFormatter::labelQuantity(abs($signedQuantity), $unit),
                'costo_unitario' => InventoryNumberFormatter::formatMoney($costoUnitario),
                'costo_unitario_label' => InventoryNumberFormatter::labelMoney($costoUnitario),
                'total' => InventoryNumberFormatter::formatMoney($total),
                'total_label' => InventoryNumberFormatter::labelMoney($total),
                'moneda' => $moneda,
                'almacen_codigo' => trim((string) $row->almacen_codigo),
                'almacen_nombre' => trim((string) $row->almacen_nombre),
                'almacen_activo' => (bool) $row->almacen_activo,
                'sucursal_codigo' => trim((string) $row->sucursal_codigo),
                'sucursal_nombre' => trim((string) $row->sucursal_nombre),
                'producto_sku' => trim((string) $row->producto_sku),
                'producto_nombre' => trim((string) $row->producto_nombre),
                'producto_unidad' => $unit,
                'producto_activo' => (bool) $row->producto_activo,
                'categoria_nombre' => $row->categoria_nombre !== null && trim((string) $row->categoria_nombre) !== ''
                    ? trim((string) $row->categoria_nombre)
                    : null,
                'usuario_id' => $row->usuario_id !== null ? (int) $row->usuario_id : null,
                'usuario_nombre' => $usuarioNombre,
                'created_at' => $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : null,
                'created_at_label' => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
                'created_at_input' => $row->created_at ? date('Y-m-d\\TH:i', strtotime((string) $row->created_at)) : null,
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
            'summary' => $this->movementSummary(),
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function movementSummary(): array
    {
        $counts = DB::table('inventario_movimientos')
            ->select('tipo')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $entradas = (int) ($counts['entrada'] ?? 0);
        $salidas = (int) ($counts['salida'] ?? 0);
        $ajustes = (int) ($counts['ajuste'] ?? 0);
        $transferencias = (int) ($counts['transferencia'] ?? 0);

        return [
            'total_movimientos' => $entradas + $salidas + $ajustes + $transferencias,
            'entradas' => $entradas,
            'salidas' => $salidas,
            'ajustes' => $ajustes,
            'transferencias' => $transferencias,
        ];
    }

    public function options(): JsonResponse
    {
        $almacenes = DB::table('almacenes as a')
            ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->orderByDesc('a.activo')
            ->orderBy('a.nombre')
            ->get([
                'a.id',
                'a.codigo',
                'a.nombre',
                'a.activo',
                'su.codigo as sucursal_codigo',
                'su.nombre as sucursal_nombre',
            ])
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'codigo' => trim((string) $row->codigo),
                'nombre' => trim((string) $row->nombre),
                'activo' => (bool) $row->activo,
                'sucursal_codigo' => trim((string) $row->sucursal_codigo),
                'sucursal_nombre' => trim((string) $row->sucursal_nombre),
                'label' => trim((string) $row->codigo) . ' | ' . trim((string) $row->nombre) . ' (' . trim((string) $row->sucursal_codigo) . ')',
            ])->values();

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

        $productColumns = [
            'id',
            'sku',
            'nombre',
            'unidad',
            'moneda',
            'costo_base',
            'tipo_producto',
            'modo_composicion',
            'activo',
        ];
        if ($barcodeColumn !== null) {
            $productColumns[] = $barcodeColumn;
        }
        if ($qrColumn !== null && $qrColumn !== $barcodeColumn) {
            $productColumns[] = $qrColumn;
        }

        $productos = DB::table('productos')
            ->where('tipo_producto', '=', 'simple')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get($productColumns)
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

                $currency = strtoupper(trim((string) ($row->moneda ?? 'VES')));
                if ($currency === '' || $currency === 'VEF') {
                    $currency = 'VES';
                }

                return [
                    'id' => (int) $row->id,
                    'sku' => trim((string) $row->sku),
                    'nombre' => trim((string) $row->nombre),
                    'unidad' => $row->unidad !== null && trim((string) $row->unidad) !== '' ? trim((string) $row->unidad) : null,
                    'moneda' => $currency,
                    'codigo_barras' => $barcode,
                    'codigo_qr' => $qr,
                    'costo_base' => InventoryNumberFormatter::formatMoney((float) ($row->costo_base ?? 0)),
                    'costo_base_label' => InventoryNumberFormatter::labelMoney((float) ($row->costo_base ?? 0)),
                    'tipo_producto' => trim((string) $row->tipo_producto),
                    'modo_composicion' => trim((string) $row->modo_composicion),
                    'activo' => (bool) $row->activo,
                    'label' => trim((string) $row->sku) . ' | ' . trim((string) $row->nombre),
                ];
            })->values();

        return response()->json([
            'tipos' => [
                ['id' => 'entrada', 'label' => 'Entrada'],
                ['id' => 'ajuste', 'label' => 'Ajuste'],
                ['id' => 'transferencia', 'label' => 'Transferencia'],
            ],
            'almacenes' => $almacenes,
            'productos' => $productos,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);
        $movementId = null;
        $stockBefore = null;
        $stockAfter = null;

        try {
            DB::beginTransaction();

            $stockMutation = $this->applyStockImpact(
                $payload['almacen_id'],
                $payload['producto_id'],
                $payload['tipo'],
                $payload['cantidad'],
                $payload['costo_unitario'],
                false,
                $payload['producto_unidad']
            );

            $payload['costo_unitario'] = (float) $stockMutation['resolved_cost_unitario'];
            $payload['total'] = InventoryNumberFormatter::roundMoney(abs((float) $stockMutation['signed_qty']) * $payload['costo_unitario']);
            $stockBefore = $stockMutation['stock_before'];
            $stockAfter = $stockMutation['stock_after'];

            $movementId = DB::table('inventario_movimientos')->insertGetId([
                'almacen_id' => $payload['almacen_id'],
                'producto_id' => $payload['producto_id'],
                'tipo' => $payload['tipo'],
                'motivo' => $payload['motivo'],
                'referencia_documento' => $payload['referencia_documento'],
                'cantidad' => InventoryNumberFormatter::formatQuantity($payload['cantidad'], $payload['producto_unidad']),
                'costo_unitario' => InventoryNumberFormatter::formatMoney($payload['costo_unitario']),
                'total' => InventoryNumberFormatter::formatMoney($payload['total']),
                'usuario_id' => $payload['usuario_id'],
                'created_at' => $payload['fecha_movimiento'],
            ]);

            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (RuntimeException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo registrar el movimiento de inventario.'),
            ], 409);
        }

        if (! is_int($movementId) || $movementId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo obtener el identificador del movimiento creado.',
            ], 409);
        }

        $after = $this->snapshotMovement($movementId);
        $this->writeAudit(
            $request,
            'insert',
            $movementId,
            null,
            $after !== null
                ? [
                    ...$after,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]
                : null,
            'Creacion de movimiento de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Movimiento registrado correctamente.',
        ], 201);
    }

    public function update(Request $request, int $movimiento): JsonResponse
    {
        $payload = $this->validatePayload($request);

        $before = $this->snapshotMovement($movimiento);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El movimiento seleccionado no existe.',
            ], 404);
        }

        $stockBefore = null;
        $stockAfter = null;

        try {
            DB::beginTransaction();

            $current = DB::table('inventario_movimientos')
                ->where('id', '=', $movimiento)
                ->lockForUpdate()
                ->first([
                    'id',
                    'almacen_id',
                    'producto_id',
                    'tipo',
                    'cantidad',
                    'costo_unitario',
                ]);

            if ($current === null) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'El movimiento seleccionado no existe.',
                ], 404);
            }

            if (trim((string) $current->tipo) === self::POS_MANAGED_TYPE) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Las salidas de inventario se gestionan desde el POS de venta.',
                ], 409);
            }

            $reverseMutation = $this->applyStockImpact(
                (int) $current->almacen_id,
                (int) $current->producto_id,
                trim((string) $current->tipo),
                (float) $current->cantidad,
                (float) ($current->costo_unitario ?? 0),
                true
            );

            $applyMutation = $this->applyStockImpact(
                $payload['almacen_id'],
                $payload['producto_id'],
                $payload['tipo'],
                $payload['cantidad'],
                $payload['costo_unitario'],
                false,
                $payload['producto_unidad']
            );

            $payload['costo_unitario'] = (float) $applyMutation['resolved_cost_unitario'];
            $payload['total'] = InventoryNumberFormatter::roundMoney(abs((float) $applyMutation['signed_qty']) * $payload['costo_unitario']);

            DB::table('inventario_movimientos')
                ->where('id', '=', $movimiento)
                ->update([
                    'almacen_id' => $payload['almacen_id'],
                    'producto_id' => $payload['producto_id'],
                    'tipo' => $payload['tipo'],
                    'motivo' => $payload['motivo'],
                    'referencia_documento' => $payload['referencia_documento'],
                    'cantidad' => InventoryNumberFormatter::formatQuantity($payload['cantidad'], $payload['producto_unidad']),
                    'costo_unitario' => InventoryNumberFormatter::formatMoney($payload['costo_unitario']),
                    'total' => InventoryNumberFormatter::formatMoney($payload['total']),
                    'usuario_id' => $payload['usuario_id'],
                    'created_at' => $payload['fecha_movimiento'],
                ]);

            $stockBefore = [
                'reverse' => $reverseMutation['stock_before'],
                'apply' => $applyMutation['stock_before'],
            ];
            $stockAfter = [
                'reverse' => $reverseMutation['stock_after'],
                'apply' => $applyMutation['stock_after'],
            ];

            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (RuntimeException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el movimiento de inventario.'),
            ], 409);
        }

        $after = $this->snapshotMovement($movimiento);
        $this->writeAudit(
            $request,
            'update',
            $movimiento,
            $before,
            $after !== null
                ? [
                    ...$after,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]
                : null,
            'Actualizacion de movimiento de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Movimiento actualizado correctamente.',
        ]);
    }

    public function destroy(Request $request, int $movimiento): JsonResponse
    {
        if (trim((string) $request->input('confirmation', '')) !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Para eliminar este movimiento debes escribir CONFIRMAR en mayuscula.',
            ], 422);
        }

        $before = $this->snapshotMovement($movimiento);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El movimiento seleccionado no existe.',
            ], 404);
        }

        $stockBefore = null;
        $stockAfter = null;

        try {
            DB::beginTransaction();

            $current = DB::table('inventario_movimientos')
                ->where('id', '=', $movimiento)
                ->lockForUpdate()
                ->first([
                    'id',
                    'almacen_id',
                    'producto_id',
                    'tipo',
                    'cantidad',
                    'costo_unitario',
                ]);

            if ($current === null) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'El movimiento seleccionado no existe.',
                ], 404);
            }

            if (trim((string) $current->tipo) === self::POS_MANAGED_TYPE) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Las salidas de inventario se gestionan desde el POS de venta.',
                ], 409);
            }

            $reverseMutation = $this->applyStockImpact(
                (int) $current->almacen_id,
                (int) $current->producto_id,
                trim((string) $current->tipo),
                (float) $current->cantidad,
                (float) ($current->costo_unitario ?? 0),
                true
            );

            DB::table('inventario_movimientos')
                ->where('id', '=', $movimiento)
                ->delete();

            $stockBefore = $reverseMutation['stock_before'];
            $stockAfter = $reverseMutation['stock_after'];

            DB::commit();
        } catch (RuntimeException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar el movimiento de inventario.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'delete',
            $movimiento,
            [
                ...$before,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
            ],
            null,
            'Eliminacion de movimiento de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Movimiento eliminado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $payload = $request->validate([
            'almacen_id' => [
                'required',
                'integer',
                Rule::exists('almacenes', 'id')->where(static fn ($query) => $query->where('activo', 1)),
            ],
            'producto_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(static function ($query): void {
                    $query->where('tipo_producto', 'simple');
                }),
            ],
            'tipo' => ['required', 'string', Rule::in(self::TYPES)],
            'motivo' => ['nullable', 'string', 'max:120'],
            'referencia_documento' => ['nullable', 'string', 'max:80'],
            'cantidad' => ['required', 'numeric'],
            'costo_unitario' => ['nullable', 'numeric', 'min:0'],
            'fecha_movimiento' => ['nullable', 'date_format:Y-m-d\\TH:i'],
        ], [
            'almacen_id.required' => 'Debes seleccionar un almacen.',
            'almacen_id.exists' => 'El almacen debe existir y estar activo.',
            'producto_id.required' => 'Debes seleccionar un producto.',
            'producto_id.exists' => 'El producto seleccionado no es valido para inventario.',
            'tipo.required' => 'Debes seleccionar el tipo de movimiento.',
            'tipo.in' => 'El tipo de movimiento no es valido.',
            'motivo.max' => 'El motivo no puede superar 120 caracteres.',
            'referencia_documento.max' => 'La referencia no puede superar 80 caracteres.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.numeric' => 'La cantidad debe ser numerica.',
            'costo_unitario.numeric' => 'El costo unitario debe ser numerico.',
            'costo_unitario.min' => 'El costo unitario no puede ser negativo.',
            'fecha_movimiento.date_format' => 'La fecha del movimiento tiene un formato invalido.',
        ]);

        $tipo = trim((string) $payload['tipo']);
        if ($tipo === self::POS_MANAGED_TYPE) {
            throw ValidationException::withMessages([
                'tipo' => 'Las salidas de inventario se generan desde el POS de venta.',
            ]);
        }
        $unit = $this->resolveProductUnit((int) $payload['producto_id']);
        InventoryNumberFormatter::ensureQuantityMatchesUnit(
            $payload['cantidad'] ?? null,
            $unit,
            'cantidad',
            'La cantidad debe ser entera para la unidad seleccionada.'
        );
        $cantidad = InventoryNumberFormatter::roundQuantity((float) $payload['cantidad'], $unit);

        if ($tipo === 'ajuste') {
            if ((float) $cantidad === 0.0) {
                throw ValidationException::withMessages([
                    'cantidad' => 'En movimientos de ajuste, la cantidad no puede ser cero.',
                ]);
            }
        } else {
            if ($cantidad <= 0) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad debe ser mayor a cero para este tipo de movimiento.',
                ]);
            }
            $cantidad = abs($cantidad);
        }

        $cost = null;
        if (array_key_exists('costo_unitario', $payload) && trim((string) $payload['costo_unitario']) !== '') {
            $cost = InventoryNumberFormatter::roundMoney((float) $payload['costo_unitario']);
        }

        $movementDate = $this->parseMovementDate(isset($payload['fecha_movimiento']) ? (string) $payload['fecha_movimiento'] : null);

        return [
            'almacen_id' => (int) $payload['almacen_id'],
            'producto_id' => (int) $payload['producto_id'],
            'tipo' => $tipo,
            'motivo' => isset($payload['motivo']) && trim((string) $payload['motivo']) !== ''
                ? trim((string) $payload['motivo'])
                : null,
            'referencia_documento' => isset($payload['referencia_documento']) && trim((string) $payload['referencia_documento']) !== ''
                ? trim((string) $payload['referencia_documento'])
                : null,
            'cantidad' => $cantidad,
            'producto_unidad' => $unit,
            'costo_unitario' => $cost,
            'fecha_movimiento' => $movementDate ?? now()->format('Y-m-d H:i:s'),
            'usuario_id' => $request->user() ? (int) $request->user()->id : null,
        ];
    }

    private function parseMovementDate(?string $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d\\TH:i', $raw);
        if ($date instanceof \DateTimeImmutable) {
            return $date->format('Y-m-d H:i:s');
        }

        throw ValidationException::withMessages([
            'fecha_movimiento' => 'La fecha del movimiento tiene un formato invalido.',
        ]);
    }

    private function signedQuantity(string $type, float $quantity, ?string $unit = null): float
    {
        $safeQuantity = InventoryNumberFormatter::roundQuantity($quantity, $unit);

        return match ($type) {
            'entrada' => abs($safeQuantity),
            'salida', 'transferencia' => -abs($safeQuantity),
            'ajuste' => $safeQuantity,
            default => 0.0,
        };
    }

    /**
     * @param  float|null  $costoUnitario
     * @return array<string, mixed>
     */
    private function applyStockImpact(
        int $almacenId,
        int $productoId,
        string $type,
        float $quantity,
        ?float $costoUnitario,
        bool $reverse,
        ?string $unit = null
    ): array {
        $unit = $unit !== null && trim($unit) !== '' ? trim($unit) : $this->resolveProductUnit($productoId);
        $stockRow = $this->lockOrCreateStockRow($almacenId, $productoId);

        $oldQuantity = InventoryNumberFormatter::roundQuantity((float) $stockRow->cantidad, $unit);
        $oldCost = InventoryNumberFormatter::roundMoney((float) ($stockRow->costo_promedio ?? 0));

        $signedQuantity = InventoryNumberFormatter::roundQuantity($this->signedQuantity($type, $quantity, $unit), $unit);
        if ($reverse) {
            $signedQuantity = InventoryNumberFormatter::roundQuantity($signedQuantity * -1, $unit);
        }

        if ((float) $signedQuantity === 0.0) {
            throw new RuntimeException('El movimiento no genera variacion de stock.');
        }

        $resolvedCost = $this->resolveUnitCost($productoId, $oldCost, $costoUnitario);

        $newQuantity = InventoryNumberFormatter::roundQuantity($oldQuantity + $signedQuantity, $unit);
        if ($newQuantity < 0) {
            if ($reverse) {
                throw new RuntimeException('No hay stock suficiente para revertir el movimiento seleccionado.');
            }

            throw new RuntimeException('El movimiento deja el stock en negativo. Ajusta la cantidad o valida existencias.');
        }
        if ((float) $newQuantity === 0.0) {
            $newQuantity = 0.0;
        }

        $newCost = $oldCost;
        if ($signedQuantity > 0) {
            $incoming = $resolvedCost > 0 ? $resolvedCost : $oldCost;
            if ($oldQuantity <= 0 || $newQuantity <= 0) {
                $newCost = $incoming;
            } else {
                $newCost = (($oldQuantity * $oldCost) + ($signedQuantity * $incoming)) / $newQuantity;
            }
        }
        $newCost = InventoryNumberFormatter::roundMoney(max(0, $newCost));

        DB::table('stock')
            ->where('almacen_id', '=', $almacenId)
            ->where('producto_id', '=', $productoId)
            ->update([
                'cantidad' => InventoryNumberFormatter::formatQuantity($newQuantity, $unit),
                'costo_promedio' => InventoryNumberFormatter::formatMoney($newCost),
                'actualizado_en' => now(),
            ]);

        return [
            'signed_qty' => InventoryNumberFormatter::formatQuantity($signedQuantity, $unit),
            'resolved_cost_unitario' => InventoryNumberFormatter::formatMoney($resolvedCost),
            'stock_before' => [
                'almacen_id' => $almacenId,
                'producto_id' => $productoId,
                'cantidad' => InventoryNumberFormatter::formatQuantity($oldQuantity, $unit),
                'costo_promedio' => InventoryNumberFormatter::formatMoney($oldCost),
            ],
            'stock_after' => [
                'almacen_id' => $almacenId,
                'producto_id' => $productoId,
                'cantidad' => InventoryNumberFormatter::formatQuantity($newQuantity, $unit),
                'costo_promedio' => InventoryNumberFormatter::formatMoney($newCost),
            ],
        ];
    }

    private function lockOrCreateStockRow(int $almacenId, int $productoId): object
    {
        $row = DB::table('stock')
            ->where('almacen_id', '=', $almacenId)
            ->where('producto_id', '=', $productoId)
            ->lockForUpdate()
            ->first(['almacen_id', 'producto_id', 'cantidad', 'costo_promedio']);

        if ($row !== null) {
            return $row;
        }

        DB::table('stock')->insert([
            'almacen_id' => $almacenId,
            'producto_id' => $productoId,
            'cantidad' => '0',
            'costo_promedio' => '0.00',
            'actualizado_en' => now(),
        ]);

        $newRow = DB::table('stock')
            ->where('almacen_id', '=', $almacenId)
            ->where('producto_id', '=', $productoId)
            ->lockForUpdate()
            ->first(['almacen_id', 'producto_id', 'cantidad', 'costo_promedio']);

        if ($newRow === null) {
            throw new RuntimeException('No se pudo inicializar el registro de stock para el movimiento.');
        }

        return $newRow;
    }

    private function resolveUnitCost(int $productoId, float $stockCost, ?float $inputCost): float
    {
        $provided = $inputCost !== null ? InventoryNumberFormatter::roundMoney((float) $inputCost) : 0.0;
        if ($provided > 0) {
            return $provided;
        }

        if ($stockCost > 0) {
            return InventoryNumberFormatter::roundMoney($stockCost);
        }

        $productCost = DB::table('productos')->where('id', '=', $productoId)->value('costo_base');
        if ($productCost !== null && (float) $productCost > 0) {
            return InventoryNumberFormatter::roundMoney((float) $productCost);
        }

        return 0.0;
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'entrada' => 'Entrada',
            'salida' => 'Salida',
            'ajuste' => 'Ajuste',
            'transferencia' => 'Transferencia',
            default => ucfirst($type),
        };
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }

        $lower = Str::lower($message);
        if (str_contains($lower, 'foreign key')) {
            return 'No se pudo completar la operacion por una restriccion de integridad referencial.';
        }

        return $message;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotMovement(int $movementId): ?array
    {
        $row = DB::table('inventario_movimientos as m')
            ->join('almacenes as a', 'a.id', '=', 'm.almacen_id')
            ->join('productos as p', 'p.id', '=', 'm.producto_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.usuario_id')
            ->where('m.id', '=', $movementId)
            ->first([
                'm.id',
                'm.tipo',
                'm.motivo',
                'm.referencia_documento',
                'm.cantidad',
                'm.costo_unitario',
                'm.total',
                'm.created_at',
                'a.codigo as almacen_codigo',
                'a.nombre as almacen_nombre',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.moneda as producto_moneda',
                'p.unidad as producto_unidad',
                'u.username as usuario_username',
            ]);

        if ($row === null) {
            return null;
        }

        $currency = strtoupper(trim((string) ($row->producto_moneda ?? 'VES')));
        if ($currency === '' || $currency === 'VEF') {
            $currency = 'VES';
        }

        return [
            'id' => (int) $row->id,
            'tipo' => trim((string) $row->tipo),
            'almacen' => trim((string) $row->almacen_codigo) . ' | ' . trim((string) $row->almacen_nombre),
            'producto' => trim((string) $row->producto_sku) . ' | ' . trim((string) $row->producto_nombre),
            'motivo' => $row->motivo !== null ? trim((string) $row->motivo) : null,
            'referencia_documento' => $row->referencia_documento !== null ? trim((string) $row->referencia_documento) : null,
            'cantidad' => InventoryNumberFormatter::formatQuantity((float) $row->cantidad, $row->producto_unidad ?? null),
            'costo_unitario' => InventoryNumberFormatter::formatMoney((float) ($row->costo_unitario ?? 0)),
            'total' => InventoryNumberFormatter::formatMoney((float) ($row->total ?? 0)),
            'moneda' => $currency,
            'usuario' => $row->usuario_username !== null ? trim((string) $row->usuario_username) : null,
            'created_at' => $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : null,
        ];
    }

    private function resolveProductUnit(int $productId): ?string
    {
        if ($productId <= 0) {
            return null;
        }

        $unit = DB::table('productos')->where('id', '=', $productId)->value('unidad');

        return $unit !== null ? trim((string) $unit) : null;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(
        Request $request,
        string $action,
        int $movementId,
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
            'tabla' => 'inventario_movimientos',
            'registro_id' => $movementId,
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'inventario.movimientos',
                'route' => $request->path(),
                'method' => $request->method(),
                'movement_id' => $movementId,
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
