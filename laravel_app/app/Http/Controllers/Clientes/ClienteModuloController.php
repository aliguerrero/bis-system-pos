<?php

namespace App\Http\Controllers\Clientes;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ClienteModuloController extends Controller
{
    private const DEFAULT_LIST_PER_PAGE = 10;
    private const DEFAULT_SECTION_PER_PAGE = 5;
    private const MAX_PER_PAGE = 40;

    /**
     * @var string[]
     */
    private const CUSTOMER_TYPES = ['final', 'empresa', 'gobierno'];

    /**
     * @var string[]
     */
    private const LIST_STATUS_FILTERS = ['todos', 'activos', 'inactivos'];

    /**
     * @var string[]
     */
    private const LIST_DEBT_FILTERS = ['todos', 'con_saldo', 'sin_saldo'];

    /**
     * @var string[]
     */
    private const CREDIT_STATE_FILTERS = ['todos', 'vigente', 'pagado', 'anulada'];

    /**
     * @var string[]
     */
    private const DETAIL_SECTIONS = ['resumen', 'compras', 'creditos', 'pagos', 'ficha'];

    public function __construct(
        private readonly ThermalTicketPrintService $thermalTicketPrintService,
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function index(Request $request): View
    {
        return view('clientes.index', [
            'initialFocus' => $this->normalizeDetailSection((string) $request->query('focus', 'resumen')),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => [
                'tipos_cliente' => array_map(
                    fn (string $type): array => ['id' => $type, 'label' => $this->customerTypeLabel($type)],
                    self::CUSTOMER_TYPES
                ),
                'estado_cliente' => [
                    ['id' => 'todos', 'label' => 'Todos'],
                    ['id' => 'activos', 'label' => 'Activos'],
                    ['id' => 'inactivos', 'label' => 'Inactivos'],
                ],
                'estado_deuda' => [
                    ['id' => 'todos', 'label' => 'Todos'],
                    ['id' => 'con_saldo', 'label' => 'Con saldo pendiente'],
                    ['id' => 'sin_saldo', 'label' => 'Sin saldo pendiente'],
                ],
                'estado_credito' => [
                    ['id' => 'todos', 'label' => 'Todos'],
                    ['id' => 'vigente', 'label' => 'Vigentes'],
                    ['id' => 'pagado', 'label' => 'Pagados'],
                    ['id' => 'anulada', 'label' => 'Anulados'],
                ],
                'sucursales' => $this->loadBranchOptions(),
                'print_options' => $this->buildSalePrintOptions($request),
                'defaults' => [
                    'per_page' => self::DEFAULT_LIST_PER_PAGE,
                    'focus' => 'resumen',
                    'estado' => 'todos',
                    'deuda' => 'todos',
                    'credito_estado' => 'todos',
                ],
            ],
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'string', Rule::in(self::LIST_STATUS_FILTERS)],
            'deuda' => ['nullable', 'string', Rule::in(self::LIST_DEBT_FILTERS)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:' . self::MAX_PER_PAGE],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $statusFilter = Str::lower(trim((string) ($validated['estado'] ?? 'todos')));
        $debtFilter = Str::lower(trim((string) ($validated['deuda'] ?? 'todos')));
        $perPage = max(5, min(self::MAX_PER_PAGE, (int) ($validated['per_page'] ?? self::DEFAULT_LIST_PER_PAGE)));

        $query = $this->buildCustomerBaseQuery($search, $statusFilter, $debtFilter);
        $paginator = $query
            ->orderByDesc('c.activo')
            ->orderBy('c.razon_social')
            ->orderBy('c.id')
            ->paginate($perPage)
            ->withQueryString();

        $items = collect($paginator->items());
        $customerIds = $items
            ->pluck('id')
            ->map(static fn ($value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        $metrics = $this->loadCustomerMetrics($customerIds);
        $rows = $items
            ->map(fn (object $row): array => $this->mapCustomerListRow($row, $metrics[(int) $row->id] ?? []))
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'summary' => $this->buildCustomerListSummary($search, $statusFilter, $debtFilter),
            'pagination' => $this->paginationMeta($paginator),
        ]);
    }

    public function show(int $cliente): JsonResponse
    {
        $customer = $this->resolveCustomer($cliente);
        if ($customer === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $metrics = $this->loadCustomerMetrics([(int) $customer->id]);
        $customerMetrics = $metrics[(int) $customer->id] ?? $this->defaultCustomerMetrics();
        $customerPayload = $this->mapCustomerDetailPayload($customer, $customerMetrics);

        return response()->json([
            'ok' => true,
            'data' => [
                'customer' => $customerPayload,
                'summary' => $this->buildCustomerSummary($customerPayload, $customerMetrics),
                'sections' => [
                    'sales' => $this->buildSalesSection((int) $customer->id, 1, self::DEFAULT_SECTION_PER_PAGE),
                    'credits' => $this->buildCreditsSection((int) $customer->id, 'todos', 1, self::DEFAULT_SECTION_PER_PAGE),
                    'payments' => $this->buildPaymentsSection((int) $customer->id, 1, self::DEFAULT_SECTION_PER_PAGE),
                ],
            ],
        ]);
    }

    public function sales(Request $request, int $cliente): JsonResponse
    {
        if ($this->resolveCustomer($cliente) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:3', 'max:' . self::MAX_PER_PAGE],
        ]);

        $page = max(1, (int) ($validated['page'] ?? 1));
        $perPage = max(3, min(self::MAX_PER_PAGE, (int) ($validated['per_page'] ?? self::DEFAULT_SECTION_PER_PAGE)));

        return response()->json([
            'ok' => true,
            'data' => $this->buildSalesSection($cliente, $page, $perPage),
        ]);
    }

    public function credits(Request $request, int $cliente): JsonResponse
    {
        if ($this->resolveCustomer($cliente) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:3', 'max:' . self::MAX_PER_PAGE],
            'estado' => ['nullable', 'string', Rule::in(self::CREDIT_STATE_FILTERS)],
        ]);

        $page = max(1, (int) ($validated['page'] ?? 1));
        $perPage = max(3, min(self::MAX_PER_PAGE, (int) ($validated['per_page'] ?? self::DEFAULT_SECTION_PER_PAGE)));
        $state = Str::lower(trim((string) ($validated['estado'] ?? 'todos')));

        return response()->json([
            'ok' => true,
            'data' => $this->buildCreditsSection($cliente, $state, $page, $perPage),
        ]);
    }

    public function payments(Request $request, int $cliente): JsonResponse
    {
        if ($this->resolveCustomer($cliente) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:3', 'max:' . self::MAX_PER_PAGE],
        ]);

        $page = max(1, (int) ($validated['page'] ?? 1));
        $perPage = max(3, min(self::MAX_PER_PAGE, (int) ($validated['per_page'] ?? self::DEFAULT_SECTION_PER_PAGE + 1)));

        return response()->json([
            'ok' => true,
            'data' => $this->buildPaymentsSection($cliente, $page, $perPage),
        ]);
    }

    public function saleShow(int $cliente, int $venta): JsonResponse
    {
        if ($this->resolveCustomer($cliente) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $detail = $this->buildSaleDetail($cliente, $venta);
        if ($detail === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La compra solicitada no pertenece a este cliente o no existe.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => $detail,
        ]);
    }

    public function creditShow(int $cliente, int $credito): JsonResponse
    {
        if ($this->resolveCustomer($cliente) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $detail = $this->buildCreditDetail($cliente, $credito);
        if ($detail === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El credito solicitado no pertenece a este cliente o no existe.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => $detail,
        ]);
    }

    public function saleBrowserPrint(Request $request, int $venta): View|JsonResponse
    {
        $sale = $this->resolvePrintableSale($venta);

        if ($sale === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La compra solicitada no existe para reimpresion.',
            ], 404);
        }

        $format = $this->normalizeSalePrintFormat((string) $request->query('format', 'ticket_58mm'));
        if ($format === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El formato de impresion solicitado no es valido.',
            ], 422);
        }

        if (trim((string) ($sale->estado ?? '')) !== 'emitida') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo se pueden reimprimir compras emitidas.',
            ], 422);
        }

        if ($format !== 'a4' && !$request->boolean('allow_browser_thermal')) {
            return response()->json([
                'ok' => false,
                'message' => 'La vista previa del navegador solo esta disponible para A4. Los tickets 58 mm y 80 mm deben salir por la impresora termica activa del equipo.',
            ], 422);
        }

        try {
            if ($format === 'a4') {
                $detail = $this->buildSaleDetail((int) ($sale->cliente_id ?? 0), (int) $sale->id);
                if ($detail === null) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'No se pudo cargar la compra para la impresion A4.',
                    ], 404);
                }

                return view('printing.sale-a4', [
                    'document' => $this->thermalTicketPrintService->buildSaleDocument(
                        (int) $sale->id,
                        $this->resolveClientPrintEquipo($request) ?? []
                    ),
                    'detail' => $detail,
                    'autoprint' => $request->boolean('autoprint'),
                    'embedded' => $request->boolean('embedded'),
                ]);
            }

            return view('printing.thermal-ticket', [
                'document' => $this->buildSaleThermalDocument($request, (int) $sale->id, $format),
                'autoprint' => $request->boolean('autoprint'),
                'embedded' => $request->boolean('embedded'),
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage() !== ''
                    ? $exception->getMessage()
                    : 'No se pudo preparar el ticket termico de la compra.',
            ], 422);
        }
    }

    public function salePrint(Request $request, int $venta): JsonResponse
    {
        $sale = $this->resolvePrintableSale($venta);
        if ($sale === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La compra solicitada no existe para reimpresion.',
            ], 404);
        }

        if (trim((string) ($sale->estado ?? '')) !== 'emitida') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo se pueden reimprimir compras emitidas.',
            ], 422);
        }

        $format = $this->normalizeSalePrintFormat((string) $request->input('format', 'ticket_58mm'));
        if ($format === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El formato de impresion solicitado no es valido.',
            ], 422);
        }

        return $this->makePrintingJsonResponse(
            $this->dispatchSalePrinting(
                $request,
                (int) $sale->id,
                $format,
                trim((string) ($sale->documento_numero ?? ''))
            ),
            422
        );
    }

    public function store(Request $request): JsonResponse
    {
        return $this->persistCustomer($request);
    }

    public function update(Request $request, int $cliente): JsonResponse
    {
        return $this->persistCustomer($request, $cliente);
    }

    public function toggleState(Request $request, int $cliente): JsonResponse
    {
        $customer = $this->resolveCustomer($cliente);
        if ($customer === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $validated = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);

        $active = (bool) $validated['activo'];

        try {
            DB::table('clientes')
                ->where('id', '=', (int) $customer->id)
                ->update([
                    'activo' => $active ? 1 : 0,
                    'updated_at' => now(),
                ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el estado del cliente.'),
            ], 409);
        }

        $freshCustomer = $this->resolveCustomer((int) $customer->id);
        if ($freshCustomer === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo recargar el cliente actualizado.',
            ], 500);
        }

        $metrics = $this->loadCustomerMetrics([(int) $freshCustomer->id]);
        $customerPayload = $this->mapCustomerDetailPayload(
            $freshCustomer,
            $metrics[(int) $freshCustomer->id] ?? $this->defaultCustomerMetrics()
        );

        return response()->json([
            'ok' => true,
            'message' => $active ? 'Cliente reactivado correctamente.' : 'Cliente desactivado correctamente.',
            'data' => $customerPayload,
        ]);
    }

    private function persistCustomer(Request $request, ?int $customerId = null): JsonResponse
    {
        $current = null;
        if ($customerId !== null) {
            $current = $this->resolveCustomer($customerId);
            if ($current === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El cliente solicitado no existe.',
                ], 404);
            }
        }

        $validated = $request->validate($this->customerValidationRules($customerId));

        $rif = Str::upper(trim((string) $validated['rif']));
        $businessName = trim((string) $validated['razon_social']);
        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? Str::lower(trim((string) $validated['email']))
            : null;
        $phone = isset($validated['telefono']) && trim((string) $validated['telefono']) !== ''
            ? trim((string) $validated['telefono'])
            : null;
        $address = isset($validated['direccion_fiscal']) && trim((string) $validated['direccion_fiscal']) !== ''
            ? trim((string) $validated['direccion_fiscal'])
            : null;
        $type = isset($validated['tipo']) && trim((string) $validated['tipo']) !== ''
            ? Str::lower(trim((string) $validated['tipo']))
            : (isset($current->tipo) ? Str::lower(trim((string) $current->tipo)) : 'final');
        if (!in_array($type, self::CUSTOMER_TYPES, true)) {
            $type = 'final';
        }

        $creditLimit = array_key_exists('limite_credito', $validated) && trim((string) $validated['limite_credito']) !== ''
            ? round((float) $validated['limite_credito'], 2)
            : round((float) ($current->limite_credito ?? 0), 2);
        $branchId = array_key_exists('sucursal_id', $validated) && trim((string) $validated['sucursal_id']) !== ''
            ? (int) $validated['sucursal_id']
            : (isset($current->sucursal_id) ? (int) $current->sucursal_id : null);
        $active = array_key_exists('activo', $validated)
            ? (bool) $validated['activo']
            : (bool) ($current->activo ?? true);

        $payload = [
            'rif' => $rif,
            'razon_social' => $businessName,
            'email' => $email,
            'telefono' => $phone,
            'direccion_fiscal' => $address,
            'tipo' => $type,
            'limite_credito' => number_format($creditLimit, 2, '.', ''),
            'sucursal_id' => $branchId,
            'activo' => $active ? 1 : 0,
            'updated_at' => now(),
        ];

        try {
            if ($current === null) {
                $payload['created_at'] = now();
                $customerId = (int) DB::table('clientes')->insertGetId($payload);
            } else {
                DB::table('clientes')
                    ->where('id', '=', (int) $current->id)
                    ->update($payload);
                $customerId = (int) $current->id;
            }
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage(
                    $exception,
                    $current === null ? 'No se pudo registrar el cliente.' : 'No se pudo actualizar el cliente.'
                ),
            ], 409);
        }

        $freshCustomer = $this->resolveCustomer($customerId);
        if ($freshCustomer === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente fue guardado pero no se pudo recargar su ficha.',
            ], 500);
        }

        $metrics = $this->loadCustomerMetrics([$customerId]);
        $customerPayload = $this->mapCustomerDetailPayload(
            $freshCustomer,
            $metrics[$customerId] ?? $this->defaultCustomerMetrics()
        );

        return response()->json([
            'ok' => true,
            'message' => $current === null ? 'Cliente registrado correctamente.' : 'Cliente actualizado correctamente.',
            'data' => $customerPayload,
        ], $current === null ? 201 : 200);
    }

    private function buildCustomerBaseQuery(string $search, string $statusFilter, string $debtFilter): Builder
    {
        $query = DB::table('clientes as c')
            ->leftJoin('sucursales as s', 's.id', '=', 'c.sucursal_id')
            ->select([
                'c.id',
                'c.rif',
                'c.razon_social',
                'c.email',
                'c.telefono',
                'c.direccion_fiscal',
                'c.tipo',
                'c.limite_credito',
                'c.sucursal_id',
                'c.activo',
                'c.created_at',
                'c.updated_at',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ]);

        $this->applyCustomerFilters($query, $search, $statusFilter, $debtFilter);

        return $query;
    }

    private function applyCustomerFilters(Builder $query, string $search, string $statusFilter, string $debtFilter): void
    {
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder
                    ->where('c.rif', 'like', '%' . $search . '%')
                    ->orWhere('c.razon_social', 'like', '%' . $search . '%')
                    ->orWhere('c.telefono', 'like', '%' . $search . '%')
                    ->orWhere('c.email', 'like', '%' . $search . '%')
                    ->orWhere('c.direccion_fiscal', 'like', '%' . $search . '%');
            });
        }

        if ($statusFilter === 'activos') {
            $query->where('c.activo', '=', 1);
        } elseif ($statusFilter === 'inactivos') {
            $query->where('c.activo', '=', 0);
        }

        if ($debtFilter === 'con_saldo') {
            $query->whereExists(function (Builder $builder): void {
                $builder
                    ->selectRaw('1')
                    ->from('ventas_credito as vc')
                    ->whereColumn('vc.cliente_id', 'c.id')
                    ->where('vc.estado', '=', 'vigente')
                    ->where('vc.saldo_usd', '>', 0);
            });
        } elseif ($debtFilter === 'sin_saldo') {
            $query->whereNotExists(function (Builder $builder): void {
                $builder
                    ->selectRaw('1')
                    ->from('ventas_credito as vc')
                    ->whereColumn('vc.cliente_id', 'c.id')
                    ->where('vc.estado', '=', 'vigente')
                    ->where('vc.saldo_usd', '>', 0);
            });
        }
    }

    private function buildCustomerListSummary(string $search, string $statusFilter, string $debtFilter): array
    {
        $filteredCustomers = DB::table('clientes as c');
        $this->applyCustomerFilters($filteredCustomers, $search, $statusFilter, $debtFilter);

        $totalClients = (int) (clone $filteredCustomers)->count('c.id');
        $activeClients = (int) (clone $filteredCustomers)->where('c.activo', '=', 1)->count('c.id');

        $creditSummary = DB::query()
            ->fromSub((clone $filteredCustomers)->select('c.id'), 'filtered')
            ->leftJoin('ventas_credito as vc', function ($join): void {
                $join
                    ->on('vc.cliente_id', '=', 'filtered.id')
                    ->where('vc.estado', '=', 'vigente')
                    ->where('vc.saldo_usd', '>', 0);
            })
            ->selectRaw('COUNT(DISTINCT CASE WHEN vc.id IS NOT NULL THEN filtered.id END) as customers_with_balance')
            ->selectRaw('COALESCE(SUM(vc.saldo_usd), 0) as pending_balance_usd')
            ->first();

        return [
            'total_clientes' => $totalClients,
            'clientes_activos' => $activeClients,
            'clientes_con_credito' => (int) ($creditSummary->customers_with_balance ?? 0),
            'saldo_pendiente_usd' => round((float) ($creditSummary->pending_balance_usd ?? 0), 2),
        ];
    }

    /**
     * @param  array<int, int>  $customerIds
     * @return array<int, array<string, mixed>>
     */
    private function loadCustomerMetrics(array $customerIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $customerIds), static fn (int $value): bool => $value > 0)));
        if ($ids === []) {
            return [];
        }

        $metrics = [];
        foreach ($ids as $id) {
            $metrics[$id] = $this->defaultCustomerMetrics();
        }

        DB::table('ventas as v')
            ->whereIn('v.cliente_id', $ids)
            ->where('v.estado', '=', 'emitida')
            ->selectRaw('v.cliente_id, COUNT(*) as sales_count, COALESCE(SUM(v.total), 0) as total_facturado, MAX(v.fecha) as ultima_compra_at')
            ->groupBy('v.cliente_id')
            ->get()
            ->each(function (object $row) use (&$metrics): void {
                $customerId = (int) ($row->cliente_id ?? 0);
                if (!isset($metrics[$customerId])) {
                    return;
                }

                $metrics[$customerId]['sales_count'] = (int) ($row->sales_count ?? 0);
                $metrics[$customerId]['total_facturado'] = round((float) ($row->total_facturado ?? 0), 2);
                $metrics[$customerId]['ultima_compra_at'] = $row->ultima_compra_at !== null ? (string) $row->ultima_compra_at : null;
            });

        DB::table('ventas_credito as vc')
            ->whereIn('vc.cliente_id', $ids)
            ->selectRaw('vc.cliente_id')
            ->selectRaw('COUNT(*) as creditos_total')
            ->selectRaw('COALESCE(SUM(vc.total_usd), 0) as total_credito_usd')
            ->selectRaw('COALESCE(SUM(vc.abonado_usd), 0) as abonado_credito_usd')
            ->selectRaw('COALESCE(SUM(CASE WHEN vc.estado = "vigente" AND vc.saldo_usd > 0 THEN 1 ELSE 0 END), 0) as creditos_abiertos_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN vc.estado = "vigente" AND vc.saldo_usd > 0 THEN vc.saldo_usd ELSE 0 END), 0) as saldo_pendiente')
            ->groupBy('vc.cliente_id')
            ->get()
            ->each(function (object $row) use (&$metrics): void {
                $customerId = (int) ($row->cliente_id ?? 0);
                if (!isset($metrics[$customerId])) {
                    return;
                }

                $metrics[$customerId]['creditos_total'] = (int) ($row->creditos_total ?? 0);
                $metrics[$customerId]['creditos_abiertos_count'] = (int) ($row->creditos_abiertos_count ?? 0);
                $metrics[$customerId]['saldo_pendiente'] = round((float) ($row->saldo_pendiente ?? 0), 2);
                $metrics[$customerId]['total_credito_usd'] = round((float) ($row->total_credito_usd ?? 0), 2);
                $metrics[$customerId]['abonado_credito_usd'] = round((float) ($row->abonado_credito_usd ?? 0), 2);
            });

        DB::table('pagos as p')
            ->join('ventas as v', 'v.id', '=', 'p.venta_id')
            ->whereIn('v.cliente_id', $ids)
            ->where('v.estado', '=', 'emitida')
            ->selectRaw('v.cliente_id, MAX(p.fecha) as ultimo_pago_at')
            ->groupBy('v.cliente_id')
            ->get()
            ->each(function (object $row) use (&$metrics): void {
                $customerId = (int) ($row->cliente_id ?? 0);
                if (!isset($metrics[$customerId])) {
                    return;
                }

                $metrics[$customerId]['ultimo_pago_at'] = $row->ultimo_pago_at !== null ? (string) $row->ultimo_pago_at : null;
            });

        if (Schema::hasTable('ventas_credito_abonos')) {
            DB::table('ventas_credito_abonos as vca')
                ->join('ventas_credito as vc', 'vc.id', '=', 'vca.venta_credito_id')
                ->whereIn('vc.cliente_id', $ids)
                ->selectRaw('vc.cliente_id, MAX(vca.fecha) as ultimo_abono_at')
                ->groupBy('vc.cliente_id')
                ->get()
                ->each(function (object $row) use (&$metrics): void {
                    $customerId = (int) ($row->cliente_id ?? 0);
                    if (!isset($metrics[$customerId])) {
                        return;
                    }

                    $candidate = $row->ultimo_abono_at !== null ? (string) $row->ultimo_abono_at : null;
                    $current = $metrics[$customerId]['ultimo_pago_at'];
                    if ($candidate !== null && ($current === null || strtotime($candidate) > strtotime((string) $current))) {
                        $metrics[$customerId]['ultimo_pago_at'] = $candidate;
                    }
                });

            $lastAbonoSubquery = DB::table('ventas_credito_abonos as vca')
                ->selectRaw('vca.venta_credito_id, MAX(vca.fecha) as ultimo_abono_at')
                ->groupBy('vca.venta_credito_id');

            DB::table('ventas_credito as vc')
                ->leftJoinSub($lastAbonoSubquery, 'ab', static function ($join): void {
                    $join->on('ab.venta_credito_id', '=', 'vc.id');
                })
                ->leftJoin('ventas as v', 'v.id', '=', 'vc.venta_id')
                ->whereIn('vc.cliente_id', $ids)
                ->where('vc.estado', '=', 'vigente')
                ->where('vc.saldo_usd', '>', 0)
                ->select([
                    'vc.cliente_id',
                    'vc.venta_id',
                    'v.documento_numero',
                    'vc.emitida_en',
                    'ab.ultimo_abono_at',
                ])
                ->get()
                ->each(function (object $row) use (&$metrics): void {
                    $customerId = (int) ($row->cliente_id ?? 0);
                    if (!isset($metrics[$customerId])) {
                        return;
                    }

                    $referenceAt = $row->ultimo_abono_at !== null
                        ? (string) $row->ultimo_abono_at
                        : ($row->emitida_en !== null ? (string) $row->emitida_en : null);

                    if ($referenceAt === null) {
                        return;
                    }

                    $current = $metrics[$customerId]['ultimo_credito_referencia_at'];
                    if ($current === null || strtotime($referenceAt) > strtotime((string) $current)) {
                        $metrics[$customerId]['ultimo_credito_referencia_at'] = $referenceAt;
                        $metrics[$customerId]['ultimo_credito_documento_numero'] = trim((string) ($row->documento_numero ?? ''));
                        $metrics[$customerId]['ultimo_credito_venta_id'] = (int) ($row->venta_id ?? 0);
                    }
                });
        }

        $now = Carbon::now();
        foreach ($ids as $id) {
            $referenceAt = $metrics[$id]['ultimo_credito_referencia_at'];
            if ($metrics[$id]['saldo_pendiente'] > 0 && is_string($referenceAt) && $referenceAt !== '') {
                try {
                    $metrics[$id]['dias_desde_ultimo_pago'] = (int) Carbon::parse($referenceAt)->diffInDays($now);
                } catch (Throwable) {
                    $metrics[$id]['dias_desde_ultimo_pago'] = null;
                }
            }
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultCustomerMetrics(): array
    {
        return [
            'sales_count' => 0,
            'total_facturado' => 0.0,
            'ultima_compra_at' => null,
            'creditos_total' => 0,
            'creditos_abiertos_count' => 0,
            'saldo_pendiente' => 0.0,
            'total_credito_usd' => 0.0,
            'abonado_credito_usd' => 0.0,
            'ultimo_pago_at' => null,
            'ultimo_credito_referencia_at' => null,
            'ultimo_credito_documento_numero' => '',
            'ultimo_credito_venta_id' => 0,
            'dias_desde_ultimo_pago' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    private function mapCustomerListRow(object $row, array $metrics): array
    {
        $payload = $this->mapCustomerDetailPayload($row, $metrics);

        return [
            'id' => $payload['id'],
            'rif' => $payload['rif'],
            'razon_social' => $payload['razon_social'],
            'telefono' => $payload['telefono'],
            'email' => $payload['email'],
            'direccion_fiscal' => $payload['direccion_fiscal'],
            'tipo' => $payload['tipo'],
            'tipo_label' => $payload['tipo_label'],
            'limite_credito' => $payload['limite_credito'],
            'sucursal_id' => $payload['sucursal_id'],
            'sucursal_label' => $payload['sucursal_label'],
            'activo' => $payload['activo'],
            'estado_label' => $payload['estado_label'],
            'estado_badge' => $payload['estado_badge'],
            'ventas_count' => $payload['ventas_count'],
            'total_facturado' => $payload['total_facturado'],
            'creditos_abiertos_count' => $payload['creditos_abiertos_count'],
            'saldo_pendiente' => $payload['saldo_pendiente'],
            'ultima_compra_at' => $payload['ultima_compra_at'],
            'ultimo_pago_at' => $payload['ultimo_pago_at'],
            'dias_desde_ultimo_pago' => $payload['dias_desde_ultimo_pago'],
            'whatsapp_available' => $payload['whatsapp_available'],
            'whatsapp_url' => $payload['whatsapp_url'],
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    private function mapCustomerDetailPayload(object $row, array $metrics): array
    {
        $branchCode = trim((string) ($row->sucursal_codigo ?? ''));
        $branchName = trim((string) ($row->sucursal_nombre ?? ''));
        $branchLabel = trim(implode(' | ', array_values(array_filter([$branchCode, $branchName], static fn ($value): bool => $value !== ''))));
        $whatsapp = $this->buildCustomerWhatsappPayload($row, $metrics);

        return [
            'id' => (int) ($row->id ?? 0),
            'rif' => trim((string) ($row->rif ?? '')),
            'razon_social' => trim((string) ($row->razon_social ?? '')),
            'email' => trim((string) ($row->email ?? '')),
            'telefono' => trim((string) ($row->telefono ?? '')),
            'direccion_fiscal' => trim((string) ($row->direccion_fiscal ?? '')),
            'tipo' => Str::lower(trim((string) ($row->tipo ?? 'final'))),
            'tipo_label' => $this->customerTypeLabel((string) ($row->tipo ?? 'final')),
            'limite_credito' => round((float) ($row->limite_credito ?? 0), 2),
            'sucursal_id' => isset($row->sucursal_id) && $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
            'sucursal_label' => $branchLabel,
            'activo' => (bool) ($row->activo ?? false),
            'estado_label' => (bool) ($row->activo ?? false) ? 'Activo' : 'Inactivo',
            'estado_badge' => (bool) ($row->activo ?? false) ? 'is-success' : 'is-danger',
            'ventas_count' => (int) ($metrics['sales_count'] ?? 0),
            'total_facturado' => round((float) ($metrics['total_facturado'] ?? 0), 2),
            'creditos_total' => (int) ($metrics['creditos_total'] ?? 0),
            'creditos_abiertos_count' => (int) ($metrics['creditos_abiertos_count'] ?? 0),
            'saldo_pendiente' => round((float) ($metrics['saldo_pendiente'] ?? 0), 2),
            'total_credito_usd' => round((float) ($metrics['total_credito_usd'] ?? 0), 2),
            'abonado_credito_usd' => round((float) ($metrics['abonado_credito_usd'] ?? 0), 2),
            'ultima_compra_at' => $metrics['ultima_compra_at'] ?? null,
            'ultimo_pago_at' => $metrics['ultimo_pago_at'] ?? null,
            'dias_desde_ultimo_pago' => isset($metrics['dias_desde_ultimo_pago']) && $metrics['dias_desde_ultimo_pago'] !== null
                ? (int) $metrics['dias_desde_ultimo_pago']
                : null,
            'whatsapp_available' => $whatsapp['available'],
            'whatsapp_url' => $whatsapp['url'],
            'whatsapp_message' => $whatsapp['message'],
        ];
    }

    /**
     * @param  array<string, mixed>  $customer
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    private function buildCustomerSummary(array $customer, array $metrics): array
    {
        return [
            'sales_count' => (int) ($metrics['sales_count'] ?? 0),
            'total_facturado' => round((float) ($metrics['total_facturado'] ?? 0), 2),
            'creditos_total' => (int) ($metrics['creditos_total'] ?? 0),
            'creditos_abiertos_count' => (int) ($metrics['creditos_abiertos_count'] ?? 0),
            'saldo_pendiente' => round((float) ($metrics['saldo_pendiente'] ?? 0), 2),
            'abonado_credito_usd' => round((float) ($metrics['abonado_credito_usd'] ?? 0), 2),
            'total_credito_usd' => round((float) ($metrics['total_credito_usd'] ?? 0), 2),
            'ultima_compra_at' => $metrics['ultima_compra_at'] ?? null,
            'ultimo_pago_at' => $metrics['ultimo_pago_at'] ?? null,
            'dias_desde_ultimo_pago' => isset($metrics['dias_desde_ultimo_pago']) && $metrics['dias_desde_ultimo_pago'] !== null
                ? (int) $metrics['dias_desde_ultimo_pago']
                : null,
            'contacto' => [
                'telefono' => $customer['telefono'] ?? '',
                'email' => $customer['email'] ?? '',
                'direccion_fiscal' => $customer['direccion_fiscal'] ?? '',
                'sucursal_label' => $customer['sucursal_label'] ?? '',
            ],
        ];
    }

    private function buildSalesSection(int $customerId, int $page, int $perPage): array
    {
        $itemsCountSubquery = DB::table('ventas_detalle as vd')
            ->selectRaw('COUNT(*)')
            ->whereColumn('vd.venta_id', 'v.id');

        $paymentsCountSubquery = DB::table('pagos as p')
            ->selectRaw('COUNT(*)')
            ->whereColumn('p.venta_id', 'v.id');

        $query = DB::table('ventas as v')
            ->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id')
            ->leftJoin('ventas_credito as vc', 'vc.venta_id', '=', 'v.id')
            ->where('v.cliente_id', '=', $customerId)
            ->whereIn('v.estado', ['emitida', 'anulada'])
            ->select([
                'v.id',
                'v.documento_numero',
                'v.tipo_documento',
                'v.fecha',
                'v.total',
                'v.moneda',
                'v.estado',
                'v.sucursal_id',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
                'vc.id as credito_id',
                'vc.estado as credito_estado',
                'vc.saldo_usd as credito_saldo_usd',
            ])
            ->selectSub($itemsCountSubquery, 'items_count')
            ->selectSub($paymentsCountSubquery, 'payments_count');

        $paginator = $query
            ->orderByDesc('v.fecha')
            ->orderByDesc('v.id')
            ->paginate($perPage, ['*'], 'page', $page);

        $rows = collect($paginator->items())
            ->map(function (object $row): array {
                $branchLabel = trim(implode(' | ', array_values(array_filter([
                    trim((string) ($row->sucursal_codigo ?? '')),
                    trim((string) ($row->sucursal_nombre ?? '')),
                ], static fn ($value): bool => $value !== ''))));

                return [
                    'id' => (int) ($row->id ?? 0),
                    'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                    'tipo_documento' => trim((string) ($row->tipo_documento ?? 'ticket')),
                    'fecha' => $row->fecha !== null ? (string) $row->fecha : null,
                    'total' => round((float) ($row->total ?? 0), 2),
                    'moneda' => trim((string) ($row->moneda ?? 'VES')),
                    'estado' => trim((string) ($row->estado ?? 'emitida')),
                    'estado_label' => $this->saleStateLabel((string) ($row->estado ?? 'emitida')),
                    'estado_badge' => $this->saleStateBadge((string) ($row->estado ?? 'emitida')),
                    'items_count' => (int) ($row->items_count ?? 0),
                    'payments_count' => (int) ($row->payments_count ?? 0),
                    'sucursal_label' => $branchLabel,
                    'has_credit' => isset($row->credito_id) && (int) ($row->credito_id ?? 0) > 0,
                    'credito_id' => isset($row->credito_id) ? (int) $row->credito_id : null,
                    'credito_estado' => trim((string) ($row->credito_estado ?? '')),
                    'credito_saldo_usd' => round((float) ($row->credito_saldo_usd ?? 0), 2),
                    'print_url' => trim((string) route('clientes.sales.print', ['venta' => (int) ($row->id ?? 0)])),
                    'can_print' => trim((string) ($row->estado ?? '')) === 'emitida',
                ];
            })
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'pagination' => $this->paginationMeta($paginator),
        ];
    }

    private function buildCreditsSection(int $customerId, string $state, int $page, int $perPage): array
    {
        $customer = $this->resolveCustomer($customerId);
        $abonosSubquery = DB::table('ventas_credito_abonos as vca')
            ->selectRaw('vca.venta_credito_id, COUNT(*) as abonos_count, MAX(vca.fecha) as ultimo_abono_at')
            ->groupBy('vca.venta_credito_id');

        $query = DB::table('ventas_credito as vc')
            ->join('ventas as v', 'v.id', '=', 'vc.venta_id')
            ->leftJoinSub($abonosSubquery, 'ab', static function ($join): void {
                $join->on('ab.venta_credito_id', '=', 'vc.id');
            })
            ->where('vc.cliente_id', '=', $customerId)
            ->select([
                'vc.id',
                'vc.venta_id',
                'vc.total_usd',
                'vc.abonado_usd',
                'vc.saldo_usd',
                'vc.estado',
                'vc.emitida_en',
                'vc.pagada_en',
                'v.documento_numero',
                'v.fecha as venta_fecha',
                'ab.abonos_count',
                'ab.ultimo_abono_at',
            ]);

        if ($state !== '' && $state !== 'todos') {
            $query->where('vc.estado', '=', $state);
        }

        $paginator = $query
            ->orderByDesc('vc.emitida_en')
            ->orderByDesc('vc.id')
            ->paginate($perPage, ['*'], 'page', $page);

        $rows = collect($paginator->items())
            ->map(function (object $row) use ($customer): array {
                $referenceAt = $row->ultimo_abono_at !== null
                    ? (string) $row->ultimo_abono_at
                    : ($row->emitida_en !== null ? (string) $row->emitida_en : null);
                $days = null;
                if (trim((string) ($row->estado ?? '')) === 'vigente' && round((float) ($row->saldo_usd ?? 0), 2) > 0 && $referenceAt !== null) {
                    try {
                        $days = (int) Carbon::parse($referenceAt)->diffInDays(Carbon::now());
                    } catch (Throwable) {
                        $days = null;
                    }
                }

                $whatsapp = $this->buildCreditWhatsappPayload($customer, [
                    'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                    'saldo_usd' => round((float) ($row->saldo_usd ?? 0), 2),
                    'dias_desde_ultimo_pago' => $days !== null ? (int) $days : null,
                ]);

                return [
                    'id' => (int) ($row->id ?? 0),
                    'venta_id' => (int) ($row->venta_id ?? 0),
                    'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                    'venta_fecha' => $row->venta_fecha !== null ? (string) $row->venta_fecha : null,
                    'emitida_en' => $row->emitida_en !== null ? (string) $row->emitida_en : null,
                    'pagada_en' => $row->pagada_en !== null ? (string) $row->pagada_en : null,
                    'total_usd' => round((float) ($row->total_usd ?? 0), 2),
                    'abonado_usd' => round((float) ($row->abonado_usd ?? 0), 2),
                    'saldo_usd' => round((float) ($row->saldo_usd ?? 0), 2),
                    'estado' => trim((string) ($row->estado ?? 'vigente')),
                    'estado_label' => $this->creditStateLabel((string) ($row->estado ?? 'vigente')),
                    'estado_badge' => $this->creditStateBadge((string) ($row->estado ?? 'vigente')),
                    'abonos_count' => (int) ($row->abonos_count ?? 0),
                    'ultimo_pago_at' => $row->ultimo_abono_at !== null ? (string) $row->ultimo_abono_at : null,
                    'dias_desde_ultimo_pago' => $days,
                    'whatsapp_available' => $whatsapp['available'],
                    'whatsapp_url' => $whatsapp['url'],
                ];
            })
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'pagination' => $this->paginationMeta($paginator),
            'estado' => $state === '' ? 'todos' : $state,
        ];
    }

    private function buildPaymentsSection(int $customerId, int $page, int $perPage): array
    {
        $rows = collect();

        $salePayments = DB::table('pagos as p')
            ->join('ventas as v', 'v.id', '=', 'p.venta_id')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'p.metodo_pago_id')
            ->where('v.cliente_id', '=', $customerId)
            ->where('v.estado', '=', 'emitida')
            ->select([
                'p.id',
                'p.venta_id',
                'p.tipo_movimiento',
                'p.monto',
                'p.moneda',
                'p.referencia',
                'p.fecha',
                'mp.nombre as metodo_pago_nombre',
                'mp.tipo as metodo_pago_tipo',
                'v.documento_numero',
            ])
            ->get()
            ->map(static function (object $row): array {
                return [
                    'uid' => 'venta-pago-' . (int) ($row->id ?? 0),
                    'source_type' => 'venta_pago',
                    'id' => (int) ($row->id ?? 0),
                    'venta_id' => (int) ($row->venta_id ?? 0),
                    'credito_id' => null,
                    'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                    'fecha' => $row->fecha !== null ? (string) $row->fecha : null,
                    'monto' => round((float) ($row->monto ?? 0), 2),
                    'moneda' => trim((string) ($row->moneda ?? 'VES')),
                    'monto_usd_equivalente' => null,
                    'referencia' => trim((string) ($row->referencia ?? '')),
                    'metodo_pago' => trim((string) ($row->metodo_pago_nombre ?? 'Pago')),
                    'metodo_tipo' => trim((string) ($row->metodo_pago_tipo ?? 'otro')),
                    'tipo_movimiento' => trim((string) ($row->tipo_movimiento ?? 'pago')),
                    'tipo_label' => trim((string) ($row->tipo_movimiento ?? 'pago')) === 'cambio' ? 'Cambio' : 'Pago de compra',
                    'badge' => trim((string) ($row->tipo_movimiento ?? 'pago')) === 'cambio' ? 'is-neutral' : 'is-success',
                    'fecha_timestamp' => $row->fecha !== null ? strtotime((string) $row->fecha) : 0,
                ];
            });
        $rows = $rows->concat($salePayments);

        if (Schema::hasTable('ventas_credito_abonos')) {
            $creditPayments = DB::table('ventas_credito_abonos as vca')
                ->join('ventas_credito as vc', 'vc.id', '=', 'vca.venta_credito_id')
                ->join('ventas as v', 'v.id', '=', 'vc.venta_id')
                ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'vca.metodo_pago_id')
                ->where('vc.cliente_id', '=', $customerId)
                ->select([
                    'vca.id',
                    'vca.venta_credito_id',
                    'vca.venta_id',
                    'vca.monto',
                    'vca.monto_usd_equivalente',
                    'vca.referencia',
                    'vca.fecha',
                    'mp.nombre as metodo_pago_nombre',
                    'mp.tipo as metodo_pago_tipo',
                    'v.documento_numero',
                ])
                ->get()
                ->map(static function (object $row): array {
                    return [
                        'uid' => 'credito-abono-' . (int) ($row->id ?? 0),
                        'source_type' => 'credito_abono',
                        'id' => (int) ($row->id ?? 0),
                        'venta_id' => (int) ($row->venta_id ?? 0),
                        'credito_id' => (int) ($row->venta_credito_id ?? 0),
                        'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                        'fecha' => $row->fecha !== null ? (string) $row->fecha : null,
                        'monto' => round((float) ($row->monto ?? 0), 2),
                        'moneda' => 'VES',
                        'monto_usd_equivalente' => round((float) ($row->monto_usd_equivalente ?? 0), 2),
                        'referencia' => trim((string) ($row->referencia ?? '')),
                        'metodo_pago' => trim((string) ($row->metodo_pago_nombre ?? 'Abono')),
                        'metodo_tipo' => trim((string) ($row->metodo_pago_tipo ?? 'otro')),
                        'tipo_movimiento' => 'abono',
                        'tipo_label' => 'Abono a credito',
                        'badge' => 'is-warning',
                        'fecha_timestamp' => $row->fecha !== null ? strtotime((string) $row->fecha) : 0,
                    ];
                });
            $rows = $rows->concat($creditPayments);
        }

        $sorted = $rows
            ->sortByDesc('fecha_timestamp')
            ->values();

        $total = $sorted->count();
        $currentPage = max(1, $page);
        $slice = $sorted
            ->forPage($currentPage, $perPage)
            ->values()
            ->map(function (array $row): array {
                unset($row['fecha_timestamp']);
                return $row;
            })
            ->all();

        return [
            'rows' => $slice,
            'pagination' => $this->manualPaginationMeta($currentPage, $perPage, $total),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildSaleDetail(int $customerId, int $saleId): ?array
    {
        $sale = DB::table('ventas as v')
            ->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.usuario_id')
            ->where('v.id', '=', $saleId)
            ->where('v.cliente_id', '=', $customerId)
            ->select([
                'v.id',
                'v.documento_numero',
                'v.tipo_documento',
                'v.fecha',
                'v.subtotal',
                'v.iva',
                'v.igtf',
                'v.total',
                'v.moneda',
                'v.estado',
                'c.rif as cliente_rif',
                'c.razon_social as cliente_nombre',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
                'u.username as usuario_username',
                'u.first_name as usuario_first_name',
                'u.last_name as usuario_last_name',
            ])
            ->first();

        if ($sale === null) {
            return null;
        }

        $items = DB::table('ventas_detalle as vd')
            ->where('vd.venta_id', '=', $saleId)
            ->orderBy('vd.id')
            ->get([
                'vd.id',
                'vd.sku',
                'vd.descripcion',
                'vd.cantidad',
                'vd.precio_unitario',
                'vd.total',
                'vd.total_usd',
            ])
            ->map(static function (object $row): array {
                return [
                    'id' => (int) ($row->id ?? 0),
                    'sku' => trim((string) ($row->sku ?? '')),
                    'descripcion' => trim((string) ($row->descripcion ?? '')),
                    'cantidad' => round((float) ($row->cantidad ?? 0), 4),
                    'precio_unitario' => round((float) ($row->precio_unitario ?? 0), 4),
                    'total' => round((float) ($row->total ?? 0), 2),
                    'total_usd' => round((float) ($row->total_usd ?? 0), 2),
                ];
            })
            ->values()
            ->all();

        $payments = DB::table('pagos as p')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'p.metodo_pago_id')
            ->where('p.venta_id', '=', $saleId)
            ->orderBy('p.fecha')
            ->orderBy('p.id')
            ->get([
                'p.id',
                'p.tipo_movimiento',
                'p.monto',
                'p.moneda',
                'p.referencia',
                'p.fecha',
                'mp.nombre as metodo_pago_nombre',
                'mp.tipo as metodo_pago_tipo',
            ])
            ->map(static function (object $row): array {
                return [
                    'id' => (int) ($row->id ?? 0),
                    'tipo_movimiento' => trim((string) ($row->tipo_movimiento ?? 'pago')),
                    'tipo_label' => trim((string) ($row->tipo_movimiento ?? 'pago')) === 'cambio' ? 'Cambio' : 'Pago',
                    'monto' => round((float) ($row->monto ?? 0), 2),
                    'moneda' => trim((string) ($row->moneda ?? 'VES')),
                    'referencia' => trim((string) ($row->referencia ?? '')),
                    'fecha' => $row->fecha !== null ? (string) $row->fecha : null,
                    'metodo_pago' => trim((string) ($row->metodo_pago_nombre ?? 'Pago')),
                    'metodo_tipo' => trim((string) ($row->metodo_pago_tipo ?? 'otro')),
                ];
            })
            ->values()
            ->all();

        $documents = Schema::hasTable('documentos_fiscales')
            ? DB::table('documentos_fiscales')
                ->where('venta_id', '=', $saleId)
                ->orderByDesc('id')
                ->get([
                    'id',
                    'tipo',
                    'correlativo',
                    'estado',
                    'emitido_at',
                    'archivo_pdf',
                ])
                ->map(static function (object $row): array {
                    return [
                        'id' => (int) ($row->id ?? 0),
                        'tipo' => trim((string) ($row->tipo ?? 'ticket')),
                        'correlativo' => trim((string) ($row->correlativo ?? '')),
                        'estado' => trim((string) ($row->estado ?? 'pendiente')),
                        'emitido_at' => $row->emitido_at !== null ? (string) $row->emitido_at : null,
                        'archivo_pdf' => trim((string) ($row->archivo_pdf ?? '')),
                    ];
                })
                ->values()
                ->all()
            : [];

        $documentIds = array_values(array_filter(array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $documents)));
        $notesQuery = DB::table('notas_credito_debito')
            ->where(function (Builder $builder) use ($saleId, $documentIds): void {
                $builder->where('venta_id', '=', $saleId);
                if ($documentIds !== []) {
                    $builder->orWhereIn('documento_fiscal_id', $documentIds);
                }
            })
            ->orderByDesc('fecha_operacion')
            ->orderByDesc('id');

        $notes = Schema::hasTable('notas_credito_debito')
            ? $notesQuery
                ->get([
                    'id',
                    'tipo',
                    'estado',
                    'categoria',
                    'motivo',
                    'monto',
                    'moneda',
                    'fecha_operacion',
                ])
                ->map(static function (object $row): array {
                    return [
                        'id' => (int) ($row->id ?? 0),
                        'tipo' => trim((string) ($row->tipo ?? 'credito')),
                        'estado' => trim((string) ($row->estado ?? 'registrada')),
                        'categoria' => trim((string) ($row->categoria ?? '')),
                        'motivo' => trim((string) ($row->motivo ?? '')),
                        'monto' => round((float) ($row->monto ?? 0), 2),
                        'moneda' => trim((string) ($row->moneda ?? 'VES')),
                        'fecha_operacion' => $row->fecha_operacion !== null ? (string) $row->fecha_operacion : null,
                    ];
                })
                ->values()
                ->all()
            : [];

        $credit = DB::table('ventas_credito')
            ->where('venta_id', '=', $saleId)
            ->first([
                'id',
                'total_usd',
                'abono_inicial_usd',
                'abonado_usd',
                'saldo_usd',
                'estado',
                'emitida_en',
                'pagada_en',
            ]);

        $cashierName = trim(implode(' ', array_values(array_filter([
            trim((string) ($sale->usuario_first_name ?? '')),
            trim((string) ($sale->usuario_last_name ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        if ($cashierName === '') {
            $cashierName = trim((string) ($sale->usuario_username ?? 'Sistema'));
        }

        $branchLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($sale->sucursal_codigo ?? '')),
            trim((string) ($sale->sucursal_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));

        return [
            'sale' => [
                'id' => (int) ($sale->id ?? 0),
                'documento_numero' => trim((string) ($sale->documento_numero ?? '')),
                'tipo_documento' => trim((string) ($sale->tipo_documento ?? 'ticket')),
                'fecha' => $sale->fecha !== null ? (string) $sale->fecha : null,
                'subtotal' => round((float) ($sale->subtotal ?? 0), 2),
                'iva' => round((float) ($sale->iva ?? 0), 2),
                'igtf' => round((float) ($sale->igtf ?? 0), 2),
                'total' => round((float) ($sale->total ?? 0), 2),
                'moneda' => trim((string) ($sale->moneda ?? 'VES')),
                'estado' => trim((string) ($sale->estado ?? 'emitida')),
                'estado_label' => $this->saleStateLabel((string) ($sale->estado ?? 'emitida')),
                'estado_badge' => $this->saleStateBadge((string) ($sale->estado ?? 'emitida')),
                'cliente_rif' => trim((string) ($sale->cliente_rif ?? '')),
                'cliente_nombre' => trim((string) ($sale->cliente_nombre ?? '')),
                'sucursal_label' => $branchLabel,
                'usuario_label' => $cashierName,
                'thermal_print_url' => route('clientes.sales.print', ['venta' => (int) ($sale->id ?? 0)]),
                'can_print' => trim((string) ($sale->estado ?? '')) === 'emitida',
            ],
            'items' => $items,
            'payments' => $payments,
            'documents' => $documents,
            'notes' => $notes,
            'credit' => $credit !== null ? [
                'id' => (int) ($credit->id ?? 0),
                'total_usd' => round((float) ($credit->total_usd ?? 0), 2),
                'abono_inicial_usd' => round((float) ($credit->abono_inicial_usd ?? 0), 2),
                'abonado_usd' => round((float) ($credit->abonado_usd ?? 0), 2),
                'saldo_usd' => round((float) ($credit->saldo_usd ?? 0), 2),
                'estado' => trim((string) ($credit->estado ?? 'vigente')),
                'estado_label' => $this->creditStateLabel((string) ($credit->estado ?? 'vigente')),
                'estado_badge' => $this->creditStateBadge((string) ($credit->estado ?? 'vigente')),
                'emitida_en' => $credit->emitida_en !== null ? (string) $credit->emitida_en : null,
                'pagada_en' => $credit->pagada_en !== null ? (string) $credit->pagada_en : null,
            ] : null,
        ];
    }

    private function resolvePrintableSale(int $saleId): ?object
    {
        return DB::table('ventas')
            ->where('id', '=', max(0, $saleId))
            ->whereNotNull('cliente_id')
            ->first(['id', 'cliente_id', 'estado', 'documento_numero']);
    }

    private function normalizeSalePrintFormat(string $value): ?string
    {
        $normalized = Str::lower(trim($value));

        return match ($normalized) {
            '', '58', '58mm', 'thermal_58', 'ticket_58mm' => 'ticket_58mm',
            '80', '80mm', 'thermal_80', 'ticket_80mm' => 'ticket_80mm',
            'a4', 'pdf' => 'a4',
            default => null,
        };
    }

    private function resolveClientPrintEquipo(Request $request): ?array
    {
        $resolved = $this->equipoRegistry->resolve($request);
        if (is_array($resolved)) {
            return $resolved;
        }

        $userId = $request->user() ? (int) $request->user()->id : null;
        $recovered = $this->equipoRegistry->recoverPermanentDeviceForRequest($request, $userId, true);

        return is_array($recovered['equipo'] ?? null) ? $recovered['equipo'] : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSalePrintOptions(Request $request): array
    {
        $equipo = $this->resolveClientPrintEquipo($request);
        $enabled = is_array($equipo) && (bool) ($equipo['usa_impresora_termica'] ?? false);
        $width = is_array($equipo) && ((int) ($equipo['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58;
        $equipoLabel = is_array($equipo)
            ? trim((string) ($equipo['nombre_visible'] ?? $equipo['nombre'] ?? 'Equipo POS'))
            : '';
        $inactiveReason = is_array($equipo)
            ? 'La impresora termica no esta activa para este equipo.'
            : 'No se detecto un equipo POS activo para validar la impresora termica.';

        return [
            'equipo' => is_array($equipo) ? [
                'id' => (int) ($equipo['id'] ?? 0),
                'nombre' => $equipoLabel,
                'usa_impresora_termica' => $enabled,
                'impresora_ancho_mm' => $width,
            ] : null,
            'thermal_enabled' => $enabled,
            'thermal_width_mm' => $enabled ? $width : null,
            'formats' => [
                'ticket_58mm' => [
                    'enabled' => $enabled && $width === 58,
                    'reason' => $enabled
                        ? ($width === 58 ? '' : 'La impresora activa del equipo es de 80 mm.')
                        : $inactiveReason,
                ],
                'ticket_80mm' => [
                    'enabled' => $enabled && $width === 80,
                    'reason' => $enabled
                        ? ($width === 80 ? '' : 'La impresora activa del equipo es de 58 mm.')
                        : $inactiveReason,
                ],
                'a4' => [
                    'enabled' => true,
                    'reason' => '',
                ],
            ],
            'message' => $enabled
                ? 'Impresora termica activa: ' . $width . ' mm' . ($equipoLabel !== '' ? ' | ' . $equipoLabel : '')
                : $inactiveReason,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSaleThermalDocument(Request $request, int $saleId, string $format): array
    {
        $equipo = $this->resolveClientPrintEquipo($request) ?? [];
        $equipo['ticket_plantilla_codigo'] = $format;

        return $this->thermalTicketPrintService->buildSaleDocument($saleId, $equipo);
    }

    private function buildSaleBrowserPrintUrl(int $saleId, string $format): string
    {
        return (string) route('clientes.sales.print', [
            'venta' => $saleId,
            'format' => $format,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dispatchSalePrinting(Request $request, int $saleId, string $format, string $documentNumber = ''): array
    {
        if ($format === 'a4') {
            return [
                'ok' => false,
                'available' => false,
                'attempted' => false,
                'requires_client' => true,
                'mode' => 'browser',
                'copies' => 1,
                'message' => 'Vista A4 preparada para imprimir la compra.',
                'url' => $this->buildSaleBrowserPrintUrl($saleId, $format),
                'sale_id' => $saleId,
                'documento_numero' => $documentNumber,
                'requested_format' => $format,
            ];
        }

        try {
            $document = $this->buildSaleThermalDocument($request, $saleId, $format);
            $printing = $this->thermalTicketPrintService->dispatchDocument(
                $document,
                null,
                true
            );
            $printing['requested_format'] = $format;

            return $printing;
        } catch (Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'available' => false,
                'attempted' => false,
                'requires_client' => false,
                'mode' => 'none',
                'copies' => 1,
                'message' => 'No se pudo preparar la impresion de la compra: ' . trim((string) $exception->getMessage()),
                'url' => null,
                'sale_id' => $saleId,
                'documento_numero' => $documentNumber,
                'requested_format' => $format,
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $printing
     */
    private function makePrintingJsonResponse(array $printing, int $errorStatus = 409): JsonResponse
    {
        $ok = $this->isHandledPrintingResponse($printing);

        return response()->json([
            'ok' => $ok,
            'message' => $printing['message'] ?? ($ok ? 'Impresion procesada.' : 'No se pudo procesar la impresion.'),
            'data' => [
                'printing' => $printing,
            ],
        ], $ok ? 200 : $errorStatus);
    }

    /**
     * @param  array<string, mixed>  $printing
     */
    private function isHandledPrintingResponse(array $printing): bool
    {
        if ((bool) ($printing['ok'] ?? false)) {
            return true;
        }

        $requiresClient = (bool) ($printing['requires_client'] ?? false);
        $browserUrl = trim((string) ($printing['url'] ?? ''));
        if ($requiresClient && $browserUrl !== '') {
            return true;
        }

        return (bool) ($printing['attempted'] ?? false) || (bool) ($printing['available'] ?? false);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildCreditDetail(int $customerId, int $creditId): ?array
    {
        $credit = DB::table('ventas_credito as vc')
            ->join('ventas as v', 'v.id', '=', 'vc.venta_id')
            ->leftJoin('clientes as c', 'c.id', '=', 'vc.cliente_id')
            ->leftJoin('sucursales as s', 's.id', '=', 'vc.sucursal_id')
            ->where('vc.id', '=', $creditId)
            ->where('vc.cliente_id', '=', $customerId)
            ->select([
                'vc.id',
                'vc.venta_id',
                'vc.cliente_id',
                'vc.total_usd',
                'vc.abono_inicial_usd',
                'vc.abonado_usd',
                'vc.saldo_usd',
                'vc.estado',
                'vc.emitida_en',
                'vc.pagada_en',
                'v.documento_numero',
                'v.fecha as venta_fecha',
                'v.total as venta_total_ves',
                'c.rif as cliente_rif',
                'c.razon_social as cliente_nombre',
                'c.telefono as cliente_telefono',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ])
            ->first();

        if ($credit === null) {
            return null;
        }

        $abonos = Schema::hasTable('ventas_credito_abonos')
            ? DB::table('ventas_credito_abonos as vca')
                ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'vca.metodo_pago_id')
                ->where('vca.venta_credito_id', '=', $creditId)
                ->orderBy('vca.fecha')
                ->orderBy('vca.id')
                ->get([
                    'vca.id',
                    'vca.venta_id',
                    'vca.monto',
                    'vca.monto_ves',
                    'vca.monto_usd_equivalente',
                    'vca.referencia',
                    'vca.fecha',
                    'mp.nombre as metodo_pago_nombre',
                    'mp.tipo as metodo_pago_tipo',
                ])
                ->map(static function (object $row): array {
                    return [
                        'id' => (int) ($row->id ?? 0),
                        'venta_id' => (int) ($row->venta_id ?? 0),
                        'monto' => round((float) ($row->monto ?? 0), 2),
                        'monto_ves' => round((float) ($row->monto_ves ?? 0), 2),
                        'monto_usd_equivalente' => round((float) ($row->monto_usd_equivalente ?? 0), 2),
                        'referencia' => trim((string) ($row->referencia ?? '')),
                        'fecha' => $row->fecha !== null ? (string) $row->fecha : null,
                        'metodo_pago' => trim((string) ($row->metodo_pago_nombre ?? 'Abono')),
                        'metodo_tipo' => trim((string) ($row->metodo_pago_tipo ?? 'otro')),
                    ];
                })
                ->values()
                ->all()
            : [];

        $items = DB::table('ventas_detalle as vd')
            ->where('vd.venta_id', '=', (int) ($credit->venta_id ?? 0))
            ->orderBy('vd.id')
            ->get([
                'vd.id',
                'vd.sku',
                'vd.descripcion',
                'vd.cantidad',
                'vd.total',
                'vd.total_usd',
            ])
            ->map(static function (object $row): array {
                return [
                    'id' => (int) ($row->id ?? 0),
                    'sku' => trim((string) ($row->sku ?? '')),
                    'descripcion' => trim((string) ($row->descripcion ?? '')),
                    'cantidad' => round((float) ($row->cantidad ?? 0), 4),
                    'total' => round((float) ($row->total ?? 0), 2),
                    'total_usd' => round((float) ($row->total_usd ?? 0), 2),
                ];
            })
            ->values()
            ->all();

        $latestPayment = collect($abonos)
            ->pluck('fecha')
            ->filter(static fn ($value): bool => is_string($value) && trim($value) !== '')
            ->sortDesc()
            ->first();
        $referenceAt = is_string($latestPayment) && $latestPayment !== ''
            ? $latestPayment
            : ($credit->emitida_en !== null ? (string) $credit->emitida_en : null);
        $days = null;
        if (trim((string) ($credit->estado ?? '')) === 'vigente' && round((float) ($credit->saldo_usd ?? 0), 2) > 0 && $referenceAt !== null) {
            try {
                        $days = (int) Carbon::parse($referenceAt)->diffInDays(Carbon::now());
            } catch (Throwable) {
                $days = null;
            }
        }

        $branchLabel = trim(implode(' | ', array_values(array_filter([
            trim((string) ($credit->sucursal_codigo ?? '')),
            trim((string) ($credit->sucursal_nombre ?? '')),
        ], static fn ($value): bool => $value !== ''))));
        $whatsapp = $this->buildCreditWhatsappPayload($credit, [
            'documento_numero' => trim((string) ($credit->documento_numero ?? '')),
            'saldo_usd' => round((float) ($credit->saldo_usd ?? 0), 2),
            'dias_desde_ultimo_pago' => $days,
        ]);

        return [
            'credit' => [
                'id' => (int) ($credit->id ?? 0),
                'venta_id' => (int) ($credit->venta_id ?? 0),
                'cliente_id' => (int) ($credit->cliente_id ?? 0),
                'documento_numero' => trim((string) ($credit->documento_numero ?? '')),
                'venta_fecha' => $credit->venta_fecha !== null ? (string) $credit->venta_fecha : null,
                'venta_total_ves' => round((float) ($credit->venta_total_ves ?? 0), 2),
                'cliente_rif' => trim((string) ($credit->cliente_rif ?? '')),
                'cliente_nombre' => trim((string) ($credit->cliente_nombre ?? '')),
                'cliente_telefono' => trim((string) ($credit->cliente_telefono ?? '')),
                'sucursal_label' => $branchLabel,
                'total_usd' => round((float) ($credit->total_usd ?? 0), 2),
                'abono_inicial_usd' => round((float) ($credit->abono_inicial_usd ?? 0), 2),
                'abonado_usd' => round((float) ($credit->abonado_usd ?? 0), 2),
                'saldo_usd' => round((float) ($credit->saldo_usd ?? 0), 2),
                'estado' => trim((string) ($credit->estado ?? 'vigente')),
                'estado_label' => $this->creditStateLabel((string) ($credit->estado ?? 'vigente')),
                'estado_badge' => $this->creditStateBadge((string) ($credit->estado ?? 'vigente')),
                'emitida_en' => $credit->emitida_en !== null ? (string) $credit->emitida_en : null,
                'pagada_en' => $credit->pagada_en !== null ? (string) $credit->pagada_en : null,
                'ultimo_pago_at' => is_string($latestPayment) && $latestPayment !== '' ? $latestPayment : null,
                'dias_desde_ultimo_pago' => $days !== null ? (int) $days : null,
                'whatsapp_available' => $whatsapp['available'],
                'whatsapp_url' => $whatsapp['url'],
            ],
            'abonos' => $abonos,
            'items' => $items,
        ];
    }

    private function resolveCustomer(int $customerId): ?object
    {
        $id = max(0, $customerId);
        if ($id <= 0) {
            return null;
        }

        return DB::table('clientes as c')
            ->leftJoin('sucursales as s', 's.id', '=', 'c.sucursal_id')
            ->where('c.id', '=', $id)
            ->select([
                'c.id',
                'c.rif',
                'c.razon_social',
                'c.email',
                'c.telefono',
                'c.direccion_fiscal',
                'c.tipo',
                'c.limite_credito',
                'c.sucursal_id',
                'c.activo',
                'c.created_at',
                'c.updated_at',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ])
            ->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadBranchOptions(): array
    {
        if (!Schema::hasTable('sucursales')) {
            return [];
        }

        return DB::table('sucursales')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre'])
            ->map(static function (object $row): array {
                return [
                    'id' => (int) ($row->id ?? 0),
                    'codigo' => trim((string) ($row->codigo ?? '')),
                    'nombre' => trim((string) ($row->nombre ?? '')),
                    'label' => trim(implode(' | ', array_values(array_filter([
                        trim((string) ($row->codigo ?? '')),
                        trim((string) ($row->nombre ?? '')),
                    ], static fn ($value): bool => $value !== '')))),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function customerValidationRules(?int $customerId = null): array
    {
        $rifRule = Rule::unique('clientes', 'rif');
        if ($customerId !== null && $customerId > 0) {
            $rifRule = $rifRule->ignore($customerId);
        }

        return [
            'rif' => ['required', 'string', 'max:20', $rifRule],
            'razon_social' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion_fiscal' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', Rule::in(self::CUSTOMER_TYPES)],
            'limite_credito' => ['nullable', 'numeric', 'min:0'],
            'sucursal_id' => ['nullable', 'integer', Rule::exists('sucursales', 'id')],
            'activo' => ['nullable', 'boolean'],
        ];
    }

    private function customerTypeLabel(string $type): string
    {
        return match (Str::lower(trim($type))) {
            'empresa' => 'Empresa',
            'gobierno' => 'Gobierno',
            default => 'Cliente final',
        };
    }

    private function saleStateLabel(string $state): string
    {
        return match (Str::lower(trim($state))) {
            'anulada' => 'Anulada',
            'emitida' => 'Emitida',
            default => 'Borrador',
        };
    }

    private function saleStateBadge(string $state): string
    {
        return match (Str::lower(trim($state))) {
            'anulada' => 'is-danger',
            'emitida' => 'is-success',
            default => 'is-neutral',
        };
    }

    private function creditStateLabel(string $state): string
    {
        return match (Str::lower(trim($state))) {
            'pagado' => 'Pagado',
            'anulada' => 'Anulado',
            default => 'Vigente',
        };
    }

    private function creditStateBadge(string $state): string
    {
        return match (Str::lower(trim($state))) {
            'pagado' => 'is-success',
            'anulada' => 'is-danger',
            default => 'is-warning',
        };
    }

    private function normalizeDetailSection(string $section): string
    {
        $normalized = Str::lower(trim($section));

        return in_array($normalized, self::DETAIL_SECTIONS, true) ? $normalized : 'resumen';
    }

    /**
     * @param  object|array<string, mixed>|null  $customer
     * @param  array<string, mixed>  $metrics
     * @return array{available:bool,url:string,message:string}
     */
    private function buildCustomerWhatsappPayload(object|array|null $customer, array $metrics): array
    {
        $phone = is_array($customer)
            ? trim((string) ($customer['telefono'] ?? ''))
            : trim((string) ($customer?->telefono ?? ''));
        $name = is_array($customer)
            ? trim((string) ($customer['razon_social'] ?? 'cliente'))
            : trim((string) ($customer?->razon_social ?? 'cliente'));
        $document = is_array($customer)
            ? trim((string) ($customer['rif'] ?? ''))
            : trim((string) ($customer?->rif ?? ''));

        $pendingBalance = round((float) ($metrics['saldo_pendiente'] ?? 0), 2);
        $days = isset($metrics['dias_desde_ultimo_pago']) && $metrics['dias_desde_ultimo_pago'] !== null
            ? (int) $metrics['dias_desde_ultimo_pago']
            : null;
        $documentNumber = trim((string) ($metrics['ultimo_credito_documento_numero'] ?? ''));
        $phoneDigits = $this->normalizeWhatsappPhone($phone);
        if ($phoneDigits === '' || $pendingBalance <= 0) {
            return [
                'available' => false,
                'url' => '',
                'message' => '',
            ];
        }

        $parts = [
            'Hola *' . ($name !== '' ? $name : 'cliente') . '*.',
            'Te escribimos desde administracion por tu saldo pendiente.',
            'Saldo actual: *USD ' . number_format($pendingBalance, 2, ',', '.') . '*.',
        ];
        if ($document !== '') {
            $parts[] = 'Documento cliente: *' . $document . '*.';
        }
        if ($documentNumber !== '') {
            $parts[] = 'Compra de referencia: *' . $documentNumber . '*.';
        }
        if ($days !== null) {
            $parts[] = 'Han pasado *' . $days . '* dias desde el ultimo pago registrado.';
        }
        $parts[] = 'Quedamos atentos para ayudarte a regularizarlo.';

        $message = implode(' ', $parts);

        return [
            'available' => true,
            'url' => 'https://wa.me/' . $phoneDigits . '?text=' . urlencode($message),
            'message' => $message,
        ];
    }

    /**
     * @param  object|array<string, mixed>|null  $customer
     * @param  array<string, mixed>  $credit
     * @return array{available:bool,url:string,message:string}
     */
    private function buildCreditWhatsappPayload(object|array|null $customer, array $credit): array
    {
        $phone = is_array($customer)
            ? trim((string) ($customer['telefono'] ?? $customer['cliente_telefono'] ?? ''))
            : trim((string) ($customer?->telefono ?? $customer?->cliente_telefono ?? ''));
        $name = is_array($customer)
            ? trim((string) ($customer['razon_social'] ?? $customer['cliente_nombre'] ?? 'cliente'))
            : trim((string) ($customer?->razon_social ?? $customer?->cliente_nombre ?? 'cliente'));
        $phoneDigits = $this->normalizeWhatsappPhone($phone);
        $pendingBalance = round((float) ($credit['saldo_usd'] ?? 0), 2);
        if ($phoneDigits === '' || $pendingBalance <= 0) {
            return [
                'available' => false,
                'url' => '',
                'message' => '',
            ];
        }

        $documentNumber = trim((string) ($credit['documento_numero'] ?? ''));
        $days = isset($credit['dias_desde_ultimo_pago']) && $credit['dias_desde_ultimo_pago'] !== null
            ? (int) $credit['dias_desde_ultimo_pago']
            : null;

        $parts = [
            'Hola *' . ($name !== '' ? $name : 'cliente') . '*.',
            'Te contactamos por el credito asociado a la compra *' . ($documentNumber !== '' ? $documentNumber : 'sin documento') . '*.',
            'Saldo pendiente actual: *USD ' . number_format($pendingBalance, 2, ',', '.') . '*.',
        ];
        if ($days !== null) {
            $parts[] = 'Han pasado *' . $days . '* dias desde el ultimo pago registrado.';
        }
        $parts[] = 'Quedamos atentos para apoyarte con la regularizacion.';

        $message = implode(' ', $parts);

        return [
            'available' => true,
            'url' => 'https://wa.me/' . $phoneDigits . '?text=' . urlencode($message),
            'message' => $message,
        ];
    }

    private function normalizeWhatsappPhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if ($digits === '') {
            return '';
        }
        if (Str::startsWith($digits, '00') && strlen($digits) > 4) {
            return substr($digits, 2);
        }
        if (Str::startsWith($digits, '58')) {
            return $digits;
        }
        if (Str::startsWith($digits, '0') && strlen($digits) === 11) {
            return '58' . substr($digits, 1);
        }
        if (strlen($digits) <= 10) {
            return '58' . ltrim($digits, '0');
        }

        return $digits;
    }

    /**
     * @return array<string, int>
     */
    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => (int) $paginator->currentPage(),
            'last_page' => (int) $paginator->lastPage(),
            'per_page' => (int) $paginator->perPage(),
            'total' => (int) $paginator->total(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function manualPaginationMeta(int $page, int $perPage, int $total): array
    {
        $currentPage = max(1, $page);
        $safePerPage = max(1, $perPage);
        $lastPage = max(1, (int) ceil($total / $safePerPage));

        return [
            'current_page' => min($currentPage, $lastPage),
            'last_page' => $lastPage,
            'per_page' => $safePerPage,
            'total' => $total,
        ];
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = $exception->getMessage();
        if (Str::contains($message, ['Duplicate entry', 'for key', 'clientes.rif'])) {
            return 'El RIF indicado ya esta registrado para otro cliente.';
        }

        return $fallback;
    }
}
