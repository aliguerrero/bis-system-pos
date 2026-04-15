<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\CuentaFinanciera;
use App\Models\NotaCreditoDebito;
use App\Support\CuentaFinancieraLedgerService;
use App\Support\CurrencyRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NotasCreditoDebitoController extends Controller
{
    private const PER_PAGE = 15;

    private const CATEGORIES = [
        'proveedores' => 'Proveedores',
        'nomina' => 'Nomina',
        'impuestos' => 'Impuestos',
        'servicios' => 'Servicios',
        'reintegro' => 'Reintegro',
        'ajuste' => 'Ajuste interno',
        'transferencia' => 'Transferencia interna',
        'otro' => 'Otro',
    ];

    public function __construct(
        private readonly CuentaFinancieraLedgerService $ledgerService,
        private readonly CurrencyRateService $currencyRateService
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $accounts = $this->resolveAccountsForPage();
        $branches = $this->resolveBranchesForPage();
        $rowPaginator = $this->resolveRowsPaginator($filters);
        $rows = $rowPaginator->items();
        $summary = $this->resolveSummary($filters);

        return view('ventas.notas.index', [
            'filters' => $filters,
            'rows' => $rows,
            'rowPaginator' => $rowPaginator,
            'summary' => $summary,
            'accounts' => $accounts,
            'methods' => [],
            'branches' => $branches,
            'categoryOptions' => self::CATEGORIES,
            'tipoOptions' => [
                NotaCreditoDebito::TIPO_CREDITO => 'Credito',
                NotaCreditoDebito::TIPO_DEBITO => 'Debito',
            ],
            'estadoOptions' => [
                'todos' => 'Todos',
                NotaCreditoDebito::ESTADO_REGISTRADA => 'Registradas',
                NotaCreditoDebito::ESTADO_ANULADA => 'Anuladas',
            ],
            'configAccountsUrl' => route('config.maestras.index', ['table' => 'cuentas_financieras']),
            'flashSuccess' => $request->hasSession() ? $request->session()->get('success') : null,
            'flashError' => $request->hasSession() ? $request->session()->get('error') : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'sucursal_id' => ['nullable', 'integer', 'min:1'],
            'cuenta_financiera_id' => ['required', 'integer', 'min:1'],
            'metodo_pago_id' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['required', Rule::in([NotaCreditoDebito::TIPO_CREDITO, NotaCreditoDebito::TIPO_DEBITO])],
            'categoria' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'tercero' => ['nullable', 'string', 'max:160'],
            'referencia' => ['nullable', 'string', 'max:80'],
            'motivo' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1200'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'fecha_operacion' => ['nullable', 'date'],
        ], [
            'cuenta_financiera_id.required' => 'Debes seleccionar una cuenta financiera.',
            'tipo.required' => 'Debes seleccionar si la nota es de credito o debito.',
            'categoria.required' => 'Debes seleccionar la categoria operativa.',
            'motivo.required' => 'Debes indicar el motivo de la nota.',
            'monto.required' => 'El monto es obligatorio.',
            'monto.min' => 'El monto debe ser mayor a cero.',
        ]);

        try {
            $this->ledgerService->createNote($payload, (int) ($request->user()?->id ?? 0) ?: null);

            return back()->with('success', 'Nota registrada correctamente y saldo actualizado.');
        } catch (ValidationException $exception) {
            $detail = (string) (collect($exception->errors())->flatten()->first() ?? '');
            $message = trim('No se pudo registrar la nota. ' . $detail);

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $message);
        }
    }

    public function cancel(Request $request, NotaCreditoDebito $nota): RedirectResponse
    {
        try {
            $this->ledgerService->cancelNote($nota, (int) ($request->user()?->id ?? 0) ?: null);

            return back()->with('success', 'Nota anulada correctamente y saldo ajustado.');
        } catch (ValidationException $exception) {
            return back()
                ->withErrors($exception->errors())
                ->with('error', 'No se pudo anular la nota seleccionada.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        $today = now()->format('Y-m-d');

        return [
            'sucursal_id' => (int) $request->integer('sucursal_id', 0),
            'cuenta_financiera_id' => (int) $request->integer('cuenta_financiera_id', 0),
            'tipo' => trim((string) $request->query('tipo', '')),
            'categoria' => trim((string) $request->query('categoria', '')),
            'estado' => trim((string) $request->query('estado', 'todos')) ?: 'todos',
            'q' => trim((string) $request->query('q', '')),
            'desde' => trim((string) $request->query('desde', $today)),
            'hasta' => trim((string) $request->query('hasta', $today)),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return \Illuminate\Database\Eloquent\Builder<NotaCreditoDebito>
     */
    private function baseQuery(array $filters, bool $withAccount = true)
    {
        $query = NotaCreditoDebito::query()
            ->orderByDesc('fecha_operacion')
            ->orderByDesc('id');

        if ($withAccount) {
            $query->with([
                'cuentaFinanciera:id,nombre,institucion,moneda,saldo_actual,permite_saldo_negativo',
            ]);
        }

        if (($filters['sucursal_id'] ?? 0) > 0 && Schema::hasColumn('notas_credito_debito', 'sucursal_id')) {
            $query->where('sucursal_id', '=', (int) $filters['sucursal_id']);
        }
        if (($filters['cuenta_financiera_id'] ?? 0) > 0) {
            $query->where('cuenta_financiera_id', '=', (int) $filters['cuenta_financiera_id']);
        }
        if (($filters['tipo'] ?? '') !== '') {
            $query->where('tipo', '=', (string) $filters['tipo']);
        }
        if (($filters['categoria'] ?? '') !== '') {
            $query->where('categoria', '=', (string) $filters['categoria']);
        }
        if (($filters['estado'] ?? 'todos') !== 'todos') {
            $query->where('estado', '=', (string) $filters['estado']);
        }
        if (($filters['desde'] ?? '') !== '') {
            $query->whereDate('fecha_operacion', '>=', (string) $filters['desde']);
        }
        if (($filters['hasta'] ?? '') !== '') {
            $query->whereDate('fecha_operacion', '<=', (string) $filters['hasta']);
        }
        if (($filters['q'] ?? '') !== '') {
            $search = (string) $filters['q'];
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('codigo', 'like', "%{$search}%")
                    ->orWhere('motivo', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%")
                    ->orWhere('referencia', 'like', "%{$search}%")
                    ->orWhere('tercero', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function resolveRowsPaginator(array $filters): LengthAwarePaginator
    {
        $paginator = $this->baseQuery($filters)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->setCollection($paginator->getCollection()
            ->map(function (NotaCreditoDebito $note): array {
                $currency = $this->currencyRateService->normalizeCurrency((string) ($note->moneda ?? 'VES'));
                $account = $note->cuentaFinanciera;
                $balanceNow = $account instanceof CuentaFinanciera ? round((float) $account->saldo_actual, 2) : null;

                return [
                    'id' => (int) $note->id,
                    'codigo' => trim((string) ($note->codigo ?? '')),
                    'tipo' => trim((string) ($note->tipo ?? NotaCreditoDebito::TIPO_DEBITO)),
                    'tipo_label' => trim((string) ($note->tipo ?? '') ) === NotaCreditoDebito::TIPO_CREDITO ? 'Credito' : 'Debito',
                    'estado' => trim((string) ($note->estado ?? NotaCreditoDebito::ESTADO_REGISTRADA)),
                    'estado_label' => trim((string) ($note->estado ?? '')) === NotaCreditoDebito::ESTADO_ANULADA ? 'Anulada' : 'Registrada',
                    'categoria' => trim((string) ($note->categoria ?? 'otro')),
                    'categoria_label' => self::CATEGORIES[trim((string) ($note->categoria ?? 'otro'))] ?? 'Otro',
                    'motivo' => trim((string) ($note->motivo ?? '')),
                    'descripcion' => trim((string) ($note->descripcion ?? '')),
                    'tercero' => trim((string) ($note->tercero ?? '')),
                    'referencia' => trim((string) ($note->referencia ?? '')),
                    'moneda' => $currency,
                    'monto' => round((float) $note->monto, 2),
                    'monto_label' => number_format((float) $note->monto, 2, ',', '.'),
                    'monto_usd' => round((float) ($note->monto_usd ?? 0), 2),
                    'monto_usd_label' => number_format((float) ($note->monto_usd ?? 0), 2, ',', '.'),
                    'monto_ves' => round((float) ($note->monto_ves ?? 0), 2),
                    'monto_ves_label' => number_format((float) ($note->monto_ves ?? 0), 2, ',', '.'),
                    'tasa_ves' => $note->tasa_ves !== null ? round((float) $note->tasa_ves, 6) : null,
                    'tasa_ves_label' => $note->tasa_ves !== null ? number_format((float) $note->tasa_ves, 2, ',', '.') : 'N/D',
                    'fecha_operacion' => optional($note->fecha_operacion)->format('d/m/Y H:i') ?? optional($note->creado_en)->format('d/m/Y H:i'),
                    'anulada_en' => optional($note->anulada_en)->format('d/m/Y H:i'),
                    'cuenta_nombre' => $account?->nombre ?? 'Sin cuenta',
                    'cuenta_institucion' => trim((string) ($account?->institucion ?? '')),
                    'cuenta_saldo_actual' => $balanceNow,
                    'cuenta_saldo_actual_label' => $balanceNow !== null ? number_format($balanceNow, 2, ',', '.') : 'N/D',
                    'cuenta_moneda' => $account?->moneda ? $this->currencyRateService->normalizeCurrency((string) $account->moneda) : $currency,
                    'can_cancel' => trim((string) ($note->estado ?? '')) !== NotaCreditoDebito::ESTADO_ANULADA,
                ];
            })
            ->values());

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function resolveSummary(array $filters): array
    {
        $rows = $this->baseQuery($filters, false)->get(['id', 'tipo', 'estado', 'moneda', 'monto', 'monto_usd', 'monto_ves']);
        $activeRows = $rows->where('estado', '!=', NotaCreditoDebito::ESTADO_ANULADA);
        $creditUsd = round((float) $activeRows
            ->where('tipo', NotaCreditoDebito::TIPO_CREDITO)
            ->sum('monto_usd'), 2);
        $debitUsd = round((float) $activeRows
            ->where('tipo', NotaCreditoDebito::TIPO_DEBITO)
            ->sum('monto_usd'), 2);

        $negativeAccounts = CuentaFinanciera::query()
            ->where('activo', '=', 1)
            ->where('saldo_actual', '<', 0)
            ->count();

        $activeAccounts = CuentaFinanciera::query()
            ->where('activo', '=', 1)
            ->count();

        $accountCurrencyQuery = CuentaFinanciera::query()
            ->where('activo', '=', 1);
        if (($filters['cuenta_financiera_id'] ?? 0) > 0) {
            $accountCurrencyQuery->where('id', '=', (int) $filters['cuenta_financiera_id']);
        }

        $summaryCurrencies = collect($accountCurrencyQuery->pluck('moneda')->all())
            ->merge($activeRows->pluck('moneda')->all())
            ->map(fn ($currency): string => $this->currencyRateService->normalizeCurrency((string) ($currency ?: 'VES')))
            ->filter(static fn (string $currency): bool => $currency !== '')
            ->unique()
            ->sort()
            ->values();

        $currencyTotals = $summaryCurrencies
            ->map(function (string $currency) use ($activeRows): array {
                $currencyRows = $activeRows->filter(
                    fn (NotaCreditoDebito $note): bool => $this->currencyRateService->normalizeCurrency((string) ($note->moneda ?? 'VES')) === $currency
                );

                return $this->resolveCurrencySummary($currency, $currencyRows);
            })
            ->values()
            ->all();

        return [
            'count' => $rows->count(),
            'credit_usd' => $creditUsd,
            'credit_usd_label' => number_format($creditUsd, 2, ',', '.'),
            'debit_usd' => $debitUsd,
            'debit_usd_label' => number_format($debitUsd, 2, ',', '.'),
            'net_usd' => round($creditUsd - $debitUsd, 2),
            'net_usd_label' => number_format($creditUsd - $debitUsd, 2, ',', '.'),
            'currency_totals' => $currencyTotals,
            'negative_accounts' => $negativeAccounts,
            'active_accounts' => $activeAccounts,
        ];
    }

    /**
     * @param  Collection<int, NotaCreditoDebito>  $rows
     * @return array<string, mixed>
     */
    private function resolveCurrencySummary(string $currency, Collection $rows): array
    {
        $creditRows = $rows->where('tipo', NotaCreditoDebito::TIPO_CREDITO);
        $debitRows = $rows->where('tipo', NotaCreditoDebito::TIPO_DEBITO);

        $creditAmount = round((float) $creditRows->sum('monto'), 2);
        $debitAmount = round((float) $debitRows->sum('monto'), 2);
        $creditUsd = round((float) $creditRows->sum('monto_usd'), 2);
        $debitUsd = round((float) $debitRows->sum('monto_usd'), 2);
        $creditVes = round((float) $creditRows->sum('monto_ves'), 2);
        $debitVes = round((float) $debitRows->sum('monto_ves'), 2);
        $netAmount = round($creditAmount - $debitAmount, 2);
        $netUsd = round($creditUsd - $debitUsd, 2);
        $netVes = round($creditVes - $debitVes, 2);

        return [
            'moneda' => $currency,
            'credit_label' => $this->formatCurrencyAmount($creditAmount, $currency),
            'credit_equivalences' => $this->formatSummaryEquivalences($currency, $creditUsd, $creditVes),
            'debit_label' => $this->formatCurrencyAmount($debitAmount, $currency),
            'debit_equivalences' => $this->formatSummaryEquivalences($currency, $debitUsd, $debitVes),
            'net_label' => $this->formatCurrencyAmount($netAmount, $currency),
            'net_equivalences' => $this->formatSummaryEquivalences($currency, $netUsd, $netVes),
            'net_tone' => $netAmount > 0 ? 'positive' : ($netAmount < 0 ? 'negative' : 'neutral'),
        ];
    }

    /**
     * @return list<string>
     */
    private function formatSummaryEquivalences(string $currency, float $usd, float $ves): array
    {
        $equivalences = [];
        if ($currency !== 'USD') {
            $equivalences[] = $this->formatCurrencyAmount($usd, 'USD');
        }
        if ($currency !== 'VES') {
            $equivalences[] = $this->formatCurrencyAmount($ves, 'VES');
        }

        return $equivalences;
    }

    private function formatCurrencyAmount(float $amount, string $currency): string
    {
        return number_format(round($amount, 2), 2, ',', '.') . ' ' . $currency;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveAccountsForPage(): array
    {
        return CuentaFinanciera::query()
            ->with(['metodosPago:id,nombre,moneda'])
            ->orderBy('moneda')
            ->orderBy('nombre')
            ->get()
            ->map(function (CuentaFinanciera $account): array {
                $currency = $this->currencyRateService->normalizeCurrency((string) $account->moneda);
                return [
                    'id' => (int) $account->id,
                    'nombre' => trim((string) $account->nombre),
                    'institucion' => trim((string) ($account->institucion ?? '')),
                    'label' => trim((string) $account->nombre) . ' | ' . $currency,
                    'moneda' => $currency,
                    'saldo_actual' => round((float) $account->saldo_actual, 2),
                    'saldo_actual_label' => number_format((float) $account->saldo_actual, 2, ',', '.'),
                    'permite_saldo_negativo' => (bool) $account->permite_saldo_negativo,
                    'activo' => (bool) $account->activo,
                    'metodos_pago' => $account->metodosPago
                        ->sortBy(fn ($method) => [(int) ($method->pivot?->orden ?? 0), (int) $method->id])
                        ->values()
                        ->map(fn ($method): array => [
                            'id' => (int) $method->id,
                            'nombre' => trim((string) $method->nombre),
                            'label' => trim((string) $method->nombre) . ' | ' . $this->currencyRateService->normalizeCurrency((string) $method->moneda),
                            'moneda' => $this->currencyRateService->normalizeCurrency((string) $method->moneda),
                        ])->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveMethodsForPage(): array
    {
        return DB::table('metodos_pago')
            ->when(
                Schema::hasColumn('metodos_pago', 'activo'),
                static fn ($builder) => $builder->where('activo', '=', 1)
            )
            ->orderBy('orden_caja')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'tipo', 'moneda'])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
                'tipo' => trim((string) $row->tipo),
                'moneda' => $this->currencyRateService->normalizeCurrency((string) $row->moneda),
                'label' => trim((string) $row->nombre) . ' | ' . $this->currencyRateService->normalizeCurrency((string) $row->moneda),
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
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'codigo' => trim((string) ($row->codigo ?? '')),
                'nombre' => trim((string) ($row->nombre ?? '')),
                'label' => trim((string) ($row->codigo ?? '')) !== ''
                    ? trim((string) $row->codigo) . ' | ' . trim((string) ($row->nombre ?? ''))
                    : trim((string) ($row->nombre ?? '')),
            ])
            ->values()
            ->all();
    }
}
