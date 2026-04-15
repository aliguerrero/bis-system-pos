<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\CurrencyRateService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class IgtfMovimientoController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(private readonly CurrencyRateService $currencyRateService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $rowPaginator = $this->resolveRowsPaginator($filters, $request);
        $rows = $rowPaginator->items();
        $summary = $this->resolveSummary($filters);

        return view('ventas.igtf.index', [
            'filters' => $filters,
            'rows' => $rows,
            'rowPaginator' => $rowPaginator,
            'summary' => $summary,
            'branches' => $this->resolveBranchesForPage(),
            'rules' => $this->resolveRulesForPage(),
            'currencyOptions' => $this->resolveCurrencyOptions(),
            'configRulesUrl' => route('config.maestras.index', ['table' => 'igtf_reglas']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        $today = now()->format('Y-m-d');
        $currency = trim((string) $request->query('moneda', ''));

        return [
            'sucursal_id' => (int) $request->integer('sucursal_id', 0),
            'regla_id' => (int) $request->integer('regla_id', 0),
            'moneda' => $currency !== '' ? $this->currencyRateService->normalizeCurrency($currency) : '',
            'q' => trim((string) $request->query('q', '')),
            'desde' => trim((string) $request->query('desde', $today)),
            'hasta' => trim((string) $request->query('hasta', $today)),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function resolveRowsPaginator(array $filters, Request $request): LengthAwarePaginator
    {
        $rows = $this->resolveEffectiveRows($filters)
            ->sortByDesc('sort_timestamp')
            ->values();
        $page = max(1, (int) $request->integer('page', 1));

        return new LengthAwarePaginator(
            $rows->forPage($page, self::PER_PAGE)->values(),
            $rows->count(),
            self::PER_PAGE,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function resolveSummary(array $filters): array
    {
        $rows = $this->resolveEffectiveRows($filters);
        $currencies = $rows->pluck('moneda')->filter()->unique()->values();
        $totalAmount = round((float) $rows->sum('monto'), 2);
        $totalBase = round((float) $rows->sum('base'), 2);
        $singleCurrency = $currencies->count() === 1 ? (string) $currencies->first() : null;
        $weightedRate = $singleCurrency !== null && $totalBase > 0
            ? round(($totalAmount / $totalBase) * 100, 4)
            : null;
        $totalUsd = $this->sumConverted($rows, 'USD');
        $totalVes = $this->sumConverted($rows, 'VES');

        $currencyTotals = $rows
            ->groupBy('moneda')
            ->map(function (Collection $currencyRows, string $currency): array {
                $base = round((float) $currencyRows->sum('base'), 2);
                $amount = round((float) $currencyRows->sum('monto'), 2);

                return [
                    'moneda' => $currency,
                    'count' => $currencyRows->count(),
                    'base_label' => $this->formatCurrencyAmount($base, $currency),
                    'amount_label' => $this->formatCurrencyAmount($amount, $currency),
                    'amount_equivalences' => $this->formatEquivalences($amount, $currency),
                ];
            })
            ->sortKeys()
            ->values()
            ->all();

        return [
            'count' => $rows->count(),
            'ledger_count' => $rows->where('source', 'ledger')->count(),
            'sales_count' => $rows->where('source', 'venta')->count(),
            'total_base_label' => $singleCurrency !== null ? $this->formatCurrencyAmount($totalBase, $singleCurrency) : 'Ver desglose',
            'total_igtf_label' => $singleCurrency !== null ? $this->formatCurrencyAmount($totalAmount, $singleCurrency) : 'Ver desglose',
            'total_igtf_equivalences' => collect([
                $totalUsd !== null ? $this->formatCurrencyAmount($totalUsd, 'USD') : null,
                $totalVes !== null ? $this->formatCurrencyAmount($totalVes, 'VES') : null,
            ])->filter()->values()->all(),
            'weighted_rate_label' => $weightedRate !== null ? number_format($weightedRate, 4, ',', '.') . '%' : 'N/D',
            'currency_totals' => $currencyTotals,
            'rules_total' => $this->countRules(false),
            'rules_active' => $this->countRules(true),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveEffectiveRows(array $filters): Collection
    {
        return $this->resolveLedgerRows($filters)
            ->merge($this->resolveSaleFallbackRows($filters))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveLedgerRows(array $filters): Collection
    {
        if (!Schema::hasTable('igtf_movimientos')) {
            return collect();
        }

        $query = DB::table('igtf_movimientos as im')
            ->leftJoin('ventas as v', 'v.id', '=', 'im.venta_id')
            ->leftJoin('documentos_fiscales as df', 'df.id', '=', 'im.documento_id')
            ->leftJoin('igtf_reglas as ir', 'ir.id', '=', 'im.regla_id')
            ->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id');

        if (($filters['sucursal_id'] ?? 0) > 0) {
            $query->where('v.sucursal_id', '=', (int) $filters['sucursal_id']);
        }
        if (($filters['regla_id'] ?? 0) > 0) {
            $query->where('im.regla_id', '=', (int) $filters['regla_id']);
        }
        if (($filters['moneda'] ?? '') !== '') {
            $query->whereRaw('UPPER(COALESCE(im.moneda, v.moneda, ?)) = ?', ['VES', (string) $filters['moneda']]);
        }
        if (($filters['desde'] ?? '') !== '') {
            $query->whereDate('im.created_at', '>=', (string) $filters['desde']);
        }
        if (($filters['hasta'] ?? '') !== '') {
            $query->whereDate('im.created_at', '<=', (string) $filters['hasta']);
        }
        if (($filters['q'] ?? '') !== '') {
            $search = (string) $filters['q'];
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('im.id', 'like', "%{$search}%")
                    ->orWhere('v.documento_numero', 'like', "%{$search}%")
                    ->orWhere('df.correlativo', 'like', "%{$search}%")
                    ->orWhere('ir.nombre', 'like', "%{$search}%");
            });
        }

        return $query
            ->select([
                'im.id',
                'im.venta_id',
                'im.documento_id',
                'im.regla_id',
                'im.monto_base',
                'im.porcentaje',
                'im.monto_calculado',
                'im.moneda',
                'im.created_at',
                'v.documento_numero',
                'v.fecha as venta_fecha',
                'v.moneda as venta_moneda',
                'v.total as venta_total',
                'v.estado as venta_estado',
                'df.tipo as documento_tipo',
                'df.correlativo',
                'df.estado as documento_estado',
                'df.emitido_at',
                'ir.nombre as regla_nombre',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ])
            ->orderByDesc('im.created_at')
            ->orderByDesc('im.id')
            ->limit(300)
            ->get()
            ->map(fn ($row): array => $this->normalizeLedgerRow($row));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveSaleFallbackRows(array $filters): Collection
    {
        if (!Schema::hasTable('ventas')) {
            return collect();
        }
        if (($filters['regla_id'] ?? 0) > 0) {
            return collect();
        }

        $representedSaleIds = Schema::hasTable('igtf_movimientos')
            ? DB::table('igtf_movimientos')->whereNotNull('venta_id')->pluck('venta_id')->filter()->map(fn ($id): int => (int) $id)->all()
            : [];

        $query = DB::table('ventas as v')
            ->leftJoin('documentos_fiscales as df', 'df.venta_id', '=', 'v.id')
            ->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id')
            ->where(function ($builder): void {
                $builder->where('v.igtf', '>', 0);
                if (Schema::hasColumn('ventas', 'igtf_usd')) {
                    $builder->orWhere('v.igtf_usd', '>', 0);
                }
            });

        if ($representedSaleIds !== []) {
            $query->whereNotIn('v.id', $representedSaleIds);
        }
        if (($filters['sucursal_id'] ?? 0) > 0) {
            $query->where('v.sucursal_id', '=', (int) $filters['sucursal_id']);
        }
        if (($filters['moneda'] ?? '') !== '') {
            $query->whereRaw('UPPER(COALESCE(v.moneda, ?)) = ?', ['VES', (string) $filters['moneda']]);
        }
        if (($filters['desde'] ?? '') !== '') {
            $query->whereDate('v.fecha', '>=', (string) $filters['desde']);
        }
        if (($filters['hasta'] ?? '') !== '') {
            $query->whereDate('v.fecha', '<=', (string) $filters['hasta']);
        }
        if (($filters['q'] ?? '') !== '') {
            $search = (string) $filters['q'];
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('v.id', 'like', "%{$search}%")
                    ->orWhere('v.documento_numero', 'like', "%{$search}%")
                    ->orWhere('df.correlativo', 'like', "%{$search}%");
            });
        }

        return $query
            ->select([
                'v.id',
                'v.documento_numero',
                'v.fecha',
                'v.moneda',
                'v.total',
                'v.igtf',
                'v.igtf_usd',
                'v.estado',
                'df.id as documento_id',
                'df.tipo as documento_tipo',
                'df.correlativo',
                'df.estado as documento_estado',
                'df.emitido_at',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ])
            ->orderByDesc('v.fecha')
            ->orderByDesc('v.id')
            ->limit(300)
            ->get()
            ->map(fn ($row): array => $this->normalizeSaleRow($row));
    }

    private function normalizeLedgerRow(object $row): array
    {
        $currency = $this->currencyRateService->normalizeCurrency((string) ($row->moneda ?: $row->venta_moneda ?: 'VES'));
        $amount = round((float) ($row->monto_calculado ?? 0), 2);
        $base = round((float) ($row->monto_base ?? 0), 2);
        $created = $this->parseDate($row->created_at ?? null) ?? $this->parseDate($row->emitido_at ?? null) ?? $this->parseDate($row->venta_fecha ?? null);

        return [
            'id' => (int) $row->id,
            'key' => 'ledger-' . (int) $row->id,
            'source' => 'ledger',
            'source_label' => 'Movimiento IGTF',
            'source_tone' => 'ledger',
            'venta_id' => $row->venta_id !== null ? (int) $row->venta_id : null,
            'documento_id' => $row->documento_id !== null ? (int) $row->documento_id : null,
            'regla_id' => $row->regla_id !== null ? (int) $row->regla_id : null,
            'regla_nombre' => trim((string) ($row->regla_nombre ?? 'Regla no registrada')) ?: 'Regla no registrada',
            'documento_label' => $this->buildDocumentLabel($row->documento_tipo ?? null, $row->correlativo ?? null, $row->documento_numero ?? null, $row->venta_id ?? null),
            'venta_label' => $row->venta_id !== null ? 'Venta #' . (int) $row->venta_id : 'Sin venta vinculada',
            'estado_label' => trim((string) ($row->documento_estado ?? $row->venta_estado ?? 'N/D')) ?: 'N/D',
            'sucursal_label' => $this->buildBranchLabel($row->sucursal_codigo ?? null, $row->sucursal_nombre ?? null),
            'moneda' => $currency,
            'base' => $base,
            'base_label' => $this->formatCurrencyAmount($base, $currency),
            'porcentaje' => $row->porcentaje !== null ? round((float) $row->porcentaje, 4) : null,
            'porcentaje_label' => $row->porcentaje !== null ? number_format((float) $row->porcentaje, 4, ',', '.') . '%' : 'N/D',
            'monto' => $amount,
            'monto_label' => $this->formatCurrencyAmount($amount, $currency),
            'equivalencias' => $this->formatEquivalences($amount, $currency),
            'fecha' => $created?->format('d/m/Y H:i') ?? 'N/D',
            'fecha_iso' => $created?->format('Y-m-d H:i:s') ?? '',
            'sort_timestamp' => $created?->getTimestamp() ?? 0,
        ];
    }

    private function normalizeSaleRow(object $row): array
    {
        $currency = $this->currencyRateService->normalizeCurrency((string) ($row->moneda ?: 'VES'));
        $amount = round((float) ($row->igtf ?? 0), 2);
        if ($amount <= 0 && $currency === 'USD') {
            $amount = round((float) ($row->igtf_usd ?? 0), 2);
        }
        $base = round((float) ($row->total ?? 0), 2);
        $created = $this->parseDate($row->fecha ?? null) ?? $this->parseDate($row->emitido_at ?? null);

        return [
            'id' => (int) $row->id,
            'key' => 'venta-' . (int) $row->id,
            'source' => 'venta',
            'source_label' => 'Venta con IGTF',
            'source_tone' => 'sale',
            'venta_id' => (int) $row->id,
            'documento_id' => $row->documento_id !== null ? (int) $row->documento_id : null,
            'regla_id' => null,
            'regla_nombre' => 'Calculado en venta',
            'documento_label' => $this->buildDocumentLabel($row->documento_tipo ?? null, $row->correlativo ?? null, $row->documento_numero ?? null, $row->id ?? null),
            'venta_label' => 'Venta #' . (int) $row->id,
            'estado_label' => trim((string) ($row->documento_estado ?? $row->estado ?? 'N/D')) ?: 'N/D',
            'sucursal_label' => $this->buildBranchLabel($row->sucursal_codigo ?? null, $row->sucursal_nombre ?? null),
            'moneda' => $currency,
            'base' => $base,
            'base_label' => $this->formatCurrencyAmount($base, $currency),
            'porcentaje' => null,
            'porcentaje_label' => 'N/D',
            'monto' => $amount,
            'monto_label' => $this->formatCurrencyAmount($amount, $currency),
            'equivalencias' => $this->formatEquivalences($amount, $currency),
            'fecha' => $created?->format('d/m/Y H:i') ?? 'N/D',
            'fecha_iso' => $created?->format('Y-m-d H:i:s') ?? '',
            'sort_timestamp' => $created?->getTimestamp() ?? 0,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function formatEquivalences(float $amount, string $currency): array
    {
        $currency = $this->currencyRateService->normalizeCurrency($currency);
        $equivalences = [];

        foreach (['USD', 'VES'] as $targetCurrency) {
            if ($currency === $targetCurrency) {
                continue;
            }
            $converted = $this->currencyRateService->convert($amount, $currency, $targetCurrency);
            if ($converted !== null) {
                $equivalences[] = $this->formatCurrencyAmount($converted, $targetCurrency);
            }
        }

        return $equivalences;
    }

    private function formatCurrencyAmount(float $amount, string $currency): string
    {
        return number_format(round($amount, 2), 2, ',', '.') . ' ' . $this->currencyRateService->normalizeCurrency($currency);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function sumConverted(Collection $rows, string $targetCurrency): ?float
    {
        $total = 0.0;
        $hasValue = false;

        foreach ($rows as $row) {
            $converted = $this->currencyRateService->convert((float) ($row['monto'] ?? 0), (string) ($row['moneda'] ?? 'VES'), $targetCurrency);
            if ($converted === null) {
                continue;
            }
            $total += $converted;
            $hasValue = true;
        }

        return $hasValue ? round($total, 2) : null;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    private function buildDocumentLabel(mixed $type, mixed $correlative, mixed $saleNumber, mixed $saleId): string
    {
        $correlative = trim((string) ($correlative ?? ''));
        if ($correlative !== '') {
            $prefix = strtoupper(trim((string) ($type ?? 'DOC'))) ?: 'DOC';
            return $prefix . '-' . $correlative;
        }

        $saleNumber = trim((string) ($saleNumber ?? ''));
        if ($saleNumber !== '') {
            return $saleNumber;
        }

        return $saleId !== null ? 'Venta #' . (int) $saleId : 'Sin documento';
    }

    private function buildBranchLabel(mixed $code, mixed $name): string
    {
        $code = trim((string) ($code ?? ''));
        $name = trim((string) ($name ?? ''));
        if ($code !== '' && $name !== '') {
            return $code . ' | ' . $name;
        }

        return $name !== '' ? $name : ($code !== '' ? $code : 'N/D');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveRulesForPage(): array
    {
        if (!Schema::hasTable('igtf_reglas')) {
            return [];
        }

        return DB::table('igtf_reglas')
            ->orderByDesc('activo')
            ->orderBy('moneda')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'porcentaje', 'moneda', 'activo'])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) ($row->nombre ?? '')),
                'moneda' => $this->currencyRateService->normalizeCurrency((string) ($row->moneda ?? 'VES')),
                'porcentaje_label' => number_format((float) ($row->porcentaje ?? 0), 4, ',', '.') . '%',
                'activo' => (bool) ($row->activo ?? false),
                'label' => trim((string) ($row->nombre ?? 'Regla IGTF')) . ' | '
                    . $this->currencyRateService->normalizeCurrency((string) ($row->moneda ?? 'VES')) . ' | '
                    . number_format((float) ($row->porcentaje ?? 0), 4, ',', '.') . '%',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveBranchesForPage(): array
    {
        if (!Schema::hasTable('sucursales')) {
            return [];
        }

        return DB::table('sucursales')
            ->when(
                Schema::hasColumn('sucursales', 'activo'),
                static fn ($builder) => $builder->where('activo', '=', 1)
            )
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre'])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'label' => $this->buildBranchLabel($row->codigo ?? null, $row->nombre ?? null),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function resolveCurrencyOptions(): array
    {
        $currencies = collect($this->currencyRateService->availableCurrencies());

        if (Schema::hasTable('igtf_movimientos')) {
            $currencies = $currencies->merge(DB::table('igtf_movimientos')->pluck('moneda')->all());
        }
        if (Schema::hasTable('igtf_reglas')) {
            $currencies = $currencies->merge(DB::table('igtf_reglas')->pluck('moneda')->all());
        }
        if (Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'moneda')) {
            $currencies = $currencies->merge(
                DB::table('ventas')
                    ->where(function ($builder): void {
                        $builder->where('igtf', '>', 0);
                        if (Schema::hasColumn('ventas', 'igtf_usd')) {
                            $builder->orWhere('igtf_usd', '>', 0);
                        }
                    })
                    ->pluck('moneda')
                    ->all()
            );
        }

        return $currencies
            ->map(fn ($currency): string => $this->currencyRateService->normalizeCurrency((string) $currency))
            ->filter(static fn (string $currency): bool => $currency !== '')
            ->unique()
            ->sort(static fn (string $left, string $right): int => [$left !== 'VES', $left] <=> [$right !== 'VES', $right])
            ->values()
            ->all();
    }

    private function countRules(bool $onlyActive): int
    {
        if (!Schema::hasTable('igtf_reglas')) {
            return 0;
        }

        return (int) DB::table('igtf_reglas')
            ->when($onlyActive, static fn ($builder) => $builder->where('activo', '=', 1))
            ->count();
    }
}
