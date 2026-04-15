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

class TransferenciaController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const STATES = ['iniciada', 'en_transito', 'completada', 'rechazada'];

    public function index(): View
    {
        return view('inventario.transferencias.index');
    }

    public function list(Request $request): JsonResponse
    {
        $perPage = max(5, min(30, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('transferencias as t')
            ->join('productos as p', 'p.id', '=', 't.producto_id')
            ->join('almacenes as ao', 'ao.id', '=', 't.almacen_origen_id')
            ->join('sucursales as so', 'so.id', '=', 'ao.sucursal_id')
            ->join('almacenes as ad', 'ad.id', '=', 't.almacen_destino_id')
            ->join('sucursales as sd', 'sd.id', '=', 'ad.sucursal_id')
            ->leftJoin('users as u', 'u.id', '=', 't.usuario_id')
            ->select([
                't.id',
                't.producto_id',
                't.almacen_origen_id',
                't.almacen_destino_id',
                't.cantidad',
                't.estado',
                't.usuario_id',
                't.referencia',
                't.created_at',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'p.moneda as producto_moneda',
                'p.activo as producto_activo',
                'ao.codigo as origen_codigo',
                'ao.nombre as origen_nombre',
                'ao.activo as origen_activo',
                'so.codigo as origen_sucursal_codigo',
                'so.nombre as origen_sucursal_nombre',
                'ad.codigo as destino_codigo',
                'ad.nombre as destino_nombre',
                'ad.activo as destino_activo',
                'sd.codigo as destino_sucursal_codigo',
                'sd.nombre as destino_sucursal_nombre',
                'u.username as usuario_username',
            ])
            ->selectRaw("TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) as usuario_nombre");

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('p.sku', 'like', "%{$search}%")
                    ->orWhere('p.nombre', 'like', "%{$search}%")
                    ->orWhere('ao.codigo', 'like', "%{$search}%")
                    ->orWhere('ao.nombre', 'like', "%{$search}%")
                    ->orWhere('so.codigo', 'like', "%{$search}%")
                    ->orWhere('so.nombre', 'like', "%{$search}%")
                    ->orWhere('ad.codigo', 'like', "%{$search}%")
                    ->orWhere('ad.nombre', 'like', "%{$search}%")
                    ->orWhere('sd.codigo', 'like', "%{$search}%")
                    ->orWhere('sd.nombre', 'like', "%{$search}%")
                    ->orWhere('t.estado', 'like', "%{$search}%")
                    ->orWhere('t.referencia', 'like', "%{$search}%")
                    ->orWhere('u.username', 'like', "%{$search}%")
                    ->orWhere('u.name', 'like', "%{$search}%");
            });
        }

        $paginator = $query
            ->orderByDesc('t.created_at')
            ->orderByDesc('t.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (object $row): array {
            $estado = trim((string) $row->estado);
            $unit = $row->producto_unidad !== null && trim((string) $row->producto_unidad) !== ''
                ? trim((string) $row->producto_unidad)
                : null;
            $cantidad = InventoryNumberFormatter::roundQuantity((float) $row->cantidad, $unit);
            $moneda = strtoupper(trim((string) ($row->producto_moneda ?? 'VES')));
            if ($moneda === '' || $moneda === 'VEF') {
                $moneda = 'VES';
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
                'producto_id' => (int) $row->producto_id,
                'almacen_origen_id' => (int) $row->almacen_origen_id,
                'almacen_destino_id' => (int) $row->almacen_destino_id,
                'cantidad' => InventoryNumberFormatter::formatQuantity($cantidad, $unit),
                'cantidad_label' => InventoryNumberFormatter::labelQuantity($cantidad, $unit),
                'estado' => $estado,
                'estado_label' => $this->stateLabel($estado),
                'estado_badge' => $this->stateBadge($estado),
                'referencia' => $row->referencia !== null && trim((string) $row->referencia) !== ''
                    ? trim((string) $row->referencia)
                    : null,
                'usuario_id' => $row->usuario_id !== null ? (int) $row->usuario_id : null,
                'usuario_nombre' => $usuarioNombre,
                'producto_sku' => trim((string) $row->producto_sku),
                'producto_nombre' => trim((string) $row->producto_nombre),
                'producto_unidad' => $unit,
                'producto_moneda' => $moneda,
                'producto_activo' => (bool) $row->producto_activo,
                'origen_codigo' => trim((string) $row->origen_codigo),
                'origen_nombre' => trim((string) $row->origen_nombre),
                'origen_activo' => (bool) $row->origen_activo,
                'origen_sucursal_codigo' => trim((string) $row->origen_sucursal_codigo),
                'origen_sucursal_nombre' => trim((string) $row->origen_sucursal_nombre),
                'destino_codigo' => trim((string) $row->destino_codigo),
                'destino_nombre' => trim((string) $row->destino_nombre),
                'destino_activo' => (bool) $row->destino_activo,
                'destino_sucursal_codigo' => trim((string) $row->destino_sucursal_codigo),
                'destino_sucursal_nombre' => trim((string) $row->destino_sucursal_nombre),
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
            'summary' => $this->transferSummary(),
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function transferSummary(): array
    {
        $counts = DB::table('transferencias')
            ->select('estado')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $iniciadas = (int) ($counts['iniciada'] ?? 0);
        $enTransito = (int) ($counts['en_transito'] ?? 0);
        $completadas = (int) ($counts['completada'] ?? 0);
        $rechazadas = (int) ($counts['rechazada'] ?? 0);

        return [
            'total_transferencias' => $iniciadas + $enTransito + $completadas + $rechazadas,
            'iniciadas' => $iniciadas,
            'en_transito' => $enTransito,
            'completadas' => $completadas,
            'rechazadas' => $rechazadas,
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
            'estados' => [
                ['id' => 'iniciada', 'label' => 'Iniciada'],
                ['id' => 'en_transito', 'label' => 'En transito'],
                ['id' => 'completada', 'label' => 'Completada'],
                ['id' => 'rechazada', 'label' => 'Rechazada'],
            ],
            'almacenes' => $almacenes,
            'productos' => $productos,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validatePayload($request);

        $transferId = null;
        $stockBefore = null;
        $stockAfter = null;

        try {
            DB::beginTransaction();

            if ($payload['estado'] === 'completada') {
                $stockMutation = $this->applyTransferStockImpact(
                    $payload['almacen_origen_id'],
                    $payload['almacen_destino_id'],
                    $payload['producto_id'],
                    $payload['cantidad'],
                    false
                );
                $stockBefore = $stockMutation['stock_before'];
                $stockAfter = $stockMutation['stock_after'];
            }

            $transferId = DB::table('transferencias')->insertGetId([
                'producto_id' => $payload['producto_id'],
                'almacen_origen_id' => $payload['almacen_origen_id'],
                'almacen_destino_id' => $payload['almacen_destino_id'],
                'cantidad' => InventoryNumberFormatter::formatQuantity($payload['cantidad'], $payload['producto_unidad']),
                'estado' => $payload['estado'],
                'usuario_id' => $payload['usuario_id'],
                'referencia' => $payload['referencia'],
                'created_at' => $payload['fecha_transferencia'],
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
                'message' => $this->databaseErrorMessage($exception, 'No se pudo registrar la transferencia.'),
            ], 409);
        }

        if (! is_int($transferId) || $transferId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo obtener el identificador de la transferencia creada.',
            ], 409);
        }

        $after = $this->snapshotTransfer($transferId);
        $this->writeAudit(
            $request,
            'insert',
            $transferId,
            null,
            $after !== null
                ? [
                    ...$after,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]
                : null,
            'Creacion de transferencia de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Transferencia registrada correctamente.',
        ], 201);
    }

    public function update(Request $request, int $transferencia): JsonResponse
    {
        $payload = $this->validatePayload($request);
        $before = $this->snapshotTransfer($transferencia);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La transferencia seleccionada no existe.',
            ], 404);
        }

        $stockBefore = null;
        $stockAfter = null;

        try {
            DB::beginTransaction();

            $current = DB::table('transferencias')
                ->where('id', '=', $transferencia)
                ->lockForUpdate()
                ->first([
                    'id',
                    'producto_id',
                    'almacen_origen_id',
                    'almacen_destino_id',
                    'cantidad',
                    'estado',
                ]);

            if ($current === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'La transferencia seleccionada no existe.',
                ], 404);
            }

            $reverseMutation = null;
            if (trim((string) $current->estado) === 'completada') {
                $reverseMutation = $this->applyTransferStockImpact(
                    (int) $current->almacen_origen_id,
                    (int) $current->almacen_destino_id,
                    (int) $current->producto_id,
                    (float) $current->cantidad,
                    true
                );
            }

            $applyMutation = null;
            if ($payload['estado'] === 'completada') {
                $applyMutation = $this->applyTransferStockImpact(
                    $payload['almacen_origen_id'],
                    $payload['almacen_destino_id'],
                    $payload['producto_id'],
                    $payload['cantidad'],
                    false
                );
            }

            DB::table('transferencias')
                ->where('id', '=', $transferencia)
                ->update([
                    'producto_id' => $payload['producto_id'],
                    'almacen_origen_id' => $payload['almacen_origen_id'],
                    'almacen_destino_id' => $payload['almacen_destino_id'],
                    'cantidad' => InventoryNumberFormatter::formatQuantity($payload['cantidad'], $payload['producto_unidad']),
                    'estado' => $payload['estado'],
                    'usuario_id' => $payload['usuario_id'],
                    'referencia' => $payload['referencia'],
                    'created_at' => $payload['fecha_transferencia'],
                ]);

            $stockBefore = [
                'reverse' => $reverseMutation !== null ? $reverseMutation['stock_before'] : null,
                'apply' => $applyMutation !== null ? $applyMutation['stock_before'] : null,
            ];
            $stockAfter = [
                'reverse' => $reverseMutation !== null ? $reverseMutation['stock_after'] : null,
                'apply' => $applyMutation !== null ? $applyMutation['stock_after'] : null,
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
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar la transferencia.'),
            ], 409);
        }

        $after = $this->snapshotTransfer($transferencia);
        $this->writeAudit(
            $request,
            'update',
            $transferencia,
            $before,
            $after !== null
                ? [
                    ...$after,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]
                : null,
            'Actualizacion de transferencia de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Transferencia actualizada correctamente.',
        ]);
    }

    public function destroy(Request $request, int $transferencia): JsonResponse
    {
        if (trim((string) $request->input('confirmation', '')) !== 'CONFIRMAR') {
            return response()->json([
                'ok' => false,
                'message' => 'Para eliminar esta transferencia debes escribir CONFIRMAR en mayuscula.',
            ], 422);
        }

        $before = $this->snapshotTransfer($transferencia);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La transferencia seleccionada no existe.',
            ], 404);
        }

        $stockBefore = null;
        $stockAfter = null;

        try {
            DB::beginTransaction();

            $current = DB::table('transferencias')
                ->where('id', '=', $transferencia)
                ->lockForUpdate()
                ->first([
                    'id',
                    'producto_id',
                    'almacen_origen_id',
                    'almacen_destino_id',
                    'cantidad',
                    'estado',
                ]);

            if ($current === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'La transferencia seleccionada no existe.',
                ], 404);
            }

            if (trim((string) $current->estado) === 'completada') {
                $stockMutation = $this->applyTransferStockImpact(
                    (int) $current->almacen_origen_id,
                    (int) $current->almacen_destino_id,
                    (int) $current->producto_id,
                    (float) $current->cantidad,
                    true
                );
                $stockBefore = $stockMutation['stock_before'];
                $stockAfter = $stockMutation['stock_after'];
            }

            DB::table('transferencias')
                ->where('id', '=', $transferencia)
                ->delete();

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
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar la transferencia.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'delete',
            $transferencia,
            [
                ...$before,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
            ],
            null,
            'Eliminacion de transferencia de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Transferencia eliminada correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $payload = $request->validate([
            'producto_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(static function ($query): void {
                    $query->where('tipo_producto', 'simple');
                }),
            ],
            'almacen_origen_id' => [
                'required',
                'integer',
                Rule::exists('almacenes', 'id')->where(static fn ($query) => $query->where('activo', 1)),
            ],
            'almacen_destino_id' => [
                'required',
                'integer',
                Rule::exists('almacenes', 'id')->where(static fn ($query) => $query->where('activo', 1)),
            ],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'estado' => ['required', 'string', Rule::in(self::STATES)],
            'referencia' => ['nullable', 'string', 'max:255'],
            'fecha_transferencia' => ['nullable', 'date_format:Y-m-d\\TH:i'],
        ], [
            'producto_id.required' => 'Debes seleccionar un producto.',
            'producto_id.exists' => 'El producto seleccionado no es valido para transferencias de inventario.',
            'almacen_origen_id.required' => 'Debes seleccionar el almacen origen.',
            'almacen_origen_id.exists' => 'El almacen origen debe existir y estar activo.',
            'almacen_destino_id.required' => 'Debes seleccionar el almacen destino.',
            'almacen_destino_id.exists' => 'El almacen destino debe existir y estar activo.',
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.numeric' => 'La cantidad debe ser numerica.',
            'cantidad.gt' => 'La cantidad debe ser mayor a cero.',
            'estado.required' => 'Debes seleccionar el estado de la transferencia.',
            'estado.in' => 'El estado seleccionado no es valido.',
            'referencia.max' => 'La referencia no puede superar 255 caracteres.',
            'fecha_transferencia.date_format' => 'La fecha de transferencia tiene un formato invalido.',
        ]);

        $originId = (int) $payload['almacen_origen_id'];
        $destinationId = (int) $payload['almacen_destino_id'];
        if ($originId === $destinationId) {
            throw ValidationException::withMessages([
                'almacen_destino_id' => 'El almacen destino debe ser distinto al almacen origen.',
            ]);
        }

        $unit = $this->resolveProductUnit((int) $payload['producto_id']);
        InventoryNumberFormatter::ensureQuantityMatchesUnit(
            $payload['cantidad'] ?? null,
            $unit,
            'cantidad',
            'La cantidad debe ser entera para la unidad seleccionada.'
        );

        $date = $this->parseTransferDate(isset($payload['fecha_transferencia']) ? (string) $payload['fecha_transferencia'] : null);

        return [
            'producto_id' => (int) $payload['producto_id'],
            'almacen_origen_id' => $originId,
            'almacen_destino_id' => $destinationId,
            'cantidad' => InventoryNumberFormatter::roundQuantity((float) $payload['cantidad'], $unit),
            'producto_unidad' => $unit,
            'estado' => trim((string) $payload['estado']),
            'referencia' => isset($payload['referencia']) && trim((string) $payload['referencia']) !== ''
                ? trim((string) $payload['referencia'])
                : null,
            'usuario_id' => $request->user() ? (int) $request->user()->id : null,
            'fecha_transferencia' => $date ?? now()->format('Y-m-d H:i:s'),
        ];
    }

    private function parseTransferDate(?string $value): ?string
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
            'fecha_transferencia' => 'La fecha de transferencia tiene un formato invalido.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function applyTransferStockImpact(
        int $originWarehouseId,
        int $destinationWarehouseId,
        int $productId,
        float $quantity,
        bool $reverse
    ): array {
        $unit = $this->resolveProductUnit($productId);
        $safeQuantity = InventoryNumberFormatter::roundQuantity(abs($quantity), $unit);
        if ($safeQuantity <= 0) {
            throw new RuntimeException('La cantidad de transferencia debe ser mayor a cero.');
        }

        if ($originWarehouseId === $destinationWarehouseId) {
            throw new RuntimeException('El almacen origen y destino no pueden ser iguales.');
        }

        $keys = [
            ['almacen_id' => $originWarehouseId, 'producto_id' => $productId],
            ['almacen_id' => $destinationWarehouseId, 'producto_id' => $productId],
        ];
        usort($keys, static function (array $a, array $b): int {
            if ($a['almacen_id'] === $b['almacen_id']) {
                return $a['producto_id'] <=> $b['producto_id'];
            }
            return $a['almacen_id'] <=> $b['almacen_id'];
        });

        $rowsByWarehouse = [];
        foreach ($keys as $key) {
            $row = $this->lockOrCreateStockRow((int) $key['almacen_id'], (int) $key['producto_id']);
            $rowsByWarehouse[(int) $key['almacen_id']] = $row;
        }

        $originRow = $rowsByWarehouse[$originWarehouseId] ?? null;
        $destinationRow = $rowsByWarehouse[$destinationWarehouseId] ?? null;
        if ($originRow === null || $destinationRow === null) {
            throw new RuntimeException('No fue posible preparar los registros de stock para la transferencia.');
        }

        $originOldQty = InventoryNumberFormatter::roundQuantity((float) $originRow->cantidad, $unit);
        $originOldCost = InventoryNumberFormatter::roundMoney((float) ($originRow->costo_promedio ?? 0));
        $destinationOldQty = InventoryNumberFormatter::roundQuantity((float) $destinationRow->cantidad, $unit);
        $destinationOldCost = InventoryNumberFormatter::roundMoney((float) ($destinationRow->costo_promedio ?? 0));

        $originDelta = $reverse ? $safeQuantity : ($safeQuantity * -1);
        $destinationDelta = $reverse ? ($safeQuantity * -1) : $safeQuantity;

        $originNewQty = InventoryNumberFormatter::roundQuantity($originOldQty + $originDelta, $unit);
        $destinationNewQty = InventoryNumberFormatter::roundQuantity($destinationOldQty + $destinationDelta, $unit);

        if ($originNewQty < 0) {
            throw new RuntimeException('La transferencia deja el stock origen en negativo.');
        }
        if ($destinationNewQty < 0) {
            throw new RuntimeException('No hay stock suficiente en el almacen destino para revertir la transferencia.');
        }

        if ((float) $originNewQty === 0.0) {
            $originNewQty = 0.0;
        }
        if ((float) $destinationNewQty === 0.0) {
            $destinationNewQty = 0.0;
        }

        DB::table('stock')
            ->where('almacen_id', '=', $originWarehouseId)
            ->where('producto_id', '=', $productId)
            ->update([
                'cantidad' => InventoryNumberFormatter::formatQuantity($originNewQty, $unit),
                'actualizado_en' => now(),
            ]);

        DB::table('stock')
            ->where('almacen_id', '=', $destinationWarehouseId)
            ->where('producto_id', '=', $productId)
            ->update([
                'cantidad' => InventoryNumberFormatter::formatQuantity($destinationNewQty, $unit),
                'actualizado_en' => now(),
            ]);

        return [
            'stock_before' => [
                'origen' => [
                    'almacen_id' => $originWarehouseId,
                    'producto_id' => $productId,
                    'cantidad' => InventoryNumberFormatter::formatQuantity($originOldQty, $unit),
                    'costo_promedio' => InventoryNumberFormatter::formatMoney($originOldCost),
                ],
                'destino' => [
                    'almacen_id' => $destinationWarehouseId,
                    'producto_id' => $productId,
                    'cantidad' => InventoryNumberFormatter::formatQuantity($destinationOldQty, $unit),
                    'costo_promedio' => InventoryNumberFormatter::formatMoney($destinationOldCost),
                ],
            ],
            'stock_after' => [
                'origen' => [
                    'almacen_id' => $originWarehouseId,
                    'producto_id' => $productId,
                    'cantidad' => InventoryNumberFormatter::formatQuantity($originNewQty, $unit),
                    'costo_promedio' => InventoryNumberFormatter::formatMoney($originOldCost),
                ],
                'destino' => [
                    'almacen_id' => $destinationWarehouseId,
                    'producto_id' => $productId,
                    'cantidad' => InventoryNumberFormatter::formatQuantity($destinationNewQty, $unit),
                    'costo_promedio' => InventoryNumberFormatter::formatMoney($destinationOldCost),
                ],
            ],
        ];
    }

    private function lockOrCreateStockRow(int $warehouseId, int $productId): object
    {
        $row = DB::table('stock')
            ->where('almacen_id', '=', $warehouseId)
            ->where('producto_id', '=', $productId)
            ->lockForUpdate()
            ->first(['almacen_id', 'producto_id', 'cantidad', 'costo_promedio']);

        if ($row !== null) {
            return $row;
        }

        DB::table('stock')->insert([
            'almacen_id' => $warehouseId,
            'producto_id' => $productId,
            'cantidad' => '0',
            'costo_promedio' => '0.00',
            'actualizado_en' => now(),
        ]);

        $newRow = DB::table('stock')
            ->where('almacen_id', '=', $warehouseId)
            ->where('producto_id', '=', $productId)
            ->lockForUpdate()
            ->first(['almacen_id', 'producto_id', 'cantidad', 'costo_promedio']);

        if ($newRow === null) {
            throw new RuntimeException('No se pudo inicializar el registro de stock para la transferencia.');
        }

        return $newRow;
    }

    private function stateLabel(string $state): string
    {
        return match ($state) {
            'iniciada' => 'Iniciada',
            'en_transito' => 'En transito',
            'completada' => 'Completada',
            'rechazada' => 'Rechazada',
            default => ucfirst($state),
        };
    }

    private function stateBadge(string $state): string
    {
        return match ($state) {
            'iniciada' => 'is-neutral',
            'en_transito' => 'is-warning',
            'completada' => 'is-success',
            'rechazada' => 'is-danger',
            default => 'is-neutral',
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
    private function snapshotTransfer(int $transferId): ?array
    {
        $row = DB::table('transferencias as t')
            ->join('productos as p', 'p.id', '=', 't.producto_id')
            ->join('almacenes as ao', 'ao.id', '=', 't.almacen_origen_id')
            ->join('almacenes as ad', 'ad.id', '=', 't.almacen_destino_id')
            ->leftJoin('users as u', 'u.id', '=', 't.usuario_id')
            ->where('t.id', '=', $transferId)
            ->first([
                't.id',
                't.cantidad',
                't.estado',
                't.referencia',
                't.created_at',
                'p.sku as producto_sku',
                'p.nombre as producto_nombre',
                'p.unidad as producto_unidad',
                'ao.codigo as origen_codigo',
                'ao.nombre as origen_nombre',
                'ad.codigo as destino_codigo',
                'ad.nombre as destino_nombre',
                'u.username as usuario_username',
            ]);

        if ($row === null) {
            return null;
        }

        $usuario = trim((string) ($row->usuario_username ?? ''));
        if ($usuario === '') {
            $usuario = null;
        }

        return [
            'id' => (int) $row->id,
            'producto' => trim((string) $row->producto_sku) . ' | ' . trim((string) $row->producto_nombre),
            'almacen_origen' => trim((string) $row->origen_codigo) . ' | ' . trim((string) $row->origen_nombre),
            'almacen_destino' => trim((string) $row->destino_codigo) . ' | ' . trim((string) $row->destino_nombre),
            'cantidad' => InventoryNumberFormatter::formatQuantity((float) $row->cantidad, $row->producto_unidad ?? null),
            'estado' => trim((string) $row->estado),
            'referencia' => $row->referencia !== null ? trim((string) $row->referencia) : null,
            'usuario' => $usuario,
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
        int $transferId,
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
            'tabla' => 'transferencias',
            'registro_id' => $transferId,
            'accion' => $action,
            'usuario_id' => $userId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'inventario.transferencias',
                'route' => $request->path(),
                'method' => $request->method(),
                'transferencia_id' => $transferId,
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
