<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PosSaleInventoryMovementService
{
    /**
     * @param  array<int, float|int|string|null>  $productDemand
     * @return array<int, array<string, mixed>>
     */
    public function consumeForSale(array $productDemand, ?int $preferredBranchId = null): array
    {
        $normalizedDemand = $this->normalizeDemand($productDemand);
        if ($normalizedDemand === []) {
            return [];
        }

        if (!Schema::hasTable('stock')) {
            throw ValidationException::withMessages([
                'items' => 'No se encontro la tabla de stock para descontar la venta emitida.',
            ]);
        }

        $productMeta = $this->loadProductMeta(array_keys($normalizedDemand));
        $stockRows = $this->fetchStockRows(array_keys($normalizedDemand), $preferredBranchId, true);
        $rowsByProduct = [];

        foreach ($stockRows as $row) {
            $productId = (int) ($row->producto_id ?? 0);
            if ($productId <= 0) {
                continue;
            }

            if (!isset($rowsByProduct[$productId])) {
                $rowsByProduct[$productId] = [];
            }

            $rowsByProduct[$productId][] = $row;
        }

        $consumptions = [];

        foreach ($normalizedDemand as $productId => $requiredQty) {
            $rows = $rowsByProduct[$productId] ?? [];
            $availableQty = round(collect($rows)->sum(static function ($row): float {
                return max(0, round((float) ($row->cantidad ?? 0), 4));
            }), 4);

            if ($availableQty + 0.0001 < $requiredQty) {
                $label = trim((string) ($productMeta[$productId]['label'] ?? ''));
                if ($label === '') {
                    $label = 'ID ' . $productId;
                }

                throw ValidationException::withMessages([
                    'items' => "Stock insuficiente para {$label}. Disponible: " . number_format($availableQty, 4, ',', '.'),
                ]);
            }

            $remaining = $requiredQty;

            foreach ($rows as $row) {
                $currentQty = round((float) ($row->cantidad ?? 0), 4);
                if ($currentQty <= 0 || $remaining <= 0.0001) {
                    continue;
                }

                $consumedQty = round(min($currentQty, $remaining), 4);
                $newQty = round(max(0, $currentQty - $consumedQty), 4);
                $updateData = [
                    'cantidad' => number_format($newQty, 4, '.', ''),
                ];

                if (Schema::hasColumn('stock', 'actualizado_en')) {
                    $updateData['actualizado_en'] = now();
                }

                if (Schema::hasColumn('stock', 'updated_at')) {
                    $updateData['updated_at'] = now();
                }

                DB::table('stock')
                    ->where('almacen_id', '=', (int) $row->almacen_id)
                    ->where('producto_id', '=', $productId)
                    ->update($updateData);

                $consumptions[] = [
                    'almacen_id' => (int) $row->almacen_id,
                    'producto_id' => $productId,
                    'cantidad' => $consumedQty,
                    'costo_unitario' => $this->resolveStockRowCost($row, (float) ($productMeta[$productId]['fallback_cost'] ?? 0)),
                    'producto_unidad' => $productMeta[$productId]['unit'] ?? null,
                ];

                $remaining = round($remaining - $consumedQty, 4);
            }

            if ($remaining > 0.0001) {
                $label = trim((string) ($productMeta[$productId]['label'] ?? ''));
                if ($label === '') {
                    $label = 'ID ' . $productId;
                }

                throw ValidationException::withMessages([
                    'items' => "No se pudo descontar completamente el stock de {$label}. Reintenta la venta.",
                ]);
            }
        }

        return $this->mergeConsumptions($consumptions);
    }

    /**
     * @param  array<int, array<string, mixed>>  $consumptions
     */
    public function writeSaleOutputMovements(
        array $consumptions,
        string $referenceDocument,
        ?int $userId = null,
        ?string $movementDate = null,
        ?string $motivo = null
    ): int {
        if ($consumptions === [] || !Schema::hasTable('inventario_movimientos')) {
            return 0;
        }

        $reference = trim($referenceDocument);
        if ($reference === '') {
            return 0;
        }

        $columns = array_flip(Schema::getColumnListing('inventario_movimientos'));
        $rows = [];
        $createdAt = $this->normalizeMovementDate($movementDate);
        $safeMotivo = trim((string) $motivo) !== ''
            ? trim((string) $motivo)
            : 'Salida por venta POS emitida';

        foreach ($this->mergeConsumptions($consumptions) as $consumption) {
            $productId = (int) ($consumption['producto_id'] ?? 0);
            $warehouseId = (int) ($consumption['almacen_id'] ?? 0);
            if ($productId <= 0 || $warehouseId <= 0) {
                continue;
            }

            $unit = $consumption['producto_unidad'] ?? null;
            $qty = InventoryNumberFormatter::roundQuantity((float) ($consumption['cantidad'] ?? 0), is_string($unit) ? $unit : null);
            if ($qty <= 0) {
                continue;
            }

            $cost = round((float) ($consumption['costo_unitario'] ?? 0), 4);
            $data = [
                'almacen_id' => $warehouseId,
                'producto_id' => $productId,
                'tipo' => 'salida',
                'motivo' => $safeMotivo,
                'referencia_documento' => $reference,
                'cantidad' => InventoryNumberFormatter::formatQuantity($qty, is_string($unit) ? $unit : null),
                'costo_unitario' => number_format($cost, 4, '.', ''),
                'total' => number_format(round($qty * $cost, 4), 4, '.', ''),
                'usuario_id' => $userId !== null && $userId > 0 ? $userId : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
            $rows[] = array_intersect_key($data, $columns);
        }

        if ($rows === []) {
            return 0;
        }

        DB::table('inventario_movimientos')->insert($rows);

        return count($rows);
    }

    /**
     * @return array<string, int>
     */
    public function repairEmittedPosSaleMovements(?int $saleId = null, ?callable $logger = null): array
    {
        $stats = [
            'sales_scanned' => 0,
            'sales_inserted' => 0,
            'sales_updated' => 0,
            'movements_inserted' => 0,
            'movements_updated' => 0,
            'sales_skipped' => 0,
        ];

        if (!Schema::hasTable('ventas') || !Schema::hasTable('ventas_detalle') || !Schema::hasTable('inventario_movimientos')) {
            return $stats;
        }

        $salesQuery = DB::table('ventas as v')
            ->where('v.estado', '=', 'emitida');

        if ($saleId !== null && $saleId > 0) {
            $salesQuery->where('v.id', '=', $saleId);
        }

        if (Schema::hasColumn('ventas', 'equipo_id')) {
            $salesQuery->where(function ($builder): void {
                $builder
                    ->whereNotNull('v.equipo_id')
                    ->orWhere('v.documento_numero', 'like', 'TKT-%');
            });
        } else {
            $salesQuery->where('v.documento_numero', 'like', 'TKT-%');
        }

        $sales = $salesQuery
            ->orderBy('v.id')
            ->get([
                'v.id',
                'v.sucursal_id',
                'v.usuario_id',
                'v.documento_numero',
                'v.fecha',
            ]);

        if ($sales->isEmpty()) {
            return $stats;
        }

        DB::transaction(function () use ($sales, $logger, &$stats): void {
            foreach ($sales as $sale) {
                $stats['sales_scanned']++;
                $documentNumber = trim((string) ($sale->documento_numero ?? ''));
                if ($documentNumber === '') {
                    $stats['sales_skipped']++;
                    $this->logRepair($logger, 'Venta #' . (int) $sale->id . ': omitida por no tener documento.');
                    continue;
                }

                $existingRows = DB::table('inventario_movimientos')
                    ->where('tipo', '=', 'salida')
                    ->where('referencia_documento', '=', $documentNumber)
                    ->get([
                        'id',
                        'almacen_id',
                        'producto_id',
                        'cantidad',
                        'costo_unitario',
                        'total',
                    ]);

                if ($existingRows->isNotEmpty()) {
                    $updatedForSale = 0;
                    $productMeta = $this->loadProductMeta(
                        $existingRows
                            ->pluck('producto_id')
                            ->map(static fn ($id): int => (int) $id)
                            ->filter(static fn (int $id): bool => $id > 0)
                            ->unique()
                            ->values()
                            ->all()
                    );

                    foreach ($existingRows as $row) {
                        $productId = (int) ($row->producto_id ?? 0);
                        if ($productId <= 0) {
                            continue;
                        }

                        $currentCost = round((float) ($row->costo_unitario ?? 0), 4);
                        $currentTotal = round((float) ($row->total ?? 0), 4);
                        if ($currentCost > 0 && $currentTotal > 0) {
                            continue;
                        }

                        $unit = $productMeta[$productId]['unit'] ?? null;
                        $qty = InventoryNumberFormatter::roundQuantity((float) ($row->cantidad ?? 0), $unit);
                        if ($qty <= 0) {
                            continue;
                        }

                        $cost = $this->resolveWarehouseProductCost(
                            (int) ($row->almacen_id ?? 0),
                            $productId,
                            (float) ($productMeta[$productId]['fallback_cost'] ?? 0)
                        );

                        DB::table('inventario_movimientos')
                            ->where('id', '=', (int) $row->id)
                            ->update([
                                'costo_unitario' => number_format($cost, 4, '.', ''),
                                'total' => number_format(round($qty * $cost, 4), 4, '.', ''),
                            ]);

                        $updatedForSale++;
                        $stats['movements_updated']++;
                    }

                    if ($updatedForSale > 0) {
                        $stats['sales_updated']++;
                        $this->logRepair(
                            $logger,
                            $documentNumber . ': actualizados ' . $updatedForSale . ' movimientos con costo y total.'
                        );
                    }

                    continue;
                }

                $demand = $this->resolveSaleProductDemand((int) $sale->id);
                if ($demand === []) {
                    $stats['sales_skipped']++;
                    $this->logRepair($logger, $documentNumber . ': omitida porque no tiene productos inventariables.');
                    continue;
                }

                $expandedDemand = $this->expandDemand($demand, false);
                $consumptions = $this->buildSyntheticConsumptions(
                    $expandedDemand,
                    isset($sale->sucursal_id) ? (int) $sale->sucursal_id : null
                );

                $inserted = $this->writeSaleOutputMovements(
                    $consumptions,
                    $documentNumber,
                    isset($sale->usuario_id) ? (int) $sale->usuario_id : null,
                    $sale->fecha !== null ? (string) $sale->fecha : null,
                    'Salida recuperada por sincronizacion POS'
                );

                if ($inserted > 0) {
                    $stats['sales_inserted']++;
                    $stats['movements_inserted'] += $inserted;
                    $this->logRepair($logger, $documentNumber . ': insertados ' . $inserted . ' movimientos faltantes.');
                    continue;
                }

                $stats['sales_skipped']++;
                $this->logRepair($logger, $documentNumber . ': no se pudo reconstruir el movimiento.');
            }
        });

        return $stats;
    }

    /**
     * @param  array<int, float|int|string|null>  $requested
     * @return array<int, float>
     */
    private function expandDemand(array $requested, bool $strict = true): array
    {
        $normalizedRequested = $this->normalizeDemand($requested);
        if ($normalizedRequested === []) {
            return [];
        }

        $composition = $this->resolveProductCompositionMap(array_keys($normalizedRequested));
        $expanded = [];

        foreach ($normalizedRequested as $productId => $qty) {
            $meta = $composition[$productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );

            if (!$isComponentDriven) {
                $expanded[$productId] = round((float) ($expanded[$productId] ?? 0) + $qty, 4);
                continue;
            }

            $components = is_array($meta['componentes'] ?? null) ? $meta['componentes'] : [];
            if ($components === []) {
                if ($strict) {
                    $productName = trim((string) ($meta['nombre'] ?? ''));
                    $label = $productName !== '' ? $productName : ('ID ' . $productId);

                    throw ValidationException::withMessages([
                        'items' => "El producto compuesto {$label} no tiene componentes definidos.",
                    ]);
                }

                $expanded[$productId] = round((float) ($expanded[$productId] ?? 0) + $qty, 4);
                continue;
            }

            foreach ($components as $componentProductId => $requiredQtyPerUnit) {
                $componentId = (int) $componentProductId;
                $requiredPerUnit = round((float) $requiredQtyPerUnit, 4);
                if ($componentId <= 0 || $requiredPerUnit <= 0) {
                    continue;
                }

                $requiredTotal = round($qty * $requiredPerUnit, 4);
                if ($requiredTotal <= 0) {
                    continue;
                }

                $expanded[$componentId] = round((float) ($expanded[$componentId] ?? 0) + $requiredTotal, 4);
            }
        }

        return $this->normalizeDemand($expanded);
    }

    /**
     * @param  array<int>  $productIds
     * @return array<int, array<string, mixed>>
     */
    private function resolveProductCompositionMap(array $productIds): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($safeIds === [] || !Schema::hasTable('productos')) {
            return [];
        }

        $products = DB::table('productos')
            ->whereIn('id', $safeIds)
            ->get(['id', 'nombre', 'tipo_producto', 'modo_composicion']);

        $composition = [];
        $componentDrivenIds = [];

        foreach ($products as $row) {
            $productId = (int) $row->id;
            $tipo = trim((string) ($row->tipo_producto ?? 'simple'));
            $modo = trim((string) ($row->modo_composicion ?? 'stock_propio'));
            $composition[$productId] = [
                'id' => $productId,
                'nombre' => trim((string) ($row->nombre ?? '')),
                'tipo_producto' => $tipo,
                'modo_composicion' => $modo,
                'componentes' => [],
            ];

            if ($this->isComponentDrivenProduct($tipo, $modo)) {
                $componentDrivenIds[] = $productId;
            }
        }

        if ($componentDrivenIds === [] || !Schema::hasTable('producto_componentes')) {
            return $composition;
        }

        $componentRows = DB::table('producto_componentes')
            ->whereIn('producto_padre_id', $componentDrivenIds)
            ->get(['producto_padre_id', 'producto_componente_id', 'cantidad', 'merma_pct']);

        foreach ($componentRows as $row) {
            $parentId = (int) $row->producto_padre_id;
            $componentId = (int) $row->producto_componente_id;
            if ($parentId <= 0 || $componentId <= 0 || !isset($composition[$parentId])) {
                continue;
            }

            $baseQty = round((float) ($row->cantidad ?? 0), 4);
            $mermaPct = round((float) ($row->merma_pct ?? 0), 2);
            $requiredPerUnit = round($baseQty * (1 + ($mermaPct / 100)), 4);
            if ($requiredPerUnit <= 0) {
                continue;
            }

            $current = round((float) ($composition[$parentId]['componentes'][$componentId] ?? 0), 4);
            $composition[$parentId]['componentes'][$componentId] = round($current + $requiredPerUnit, 4);
        }

        return $composition;
    }

    private function isComponentDrivenProduct($tipoProducto, $modoComposicion): bool
    {
        $tipo = Str::lower(trim((string) $tipoProducto));
        $modo = Str::lower(trim((string) $modoComposicion));
        if ($tipo !== 'compuesto') {
            return false;
        }

        return $modo === 'descontar_componentes' || $modo === 'stock_propio' || $modo === '';
    }

    /**
     * @param  array<int, float|int|string|null>  $productDemand
     * @return array<int, float>
     */
    private function normalizeDemand(array $productDemand): array
    {
        return collect($productDemand)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
    }

    /**
     * @param  array<int>  $productIds
     * @return array<int, array<string, mixed>>
     */
    private function loadProductMeta(array $productIds): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($safeIds === [] || !Schema::hasTable('productos')) {
            return [];
        }

        $select = ['id', 'nombre', 'unidad'];
        $costColumns = [];

        foreach (['costo_base', 'costo_promedio', 'costo'] as $column) {
            if (!Schema::hasColumn('productos', $column)) {
                continue;
            }

            $select[] = $column;
            $costColumns[] = $column;
        }

        $rows = DB::table('productos')
            ->whereIn('id', $safeIds)
            ->get($select);

        $meta = [];

        foreach ($rows as $row) {
            $productId = (int) $row->id;
            $fallbackCost = 0.0;

            foreach ($costColumns as $column) {
                $value = round((float) ($row->{$column} ?? 0), 4);
                if ($value > 0) {
                    $fallbackCost = $value;
                    break;
                }
            }

            $meta[$productId] = [
                'label' => trim((string) ($row->nombre ?? '')),
                'unit' => ProductUnitCatalog::normalize($row->unidad !== null ? (string) $row->unidad : null),
                'fallback_cost' => $fallbackCost,
            ];
        }

        return $meta;
    }

    /**
     * @param  array<int>  $productIds
     * @return array<int, object>
     */
    private function fetchStockRows(array $productIds, ?int $preferredBranchId = null, bool $lockForUpdate = false): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($safeIds === [] || !Schema::hasTable('stock')) {
            return [];
        }

        $query = DB::table('stock as st')
            ->whereIn('st.producto_id', $safeIds);

        if (Schema::hasTable('almacenes')) {
            $query->leftJoin('almacenes as a', 'a.id', '=', 'st.almacen_id');

            if (Schema::hasColumn('almacenes', 'sucursal_id') && $preferredBranchId !== null && $preferredBranchId > 0) {
                $query->orderByRaw('CASE WHEN a.sucursal_id = ? THEN 0 ELSE 1 END', [$preferredBranchId]);
            }

            if (Schema::hasColumn('almacenes', 'activo')) {
                $query->orderByDesc('a.activo');
            }

            foreach (['predeterminado', 'principal', 'es_principal'] as $column) {
                if (Schema::hasColumn('almacenes', $column)) {
                    $query->orderByDesc('a.' . $column);
                }
            }

            if (Schema::hasColumn('almacenes', 'orden')) {
                $query->orderBy('a.orden');
            }

            if (Schema::hasColumn('almacenes', 'nombre')) {
                $query->orderBy('a.nombre');
            }
        }

        $select = [
            'st.almacen_id',
            'st.producto_id',
            'st.cantidad',
        ];

        if (Schema::hasColumn('stock', 'costo_promedio')) {
            $select[] = 'st.costo_promedio';
        }

        $query->select($select)
            ->orderBy('st.producto_id')
            ->orderBy('st.almacen_id');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $consumptions
     * @return array<int, array<string, mixed>>
     */
    private function mergeConsumptions(array $consumptions): array
    {
        $merged = [];

        foreach ($consumptions as $row) {
            $warehouseId = (int) ($row['almacen_id'] ?? 0);
            $productId = (int) ($row['producto_id'] ?? 0);
            $cost = round((float) ($row['costo_unitario'] ?? 0), 4);
            $unit = is_string($row['producto_unidad'] ?? null) ? (string) $row['producto_unidad'] : null;

            if ($warehouseId <= 0 || $productId <= 0) {
                continue;
            }

            $key = implode('|', [
                $warehouseId,
                $productId,
                number_format($cost, 4, '.', ''),
                $unit ?? '',
            ]);

            if (!isset($merged[$key])) {
                $merged[$key] = [
                    'almacen_id' => $warehouseId,
                    'producto_id' => $productId,
                    'cantidad' => 0.0,
                    'costo_unitario' => $cost,
                    'producto_unidad' => $unit,
                ];
            }

            $merged[$key]['cantidad'] = round(
                (float) $merged[$key]['cantidad'] + (float) ($row['cantidad'] ?? 0),
                4
            );
        }

        return array_values($merged);
    }

    private function resolveStockRowCost(object|null $row, float $fallbackCost): float
    {
        if ($row !== null && property_exists($row, 'costo_promedio')) {
            $stockCost = round((float) ($row->costo_promedio ?? 0), 4);
            if ($stockCost > 0) {
                return $stockCost;
            }
        }

        return round(max(0, $fallbackCost), 4);
    }

    private function normalizeMovementDate(?string $movementDate): string
    {
        $raw = trim((string) $movementDate);
        if ($raw === '') {
            return now()->format('Y-m-d H:i:s');
        }

        $timestamp = strtotime($raw);

        return $timestamp !== false
            ? date('Y-m-d H:i:s', $timestamp)
            : now()->format('Y-m-d H:i:s');
    }

    /**
     * @return array<int, float>
     */
    private function resolveSaleProductDemand(int $saleId): array
    {
        if ($saleId <= 0 || !Schema::hasTable('ventas_detalle')) {
            return [];
        }

        $rows = DB::table('ventas_detalle')
            ->where('venta_id', '=', $saleId)
            ->whereNotNull('producto_id')
            ->get(['producto_id', 'cantidad']);

        $demand = [];

        foreach ($rows as $row) {
            $productId = (int) ($row->producto_id ?? 0);
            $qty = round((float) ($row->cantidad ?? 0), 4);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            $demand[$productId] = round((float) ($demand[$productId] ?? 0) + $qty, 4);
        }

        return $this->normalizeDemand($demand);
    }

    /**
     * @param  array<int, float>  $productDemand
     * @return array<int, array<string, mixed>>
     */
    private function buildSyntheticConsumptions(array $productDemand, ?int $preferredBranchId = null): array
    {
        $normalizedDemand = $this->normalizeDemand($productDemand);
        if ($normalizedDemand === []) {
            return [];
        }

        $productMeta = $this->loadProductMeta(array_keys($normalizedDemand));
        $stockRows = $this->fetchStockRows(array_keys($normalizedDemand), $preferredBranchId, false);
        $rowsByProduct = [];

        foreach ($stockRows as $row) {
            $productId = (int) ($row->producto_id ?? 0);
            if ($productId <= 0) {
                continue;
            }

            if (!isset($rowsByProduct[$productId])) {
                $rowsByProduct[$productId] = [];
            }

            $rowsByProduct[$productId][] = $row;
        }

        $fallbackWarehouseId = $this->resolvePreferredWarehouseId($preferredBranchId);
        $consumptions = [];

        foreach ($normalizedDemand as $productId => $requiredQty) {
            $rows = $rowsByProduct[$productId] ?? [];
            $remaining = $requiredQty;

            foreach ($rows as $row) {
                $availableQty = max(0, round((float) ($row->cantidad ?? 0), 4));
                if ($availableQty <= 0 || $remaining <= 0.0001) {
                    continue;
                }

                $assignedQty = round(min($availableQty, $remaining), 4);
                $consumptions[] = [
                    'almacen_id' => (int) $row->almacen_id,
                    'producto_id' => $productId,
                    'cantidad' => $assignedQty,
                    'costo_unitario' => $this->resolveStockRowCost($row, (float) ($productMeta[$productId]['fallback_cost'] ?? 0)),
                    'producto_unidad' => $productMeta[$productId]['unit'] ?? null,
                ];
                $remaining = round($remaining - $assignedQty, 4);
            }

            if ($remaining <= 0.0001) {
                continue;
            }

            $primaryRow = $rows[0] ?? null;
            $warehouseId = $primaryRow !== null
                ? (int) ($primaryRow->almacen_id ?? 0)
                : $fallbackWarehouseId;

            if ($warehouseId <= 0) {
                continue;
            }

            $consumptions[] = [
                'almacen_id' => $warehouseId,
                'producto_id' => $productId,
                'cantidad' => $remaining,
                'costo_unitario' => $this->resolveStockRowCost($primaryRow, (float) ($productMeta[$productId]['fallback_cost'] ?? 0)),
                'producto_unidad' => $productMeta[$productId]['unit'] ?? null,
            ];
        }

        return $this->mergeConsumptions($consumptions);
    }

    private function resolvePreferredWarehouseId(?int $branchId = null): int
    {
        if (!Schema::hasTable('almacenes')) {
            return 0;
        }

        $query = DB::table('almacenes');

        if (Schema::hasColumn('almacenes', 'activo')) {
            $query->where('activo', '=', 1);
        }

        if (Schema::hasColumn('almacenes', 'sucursal_id') && $branchId !== null && $branchId > 0) {
            $query->orderByRaw('CASE WHEN sucursal_id = ? THEN 0 ELSE 1 END', [$branchId]);
        }

        foreach (['predeterminado', 'principal', 'es_principal'] as $column) {
            if (Schema::hasColumn('almacenes', $column)) {
                $query->orderByDesc($column);
            }
        }

        if (Schema::hasColumn('almacenes', 'orden')) {
            $query->orderBy('orden');
        }

        $id = $query->orderBy('id')->value('id');

        return $id !== null ? (int) $id : 0;
    }

    private function resolveWarehouseProductCost(int $warehouseId, int $productId, float $fallbackCost = 0.0): float
    {
        if ($productId <= 0 || !Schema::hasTable('stock') || !Schema::hasColumn('stock', 'costo_promedio')) {
            return round(max(0, $fallbackCost), 4);
        }

        $query = DB::table('stock')
            ->where('producto_id', '=', $productId);

        if ($warehouseId > 0) {
            $query->where('almacen_id', '=', $warehouseId);
        }

        $cost = $query->value('costo_promedio');
        $resolved = round((float) ($cost ?? 0), 4);

        if ($resolved > 0) {
            return $resolved;
        }

        return round(max(0, $fallbackCost), 4);
    }

    private function logRepair(?callable $logger, string $message): void
    {
        if ($logger === null) {
            return;
        }

        $logger($message);
    }
}
