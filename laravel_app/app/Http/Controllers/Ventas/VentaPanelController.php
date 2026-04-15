<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\BiopagoConfiguracion;
use App\Support\AdminCredentialResolver;
use App\Support\BiopagoGateway;
use App\Support\PosAdminApprovalService;
use App\Support\ProductUnitCatalog;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
use App\Support\TiendaOnlineCartService;
use App\Support\UserAccessService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class VentaPanelController extends Controller
{
    /**
     * @var string
     */
    private const POS_CASH_SESSION_KEY = 'ventas.pos.caja';
    private const POS_RESERVATION_HEADER = 'X-POS-RESERVA';
    private const POS_DEVICE_HEADER = 'X-POS-EQUIPO';
    private const POS_RESERVATION_TTL_MINUTES = 45;
    private const POS_DRAFT_LOCK_TTL_MINUTES = 25;
    private const POS_CREDIT_LOCK_TTL_MINUTES = 12;
    private const POS_SECURE_EXIT_MAX_ATTEMPTS = 5;
    private const POS_SECURE_EXIT_COMBO = 'Ctrl + Shift + X';
    private const MOVEMENT_PAYMENT = 'pago';
    private const MOVEMENT_CHANGE = 'cambio';
    private const PAYMENT_TYPE_BIOPAGO = 'biopago';
    private const PAYMENT_MODE_CASH = 'contado';
    private const PAYMENT_MODE_CREDIT = 'credito';
    private const CREDIT_STATE_OPEN = 'vigente';
    private const CREDIT_STATE_PAID = 'pagado';
    private const CREDIT_STATE_CANCELED = 'anulada';
    private const MONEY_TOLERANCE_USD = 0.02;
    private const LINE_TYPE_PRODUCT = 'producto';
    private const LINE_TYPE_SERVICE = 'servicio';
    private const LINE_TYPE_CHARGE = 'cargo';
    private const DELIVERY_CHARGE_SKU = 'DELIVERY';
    private const DELIVERY_CHARGE_DESCRIPTION = 'Servicio delivery';
    /**
     * @var array<int, string>
     */
    private const CHANGE_BLOCKED_TYPES = ['tarjeta', self::PAYMENT_TYPE_BIOPAGO];

    /**
     * @var array<int, string>
     */
    private const POS_ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'cajero', 'cajera'];

    /**
     * @var array<int, string>
     */
    private const DOCUMENT_TYPES = ['factura', 'factura_simplificada', 'ticket'];
    /**
     * @var array<int, string>
     */
    private const LINE_TYPES = [self::LINE_TYPE_PRODUCT, self::LINE_TYPE_SERVICE, self::LINE_TYPE_CHARGE];
    /**
     * @var array<int, string>
     */
    private const QUICK_PRODUCT_SUPPORTED_CURRENCIES = ['VES', 'USD', 'EUR', 'CNY', 'TRY', 'RUB', 'USDT', 'COP', 'BRL'];
    private const QUICK_PRODUCT_DEFAULT_IMAGE = 'assets/images/products/default.svg';

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly BiopagoGateway $biopagoGateway,
        private readonly ThermalTicketPrintService $thermalTicketPrintService,
        private readonly TiendaOnlineCartService $tiendaOnlineCartService,
        private readonly UserAccessService $userAccess,
        private readonly AdminCredentialResolver $adminCredentialResolver,
        private readonly PosAdminApprovalService $posAdminApprovals
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $roleNames = $this->resolveRoleNames($user ? (int) $user->id : null);
        $canUsePos = $this->hasAllowedPosRole($roleNames);

        return view('ventas.panel.index', [
            'canUsePos' => $canUsePos,
            'posRoleNames' => $roleNames,
            'cashState' => $this->readCashState($request),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $perPage = max(5, min(100, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));
        $stateFilter = Str::lower(trim((string) $request->query('estado', '')));
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $query = DB::table('ventas as v')
            ->join('sucursales as s', 's.id', '=', 'v.sucursal_id')
            ->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.usuario_id')
            ->leftJoin('tasas_cambio as t', 't.id', '=', 'v.tasa_id')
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
                'v.tasa_id',
                'v.estado',
                'v.sucursal_id',
                'v.cliente_id',
                'v.usuario_id',
                'v.created_at',
                'v.updated_at',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
                'c.rif as cliente_rif',
                'c.razon_social as cliente_nombre',
                'u.username as usuario_username',
                'u.first_name as usuario_first_name',
                'u.last_name as usuario_last_name',
                't.moneda_origen as tasa_origen',
                't.moneda_destino as tasa_destino',
                't.valor as tasa_valor',
            ])
            ->selectRaw('(SELECT COUNT(*) FROM ventas_detalle vd WHERE vd.venta_id = v.id) as items_total');
        if (Schema::hasColumn('ventas', 'equipo_id')) {
            $query->addSelect('v.equipo_id');
        }
        if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
            $query->addSelect('v.tasa_valor_aplicada');
        }

        if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
            $query->where('v.equipo_id', '=', $equipoId);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('v.documento_numero', 'like', "%{$search}%")
                    ->orWhere('v.tipo_documento', 'like', "%{$search}%")
                    ->orWhere('v.estado', 'like', "%{$search}%")
                    ->orWhere('s.codigo', 'like', "%{$search}%")
                    ->orWhere('s.nombre', 'like', "%{$search}%")
                    ->orWhere('c.rif', 'like', "%{$search}%")
                    ->orWhere('c.razon_social', 'like', "%{$search}%");
            });
        }

        if ($stateFilter !== '') {
            $allowedStates = ['borrador', 'emitida', 'anulada'];
            if (in_array($stateFilter, $allowedStates, true)) {
                $query->where('v.estado', '=', $stateFilter);
            }
        }

        $paginator = $query
            ->orderByDesc('v.fecha')
            ->orderByDesc('v.id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($paginator->items())->map(function (object $row): array {
            $currency = $this->normalizeCurrency($row->moneda ?? 'VES');
            $rateToVes = $this->resolveSaleRateToVes($row, $currency);
            $usdRateToVes = $this->resolveAppliedUsdRateToVes($row);
            $total = round((float) ($row->total ?? 0), 2);
            $totalVes = null;
            $totalUsd = null;
            if ($currency === 'VES') {
                $totalVes = $total;
                $rateToVes = 1.0;
            } elseif ($rateToVes !== null && $rateToVes > 0) {
                $totalVes = round($total * $rateToVes, 2);
            }
            if ($currency === 'USD') {
                $totalUsd = $total;
            } elseif ($totalVes !== null && $usdRateToVes !== null && $usdRateToVes > 0) {
                $totalUsd = round($totalVes / $usdRateToVes, 2);
            }

            $estado = trim((string) $row->estado);
            $estadoBadge = match ($estado) {
                'emitida' => 'is-success',
                'anulada' => 'is-danger',
                default => 'is-warning',
            };

            $usuario = trim((string) (($row->usuario_first_name ?? '') . ' ' . ($row->usuario_last_name ?? '')));
            if ($usuario === '') {
                $usuario = trim((string) ($row->usuario_username ?? ''));
            }
            if ($usuario === '') {
                $usuario = 'Sistema';
            }

            return [
                'id' => (int) $row->id,
                'documento_numero' => trim((string) $row->documento_numero),
                'tipo_documento' => trim((string) $row->tipo_documento),
                'tipo_documento_label' => $this->documentTypeLabel((string) $row->tipo_documento),
                'fecha' => $row->fecha ? date('Y-m-d H:i:s', strtotime((string) $row->fecha)) : null,
                'fecha_label' => $row->fecha ? date('d/m/Y H:i', strtotime((string) $row->fecha)) : null,
                'fecha_input' => $row->fecha ? date('Y-m-d\\TH:i', strtotime((string) $row->fecha)) : null,
                'subtotal' => number_format((float) $row->subtotal, 2, '.', ''),
                'subtotal_label' => number_format((float) $row->subtotal, 2, ',', '.'),
                'iva' => number_format((float) ($row->iva ?? 0), 2, '.', ''),
                'iva_label' => number_format((float) ($row->iva ?? 0), 2, ',', '.'),
                'igtf' => number_format((float) ($row->igtf ?? 0), 2, '.', ''),
                'igtf_label' => number_format((float) ($row->igtf ?? 0), 2, ',', '.'),
                'total' => number_format($total, 2, '.', ''),
                'total_label' => number_format($total, 2, ',', '.'),
                'total_ves' => $totalVes !== null ? number_format($totalVes, 2, '.', '') : null,
                'total_ves_label' => $totalVes !== null ? number_format($totalVes, 2, ',', '.') : 'N/D',
                'moneda' => $currency,
                'tasa_id' => $row->tasa_id !== null ? (int) $row->tasa_id : null,
                'tasa_valor_aplicada' => isset($row->tasa_valor_aplicada) && $row->tasa_valor_aplicada !== null
                    ? number_format((float) $row->tasa_valor_aplicada, 2, '.', '')
                    : null,
                'tasa_to_ves' => $rateToVes !== null ? number_format((float) $rateToVes, 2, '.', '') : null,
                'tasa_to_ves_label' => $rateToVes !== null ? number_format((float) $rateToVes, 2, ',', '.') : null,
                'tasa_usd_ves' => $usdRateToVes !== null ? number_format((float) $usdRateToVes, 2, '.', '') : null,
                'tasa_usd_ves_label' => $usdRateToVes !== null ? number_format((float) $usdRateToVes, 2, ',', '.') : null,
                'total_usd' => $totalUsd !== null ? number_format((float) $totalUsd, 2, '.', '') : null,
                'total_usd_label' => $totalUsd !== null ? number_format((float) $totalUsd, 2, ',', '.') : 'N/D',
                'estado' => $estado,
                'estado_label' => $this->stateLabel($estado),
                'estado_badge' => $estadoBadge,
                'editable' => $estado === 'borrador',
                'emitable' => $estado === 'borrador',
                'eliminable' => $estado === 'borrador',
                'sucursal_id' => (int) $row->sucursal_id,
                'sucursal_codigo' => trim((string) $row->sucursal_codigo),
                'sucursal_nombre' => trim((string) $row->sucursal_nombre),
                'cliente_id' => $row->cliente_id !== null ? (int) $row->cliente_id : null,
                'cliente_rif' => $row->cliente_rif !== null ? trim((string) $row->cliente_rif) : null,
                'cliente_nombre' => $row->cliente_nombre !== null ? trim((string) $row->cliente_nombre) : 'Consumidor final',
                'usuario_id' => $row->usuario_id !== null ? (int) $row->usuario_id : null,
                'equipo_id' => isset($row->equipo_id) && $row->equipo_id !== null ? (int) $row->equipo_id : null,
                'usuario' => $usuario,
                'items_total' => (int) ($row->items_total ?? 0),
                'created_at' => $row->created_at ? date('d/m/Y H:i', strtotime((string) $row->created_at)) : null,
                'updated_at' => $row->updated_at ? date('d/m/Y H:i', strtotime((string) $row->updated_at)) : null,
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
                'estado' => $stateFilter,
            ],
        ]);
    }

    public function creditList(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->supportsCreditAccounts()) {
            return response()->json([
                'ok' => true,
                'rows' => [],
                'message' => 'Las tablas de credito no estan disponibles. Ejecuta migraciones para habilitar cuentas por cobrar.',
            ]);
        }

        $validated = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'q' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'string', Rule::in([self::CREDIT_STATE_OPEN, self::CREDIT_STATE_PAID, self::CREDIT_STATE_CANCELED, 'todos'])],
        ], [
            'sucursal_id.required' => 'Debes seleccionar una sucursal para consultar cuentas a credito.',
            'sucursal_id.exists' => 'La sucursal seleccionada no es valida.',
        ]);

        $sucursalId = (int) $validated['sucursal_id'];
        $search = trim((string) ($validated['q'] ?? ''));
        $stateFilter = Str::lower(trim((string) ($validated['estado'] ?? self::CREDIT_STATE_OPEN)));
        $equipoId = $this->resolveCurrentPosEquipoId($request);
        $lockEnabled = $this->supportsCreditLocks();
        $hasCreditPaymentsTable = Schema::hasTable('ventas_credito_abonos');
        $hasCustomerPhoneColumn = Schema::hasColumn('clientes', 'telefono');

        $query = DB::table('ventas_credito as vc')
            ->join('ventas as v', 'v.id', '=', 'vc.venta_id')
            ->leftJoin('clientes as c', 'c.id', '=', 'vc.cliente_id')
            ->where('vc.sucursal_id', '=', $sucursalId)
            ->select([
                'vc.id',
                'vc.venta_id',
                'vc.sucursal_id',
                'vc.cliente_id',
                'vc.total_usd',
                'vc.abono_inicial_usd',
                'vc.abonado_usd',
                'vc.saldo_usd',
                'vc.estado',
                'vc.tasa_emision_id',
                'vc.tasa_emision_usd_ves',
                'vc.emitida_en',
                'vc.pagada_en',
                'v.documento_numero',
                'v.fecha as venta_fecha',
                'v.total as venta_total_ves',
                'c.rif as cliente_rif',
                'c.razon_social as cliente_nombre',
            ]);
        if ($hasCustomerPhoneColumn) {
            $query->addSelect('c.telefono as cliente_telefono');
        } else {
            $query->addSelect(DB::raw('NULL as cliente_telefono'));
        }
        if ($hasCreditPaymentsTable) {
            $abonosSubquery = DB::table('ventas_credito_abonos as vca')
                ->selectRaw('vca.venta_credito_id, COUNT(*) as abonos_count')
                ->groupBy('vca.venta_credito_id');
            $query->leftJoinSub($abonosSubquery, 'abonos', static function ($join): void {
                $join->on('abonos.venta_credito_id', '=', 'vc.id');
            });
            $query->addSelect(DB::raw('COALESCE(abonos.abonos_count, 0) as abonos_count'));
        } else {
            $query->addSelect(DB::raw('0 as abonos_count'));
        }
        if ($lockEnabled && Schema::hasTable('pos_equipos')) {
            $query
                ->leftJoin('pos_equipos as pe', 'pe.id', '=', 'vc.lock_equipo_id')
                ->addSelect([
                    'vc.lock_equipo_id',
                    'vc.lock_expires_at',
                    'pe.codigo as lock_equipo_codigo',
                    'pe.nombre as lock_equipo_nombre',
                ]);
        }

        if ($stateFilter !== '' && $stateFilter !== 'todos') {
            $query->where('vc.estado', '=', $stateFilter);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('v.documento_numero', 'like', "%{$search}%")
                    ->orWhere('c.rif', 'like', "%{$search}%")
                    ->orWhere('c.razon_social', 'like', "%{$search}%");
            });
        }

        $todayUsdRate = $this->resolveRateToVes('USD');
        $rows = $query
            ->orderByDesc('vc.emitida_en')
            ->orderByDesc('vc.id')
            ->limit(120)
            ->get()
            ->map(function (object $row) use ($todayUsdRate, $equipoId, $lockEnabled): array {
                $saldoUsd = round((float) ($row->saldo_usd ?? 0), 2);
                $totalUsd = round((float) ($row->total_usd ?? 0), 2);
                $abonadoUsd = round((float) ($row->abonado_usd ?? 0), 2);
                $abonosCount = max(0, (int) ($row->abonos_count ?? 0));
                $todayVes = $todayUsdRate !== null && $todayUsdRate > 0
                    ? round($saldoUsd * $todayUsdRate, 2)
                    : null;
                $customerRif = trim((string) ($row->cliente_rif ?? ''));
                $customerName = trim((string) ($row->cliente_nombre ?? ''));
                $customerPhone = trim((string) ($row->cliente_telefono ?? ''));
                $customerLabel = trim(implode(' | ', array_values(array_filter([$customerRif, $customerName], static fn ($value): bool => $value !== ''))));
                $lockEquipoId = null;
                $lockExpiresAt = null;
                $lockCode = '';
                $lockName = '';
                if ($lockEnabled) {
                    $lockEquipoId = property_exists($row, 'lock_equipo_id') && $row->lock_equipo_id !== null
                        ? (int) $row->lock_equipo_id
                        : null;
                    $lockExpiresAt = property_exists($row, 'lock_expires_at') && $row->lock_expires_at
                        ? Carbon::parse((string) $row->lock_expires_at)
                        : null;
                    $lockCode = trim((string) (property_exists($row, 'lock_equipo_codigo') ? $row->lock_equipo_codigo : ''));
                    $lockName = trim((string) (property_exists($row, 'lock_equipo_nombre') ? $row->lock_equipo_nombre : ''));
                }
                $lockVigente = $lockEnabled
                    && $lockEquipoId !== null
                    && $lockEquipoId > 0
                    && ($lockExpiresAt === null || !$lockExpiresAt->isPast());
                $lockLabel = trim(implode(' | ', array_values(array_filter([$lockCode, $lockName], static fn ($value): bool => $value !== ''))));
                $blockedElsewhere = $lockVigente
                    && $equipoId !== null
                    && $equipoId > 0
                    && $lockEquipoId !== $equipoId;
                $estadoRaw = Str::lower(trim((string) ($row->estado ?? self::CREDIT_STATE_OPEN)));
                $canCancel = $estadoRaw === self::CREDIT_STATE_OPEN
                    && $abonosCount <= 0
                    && !$blockedElsewhere;
                $canDelete = !$blockedElsewhere;
                $cancelBlockReason = null;
                if ($estadoRaw === self::CREDIT_STATE_PAID) {
                    $cancelBlockReason = 'Cuenta pagada.';
                } elseif ($estadoRaw === self::CREDIT_STATE_CANCELED) {
                    $cancelBlockReason = 'Cuenta ya anulada.';
                } elseif ($abonosCount > 0) {
                    $cancelBlockReason = 'Tiene abonos registrados.';
                } elseif ($blockedElsewhere) {
                    $cancelBlockReason = 'Abierta en otra caja.';
                }
                $deleteBlockReason = null;
                if ($blockedElsewhere) {
                    $deleteBlockReason = 'Abierta en otra caja.';
                }

                return [
                    'id' => (int) $row->id,
                    'venta_id' => (int) $row->venta_id,
                    'sucursal_id' => (int) $row->sucursal_id,
                    'cliente_id' => $row->cliente_id !== null ? (int) $row->cliente_id : null,
                    'cliente_documento' => $customerRif !== '' ? $customerRif : null,
                    'cliente_nombre' => $customerName !== '' ? $customerName : 'Cliente no disponible',
                    'cliente_telefono' => $customerPhone !== '' ? $customerPhone : null,
                    'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Cliente no disponible',
                    'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                    'fecha_label' => $row->venta_fecha ? date('d/m/Y h:i A', strtotime((string) $row->venta_fecha)) : null,
                    'emitida_en_label' => $row->emitida_en ? date('d/m/Y h:i A', strtotime((string) $row->emitida_en)) : null,
                    'pagada_en_label' => $row->pagada_en ? date('d/m/Y h:i A', strtotime((string) $row->pagada_en)) : null,
                    'estado' => trim((string) ($row->estado ?? self::CREDIT_STATE_OPEN)),
                    'estado_label' => $this->creditStateLabel((string) ($row->estado ?? self::CREDIT_STATE_OPEN)),
                    'total_usd' => number_format($totalUsd, 2, '.', ''),
                    'total_usd_label' => number_format($totalUsd, 2, ',', '.'),
                    'abono_inicial_usd' => number_format((float) ($row->abono_inicial_usd ?? 0), 2, '.', ''),
                    'abonado_usd' => number_format($abonadoUsd, 2, '.', ''),
                    'abonado_usd_label' => number_format($abonadoUsd, 2, ',', '.'),
                    'saldo_usd' => number_format($saldoUsd, 2, '.', ''),
                    'saldo_usd_label' => number_format($saldoUsd, 2, ',', '.'),
                    'saldo_ves_hoy' => $todayVes !== null ? number_format($todayVes, 2, '.', '') : null,
                    'saldo_ves_hoy_label' => $todayVes !== null ? number_format($todayVes, 2, ',', '.') : null,
                    'abonos_count' => $abonosCount,
                    'lock_equipo_id' => $lockVigente ? $lockEquipoId : null,
                    'lock_equipo_codigo' => $lockVigente && $lockCode !== '' ? $lockCode : null,
                    'lock_equipo_nombre' => $lockVigente && $lockName !== '' ? $lockName : null,
                    'lock_equipo_label' => $lockVigente && $lockLabel !== '' ? $lockLabel : null,
                    'lock_expires_at' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('Y-m-d H:i:s') : null,
                    'lock_expires_at_label' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('d/m/Y h:i A') : null,
                    'lock_vigente' => $lockVigente,
                    'bloqueado_en_otra_caja' => $blockedElsewhere,
                    'can_abonar' => trim((string) ($row->estado ?? self::CREDIT_STATE_OPEN)) === self::CREDIT_STATE_OPEN
                        && $saldoUsd > 0.009
                        && !$blockedElsewhere,
                    'can_cancel' => $canCancel,
                    'cancel_block_reason' => $cancelBlockReason,
                    'can_delete' => $canDelete,
                    'delete_block_reason' => $deleteBlockReason,
                ];
            })
            ->values();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'meta' => [
                'sucursal_id' => $sucursalId,
                'tasa_hoy_usd_ves' => $todayUsdRate !== null && $todayUsdRate > 0 ? number_format($todayUsdRate, 2, '.', '') : null,
                'tasa_hoy_usd_ves_label' => $todayUsdRate !== null && $todayUsdRate > 0 ? number_format($todayUsdRate, 2, ',', '.') : null,
            ],
        ]);
    }

    public function creditShow(Request $request, int $credito): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->supportsCreditAccounts()) {
            return response()->json([
                'ok' => false,
                'message' => 'Las tablas de credito no estan disponibles. Ejecuta migraciones para habilitar cuentas por cobrar.',
            ], 503);
        }

        $validated = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
        ], [
            'sucursal_id.required' => 'Debes indicar la sucursal para cargar la cuenta.',
            'sucursal_id.exists' => 'La sucursal seleccionada no es valida.',
        ]);
        $sucursalId = (int) $validated['sucursal_id'];
        $equipoId = $this->resolveCurrentPosEquipoId($request);
        $lockEnabled = $this->supportsCreditLocks();
        $hasCustomerPhoneColumn = Schema::hasColumn('clientes', 'telefono');

        $query = DB::table('ventas_credito as vc')
            ->join('ventas as v', 'v.id', '=', 'vc.venta_id')
            ->leftJoin('clientes as c', 'c.id', '=', 'vc.cliente_id')
            ->where('vc.id', '=', $credito)
            ->select([
                'vc.id',
                'vc.venta_id',
                'vc.sucursal_id',
                'vc.cliente_id',
                'vc.total_usd',
                'vc.abono_inicial_usd',
                'vc.abonado_usd',
                'vc.saldo_usd',
                'vc.estado',
                'vc.tasa_emision_id',
                'vc.tasa_emision_usd_ves',
                'vc.emitida_en',
                'vc.pagada_en',
                'v.documento_numero',
                'v.fecha as venta_fecha',
                'v.total as venta_total_ves',
                'c.rif as cliente_rif',
                'c.razon_social as cliente_nombre',
            ]);
        if ($hasCustomerPhoneColumn) {
            $query->addSelect('c.telefono as cliente_telefono');
        } else {
            $query->addSelect(DB::raw('NULL as cliente_telefono'));
        }
        if ($lockEnabled && Schema::hasTable('pos_equipos')) {
            $query
                ->leftJoin('pos_equipos as pe', 'pe.id', '=', 'vc.lock_equipo_id')
                ->addSelect([
                    'vc.lock_equipo_id',
                    'vc.lock_expires_at',
                    'pe.codigo as lock_equipo_codigo',
                    'pe.nombre as lock_equipo_nombre',
                ]);
        }
        $row = $query->first();

        if ($row === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La cuenta a credito solicitada no existe.',
            ], 404);
        }
        if ((int) ($row->sucursal_id ?? 0) !== $sucursalId) {
            return response()->json([
                'ok' => false,
                'message' => 'Esta cuenta a credito pertenece a otra sucursal.',
            ], 403);
        }

        $todayUsdRate = $this->resolveRateToVes('USD');
        $saldoUsd = round((float) ($row->saldo_usd ?? 0), 2);
        $saldoVesToday = $todayUsdRate !== null && $todayUsdRate > 0
            ? round($saldoUsd * $todayUsdRate, 2)
            : null;
        $customerRif = trim((string) ($row->cliente_rif ?? ''));
        $customerName = trim((string) ($row->cliente_nombre ?? ''));
        $customerPhone = trim((string) ($row->cliente_telefono ?? ''));
        $customerLabel = trim(implode(' | ', array_values(array_filter([$customerRif, $customerName], static fn ($value): bool => $value !== ''))));
        $lockEquipoId = $lockEnabled && property_exists($row, 'lock_equipo_id') && $row->lock_equipo_id !== null
            ? (int) $row->lock_equipo_id
            : null;
        $lockExpiresAt = $lockEnabled && property_exists($row, 'lock_expires_at') && $row->lock_expires_at
            ? Carbon::parse((string) $row->lock_expires_at)
            : null;
        $lockCode = $lockEnabled
            ? trim((string) (property_exists($row, 'lock_equipo_codigo') ? $row->lock_equipo_codigo : ''))
            : '';
        $lockName = $lockEnabled
            ? trim((string) (property_exists($row, 'lock_equipo_nombre') ? $row->lock_equipo_nombre : ''))
            : '';
        $lockVigente = $lockEnabled
            && $lockEquipoId !== null
            && $lockEquipoId > 0
            && ($lockExpiresAt === null || !$lockExpiresAt->isPast());
        $lockLabel = trim(implode(' | ', array_values(array_filter([$lockCode, $lockName], static fn ($value): bool => $value !== ''))));
        $blockedElsewhere = $lockVigente
            && $equipoId !== null
            && $equipoId > 0
            && $lockEquipoId !== $equipoId;

        $hasUserNameColumn = Schema::hasColumn('users', 'name');
        $hasUserUsernameColumn = Schema::hasColumn('users', 'username');
        $hasUserFirstNameColumn = Schema::hasColumn('users', 'first_name');
        $hasUserLastNameColumn = Schema::hasColumn('users', 'last_name');

        $abonosSelect = [
            'a.id',
            'a.monto',
            'a.moneda',
            'a.monto_ves',
            'a.monto_usd_equivalente',
            'a.referencia',
            'a.fecha',
            'a.metodo_pago_id',
            'mp.nombre as metodo_nombre',
        ];
        if ($hasUserNameColumn) {
            $abonosSelect[] = 'u.name as usuario_nombre';
        }
        if ($hasUserUsernameColumn) {
            $abonosSelect[] = 'u.username as usuario_username';
        }
        if ($hasUserFirstNameColumn) {
            $abonosSelect[] = 'u.first_name as usuario_first_name';
        }
        if ($hasUserLastNameColumn) {
            $abonosSelect[] = 'u.last_name as usuario_last_name';
        }

        $abonos = DB::table('ventas_credito_abonos as a')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'a.metodo_pago_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.usuario_id')
            ->where('a.venta_credito_id', '=', (int) $row->id)
            ->orderByDesc('a.id')
            ->limit(40)
            ->get($abonosSelect)
            ->map(static function (object $entry): array {
                $usuarioNombre = property_exists($entry, 'usuario_nombre')
                    ? trim((string) ($entry->usuario_nombre ?? ''))
                    : '';
                $usuarioFirstName = property_exists($entry, 'usuario_first_name')
                    ? trim((string) ($entry->usuario_first_name ?? ''))
                    : '';
                $usuarioLastName = property_exists($entry, 'usuario_last_name')
                    ? trim((string) ($entry->usuario_last_name ?? ''))
                    : '';
                $usuarioUsername = property_exists($entry, 'usuario_username')
                    ? trim((string) ($entry->usuario_username ?? ''))
                    : '';

                $usuario = $usuarioNombre;
                if ($usuario === '') {
                    $usuario = trim(implode(' ', array_values(array_filter([$usuarioFirstName, $usuarioLastName], static fn ($value): bool => $value !== ''))));
                }
                if ($usuario === '') {
                    $usuario = $usuarioUsername;
                }
                if ($usuario === '') {
                    $usuario = 'Sistema';
                }

                return [
                    'id' => (int) $entry->id,
                    'metodo_pago_id' => (int) ($entry->metodo_pago_id ?? 0),
                    'metodo' => trim((string) ($entry->metodo_nombre ?? 'Metodo')),
                    'monto' => number_format((float) ($entry->monto ?? 0), 2, '.', ''),
                    'moneda' => trim((string) ($entry->moneda ?? 'VES')),
                    'monto_ves' => number_format((float) ($entry->monto_ves ?? 0), 2, '.', ''),
                    'monto_ves_label' => number_format((float) ($entry->monto_ves ?? 0), 2, ',', '.'),
                    'monto_usd_equivalente' => number_format((float) ($entry->monto_usd_equivalente ?? 0), 2, '.', ''),
                    'monto_usd_equivalente_label' => number_format((float) ($entry->monto_usd_equivalente ?? 0), 2, ',', '.'),
                    'referencia' => $entry->referencia !== null ? trim((string) $entry->referencia) : null,
                    'fecha' => $entry->fecha ? date('Y-m-d H:i:s', strtotime((string) $entry->fecha)) : null,
                    'fecha_label' => $entry->fecha ? date('d/m/Y h:i A', strtotime((string) $entry->fecha)) : null,
                    'usuario' => $usuario,
                ];
            })
            ->values();

        $creditRate = round((float) ($row->tasa_emision_usd_ves ?? 0), 2);
        $items = DB::table('ventas_detalle as d')
            ->leftJoin('productos as p', 'p.id', '=', 'd.producto_id')
            ->leftJoin('servicios as sv', 'sv.id', '=', 'd.servicio_id')
            ->where('d.venta_id', '=', (int) $row->venta_id)
            ->orderBy('d.id')
            ->get([
                'd.id',
                'd.producto_id',
                'd.servicio_id',
                'd.sku',
                'd.descripcion',
                'd.cantidad',
                'd.precio_unitario',
                'd.descuento',
                'd.total',
                'p.nombre as producto_nombre',
                'sv.nombre as servicio_nombre',
            ])
            ->map(static function (object $item) use ($creditRate): array {
                $description = trim((string) ($item->descripcion ?? ''));
                if ($description === '') {
                    $description = trim((string) ($item->producto_nombre ?? ''));
                }
                if ($description === '') {
                    $description = trim((string) ($item->servicio_nombre ?? ''));
                }
                if ($description === '') {
                    $description = 'Item sin descripcion';
                }

                $unitPrice = round((float) ($item->precio_unitario ?? 0), 2);
                $lineTotal = round((float) ($item->total ?? 0), 2);

                return [
                    'id' => (int) $item->id,
                    'tipo_linea' => $item->producto_id !== null
                        ? self::LINE_TYPE_PRODUCT
                        : ($item->servicio_id !== null ? self::LINE_TYPE_SERVICE : self::LINE_TYPE_CHARGE),
                    'item_id' => $item->producto_id !== null
                        ? (int) $item->producto_id
                        : ($item->servicio_id !== null ? (int) $item->servicio_id : 0),
                    'sku' => trim((string) ($item->sku ?? '')),
                    'descripcion' => $description,
                    'cantidad' => number_format((float) ($item->cantidad ?? 0), 4, '.', ''),
                    'cantidad_label' => number_format((float) ($item->cantidad ?? 0), 4, ',', '.'),
                    'precio_unitario' => number_format($unitPrice, 2, '.', ''),
                    'precio_unitario_label' => number_format($unitPrice, 2, ',', '.'),
                    'precio_unitario_usd' => $creditRate > 0 ? number_format(round($unitPrice / $creditRate, 2), 2, '.', '') : null,
                    'descuento' => number_format((float) ($item->descuento ?? 0), 2, '.', ''),
                    'descuento_label' => number_format((float) ($item->descuento ?? 0), 2, ',', '.'),
                    'total' => number_format($lineTotal, 2, '.', ''),
                    'total_label' => number_format($lineTotal, 2, ',', '.'),
                    'total_usd' => $creditRate > 0 ? number_format(round($lineTotal / $creditRate, 2), 2, '.', '') : null,
                ];
            })
            ->values();

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => (int) $row->id,
                'venta_id' => (int) $row->venta_id,
                'sucursal_id' => (int) $row->sucursal_id,
                'cliente_id' => $row->cliente_id !== null ? (int) $row->cliente_id : null,
                'cliente_documento' => $customerRif !== '' ? $customerRif : null,
                'cliente_nombre' => $customerName !== '' ? $customerName : 'Cliente no disponible',
                'cliente_telefono' => $customerPhone !== '' ? $customerPhone : null,
                'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Cliente no disponible',
                'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                'estado' => trim((string) ($row->estado ?? self::CREDIT_STATE_OPEN)),
                'estado_label' => $this->creditStateLabel((string) ($row->estado ?? self::CREDIT_STATE_OPEN)),
                'fecha_label' => $row->venta_fecha ? date('d/m/Y h:i A', strtotime((string) $row->venta_fecha)) : null,
                'emitida_en_label' => $row->emitida_en ? date('d/m/Y h:i A', strtotime((string) $row->emitida_en)) : null,
                'pagada_en_label' => $row->pagada_en ? date('d/m/Y h:i A', strtotime((string) $row->pagada_en)) : null,
                'tasa_emision_usd_ves' => $row->tasa_emision_usd_ves !== null ? number_format((float) $row->tasa_emision_usd_ves, 2, '.', '') : null,
                'tasa_emision_usd_ves_label' => $row->tasa_emision_usd_ves !== null ? number_format((float) $row->tasa_emision_usd_ves, 2, ',', '.') : null,
                'tasa_hoy_usd_ves' => $todayUsdRate !== null && $todayUsdRate > 0 ? number_format($todayUsdRate, 2, '.', '') : null,
                'tasa_hoy_usd_ves_label' => $todayUsdRate !== null && $todayUsdRate > 0 ? number_format($todayUsdRate, 2, ',', '.') : null,
                'total_usd' => number_format((float) ($row->total_usd ?? 0), 2, '.', ''),
                'total_usd_label' => number_format((float) ($row->total_usd ?? 0), 2, ',', '.'),
                'abono_inicial_usd' => number_format((float) ($row->abono_inicial_usd ?? 0), 2, '.', ''),
                'abono_inicial_usd_label' => number_format((float) ($row->abono_inicial_usd ?? 0), 2, ',', '.'),
                'abonado_usd' => number_format((float) ($row->abonado_usd ?? 0), 2, '.', ''),
                'abonado_usd_label' => number_format((float) ($row->abonado_usd ?? 0), 2, ',', '.'),
                'saldo_usd' => number_format($saldoUsd, 2, '.', ''),
                'saldo_usd_label' => number_format($saldoUsd, 2, ',', '.'),
                'saldo_ves_hoy' => $saldoVesToday !== null ? number_format($saldoVesToday, 2, '.', '') : null,
                'saldo_ves_hoy_label' => $saldoVesToday !== null ? number_format($saldoVesToday, 2, ',', '.') : null,
                'lock_equipo_id' => $lockVigente ? $lockEquipoId : null,
                'lock_equipo_codigo' => $lockVigente && $lockCode !== '' ? $lockCode : null,
                'lock_equipo_nombre' => $lockVigente && $lockName !== '' ? $lockName : null,
                'lock_equipo_label' => $lockVigente && $lockLabel !== '' ? $lockLabel : null,
                'lock_expires_at' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('Y-m-d H:i:s') : null,
                'lock_expires_at_label' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('d/m/Y h:i A') : null,
                'lock_vigente' => $lockVigente,
                'bloqueado_en_otra_caja' => $blockedElsewhere,
                'can_abonar' => trim((string) ($row->estado ?? self::CREDIT_STATE_OPEN)) === self::CREDIT_STATE_OPEN
                    && $saldoUsd > 0.009
                    && !$blockedElsewhere,
                'items_total' => $items->count(),
                'items' => $items,
                'abonos' => $abonos,
            ],
        ]);
    }

    public function creditOpen(Request $request, int $credito): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->supportsCreditAccounts()) {
            return response()->json([
                'ok' => false,
                'message' => 'Las tablas de credito no estan disponibles. Ejecuta migraciones para habilitar cuentas por cobrar.',
            ], 503);
        }
        if (!$this->supportsCreditLocks()) {
            return response()->json([
                'ok' => false,
                'message' => 'El bloqueo por caja para cuentas a credito no esta disponible. Ejecuta migraciones pendientes.',
            ], 503);
        }

        $equipoId = $this->resolveCurrentPosEquipoId($request);
        if ($equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo POS para cargar la cuenta a credito.',
            ], 422);
        }

        $validated = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'sucursal_id.required' => 'Debes indicar la sucursal para cargar la cuenta.',
            'sucursal_id.exists' => 'La sucursal seleccionada no es valida.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);
        $sucursalId = (int) $validated['sucursal_id'];
        $creditLoadApprovalPayload = [
            'credito_id' => $credito,
            'sucursal_id' => $sucursalId,
            'equipo_id' => $equipoId,
        ];
        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar una clave admin o solicitar aprobacion para cargar la cuenta a credito.',
            'pos_credit_load_denied',
            'Intento fallido de carga de cuenta a credito POS sin autorizacion valida.',
            $creditLoadApprovalPayload,
            PosAdminApprovalService::ACTION_CREDIT_ACCOUNT_LOAD,
            $creditLoadApprovalPayload,
            'credit_account_load:' . $credito
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }

        $result = DB::transaction(function () use ($credito, $sucursalId, $equipoId): array {
            $creditRow = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->lockForUpdate()
                ->first([
                    'id',
                    'sucursal_id',
                    'estado',
                    'saldo_usd',
                    'lock_equipo_id',
                    'lock_expires_at',
                ]);
            if ($creditRow === null) {
                return ['ok' => false, 'status' => 404, 'message' => 'La cuenta a credito solicitada no existe.'];
            }
            if ((int) ($creditRow->sucursal_id ?? 0) !== $sucursalId) {
                return ['ok' => false, 'status' => 403, 'message' => 'Esta cuenta a credito pertenece a otra sucursal.'];
            }

            $state = trim((string) ($creditRow->estado ?? self::CREDIT_STATE_OPEN));
            $saldoUsd = round((float) ($creditRow->saldo_usd ?? 0), 2);
            if ($state !== self::CREDIT_STATE_OPEN || $saldoUsd <= 0.009) {
                return ['ok' => false, 'status' => 409, 'message' => 'Solo puedes cargar cuentas vigentes con saldo pendiente.'];
            }

            $lockEquipoId = $creditRow->lock_equipo_id !== null ? (int) $creditRow->lock_equipo_id : null;
            $lockExpiresAt = $creditRow->lock_expires_at ? Carbon::parse((string) $creditRow->lock_expires_at) : null;
            if ($lockExpiresAt !== null && $lockExpiresAt->isPast()) {
                DB::table('ventas_credito')
                    ->where('id', '=', $credito)
                    ->update([
                        'lock_equipo_id' => null,
                        'lock_expires_at' => null,
                        'updated_at' => now(),
                    ]);
                $lockEquipoId = null;
            }
            if ($lockEquipoId !== null && $lockEquipoId > 0 && $lockEquipoId !== $equipoId) {
                $equipoLabel = $this->resolveCreditLockEquipoLabel($lockEquipoId);
                $message = $equipoLabel !== null
                    ? "Esta cuenta ya esta abierta en {$equipoLabel}. Debes liberarla desde esa caja o esperar el vencimiento del bloqueo."
                    : 'Esta cuenta ya esta abierta en otra caja. Debes liberarla desde esa caja o esperar el vencimiento del bloqueo.';

                return ['ok' => false, 'status' => 423, 'message' => $message];
            }

            $this->releaseOtherCreditLocksByEquipo($equipoId, $credito);

            DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->update([
                    'lock_equipo_id' => $equipoId,
                    'lock_expires_at' => now()->addMinutes(self::POS_CREDIT_LOCK_TTL_MINUTES),
                    'updated_at' => now(),
                ]);

            return ['ok' => true, 'status' => 200];
        });

        if (!($result['ok'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'No se pudo cargar la cuenta a credito.',
            ], (int) ($result['status'] ?? 422));
        }

        $showResponse = $this->creditShow($request, $credito);
        $payload = $showResponse->getData(true);
        if (($payload['ok'] ?? false) === true) {
            $this->consumeApprovalAuthorization($authorization);
            $payload['message'] = 'Cuenta a credito cargada en caja.';
        }

        return response()->json($payload, $showResponse->getStatusCode());
    }

    public function creditRelease(Request $request, int $credito): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->supportsCreditAccounts()) {
            return response()->json([
                'ok' => false,
                'message' => 'Las tablas de credito no estan disponibles. Ejecuta migraciones para habilitar cuentas por cobrar.',
            ], 503);
        }
        if (!$this->supportsCreditLocks()) {
            return response()->json([
                'ok' => false,
                'message' => 'El bloqueo por caja para cuentas a credito no esta disponible. Ejecuta migraciones pendientes.',
            ], 503);
        }

        $equipoId = $this->resolveCurrentPosEquipoId($request);
        if ($equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo POS para liberar la cuenta a credito.',
            ], 422);
        }

        $validated = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
        ], [
            'sucursal_id.required' => 'Debes indicar la sucursal para liberar la cuenta.',
            'sucursal_id.exists' => 'La sucursal seleccionada no es valida.',
        ]);
        $sucursalId = (int) $validated['sucursal_id'];

        $result = DB::transaction(function () use ($credito, $sucursalId, $equipoId): array {
            $creditRow = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->lockForUpdate()
                ->first([
                    'id',
                    'sucursal_id',
                    'lock_equipo_id',
                    'lock_expires_at',
                ]);
            if ($creditRow === null) {
                return ['ok' => false, 'status' => 404, 'message' => 'La cuenta a credito solicitada no existe.'];
            }
            if ((int) ($creditRow->sucursal_id ?? 0) !== $sucursalId) {
                return ['ok' => false, 'status' => 403, 'message' => 'Esta cuenta a credito pertenece a otra sucursal.'];
            }

            $lockEquipoId = $creditRow->lock_equipo_id !== null ? (int) $creditRow->lock_equipo_id : null;
            if ($lockEquipoId === null || $lockEquipoId <= 0) {
                return ['ok' => true, 'status' => 200, 'message' => 'La cuenta no tenia bloqueo activo.'];
            }

            $lockExpiresAt = $creditRow->lock_expires_at ? Carbon::parse((string) $creditRow->lock_expires_at) : null;
            if ($lockExpiresAt !== null && $lockExpiresAt->isPast()) {
                DB::table('ventas_credito')
                    ->where('id', '=', $credito)
                    ->update([
                        'lock_equipo_id' => null,
                        'lock_expires_at' => null,
                        'updated_at' => now(),
                    ]);

                return ['ok' => true, 'status' => 200, 'message' => 'El bloqueo estaba vencido y fue liberado.'];
            }

            if ($lockEquipoId !== $equipoId) {
                $equipoLabel = $this->resolveCreditLockEquipoLabel($lockEquipoId);
                $message = $equipoLabel !== null
                    ? "La cuenta esta abierta en {$equipoLabel}. Solo esa caja puede liberarla."
                    : 'La cuenta esta abierta en otra caja. Solo esa caja puede liberarla.';

                return ['ok' => false, 'status' => 423, 'message' => $message];
            }

            DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->update([
                    'lock_equipo_id' => null,
                    'lock_expires_at' => null,
                    'updated_at' => now(),
                ]);

            return ['ok' => true, 'status' => 200, 'message' => 'Cuenta a credito liberada en POS.'];
        });

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo liberar la cuenta a credito.',
        ], (int) ($result['status'] ?? 422));
    }

    public function creditPay(Request $request, int $credito): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->supportsCreditAccounts()) {
            return response()->json([
                'ok' => false,
                'message' => 'Las tablas de credito no estan disponibles. Ejecuta migraciones para habilitar cuentas por cobrar.',
            ], 503);
        }

        $equipoId = $this->resolveCurrentPosEquipoId($request);
        if ($equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo POS para registrar el abono.',
            ], 422);
        }

        $validated = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'pagos' => ['required', 'array', 'min:1'],
            'pagos.*.metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')],
            'pagos.*.monto' => ['required', 'numeric', 'gt:0'],
            'pagos.*.moneda' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'pagos.*.tasa_id' => ['nullable', 'integer', Rule::exists('tasas_cambio', 'id')],
            'pagos.*.referencia' => ['nullable', 'string', 'max:120'],
        ], [
            'sucursal_id.required' => 'Debes seleccionar la sucursal de cobro.',
            'pagos.required' => 'Debes registrar al menos un pago para abonar la cuenta.',
            'pagos.min' => 'Debes registrar al menos un pago para abonar la cuenta.',
        ]);

        $methodMap = $this->loadPaymentMethodMap();
        $payments = $this->normalizeMovementRows(
            $validated['pagos'],
            'pagos',
            self::MOVEMENT_PAYMENT,
            'VES',
            $methodMap
        );
        $totalPaidVes = round(collect($payments)->sum('monto_convertido'), 2);
        if ($totalPaidVes <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'El monto del abono debe ser mayor a cero.',
            ], 422);
        }

        $cashNet = 0.0;
        $requiresCashSession = false;
        $biopagoPayments = [];
        foreach ($payments as $row) {
            if (($row['metodo_tipo'] ?? null) === self::PAYMENT_TYPE_BIOPAGO) {
                $biopagoPayments[] = $row;
            }
            if (!((bool) ($row['usa_en_caja'] ?? true))) {
                continue;
            }
            $requiresCashSession = true;
            $cashNet += (float) ($row['monto_convertido'] ?? 0);
        }
        $movements = [
            'payments' => $payments,
            'changes' => [],
            'rows' => $payments,
            'total_paid' => $totalPaidVes,
            'total_change' => 0.0,
            'change_due' => 0.0,
            'payment_count' => count($payments),
            'requires_cash_session' => $requiresCashSession,
            'cash_net_sale_currency' => round($cashNet, 2),
            'biopago_payments' => $biopagoPayments,
        ];
        if ($biopagoPayments !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'BioPago no esta habilitado para registrar abonos de credito en este flujo.',
            ], 422);
        }

        $cashResolution = $this->resolveCashSessionForSale($request, $movements);
        if ($cashResolution instanceof JsonResponse) {
            return $cashResolution;
        }
        $cashSessionId = isset($cashResolution['session_id']) ? (int) $cashResolution['session_id'] : null;

        $sucursalId = (int) $validated['sucursal_id'];
        $usdRateToday = $this->resolveAppliedSaleRate(
            $request->filled('tasa_id') ? (int) $request->input('tasa_id') : null
        );
        $usdRateTodayValue = round((float) ($usdRateToday['value'] ?? 0), 2);
        if ($usdRateTodayValue <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No existe una tasa USD/VES valida para registrar abonos.',
            ], 422);
        }

        $hasPagoTasaValor = Schema::hasColumn('pagos', 'tasa_valor_aplicada');
        $hasPagoBiopagoTx = Schema::hasColumn('pagos', 'biopago_transaccion_id');
        $lockEnabled = $this->supportsCreditLocks();
        $updatedCredit = null;
        $paidUsdApplied = 0.0;

        try {
            DB::beginTransaction();

            $creditRow = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->lockForUpdate()
                ->first();
            if ($creditRow === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'La cuenta a credito solicitada no existe.',
                ], 404);
            }
            if ((int) ($creditRow->sucursal_id ?? 0) !== $sucursalId) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Esta cuenta a credito pertenece a otra sucursal.',
                ], 403);
            }
            if (trim((string) ($creditRow->estado ?? self::CREDIT_STATE_OPEN)) !== self::CREDIT_STATE_OPEN) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Solo puedes abonar cuentas en estado vigente.',
                ], 409);
            }
            if ($lockEnabled) {
                $lockEquipoId = $creditRow->lock_equipo_id !== null ? (int) $creditRow->lock_equipo_id : null;
                $lockExpiresAt = $creditRow->lock_expires_at ? Carbon::parse((string) $creditRow->lock_expires_at) : null;
                if ($lockExpiresAt !== null && $lockExpiresAt->isPast()) {
                    DB::table('ventas_credito')
                        ->where('id', '=', $credito)
                        ->update([
                            'lock_equipo_id' => null,
                            'lock_expires_at' => null,
                            'updated_at' => now(),
                        ]);
                    $lockEquipoId = null;
                }
                if ($lockEquipoId !== null && $lockEquipoId > 0 && $lockEquipoId !== $equipoId) {
                    DB::rollBack();
                    $equipoLabel = $this->resolveCreditLockEquipoLabel($lockEquipoId);
                    return response()->json([
                        'ok' => false,
                        'message' => $equipoLabel !== null
                            ? "Esta cuenta esta abierta en {$equipoLabel}. Debes registrar el abono desde esa caja."
                            : 'Esta cuenta esta abierta en otra caja. Debes registrar el abono desde esa caja.',
                    ], 423);
                }
                DB::table('ventas_credito')
                    ->where('id', '=', $credito)
                    ->update([
                        'lock_equipo_id' => $equipoId,
                        'lock_expires_at' => now()->addMinutes(self::POS_CREDIT_LOCK_TTL_MINUTES),
                        'updated_at' => now(),
                    ]);
            }

            $saleId = (int) ($creditRow->venta_id ?? 0);

            $paidUsdRaw = round($totalPaidVes / $usdRateTodayValue, 2);
            $currentSaldoUsd = round((float) ($creditRow->saldo_usd ?? 0), 2);
            if ($paidUsdRaw > ($currentSaldoUsd + self::MONEY_TOLERANCE_USD)) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => sprintf(
                        'El abono excede el saldo pendiente. Saldo: USD %s.',
                        number_format($currentSaldoUsd, 2, ',', '.')
                    ),
                ], 422);
            }
            $paidUsdApplied = round(min($currentSaldoUsd, $paidUsdRaw), 2);

            $newAbonadoUsd = round((float) ($creditRow->abonado_usd ?? 0) + $paidUsdApplied, 2);
            $newSaldoUsd = round(max(0, (float) ($creditRow->total_usd ?? 0) - $newAbonadoUsd), 2);
            $newState = $newSaldoUsd <= 0.009 ? self::CREDIT_STATE_PAID : self::CREDIT_STATE_OPEN;

            $creditUpdateData = [
                'abonado_usd' => number_format($newAbonadoUsd, 2, '.', ''),
                'saldo_usd' => number_format($newSaldoUsd, 2, '.', ''),
                'estado' => $newState,
                'pagada_en' => $newState === self::CREDIT_STATE_PAID ? now() : null,
                'updated_at' => now(),
            ];
            if ($lockEnabled) {
                $creditUpdateData['lock_equipo_id'] = $newState === self::CREDIT_STATE_PAID ? null : $equipoId;
                $creditUpdateData['lock_expires_at'] = $newState === self::CREDIT_STATE_PAID
                    ? null
                    : now()->addMinutes(self::POS_CREDIT_LOCK_TTL_MINUTES);
            }
            DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->update($creditUpdateData);

            $remainingUsdForRows = $paidUsdApplied;
            foreach ($payments as $payment) {
                $amountVes = round((float) ($payment['monto_convertido'] ?? 0), 2);
                $amountUsd = round($amountVes / $usdRateTodayValue, 2);
                if ($amountUsd > $remainingUsdForRows) {
                    $amountUsd = round($remainingUsdForRows, 2);
                }
                $remainingUsdForRows = round(max(0, $remainingUsdForRows - $amountUsd), 2);
                DB::table('ventas_credito_abonos')->insert([
                    'venta_credito_id' => $credito,
                    'venta_id' => $saleId,
                    'sucursal_id' => $sucursalId,
                    'equipo_id' => $equipoId,
                    'caja_sesion_id' => $cashSessionId !== null && $cashSessionId > 0 ? $cashSessionId : null,
                    'usuario_id' => $request->user() ? (int) $request->user()->id : null,
                    'metodo_pago_id' => (int) ($payment['metodo_pago_id'] ?? 0),
                    'monto' => number_format((float) ($payment['monto'] ?? 0), 2, '.', ''),
                    'moneda' => $this->normalizeCurrency((string) ($payment['moneda'] ?? 'VES')),
                    'tasa_id' => isset($payment['tasa_id']) && $payment['tasa_id'] !== null ? (int) $payment['tasa_id'] : null,
                    'tasa_valor_aplicada' => isset($payment['tasa_valor_aplicada'])
                        ? number_format((float) $payment['tasa_valor_aplicada'], 2, '.', '')
                        : null,
                    'monto_ves' => number_format($amountVes, 2, '.', ''),
                    'monto_usd_equivalente' => number_format($amountUsd, 2, '.', ''),
                    'referencia' => $payment['referencia'] ?? null,
                    'fecha' => now()->format('Y-m-d H:i:s'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $paymentRows = collect($payments)->map(function (array $payment) use (
                $saleId,
                $request,
                $hasPagoBiopagoTx,
                $hasPagoTasaValor
            ): array {
                $row = [
                    'venta_id' => $saleId,
                    'metodo_pago_id' => (int) ($payment['metodo_pago_id'] ?? 0),
                    'monto' => number_format((float) ($payment['monto'] ?? 0), 2, '.', ''),
                    'moneda' => $this->normalizeCurrency((string) ($payment['moneda'] ?? 'VES')),
                    'tasa_id' => isset($payment['tasa_id']) && $payment['tasa_id'] !== null ? (int) $payment['tasa_id'] : null,
                    'referencia' => $payment['referencia'] ?? null,
                    'autorizado_por' => $request->user() ? (int) $request->user()->id : null,
                    'autorizado' => 1,
                    'fecha' => now()->format('Y-m-d H:i:s'),
                ];
                if (Schema::hasColumn('pagos', 'tipo_movimiento')) {
                    $row['tipo_movimiento'] = self::MOVEMENT_PAYMENT;
                }
                if ($hasPagoTasaValor) {
                    $row['tasa_valor_aplicada'] = isset($payment['tasa_valor_aplicada'])
                        ? number_format((float) $payment['tasa_valor_aplicada'], 2, '.', '')
                        : null;
                }
                if ($hasPagoBiopagoTx) {
                    $row['biopago_transaccion_id'] = null;
                }

                return $row;
            })->values()->all();
            if ($paymentRows !== []) {
                DB::table('pagos')->insert($paymentRows);
            }

            DB::commit();

            $cash = $this->registerCashInstallment(
                $request,
                (float) $totalPaidVes,
                'VES',
                count($payments),
                $movements
            );

            $updatedCredit = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->first();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo registrar el abono de la cuenta a credito.'),
            ], 409);
        }

        $saldoUsdUpdated = round((float) ($updatedCredit->saldo_usd ?? 0), 2);
        $abonadoUsdUpdated = round((float) ($updatedCredit->abonado_usd ?? 0), 2);

        return response()->json([
            'ok' => true,
            'message' => 'Abono registrado correctamente.',
            'data' => [
                'credito' => [
                    'id' => $credito,
                    'venta_id' => (int) ($updatedCredit->venta_id ?? 0),
                    'sucursal_id' => (int) ($updatedCredit->sucursal_id ?? 0),
                    'cliente_id' => $updatedCredit->cliente_id !== null ? (int) $updatedCredit->cliente_id : null,
                    'estado' => trim((string) ($updatedCredit->estado ?? self::CREDIT_STATE_OPEN)),
                    'estado_label' => $this->creditStateLabel((string) ($updatedCredit->estado ?? self::CREDIT_STATE_OPEN)),
                    'total_usd' => number_format((float) ($updatedCredit->total_usd ?? 0), 2, '.', ''),
                    'total_usd_label' => number_format((float) ($updatedCredit->total_usd ?? 0), 2, ',', '.'),
                    'abonado_usd' => number_format($abonadoUsdUpdated, 2, '.', ''),
                    'abonado_usd_label' => number_format($abonadoUsdUpdated, 2, ',', '.'),
                    'saldo_usd' => number_format($saldoUsdUpdated, 2, '.', ''),
                    'saldo_usd_label' => number_format($saldoUsdUpdated, 2, ',', '.'),
                    'tasa_hoy_usd_ves' => number_format($usdRateTodayValue, 2, '.', ''),
                    'tasa_hoy_usd_ves_label' => number_format($usdRateTodayValue, 2, ',', '.'),
                    'saldo_ves_hoy' => number_format(round($saldoUsdUpdated * $usdRateTodayValue, 2), 2, '.', ''),
                    'saldo_ves_hoy_label' => number_format(round($saldoUsdUpdated * $usdRateTodayValue, 2), 2, ',', '.'),
                ],
                'abono' => [
                    'monto_ves' => number_format($totalPaidVes, 2, '.', ''),
                    'monto_ves_label' => number_format($totalPaidVes, 2, ',', '.'),
                    'monto_usd_equivalente' => number_format($paidUsdApplied, 2, '.', ''),
                    'monto_usd_equivalente_label' => number_format($paidUsdApplied, 2, ',', '.'),
                ],
                'caja' => $cash,
            ],
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $user = $request->user();
        $roleNames = $this->resolveRoleNames($user ? (int) $user->id : null);
        $canUsePos = $this->hasAllowedPosRole($roleNames);

        $customerAddressColumn = collect(['direccion_fiscal', 'direccion'])
            ->first(static fn (string $column): bool => Schema::hasColumn('clientes', $column));
        $customerColumns = ['id', 'rif', 'razon_social', 'tipo', 'activo', 'email', 'telefono'];
        if ($customerAddressColumn !== null) {
            $customerColumns[] = $customerAddressColumn . ' as direccion_fiscal';
        }

        $clientes = DB::table('clientes')
            ->orderByDesc('activo')
            ->orderBy('razon_social')
            ->get($customerColumns)
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'rif' => trim((string) $row->rif),
                'razon_social' => trim((string) $row->razon_social),
                'tipo' => trim((string) $row->tipo),
                'activo' => (bool) $row->activo,
                'email' => $row->email !== null ? trim((string) $row->email) : null,
                'telefono' => $row->telefono !== null ? trim((string) $row->telefono) : null,
                'direccion_fiscal' => isset($row->direccion_fiscal) && trim((string) $row->direccion_fiscal) !== ''
                    ? trim((string) $row->direccion_fiscal)
                    : null,
                'label' => trim((string) $row->rif) . ' | ' . trim((string) $row->razon_social),
            ])
            ->values();

        $sucursales = DB::table('sucursales')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'activo'])
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'codigo' => trim((string) $row->codigo),
                'nombre' => trim((string) $row->nombre),
                'activo' => (bool) $row->activo,
                'label' => trim((string) $row->codigo) . ' | ' . trim((string) $row->nombre),
            ])
            ->values();
        $defaultBranchId = $user && isset($user->sucursal_id) && $user->sucursal_id !== null
            ? (int) $user->sucursal_id
            : null;
        $almacenes = collect();
        if (Schema::hasTable('almacenes') && Schema::hasTable('sucursales')) {
            $almacenes = DB::table('almacenes as a')
                ->join('sucursales as su', 'su.id', '=', 'a.sucursal_id')
                ->orderByDesc('a.activo')
                ->orderBy('su.nombre')
                ->orderBy('a.nombre')
                ->get([
                    'a.id',
                    'a.sucursal_id',
                    'a.codigo',
                    'a.nombre',
                    'a.activo',
                    'su.codigo as sucursal_codigo',
                    'su.nombre as sucursal_nombre',
                ])
                ->filter(static fn ($row): bool => (bool) ($row->activo ?? false))
                ->map(static fn ($row): array => [
                    'id' => (int) $row->id,
                    'sucursal_id' => (int) ($row->sucursal_id ?? 0),
                    'codigo' => trim((string) $row->codigo),
                    'nombre' => trim((string) $row->nombre),
                    'activo' => (bool) $row->activo,
                    'sucursal_codigo' => trim((string) ($row->sucursal_codigo ?? '')),
                    'sucursal_nombre' => trim((string) ($row->sucursal_nombre ?? '')),
                    'label' => trim((string) $row->codigo) . ' | ' . trim((string) $row->nombre) . ' (' . trim((string) ($row->sucursal_codigo ?? '')) . ')',
                ])
                ->values();
        }
        $defaultAlmacenId = null;
        if ($almacenes->isNotEmpty()) {
            if ($defaultBranchId !== null && $defaultBranchId > 0) {
                $branchWarehouse = $almacenes->first(static fn (array $row): bool => (int) ($row['sucursal_id'] ?? 0) === $defaultBranchId);
                if (is_array($branchWarehouse)) {
                    $defaultAlmacenId = (int) ($branchWarehouse['id'] ?? 0);
                }
            }
            if (($defaultAlmacenId ?? 0) <= 0) {
                $firstWarehouse = $almacenes->first();
                if (is_array($firstWarehouse)) {
                    $defaultAlmacenId = (int) ($firstWarehouse['id'] ?? 0);
                }
            }
        }

        $categoriasProducto = DB::table('producto_categorias')
            ->where('activo', '=', 1)
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
            ])
            ->values();

        $impuestos = DB::table('impuestos')
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'porcentaje', 'tipo', 'activo'])
            ->map(static fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
                'porcentaje' => number_format((float) $row->porcentaje, 4, '.', ''),
                'porcentaje_label' => number_format((float) $row->porcentaje, 2, ',', '.'),
                'tipo' => trim((string) $row->tipo),
                'activo' => (bool) $row->activo,
                'label' => trim((string) $row->nombre) . ' (' . number_format((float) $row->porcentaje, 2, ',', '.') . '%)',
            ])
            ->values();

        $barcodeColumn = collect(['codigo_barras', 'codigo_barra', 'barcode'])
            ->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));
        $qrColumn = collect(['codigo_qr', 'qr_code', 'qr_texto', 'qr_valor'])
            ->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));
        $imageColumn = collect(['imagen', 'imagen_path', 'image_path', 'foto'])
            ->first(static fn (string $column): bool => Schema::hasColumn('productos', $column));
        $reservationScopeToken = $this->resolveReservationScopeToken($request);
        $reservationSaleId = $request->filled('venta_id') ? (int) $request->input('venta_id') : null;

        $productsQuery = DB::table('productos as p')
            ->leftJoin('producto_categorias as pc', 'pc.id', '=', 'p.categoria_id')
            ->where('p.activo', '=', 1)
            ->orderBy('p.nombre')
            ->select([
                'p.id',
                'p.sku',
                'p.nombre',
                'p.descripcion',
                'p.unidad',
                'p.impuesto_id',
                'p.precio_base',
                'p.moneda',
                'p.stock_min',
                'p.stock_max',
                'p.categoria_id',
                'pc.nombre as categoria_nombre',
                'p.tipo_producto',
                'p.modo_composicion',
            ])
            ->selectRaw('(SELECT COALESCE(SUM(s.cantidad), 0) FROM stock s WHERE s.producto_id = p.id) as stock_total');
        if ($barcodeColumn !== null) {
            $productsQuery->addSelect(DB::raw('p.' . $barcodeColumn . ' as codigo_barras_raw'));
        }
        if ($qrColumn !== null && $qrColumn !== $barcodeColumn) {
            $productsQuery->addSelect(DB::raw('p.' . $qrColumn . ' as codigo_qr_raw'));
        }
        if ($imageColumn !== null) {
            $productsQuery->addSelect(DB::raw('p.' . $imageColumn . ' as imagen_raw'));
        }

        $productosRaw = $productsQuery->get();
        $productIds = $productosRaw->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $stockByProduct = $this->resolveEffectiveStockForProducts(
            $productIds,
            $reservationScopeToken,
            $reservationSaleId
        );
        $compositionByProduct = $this->resolveProductCompositionMap($productIds);

        $productos = $productosRaw
            ->map(function ($row) use ($stockByProduct, $compositionByProduct): array {
                $barcode = isset($row->codigo_barras_raw) ? trim((string) $row->codigo_barras_raw) : '';
                $qr = isset($row->codigo_qr_raw) ? trim((string) $row->codigo_qr_raw) : '';
                $imagePath = isset($row->imagen_raw) ? trim((string) $row->imagen_raw) : '';
                if ($imagePath === '') {
                    $imagePath = 'assets/images/products/default.svg';
                }
                $productId = (int) $row->id;
                $stockSnapshot = $stockByProduct[$productId] ?? [
                    'stock_total' => 0.0,
                    'stock_reservado' => 0.0,
                    'stock_disponible' => 0.0,
                    'stock_origen' => 'stock',
                    'componentes_total' => 0,
                    'compuesto_sin_componentes' => false,
                ];
                $stockTotal = round((float) ($stockSnapshot['stock_total'] ?? 0), 4);
                $reserved = round((float) ($stockSnapshot['stock_reservado'] ?? 0), 4);
                $stockAvailable = round((float) ($stockSnapshot['stock_disponible'] ?? 0), 4);
                $stockOrigin = trim((string) ($stockSnapshot['stock_origen'] ?? 'stock'));
                $componentsTotal = (int) ($stockSnapshot['componentes_total'] ?? 0);
                $withoutComponents = (bool) ($stockSnapshot['compuesto_sin_componentes'] ?? false);
                $compositionMeta = $compositionByProduct[$productId] ?? null;
                $componentes = collect((array) ($compositionMeta['componentes'] ?? []))
                    ->map(static function ($requiredQty, $componentId): array {
                        return [
                            'producto_id' => (int) $componentId,
                            'cantidad_requerida' => number_format((float) $requiredQty, 4, '.', ''),
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => $productId,
                    'tipo_linea' => 'producto',
                    'sku' => trim((string) $row->sku),
                    'nombre' => trim((string) $row->nombre),
                    'descripcion' => $row->descripcion !== null ? trim((string) $row->descripcion) : null,
                    'unidad' => ProductUnitCatalog::normalize($row->unidad !== null ? (string) $row->unidad : null)
                        ?? ProductUnitCatalog::defaultCode(),
                    'unidad_decimal' => ProductUnitCatalog::allowsDecimal($row->unidad !== null ? (string) $row->unidad : null),
                    'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
                    'precio_base' => number_format((float) ($row->precio_base ?? 0), 2, '.', ''),
                    'precio_base_label' => number_format((float) ($row->precio_base ?? 0), 2, ',', '.'),
                    'moneda' => $this->normalizeCurrency($row->moneda ?? 'VES'),
                    'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
                    'categoria_nombre' => $row->categoria_nombre !== null ? trim((string) $row->categoria_nombre) : null,
                    'tipo_producto' => trim((string) ($row->tipo_producto ?? 'simple')),
                    'modo_composicion' => trim((string) ($row->modo_composicion ?? 'stock_propio')),
                    'codigo_barras' => $barcode !== '' ? $barcode : null,
                    'codigo_qr' => $qr !== '' ? $qr : null,
                    'stock_disponible' => number_format($stockAvailable, 4, '.', ''),
                    'stock_disponible_label' => number_format($stockAvailable, 4, ',', '.'),
                    'stock_total' => number_format($stockTotal, 4, '.', ''),
                    'stock_total_label' => number_format($stockTotal, 4, ',', '.'),
                    'stock_reservado' => number_format($reserved, 4, '.', ''),
                    'stock_reservado_label' => number_format($reserved, 4, ',', '.'),
                    'stock_min' => number_format((float) ($row->stock_min ?? 0), 4, '.', ''),
                    'stock_min_label' => number_format((float) ($row->stock_min ?? 0), 4, ',', '.'),
                    'stock_max' => $row->stock_max !== null ? number_format((float) $row->stock_max, 4, '.', '') : null,
                    'stock_max_label' => $row->stock_max !== null ? number_format((float) $row->stock_max, 4, ',', '.') : null,
                    'stock_origen' => $stockOrigin !== '' ? $stockOrigin : 'stock',
                    'componentes_total' => $componentsTotal,
                    'compuesto_sin_componentes' => $withoutComponents,
                    'componentes' => $componentes,
                    'imagen_path' => $imagePath,
                    'imagen_url' => $this->resolveAssetPath($imagePath),
                    'label' => trim((string) $row->sku) . ' | ' . trim((string) $row->nombre),
                ];
            })
            ->values();

        $servicios = DB::table('servicios')
            ->where('activo', '=', 1)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'descripcion', 'impuesto_id', 'tarifa', 'moneda'])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'tipo_linea' => 'servicio',
                'sku' => trim((string) $row->codigo),
                'nombre' => trim((string) $row->nombre),
                'descripcion' => $row->descripcion !== null ? trim((string) $row->descripcion) : null,
                'unidad' => 'SERV',
                'unidad_decimal' => true,
                'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
                'precio_base' => number_format((float) ($row->tarifa ?? 0), 2, '.', ''),
                'precio_base_label' => number_format((float) ($row->tarifa ?? 0), 2, ',', '.'),
                'moneda' => $this->normalizeCurrency($row->moneda ?? 'VES'),
                'label' => trim((string) $row->codigo) . ' | ' . trim((string) $row->nombre),
            ])
            ->values();

        $equipo = $this->resolveCurrentPosEquipo($request);
        $biopagoStatus = $this->resolveBiopagoAvailability($request, $equipo);

        $metodosPago = DB::table('metodos_pago')
            ->where('activo', '=', 1)
            ->when(
                Schema::hasColumn('metodos_pago', 'orden_caja'),
                static fn ($query) => $query->orderBy('orden_caja'),
                static fn ($query) => $query->orderBy('id')
            )
            ->orderBy('nombre')
            ->get(
                array_values(
                    array_unique(
                        array_merge(
                            ['id', 'nombre', 'tipo', 'moneda', 'icono_path'],
                            Schema::hasColumn('metodos_pago', 'permite_cambio') ? ['permite_cambio'] : [],
                            Schema::hasColumn('metodos_pago', 'usa_en_caja') ? ['usa_en_caja'] : [],
                            Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja') ? ['usa_en_apertura_caja'] : [],
                            Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre') ? ['requiere_declaracion_cierre'] : [],
                            Schema::hasColumn('metodos_pago', 'participa_arqueo_caja') ? ['participa_arqueo_caja'] : [],
                            Schema::hasColumn('metodos_pago', 'abre_gaveta') ? ['abre_gaveta'] : [],
                            Schema::hasColumn('metodos_pago', 'orden_caja') ? ['orden_caja'] : []
                        )
                    )
                )
            )
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
                'tipo' => trim((string) $row->tipo),
                'moneda' => $this->normalizeCurrency($row->moneda ?? 'VES'),
                'icono_path' => $row->icono_path !== null ? trim((string) $row->icono_path) : null,
                'icono_url' => $this->resolveAssetPath($row->icono_path),
                'permite_cambio' => Schema::hasColumn('metodos_pago', 'permite_cambio')
                    ? (bool) ($row->permite_cambio ?? false)
                    : !in_array(trim((string) $row->tipo), self::CHANGE_BLOCKED_TYPES, true),
                'usa_en_caja' => Schema::hasColumn('metodos_pago', 'usa_en_caja')
                    ? (bool) ($row->usa_en_caja ?? true)
                    : true,
                'usa_en_apertura_caja' => Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja')
                    ? (bool) ($row->usa_en_apertura_caja ?? false)
                    : false,
                'requiere_declaracion_cierre' => Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre')
                    ? (bool) ($row->requiere_declaracion_cierre ?? false)
                    : false,
                'participa_arqueo_caja' => Schema::hasColumn('metodos_pago', 'participa_arqueo_caja')
                    ? (bool) ($row->participa_arqueo_caja ?? false)
                    : false,
                'abre_gaveta' => Schema::hasColumn('metodos_pago', 'abre_gaveta')
                    ? (bool) ($row->abre_gaveta ?? false)
                    : trim((string) $row->tipo) === 'efectivo',
                'orden_caja' => Schema::hasColumn('metodos_pago', 'orden_caja')
                    ? (int) ($row->orden_caja ?? 0)
                    : (int) ($row->id ?? 0),
                'label' => trim((string) $row->nombre) . ' (' . $this->normalizeCurrency($row->moneda ?? 'VES') . ')',
            ])
            ->filter(fn (array $row): bool => $row['tipo'] !== self::PAYMENT_TYPE_BIOPAGO || (bool) ($biopagoStatus['ok'] ?? false))
            ->values();

        $rateColumns = ['id', 'moneda_origen', 'moneda_destino', 'valor', 'fuente', 'fecha', 'created_at'];
        $hasRateUpdatedAt = Schema::hasColumn('tasas_cambio', 'actualizada_en');
        $hasRateValidityHours = Schema::hasColumn('tasas_cambio', 'vigencia_horas');
        $hasRateProvider = Schema::hasColumn('tasas_cambio', 'proveedor_auto');
        if ($hasRateUpdatedAt) {
            $rateColumns[] = 'actualizada_en';
        }
        if ($hasRateValidityHours) {
            $rateColumns[] = 'vigencia_horas';
        }
        if ($hasRateProvider) {
            $rateColumns[] = 'proveedor_auto';
        }

        $tasas = DB::table('tasas_cambio')
            ->when(
                Schema::hasColumn('tasas_cambio', 'aprobado'),
                static fn ($builder) => $builder->where('aprobado', '=', 1),
                static fn ($builder) => $builder->when(
                    Schema::hasColumn('tasas_cambio', 'activo'),
                    static fn ($sub) => $sub->where('activo', '=', 1)
                )
            )
            ->when(
                $hasRateUpdatedAt,
                static fn ($builder) => $builder->orderByDesc('actualizada_en')
            )
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get($rateColumns)
            ->map(fn ($row): array => [
                'updated_at_unix' => (function () use ($row, $hasRateUpdatedAt): ?int {
                    $actualizada = $hasRateUpdatedAt && isset($row->actualizada_en) && $row->actualizada_en !== null
                        ? strtotime((string) $row->actualizada_en)
                        : null;
                    if ($actualizada !== false && $actualizada !== null && $actualizada > 0) {
                        return $actualizada;
                    }
                    $fecha = $row->fecha !== null ? strtotime((string) $row->fecha . ' 00:00:00') : null;
                    if ($fecha !== false && $fecha !== null && $fecha > 0) {
                        return $fecha;
                    }
                    $created = isset($row->created_at) && $row->created_at !== null ? strtotime((string) $row->created_at) : null;
                    if ($created !== false && $created !== null && $created > 0) {
                        return $created;
                    }

                    return null;
                })(),
                'id' => (int) $row->id,
                'moneda_origen' => $this->normalizeCurrency($row->moneda_origen ?? 'VES'),
                'moneda_destino' => $this->normalizeCurrency($row->moneda_destino ?? 'VES'),
                'valor' => number_format((float) $row->valor, 2, '.', ''),
                'valor_label' => number_format((float) $row->valor, 2, ',', '.'),
                'fuente' => $row->fuente !== null ? trim((string) $row->fuente) : null,
                'fecha' => $row->fecha !== null ? date('Y-m-d', strtotime((string) $row->fecha)) : null,
                'fecha_label' => $row->fecha !== null ? date('d/m/Y', strtotime((string) $row->fecha)) : null,
                'proveedor_auto' => $hasRateProvider && isset($row->proveedor_auto)
                    ? Str::lower(trim((string) $row->proveedor_auto))
                    : 'manual',
                'actualizada_en' => ($hasRateUpdatedAt && isset($row->actualizada_en) && $row->actualizada_en !== null)
                    ? date('Y-m-d H:i:s', strtotime((string) $row->actualizada_en))
                    : null,
                'actualizada_label' => ($hasRateUpdatedAt && isset($row->actualizada_en) && $row->actualizada_en !== null)
                    ? date('d/m/Y h:i A', strtotime((string) $row->actualizada_en))
                    : null,
                'vigencia_horas' => $hasRateValidityHours && isset($row->vigencia_horas) && (int) $row->vigencia_horas > 0
                    ? (int) $row->vigencia_horas
                    : 24,
                'esta_vencida' => (function () use ($row, $hasRateUpdatedAt, $hasRateValidityHours): bool {
                    $actualizada = $hasRateUpdatedAt && isset($row->actualizada_en) && $row->actualizada_en !== null
                        ? strtotime((string) $row->actualizada_en)
                        : null;
                    if ($actualizada === false || $actualizada === null || $actualizada <= 0) {
                        $actualizada = $row->fecha !== null ? strtotime((string) $row->fecha . ' 00:00:00') : null;
                    }
                    if ($actualizada === false || $actualizada === null || $actualizada <= 0) {
                        return true;
                    }
                    $vigencia = $hasRateValidityHours && isset($row->vigencia_horas) && (int) $row->vigencia_horas > 0
                        ? (int) $row->vigencia_horas
                        : 24;
                    return ($actualizada + ($vigencia * 3600)) <= time();
                })(),
                'label' => $this->normalizeCurrency($row->moneda_origen ?? 'VES') . ' -> ' . $this->normalizeCurrency($row->moneda_destino ?? 'VES') . ' | ' . number_format((float) $row->valor, 2, ',', '.'),
            ])
            ->map(static function (array $row): array {
                unset($row['updated_at_unix']);
                return $row;
            })
            ->values();

        $isAdminUser = $this->hasStrictAdminRole($roleNames);
        $tasasAlertas = [
            'total' => $tasas->count(),
            'vencidas' => $tasas->where('esta_vencida', true)->count(),
            'as_of' => now()->format('Y-m-d H:i:s'),
        ];

        return response()->json([
            'tipos_documento' => collect(self::DOCUMENT_TYPES)->map(fn (string $type): array => [
                'id' => $type,
                'label' => $this->documentTypeLabel($type),
            ])->values(),
            'clientes' => $clientes,
            'sucursales' => $sucursales,
            'impuestos' => $impuestos,
            'productos' => $productos,
            'servicios' => $servicios,
            'metodos_pago' => $metodosPago,
            'categorias_producto' => $categoriasProducto,
            'almacenes' => $almacenes,
            'unidades_producto' => collect(ProductUnitCatalog::all())->map(static fn (array $row): array => [
                'code' => $row['code'],
                'label' => $row['label'],
                'allow_decimal' => (bool) $row['allow_decimal'],
            ])->values(),
            'tasas' => $tasas,
            'tasas_alertas' => $tasasAlertas,
            'monedas' => collect(['VES', 'USD', 'EUR', 'USDT'])->map(static fn (string $c): array => ['code' => $c, 'label' => $c])->values(),
            'default_sucursal_id' => $defaultBranchId,
            'default_almacen_id' => $defaultAlmacenId,
            'role_names' => $roleNames,
            'can_use_pos' => $canUsePos,
            'secure_exit' => [
                'combo' => self::POS_SECURE_EXIT_COMBO,
                'admin_direct' => $isAdminUser,
                'requires_admin_password' => !$isAdminUser,
            ],
            'strict_admin_access' => $isAdminUser,
            'pos_admin_approvals' => [
                'available' => $this->posAdminApprovals->storageAvailable(),
                'supported_actions' => $this->posAdminApprovals->supportedActions(),
            ],
            'reserva_scope_token' => $reservationScopeToken,
            'reservas_enabled' => Schema::hasTable('stock_reservas'),
            'draft_locks_enabled' => Schema::hasTable('venta_bloqueos'),
            'credit_accounts_enabled' => $this->supportsCreditAccounts(),
            'equipo' => $equipo,
            'equipos_pos' => $this->resolveTransferEquiposCatalog($equipo !== null ? (int) ($equipo['id'] ?? 0) : null)->values(),
            'caja' => $this->readCashState($request),
            'biopago' => $biopagoStatus,
        ]);
    }

    public function syncReservations(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!Schema::hasTable('stock_reservas')) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede reservar stock en vivo porque falta la tabla stock_reservas. Ejecuta migraciones.',
            ], 503);
        }

        $validated = $request->validate([
            'venta_id' => ['nullable', 'integer', 'min:1', Rule::exists('ventas', 'id')],
            'items' => ['nullable', 'array'],
            'items.*.producto_id' => ['required', 'integer', 'min:1', Rule::exists('productos', 'id')],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ], [
            'items.*.producto_id.required' => 'Debes indicar el producto de la reserva.',
            'items.*.cantidad.gt' => 'La cantidad de reserva debe ser mayor que cero.',
        ]);

        $scopeToken = $this->resolveReservationScopeToken($request);
        if ($scopeToken === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se recibio token de reserva POS.',
            ], 422);
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $saleId = isset($validated['venta_id']) && trim((string) $validated['venta_id']) !== ''
            ? (int) $validated['venta_id']
            : null;
        if ($saleId !== null) {
            if (($equipoError = $this->ensureSaleEquipoAccess($request, $saleId, true)) !== null) {
                return $equipoError;
            }

            $saleStateQuery = DB::table('ventas')->where('id', '=', $saleId);
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $saleStateQuery->where('equipo_id', '=', $equipoId);
            }
            $saleState = $saleStateQuery->value('estado');
            if ($saleState === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador seleccionado no existe.',
                ], 404);
            }
            if (trim((string) $saleState) !== 'borrador') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Solo puedes reservar stock para ventas en borrador.',
                ], 409);
            }
            if (($lockError = $this->ensureDraftLock($request, $saleId, $scopeToken)) !== null) {
                return $lockError;
            }
        }

        $requestedByProduct = [];
        foreach ((array) ($validated['items'] ?? []) as $row) {
            $productId = (int) ($row['producto_id'] ?? 0);
            $qty = round((float) ($row['cantidad'] ?? 0), 4);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $requestedByProduct[$productId] = round((float) ($requestedByProduct[$productId] ?? 0) + $qty, 4);
        }
        $desired = $this->expandReservationDemandByProduct($requestedByProduct);

        try {
            DB::beginTransaction();
            $this->syncStockReservationsRows(
                $scopeToken,
                $desired,
                $saleId,
                $request->user() ? (int) $request->user()->id : null,
                $request->user() && isset($request->user()->sucursal_id) ? (int) $request->user()->sucursal_id : null,
                $saleId !== null ? 'draft' : 'pos_live',
                $equipoId
            );
            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo sincronizar la reserva de stock.'),
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Reserva de stock sincronizada.',
        ]);
    }

    public function liveStock(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $validated = $request->validate([
            'producto_ids' => ['nullable', 'array', 'max:350'],
            'producto_ids.*' => ['integer', 'min:1'],
            'venta_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $productIds = collect($validated['producto_ids'] ?? [])
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($productIds === []) {
            return response()->json([
                'ok' => true,
                'rows' => [],
            ]);
        }

        $scopeToken = $this->resolveReservationScopeToken($request);
        $saleId = isset($validated['venta_id']) && trim((string) $validated['venta_id']) !== ''
            ? (int) $validated['venta_id']
            : null;
        if ($saleId !== null) {
            if (($equipoError = $this->ensureSaleEquipoAccess($request, $saleId, true)) !== null) {
                return $equipoError;
            }
            if (($lockError = $this->ensureDraftLock($request, $saleId, $scopeToken)) !== null) {
                return $lockError;
            }
        }

        $stockByProduct = $this->resolveEffectiveStockForProducts($productIds, $scopeToken, $saleId);

        $rows = collect($productIds)->map(function (int $productId) use ($stockByProduct): array {
            $snapshot = $stockByProduct[$productId] ?? [
                'stock_total' => 0.0,
                'stock_reservado' => 0.0,
                'stock_disponible' => 0.0,
                'stock_origen' => 'stock',
                'componentes_total' => 0,
                'compuesto_sin_componentes' => false,
            ];
            $stockTotal = round((float) ($snapshot['stock_total'] ?? 0), 4);
            $reserved = round((float) ($snapshot['stock_reservado'] ?? 0), 4);
            $available = round((float) ($snapshot['stock_disponible'] ?? 0), 4);

            return [
                'producto_id' => $productId,
                'stock_total' => number_format($stockTotal, 4, '.', ''),
                'stock_reservado' => number_format($reserved, 4, '.', ''),
                'stock_disponible' => number_format($available, 4, '.', ''),
                'stock_total_label' => number_format($stockTotal, 4, ',', '.'),
                'stock_reservado_label' => number_format($reserved, 4, ',', '.'),
                'stock_disponible_label' => number_format($available, 4, ',', '.'),
                'stock_origen' => trim((string) ($snapshot['stock_origen'] ?? 'stock')),
                'componentes_total' => (int) ($snapshot['componentes_total'] ?? 0),
                'compuesto_sin_componentes' => (bool) ($snapshot['compuesto_sin_componentes'] ?? false),
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'rows' => $rows,
            'meta' => [
                'scope_token' => $scopeToken,
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    public function show(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }

        $snapshot = $this->snapshotVenta($venta);
        if ($snapshot === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La venta solicitada no existe.',
            ], 404);
        }
        if (trim((string) ($snapshot['estado'] ?? '')) === 'borrador') {
            if (($lockError = $this->ensureDraftLock($request, $venta)) !== null) {
                return $lockError;
            }
        }

        return response()->json([
            'ok' => true,
            'data' => $snapshot,
        ]);
    }

    public function unlockDraft(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $saleQuery = DB::table('ventas')
            ->where('id', '=', $venta);
        if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
            $saleQuery->where('equipo_id', '=', $equipoId);
        }
        $sale = $saleQuery->first(['id', 'estado']);
        if ($sale === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El borrador seleccionado no existe.',
            ], 404);
        }
        if (trim((string) $sale->estado) !== 'borrador') {
            return response()->json([
                'ok' => true,
                'message' => 'La venta ya no esta en borrador.',
            ]);
        }

        if (!Schema::hasTable('venta_bloqueos')) {
            return response()->json([
                'ok' => true,
                'message' => 'Bloqueos de borrador deshabilitados en este entorno.',
            ]);
        }

        $scopeToken = $this->resolveReservationScopeToken($request);
        if ($scopeToken === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Token de sesion POS invalido para liberar borrador.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $userId = $request->user() ? (int) $request->user()->id : null;
            $requestDevice = $this->resolveDeviceLabel();

            $row = DB::table('venta_bloqueos')
                ->where('venta_id', '=', $venta)
                ->lockForUpdate()
                ->first(
                    array_merge(
                        ['id', 'scope_token', 'usuario_id', 'dispositivo', 'expires_at'],
                        Schema::hasColumn('venta_bloqueos', 'equipo_id') ? ['equipo_id'] : []
                    )
                );
            if ($row === null) {
                DB::commit();

                return response()->json([
                    'ok' => true,
                    'message' => 'Borrador liberado.',
                ]);
            }

            $currentToken = trim((string) ($row->scope_token ?? ''));
            $expiresAt = $row->expires_at !== null ? strtotime((string) $row->expires_at) : null;
            $isExpired = $expiresAt !== null && $expiresAt !== false && $expiresAt <= time();
            $sameUser = $userId !== null && $row->usuario_id !== null && (int) $row->usuario_id === $userId;
            $currentDevice = trim((string) ($row->dispositivo ?? ''));
            $sameDevice = $currentDevice !== '' && $requestDevice !== '' && hash_equals($currentDevice, $requestDevice);
            $rowEquipoId = property_exists($row, 'equipo_id') && $row->equipo_id !== null ? (int) $row->equipo_id : null;
            if ($equipoId !== null && $rowEquipoId !== null && $rowEquipoId !== $equipoId && !$isExpired) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'No puedes liberar este borrador porque pertenece a otro equipo POS.',
                ], 423);
            }
            $sameEquipo = $equipoId !== null && $rowEquipoId !== null && $rowEquipoId === $equipoId;
            $canResume = $sameUser && $sameDevice && ($rowEquipoId === null || $sameEquipo);
            if (!$isExpired && $currentToken !== '' && !hash_equals($currentToken, $scopeToken) && !$canResume) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'No puedes liberar este borrador porque esta en uso por otro dispositivo.',
                ], 423);
            }

            DB::table('venta_bloqueos')
                ->where('id', '=', (int) $row->id)
                ->delete();
            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Borrador liberado correctamente.',
            ]);
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo liberar el borrador.'),
            ], 409);
        }
    }

    public function secureExit(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para cerrar este panel.',
            ], 401);
        }

        $userId = (int) $user->id;
        if (Schema::hasColumn('users', 'status') && trim((string) ($user->status ?? '')) === 'inactive') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'ok' => false,
                'allow_exit' => false,
                'force_logout' => true,
                'message' => 'Tu usuario se encuentra inactivo. Contacta a un administrador.',
                'redirect_url' => route('login'),
            ], 423);
        }

        $roleNames = $this->resolveRoleNames($userId);
        $isAdminUser = $this->hasAdminRole($roleNames);

        if ($isAdminUser) {
            $this->writePosSecurityAudit(
                $request,
                'pos_secure_exit_admin',
                'Salida segura POS autorizada por usuario admin via combinacion de teclas.',
                []
            );

            return response()->json([
                'ok' => true,
                'allow_exit' => true,
                'requires_admin_password' => false,
                'message' => 'Salida del panel POS autorizada.',
                'redirect_url' => route('dashboard'),
            ]);
        }

        $validated = $request->validate([
            'admin_password' => ['required', 'string', 'min:6', 'max:120'],
        ], [
            'admin_password.required' => 'Debes ingresar la clave de administrador para salir.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $adminPassword = (string) $validated['admin_password'];
        $adminUser = $this->resolveAdminUserByPassword($adminPassword);
        if ($adminUser === null) {
            $attemptState = $this->registerSecureExitFailedAttempt($userId);
            $this->writePosSecurityAudit(
                $request,
                'pos_secure_exit_denied',
                'Intento fallido de salida segura POS por clave admin invalida.',
                [
                    'attempts' => $attemptState['attempts'],
                    'remaining_attempts' => $attemptState['remaining_attempts'],
                    'deactivated' => $attemptState['deactivated'],
                ]
            );

            if ($attemptState['deactivated']) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return response()->json([
                    'ok' => false,
                    'allow_exit' => false,
                    'deactivated' => true,
                    'force_logout' => true,
                    'message' => 'Clave admin incorrecta. Tu usuario fue inactivado por seguridad.',
                    'redirect_url' => route('login'),
                ], 423);
            }

            return response()->json([
                'ok' => false,
                'allow_exit' => false,
                'deactivated' => false,
                'remaining_attempts' => $attemptState['remaining_attempts'],
                'message' => 'Clave admin incorrecta. Intentos restantes: ' . $attemptState['remaining_attempts'] . '.',
            ], 422);
        }

        $this->clearSecureExitFailedAttempts($userId);
        $this->writePosSecurityAudit(
            $request,
            'pos_secure_exit_authorized',
            'Salida segura POS autorizada por validacion de clave admin.',
            [
                'authorized_by_admin_user_id' => $adminUser['id'],
            ]
        );

        return response()->json([
            'ok' => true,
            'allow_exit' => true,
            'requires_admin_password' => true,
            'message' => 'Clave admin validada. Salida autorizada.',
            'redirect_url' => route('dashboard'),
        ]);
    }

    public function secureDeleteDraft(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }

        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para eliminar borradores.',
            ], 401);
        }
        if (Schema::hasColumn('users', 'status') && trim((string) ($user->status ?? '')) === 'inactive') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'ok' => false,
                'force_logout' => true,
                'message' => 'Tu usuario se encuentra inactivo. Contacta a un administrador.',
                'redirect_url' => route('login'),
            ], 423);
        }

        $scopeToken = $this->resolveReservationScopeToken($request);
        if ($scopeToken === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Token de sesion POS invalido para eliminar borrador.',
            ], 422);
        }

        $before = $this->snapshotVenta($venta);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El borrador seleccionado no existe.',
            ], 404);
        }
        if (trim((string) ($before['estado'] ?? '')) !== 'borrador') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes eliminar ventas en estado borrador.',
            ], 409);
        }
        if (($lockError = $this->ensureDraftLock($request, $venta, $scopeToken)) !== null) {
            return $lockError;
        }

        $validated = $request->validate([
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);
        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar una clave admin o solicitar aprobacion para eliminar el borrador.',
            'pos_draft_delete_denied',
            'Intento fallido de eliminacion de borrador POS sin autorizacion valida.',
            [
                'sale_id' => $venta,
            ],
            PosAdminApprovalService::ACTION_DRAFT_DELETE,
            [
                'sale_id' => $venta,
                'target_type' => 'draft',
            ],
            'draft_delete:' . $venta
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        try {
            DB::beginTransaction();
            $this->releaseSaleReservations($venta);
            $this->releaseDraftLock($venta, $scopeToken);

            $deleteQuery = DB::table('ventas')
                ->where('id', '=', $venta);
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $deleteQuery->where('equipo_id', '=', $equipoId);
            }
            $deleted = $deleteQuery->delete();
            if ($deleted <= 0) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudo eliminar el borrador seleccionado.',
                ], 409);
            }
            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar el borrador.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'delete',
            $venta,
            $before,
            null,
            'Eliminacion de borrador POS autorizada por clave de administrador.'
        );
        $this->writePosSecurityAudit(
            $request,
            'pos_draft_delete_authorized',
            'Borrador eliminado en POS con validacion de clave admin.',
            [
                'sale_id' => $venta,
                'authorized_by_admin_user_id' => (int) ($authorization['authorized_by_admin_user_id'] ?? 0),
            ]
        );
        $this->consumeApprovalAuthorization($authorization);

        return response()->json([
            'ok' => true,
            'message' => 'Borrador eliminado correctamente.',
            'data' => [
                'venta_id' => $venta,
            ],
        ]);
    }

    public function transferDraft(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }

        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para transferir borradores.',
            ], 401);
        }
        if (Schema::hasColumn('users', 'status') && trim((string) ($user->status ?? '')) === 'inactive') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'ok' => false,
                'force_logout' => true,
                'message' => 'Tu usuario se encuentra inactivo. Contacta a un administrador.',
                'redirect_url' => route('login'),
            ], 423);
        }

        $scopeToken = $this->resolveReservationScopeToken($request);
        if ($scopeToken === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Token de sesion POS invalido para transferir borrador.',
            ], 422);
        }

        $before = $this->snapshotVenta($venta);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El borrador seleccionado no existe.',
            ], 404);
        }
        if (trim((string) ($before['estado'] ?? '')) !== 'borrador') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes transferir ventas en estado borrador.',
            ], 409);
        }
        if (($lockError = $this->ensureDraftLock($request, $venta, $scopeToken)) !== null) {
            return $lockError;
        }

        $validated = $request->validate([
            'destino_equipo_id' => ['required', 'integer', 'min:1', Rule::exists('pos_equipos', 'id')],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'destino_equipo_id.required' => 'Debes seleccionar el equipo destino para transferir el borrador.',
            'destino_equipo_id.exists' => 'El equipo destino seleccionado no existe.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $equipo = $this->resolveCurrentPosEquipo($request);
        $equipoId = $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
        if ($equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo POS de esta sesion.',
            ], 428);
        }

        $destinoEquipoId = (int) $validated['destino_equipo_id'];
        if ($destinoEquipoId === $equipoId) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes seleccionar un equipo destino distinto al equipo actual.',
            ], 422);
        }

        $saleRow = DB::table('ventas')
            ->where('id', '=', $venta)
            ->first(['id', 'sucursal_id', 'equipo_id', 'estado', 'documento_numero']);
        if ($saleRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El borrador seleccionado no existe.',
            ], 404);
        }
        if (trim((string) ($saleRow->estado ?? '')) !== 'borrador') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes transferir ventas en estado borrador.',
            ], 409);
        }
        if ((int) ($saleRow->equipo_id ?? 0) !== $equipoId) {
            return response()->json([
                'ok' => false,
                'message' => 'Este borrador ya no pertenece al equipo actual.',
            ], 423);
        }

        $destino = DB::table('pos_equipos')
            ->where('id', '=', $destinoEquipoId)
            ->when(
                Schema::hasColumn('pos_equipos', 'activo'),
                static fn ($query) => $query->where('activo', '=', 1)
            )
            ->first(['id', 'codigo', 'nombre', 'sucursal_id']);
        if ($destino === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo destino no esta disponible para transferencias.',
            ], 422);
        }

        $draftBranchId = (int) ($saleRow->sucursal_id ?? 0);
        $targetBranchId = (int) ($destino->sucursal_id ?? 0);
        if ($draftBranchId <= 0 || $targetBranchId <= 0 || $targetBranchId !== $draftBranchId) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes transferir borradores a equipos de la misma sucursal.',
            ], 422);
        }

        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar una clave admin o solicitar aprobacion para transferir este borrador.',
            'pos_draft_transfer_denied',
            'Intento fallido de transferencia de borrador POS sin autorizacion valida.',
            [
                'sale_id' => $venta,
                'destino_equipo_id' => $destinoEquipoId,
            ],
            PosAdminApprovalService::ACTION_DRAFT_TRANSFER,
            [
                'sale_id' => $venta,
                'destino_equipo_id' => $destinoEquipoId,
            ],
            'draft_transfer:' . $venta
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }

        try {
            DB::beginTransaction();

            $updated = DB::table('ventas')
                ->where('id', '=', $venta)
                ->where('estado', '=', 'borrador')
                ->where('equipo_id', '=', $equipoId)
                ->update([
                    'equipo_id' => $destinoEquipoId,
                    'updated_at' => now(),
                ]);
            if ($updated <= 0) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudo transferir el borrador seleccionado.',
                ], 409);
            }

            if (Schema::hasTable('venta_bloqueos')) {
                DB::table('venta_bloqueos')
                    ->where('venta_id', '=', $venta)
                    ->delete();
            }

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo transferir el borrador.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'update',
            $venta,
            $before,
            null,
            'Transferencia de borrador POS a otro equipo de la misma sucursal.'
        );
        $this->writePosSecurityAudit(
            $request,
            'pos_draft_transfer_authorized',
            'Borrador transferido en POS con autorizacion de administrador.',
            [
                'sale_id' => $venta,
                'destino_equipo_id' => $destinoEquipoId,
                'source_equipo_id' => $equipoId,
                'authorized_by_admin_user_id' => (int) ($authorization['authorized_by_admin_user_id'] ?? 0),
            ]
        );
        $this->consumeApprovalAuthorization($authorization);

        $destinoLabel = trim((string) ($destino->codigo ?? '')) . ' | ' . trim((string) ($destino->nombre ?? ''));

        return response()->json([
            'ok' => true,
            'message' => 'Borrador transferido correctamente a ' . trim($destinoLabel) . '.',
            'data' => [
                'venta_id' => $venta,
                'destino_equipo_id' => $destinoEquipoId,
                'destino_equipo_label' => trim($destinoLabel),
                'source_equipo_id' => $equipoId,
                'documento_numero' => trim((string) ($saleRow->documento_numero ?? '')),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $payload = $this->validatePayload($request);
        $scopeToken = $this->resolveReservationScopeToken($request);
        $reservationMap = $this->extractProductReservationMap($payload['items']);
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        try {
            DB::beginTransaction();

            $saleData = [
                'sucursal_id' => $payload['sucursal_id'],
                'cliente_id' => $payload['cliente_id'],
                'usuario_id' => $payload['usuario_id'],
                'documento_numero' => $payload['documento_numero'],
                'tipo_documento' => $payload['tipo_documento'],
                'fecha' => $payload['fecha'],
                'subtotal' => number_format($payload['totals']['subtotal'], 2, '.', ''),
                'iva' => number_format($payload['totals']['iva'], 2, '.', ''),
                'igtf' => number_format($payload['totals']['igtf'], 2, '.', ''),
                'total' => number_format($payload['totals']['total'], 2, '.', ''),
                'moneda' => $payload['moneda'],
                'tasa_id' => null,
                'estado' => 'borrador',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
                $saleData['tasa_valor_aplicada'] = null;
            }
            if (Schema::hasColumn('ventas', 'subtotal_usd')) {
                $saleData['subtotal_usd'] = number_format((float) ($payload['totals']['subtotal_usd'] ?? 0), 2, '.', '');
            }
            if (Schema::hasColumn('ventas', 'iva_usd')) {
                $saleData['iva_usd'] = number_format((float) ($payload['totals']['iva_usd'] ?? 0), 2, '.', '');
            }
            if (Schema::hasColumn('ventas', 'igtf_usd')) {
                $saleData['igtf_usd'] = number_format((float) ($payload['totals']['igtf_usd'] ?? 0), 2, '.', '');
            }
            if (Schema::hasColumn('ventas', 'total_usd')) {
                $saleData['total_usd'] = number_format((float) ($payload['totals']['total_usd'] ?? 0), 2, '.', '');
            }
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $saleData['equipo_id'] = $equipoId;
            }
            $saleId = (int) DB::table('ventas')->insertGetId($saleData);

            $rows = collect($payload['items'])->map(function (array $item) use ($saleId): array {
                $row = [
                    'venta_id' => $saleId,
                    'producto_id' => $item['tipo_linea'] === 'producto' ? $item['item_id'] : null,
                    'servicio_id' => $item['tipo_linea'] === 'servicio' ? $item['item_id'] : null,
                    'sku' => $item['sku'],
                    'descripcion' => $item['descripcion'],
                    'cantidad' => number_format($item['cantidad'], 4, '.', ''),
                    'precio_unitario' => number_format($item['precio_unitario'], 4, '.', ''),
                    'descuento' => number_format($item['descuento'], 2, '.', ''),
                    'impuesto_id' => $item['impuesto_id'],
                    'total' => number_format($item['total'], 2, '.', ''),
                    'created_at' => now(),
                ];
                if (Schema::hasColumn('ventas_detalle', 'precio_unitario_base')) {
                    $row['precio_unitario_base'] = number_format((float) ($item['precio_unitario_base'] ?? 0), 4, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'moneda_base')) {
                    $row['moneda_base'] = $this->normalizeCurrency((string) ($item['base_currency'] ?? 'VES'));
                }
                if (Schema::hasColumn('ventas_detalle', 'precio_unitario_usd')) {
                    $row['precio_unitario_usd'] = number_format((float) ($item['precio_unitario_usd'] ?? 0), 4, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'descuento_usd')) {
                    $row['descuento_usd'] = number_format((float) ($item['descuento_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'total_usd')) {
                    $row['total_usd'] = number_format((float) ($item['total_usd'] ?? 0), 2, '.', '');
                }

                return $row;
            })->values()->all();
            DB::table('ventas_detalle')->insert($rows);

            if ($scopeToken !== null && Schema::hasTable('stock_reservas')) {
                $this->syncStockReservationsRows(
                    $scopeToken,
                    $reservationMap,
                    $saleId,
                    $request->user() ? (int) $request->user()->id : null,
                    $request->user() && isset($request->user()->sucursal_id) ? (int) $request->user()->sucursal_id : null,
                    'draft',
                    $equipoId
                );
            }
            $this->touchDraftLock(
                $saleId,
                $scopeToken,
                $request->user() ? (int) $request->user()->id : null,
                $equipoId
            );

            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo crear la venta.'),
            ], 409);
        }

        $after = $this->snapshotVenta($saleId);
        $this->writeAudit($request, 'insert', $saleId, null, $after, 'Creacion de venta en panel ventas.');

        return response()->json([
            'ok' => true,
            'message' => 'Venta creada correctamente en borrador.',
            'data' => ['id' => $saleId],
        ], 201);
    }

    public function update(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $before = $this->snapshotVenta($venta);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La venta seleccionada no existe.',
            ], 404);
        }
        if (($before['estado'] ?? '') !== 'borrador') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes editar ventas en estado borrador.',
            ], 409);
        }

        $scopeToken = $this->resolveReservationScopeToken($request);
        if (($lockError = $this->ensureDraftLock($request, $venta, $scopeToken)) !== null) {
            return $lockError;
        }
        $request->merge(['venta_id' => $venta]);
        $payload = $this->validatePayload($request);
        $reservationMap = $this->extractProductReservationMap($payload['items']);

        try {
            DB::beginTransaction();

            $saleUpdateQuery = DB::table('ventas')
                ->where('id', '=', $venta);
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $saleUpdateQuery->where('equipo_id', '=', $equipoId);
            }

            $saleUpdateData = [
                    'sucursal_id' => $payload['sucursal_id'],
                    'cliente_id' => $payload['cliente_id'],
                    'usuario_id' => $payload['usuario_id'],
                    'documento_numero' => $payload['documento_numero'],
                    'tipo_documento' => $payload['tipo_documento'],
                    'fecha' => $payload['fecha'],
                'subtotal' => number_format($payload['totals']['subtotal'], 2, '.', ''),
                'iva' => number_format($payload['totals']['iva'], 2, '.', ''),
                'igtf' => number_format($payload['totals']['igtf'], 2, '.', ''),
                'total' => number_format($payload['totals']['total'], 2, '.', ''),
                'moneda' => $payload['moneda'],
                'tasa_id' => null,
                'updated_at' => now(),
                ];
            if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
                $saleUpdateData['tasa_valor_aplicada'] = null;
            }
            if (Schema::hasColumn('ventas', 'subtotal_usd')) {
                $saleUpdateData['subtotal_usd'] = number_format((float) ($payload['totals']['subtotal_usd'] ?? 0), 2, '.', '');
            }
            if (Schema::hasColumn('ventas', 'iva_usd')) {
                $saleUpdateData['iva_usd'] = number_format((float) ($payload['totals']['iva_usd'] ?? 0), 2, '.', '');
            }
            if (Schema::hasColumn('ventas', 'igtf_usd')) {
                $saleUpdateData['igtf_usd'] = number_format((float) ($payload['totals']['igtf_usd'] ?? 0), 2, '.', '');
            }
            if (Schema::hasColumn('ventas', 'total_usd')) {
                $saleUpdateData['total_usd'] = number_format((float) ($payload['totals']['total_usd'] ?? 0), 2, '.', '');
            }
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $saleUpdateData['equipo_id'] = $equipoId;
            }
            $saleUpdateQuery->update($saleUpdateData);

            DB::table('ventas_detalle')->where('venta_id', '=', $venta)->delete();
            $rows = collect($payload['items'])->map(function (array $item) use ($venta): array {
                $row = [
                    'venta_id' => $venta,
                    'producto_id' => $item['tipo_linea'] === 'producto' ? $item['item_id'] : null,
                    'servicio_id' => $item['tipo_linea'] === 'servicio' ? $item['item_id'] : null,
                    'sku' => $item['sku'],
                    'descripcion' => $item['descripcion'],
                    'cantidad' => number_format($item['cantidad'], 4, '.', ''),
                    'precio_unitario' => number_format($item['precio_unitario'], 4, '.', ''),
                    'descuento' => number_format($item['descuento'], 2, '.', ''),
                    'impuesto_id' => $item['impuesto_id'],
                    'total' => number_format($item['total'], 2, '.', ''),
                    'created_at' => now(),
                ];
                if (Schema::hasColumn('ventas_detalle', 'precio_unitario_base')) {
                    $row['precio_unitario_base'] = number_format((float) ($item['precio_unitario_base'] ?? 0), 4, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'moneda_base')) {
                    $row['moneda_base'] = $this->normalizeCurrency((string) ($item['base_currency'] ?? 'VES'));
                }
                if (Schema::hasColumn('ventas_detalle', 'precio_unitario_usd')) {
                    $row['precio_unitario_usd'] = number_format((float) ($item['precio_unitario_usd'] ?? 0), 4, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'descuento_usd')) {
                    $row['descuento_usd'] = number_format((float) ($item['descuento_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'total_usd')) {
                    $row['total_usd'] = number_format((float) ($item['total_usd'] ?? 0), 2, '.', '');
                }

                return $row;
            })->values()->all();
            DB::table('ventas_detalle')->insert($rows);

            if ($scopeToken !== null && Schema::hasTable('stock_reservas')) {
                $this->syncStockReservationsRows(
                    $scopeToken,
                    $reservationMap,
                    $venta,
                    $request->user() ? (int) $request->user()->id : null,
                    $request->user() && isset($request->user()->sucursal_id) ? (int) $request->user()->sucursal_id : null,
                    'draft',
                    $equipoId
                );
            }
            $this->touchDraftLock(
                $venta,
                $scopeToken,
                $request->user() ? (int) $request->user()->id : null,
                $equipoId
            );

            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar la venta.'),
            ], 409);
        }

        $after = $this->snapshotVenta($venta);
        $this->writeAudit($request, 'update', $venta, $before, $after, 'Actualizacion de venta en panel ventas.');

        return response()->json([
            'ok' => true,
            'message' => 'Venta actualizada correctamente.',
        ]);
    }

    public function emit(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $before = $this->snapshotVenta($venta);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La venta seleccionada no existe.',
            ], 404);
        }
        if (($before['estado'] ?? '') !== 'borrador') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes emitir ventas en estado borrador.',
            ], 409);
        }
        $scopeToken = $this->resolveReservationScopeToken($request);
        if (($lockError = $this->ensureDraftLock($request, $venta, $scopeToken)) !== null) {
            return $lockError;
        }

        try {
            DB::beginTransaction();
            $emitQuery = DB::table('ventas')
                ->where('id', '=', $venta);
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $emitQuery->where('equipo_id', '=', $equipoId);
            }
            $emitQuery->update([
                    'estado' => 'emitida',
                    'updated_at' => now(),
                ]);
            $this->consumeSaleReservations($venta, $scopeToken);
            $this->releaseDraftLock($venta, $scopeToken);
            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo emitir la venta.'),
            ], 409);
        }

        $after = $this->snapshotVenta($venta);
        $this->writeAudit($request, 'update', $venta, $before, $after, 'Emision de venta desde panel ventas.');

        return response()->json([
            'ok' => true,
            'message' => 'Venta emitida correctamente.',
        ]);
    }

    public function destroy(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $before = $this->snapshotVenta($venta);
        if ($before === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La venta seleccionada no existe.',
            ], 404);
        }
        if (($before['estado'] ?? '') !== 'borrador') {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes eliminar ventas en estado borrador.',
            ], 409);
        }
        $scopeToken = $this->resolveReservationScopeToken($request);
        if (($lockError = $this->ensureDraftLock($request, $venta, $scopeToken)) !== null) {
            return $lockError;
        }

        try {
            DB::beginTransaction();
            $this->releaseSaleReservations($venta);
            $this->releaseDraftLock($venta, $scopeToken);
            $deleteQuery = DB::table('ventas')->where('id', '=', $venta);
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $deleteQuery->where('equipo_id', '=', $equipoId);
            }
            $deleteQuery->delete();
            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar la venta.'),
            ], 409);
        }

        $this->writeAudit($request, 'delete', $venta, $before, null, 'Eliminacion de venta en panel ventas.');

        return response()->json([
            'ok' => true,
            'message' => 'Venta eliminada correctamente.',
        ]);
    }

    public function finalize(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        $draftId = null;
        if ($request->filled('venta_id')) {
            $request->validate([
                'venta_id' => ['integer', 'min:1'],
            ], [
                'venta_id.integer' => 'El borrador seleccionado no es valido.',
                'venta_id.min' => 'El borrador seleccionado no es valido.',
            ]);
            $draftId = (int) $request->input('venta_id');
        }
        $webCartId = null;
        if ($request->filled('carrito_web_id')) {
            $request->validate([
                'carrito_web_id' => ['integer', 'min:1'],
            ], [
                'carrito_web_id.integer' => 'El carrito web seleccionado no es valido.',
                'carrito_web_id.min' => 'El carrito web seleccionado no es valido.',
            ]);
            $webCartId = (int) $request->input('carrito_web_id');
            if ($equipoId === null || $equipoId <= 0) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudo resolver el equipo POS para validar el carrito web en caja.',
                ], 422);
            }
        }

        $before = null;
        if ($draftId !== null) {
            if (($equipoError = $this->ensureSaleEquipoAccess($request, $draftId, true)) !== null) {
                return $equipoError;
            }
            $before = $this->snapshotVenta($draftId);
            if ($before === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador seleccionado no existe.',
                ], 404);
            }
            if (($before['estado'] ?? '') !== 'borrador') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Solo puedes finalizar ventas en estado borrador.',
                ], 409);
            }
        }

        $scopeToken = $this->resolveReservationScopeToken($request);
        if ($draftId !== null) {
            if (($lockError = $this->ensureDraftLock($request, $draftId, $scopeToken)) !== null) {
                return $lockError;
            }
        }
        $paymentMode = Str::lower(trim((string) $request->input('modo_cobro', self::PAYMENT_MODE_CASH)));
        if (!in_array($paymentMode, [self::PAYMENT_MODE_CASH, self::PAYMENT_MODE_CREDIT], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'El modo de cobro seleccionado no es valido.',
            ], 422);
        }
        if ($paymentMode === self::PAYMENT_MODE_CREDIT && !$this->supportsCreditAccounts()) {
            return response()->json([
                'ok' => false,
                'message' => 'Las tablas de credito no estan disponibles. Ejecuta migraciones para habilitar cuentas por cobrar.',
            ], 503);
        }

        $payload = $this->validatePayload($request);
        $fallbackWebCartId = null;
        if ($equipoId !== null && $equipoId > 0) {
            $fallbackWebCartId = $this->tiendaOnlineCartService->resolveCartIdForFinalize(
                (int) ($payload['sucursal_id'] ?? 0),
                (int) $equipoId,
                $scopeToken
            );
            if (($webCartId === null || $webCartId <= 0) && $fallbackWebCartId !== null && $fallbackWebCartId > 0) {
                $webCartId = $fallbackWebCartId;
            }
        }
        $reservationMap = $this->extractProductReservationMap($payload['items']);
        $creditAuthorization = null;
        if ($paymentMode === self::PAYMENT_MODE_CREDIT) {
            $creditApprovalPayload = [
                'venta_id' => $draftId,
                'carrito_web_id' => $webCartId,
                'sucursal_id' => (int) ($payload['sucursal_id'] ?? 0),
                'cliente_id' => (int) ($payload['cliente_id'] ?? 0),
                'documento_numero' => trim((string) ($payload['documento_numero'] ?? '')),
                'tipo_documento' => trim((string) ($payload['tipo_documento'] ?? '')),
                'total' => number_format((float) ($payload['totals']['total'] ?? 0), 2, '.', ''),
                'subtotal' => number_format((float) ($payload['totals']['subtotal'] ?? 0), 2, '.', ''),
                'igtf' => number_format((float) ($payload['totals']['igtf'] ?? 0), 2, '.', ''),
                'items' => collect($payload['items'])->map(static function (array $item): array {
                    return [
                        'tipo_linea' => trim((string) ($item['tipo_linea'] ?? '')),
                        'item_id' => (int) ($item['item_id'] ?? 0),
                        'cantidad' => number_format((float) ($item['cantidad'] ?? 0), 4, '.', ''),
                        'precio_unitario' => number_format((float) ($item['precio_unitario'] ?? 0), 2, '.', ''),
                    ];
                })->values()->all(),
            ];
            $creditAuthorization = $this->authorizePosPrivilegedMutation(
                $request,
                trim((string) $request->input('admin_password', '')),
                'Debes ingresar una clave admin o solicitar aprobacion para registrar una venta a credito.',
                'pos_credit_sale_denied',
                'Intento fallido de venta a credito en POS sin autorizacion valida.',
                [
                    'venta_id' => $draftId,
                    'cliente_id' => (int) ($payload['cliente_id'] ?? 0),
                ],
                PosAdminApprovalService::ACTION_PAYMENT_MODE_CREDIT,
                $creditApprovalPayload,
                'payment_mode_credit:' . (string) ($draftId ?? ('live:' . $scopeToken))
            );
            if ($creditAuthorization instanceof JsonResponse) {
                return $creditAuthorization;
            }
        }
        $movements = $this->normalizeSaleMovementsByMode(
            $request,
            $payload['totals']['total'],
            $payload['moneda'],
            $paymentMode
        );
        $payments = is_array($movements['payments'] ?? null) ? $movements['payments'] : [];
        if ($paymentMode === self::PAYMENT_MODE_CREDIT && ($movements['changes'] ?? []) !== []) {
            return response()->json([
                'ok' => false,
                'message' => 'Las ventas a credito no admiten cambio. Usa contado para operaciones con vuelto.',
            ], 422);
        }
        $cashResolution = $this->resolveCashSessionForSale($request, $movements);
        if ($cashResolution instanceof JsonResponse) {
            return $cashResolution;
        }

        $cash = $cashResolution['state'] ?? $this->readCashState($request);
        $cashSessionId = isset($cashResolution['session_id']) ? (int) $cashResolution['session_id'] : null;
        $biopagoAuthorization = $this->authorizeBiopagoPayments($request, $payload, $movements, $equipoId);
        if (!($biopagoAuthorization['ok'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => $biopagoAuthorization['message'] ?? 'No se pudo autorizar el cobro BioPago.',
                'data' => [
                    'biopago' => $biopagoAuthorization,
                ],
            ], 409);
        }
        $biopagoTransactions = $biopagoAuthorization['transactions'] ?? [];
        $hasPagoTipoMovimiento = Schema::hasColumn('pagos', 'tipo_movimiento');
        $hasPagoBiopagoTx = Schema::hasColumn('pagos', 'biopago_transaccion_id');
        $hasPagoTasaValor = Schema::hasColumn('pagos', 'tasa_valor_aplicada');

        try {
            DB::beginTransaction();

            if ($draftId === null) {
                $saleData = [
                    'sucursal_id' => $payload['sucursal_id'],
                    'cliente_id' => $payload['cliente_id'],
                    'usuario_id' => $payload['usuario_id'],
                    'documento_numero' => $payload['documento_numero'],
                    'tipo_documento' => $payload['tipo_documento'],
                    'fecha' => $payload['fecha'],
                    'subtotal' => number_format($payload['totals']['subtotal'], 2, '.', ''),
                    'iva' => number_format($payload['totals']['iva'], 2, '.', ''),
                    'igtf' => number_format($payload['totals']['igtf'], 2, '.', ''),
                    'total' => number_format($payload['totals']['total'], 2, '.', ''),
                    'moneda' => $payload['moneda'],
                    'tasa_id' => $payload['tasa_id'],
                    'estado' => 'borrador',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
                    $saleData['tasa_valor_aplicada'] = number_format((float) $payload['tasa_valor_aplicada'], 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'subtotal_usd')) {
                    $saleData['subtotal_usd'] = number_format((float) ($payload['totals']['subtotal_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'iva_usd')) {
                    $saleData['iva_usd'] = number_format((float) ($payload['totals']['iva_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'igtf_usd')) {
                    $saleData['igtf_usd'] = number_format((float) ($payload['totals']['igtf_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'total_usd')) {
                    $saleData['total_usd'] = number_format((float) ($payload['totals']['total_usd'] ?? 0), 2, '.', '');
                }
                if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                    $saleData['equipo_id'] = $equipoId;
                }
                if ($cashSessionId !== null && $cashSessionId > 0 && Schema::hasColumn('ventas', 'caja_sesion_id')) {
                    $saleData['caja_sesion_id'] = $cashSessionId;
                }
                $saleId = (int) DB::table('ventas')->insertGetId($saleData);
            } else {
                $saleId = $draftId;
                $saleUpdateQuery = DB::table('ventas')
                    ->where('id', '=', $saleId);
                if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                    $saleUpdateQuery->where('equipo_id', '=', $equipoId);
                }
                $saleUpdateData = [
                        'sucursal_id' => $payload['sucursal_id'],
                        'cliente_id' => $payload['cliente_id'],
                        'usuario_id' => $payload['usuario_id'],
                        'documento_numero' => $payload['documento_numero'],
                        'tipo_documento' => $payload['tipo_documento'],
                        'fecha' => $payload['fecha'],
                        'subtotal' => number_format($payload['totals']['subtotal'], 2, '.', ''),
                        'iva' => number_format($payload['totals']['iva'], 2, '.', ''),
                        'igtf' => number_format($payload['totals']['igtf'], 2, '.', ''),
                        'total' => number_format($payload['totals']['total'], 2, '.', ''),
                        'moneda' => $payload['moneda'],
                        'tasa_id' => $payload['tasa_id'],
                        'estado' => 'borrador',
                        'updated_at' => now(),
                    ];
                if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
                    $saleUpdateData['tasa_valor_aplicada'] = number_format((float) $payload['tasa_valor_aplicada'], 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'subtotal_usd')) {
                    $saleUpdateData['subtotal_usd'] = number_format((float) ($payload['totals']['subtotal_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'iva_usd')) {
                    $saleUpdateData['iva_usd'] = number_format((float) ($payload['totals']['iva_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'igtf_usd')) {
                    $saleUpdateData['igtf_usd'] = number_format((float) ($payload['totals']['igtf_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas', 'total_usd')) {
                    $saleUpdateData['total_usd'] = number_format((float) ($payload['totals']['total_usd'] ?? 0), 2, '.', '');
                }
                if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                    $saleUpdateData['equipo_id'] = $equipoId;
                }
                if ($cashSessionId !== null && $cashSessionId > 0 && Schema::hasColumn('ventas', 'caja_sesion_id')) {
                    $saleUpdateData['caja_sesion_id'] = $cashSessionId;
                }
                $saleUpdateQuery->update($saleUpdateData);
                DB::table('ventas_detalle')->where('venta_id', '=', $saleId)->delete();
                DB::table('pagos')->where('venta_id', '=', $saleId)->delete();
            }

            $rows = collect($payload['items'])->map(function (array $item) use ($saleId): array {
                $row = [
                    'venta_id' => $saleId,
                    'producto_id' => $item['tipo_linea'] === 'producto' ? $item['item_id'] : null,
                    'servicio_id' => $item['tipo_linea'] === 'servicio' ? $item['item_id'] : null,
                    'sku' => $item['sku'],
                    'descripcion' => $item['descripcion'],
                    'cantidad' => number_format($item['cantidad'], 4, '.', ''),
                    'precio_unitario' => number_format($item['precio_unitario'], 4, '.', ''),
                    'descuento' => number_format($item['descuento'], 2, '.', ''),
                    'impuesto_id' => $item['impuesto_id'],
                    'total' => number_format($item['total'], 2, '.', ''),
                    'created_at' => now(),
                ];
                if (Schema::hasColumn('ventas_detalle', 'precio_unitario_base')) {
                    $row['precio_unitario_base'] = number_format((float) ($item['precio_unitario_base'] ?? 0), 4, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'moneda_base')) {
                    $row['moneda_base'] = $this->normalizeCurrency((string) ($item['base_currency'] ?? 'VES'));
                }
                if (Schema::hasColumn('ventas_detalle', 'precio_unitario_usd')) {
                    $row['precio_unitario_usd'] = number_format((float) ($item['precio_unitario_usd'] ?? 0), 4, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'descuento_usd')) {
                    $row['descuento_usd'] = number_format((float) ($item['descuento_usd'] ?? 0), 2, '.', '');
                }
                if (Schema::hasColumn('ventas_detalle', 'total_usd')) {
                    $row['total_usd'] = number_format((float) ($item['total_usd'] ?? 0), 2, '.', '');
                }

                return $row;
            })->values()->all();
            DB::table('ventas_detalle')->insert($rows);

            $paymentRows = collect($movements['rows'])->map(function (array $payment) use (
                $saleId,
                $payload,
                $biopagoTransactions,
                $hasPagoTipoMovimiento,
                $hasPagoBiopagoTx,
                $hasPagoTasaValor
            ): array {
                $row = [
                    'venta_id' => $saleId,
                    'metodo_pago_id' => $payment['metodo_pago_id'],
                    'monto' => number_format($payment['monto'], 2, '.', ''),
                    'moneda' => $payment['moneda'],
                    'tasa_id' => $payment['tasa_id'],
                    'referencia' => $payment['referencia'],
                    'autorizado_por' => $payload['usuario_id'] > 0 ? $payload['usuario_id'] : null,
                    'autorizado' => 1,
                    'fecha' => $payload['fecha'],
                ];

                if ($hasPagoTipoMovimiento) {
                    $row['tipo_movimiento'] = $payment['tipo_movimiento'];
                }
                if ($hasPagoTasaValor) {
                    $row['tasa_valor_aplicada'] = isset($payment['tasa_valor_aplicada'])
                        ? number_format((float) $payment['tasa_valor_aplicada'], 2, '.', '')
                        : null;
                }
                if ($hasPagoBiopagoTx) {
                    $row['biopago_transaccion_id'] = $biopagoTransactions[$payment['row_uid']]['id'] ?? null;
                }

                return $row;
            })->values()->all();
            if ($paymentRows !== []) {
                DB::table('pagos')->insert($paymentRows);
            }
            $this->linkBiopagoTransactionsToSale($saleId, $biopagoTransactions);

            $finalizeUpdateQuery = DB::table('ventas')
                ->where('id', '=', $saleId);
            if ($equipoId !== null && Schema::hasColumn('ventas', 'equipo_id')) {
                $finalizeUpdateQuery->where('equipo_id', '=', $equipoId);
            }
            $finalizeUpdateQuery->update([
                    'estado' => 'emitida',
                    'updated_at' => now(),
                ]);

            $creditSummary = null;
            if ($paymentMode === self::PAYMENT_MODE_CREDIT) {
                $usdRate = round((float) ($payload['tasa_valor_aplicada'] ?? 0), 2);
                if ($usdRate <= 0) {
                    throw ValidationException::withMessages([
                        'tasa_id' => 'No existe una tasa USD/VES valida para registrar la venta a credito.',
                    ]);
                }

                $saleTotalVes = round((float) ($payload['totals']['total'] ?? 0), 2);
                $paidVes = round((float) ($movements['total_paid'] ?? 0), 2);
                $totalUsd = round($saleTotalVes / $usdRate, 2);
                $paidUsd = round($paidVes / $usdRate, 2);
                $saldoUsd = round(max(0, $totalUsd - $paidUsd), 2);
                if ($saldoUsd <= 0.009) {
                    throw ValidationException::withMessages([
                        'modo_cobro' => 'La venta quedo completamente pagada. Usa modo contado en lugar de credito.',
                    ]);
                }

                DB::table('ventas_credito')->updateOrInsert(
                    ['venta_id' => $saleId],
                    [
                        'sucursal_id' => (int) $payload['sucursal_id'],
                        'cliente_id' => (int) $payload['cliente_id'],
                        'moneda_deuda' => 'USD',
                        'total_usd' => number_format($totalUsd, 2, '.', ''),
                        'abono_inicial_usd' => number_format($paidUsd, 2, '.', ''),
                        'abonado_usd' => number_format($paidUsd, 2, '.', ''),
                        'saldo_usd' => number_format($saldoUsd, 2, '.', ''),
                        'tasa_emision_id' => (int) ($payload['tasa_id'] ?? 0) > 0 ? (int) $payload['tasa_id'] : null,
                        'tasa_emision_usd_ves' => number_format($usdRate, 2, '.', ''),
                        'estado' => self::CREDIT_STATE_OPEN,
                        'emitida_en' => $payload['fecha'],
                        'pagada_en' => null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                if ($payments !== []) {
                    $creditId = (int) DB::table('ventas_credito')
                        ->where('venta_id', '=', $saleId)
                        ->value('id');
                    if ($creditId > 0) {
                        foreach ($payments as $payment) {
                            $amountVes = round((float) ($payment['monto_convertido'] ?? 0), 2);
                            DB::table('ventas_credito_abonos')->insert([
                                'venta_credito_id' => $creditId,
                                'venta_id' => $saleId,
                                'sucursal_id' => (int) $payload['sucursal_id'],
                                'equipo_id' => $equipoId,
                                'caja_sesion_id' => $cashSessionId !== null && $cashSessionId > 0 ? $cashSessionId : null,
                                'usuario_id' => $payload['usuario_id'] > 0 ? (int) $payload['usuario_id'] : null,
                                'metodo_pago_id' => (int) ($payment['metodo_pago_id'] ?? 0),
                                'monto' => number_format((float) ($payment['monto'] ?? 0), 2, '.', ''),
                                'moneda' => $this->normalizeCurrency((string) ($payment['moneda'] ?? 'VES')),
                                'tasa_id' => isset($payment['tasa_id']) && $payment['tasa_id'] !== null ? (int) $payment['tasa_id'] : null,
                                'tasa_valor_aplicada' => isset($payment['tasa_valor_aplicada'])
                                    ? number_format((float) $payment['tasa_valor_aplicada'], 2, '.', '')
                                    : null,
                                'monto_ves' => number_format($amountVes, 2, '.', ''),
                                'monto_usd_equivalente' => number_format(round($amountVes / $usdRate, 2), 2, '.', ''),
                                'referencia' => $payment['referencia'] ?? null,
                                'fecha' => $payload['fecha'],
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }

                $creditSummary = [
                    'total_usd' => number_format($totalUsd, 2, '.', ''),
                    'abono_inicial_usd' => number_format($paidUsd, 2, '.', ''),
                    'saldo_usd' => number_format($saldoUsd, 2, '.', ''),
                    'tasa_emision_usd_ves' => number_format($usdRate, 2, '.', ''),
                    'estado' => self::CREDIT_STATE_OPEN,
                    'estado_label' => $this->creditStateLabel(self::CREDIT_STATE_OPEN),
                ];
            }

            if ($scopeToken !== null && Schema::hasTable('stock_reservas')) {
                $this->syncStockReservationsRows(
                    $scopeToken,
                    $reservationMap,
                    $draftId !== null ? $saleId : null,
                    $request->user() ? (int) $request->user()->id : null,
                    $request->user() && isset($request->user()->sucursal_id) ? (int) $request->user()->sucursal_id : null,
                    $draftId !== null ? 'draft' : 'pos_live',
                    $equipoId
                );
                $this->consumePhysicalStockForSale(
                    $reservationMap,
                    isset($payload['sucursal_id']) ? (int) $payload['sucursal_id'] : null
                );
                $this->consumeSaleReservations($draftId !== null ? $saleId : null, $scopeToken, array_keys($reservationMap));
            }
            if ($draftId !== null) {
                $this->releaseDraftLock($saleId, $scopeToken);
            }
            if ($webCartId !== null && $webCartId > 0) {
                $consume = $this->tiendaOnlineCartService->consumeCartForSale(
                    $webCartId,
                    (int) $payload['sucursal_id'],
                    (int) $equipoId,
                    $saleId
                );
                if (
                    !($consume['ok'] ?? false)
                    && $fallbackWebCartId !== null
                    && $fallbackWebCartId > 0
                    && $fallbackWebCartId !== $webCartId
                ) {
                    $consume = $this->tiendaOnlineCartService->consumeCartForSale(
                        $fallbackWebCartId,
                        (int) $payload['sucursal_id'],
                        (int) $equipoId,
                        $saleId
                    );
                    if ($consume['ok'] ?? false) {
                        $webCartId = $fallbackWebCartId;
                    }
                }
                if (!($consume['ok'] ?? false)) {
                    DB::rollBack();

                    return response()->json([
                        'ok' => false,
                        'message' => $consume['message'] ?? 'No se pudo vincular el carrito web a la venta.',
                        'data' => [
                            'carrito_web_id' => $webCartId,
                        ],
                        'reset_required' => true,
                    ], (int) ($consume['status'] ?? 409));
                }
            }

            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        } catch (QueryException $exception) {
            DB::rollBack();
            $message = $this->databaseErrorMessage($exception, 'No se pudo finalizar la venta desde el panel POS.');
            if ($biopagoTransactions !== []) {
                $message = 'BioPago fue autorizado, pero la venta no pudo confirmarse localmente. ' . $message;
            }
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], 409);
        }

        $after = $this->snapshotVenta($saleId);
        if ($draftId === null) {
            $this->writeAudit($request, 'insert', $saleId, null, $after, 'Registro y emision de venta desde panel POS.');
        } else {
            $this->writeAudit($request, 'update', $saleId, $before, $after, 'Cobro y emision de venta desde borrador en panel POS.');
        }
        if (is_array($creditAuthorization)) {
            $this->consumeApprovalAuthorization($creditAuthorization);
            $this->writePosSecurityAudit(
                $request,
                'pos_credit_sale_authorized',
                'Venta a credito emitida en POS con autorizacion administrativa.',
                [
                    'sale_id' => $saleId,
                    'authorized_by_admin_user_id' => (int) ($creditAuthorization['authorized_by_admin_user_id'] ?? 0),
                    'authorization_source' => (string) ($creditAuthorization['authorization_source'] ?? 'unknown'),
                ]
            );
        }
        $cash = $this->registerCashSale(
            $request,
            (float) $payload['totals']['total'],
            $payload['moneda'],
            (int) ($movements['payment_count'] ?? 0),
            $movements
        );
        $printing = $this->dispatchSalePrinting($request, $saleId, false);

        return response()->json([
            'ok' => true,
            'message' => $paymentMode === self::PAYMENT_MODE_CREDIT
                ? ($draftId === null
                    ? 'Venta emitida a credito correctamente.'
                    : 'Borrador emitido a credito correctamente.')
                : ($draftId === null
                    ? 'Venta registrada, cobrada y emitida correctamente.'
                    : 'Borrador cobrado y emitido correctamente.'),
            'data' => [
                'id' => $saleId,
                'modo_cobro' => $paymentMode,
                'carrito_web_id' => $webCartId,
                'sale' => $after,
                'credito' => $creditSummary,
                'caja' => $cash,
                'totales' => [
                    'venta' => number_format((float) $payload['totals']['total'], 2, '.', ''),
                    'pagado' => number_format((float) ($movements['total_paid'] ?? 0), 2, '.', ''),
                    'cambio' => number_format((float) ($movements['change_due'] ?? 0), 2, '.', ''),
                ],
                'printing' => $printing,
            ],
        ], 201);
    }

    public function print(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }

        return $this->makePrintingJsonResponse($this->dispatchSalePrinting($request, $venta, true), 422);
    }

    public function browserPrint(Request $request, int $venta): View|JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }
        if (($equipoError = $this->ensureSaleEquipoAccess($request, $venta, true)) !== null) {
            return $equipoError;
        }

        return view('printing.thermal-ticket', [
            'document' => $this->thermalTicketPrintService->buildSaleDocument(
                $venta,
                $this->resolveCurrentPosEquipo($request)
            ),
            'autoprint' => $request->boolean('autoprint'),
            'embedded' => $request->boolean('embedded'),
        ]);
    }

    public function cashCloseBrowserPrint(Request $request, int $sesion): View|JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $sessionRow = $this->resolveAccessibleCashSession($request, $sesion);
        if ($sessionRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de caja solicitada no existe para este equipo.',
            ], 404);
        }

        return view('printing.thermal-cash-close', [
            'document' => $this->thermalTicketPrintService->buildCashCloseDocument(
                $this->resolveStoredOrLiveCashCloseSummary($request, $sessionRow) ?? [],
                $this->resolveCurrentPosEquipo($request)
            ),
            'autoprint' => $request->boolean('autoprint'),
            'embedded' => $request->boolean('embedded'),
        ]);
    }

    public function cashCloseReport(Request $request, int $sesion): Response|JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $sessionRow = $this->resolveAccessibleCashSession($request, $sesion);
        if ($sessionRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sesion de caja solicitada no existe para este equipo.',
            ], 404);
        }

        $summary = $this->resolveStoredOrLiveCashCloseSummary($request, $sessionRow) ?? [];
        $title = 'Reporte cierre caja ' . str_pad((string) max(1, $sesion), 6, '0', STR_PAD_LEFT);
        $format = trim(Str::lower((string) $request->query('format', 'pdf')));
        if (!in_array($format, ['pdf', 'excel'], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Formato de reporte no soportado. Solo se permite PDF o Excel.',
            ], 422);
        }

        if ($format === 'excel') {
            return $this->buildCashCloseExcelReportResponse($summary, $title, $request->boolean('download'));
        }

        return $this->buildCashClosePdfReportResponse($summary, $title, $request->boolean('download'));
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $validated = $request->validate([
            'rif' => ['required', 'string', 'max:20', Rule::unique('clientes', 'rif')],
            'razon_social' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion_fiscal' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', Rule::in(['final', 'empresa', 'gobierno'])],
            'limite_credito' => ['nullable', 'numeric', 'min:0'],
            'sucursal_id' => ['nullable', 'integer', Rule::exists('sucursales', 'id')],
            'activo' => ['nullable', 'boolean'],
        ], [
            'rif.required' => 'Debes indicar el RIF o documento fiscal.',
            'rif.unique' => 'Ese RIF ya esta registrado.',
            'razon_social.required' => 'Debes indicar el nombre o razon social.',
        ]);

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
            ? trim((string) $validated['tipo'])
            : 'final';
        $creditLimit = isset($validated['limite_credito']) && trim((string) $validated['limite_credito']) !== ''
            ? round((float) $validated['limite_credito'], 2)
            : 0.00;
        $branchId = isset($validated['sucursal_id']) && trim((string) $validated['sucursal_id']) !== ''
            ? (int) $validated['sucursal_id']
            : null;
        $active = !isset($validated['activo']) || (bool) $validated['activo'];

        try {
            $customerId = (int) DB::table('clientes')->insertGetId([
                'rif' => $rif,
                'razon_social' => $businessName,
                'email' => $email,
                'telefono' => $phone,
                'direccion_fiscal' => $address,
                'tipo' => $type,
                'limite_credito' => number_format($creditLimit, 2, '.', ''),
                'sucursal_id' => $branchId,
                'activo' => $active ? 1 : 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo registrar el cliente.'),
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Cliente registrado correctamente.',
            'data' => [
                'id' => $customerId,
                'rif' => $rif,
                'razon_social' => $businessName,
                'tipo' => $type,
                'activo' => $active,
                'email' => $email,
                'telefono' => $phone,
                'direccion_fiscal' => $address,
                'label' => $rif . ' | ' . $businessName,
            ],
        ], 201);
    }

    public function updateCustomer(Request $request, int $cliente): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $customerId = max(0, $cliente);
        if ($customerId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'Cliente invalido para actualizar.',
            ], 422);
        }

        $current = DB::table('clientes')
            ->where('id', '=', $customerId)
            ->select([
                'id',
                'rif',
                'razon_social',
                'email',
                'telefono',
                'direccion_fiscal',
                'tipo',
                'limite_credito',
                'sucursal_id',
                'activo',
            ])
            ->first();

        if (!$current) {
            return response()->json([
                'ok' => false,
                'message' => 'El cliente solicitado no existe.',
            ], 404);
        }

        $validated = $request->validate([
            'rif' => ['required', 'string', 'max:20', Rule::unique('clientes', 'rif')->ignore($customerId)],
            'razon_social' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion_fiscal' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', Rule::in(['final', 'empresa', 'gobierno'])],
            'limite_credito' => ['nullable', 'numeric', 'min:0'],
            'sucursal_id' => ['nullable', 'integer', Rule::exists('sucursales', 'id')],
            'activo' => ['nullable', 'boolean'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'rif.required' => 'Debes indicar el RIF o documento fiscal.',
            'rif.unique' => 'Ese RIF ya esta registrado.',
            'razon_social.required' => 'Debes indicar el nombre o razon social.',
        ]);

        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar la clave de administrador para editar clientes desde POS.',
            'pos_customer_edit_denied',
            'Intento fallido de edicion de cliente en POS por clave admin invalida.',
            [
                'cliente_id' => $customerId,
                'rif' => trim((string) ($validated['rif'] ?? '')),
            ],
            PosAdminApprovalService::ACTION_CUSTOMER_EDIT,
            [
                'customer_id' => $customerId,
            ],
            'customer_edit:' . $customerId
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }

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
            ? trim((string) $validated['tipo'])
            : trim((string) ($current->tipo ?? 'final'));
        if ($type === '') {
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

        try {
            DB::table('clientes')
                ->where('id', '=', $customerId)
                ->update([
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
                ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el cliente.'),
            ], 409);
        }

        $this->consumeApprovalAuthorization($authorization);

        return response()->json([
            'ok' => true,
            'message' => 'Cliente actualizado correctamente.',
            'data' => [
                'id' => $customerId,
                'rif' => $rif,
                'razon_social' => $businessName,
                'tipo' => $type,
                'activo' => $active,
                'email' => $email,
                'telefono' => $phone,
                'direccion_fiscal' => $address,
                'label' => $rif . ' | ' . $businessName,
            ],
        ]);
    }

    public function quickStoreProduct(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:60', Rule::unique('productos', 'sku')],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:300'],
            'precio_base' => ['required', 'numeric', 'gt:0'],
            'moneda' => ['required', 'string', Rule::in(self::QUICK_PRODUCT_SUPPORTED_CURRENCIES)],
            'unidad' => ['nullable', 'string', 'max:30'],
            'impuesto_id' => ['nullable', 'integer', Rule::exists('impuestos', 'id')],
            'categoria_id' => ['nullable', 'integer', Rule::exists('producto_categorias', 'id')],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'sku.required' => 'Debes indicar el SKU del producto.',
            'sku.unique' => 'Ya existe un producto con ese SKU.',
            'nombre.required' => 'Debes indicar el nombre del producto.',
            'precio_base.required' => 'Debes indicar el precio base.',
            'precio_base.gt' => 'El precio base debe ser mayor que cero.',
            'moneda.required' => 'Debes indicar la moneda.',
            'moneda.in' => 'La moneda seleccionada no esta permitida.',
        ]);

        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar la clave de administrador para crear productos desde POS.',
            'pos_quick_product_denied',
            'Intento fallido de creacion rapida de producto en POS por clave admin invalida.',
            [
                'sku' => trim((string) ($validated['sku'] ?? '')),
                'nombre' => trim((string) ($validated['nombre'] ?? '')),
            ],
            PosAdminApprovalService::ACTION_QUICK_PRODUCT,
            [
                'sku' => trim((string) ($validated['sku'] ?? '')),
                'nombre' => trim((string) ($validated['nombre'] ?? '')),
                'moneda' => strtoupper(trim((string) ($validated['moneda'] ?? 'VES'))),
                'precio_base' => number_format((float) ($validated['precio_base'] ?? 0), 2, '.', ''),
                'unidad' => trim((string) ($validated['unidad'] ?? '')),
                'impuesto_id' => isset($validated['impuesto_id']) ? (int) $validated['impuesto_id'] : null,
                'categoria_id' => isset($validated['categoria_id']) ? (int) $validated['categoria_id'] : null,
            ],
            'quick_product:' . trim((string) ($validated['sku'] ?? ''))
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }

        $sku = trim((string) $validated['sku']);
        $name = trim((string) $validated['nombre']);
        $description = isset($validated['descripcion']) && trim((string) $validated['descripcion']) !== ''
            ? trim((string) $validated['descripcion'])
            : null;
        $currency = strtoupper(trim((string) $validated['moneda']));
        $price = round((float) $validated['precio_base'], 2);
        $unitCode = ProductUnitCatalog::normalize(isset($validated['unidad']) ? (string) $validated['unidad'] : null)
            ?? ProductUnitCatalog::defaultCode();
        $taxId = isset($validated['impuesto_id']) && (int) $validated['impuesto_id'] > 0
            ? (int) $validated['impuesto_id']
            : null;
        $categoryId = isset($validated['categoria_id']) && (int) $validated['categoria_id'] > 0
            ? (int) $validated['categoria_id']
            : null;

        try {
            $productId = (int) DB::table('productos')->insertGetId([
                'sku' => $sku,
                'nombre' => $name,
                'descripcion' => $description,
                'imagen' => self::QUICK_PRODUCT_DEFAULT_IMAGE,
                'unidad' => $unitCode,
                'impuesto_id' => $taxId,
                'categoria_id' => $categoryId,
                'tipo_producto' => 'simple',
                'modo_composicion' => 'stock_propio',
                'moneda' => $currency,
                'costo_base' => $price,
                'margen_ganancia_pct' => 0,
                'redondear_precio' => 0,
                'redondeo_precision' => 0.01,
                'precio_base' => $price,
                'stock_min' => 0,
                'stock_max' => null,
                'activo' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo crear el producto rapido.'),
            ], 409);
        }

        $this->writePosSecurityAudit(
            $request,
            'pos_quick_product_authorized',
            'Producto creado rapido desde POS con autorizacion de administrador.',
            [
                'producto_id' => $productId,
                'sku' => $sku,
                'authorized_by_admin_user_id' => (int) ($authorization['authorized_by_admin_user_id'] ?? 0),
            ]
        );
        $this->consumeApprovalAuthorization($authorization);

        return response()->json([
            'ok' => true,
            'message' => 'Producto creado correctamente.',
            'data' => [
                'id' => $productId,
                'sku' => $sku,
                'nombre' => $name,
                'moneda' => $currency,
                'precio_base' => number_format($price, 2, '.', ''),
            ],
        ], 201);
    }

    public function quickUpsertStock(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $validated = $request->validate([
            'producto_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where(static function ($query): void {
                    $query
                        ->where('tipo_producto', '=', 'simple')
                        ->where('activo', '=', 1);
                }),
            ],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'almacen_id' => ['nullable', 'integer', Rule::exists('almacenes', 'id')->where(static fn ($query) => $query->where('activo', '=', 1))],
            'costo_promedio' => ['nullable', 'numeric', 'min:0'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'producto_id.required' => 'Debes seleccionar un producto.',
            'producto_id.exists' => 'El producto seleccionado no es valido para stock rapido.',
            'cantidad.required' => 'Debes indicar la cantidad a sumar.',
            'cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'almacen_id.exists' => 'El almacen seleccionado no esta disponible.',
        ]);

        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar la clave de administrador para modificar stock desde POS.',
            'pos_quick_stock_denied',
            'Intento fallido de ajuste rapido de stock en POS por clave admin invalida.',
            [
                'producto_id' => (int) ($validated['producto_id'] ?? 0),
                'cantidad' => round((float) ($validated['cantidad'] ?? 0), 4),
            ],
            PosAdminApprovalService::ACTION_QUICK_STOCK,
            [
                'producto_id' => (int) ($validated['producto_id'] ?? 0),
                'cantidad' => number_format((float) ($validated['cantidad'] ?? 0), 4, '.', ''),
                'almacen_id' => isset($validated['almacen_id']) ? (int) $validated['almacen_id'] : null,
                'costo_promedio' => isset($validated['costo_promedio']) && $validated['costo_promedio'] !== null
                    ? number_format((float) $validated['costo_promedio'], 4, '.', '')
                    : null,
            ],
            'quick_stock:' . (string) ((int) ($validated['producto_id'] ?? 0))
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }

        $user = $request->user();
        $branchId = $user && isset($user->sucursal_id) ? (int) $user->sucursal_id : null;
        $warehouseId = isset($validated['almacen_id']) && (int) $validated['almacen_id'] > 0
            ? (int) $validated['almacen_id']
            : $this->resolveDefaultActiveWarehouseId($branchId);
        if ($warehouseId === null || $warehouseId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No existe un almacen activo para aplicar el stock rapido.',
            ], 422);
        }

        $productId = (int) $validated['producto_id'];
        $qtyToAdd = round((float) $validated['cantidad'], 4);
        $explicitCost = isset($validated['costo_promedio']) && trim((string) $validated['costo_promedio']) !== ''
            ? round((float) $validated['costo_promedio'], 4)
            : null;

        $productRow = DB::table('productos')
            ->where('id', '=', $productId)
            ->first(['id', 'sku', 'nombre', 'costo_base']);
        if ($productRow === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El producto seleccionado no existe.',
            ], 404);
        }
        $productCostBase = round((float) ($productRow->costo_base ?? 0), 4);

        try {
            $result = DB::transaction(function () use ($warehouseId, $productId, $qtyToAdd, $explicitCost, $productCostBase): array {
                $row = DB::table('stock')
                    ->where('almacen_id', '=', $warehouseId)
                    ->where('producto_id', '=', $productId)
                    ->lockForUpdate()
                    ->first(['almacen_id', 'producto_id', 'cantidad', 'costo_promedio']);

                $previousQty = $row !== null ? round((float) ($row->cantidad ?? 0), 4) : 0.0;
                $previousCost = $row !== null ? round((float) ($row->costo_promedio ?? 0), 4) : 0.0;
                $nextQty = round($previousQty + $qtyToAdd, 4);
                $baseIncomingCost = $explicitCost !== null ? $explicitCost : ($productCostBase > 0 ? $productCostBase : $previousCost);
                if ($row !== null && $explicitCost !== null && $nextQty > 0) {
                    $weighted = (($previousQty * $previousCost) + ($qtyToAdd * $baseIncomingCost)) / $nextQty;
                    $nextCost = round(max(0.0, $weighted), 4);
                } elseif ($row !== null) {
                    $nextCost = round(max(0.0, $previousCost), 4);
                } else {
                    $nextCost = round(max(0.0, $baseIncomingCost), 4);
                }

                if ($row === null) {
                    DB::table('stock')->insert([
                        'almacen_id' => $warehouseId,
                        'producto_id' => $productId,
                        'cantidad' => $nextQty,
                        'costo_promedio' => $nextCost,
                        'actualizado_en' => now(),
                    ]);
                    $operation = 'insert';
                } else {
                    DB::table('stock')
                        ->where('almacen_id', '=', $warehouseId)
                        ->where('producto_id', '=', $productId)
                        ->update([
                            'cantidad' => $nextQty,
                            'costo_promedio' => $nextCost,
                            'actualizado_en' => now(),
                        ]);
                    $operation = 'update';
                }

                return [
                    'operation' => $operation,
                    'cantidad_anterior' => $previousQty,
                    'cantidad_sumada' => $qtyToAdd,
                    'cantidad_nueva' => $nextQty,
                    'costo_promedio_nuevo' => $nextCost,
                ];
            });
        } catch (QueryException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo actualizar el stock rapido.'),
            ], 409);
        }

        $warehouseRow = DB::table('almacenes as a')
            ->leftJoin('sucursales as su', 'su.id', '=', 'a.sucursal_id')
            ->where('a.id', '=', $warehouseId)
            ->first(['a.id', 'a.codigo', 'a.nombre', 'a.sucursal_id', 'su.codigo as sucursal_codigo']);

        $this->writePosSecurityAudit(
            $request,
            'pos_quick_stock_authorized',
            'Stock ajustado rapido desde POS con autorizacion de administrador.',
            [
                'producto_id' => $productId,
                'almacen_id' => $warehouseId,
                'cantidad_sumada' => $result['cantidad_sumada'] ?? null,
                'cantidad_nueva' => $result['cantidad_nueva'] ?? null,
                'authorized_by_admin_user_id' => (int) ($authorization['authorized_by_admin_user_id'] ?? 0),
            ]
        );
        $this->consumeApprovalAuthorization($authorization);

        return response()->json([
            'ok' => true,
            'message' => 'Stock actualizado correctamente.',
            'data' => [
                'producto_id' => $productId,
                'producto_sku' => trim((string) ($productRow->sku ?? '')),
                'producto_nombre' => trim((string) ($productRow->nombre ?? '')),
                'almacen_id' => $warehouseId,
                'almacen_codigo' => $warehouseRow !== null ? trim((string) ($warehouseRow->codigo ?? '')) : '',
                'almacen_nombre' => $warehouseRow !== null ? trim((string) ($warehouseRow->nombre ?? '')) : '',
                'sucursal_id' => $warehouseRow !== null ? (int) ($warehouseRow->sucursal_id ?? 0) : null,
                'sucursal_codigo' => $warehouseRow !== null ? trim((string) ($warehouseRow->sucursal_codigo ?? '')) : null,
                'operation' => (string) ($result['operation'] ?? 'update'),
                'cantidad_anterior' => number_format((float) ($result['cantidad_anterior'] ?? 0), 4, '.', ''),
                'cantidad_sumada' => number_format((float) ($result['cantidad_sumada'] ?? 0), 4, '.', ''),
                'cantidad_nueva' => number_format((float) ($result['cantidad_nueva'] ?? 0), 4, '.', ''),
                'costo_promedio_nuevo' => number_format((float) ($result['costo_promedio_nuevo'] ?? 0), 4, '.', ''),
            ],
        ]);
    }

    public function cashStatus(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $includeDetail = $request->boolean('detalle') || $request->boolean('detail');
        try {
            $state = $this->readCashState($request, $includeDetail);
        } catch (Throwable $exception) {
            logger()->error('POS caja: error resolviendo estado de caja.', [
                'detalle' => $includeDetail,
                'user_id' => $request->user() ? (int) $request->user()->id : null,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo cargar el estado de caja. Verifica la configuracion de caja del equipo.',
            ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE);
        }

        return response()->json([
            'ok' => true,
            'data' => $state,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function openCash(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->currentEquipoUsesCashRegister($request)) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo actual no usa caja registradora.',
                'data' => $this->readCashState($request),
            ], 409);
        }

        $cash = $this->readCashState($request);
        if ($cash['abierta'] ?? false) {
            return response()->json([
                'ok' => false,
                'message' => 'La caja ya se encuentra abierta.',
                'data' => $cash,
            ], 409);
        }

        $validated = $request->validate([
            'aperturas' => ['nullable', 'array'],
            'aperturas.*.metodo_pago_id' => ['required_with:aperturas', 'integer', 'min:1'],
            'aperturas.*.monto' => ['required_with:aperturas', 'numeric', 'min:0'],
            'monto_apertura' => ['nullable', 'numeric', 'min:0'],
            'monto_apertura_bs' => ['nullable', 'numeric', 'min:0'],
            'monto_apertura_usd' => ['nullable', 'numeric', 'min:0'],
            'monto_apertura_pago_movil' => ['nullable', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:180'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
            'approval_request_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $openingRows = $this->resolveCashOpeningRows($validated);
        if ($openingRows === [] && isset($validated['monto_apertura']) && trim((string) $validated['monto_apertura']) !== '') {
            $fallbackAmount = round((float) ($validated['monto_apertura'] ?? 0), 2);
            if ($fallbackAmount > 0) {
                $methods = $this->listCashOperationalMethods(true);
                $methodId = $this->resolveLegacyCashMethodId($methods, 'cash_ves');
                if ($methodId !== null) {
                    $method = collect($methods)->firstWhere('id', $methodId);
                    if (is_array($method)) {
                        $converted = $this->convertMethodAmountToVes($fallbackAmount, (string) ($method['moneda'] ?? 'VES'));
                        $openingRows[] = [
                            ...$this->buildCashMethodSnapshot($method),
                            'monto' => $fallbackAmount,
                            'monto_ves' => round((float) ($converted['amount_ves'] ?? 0), 2),
                            'tasa_ves' => $converted['rate_ves'],
                        ];
                    }
                }
            }
        }
        $openingSummary = $this->summarizeCashOpeningRows($openingRows);
        $openingBs = round((float) ($openingSummary['opening_bs'] ?? 0), 2);
        $openingUsd = round((float) ($openingSummary['opening_usd'] ?? 0), 2);
        $openingMobile = round((float) ($openingSummary['opening_non_drawer_ves'] ?? 0), 2);
        $usdToVes = isset($openingSummary['opening_usd_rate_ves']) && $openingSummary['opening_usd_rate_ves'] !== null
            ? round((float) $openingSummary['opening_usd_rate_ves'], 2)
            : null;
        $openingUsdVes = round((float) ($openingSummary['opening_usd_ves'] ?? 0), 2);
        $openingTotalVes = round((float) ($openingSummary['total_ves'] ?? 0), 2);
        $cashOpenApprovalPayload = [
            'equipo_id' => $this->resolveCurrentPosEquipoId($request),
            'opening_bs' => number_format($openingBs, 2, '.', ''),
            'opening_usd' => number_format($openingUsd, 2, '.', ''),
            'opening_mobile' => number_format($openingMobile, 2, '.', ''),
            'opening_total_ves' => number_format($openingTotalVes, 2, '.', ''),
            'observaciones' => isset($validated['observaciones']) ? trim((string) $validated['observaciones']) : null,
            'rows' => collect($openingRows)->map(static function (array $row): array {
                return [
                    'metodo_pago_id' => (int) ($row['metodo_pago_id'] ?? 0),
                    'monto' => number_format((float) ($row['monto'] ?? 0), 2, '.', ''),
                    'monto_ves' => number_format((float) ($row['monto_ves'] ?? 0), 2, '.', ''),
                    'moneda' => trim((string) ($row['moneda'] ?? 'VES')),
                ];
            })->values()->all(),
        ];
        $authorization = $this->authorizePosPrivilegedMutation(
            $request,
            isset($validated['admin_password']) ? (string) $validated['admin_password'] : '',
            'Debes ingresar una clave admin o solicitar aprobacion para abrir la caja.',
            'pos_cash_open_denied',
            'Intento fallido de apertura de caja POS sin autorizacion valida.',
            [
                'equipo_id' => $cashOpenApprovalPayload['equipo_id'],
                'opening_total_ves' => $cashOpenApprovalPayload['opening_total_ves'],
            ],
            PosAdminApprovalService::ACTION_CASH_OPEN,
            $cashOpenApprovalPayload,
            'cash_open:' . (string) ($cashOpenApprovalPayload['equipo_id'] ?? '0')
        );
        if ($authorization instanceof JsonResponse) {
            return $authorization;
        }

        $user = $request->user();
        $equipo = $this->readPosEquipoFromRequest($request);
        $branchId = $this->resolveCurrentPosBranchId($request, $equipo, $user);
        if ($this->supportsPersistentCashSessions()) {
            $equipoId = $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
            if ($equipoId === null || $equipoId <= 0) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudo resolver el equipo POS para abrir caja.',
                ], 428);
            }

            try {
                $sessionId = DB::transaction(function () use ($request, $user, $equipoId, $branchId, $openingBs, $openingUsd, $openingMobile, $usdToVes, $openingUsdVes, $openingTotalVes, $validated, $openingRows): int {
                    $sessionId = (int) DB::table('pos_caja_sesiones')->insertGetId([
                        'sucursal_id' => $branchId,
                        'equipo_id' => $equipoId,
                        'usuario_apertura_id' => $user ? (int) $user->id : null,
                        'usuario_cierre_id' => null,
                        'estado' => 'abierta',
                        'abierta_en' => now(),
                        'cerrada_en' => null,
                        'monto_apertura_bs' => number_format($openingBs, 2, '.', ''),
                        'monto_apertura_usd' => number_format($openingUsd, 2, '.', ''),
                        'monto_apertura_pago_movil' => number_format($openingMobile, 2, '.', ''),
                        'monto_apertura_usd_tasa_ves' => $usdToVes !== null && $usdToVes > 0 ? number_format((float) $usdToVes, 2, '.', '') : null,
                        'monto_apertura_usd_ves' => number_format($openingUsdVes, 2, '.', ''),
                        'monto_apertura_total_ves' => number_format($openingTotalVes, 2, '.', ''),
                        'ventas_emitidas' => 0,
                        'pagos_registrados' => 0,
                        'monto_vendido_ves' => number_format(0, 2, '.', ''),
                        'monto_cierre_declarado_ves' => null,
                        'monto_teorico_ves' => null,
                        'diferencia_ves' => null,
                        'moneda' => 'VES',
                        'observaciones_apertura' => isset($validated['observaciones']) ? trim((string) $validated['observaciones']) : null,
                        'observaciones_cierre' => null,
                        'meta_json' => json_encode([
                            'source' => 'ventas.panel',
                            'host' => $request->getHost(),
                            'apertura_detalles' => $openingRows,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($sessionId > 0) {
                        $this->persistCashSessionOpeningDetails($sessionId, $openingRows);
                    }

                    return $sessionId;
                });
            } catch (QueryException $exception) {
                return response()->json([
                    'ok' => false,
                    'message' => $this->databaseErrorMessage($exception, 'No se pudo abrir la caja en base de datos.'),
                ], 409);
            }

            if ($sessionId > 0) {
                $request->session()->put(self::POS_CASH_SESSION_KEY, [
                    'abierta' => true,
                    'sesion_id' => $sessionId,
                    'equipo_id' => $equipoId,
                    'abierta_en' => now()->format('Y-m-d H:i:s'),
                ]);
            }
        } else {
            $opened = [
                'abierta' => true,
                'usuario_id' => $user ? (int) $user->id : null,
                'usuario_nombre' => $user ? trim((string) ($user->name ?? $user->username ?? $user->email ?? '')) : null,
                'sucursal_id' => $branchId,
                'equipo_id' => $equipo !== null ? (int) ($equipo['id'] ?? 0) : null,
                'equipo_codigo' => $equipo !== null ? trim((string) ($equipo['codigo'] ?? '')) : null,
                'abierta_en' => now()->format('Y-m-d H:i:s'),
                'monto_apertura' => $openingTotalVes,
                'monto_apertura_bs' => $openingBs,
                'monto_apertura_usd' => $openingUsd,
                'monto_apertura_pago_movil' => $openingMobile,
                'monto_apertura_usd_tasa_ves' => $usdToVes !== null && $usdToVes > 0 ? round($usdToVes, 2) : null,
                'monto_apertura_usd_ves' => $openingUsdVes,
                'apertura_detalles' => $openingSummary['details'] ?? [],
                'moneda' => 'VES',
                'ventas_emitidas' => 0,
                'pagos_registrados' => 0,
                'monto_vendido' => 0.0,
                'observaciones_apertura' => isset($validated['observaciones']) ? trim((string) $validated['observaciones']) : null,
                'cerrada_en' => null,
                'observaciones_cierre' => null,
            ];

            $request->session()->put(self::POS_CASH_SESSION_KEY, $opened);
        }

        $this->consumeApprovalAuthorization($authorization);

        return response()->json([
            'ok' => true,
            'message' => 'Caja abierta correctamente.',
            'data' => $this->readCashState($request),
        ]);
    }

    public function closeCash(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        if (!$this->currentEquipoUsesCashRegister($request)) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo actual no usa caja registradora.',
                'data' => $this->readCashState($request),
            ], 409);
        }

        $cash = $this->readCashState($request);
        if (!($cash['abierta'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'No hay una caja abierta para cerrar.',
            ], 409);
        }

        $validated = $request->validate([
            'cierres' => ['nullable', 'array'],
            'cierres.*.metodo_pago_id' => ['required_with:cierres', 'integer', 'min:1'],
            'cierres.*.monto' => ['required_with:cierres', 'numeric', 'min:0'],
            'imprimir_ticket' => ['nullable', 'boolean'],
            'reporte_modo' => ['nullable', 'string', Rule::in([
                'none',
                'pdf_view',
                'pdf_download',
                'excel_download',
                'view',
                'download',
                'view_and_download',
                'pdf',
            ])],
            'monto_cierre_bs' => ['nullable', 'numeric', 'min:0'],
            'monto_cierre_usd' => ['nullable', 'numeric', 'min:0'],
            'monto_cierre_pago_movil' => ['nullable', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:180'],
        ]);

        $closeSummary = null;

        if ($this->supportsPersistentCashSessions()) {
            $openedSession = $this->findOpenCashSession($request);
            if ($openedSession !== null) {
                $summary = $this->applyCashCloseDeclarations(
                    $this->buildCashCloseSummary($request, $openedSession),
                    $validated
                );
                $declaredTotal = round((float) ($summary['totales']['declarado_total_ves'] ?? 0), 2);
                $theoretical = round((float) ($summary['totales']['teorico_arqueo_total_ves'] ?? 0), 2);
                $difference = round((float) ($summary['totales']['diferencia_total_ves'] ?? 0), 2);
                $observation = isset($validated['observaciones']) && trim((string) $validated['observaciones']) !== ''
                    ? trim((string) $validated['observaciones'])
                    : null;

                if (abs($difference) > 0.009 && $observation === null) {
                    throw ValidationException::withMessages([
                        'observaciones' => 'Debes indicar una observacion cuando el cierre tenga diferencia.',
                    ]);
                }

                $summary['estado'] = 'cerrada';
                $summary['cerrada_en'] = now()->format('Y-m-d H:i:s');
                $summary['observaciones_cierre'] = $observation;
                $summary['equipo_id'] = $openedSession->equipo_id !== null ? (int) $openedSession->equipo_id : null;
                $summary['equipo_codigo'] = $this->resolveCashEquipoCode((int) ($openedSession->equipo_id ?? 0));
                $summary['equipo_label'] = $this->resolveCashEquipoLabel((int) ($openedSession->equipo_id ?? 0));
                $summary['sucursal_id'] = $openedSession->sucursal_id !== null ? (int) $openedSession->sucursal_id : null;
                $summary['sucursal_label'] = $this->resolveCashBranchLabel($openedSession->sucursal_id !== null ? (int) $openedSession->sucursal_id : null);
                $summary['usuario_apertura_id'] = $openedSession->usuario_apertura_id !== null ? (int) $openedSession->usuario_apertura_id : null;
                $summary['usuario_apertura_nombre'] = $this->resolveCashUserDisplayName($openedSession->usuario_apertura_id !== null ? (int) $openedSession->usuario_apertura_id : null);
                $summary['usuario_cierre_id'] = $request->user() ? (int) $request->user()->id : null;
                $summary['usuario_cierre_nombre'] = $this->resolveCashUserDisplayName($request->user() ? (int) $request->user()->id : null);
                $summary['totales']['declarado_total_ves'] = $declaredTotal;
                $summary['totales']['declarado_total_ves_label'] = number_format($declaredTotal, 2, ',', '.');
                $summary['totales']['diferencia_total_ves'] = $difference;
                $summary['totales']['diferencia_total_ves_label'] = number_format($difference, 2, ',', '.');
                $legacyClose = $this->summarizeCashCloseLegacyAmounts($summary['metodos'] ?? []);
                $closeUsdRateValue = isset($summary['tasa_cierre_usd_ves']) && $summary['tasa_cierre_usd_ves'] !== null
                    ? round((float) $summary['tasa_cierre_usd_ves'], 2)
                    : null;

                try {
                    DB::transaction(function () use ($request, $openedSession, $summary, $observation, $declaredTotal, $theoretical, $difference, $legacyClose, $closeUsdRateValue): void {
                        $this->persistCashCloseSessionDetails((int) ($openedSession->id ?? 0), $summary['metodos'] ?? []);

                        $updateData = [
                            'estado' => 'cerrada',
                            'cerrada_en' => now(),
                            'usuario_cierre_id' => $request->user() ? (int) $request->user()->id : null,
                            'observaciones_cierre' => $observation,
                            'monto_cierre_declarado_ves' => number_format($declaredTotal, 2, '.', ''),
                            'monto_teorico_ves' => number_format($theoretical, 2, '.', ''),
                            'diferencia_ves' => number_format($difference, 2, '.', ''),
                            'updated_at' => now(),
                        ];
                        if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_bs')) {
                            $updateData['monto_cierre_bs'] = number_format((float) ($legacyClose['declared_bs'] ?? 0), 2, '.', '');
                        }
                        if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd')) {
                            $updateData['monto_cierre_usd'] = number_format((float) ($legacyClose['declared_usd'] ?? 0), 2, '.', '');
                        }
                        if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_pago_movil')) {
                            $updateData['monto_cierre_pago_movil'] = number_format((float) ($legacyClose['declared_non_drawer_ves'] ?? 0), 2, '.', '');
                        }
                        if (Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd_tasa_ves')) {
                            $updateData['monto_cierre_usd_tasa_ves'] = $closeUsdRateValue !== null && $closeUsdRateValue > 0
                                ? number_format($closeUsdRateValue, 2, '.', '')
                                : null;
                        }
                        if (Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')) {
                            $updateData['resumen_cierre_json'] = json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        }

                        DB::table('pos_caja_sesiones')
                            ->where('id', '=', (int) $openedSession->id)
                            ->where('estado', '=', 'abierta')
                            ->update($updateData);
                    });
                } catch (QueryException $exception) {
                    return response()->json([
                        'ok' => false,
                        'message' => $this->databaseErrorMessage($exception, 'No se pudo cerrar la caja en base de datos.'),
                    ], 409);
                }

                $closeSummary = $summary;
            }
        }

        $request->session()->put(self::POS_CASH_SESSION_KEY, [
            'abierta' => false,
            'cerrada_en' => now()->format('Y-m-d H:i:s'),
            'observaciones_cierre' => isset($validated['observaciones']) && trim((string) $validated['observaciones']) !== ''
                ? trim((string) $validated['observaciones'])
                : null,
        ]);

        $equipo = $this->resolveCurrentPosEquipo($request);
        $shouldPrintTicket = array_key_exists('imprimir_ticket', $validated)
            ? (bool) ($validated['imprimir_ticket'] ?? false)
            : (bool) ($equipo['cash_close_auto_print'] ?? false);
        $reportMode = $this->normalizeCashCloseReportMode($validated['reporte_modo'] ?? ($equipo['cash_close_report_mode'] ?? 'none'));
        $outputs = $closeSummary !== null
            ? $this->buildCashCloseOutputs($request, $closeSummary, $equipo, $shouldPrintTicket, $reportMode)
            : ['printing' => null, 'report' => null];

        return response()->json([
            'ok' => true,
            'message' => 'Caja cerrada correctamente.',
            'data' => array_merge(
                $this->readCashState($request, true),
                ['outputs' => $outputs]
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'venta_id' => ['nullable', 'integer', 'min:1'],
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')],
            'documento_numero' => ['required', 'string', 'max:60'],
            'tipo_documento' => ['required', 'string', Rule::in(self::DOCUMENT_TYPES)],
            'fecha' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'moneda' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'tasa_id' => ['nullable', 'integer', Rule::exists('tasas_cambio', 'id')],
            'igtf' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tipo_linea' => ['required', 'string', Rule::in(self::LINE_TYPES)],
            'items.*.item_id' => ['required', 'integer', 'min:0'],
            'items.*.descripcion' => ['nullable', 'string', 'max:255'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.base_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.base_currency' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'items.*.precio_unitario' => ['nullable', 'numeric', 'min:0'],
            'items.*.descuento' => ['nullable', 'numeric', 'min:0'],
            'items.*.impuesto_id' => ['nullable', 'integer', Rule::exists('impuestos', 'id')],
        ], [
            'venta_id.integer' => 'El borrador seleccionado no es valido.',
            'sucursal_id.required' => 'Debes seleccionar una sucursal.',
            'cliente_id.required' => 'Debes seleccionar un cliente.',
            'cliente_id.exists' => 'El cliente seleccionado no existe.',
            'documento_numero.required' => 'Debes indicar el numero de documento.',
            'tipo_documento.in' => 'El tipo de documento no es valido.',
            'fecha.date_format' => 'La fecha tiene formato invalido.',
            'moneda.required' => 'Debes seleccionar la moneda.',
            'tasa_id.exists' => 'La tasa seleccionada no existe.',
            'items.required' => 'Debes agregar al menos una linea en la venta.',
            'items.min' => 'Debes agregar al menos una linea en la venta.',
        ]);

        $currency = $this->normalizeCurrency($validated['moneda'] ?? 'VES');
        if ($currency !== 'VES') {
            throw ValidationException::withMessages([
                'moneda' => 'Las ventas en el panel POS se registran unicamente en VES.',
            ]);
        }
        $appliedRate = $this->resolveAppliedSaleRate(
            isset($validated['tasa_id']) && trim((string) $validated['tasa_id']) !== ''
                ? (int) $validated['tasa_id']
                : null
        );
        $rateId = (int) $appliedRate['id'];
        $currency = 'VES';
        $scopeToken = $this->resolveReservationScopeToken($request);
        $draftId = isset($validated['venta_id']) && trim((string) $validated['venta_id']) !== ''
            ? (int) $validated['venta_id']
            : null;

        $items = $this->normalizeItems($validated['items'] ?? [], $currency, $scopeToken, $draftId);
        $igtf = isset($validated['igtf']) && trim((string) $validated['igtf']) !== ''
            ? round((float) $validated['igtf'], 2)
            : 0.00;
        $totals = $this->computeTotals($items, $igtf);
        if ($igtf > 0) {
            $igtfUsd = $this->convertAmountBetweenCurrencies($igtf, $currency, 'USD');
            $totals['igtf_usd'] = round((float) ($igtfUsd ?? 0), 2);
            $totals['total_usd'] = round(
                (float) ($totals['subtotal_usd'] ?? 0)
                + (float) ($totals['iva_usd'] ?? 0)
                + (float) ($totals['igtf_usd'] ?? 0),
                2
            );
        }
        $saleDate = isset($validated['fecha']) && trim((string) $validated['fecha']) !== ''
            ? date('Y-m-d H:i:s', strtotime((string) $validated['fecha']))
            : now()->format('Y-m-d H:i:s');

        return [
            'sucursal_id' => (int) $validated['sucursal_id'],
            'cliente_id' => (int) $validated['cliente_id'],
            'usuario_id' => $request->user() ? (int) $request->user()->id : 0,
            'documento_numero' => trim((string) $validated['documento_numero']),
            'tipo_documento' => trim((string) $validated['tipo_documento']),
            'fecha' => $saleDate,
            'moneda' => $currency,
            'tasa_id' => $rateId,
            'tasa_valor_aplicada' => round((float) $appliedRate['value'], 2),
            'items' => $items,
            'totals' => $totals,
            'reserva_scope_token' => $scopeToken,
            'draft_id' => $draftId,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizePayments(Request $request, float $saleTotal, string $saleCurrency): array
    {
        $validated = $request->validate([
            'pagos' => ['required', 'array', 'min:1'],
            'pagos.*.metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')],
            'pagos.*.monto' => ['required', 'numeric', 'gt:0'],
            'pagos.*.moneda' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'pagos.*.tasa_id' => ['nullable', 'integer', Rule::exists('tasas_cambio', 'id')],
            'pagos.*.referencia' => ['nullable', 'string', 'max:120'],
        ], [
            'pagos.required' => 'Debes registrar al menos un pago.',
            'pagos.min' => 'Debes registrar al menos un pago.',
        ]);

        $methodMap = DB::table('metodos_pago')
            ->where('activo', '=', 1)
            ->pluck('moneda', 'id')
            ->map(fn ($currency): string => $this->normalizeCurrency((string) $currency))
            ->all();

        $normalized = [];
        $totalInSaleCurrency = 0.0;

        foreach ($validated['pagos'] as $index => $row) {
            $methodId = (int) ($row['metodo_pago_id'] ?? 0);
            if (!isset($methodMap[$methodId])) {
                throw ValidationException::withMessages([
                    "pagos.{$index}.metodo_pago_id" => 'Uno de los metodos de pago no existe o esta inactivo.',
                ]);
            }

            $amount = round((float) ($row['monto'] ?? 0), 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    "pagos.{$index}.monto" => 'El monto del pago debe ser mayor a cero.',
                ]);
            }

            $currency = isset($row['moneda']) && trim((string) $row['moneda']) !== ''
                ? $this->normalizeCurrency((string) $row['moneda'])
                : $methodMap[$methodId];
            $rateId = isset($row['tasa_id']) && trim((string) $row['tasa_id']) !== ''
                ? (int) $row['tasa_id']
                : null;

            $converted = $amount;
            if ($currency !== $saleCurrency) {
                $rate = $this->resolveRateBetweenCurrencies($currency, $saleCurrency);
                if ($rateId !== null) {
                    $byRateId = $this->resolveRateBetweenFromId($rateId, $currency, $saleCurrency);
                    if ($byRateId !== null) {
                        $rate = $byRateId;
                    }
                }
                if ($rate === null || $rate <= 0) {
                    throw ValidationException::withMessages([
                        "pagos.{$index}.tasa_id" => "No existe una tasa valida para convertir {$currency} a {$saleCurrency}.",
                    ]);
                }
                $converted = round($amount * $rate, 2);
            }

            $reference = isset($row['referencia']) && trim((string) $row['referencia']) !== ''
                ? trim((string) $row['referencia'])
                : null;

            $normalized[] = [
                'metodo_pago_id' => $methodId,
                'monto' => $amount,
                'moneda' => $currency,
                'tasa_id' => $rateId,
                'referencia' => $reference,
                'monto_convertido' => $converted,
            ];

            $totalInSaleCurrency += $converted;
        }

        $pendingAmount = round(round($saleTotal, 2) - round($totalInSaleCurrency, 2), 2);
        if ($pendingAmount > 0.009) {
            throw ValidationException::withMessages([
                'pagos' => 'El total pagado es insuficiente para completar la venta.',
            ]);
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeSaleMovementsByMode(
        Request $request,
        float $saleTotal,
        string $saleCurrency,
        string $paymentMode
    ): array {
        $mode = Str::lower(trim((string) $paymentMode));
        $rawPayments = $request->input('pagos');
        $hasPayments = is_array($rawPayments) && $rawPayments !== [];
        $rawChanges = $request->input('cambios');
        $hasChanges = is_array($rawChanges) && $rawChanges !== [];

        if ($mode === self::PAYMENT_MODE_CREDIT) {
            if ($hasChanges) {
                throw ValidationException::withMessages([
                    'cambios' => 'Las ventas a credito no admiten cambio.',
                ]);
            }
            if (!$hasPayments) {
                return $this->emptySaleMovements();
            }

            return $this->normalizeCreditSaleMovements($request, $saleCurrency);
        }

        return $this->normalizeSaleMovements($request, $saleTotal, $saleCurrency);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeCreditSaleMovements(Request $request, string $saleCurrency): array
    {
        $validated = $request->validate([
            'pagos' => ['required', 'array', 'min:1'],
            'pagos.*.metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')],
            'pagos.*.monto' => ['required', 'numeric', 'gt:0'],
            'pagos.*.moneda' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'pagos.*.tasa_id' => ['nullable', 'integer', Rule::exists('tasas_cambio', 'id')],
            'pagos.*.referencia' => ['nullable', 'string', 'max:120'],
        ], [
            'pagos.required' => 'Debes registrar al menos un pago.',
            'pagos.min' => 'Debes registrar al menos un pago.',
        ]);

        $methodMap = $this->loadPaymentMethodMap();
        $payments = $this->normalizeMovementRows(
            $validated['pagos'],
            'pagos',
            self::MOVEMENT_PAYMENT,
            $saleCurrency,
            $methodMap
        );

        $totalPaid = round(collect($payments)->sum('monto_convertido'), 2);
        if ($totalPaid <= 0) {
            throw ValidationException::withMessages([
                'pagos' => 'El abono inicial debe ser mayor a cero.',
            ]);
        }

        $biopagoPayments = array_values(array_filter(
            $payments,
            fn (array $row): bool => ($row['metodo_tipo'] ?? null) === self::PAYMENT_TYPE_BIOPAGO
        ));
        if (count($biopagoPayments) > 1) {
            throw ValidationException::withMessages([
                'pagos' => 'Solo puedes registrar un pago BioPago por venta.',
            ]);
        }

        $cashNet = 0.0;
        $requiresCashSession = false;
        foreach ($payments as $row) {
            if (!((bool) ($row['usa_en_caja'] ?? true))) {
                continue;
            }
            $requiresCashSession = true;
            $cashNet += (float) ($row['monto_convertido'] ?? 0);
        }

        return [
            'payments' => $payments,
            'changes' => [],
            'rows' => $payments,
            'total_paid' => $totalPaid,
            'total_change' => 0.0,
            'change_due' => 0.0,
            'payment_count' => count($payments),
            'requires_cash_session' => $requiresCashSession,
            'cash_net_sale_currency' => round($cashNet, 2),
            'biopago_payments' => $biopagoPayments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySaleMovements(): array
    {
        return [
            'payments' => [],
            'changes' => [],
            'rows' => [],
            'total_paid' => 0.0,
            'total_change' => 0.0,
            'change_due' => 0.0,
            'payment_count' => 0,
            'requires_cash_session' => false,
            'cash_net_sale_currency' => 0.0,
            'biopago_payments' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeSaleMovements(Request $request, float $saleTotal, string $saleCurrency): array
    {
        $validated = $request->validate([
            'pagos' => ['required', 'array', 'min:1'],
            'pagos.*.metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')],
            'pagos.*.monto' => ['required', 'numeric', 'gt:0'],
            'pagos.*.moneda' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'pagos.*.tasa_id' => ['nullable', 'integer', Rule::exists('tasas_cambio', 'id')],
            'pagos.*.referencia' => ['nullable', 'string', 'max:120'],
            'cambios' => ['nullable', 'array'],
            'cambios.*.metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')],
            'cambios.*.monto' => ['required', 'numeric', 'gt:0'],
            'cambios.*.moneda' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9._-]{2,10}$/'],
            'cambios.*.tasa_id' => ['nullable', 'integer', Rule::exists('tasas_cambio', 'id')],
            'cambios.*.referencia' => ['nullable', 'string', 'max:120'],
        ], [
            'pagos.required' => 'Debes registrar al menos un pago.',
            'pagos.min' => 'Debes registrar al menos un pago.',
        ]);

        $methodMap = $this->loadPaymentMethodMap();
        $payments = $this->normalizeMovementRows(
            $validated['pagos'],
            'pagos',
            self::MOVEMENT_PAYMENT,
            $saleCurrency,
            $methodMap
        );
        $changes = $this->normalizeMovementRows(
            is_array($validated['cambios'] ?? null) ? $validated['cambios'] : [],
            'cambios',
            self::MOVEMENT_CHANGE,
            $saleCurrency,
            $methodMap
        );

        $totalPaid = round(collect($payments)->sum('monto_convertido'), 2);
        $paymentReconciliation = $this->reconcileMinorForeignCurrencyGap($payments, $saleTotal, $totalPaid, $saleCurrency);
        $payments = $paymentReconciliation['payments'];
        $totalPaid = $paymentReconciliation['total_paid'];
        $pendingAmount = round(round($saleTotal, 2) - round($totalPaid, 2), 2);
        if ($pendingAmount > 0.009) {
            throw ValidationException::withMessages([
                'pagos' => 'El total pagado es insuficiente para completar la venta.',
            ]);
        }

        $changeDue = round(max(0, $totalPaid - round($saleTotal, 2)), 2);
        $totalChange = round(collect($changes)->sum('monto_convertido'), 2);

        if ($changeDue <= 0 && $changes !== []) {
            throw ValidationException::withMessages([
                'cambios' => 'No corresponde registrar cambio para esta venta.',
            ]);
        }

        if ($changeDue > 0 && abs(round($totalChange, 2) - round($changeDue, 2)) > 0.01) {
            throw ValidationException::withMessages([
                'cambios' => sprintf(
                    'Debes asignar el cambio completo antes de finalizar la venta. Esperado: VES %s. Asignado: VES %s.',
                    number_format($changeDue, 2, ',', '.'),
                    number_format($totalChange, 2, ',', '.')
                ),
            ]);
        }

        $biopagoPayments = array_values(array_filter(
            $payments,
            fn (array $row): bool => ($row['metodo_tipo'] ?? null) === self::PAYMENT_TYPE_BIOPAGO
        ));
        if (count($biopagoPayments) > 1) {
            throw ValidationException::withMessages([
                'pagos' => 'Solo puedes registrar un pago BioPago por venta.',
            ]);
        }

        $cashNet = 0.0;
        $requiresCashSession = false;
        foreach (array_merge($payments, $changes) as $row) {
            if (!((bool) ($row['usa_en_caja'] ?? true))) {
                continue;
            }

            $requiresCashSession = true;
            $sign = ($row['tipo_movimiento'] ?? self::MOVEMENT_PAYMENT) === self::MOVEMENT_CHANGE ? -1 : 1;
            $cashNet += $sign * (float) ($row['monto_convertido'] ?? 0);
        }

        return [
            'payments' => $payments,
            'changes' => $changes,
            'rows' => array_merge($payments, $changes),
            'total_paid' => $totalPaid,
            'total_change' => $totalChange,
            'change_due' => $changeDue,
            'payment_count' => count($payments) + count($changes),
            'requires_cash_session' => $requiresCashSession,
            'cash_net_sale_currency' => round($cashNet, 2),
            'biopago_payments' => $biopagoPayments,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $methodMap
     * @return array<int, array<string, mixed>>
     */
    private function normalizeMovementRows(
        array $rows,
        string $fieldPrefix,
        string $movementType,
        string $saleCurrency,
        array $methodMap
    ): array {
        $normalized = [];

        foreach ($rows as $index => $row) {
            $methodId = (int) ($row['metodo_pago_id'] ?? 0);
            $method = $methodMap[$methodId] ?? null;
            if ($method === null) {
                throw ValidationException::withMessages([
                    "{$fieldPrefix}.{$index}.metodo_pago_id" => 'Uno de los metodos de pago no existe o esta inactivo.',
                ]);
            }

            if ($movementType === self::MOVEMENT_CHANGE && !((bool) ($method['permite_cambio'] ?? false))) {
                throw ValidationException::withMessages([
                    "{$fieldPrefix}.{$index}.metodo_pago_id" => 'El metodo seleccionado no puede usarse para entregar cambio.',
                ]);
            }

            $amount = round((float) ($row['monto'] ?? 0), 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    "{$fieldPrefix}.{$index}.monto" => 'El monto debe ser mayor a cero.',
                ]);
            }

            $currency = isset($row['moneda']) && trim((string) $row['moneda']) !== ''
                ? $this->normalizeCurrency((string) $row['moneda'])
                : $this->normalizeCurrency((string) ($method['moneda'] ?? 'VES'));
            $rateId = isset($row['tasa_id']) && trim((string) $row['tasa_id']) !== ''
                ? (int) $row['tasa_id']
                : null;
            $converted = $amount;
            $appliedRate = 1.0;

            if ($currency !== $saleCurrency) {
                $rate = $this->resolveRateBetweenCurrencies($currency, $saleCurrency);
                if ($rateId !== null) {
                    $byRateId = $this->resolveRateBetweenFromId($rateId, $currency, $saleCurrency);
                    if ($byRateId !== null) {
                        $rate = $byRateId;
                    }
                }

                if ($rate === null || $rate <= 0) {
                    throw ValidationException::withMessages([
                        "{$fieldPrefix}.{$index}.tasa_id" => "No existe una tasa valida para convertir {$currency} a {$saleCurrency}.",
                    ]);
                }

                $appliedRate = round((float) $rate, 2);
                $converted = round($amount * $appliedRate, 2);
            }

            $reference = isset($row['referencia']) && trim((string) $row['referencia']) !== ''
                ? trim((string) $row['referencia'])
                : null;

            $normalized[] = [
                'row_uid' => $fieldPrefix . ':' . $index,
                'tipo_movimiento' => $movementType,
                'metodo_pago_id' => $methodId,
                'metodo_nombre' => (string) ($method['nombre'] ?? ''),
                'metodo_tipo' => (string) ($method['tipo'] ?? ''),
                'monto' => $amount,
                'moneda' => $currency,
                'tasa_id' => $rateId,
                'tasa_valor_aplicada' => $appliedRate,
                'referencia' => $reference,
                'monto_convertido' => $converted,
                'permite_cambio' => (bool) ($method['permite_cambio'] ?? false),
                'usa_en_caja' => (bool) ($method['usa_en_caja'] ?? true),
                'usa_en_apertura_caja' => (bool) ($method['usa_en_apertura_caja'] ?? false),
                'requiere_declaracion_cierre' => (bool) ($method['requiere_declaracion_cierre'] ?? false),
                'participa_arqueo_caja' => (bool) ($method['participa_arqueo_caja'] ?? false),
                'abre_gaveta' => (bool) ($method['abre_gaveta'] ?? false),
                'orden_caja' => (int) ($method['orden_caja'] ?? $methodId),
            ];
        }

        return $normalized;
    }

    /**
     * Ajusta diferencias minimas de conversion al total de la venta cuando
     * intervienen monedas distintas a la de la venta.
     *
     * @param  array<int, array<string, mixed>>  $payments
     * @return array{payments: array<int, array<string, mixed>>, total_paid: float}
     */
    private function reconcileMinorForeignCurrencyGap(
        array $payments,
        float $saleTotal,
        float $totalPaid,
        string $saleCurrency
    ): array {
        $saleTotal = round($saleTotal, 2);
        $totalPaid = round($totalPaid, 2);
        if ($payments === []) {
            return [
                'payments' => $payments,
                'total_paid' => $totalPaid,
            ];
        }

        $delta = round($saleTotal - $totalPaid, 2);
        if ($delta === 0.0 || abs($delta) > 0.01) {
            return [
                'payments' => $payments,
                'total_paid' => $totalPaid,
            ];
        }

        $normalizedSaleCurrency = $this->normalizeCurrency($saleCurrency);
        $foreignIndexes = [];
        foreach ($payments as $index => $payment) {
            $paymentCurrency = $this->normalizeCurrency((string) ($payment['moneda'] ?? $normalizedSaleCurrency));
            if ($paymentCurrency !== $normalizedSaleCurrency) {
                $foreignIndexes[] = $index;
            }
        }
        if ($foreignIndexes === []) {
            return [
                'payments' => $payments,
                'total_paid' => $totalPaid,
            ];
        }

        $targetIndex = (int) end($foreignIndexes);
        $currentConverted = round((float) ($payments[$targetIndex]['monto_convertido'] ?? 0), 2);
        $adjustedConverted = round($currentConverted + $delta, 2);
        if ($adjustedConverted <= 0) {
            return [
                'payments' => $payments,
                'total_paid' => $totalPaid,
            ];
        }

        $payments[$targetIndex]['monto_convertido'] = $adjustedConverted;

        return [
            'payments' => $payments,
            'total_paid' => $saleTotal,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadPaymentMethodMap(): array
    {
        $columns = ['id', 'nombre', 'tipo', 'moneda'];
        if (Schema::hasColumn('metodos_pago', 'permite_cambio')) {
            $columns[] = 'permite_cambio';
        }
        if (Schema::hasColumn('metodos_pago', 'usa_en_caja')) {
            $columns[] = 'usa_en_caja';
        }
        if (Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja')) {
            $columns[] = 'usa_en_apertura_caja';
        }
        if (Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre')) {
            $columns[] = 'requiere_declaracion_cierre';
        }
        if (Schema::hasColumn('metodos_pago', 'participa_arqueo_caja')) {
            $columns[] = 'participa_arqueo_caja';
        }
        if (Schema::hasColumn('metodos_pago', 'abre_gaveta')) {
            $columns[] = 'abre_gaveta';
        }
        if (Schema::hasColumn('metodos_pago', 'orden_caja')) {
            $columns[] = 'orden_caja';
        }

        return DB::table('metodos_pago')
            ->where('activo', '=', 1)
            ->when(
                Schema::hasColumn('metodos_pago', 'orden_caja'),
                static fn ($query) => $query->orderBy('orden_caja'),
                static fn ($query) => $query->orderBy('id')
            )
            ->orderBy('nombre')
            ->get($columns)
            ->mapWithKeys(function ($row): array {
                $type = trim((string) ($row->tipo ?? ''));

                return [
                    (int) $row->id => [
                        'id' => (int) $row->id,
                        'nombre' => trim((string) ($row->nombre ?? '')),
                        'tipo' => $type,
                        'moneda' => $this->normalizeCurrency((string) ($row->moneda ?? 'VES')),
                        'permite_cambio' => property_exists($row, 'permite_cambio')
                            ? (bool) ($row->permite_cambio ?? false)
                            : !in_array($type, self::CHANGE_BLOCKED_TYPES, true),
                        'usa_en_caja' => property_exists($row, 'usa_en_caja')
                            ? (bool) ($row->usa_en_caja ?? true)
                            : true,
                        'usa_en_apertura_caja' => property_exists($row, 'usa_en_apertura_caja')
                            ? (bool) ($row->usa_en_apertura_caja ?? false)
                            : false,
                        'requiere_declaracion_cierre' => property_exists($row, 'requiere_declaracion_cierre')
                            ? (bool) ($row->requiere_declaracion_cierre ?? false)
                            : false,
                        'participa_arqueo_caja' => property_exists($row, 'participa_arqueo_caja')
                            ? (bool) ($row->participa_arqueo_caja ?? false)
                            : false,
                        'abre_gaveta' => property_exists($row, 'abre_gaveta')
                            ? (bool) ($row->abre_gaveta ?? false)
                            : $type === 'efectivo',
                        'orden_caja' => property_exists($row, 'orden_caja')
                            ? (int) ($row->orden_caja ?? 0)
                            : (int) $row->id,
                    ],
                ];
            })
            ->all();
    }

    private function supportsCashSessionDetails(): bool
    {
        return Schema::hasTable('pos_caja_sesion_detalles');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listCashOperationalMethods(bool $onlyOpening = false): array
    {
        $methods = array_values(array_filter(
            $this->loadPaymentMethodMap(),
            static function (array $method) use ($onlyOpening): bool {
                if (!((bool) ($method['usa_en_caja'] ?? true))) {
                    return false;
                }

                return !$onlyOpening || (bool) ($method['usa_en_apertura_caja'] ?? false);
            }
        ));

        usort($methods, static function (array $left, array $right): int {
            $leftOrder = (int) ($left['orden_caja'] ?? $left['id'] ?? 0);
            $rightOrder = (int) ($right['orden_caja'] ?? $right['id'] ?? 0);
            $compare = $leftOrder <=> $rightOrder;
            if ($compare !== 0) {
                return $compare;
            }

            return strcasecmp((string) ($left['nombre'] ?? ''), (string) ($right['nombre'] ?? ''));
        });

        return $methods;
    }

    /**
     * @param  array<string, mixed>  $method
     * @return array<string, mixed>
     */
    private function buildCashMethodSnapshot(array $method): array
    {
        return [
            'id' => (int) ($method['id'] ?? 0),
            'nombre' => trim((string) ($method['nombre'] ?? '')),
            'tipo' => trim((string) ($method['tipo'] ?? '')),
            'moneda' => $this->normalizeCurrency((string) ($method['moneda'] ?? 'VES')),
            'permite_cambio' => (bool) ($method['permite_cambio'] ?? false),
            'usa_en_caja' => (bool) ($method['usa_en_caja'] ?? true),
            'usa_en_apertura_caja' => (bool) ($method['usa_en_apertura_caja'] ?? false),
            'requiere_declaracion_cierre' => (bool) ($method['requiere_declaracion_cierre'] ?? false),
            'participa_arqueo_caja' => (bool) ($method['participa_arqueo_caja'] ?? false),
            'abre_gaveta' => (bool) ($method['abre_gaveta'] ?? false),
            'orden_caja' => (int) ($method['orden_caja'] ?? $method['id'] ?? 0),
        ];
    }

    /**
     * @return array{rate_ves: float|null, amount_ves: float}
     */
    private function convertMethodAmountToVes(float $amount, string $currency, ?float $preferredRate = null): array
    {
        $normalizedCurrency = $this->normalizeCurrency($currency);
        $safeAmount = round($amount, 2);
        if ($normalizedCurrency === 'VES') {
            return [
                'rate_ves' => 1.0,
                'amount_ves' => $safeAmount,
            ];
        }

        $rate = $preferredRate !== null && $preferredRate > 0
            ? round($preferredRate, 2)
            : $this->resolveRateBetweenCurrencies($normalizedCurrency, 'VES');

        return [
            'rate_ves' => $rate !== null && $rate > 0 ? round($rate, 2) : null,
            'amount_ves' => $rate !== null && $rate > 0
                ? round($safeAmount * $rate, 2)
                : 0.0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $methods
     * @param  array<int, bool>  $exclude
     */
    private function resolveLegacyCashMethodId(array $methods, string $bucket, array $exclude = []): ?int
    {
        $buckets = match ($bucket) {
            'cash_ves' => [
                static fn (array $method): bool => $method['moneda'] === 'VES' && (bool) ($method['abre_gaveta'] ?? false),
                static fn (array $method): bool => $method['moneda'] === 'VES' && trim((string) ($method['tipo'] ?? '')) === 'efectivo',
                static fn (array $method): bool => $method['moneda'] === 'VES',
            ],
            'cash_usd' => [
                static fn (array $method): bool => $method['moneda'] === 'USD' && (bool) ($method['abre_gaveta'] ?? false),
                static fn (array $method): bool => $method['moneda'] === 'USD' && trim((string) ($method['tipo'] ?? '')) === 'efectivo',
                static fn (array $method): bool => $method['moneda'] === 'USD',
            ],
            'non_drawer_ves' => [
                static fn (array $method): bool => $method['moneda'] === 'VES'
                    && !(bool) ($method['abre_gaveta'] ?? false)
                    && trim((string) ($method['tipo'] ?? '')) === 'transferencia',
                static fn (array $method): bool => $method['moneda'] === 'VES' && !(bool) ($method['abre_gaveta'] ?? false),
                static fn (array $method): bool => $method['moneda'] === 'VES',
            ],
            default => [
                static fn (array $method): bool => true,
            ],
        };

        foreach ($buckets as $matcher) {
            foreach ($methods as $method) {
                $methodId = (int) ($method['id'] ?? 0);
                if ($methodId <= 0 || isset($exclude[$methodId])) {
                    continue;
                }
                if ($matcher($method)) {
                    return $methodId;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, array<string, mixed>>
     */
    private function resolveCashOpeningRows(array $validated): array
    {
        $methods = $this->listCashOperationalMethods(true);
        $methodMap = [];
        foreach ($methods as $method) {
            $methodId = (int) ($method['id'] ?? 0);
            if ($methodId > 0) {
                $methodMap[$methodId] = $method;
            }
        }

        $normalized = [];
        $sourceRows = $validated['aperturas'] ?? null;
        if (is_array($sourceRows) && $sourceRows !== []) {
            foreach ($sourceRows as $index => $row) {
                $methodId = (int) ($row['metodo_pago_id'] ?? 0);
                if (!isset($methodMap[$methodId])) {
                    throw ValidationException::withMessages([
                        "aperturas.{$index}.metodo_pago_id" => 'Uno de los metodos de apertura no esta disponible para caja.',
                    ]);
                }

                $amount = round((float) ($row['monto'] ?? 0), 2);
                if ($amount < 0) {
                    throw ValidationException::withMessages([
                        "aperturas.{$index}.monto" => 'El monto de apertura no puede ser negativo.',
                    ]);
                }
                if ($amount <= 0) {
                    continue;
                }

                $method = $methodMap[$methodId];
                $converted = $this->convertMethodAmountToVes($amount, (string) ($method['moneda'] ?? 'VES'));
                if ((string) ($method['moneda'] ?? 'VES') !== 'VES' && ($converted['rate_ves'] ?? null) === null) {
                    throw ValidationException::withMessages([
                        "aperturas.{$index}.monto" => 'No existe tasa vigente para registrar esta apertura en ' . $method['moneda'] . '.',
                    ]);
                }

                if (!isset($normalized[$methodId])) {
                    $normalized[$methodId] = [
                        ...$this->buildCashMethodSnapshot($method),
                        'monto' => 0.0,
                        'monto_ves' => 0.0,
                        'tasa_ves' => $converted['rate_ves'],
                    ];
                }

                $normalized[$methodId]['monto'] = round((float) $normalized[$methodId]['monto'] + $amount, 2);
                $normalized[$methodId]['monto_ves'] = round((float) $normalized[$methodId]['monto_ves'] + (float) $converted['amount_ves'], 2);
                if ($normalized[$methodId]['tasa_ves'] === null && $converted['rate_ves'] !== null) {
                    $normalized[$methodId]['tasa_ves'] = $converted['rate_ves'];
                }
            }

            return array_values($normalized);
        }

        $used = [];
        $legacySpecs = [
            ['field' => 'monto_apertura_bs', 'bucket' => 'cash_ves'],
            ['field' => 'monto_apertura_usd', 'bucket' => 'cash_usd'],
            ['field' => 'monto_apertura_pago_movil', 'bucket' => 'non_drawer_ves'],
        ];
        foreach ($legacySpecs as $spec) {
            $raw = $validated[$spec['field']] ?? null;
            if ($raw === null || trim((string) $raw) === '') {
                continue;
            }

            $amount = round((float) $raw, 2);
            if ($amount <= 0) {
                continue;
            }

            $methodId = $this->resolveLegacyCashMethodId($methods, (string) $spec['bucket'], $used);
            if ($methodId === null || !isset($methodMap[$methodId])) {
                continue;
            }

            $method = $methodMap[$methodId];
            $converted = $this->convertMethodAmountToVes($amount, (string) ($method['moneda'] ?? 'VES'));
            if ((string) ($method['moneda'] ?? 'VES') !== 'VES' && ($converted['rate_ves'] ?? null) === null) {
                throw ValidationException::withMessages([
                    $spec['field'] => 'No existe tasa vigente para registrar esta apertura en ' . $method['moneda'] . '.',
                ]);
            }

            $normalized[$methodId] = [
                ...$this->buildCashMethodSnapshot($method),
                'monto' => $amount,
                'monto_ves' => round((float) $converted['amount_ves'], 2),
                'tasa_ves' => $converted['rate_ves'],
            ];
            $used[$methodId] = true;
        }

        return array_values($normalized);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function summarizeCashOpeningRows(array $rows): array
    {
        $details = [];
        $openingTotalVes = 0.0;
        $openingBs = 0.0;
        $openingUsd = 0.0;
        $openingUsdVes = 0.0;
        $openingUsdRateVes = null;
        $openingNonDrawerVes = 0.0;

        foreach ($rows as $row) {
            $methodCurrency = $this->normalizeCurrency((string) ($row['moneda'] ?? 'VES'));
            $amount = round((float) ($row['monto'] ?? 0), 2);
            $amountVes = round((float) ($row['monto_ves'] ?? 0), 2);
            $rateVes = isset($row['tasa_ves']) && $row['tasa_ves'] !== null
                ? round((float) $row['tasa_ves'], 2)
                : null;

            $openingTotalVes += $amountVes;
            if ((bool) ($row['abre_gaveta'] ?? false) && $methodCurrency === 'VES') {
                $openingBs += $amount;
            } elseif ((bool) ($row['abre_gaveta'] ?? false) && $methodCurrency === 'USD') {
                $openingUsd += $amount;
                $openingUsdVes += $amountVes;
                if ($openingUsdRateVes === null && $rateVes !== null && $rateVes > 0) {
                    $openingUsdRateVes = $rateVes;
                }
            } elseif ($methodCurrency === 'VES') {
                $openingNonDrawerVes += $amount;
            }

            $details[] = [
                'metodo_pago_id' => (int) ($row['id'] ?? $row['metodo_pago_id'] ?? 0),
                'nombre' => trim((string) ($row['nombre'] ?? '')),
                'tipo' => trim((string) ($row['tipo'] ?? '')),
                'moneda' => $methodCurrency,
                'orden_caja' => (int) ($row['orden_caja'] ?? $row['id'] ?? 0),
                'abre_gaveta' => (bool) ($row['abre_gaveta'] ?? false),
                'monto' => $amount,
                'monto_label' => number_format($amount, 2, ',', '.'),
                'monto_ves' => $amountVes,
                'monto_ves_label' => number_format($amountVes, 2, ',', '.'),
                'tasa_ves' => $rateVes,
                'tasa_ves_label' => $rateVes !== null ? number_format($rateVes, 2, ',', '.') : null,
            ];
        }

        usort($details, static function (array $left, array $right): int {
            $compare = (int) ($left['orden_caja'] ?? 0) <=> (int) ($right['orden_caja'] ?? 0);
            if ($compare !== 0) {
                return $compare;
            }

            return strcasecmp((string) ($left['nombre'] ?? ''), (string) ($right['nombre'] ?? ''));
        });

        return [
            'total_ves' => round($openingTotalVes, 2),
            'opening_bs' => round($openingBs, 2),
            'opening_usd' => round($openingUsd, 2),
            'opening_usd_ves' => round($openingUsdVes, 2),
            'opening_usd_rate_ves' => $openingUsdRateVes !== null ? round($openingUsdRateVes, 2) : null,
            'opening_non_drawer_ves' => round($openingNonDrawerVes, 2),
            'details' => $details,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function persistCashSessionOpeningDetails(int $sessionId, array $rows): void
    {
        if (!$this->supportsCashSessionDetails()) {
            return;
        }

        $rowMap = [];
        foreach ($rows as $row) {
            $methodId = (int) ($row['id'] ?? $row['metodo_pago_id'] ?? 0);
            if ($methodId > 0) {
                $rowMap[$methodId] = $row;
            }
        }

        foreach ($this->listCashOperationalMethods(true) as $method) {
            $methodId = (int) ($method['id'] ?? 0);
            if ($methodId <= 0) {
                continue;
            }

            $row = $rowMap[$methodId] ?? [
                ...$method,
                'monto' => 0.0,
                'monto_ves' => 0.0,
                'tasa_ves' => $method['moneda'] === 'VES' ? 1.0 : $this->resolveRateBetweenCurrencies((string) $method['moneda'], 'VES'),
            ];
            $snapshot = $this->buildCashMethodSnapshot($method);
            DB::table('pos_caja_sesion_detalles')->updateOrInsert(
                [
                    'sesion_id' => $sessionId,
                    'metodo_pago_id' => $methodId,
                ],
                [
                    'moneda' => $this->normalizeCurrency((string) ($snapshot['moneda'] ?? 'VES')),
                    'orden_caja' => (int) ($snapshot['orden_caja'] ?? $methodId),
                    'monto_apertura' => number_format((float) ($row['monto'] ?? 0), 2, '.', ''),
                    'tasa_apertura_ves' => isset($row['tasa_ves']) && $row['tasa_ves'] !== null
                        ? number_format((float) $row['tasa_ves'], 2, '.', '')
                        : null,
                    'monto_apertura_ves' => number_format((float) ($row['monto_ves'] ?? 0), 2, '.', ''),
                    'meta_json' => json_encode([
                        'method' => $snapshot,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadCashSessionDetailRows(int $sessionId): array
    {
        if (!$this->supportsCashSessionDetails()) {
            return [];
        }

        return DB::table('pos_caja_sesion_detalles')
            ->where('sesion_id', '=', $sessionId)
            ->orderBy('orden_caja')
            ->orderBy('metodo_pago_id')
            ->get()
            ->map(function ($row): array {
                $meta = [];
                if ($row->meta_json !== null) {
                    $decoded = json_decode((string) $row->meta_json, true);
                    $meta = is_array($decoded) ? $decoded : [];
                }

                return [
                    'id' => (int) ($row->id ?? 0),
                    'sesion_id' => (int) ($row->sesion_id ?? 0),
                    'metodo_pago_id' => (int) ($row->metodo_pago_id ?? 0),
                    'moneda' => $this->normalizeCurrency((string) ($row->moneda ?? 'VES')),
                    'orden_caja' => (int) ($row->orden_caja ?? 0),
                    'monto_apertura' => round((float) ($row->monto_apertura ?? 0), 2),
                    'tasa_apertura_ves' => $row->tasa_apertura_ves !== null ? round((float) $row->tasa_apertura_ves, 2) : null,
                    'monto_apertura_ves' => round((float) ($row->monto_apertura_ves ?? 0), 2),
                    'monto_cierre_declarado' => $row->monto_cierre_declarado !== null ? round((float) $row->monto_cierre_declarado, 2) : null,
                    'tasa_cierre_ves' => $row->tasa_cierre_ves !== null ? round((float) $row->tasa_cierre_ves, 2) : null,
                    'monto_cierre_declarado_ves' => $row->monto_cierre_declarado_ves !== null ? round((float) $row->monto_cierre_declarado_ves, 2) : null,
                    'monto_teorico' => $row->monto_teorico !== null ? round((float) $row->monto_teorico, 2) : null,
                    'monto_teorico_ves' => $row->monto_teorico_ves !== null ? round((float) $row->monto_teorico_ves, 2) : null,
                    'diferencia' => $row->diferencia !== null ? round((float) $row->diferencia, 2) : null,
                    'diferencia_ves' => $row->diferencia_ves !== null ? round((float) $row->diferencia_ves, 2) : null,
                    'meta' => $meta,
                ];
            })
            ->all();
    }

    private function convertStoredAmountToCurrency(
        float $amount,
        string $sourceCurrency,
        string $targetCurrency,
        ?int $rateId = null,
        ?float $rateValue = null
    ): ?float {
        $source = $this->normalizeCurrency($sourceCurrency);
        $target = $this->normalizeCurrency($targetCurrency);
        $safeAmount = round($amount, 2);
        if ($source === $target) {
            return $safeAmount;
        }

        $rate = $rateValue !== null && $source !== 'VES' && $target === 'VES'
            ? round($rateValue, 2)
            : null;
        if (($rate === null || $rate <= 0) && $rateId !== null && $rateId > 0) {
            $rate = $this->resolveRateBetweenFromId($rateId, $source, $target);
        }
        if ($rate === null || $rate <= 0) {
            $rate = $this->resolveRateBetweenCurrencies($source, $target);
        }
        if ($rate === null || $rate <= 0) {
            return null;
        }

        return round($safeAmount * $rate, 2);
    }

    /**
     * @param  mixed  $rawItems
     * @return array<int, array<string, mixed>>
     */
    private function normalizeItems($rawItems, string $currency, ?string $scopeToken = null, ?int $excludeSaleId = null): array
    {
        $rows = is_array($rawItems) ? $rawItems : [];
        if ($rows === []) {
            throw ValidationException::withMessages([
                'items' => 'Debes agregar al menos una linea en la venta.',
            ]);
        }

        $impuestos = DB::table('impuestos')->pluck('porcentaje', 'id');
        $normalized = [];

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $lineType = trim((string) ($row['tipo_linea'] ?? ''));
            if (!in_array($lineType, self::LINE_TYPES, true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.tipo_linea" => 'Tipo de linea invalido.',
                ]);
            }

            $itemId = (int) ($row['item_id'] ?? 0);
            if ($lineType !== self::LINE_TYPE_CHARGE && $itemId <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.item_id" => 'Debes seleccionar un item valido en la linea.',
                ]);
            }

            $item = null;
            if ($lineType === self::LINE_TYPE_PRODUCT) {
                $item = DB::table('productos')->where('id', '=', $itemId)->first([
                    'id',
                    'sku',
                    'nombre',
                    'descripcion',
                    'precio_base',
                    'moneda',
                    'unidad',
                    'impuesto_id',
                    'activo',
                ]);
            } elseif ($lineType === self::LINE_TYPE_SERVICE) {
                $item = DB::table('servicios')->where('id', '=', $itemId)->first([
                    'id',
                    'codigo as sku',
                    'nombre',
                    'descripcion',
                    'tarifa as precio_base',
                    'moneda',
                    DB::raw("'SERV' as unidad"),
                    'impuesto_id',
                    'activo',
                ]);
            }
            if ($lineType !== self::LINE_TYPE_CHARGE && ($item === null || !(bool) ($item->activo ?? false))) {
                throw ValidationException::withMessages([
                    "items.{$index}.item_id" => 'Uno de los items no existe o esta inactivo.',
                ]);
            }

            $stockDisponible = null;
            if ($lineType === self::LINE_TYPE_PRODUCT) {
                $stockDisponible = $this->resolveAvailableStockForProduct($itemId, $scopeToken, $excludeSaleId);
                if ($stockDisponible <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.item_id" => 'El producto seleccionado no tiene stock disponible.',
                    ]);
                }
            }

            $qtyRaw = (float) ($row['cantidad'] ?? 0);
            if ($lineType === self::LINE_TYPE_CHARGE && abs($qtyRaw - 1.0) > 0.0001) {
                throw ValidationException::withMessages([
                    "items.{$index}.cantidad" => 'Los cargos delivery deben conservar cantidad 1.',
                ]);
            }
            $unitCode = $lineType === self::LINE_TYPE_CHARGE
                ? 'SERV'
                : (
                    ProductUnitCatalog::normalize(isset($item->unidad) ? (string) $item->unidad : null)
                    ?? ($lineType === self::LINE_TYPE_SERVICE ? 'SERV' : ProductUnitCatalog::defaultCode())
                );
            $allowDecimalQty = ProductUnitCatalog::allowsDecimal($unitCode);
            if ($lineType === self::LINE_TYPE_CHARGE) {
                $qty = 1.0;
            } else {
                if (!$allowDecimalQty && abs($qtyRaw - round($qtyRaw)) > 0.0001) {
                    throw ValidationException::withMessages([
                        "items.{$index}.cantidad" => "La unidad {$unitCode} solo permite cantidades enteras.",
                    ]);
                }
                $qty = $allowDecimalQty
                    ? round($qtyRaw, 4)
                    : (float) max(1, (int) round($qtyRaw));
            }
            $discount = isset($row['descuento']) && trim((string) $row['descuento']) !== ''
                ? round((float) $row['descuento'], 2)
                : 0.00;
            if ($qty <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.cantidad" => 'La cantidad debe ser mayor que cero.',
                ]);
            }
            if ($lineType === self::LINE_TYPE_PRODUCT && $stockDisponible !== null) {
                if ($qty > ($stockDisponible + 0.0001)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.cantidad" => 'La cantidad excede el stock disponible del producto.',
                    ]);
                }
            }

            if ($lineType === self::LINE_TYPE_CHARGE && isset($row['impuesto_id']) && trim((string) $row['impuesto_id']) !== '') {
                throw ValidationException::withMessages([
                    "items.{$index}.impuesto_id" => 'El cargo delivery no admite impuesto en POS.',
                ]);
            }

            if ($lineType === self::LINE_TYPE_CHARGE) {
                $itemCurrency = isset($row['base_currency']) && trim((string) $row['base_currency']) !== ''
                    ? $this->normalizeCurrency((string) $row['base_currency'])
                    : $currency;
                $unitBasePrice = isset($row['base_price']) && trim((string) $row['base_price']) !== ''
                    ? round((float) $row['base_price'], 4)
                    : (
                        isset($row['precio_unitario']) && trim((string) $row['precio_unitario']) !== ''
                            ? round((float) $row['precio_unitario'], 4)
                            : 0.00
                    );
            } else {
                $itemCurrency = $this->normalizeCurrency((string) ($item->moneda ?? $currency));
                $unitBasePrice = round((float) ($item->precio_base ?? 0), 4);
            }

            $unitPriceUsd = $this->convertAmountBetweenCurrencies($unitBasePrice, $itemCurrency, 'USD');
            if ($unitPriceUsd === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.item_id" => "No existe tasa para convertir {$itemCurrency} a USD.",
                ]);
            }

            if ($itemCurrency === $currency) {
                $unitPrice = $unitBasePrice;
            } else {
                $rateToSale = $this->resolveRateBetweenCurrencies($itemCurrency, $currency);
                if ($rateToSale === null || $rateToSale <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.item_id" => "No existe tasa para convertir {$itemCurrency} a {$currency}.",
                    ]);
                }
                $unitPrice = round($unitBasePrice * $rateToSale, 4);
            }
            if ($lineType === self::LINE_TYPE_CHARGE && $unitBasePrice < 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.precio_unitario" => 'No se pudo calcular un cargo valido para delivery.',
                ]);
            }
            if ($lineType !== self::LINE_TYPE_CHARGE && $unitBasePrice < 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.precio_unitario" => 'No se pudo calcular un precio unitario valido para el item.',
                ]);
            }

            $discountUsd = $discount > 0
                ? $this->convertAmountBetweenCurrencies($discount, $currency, 'USD')
                : 0.0;
            if ($discount > 0 && $discountUsd === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.descuento" => 'No existe una tasa valida para convertir el descuento a USD.',
                ]);
            }
            $discountUsd = round((float) ($discountUsd ?? 0), 2);

            if ($unitPrice < 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.precio_unitario" => 'No se pudo calcular un precio unitario valido para el item.',
                ]);
            }
            $gross = round($qty * $unitPrice, 2);
            $grossUsd = round($qty * $unitPriceUsd, 2);
            if ($discount > $gross) {
                throw ValidationException::withMessages([
                    "items.{$index}.descuento" => 'El descuento no puede superar el subtotal de la linea.',
                ]);
            }
            if ($discountUsd > $grossUsd) {
                $discountUsd = $grossUsd;
            }
            if ($lineType === self::LINE_TYPE_CHARGE) {
                $taxId = null;
            } else {
                $taxId = isset($row['impuesto_id']) && trim((string) $row['impuesto_id']) !== ''
                    ? (int) $row['impuesto_id']
                    : (isset($item->impuesto_id) ? (int) $item->impuesto_id : null);
            }
            $taxPct = 0.0;
            if ($taxId !== null) {
                if (!isset($impuestos[$taxId])) {
                    throw ValidationException::withMessages([
                        "items.{$index}.impuesto_id" => 'El impuesto seleccionado en una linea no existe.',
                    ]);
                }
                $taxPct = round((float) $impuestos[$taxId], 4);
            }

            // precio_base y precio_unitario se tratan como precio final (IVA incluido).
            // Para subtotal e IVA se aplica calculo inverso.
            $lineTotalRaw = round($gross - $discount, 2);
            $lineTotalUsdRaw = round($grossUsd - $discountUsd, 2);
            if ($taxPct > 0) {
                $divider = 1 + ($taxPct / 100);
                $lineBase = round($lineTotalRaw / $divider, 2);
                $lineTax = round($lineTotalRaw - $lineBase, 2);
                $lineBaseUsd = round($lineTotalUsdRaw / $divider, 2);
                $lineTaxUsd = round($lineTotalUsdRaw - $lineBaseUsd, 2);
            } else {
                $lineBase = $lineTotalRaw;
                $lineTax = 0.0;
                $lineBaseUsd = $lineTotalUsdRaw;
                $lineTaxUsd = 0.0;
            }
            $lineTotal = round($lineTotalRaw, 2);
            $lineTotalUsd = round($lineTotalUsdRaw, 2);

            $normalized[] = [
                'tipo_linea' => $lineType,
                'item_id' => $lineType === self::LINE_TYPE_CHARGE ? 0 : $itemId,
                'sku' => $lineType === self::LINE_TYPE_CHARGE
                    ? self::DELIVERY_CHARGE_SKU
                    : trim((string) ($item->sku ?? 'ITEM')),
                'descripcion' => isset($row['descripcion']) && trim((string) $row['descripcion']) !== ''
                    ? trim((string) $row['descripcion'])
                    : (
                        $lineType === self::LINE_TYPE_CHARGE
                            ? self::DELIVERY_CHARGE_DESCRIPTION
                            : trim((string) ($item->nombre ?? (string) ($item->descripcion ?? 'Item')))
                    ),
                'unidad' => $unitCode,
                'cantidad' => $qty,
                'base_currency' => $itemCurrency,
                'precio_unitario_base' => round($unitBasePrice, 4),
                'precio_unitario_usd' => round($unitPriceUsd, 4),
                'precio_unitario' => $unitPrice,
                'descuento' => $discount,
                'descuento_usd' => $discountUsd,
                'impuesto_id' => $taxId,
                'impuesto_pct' => $taxPct,
                'linea_base' => $lineBase,
                'linea_base_usd' => $lineBaseUsd,
                'linea_iva' => $lineTax,
                'linea_iva_usd' => $lineTaxUsd,
                'total' => $lineTotal,
                'total_usd' => $lineTotalUsd,
            ];
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'items' => 'Debes agregar al menos una linea valida en la venta.',
            ]);
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, float>
     */
    private function computeTotals(array $items, float $igtf): array
    {
        $subtotal = 0.0;
        $baseImponible = 0.0;
        $exento = 0.0;
        $iva = 0.0;
        $subtotalUsd = 0.0;
        $baseImponibleUsd = 0.0;
        $exentoUsd = 0.0;
        $ivaUsd = 0.0;
        foreach ($items as $item) {
            $lineBase = round((float) ($item['linea_base'] ?? 0), 2);
            $lineIva = round((float) ($item['linea_iva'] ?? 0), 2);
            $lineBaseUsd = round((float) ($item['linea_base_usd'] ?? 0), 2);
            $lineIvaUsd = round((float) ($item['linea_iva_usd'] ?? 0), 2);
            $taxPct = round((float) ($item['impuesto_pct'] ?? 0), 4);

            $subtotal += $lineBase;
            $subtotalUsd += $lineBaseUsd;
            if ($taxPct > 0 && $lineIva > 0) {
                $baseImponible += $lineBase;
                $iva += $lineIva;
                $baseImponibleUsd += $lineBaseUsd;
                $ivaUsd += $lineIvaUsd;
            } else {
                $exento += $lineBase;
                $exentoUsd += $lineBaseUsd;
            }
        }
        $subtotal = round($subtotal, 2);
        $baseImponible = round($baseImponible, 2);
        $exento = round($exento, 2);
        $iva = round($iva, 2);
        $subtotalUsd = round($subtotalUsd, 2);
        $baseImponibleUsd = round($baseImponibleUsd, 2);
        $exentoUsd = round($exentoUsd, 2);
        $ivaUsd = round($ivaUsd, 2);
        $igtf = round(max(0, $igtf), 2);
        $igtfUsd = 0.0;
        $total = round($subtotal + $iva + $igtf, 2);
        $totalUsd = round($subtotalUsd + $ivaUsd + $igtfUsd, 2);

        return [
            'subtotal' => $subtotal,
            'base_imponible' => $baseImponible,
            'exento' => $exento,
            'iva' => $iva,
            'igtf' => $igtf,
            'total' => $total,
            'subtotal_usd' => $subtotalUsd,
            'base_imponible_usd' => $baseImponibleUsd,
            'exento_usd' => $exentoUsd,
            'iva_usd' => $ivaUsd,
            'igtf_usd' => $igtfUsd,
            'total_usd' => $totalUsd,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotVenta(int $saleId): ?array
    {
        $headQuery = DB::table('ventas as v')
            ->leftJoin('tasas_cambio as t', 't.id', '=', 'v.tasa_id')
            ->where('v.id', '=', $saleId);
        $currentRequest = request();
        if ($currentRequest instanceof Request && Schema::hasColumn('ventas', 'equipo_id')) {
            $equipoId = $this->resolveCurrentPosEquipoId($currentRequest);
            if ($equipoId !== null) {
                $headQuery->where('v.equipo_id', '=', $equipoId);
            }
        }

        $headColumns = [
                'v.id',
                'v.sucursal_id',
                'v.cliente_id',
                'v.usuario_id',
                'v.documento_numero',
                'v.tipo_documento',
                'v.fecha',
                'v.subtotal',
                'v.iva',
                'v.igtf',
                'v.total',
                'v.moneda',
                'v.tasa_id',
                'v.estado',
                'v.created_at',
                'v.updated_at',
                't.moneda_origen as tasa_origen',
                't.moneda_destino as tasa_destino',
                't.valor as tasa_valor',
            ];
        if (Schema::hasColumn('ventas', 'equipo_id')) {
            $headColumns[] = 'v.equipo_id';
        }
        if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
            $headColumns[] = 'v.tasa_valor_aplicada';
        }
        foreach (['subtotal_usd', 'iva_usd', 'igtf_usd', 'total_usd'] as $column) {
            if (Schema::hasColumn('ventas', $column)) {
                $headColumns[] = 'v.' . $column;
            }
        }
        $head = $headQuery->first($headColumns);
        if ($head === null) {
            return null;
        }

        $detailColumns = [
            'id',
            'producto_id',
            'servicio_id',
            'sku',
            'descripcion',
            'cantidad',
            'precio_unitario',
            'descuento',
            'impuesto_id',
            'total',
        ];
        foreach (['precio_unitario_base', 'moneda_base', 'precio_unitario_usd', 'descuento_usd', 'total_usd'] as $column) {
            if (Schema::hasColumn('ventas_detalle', $column)) {
                $detailColumns[] = $column;
            }
        }
        $detail = DB::table('ventas_detalle')
            ->where('venta_id', '=', $saleId)
            ->orderBy('id')
            ->get($detailColumns)
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'tipo_linea' => $row->producto_id !== null
                    ? self::LINE_TYPE_PRODUCT
                    : ($row->servicio_id !== null ? self::LINE_TYPE_SERVICE : self::LINE_TYPE_CHARGE),
                'item_id' => $row->producto_id !== null
                    ? (int) $row->producto_id
                    : ($row->servicio_id !== null ? (int) $row->servicio_id : 0),
                'sku' => trim((string) $row->sku),
                'descripcion' => $row->descripcion !== null ? trim((string) $row->descripcion) : null,
                'cantidad' => number_format((float) $row->cantidad, 4, '.', ''),
                'base_price' => isset($row->precio_unitario_base)
                    ? number_format((float) ($row->precio_unitario_base ?? 0), 4, '.', '')
                    : null,
                'base_currency' => isset($row->moneda_base) && trim((string) ($row->moneda_base ?? '')) !== ''
                    ? $this->normalizeCurrency((string) $row->moneda_base)
                    : null,
                'precio_unitario' => number_format((float) $row->precio_unitario, 2, '.', ''),
                'precio_unitario_usd' => isset($row->precio_unitario_usd)
                    ? number_format((float) ($row->precio_unitario_usd ?? 0), 4, '.', '')
                    : null,
                'descuento' => number_format((float) ($row->descuento ?? 0), 2, '.', ''),
                'descuento_usd' => isset($row->descuento_usd)
                    ? number_format((float) ($row->descuento_usd ?? 0), 2, '.', '')
                    : null,
                'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
                'total' => number_format((float) $row->total, 2, '.', ''),
                'total_usd' => isset($row->total_usd)
                    ? number_format((float) ($row->total_usd ?? 0), 2, '.', '')
                    : null,
            ])
            ->values()
            ->all();

        $currency = $this->normalizeCurrency($head->moneda ?? 'VES');
        $rateToVes = $this->resolveSaleRateToVes($head, $currency);
        $usdRateToVes = $this->resolveAppliedUsdRateToVes($head);
        $totalAmount = round((float) ($head->total ?? 0), 2);
        $totalUsd = isset($head->total_usd) ? round((float) ($head->total_usd ?? 0), 2) : null;
        if ($totalUsd === null) {
            if ($currency === 'USD') {
                $totalUsd = $totalAmount;
            } elseif ($usdRateToVes !== null && $usdRateToVes > 0) {
                $totalUsd = round($totalAmount / $usdRateToVes, 2);
            }
        }

        return [
            'id' => (int) $head->id,
            'sucursal_id' => (int) $head->sucursal_id,
            'cliente_id' => $head->cliente_id !== null ? (int) $head->cliente_id : null,
            'usuario_id' => (int) $head->usuario_id,
            'equipo_id' => isset($head->equipo_id) && $head->equipo_id !== null ? (int) $head->equipo_id : null,
            'documento_numero' => trim((string) $head->documento_numero),
            'tipo_documento' => trim((string) $head->tipo_documento),
            'fecha' => $head->fecha ? date('Y-m-d H:i:s', strtotime((string) $head->fecha)) : null,
            'fecha_input' => $head->fecha ? date('Y-m-d\\TH:i', strtotime((string) $head->fecha)) : null,
            'subtotal' => number_format((float) $head->subtotal, 2, '.', ''),
            'subtotal_usd' => isset($head->subtotal_usd) ? number_format((float) ($head->subtotal_usd ?? 0), 2, '.', '') : null,
            'iva' => number_format((float) ($head->iva ?? 0), 2, '.', ''),
            'iva_usd' => isset($head->iva_usd) ? number_format((float) ($head->iva_usd ?? 0), 2, '.', '') : null,
            'igtf' => number_format((float) ($head->igtf ?? 0), 2, '.', ''),
            'igtf_usd' => isset($head->igtf_usd) ? number_format((float) ($head->igtf_usd ?? 0), 2, '.', '') : null,
            'total' => number_format($totalAmount, 2, '.', ''),
            'moneda' => $currency,
            'tasa_id' => $head->tasa_id !== null ? (int) $head->tasa_id : null,
            'tasa_valor_aplicada' => isset($head->tasa_valor_aplicada) && $head->tasa_valor_aplicada !== null
                ? number_format((float) $head->tasa_valor_aplicada, 2, '.', '')
                : null,
            'tasa_to_ves' => $rateToVes !== null ? number_format($rateToVes, 2, '.', '') : null,
            'tasa_usd_ves' => $usdRateToVes !== null ? number_format($usdRateToVes, 2, '.', '') : null,
            'total_usd' => $totalUsd !== null ? number_format($totalUsd, 2, '.', '') : null,
            'estado' => trim((string) $head->estado),
            'estado_label' => $this->stateLabel((string) $head->estado),
            'editable' => trim((string) $head->estado) === 'borrador',
            'emitable' => trim((string) $head->estado) === 'borrador',
            'items' => $detail,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dispatchSalePrinting(Request $request, int $saleId, bool $force = false): array
    {
        try {
            $document = $this->thermalTicketPrintService->buildSaleDocument(
                $saleId,
                $this->resolveCurrentPosEquipo($request)
            );

            return $this->thermalTicketPrintService->dispatchDocument(
                $document,
                route('ventas.panel.print.browser', [
                    'venta' => $saleId,
                ]),
                $force
            );
        } catch (Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'available' => false,
                'attempted' => false,
                'requires_client' => false,
                'mode' => 'none',
                'copies' => 1,
                'message' => 'No se pudo preparar el ticket termico: ' . trim((string) $exception->getMessage()),
                'url' => null,
                'sale_id' => $saleId,
                'documento_numero' => '',
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    private function buildCashCloseOutputs(Request $request, array $summary, ?array $equipo, bool $shouldPrintTicket, string $reportMode): array
    {
        return [
            'printing' => $shouldPrintTicket ? $this->dispatchCashClosePrinting($request, $summary, $equipo) : null,
            'report' => $this->buildCashCloseReportPayload($summary, $reportMode),
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    private function dispatchCashClosePrinting(Request $request, array $summary, ?array $equipo = null): array
    {
        $sessionId = (int) ($summary['sesion_id'] ?? 0);

        try {
            $document = $this->thermalTicketPrintService->buildCashCloseDocument(
                $summary,
                $equipo ?? $this->resolveCurrentPosEquipo($request)
            );

            return $this->thermalTicketPrintService->dispatchDocument(
                $document,
                route('ventas.panel.cash.close.browser', [
                    'sesion' => $sessionId,
                ]),
                true
            );
        } catch (Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'available' => false,
                'attempted' => false,
                'requires_client' => false,
                'mode' => 'none',
                'copies' => 1,
                'message' => 'No se pudo preparar el ticket de cierre: ' . trim((string) $exception->getMessage()),
                'url' => null,
                'cash_session_id' => $sessionId,
                'documento_numero' => '',
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>|null
     */
    private function buildCashCloseReportPayload(array $summary, string $mode): ?array
    {
        $sessionId = (int) ($summary['sesion_id'] ?? 0);
        $normalizedMode = $this->normalizeCashCloseReportMode($mode);
        if ($sessionId <= 0 || $normalizedMode === 'none') {
            return null;
        }

        $viewUrl = '';
        $downloadUrl = '';
        $filename = '';
        if ($normalizedMode === 'pdf_view') {
            $viewUrl = route('ventas.panel.cash.close.report', [
                'sesion' => $sessionId,
                'format' => 'pdf',
            ]);
        } elseif ($normalizedMode === 'pdf_download') {
            $downloadUrl = route('ventas.panel.cash.close.report', [
                'sesion' => $sessionId,
                'format' => 'pdf',
                'download' => 1,
            ]);
            $filename = 'cash-close-report-' . str_pad((string) $sessionId, 6, '0', STR_PAD_LEFT) . '.pdf';
        } elseif ($normalizedMode === 'excel_download') {
            $downloadUrl = route('ventas.panel.cash.close.report', [
                'sesion' => $sessionId,
                'format' => 'excel',
                'download' => 1,
            ]);
            $filename = 'cash-close-report-' . str_pad((string) $sessionId, 6, '0', STR_PAD_LEFT) . '.csv';
        }

        return [
            'mode' => $normalizedMode,
            'view_url' => $viewUrl,
            'download_url' => $downloadUrl,
            'filename' => $filename,
        ];
    }

    private function normalizeCashCloseReportMode(mixed $value): string
    {
        $mode = trim(Str::lower((string) $value));
        return match ($mode) {
            'pdf_view', 'pdf_download', 'excel_download', 'none' => $mode,
            'view', 'pdf' => 'pdf_view',
            'download', 'view_and_download' => 'pdf_download',
            default => 'none',
        };
    }

    private function buildCashClosePdfReportResponse(array $summary, string $title, bool $download): Response
    {
        $sessionId = (int) ($summary['sesion_id'] ?? 0);
        $filename = 'cash-close-report-' . str_pad((string) max(1, $sessionId), 6, '0', STR_PAD_LEFT) . '.pdf';
        $binary = $this->buildCashClosePdfBinary($this->collectCashCloseReportLines($summary, $title));

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"',
        ]);
    }

    private function buildCashCloseExcelReportResponse(array $summary, string $title, bool $download): Response
    {
        $sessionId = (int) ($summary['sesion_id'] ?? 0);
        $filename = 'cash-close-report-' . str_pad((string) max(1, $sessionId), 6, '0', STR_PAD_LEFT) . '.csv';
        $rows = $this->collectCashCloseCsvRows($summary, $title);

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return response('No se pudo generar el archivo CSV de cierre.', 500, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row, ';');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv === false ? '' : $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"',
        ]);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildCashClosePdfBinary(array $lines): string
    {
        $chunks = array_values(array_filter(array_chunk($lines, 52), static fn (array $chunk): bool => count($chunk) > 0));
        if ($chunks === []) {
            $chunks = [['Reporte de cierre de caja']];
        }

        $catalogObjectId = 1;
        $pagesObjectId = 2;
        $nextObjectId = 3;
        $pageObjectIds = [];
        $contentObjectIds = [];

        foreach ($chunks as $_chunk) {
            $pageObjectIds[] = $nextObjectId++;
            $contentObjectIds[] = $nextObjectId++;
        }
        $fontObjectId = $nextObjectId++;

        $objects = [];
        foreach ($chunks as $index => $chunk) {
            $contentId = $contentObjectIds[$index];
            $pageId = $pageObjectIds[$index];
            $stream = $this->buildCashClosePdfTextStream($chunk);
            $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $objects[$pageId] = '<< /Type /Page /Parent ' . $pagesObjectId . ' 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 ' . $fontObjectId . ' 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
        }

        $kids = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageObjectIds));
        $objects[$pagesObjectId] = '<< /Type /Pages /Kids [' . $kids . '] /Count ' . count($pageObjectIds) . ' >>';
        $objects[$catalogObjectId] = '<< /Type /Catalog /Pages ' . $pagesObjectId . ' 0 R >>';
        $objects[$fontObjectId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        ksort($objects);

        $maxObjectId = max(array_keys($objects));
        $pdf = "%PDF-1.4\n";
        $offsets = array_fill(0, $maxObjectId + 1, 0);
        for ($id = 1; $id <= $maxObjectId; $id++) {
            if (!isset($objects[$id])) {
                continue;
            }
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxObjectId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxObjectId; $id++) {
            if ($offsets[$id] > 0) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
            } else {
                $pdf .= "0000000000 00000 f \n";
            }
        }
        $pdf .= "trailer\n<< /Size " . ($maxObjectId + 1) . ' /Root ' . $catalogObjectId . " 0 R >>\n";
        $pdf .= "startxref\n" . $xrefPosition . "\n%%EOF";

        return $pdf;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildCashClosePdfTextStream(array $lines): string
    {
        $parts = [
            'BT',
            '/F1 10 Tf',
            '13 TL',
            '1 0 0 1 34 806 Tm',
        ];
        $hasText = false;

        foreach ($lines as $rawLine) {
            $line = trim((string) $rawLine);
            $wrapped = $this->wrapCashClosePdfLine($line === '' ? ' ' : $line, 92);
            foreach ($wrapped as $segment) {
                $encoded = $this->encodeCashClosePdfText($segment);
                if (!$hasText) {
                    $parts[] = '(' . $this->escapeCashClosePdfText($encoded) . ') Tj';
                    $hasText = true;
                } else {
                    $parts[] = 'T*';
                    $parts[] = '(' . $this->escapeCashClosePdfText($encoded) . ') Tj';
                }
            }
        }

        if (!$hasText) {
            $parts[] = '( ) Tj';
        }
        $parts[] = 'ET';

        return implode("\n", $parts);
    }

    /**
     * @return array<int, string>
     */
    private function collectCashCloseReportLines(array $summary, string $title): array
    {
        $opening = is_array($summary['apertura'] ?? null) ? $summary['apertura'] : [];
        $totals = is_array($summary['totales'] ?? null) ? $summary['totales'] : [];
        $methods = is_array($summary['totales_por_metodo'] ?? null) ? $summary['totales_por_metodo'] : [];
        $arqueo = is_array($summary['arqueo'] ?? null) ? $summary['arqueo'] : [];
        $facturas = is_array($summary['facturas'] ?? null) ? $summary['facturas'] : [];

        $lines = [
            $title,
            'Sesion #' . (int) ($summary['sesion_id'] ?? 0) . ' | Estado: ' . trim((string) ($summary['estado'] ?? 'N/D')),
            'Sucursal: ' . trim((string) ($summary['sucursal_label'] ?? 'N/D')),
            'Equipo: ' . trim((string) ($summary['equipo_label'] ?? $summary['equipo_codigo'] ?? 'N/D')),
            'Abierta: ' . trim((string) ($summary['abierta_en'] ?? 'N/D')),
            'Cerrada: ' . trim((string) ($summary['cerrada_en'] ?? 'N/D')),
            'Usuario apertura: ' . trim((string) ($summary['usuario_apertura_nombre'] ?? 'N/D')),
            'Usuario cierre: ' . trim((string) ($summary['usuario_cierre_nombre'] ?? 'N/D')),
            str_repeat('-', 90),
            'TOTALES',
            'Apertura total: ' . $this->formatCashCloseReportAmount($opening['total_ves'] ?? 0, 'VES'),
            'Ventas total: ' . $this->formatCashCloseReportAmount($totals['ventas_total_ves'] ?? 0, 'VES'),
            'Cobros total: ' . $this->formatCashCloseReportAmount($totals['cobros_total_ves'] ?? 0, 'VES'),
            'Cambio total: ' . $this->formatCashCloseReportAmount($totals['cambios_total_ves'] ?? 0, 'VES'),
            'Neto operacion: ' . $this->formatCashCloseReportAmount($totals['neto_operacion_ves'] ?? 0, 'VES'),
            'Teorico arqueo: ' . $this->formatCashCloseReportAmount($totals['teorico_arqueo_total_ves'] ?? 0, 'VES'),
            'Declarado total: ' . $this->formatCashCloseReportAmount($totals['declarado_total_ves'] ?? 0, 'VES'),
            'Diferencia total: ' . $this->formatCashCloseReportAmount($totals['diferencia_total_ves'] ?? 0, 'VES'),
            'Facturas emitidas: ' . (int) ($totals['facturas_emitidas'] ?? 0),
            'Pagos registrados: ' . (int) ($totals['pagos_registrados'] ?? 0),
            'Creditos emitidos: ' . (int) ($totals['creditos_emitidos_count'] ?? 0) . ' | Total: ' . $this->formatCashCloseReportAmount($totals['creditos_emitidos_total_usd'] ?? 0, 'USD'),
            'Abonos credito: ' . (int) ($totals['abonos_credito_count'] ?? 0) . ' | Total: ' . $this->formatCashCloseReportAmount($totals['abonos_credito_total_usd'] ?? 0, 'USD'),
            'Saldo credito pendiente: ' . $this->formatCashCloseReportAmount($totals['saldo_credito_pendiente_usd'] ?? 0, 'USD'),
            str_repeat('-', 90),
            'TOTALES POR MEDIO',
        ];

        foreach ($methods as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $payments = array_key_exists('cobros', (array) $row)
                ? (float) ($row['cobros'] ?? 0)
                : (float) ($row['monto_cobros'] ?? $row['monto_cobros_ventas'] ?? $row['cobros_ves'] ?? 0);
            $changes = array_key_exists('cambios', (array) $row)
                ? (float) ($row['cambios'] ?? 0)
                : (float) ($row['monto_cambios'] ?? $row['cambios_ves'] ?? 0);
            $net = array_key_exists('neto', (array) $row)
                ? (float) ($row['neto'] ?? 0)
                : (float) ($row['monto_neto'] ?? $row['neto_ves'] ?? 0);
            $label = trim((string) ($row['label'] ?? $row['nombre'] ?? 'Metodo'));
            $lines[] = sprintf(
                '%s | Cobros: %s | Cambio: %s | Neto: %s',
                $label,
                $this->formatCashCloseReportAmount($payments, $currency),
                $this->formatCashCloseReportAmount($changes, $currency),
                $this->formatCashCloseReportAmount($net, $currency),
            );
        }

        $lines[] = str_repeat('-', 90);
        $lines[] = 'ARQUEO';
        foreach ($arqueo as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $declared = (float) ($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0);
            $lines[] = sprintf(
                '%s | Teorico: %s | Declarado: %s | Dif: %s',
                trim((string) ($row['nombre'] ?? 'Saldo')),
                $this->formatCashCloseReportAmount($row['monto_teorico'] ?? 0, $currency),
                $this->formatCashCloseReportAmount($declared, $currency),
                $this->formatCashCloseReportAmount($row['diferencia_ves'] ?? 0, 'VES'),
            );
        }

        $lines[] = str_repeat('-', 90);
        $lines[] = 'FACTURAS EMITIDAS';
        foreach ($facturas as $row) {
            $lines[] = sprintf(
                '%s | %s | %s | %s',
                trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))),
                trim((string) ($row['cliente'] ?? 'Cliente no disponible')),
                trim((string) ($row['fecha_label'] ?? 'N/D')),
                $this->formatCashCloseReportAmount($row['total_ves'] ?? 0, 'VES'),
            );
        }

        $lines[] = str_repeat('-', 90);
        $lines[] = 'OBSERVACIONES';
        $lines[] = 'Apertura: ' . trim((string) ($summary['observaciones_apertura'] ?? 'Sin observacion'));
        $lines[] = 'Cierre: ' . trim((string) ($summary['observaciones_cierre'] ?? 'Sin observacion'));

        return $lines;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function collectCashCloseCsvRows(array $summary, string $title): array
    {
        $opening = is_array($summary['apertura'] ?? null) ? $summary['apertura'] : [];
        $totals = is_array($summary['totales'] ?? null) ? $summary['totales'] : [];
        $methods = is_array($summary['totales_por_metodo'] ?? null) ? $summary['totales_por_metodo'] : [];
        $arqueo = is_array($summary['arqueo'] ?? null) ? $summary['arqueo'] : [];
        $facturas = is_array($summary['facturas'] ?? null) ? $summary['facturas'] : [];

        $rows = [];
        $rows[] = ['Reporte cierre de caja', $title];
        $rows[] = ['Sesion', (string) (int) ($summary['sesion_id'] ?? 0)];
        $rows[] = ['Estado', trim((string) ($summary['estado'] ?? 'N/D'))];
        $rows[] = ['Sucursal', trim((string) ($summary['sucursal_label'] ?? 'N/D'))];
        $rows[] = ['Equipo', trim((string) ($summary['equipo_label'] ?? $summary['equipo_codigo'] ?? 'N/D'))];
        $rows[] = ['Abierta', trim((string) ($summary['abierta_en'] ?? 'N/D'))];
        $rows[] = ['Cerrada', trim((string) ($summary['cerrada_en'] ?? 'N/D'))];
        $rows[] = ['Usuario apertura', trim((string) ($summary['usuario_apertura_nombre'] ?? 'N/D'))];
        $rows[] = ['Usuario cierre', trim((string) ($summary['usuario_cierre_nombre'] ?? 'N/D'))];
        $rows[] = [];
        $rows[] = ['Totales', 'Moneda', 'Monto'];
        $rows[] = ['Apertura total', 'VES', $this->formatCashCloseReportNumber($opening['total_ves'] ?? 0)];
        $rows[] = ['Ventas total', 'VES', $this->formatCashCloseReportNumber($totals['ventas_total_ves'] ?? 0)];
        $rows[] = ['Cobros total', 'VES', $this->formatCashCloseReportNumber($totals['cobros_total_ves'] ?? 0)];
        $rows[] = ['Cambio total', 'VES', $this->formatCashCloseReportNumber($totals['cambios_total_ves'] ?? 0)];
        $rows[] = ['Neto operacion', 'VES', $this->formatCashCloseReportNumber($totals['neto_operacion_ves'] ?? 0)];
        $rows[] = ['Teorico arqueo', 'VES', $this->formatCashCloseReportNumber($totals['teorico_arqueo_total_ves'] ?? 0)];
        $rows[] = ['Declarado total', 'VES', $this->formatCashCloseReportNumber($totals['declarado_total_ves'] ?? 0)];
        $rows[] = ['Diferencia total', 'VES', $this->formatCashCloseReportNumber($totals['diferencia_total_ves'] ?? 0)];
        $rows[] = ['Creditos emitidos', 'USD', $this->formatCashCloseReportNumber($totals['creditos_emitidos_total_usd'] ?? 0)];
        $rows[] = ['Abonos credito', 'USD', $this->formatCashCloseReportNumber($totals['abonos_credito_total_usd'] ?? 0)];
        $rows[] = ['Saldo credito pendiente', 'USD', $this->formatCashCloseReportNumber($totals['saldo_credito_pendiente_usd'] ?? 0)];
        $rows[] = [];
        $rows[] = ['Totales por medio', 'Moneda', 'Cobros', 'Cambio', 'Neto'];
        foreach ($methods as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $payments = array_key_exists('cobros', (array) $row)
                ? (float) ($row['cobros'] ?? 0)
                : (float) ($row['monto_cobros'] ?? $row['monto_cobros_ventas'] ?? $row['cobros_ves'] ?? 0);
            $changes = array_key_exists('cambios', (array) $row)
                ? (float) ($row['cambios'] ?? 0)
                : (float) ($row['monto_cambios'] ?? $row['cambios_ves'] ?? 0);
            $net = array_key_exists('neto', (array) $row)
                ? (float) ($row['neto'] ?? 0)
                : (float) ($row['monto_neto'] ?? $row['neto_ves'] ?? 0);
            $rows[] = [
                trim((string) ($row['label'] ?? $row['nombre'] ?? 'Metodo')),
                $currency,
                $this->formatCashCloseReportNumber($payments),
                $this->formatCashCloseReportNumber($changes),
                $this->formatCashCloseReportNumber($net),
            ];
        }
        $rows[] = [];
        $rows[] = ['Arqueo', 'Moneda', 'Teorico', 'Declarado', 'Diferencia VES'];
        foreach ($arqueo as $row) {
            $currency = trim((string) ($row['moneda'] ?? 'VES'));
            $rows[] = [
                trim((string) ($row['nombre'] ?? 'Saldo')),
                $currency,
                $this->formatCashCloseReportNumber($row['monto_teorico'] ?? 0),
                $this->formatCashCloseReportNumber($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0),
                $this->formatCashCloseReportNumber($row['diferencia_ves'] ?? 0),
            ];
        }
        $rows[] = [];
        $rows[] = ['Facturas emitidas', 'Cliente', 'Fecha', 'Total VES'];
        foreach ($facturas as $row) {
            $rows[] = [
                trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))),
                trim((string) ($row['cliente'] ?? 'Cliente no disponible')),
                trim((string) ($row['fecha_label'] ?? 'N/D')),
                $this->formatCashCloseReportNumber($row['total_ves'] ?? 0),
            ];
        }
        $rows[] = [];
        $rows[] = ['Observaciones apertura', trim((string) ($summary['observaciones_apertura'] ?? 'Sin observacion'))];
        $rows[] = ['Observaciones cierre', trim((string) ($summary['observaciones_cierre'] ?? 'Sin observacion'))];

        return $rows;
    }

    private function formatDateTimeInDisplayTimezone(?string $value, string $format = 'd/m/Y h:i A'): ?string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        try {
            return Carbon::parse($text, 'UTC')
                ->setTimezone($this->displayTimezone())
                ->format($format);
        } catch (Throwable) {
            try {
                return Carbon::parse($text)
                    ->setTimezone($this->displayTimezone())
                    ->format($format);
            } catch (Throwable) {
                return null;
            }
        }
    }

    private function displayTimezone(): string
    {
        $configured = trim((string) config('app.display_timezone', 'America/Caracas'));

        return $configured !== '' ? $configured : 'America/Caracas';
    }

    private function formatCashCloseReportAmount(mixed $amount, string $currency = 'VES'): string
    {
        return trim($currency) . ' ' . number_format((float) $amount, 2, ',', '.');
    }

    private function formatCashCloseReportNumber(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    /**
     * @return array<int, string>
     */
    private function wrapCashClosePdfLine(string $line, int $maxChars): array
    {
        $line = trim(preg_replace('/\s+/u', ' ', $line) ?? '');
        if ($line === '') {
            return [' '];
        }
        if ($this->utf8Length($line) <= $maxChars) {
            return [$line];
        }

        $wrapped = [];
        $current = '';
        $words = preg_split('/\s+/u', $line) ?: [];
        foreach ($words as $word) {
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if ($this->utf8Length($candidate) <= $maxChars) {
                $current = $candidate;
                continue;
            }
            if ($current !== '') {
                $wrapped[] = $current;
                $current = '';
            }

            while ($this->utf8Length($word) > $maxChars) {
                $wrapped[] = $this->utf8Substring($word, 0, $maxChars);
                $word = $this->utf8Substring($word, $maxChars);
            }
            $current = $word;
        }
        if ($current !== '') {
            $wrapped[] = $current;
        }

        return $wrapped === [] ? [' '] : $wrapped;
    }

    private function utf8Length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return (int) mb_strlen($value, 'UTF-8');
        }

        return strlen($value);
    }

    private function utf8Substring(string $value, int $start, ?int $length = null): string
    {
        if (function_exists('mb_substr')) {
            return $length === null
                ? (string) mb_substr($value, $start, null, 'UTF-8')
                : (string) mb_substr($value, $start, $length, 'UTF-8');
        }

        return $length === null
            ? substr($value, $start)
            : substr($value, $start, $length);
    }

    private function encodeCashClosePdfText(string $value): string
    {
        $raw = str_replace(["\r", "\n", "\t"], ' ', $value);
        $encoded = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $raw);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $raw) ?? '';
        }

        return $encoded === '' ? ' ' : $encoded;
    }

    private function escapeCashClosePdfText(string $value): string
    {
        return str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            $value
        );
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

    private function guardPosAccess(Request $request): ?JsonResponse
    {
        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $roleNames = $this->resolveRoleNames($userId);

        if (!$this->hasAllowedPosRole($roleNames)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para operar el panel POS. Solo roles de caja autorizados.',
            ], 403);
        }

        if (!Schema::hasTable('pos_equipos')) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la tabla pos_equipos. Ejecuta migraciones para habilitar sesiones por equipo POS.',
            ], 503);
        }

        $equipo = $this->resolveOrCreatePosEquipo($request);
        if ($equipo !== null) {
            $request->attributes->set('pos_equipo', $equipo);

            return null;
        }

        if ((bool) $request->attributes->get('pos_equipo_inactivo', false)) {
            return response()->json([
                'ok' => false,
                'message' => 'Este equipo POS se encuentra inactivo y no puede operar ventas.',
            ], 423);
        }

        return response()->json([
            'ok' => false,
            'message' => 'Debes registrar o vincular este equipo POS para operar ventas.',
        ], 428);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readPosEquipoFromRequest(Request $request): ?array
    {
        $equipo = $request->attributes->get('pos_equipo');
        if (!is_array($equipo)) {
            return null;
        }
        $id = isset($equipo['id']) ? (int) $equipo['id'] : 0;
        if ($id <= 0) {
            return null;
        }

        $equipo['id'] = $id;
        $equipo['codigo'] = trim((string) ($equipo['codigo'] ?? ''));
        $equipo['nombre'] = trim((string) ($equipo['nombre'] ?? ''));
        $equipo['sucursal_id'] = isset($equipo['sucursal_id']) && $equipo['sucursal_id'] !== null
            ? (int) $equipo['sucursal_id']
            : null;

        return $equipo;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCurrentPosEquipo(Request $request): ?array
    {
        $cached = $this->readPosEquipoFromRequest($request);
        if ($cached !== null) {
            return $cached;
        }

        $equipo = $this->resolveOrCreatePosEquipo($request);
        if ($equipo !== null) {
            $request->attributes->set('pos_equipo', $equipo);
        }

        return $equipo;
    }

    private function resolveCurrentPosEquipoId(Request $request): ?int
    {
        $equipo = $this->resolveCurrentPosEquipo($request);
        if ($equipo === null) {
            return null;
        }

        return isset($equipo['id']) ? (int) $equipo['id'] : null;
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     */
    private function resolveCurrentPosBranchId(Request $request, ?array $equipo = null, mixed $user = null): ?int
    {
        $currentEquipo = is_array($equipo) ? $equipo : $this->resolveCurrentPosEquipo($request);
        if (is_array($currentEquipo) && isset($currentEquipo['sucursal_id']) && (int) $currentEquipo['sucursal_id'] > 0) {
            return (int) $currentEquipo['sucursal_id'];
        }

        $currentUser = $user ?? $request->user();
        if ($currentUser && isset($currentUser->sucursal_id) && (int) $currentUser->sucursal_id > 0) {
            return (int) $currentUser->sucursal_id;
        }

        return null;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function resolveTransferEquiposCatalog(?int $excludeEquipoId = null): \Illuminate\Support\Collection
    {
        if (!Schema::hasTable('pos_equipos')) {
            return collect();
        }

        $query = DB::table('pos_equipos as pe');
        if (Schema::hasColumn('pos_equipos', 'activo')) {
            $query->where('pe.activo', '=', 1);
        }

        $columns = [
            'pe.id',
            'pe.codigo',
            'pe.nombre',
        ];
        if (Schema::hasColumn('pos_equipos', 'activo')) {
            $columns[] = 'pe.activo';
        }
        if (Schema::hasColumn('pos_equipos', 'sucursal_id')) {
            $columns[] = 'pe.sucursal_id';
            if (Schema::hasTable('sucursales')) {
                $query->leftJoin('sucursales as s', 's.id', '=', 'pe.sucursal_id');
                if (Schema::hasColumn('sucursales', 'codigo')) {
                    $columns[] = 's.codigo as sucursal_codigo';
                }
                if (Schema::hasColumn('sucursales', 'nombre')) {
                    $columns[] = 's.nombre as sucursal_nombre';
                }
            }
        }

        return $query
            ->orderBy('pe.codigo')
            ->orderBy('pe.nombre')
            ->get($columns)
            ->map(static function (object $row) use ($excludeEquipoId): array {
                $id = (int) ($row->id ?? 0);
                $codigo = trim((string) ($row->codigo ?? ''));
                $nombre = trim((string) ($row->nombre ?? ''));
                $sucursalCodigo = trim((string) ($row->sucursal_codigo ?? ''));
                $sucursalNombre = trim((string) ($row->sucursal_nombre ?? ''));
                $branchLabel = trim(implode(' | ', array_values(array_filter([$sucursalCodigo, $sucursalNombre], static fn ($value): bool => $value !== ''))));
                $baseLabel = trim(implode(' | ', array_values(array_filter([$codigo, $nombre], static fn ($value): bool => $value !== ''))));
                $fullLabel = $branchLabel !== '' ? ($baseLabel . ' (' . $branchLabel . ')') : $baseLabel;

                return [
                    'id' => $id,
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'sucursal_id' => isset($row->sucursal_id) && $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
                    'sucursal_codigo' => $sucursalCodigo !== '' ? $sucursalCodigo : null,
                    'sucursal_nombre' => $sucursalNombre !== '' ? $sucursalNombre : null,
                    'activo' => isset($row->activo) ? (bool) $row->activo : true,
                    'label' => $fullLabel !== '' ? $fullLabel : ('Equipo #' . $id),
                    'is_current' => $excludeEquipoId !== null && $excludeEquipoId > 0 ? $id === $excludeEquipoId : false,
                ];
            })
            ->values();
    }

    private function resolvePosDeviceToken(Request $request): ?string
    {
        $candidates = [
            $request->header(self::POS_DEVICE_HEADER),
            $request->header(Str::lower(self::POS_DEVICE_HEADER)),
            $request->input('pos_equipo_token'),
        ];

        foreach ($candidates as $candidate) {
            $token = trim((string) $candidate);
            if ($token === '') {
                continue;
            }
            if (!preg_match('/^[A-Za-z0-9._:-]{24,128}$/', $token)) {
                continue;
            }

            return $token;
        }

        return null;
    }

    private function generatePosEquipoCode(): string
    {
        $attempts = 0;
        do {
            $attempts++;
            $candidate = 'CAJA-' . Str::upper(Str::random(4));
            if (!Schema::hasTable('pos_equipos')) {
                return $candidate;
            }
            $exists = DB::table('pos_equipos')->where('codigo', '=', $candidate)->exists();
            if (!$exists) {
                return $candidate;
            }
        } while ($attempts < 12);

        return 'CAJA-' . strtoupper(substr(sha1((string) microtime(true)), 0, 4));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveOrCreatePosEquipo(Request $request): ?array
    {
        return $this->equipoRegistry->resolve($request);
    }

    private function ensureSaleEquipoAccess(Request $request, int $saleId, bool $adoptIfNull = false): ?JsonResponse
    {
        if ($saleId <= 0 || !Schema::hasTable('ventas') || !Schema::hasColumn('ventas', 'equipo_id')) {
            return null;
        }

        $equipoId = $this->resolveCurrentPosEquipoId($request);
        if ($equipoId === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver el equipo POS de esta sesion.',
            ], 428);
        }

        $sale = DB::table('ventas')
            ->where('id', '=', $saleId)
            ->first(['id', 'equipo_id', 'estado', 'updated_at']);
        if ($sale === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La venta solicitada no existe.',
            ], 404);
        }

        $saleEquipoId = $sale->equipo_id !== null ? (int) $sale->equipo_id : null;
        if ($saleEquipoId === null && $adoptIfNull) {
            DB::table('ventas')
                ->where('id', '=', $saleId)
                ->whereNull('equipo_id')
                ->update([
                    'equipo_id' => $equipoId,
                    'updated_at' => now(),
                ]);

            return null;
        }

        if ($saleEquipoId !== null && $saleEquipoId !== $equipoId) {
            return response()->json([
                'ok' => false,
                'message' => 'Esta venta pertenece a otro equipo POS y no esta disponible en este dispositivo.',
            ], 423);
        }

        return null;
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    private function hasAllowedPosRole(array $roleNames): bool
    {
        return $this->userAccess->canUsePos($roleNames);
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    private function hasAdminRole(array $roleNames): bool
    {
        return $this->userAccess->hasAdministrativeAccess($roleNames);
    }

    private function hasStrictAdminRole(array $roleNames): bool
    {
        return $this->userAccess->hasAnyRole($roleNames, ['admin']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveAdminUserByPassword(string $plainPassword): ?array
    {
        return $this->adminCredentialResolver->resolveAdminUserByPassword($plainPassword);
    }

    /**
     * @return array<string, int|bool>
     */
    private function registerSecureExitFailedAttempt(int $userId): array
    {
        $currentAttempts = 0;
        if ($userId <= 0 || !Schema::hasTable('users')) {
            return [
                'attempts' => 1,
                'remaining_attempts' => max(0, self::POS_SECURE_EXIT_MAX_ATTEMPTS - 1),
                'deactivated' => false,
            ];
        }

        $columns = array_flip(Schema::getColumnListing('users'));
        $select = ['id'];
        if (isset($columns['failed_attempts'])) {
            $select[] = 'failed_attempts';
        }
        if (isset($columns['status'])) {
            $select[] = 'status';
        }

        $row = DB::table('users')->where('id', '=', $userId)->first($select);
        if ($row === null) {
            return [
                'attempts' => 1,
                'remaining_attempts' => max(0, self::POS_SECURE_EXIT_MAX_ATTEMPTS - 1),
                'deactivated' => false,
            ];
        }

        $currentAttempts = isset($row->failed_attempts) ? (int) $row->failed_attempts : 0;
        $nextAttempts = $currentAttempts + 1;
        $remainingAttempts = max(0, self::POS_SECURE_EXIT_MAX_ATTEMPTS - $nextAttempts);
        $deactivated = false;

        $updateData = [];
        if (isset($columns['failed_attempts'])) {
            $updateData['failed_attempts'] = $nextAttempts;
        }
        if (isset($columns['status']) && $nextAttempts >= self::POS_SECURE_EXIT_MAX_ATTEMPTS) {
            $updateData['status'] = 'inactive';
            $deactivated = true;
        }
        if (isset($columns['locked_until']) && $deactivated) {
            $updateData['locked_until'] = null;
        }

        if ($updateData !== []) {
            DB::table('users')->where('id', '=', $userId)->update($updateData);
        }

        return [
            'attempts' => $nextAttempts,
            'remaining_attempts' => $remainingAttempts,
            'deactivated' => $deactivated,
        ];
    }

    private function clearSecureExitFailedAttempts(int $userId): void
    {
        if ($userId <= 0 || !Schema::hasTable('users')) {
            return;
        }

        $columns = array_flip(Schema::getColumnListing('users'));
        $updateData = [];
        if (isset($columns['failed_attempts'])) {
            $updateData['failed_attempts'] = 0;
        }
        if (isset($columns['locked_until'])) {
            $updateData['locked_until'] = null;
        }

        if ($updateData !== []) {
            DB::table('users')->where('id', '=', $userId)->update($updateData);
        }
    }

    /**
     * @param  array<string, mixed>  $deniedPayload
     * @return array<string, mixed>|JsonResponse
     */
    private function authorizePosPrivilegedMutation(
        Request $request,
        string $adminPassword,
        string $requiredPasswordMessage,
        string $deniedAuditAction,
        string $deniedAuditDetail,
        array $deniedPayload = [],
        ?string $approvalActionKey = null,
        array $approvalPayload = [],
        ?string $approvalContextKey = null
    ) {
        $user = $request->user();
        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para completar esta accion.',
            ], 401);
        }

        if (Schema::hasColumn('users', 'status') && trim((string) ($user->status ?? '')) === 'inactive') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'ok' => false,
                'force_logout' => true,
                'message' => 'Tu usuario se encuentra inactivo. Contacta a un administrador.',
                'redirect_url' => route('login'),
            ], 423);
        }

        $userId = (int) $user->id;
        $roleNames = $this->resolveRoleNames($userId);
        if ($this->hasStrictAdminRole($roleNames)) {
            $this->clearSecureExitFailedAttempts($userId);

            return [
                'authorized_by_admin_user_id' => $userId,
                'authorization_source' => 'admin_direct',
            ];
        }

        $approvalRequestId = (int) $request->integer('approval_request_id', 0);
        if ($approvalActionKey !== null && $approvalRequestId > 0) {
            $approvedRequest = $this->posAdminApprovals->validateApprovedRequest(
                $approvalRequestId,
                $approvalActionKey,
                $userId,
                $this->resolveCurrentPosEquipoId($request),
                $approvalPayload,
                $approvalContextKey
            );

            if ($approvedRequest instanceof \App\Models\PosAdminRequest) {
                $this->clearSecureExitFailedAttempts($userId);

                return [
                    'authorized_by_admin_user_id' => (int) ($approvedRequest->approved_by_user_id ?? 0),
                    'authorization_source' => 'approval_request',
                    'approval_request_id' => (int) $approvedRequest->id,
                ];
            }

            return response()->json([
                'ok' => false,
                'message' => 'La aprobacion remota ya no es valida para esta accion. Solicita una nueva autorizacion.',
            ], 422);
        }

        $password = trim($adminPassword);
        if ($password === '') {
            return response()->json([
                'ok' => false,
                'deactivated' => false,
                'remaining_attempts' => self::POS_SECURE_EXIT_MAX_ATTEMPTS,
                'message' => $requiredPasswordMessage,
            ], 422);
        }

        $adminUser = $this->resolveAdminUserByPassword($password);
        if ($adminUser === null) {
            $attemptState = $this->registerSecureExitFailedAttempt($userId);
            $this->writePosSecurityAudit(
                $request,
                $deniedAuditAction,
                $deniedAuditDetail,
                array_merge($deniedPayload, [
                    'attempts' => $attemptState['attempts'],
                    'remaining_attempts' => $attemptState['remaining_attempts'],
                    'deactivated' => $attemptState['deactivated'],
                ])
            );

            if ($attemptState['deactivated']) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return response()->json([
                    'ok' => false,
                    'deactivated' => true,
                    'force_logout' => true,
                    'message' => 'Clave admin incorrecta. Tu usuario fue inactivado por seguridad.',
                    'redirect_url' => route('login'),
                ], 423);
            }

            return response()->json([
                'ok' => false,
                'deactivated' => false,
                'remaining_attempts' => $attemptState['remaining_attempts'],
                'message' => 'Clave admin incorrecta. Intentos restantes: ' . $attemptState['remaining_attempts'] . '.',
            ], 422);
        }

        $this->clearSecureExitFailedAttempts($userId);

        return [
            'authorized_by_admin_user_id' => (int) ($adminUser['id'] ?? 0),
            'authorization_source' => 'admin_password',
        ];
    }

    /**
     * @param  array<string, mixed>  $authorization
     */
    private function consumeApprovalAuthorization(array $authorization): void
    {
        if (($authorization['authorization_source'] ?? '') !== 'approval_request') {
            return;
        }

        $requestId = isset($authorization['approval_request_id']) ? (int) $authorization['approval_request_id'] : 0;
        if ($requestId <= 0) {
            return;
        }

        $this->posAdminApprovals->consumeApprovedRequest($requestId);
    }

    private function resolveDefaultActiveWarehouseId(?int $branchId = null): ?int
    {
        if (!Schema::hasTable('almacenes')) {
            return null;
        }

        $query = DB::table('almacenes');
        if (Schema::hasColumn('almacenes', 'activo')) {
            $query->where('activo', '=', 1);
        }
        if ($branchId !== null && $branchId > 0 && Schema::hasColumn('almacenes', 'sucursal_id')) {
            $query->where('sucursal_id', '=', $branchId);
        }
        if (Schema::hasColumn('almacenes', 'predeterminado')) {
            $query->orderByDesc('predeterminado');
        }
        if (Schema::hasColumn('almacenes', 'principal')) {
            $query->orderByDesc('principal');
        }
        if (Schema::hasColumn('almacenes', 'es_principal')) {
            $query->orderByDesc('es_principal');
        }
        if (Schema::hasColumn('almacenes', 'orden')) {
            $query->orderBy('orden');
        }
        if (Schema::hasColumn('almacenes', 'nombre')) {
            $query->orderBy('nombre');
        }
        $query->orderBy('id');

        $warehouseId = $query->value('id');
        if ($warehouseId !== null) {
            return (int) $warehouseId;
        }

        if ($branchId !== null && $branchId > 0 && Schema::hasColumn('almacenes', 'sucursal_id')) {
            $fallback = DB::table('almacenes');
            if (Schema::hasColumn('almacenes', 'activo')) {
                $fallback->where('activo', '=', 1);
            }
            if (Schema::hasColumn('almacenes', 'predeterminado')) {
                $fallback->orderByDesc('predeterminado');
            }
            if (Schema::hasColumn('almacenes', 'principal')) {
                $fallback->orderByDesc('principal');
            }
            if (Schema::hasColumn('almacenes', 'es_principal')) {
                $fallback->orderByDesc('es_principal');
            }
            if (Schema::hasColumn('almacenes', 'orden')) {
                $fallback->orderBy('orden');
            }
            if (Schema::hasColumn('almacenes', 'nombre')) {
                $fallback->orderBy('nombre');
            }
            $fallback->orderBy('id');

            $fallbackId = $fallback->value('id');
            if ($fallbackId !== null) {
                return (int) $fallbackId;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function resolveRoleNames(?int $userId): array
    {
        return $this->userAccess->resolveRoleNames($userId);
    }

    /**
     * @return array<string, mixed>
     */
    private function currentEquipoUsesCashRegister(Request $request): bool
    {
        return $this->equipoUsesCashRegister($this->resolveCurrentPosEquipo($request));
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     */
    private function equipoUsesCashRegister(?array $equipo): bool
    {
        if (!is_array($equipo)) {
            return true;
        }

        if (!array_key_exists('usa_caja_registradora', $equipo)) {
            return true;
        }

        return (bool) $equipo['usa_caja_registradora'];
    }

    private function currentEquipoAutoOpenCash(Request $request): bool
    {
        return $this->equipoAutoOpenCash($this->resolveCurrentPosEquipo($request));
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     */
    private function equipoAutoOpenCash(?array $equipo): bool
    {
        if (!is_array($equipo)) {
            return false;
        }

        return (bool) ($equipo['apertura_automatica'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $movementSummary
     * @return array<string, mixed>|JsonResponse
     */
    private function resolveCashSessionForSale(Request $request, array $movementSummary): array|JsonResponse
    {
        $cash = $this->readCashState($request);
        if (!$this->currentEquipoUsesCashRegister($request)) {
            return [
                'state' => $cash,
                'session_id' => null,
            ];
        }

        if (!($movementSummary['requires_cash_session'] ?? false)) {
            return [
                'state' => $cash,
                'session_id' => ($cash['abierta'] ?? false) && isset($cash['sesion_id'])
                    ? (int) $cash['sesion_id']
                    : null,
            ];
        }

        if (!($cash['abierta'] ?? false) && $this->currentEquipoAutoOpenCash($request)) {
            $cash = $this->openAutomaticCashSession($request) ?? $this->readCashState($request);
        }

        if (!($cash['abierta'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes abrir caja antes de registrar pagos o cambio en efectivo.',
            ], 409);
        }

        $cashSessionId = isset($cash['sesion_id']) ? (int) $cash['sesion_id'] : null;
        if ($this->supportsPersistentCashSessions() && ($cashSessionId === null || $cashSessionId <= 0)) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver la sesion de caja activa para este equipo.',
            ], 409);
        }

        return [
            'state' => $cash,
            'session_id' => $cashSessionId,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function openAutomaticCashSession(Request $request): ?array
    {
        if (!$this->currentEquipoUsesCashRegister($request)) {
            return $this->readCashState($request);
        }

        $current = $this->readCashState($request);
        if ($current['abierta'] ?? false) {
            return $current;
        }

        $user = $request->user();
        $equipo = $this->readPosEquipoFromRequest($request);
        $branchId = $this->resolveCurrentPosBranchId($request, $equipo, $user);
        $openingRows = array_map(
            static fn (array $method): array => [
                ...$method,
                'monto' => 0.0,
                'monto_ves' => 0.0,
                'tasa_ves' => $method['moneda'] === 'VES' ? 1.0 : null,
            ],
            $this->listCashOperationalMethods(true)
        );
        if ($this->supportsPersistentCashSessions()) {
            $equipoId = $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
            if ($equipoId === null || $equipoId <= 0) {
                return null;
            }

            try {
                $sessionId = DB::transaction(function () use ($request, $user, $equipoId, $branchId, $openingRows): int {
                    $sessionId = (int) DB::table('pos_caja_sesiones')->insertGetId([
                        'sucursal_id' => $branchId,
                        'equipo_id' => $equipoId,
                        'usuario_apertura_id' => $user ? (int) $user->id : null,
                        'usuario_cierre_id' => null,
                        'estado' => 'abierta',
                        'abierta_en' => now(),
                        'cerrada_en' => null,
                        'monto_apertura_bs' => number_format(0, 2, '.', ''),
                        'monto_apertura_usd' => number_format(0, 2, '.', ''),
                        'monto_apertura_pago_movil' => number_format(0, 2, '.', ''),
                        'monto_apertura_usd_tasa_ves' => null,
                        'monto_apertura_usd_ves' => number_format(0, 2, '.', ''),
                        'monto_apertura_total_ves' => number_format(0, 2, '.', ''),
                        'ventas_emitidas' => 0,
                        'pagos_registrados' => 0,
                        'monto_vendido_ves' => number_format(0, 2, '.', ''),
                        'monto_cierre_declarado_ves' => null,
                        'monto_teorico_ves' => null,
                        'diferencia_ves' => null,
                        'moneda' => 'VES',
                        'observaciones_apertura' => 'Apertura automatica por venta con efectivo.',
                        'observaciones_cierre' => null,
                        'meta_json' => json_encode([
                            'source' => 'ventas.panel.automatico',
                            'host' => $request->getHost(),
                            'apertura_detalles' => $openingRows,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($sessionId > 0) {
                        $this->persistCashSessionOpeningDetails($sessionId, $openingRows);
                    }

                    return $sessionId;
                });

                $request->session()->put(self::POS_CASH_SESSION_KEY, [
                    'abierta' => true,
                    'sesion_id' => $sessionId,
                    'equipo_id' => $equipoId,
                    'abierta_en' => now()->format('Y-m-d H:i:s'),
                ]);
            } catch (QueryException) {
                return null;
            }

            return $this->readCashState($request);
        }

        $request->session()->put(self::POS_CASH_SESSION_KEY, [
            'abierta' => true,
            'usuario_id' => $user ? (int) $user->id : null,
            'usuario_nombre' => $user ? trim((string) ($user->name ?? $user->username ?? $user->email ?? '')) : null,
            'sucursal_id' => $branchId,
            'equipo_id' => $equipo !== null ? (int) ($equipo['id'] ?? 0) : null,
            'equipo_codigo' => $equipo !== null ? trim((string) ($equipo['codigo'] ?? '')) : null,
            'abierta_en' => now()->format('Y-m-d H:i:s'),
            'monto_apertura' => 0,
            'monto_apertura_bs' => 0,
            'monto_apertura_usd' => 0,
            'monto_apertura_pago_movil' => 0,
            'monto_apertura_usd_tasa_ves' => null,
            'monto_apertura_usd_ves' => 0,
            'apertura_detalles' => [],
            'moneda' => 'VES',
            'ventas_emitidas' => 0,
            'pagos_registrados' => 0,
            'monto_vendido' => 0,
            'observaciones_apertura' => 'Apertura automatica por venta con efectivo.',
            'cerrada_en' => null,
            'observaciones_cierre' => null,
        ]);

        return $this->readCashState($request);
    }

    private function readCashState(Request $request, bool $includeCloseSummary = false): array
    {
        if (!$this->currentEquipoUsesCashRegister($request)) {
            $request->session()->forget(self::POS_CASH_SESSION_KEY);

            return $this->disabledCashState($request, $includeCloseSummary);
        }

        if ($this->supportsPersistentCashSessions()) {
            $sessionRow = $this->findOpenCashSession($request);
            if ($sessionRow === null) {
                $sessionRow = $this->findLatestCashSession($request);
            }
            if ($sessionRow === null) {
                $request->session()->forget(self::POS_CASH_SESSION_KEY);

                return $this->emptyCashState($request, $includeCloseSummary);
            }

            $state = $this->formatCashStateFromPersistentSession($request, $sessionRow, $includeCloseSummary);
            $request->session()->put(self::POS_CASH_SESSION_KEY, [
                'abierta' => (bool) ($state['abierta'] ?? false),
                'sesion_id' => isset($state['sesion_id']) ? (int) $state['sesion_id'] : null,
                'equipo_id' => isset($state['equipo_id']) ? (int) $state['equipo_id'] : null,
                'abierta_en' => $state['abierta_en'] ?? null,
                'cerrada_en' => $state['cerrada_en'] ?? null,
            ]);

            return $state;
        }

        return $this->readLegacyCashState($request, $includeCloseSummary);
    }

    private function supportsPersistentCashSessions(): bool
    {
        return Schema::hasTable('pos_caja_sesiones');
    }

    private function findOpenCashSession(Request $request): ?object
    {
        if (!$this->supportsPersistentCashSessions()) {
            return null;
        }

        $equipoId = $this->resolveCurrentPosEquipoId($request);
        if ($equipoId === null || $equipoId <= 0) {
            return null;
        }

        return DB::table('pos_caja_sesiones')
            ->where('equipo_id', '=', $equipoId)
            ->where('estado', '=', 'abierta')
            ->orderByDesc('id')
            ->first();
    }

    private function findLatestCashSession(Request $request): ?object
    {
        if (!$this->supportsPersistentCashSessions()) {
            return null;
        }

        $equipoId = $this->resolveCurrentPosEquipoId($request);
        if ($equipoId === null || $equipoId <= 0) {
            return null;
        }

        return DB::table('pos_caja_sesiones')
            ->where('equipo_id', '=', $equipoId)
            ->orderByDesc('id')
            ->first();
    }

    private function resolveAccessibleCashSession(Request $request, int $sessionId): ?object
    {
        if ($sessionId <= 0 || !$this->supportsPersistentCashSessions()) {
            return null;
        }

        $query = DB::table('pos_caja_sesiones')->where('id', '=', $sessionId);
        $roleNames = $this->resolveRoleNames($request->user() ? (int) $request->user()->id : null);
        if (!$this->hasAdminRole($roleNames)) {
            $equipoId = $this->resolveCurrentPosEquipoId($request);
            if ($equipoId === null || $equipoId <= 0) {
                return null;
            }
            $query->where('equipo_id', '=', $equipoId);
        }

        return $query->first();
    }

    private function resolveCashBranchLabel(?int $branchId): ?string
    {
        if ($branchId === null || $branchId <= 0 || !Schema::hasTable('sucursales')) {
            return null;
        }

        $row = DB::table('sucursales')
            ->where('id', '=', $branchId)
            ->first(['codigo', 'nombre']);
        if ($row === null) {
            return null;
        }

        return trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->codigo ?? '')),
            trim((string) ($row->nombre ?? '')),
        ]))), ' |');
    }

    private function resolveCashEquipoCode(int $equipoId): ?string
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $code = DB::table('pos_equipos')->where('id', '=', $equipoId)->value('codigo');

        return trim((string) $code) !== '' ? trim((string) $code) : null;
    }

    private function resolveCashEquipoLabel(int $equipoId): ?string
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }

        $row = DB::table('pos_equipos')
            ->where('id', '=', $equipoId)
            ->first(['codigo', 'nombre']);
        if ($row === null) {
            return null;
        }

        return trim(implode(' | ', array_values(array_filter([
            trim((string) ($row->codigo ?? '')),
            trim((string) ($row->nombre ?? '')),
        ]))), ' |');
    }

    private function resolveCashUserDisplayName(?int $userId): ?string
    {
        if ($userId === null || $userId <= 0 || !Schema::hasTable('users')) {
            return null;
        }

        $query = DB::table('users')->where('id', '=', $userId);
        $columns = ['id'];
        if (Schema::hasColumn('users', 'first_name')) {
            $columns[] = 'first_name';
        }
        if (Schema::hasColumn('users', 'last_name')) {
            $columns[] = 'last_name';
        }
        if (Schema::hasColumn('users', 'username')) {
            $columns[] = 'username';
        }
        if (Schema::hasColumn('users', 'email')) {
            $columns[] = 'email';
        }
        $row = $query->first($columns);
        if ($row === null) {
            return null;
        }

        $fullName = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
        if ($fullName !== '') {
            return $fullName;
        }
        $username = trim((string) ($row->username ?? ''));
        if ($username !== '') {
            return $username;
        }
        $email = trim((string) ($row->email ?? ''));
        if ($email !== '') {
            return $email;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCashStateFromPersistentSession(Request $request, object $sessionRow, bool $includeCloseSummary = false): array
    {
        $isOpen = trim((string) ($sessionRow->estado ?? '')) === 'abierta';
        $openingBs = round((float) ($sessionRow->monto_apertura_bs ?? 0), 2);
        $openingUsd = round((float) ($sessionRow->monto_apertura_usd ?? 0), 2);
        $openingMobile = round((float) ($sessionRow->monto_apertura_pago_movil ?? 0), 2);
        $openingUsdRateVes = $sessionRow->monto_apertura_usd_tasa_ves !== null
            ? round((float) $sessionRow->monto_apertura_usd_tasa_ves, 2)
            : null;
        $openingUsdVes = round((float) ($sessionRow->monto_apertura_usd_ves ?? 0), 2);
        $openingTotal = round((float) ($sessionRow->monto_apertura_total_ves ?? 0), 2);
        $soldAmount = round((float) ($sessionRow->monto_vendido_ves ?? 0), 2);
        $cashCurrency = $this->normalizeCurrency((string) ($sessionRow->moneda ?? 'VES'));
        $openingDetailRows = [];
        foreach ($this->loadCashSessionDetailRows((int) ($sessionRow->id ?? 0)) as $detailRow) {
            $snapshot = is_array($detailRow['meta']['method'] ?? null) ? $detailRow['meta']['method'] : [];
            $amount = round((float) ($detailRow['monto_apertura'] ?? 0), 2);
            if ($amount <= 0 && !((bool) ($snapshot['usa_en_apertura_caja'] ?? false))) {
                continue;
            }

            $name = trim((string) ($snapshot['nombre'] ?? ''));
            if ($name === '') {
                $name = 'Metodo #' . (int) ($detailRow['metodo_pago_id'] ?? 0);
            }

            $openingDetailRows[] = [
                'metodo_pago_id' => (int) ($detailRow['metodo_pago_id'] ?? 0),
                'nombre' => $name,
                'tipo' => trim((string) ($snapshot['tipo'] ?? '')),
                'moneda' => $this->normalizeCurrency((string) ($detailRow['moneda'] ?? ($snapshot['moneda'] ?? 'VES'))),
                'orden_caja' => (int) ($detailRow['orden_caja'] ?? $snapshot['orden_caja'] ?? 0),
                'abre_gaveta' => (bool) ($snapshot['abre_gaveta'] ?? false),
                'monto' => $amount,
                'monto_label' => number_format($amount, 2, ',', '.'),
                'monto_ves' => round((float) ($detailRow['monto_apertura_ves'] ?? 0), 2),
                'monto_ves_label' => number_format((float) ($detailRow['monto_apertura_ves'] ?? 0), 2, ',', '.'),
                'tasa_ves' => $detailRow['tasa_apertura_ves'] ?? null,
                'tasa_ves_label' => isset($detailRow['tasa_apertura_ves']) && $detailRow['tasa_apertura_ves'] !== null
                    ? number_format((float) $detailRow['tasa_apertura_ves'], 2, ',', '.')
                    : null,
            ];
        }

        $equipo = $this->readPosEquipoFromRequest($request);
        $equipoId = $sessionRow->equipo_id !== null ? (int) $sessionRow->equipo_id : null;
        $equipoCodigo = $equipo !== null
            ? trim((string) ($equipo['codigo'] ?? ''))
            : '';
        if ($equipoCodigo === '' && $equipoId !== null && $equipoId > 0 && Schema::hasTable('pos_equipos')) {
            $equipoCodigo = trim((string) DB::table('pos_equipos')->where('id', '=', $equipoId)->value('codigo'));
        }

        $openUserId = $sessionRow->usuario_apertura_id !== null ? (int) $sessionRow->usuario_apertura_id : null;
        $displayUser = $this->resolveCashUserDisplayName($openUserId);

        $state = [
            'habilitada' => true,
            'usa_caja_registradora' => true,
            'apertura_automatica' => $this->currentEquipoAutoOpenCash($request),
            'abierta' => $isOpen,
            'sesion_id' => (int) ($sessionRow->id ?? 0),
            'abierta_en' => $this->formatDateTimeInDisplayTimezone(isset($sessionRow->abierta_en) ? (string) $sessionRow->abierta_en : null, 'Y-m-d h:i:s A'),
            'cerrada_en' => $this->formatDateTimeInDisplayTimezone(isset($sessionRow->cerrada_en) ? (string) $sessionRow->cerrada_en : null, 'Y-m-d h:i:s A'),
            'usuario_id' => $openUserId,
            'usuario_nombre' => $displayUser,
            'sucursal_id' => $sessionRow->sucursal_id !== null ? (int) $sessionRow->sucursal_id : null,
            'equipo_id' => $equipoId,
            'equipo_codigo' => $equipoCodigo !== '' ? $equipoCodigo : null,
            'monto_apertura' => number_format($openingTotal, 2, '.', ''),
            'monto_apertura_label' => number_format($openingTotal, 2, ',', '.'),
            'monto_apertura_bs' => number_format($openingBs, 2, '.', ''),
            'monto_apertura_bs_label' => number_format($openingBs, 2, ',', '.'),
            'monto_apertura_usd' => number_format($openingUsd, 2, '.', ''),
            'monto_apertura_usd_label' => number_format($openingUsd, 2, ',', '.'),
            'monto_apertura_pago_movil' => number_format($openingMobile, 2, '.', ''),
            'monto_apertura_pago_movil_label' => number_format($openingMobile, 2, ',', '.'),
            'monto_apertura_usd_tasa_ves' => $openingUsdRateVes !== null ? number_format($openingUsdRateVes, 2, '.', '') : null,
            'monto_apertura_usd_tasa_ves_label' => $openingUsdRateVes !== null ? number_format($openingUsdRateVes, 2, ',', '.') : null,
            'monto_apertura_usd_ves' => number_format($openingUsdVes, 2, '.', ''),
            'monto_apertura_usd_ves_label' => number_format($openingUsdVes, 2, ',', '.'),
            'apertura_detalles' => $openingDetailRows,
            'monto_vendido' => number_format($soldAmount, 2, '.', ''),
            'monto_vendido_label' => number_format($soldAmount, 2, ',', '.'),
            'moneda' => $cashCurrency,
            'ventas_emitidas' => (int) ($sessionRow->ventas_emitidas ?? 0),
            'pagos_registrados' => (int) ($sessionRow->pagos_registrados ?? 0),
            'observaciones_apertura' => $sessionRow->observaciones_apertura !== null ? trim((string) $sessionRow->observaciones_apertura) : null,
            'observaciones_cierre' => $sessionRow->observaciones_cierre !== null ? trim((string) $sessionRow->observaciones_cierre) : null,
            'saldo_teorico' => number_format($openingTotal + $soldAmount, 2, '.', ''),
            'saldo_teorico_label' => number_format($openingTotal + $soldAmount, 2, ',', '.'),
        ];
        if ($includeCloseSummary) {
            try {
                $state['cierre'] = $this->resolveStoredOrLiveCashCloseSummary($request, $sessionRow);
            } catch (Throwable $exception) {
                logger()->error('POS caja: no se pudo construir el resumen de cierre.', [
                    'sesion_id' => (int) ($sessionRow->id ?? 0),
                    'equipo_id' => $equipoId,
                    'user_id' => $request->user() ? (int) $request->user()->id : null,
                    'message' => $exception->getMessage(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                ]);
                $state['cierre'] = null;
            }
        }

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    private function disabledCashState(Request $request, bool $includeCloseSummary = false): array
    {
        $equipo = $this->readPosEquipoFromRequest($request);

        $state = [
            'habilitada' => false,
            'usa_caja_registradora' => false,
            'apertura_automatica' => $equipo !== null ? (bool) ($equipo['apertura_automatica'] ?? false) : false,
            'abierta' => false,
            'sesion_id' => null,
            'abierta_en' => null,
            'cerrada_en' => null,
            'usuario_id' => null,
            'usuario_nombre' => null,
            'sucursal_id' => $equipo !== null && isset($equipo['sucursal_id']) ? (int) $equipo['sucursal_id'] : null,
            'equipo_id' => $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null,
            'equipo_codigo' => $equipo !== null ? trim((string) ($equipo['codigo'] ?? '')) : null,
            'monto_apertura' => number_format(0, 2, '.', ''),
            'monto_apertura_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_bs' => number_format(0, 2, '.', ''),
            'monto_apertura_bs_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_usd' => number_format(0, 2, '.', ''),
            'monto_apertura_usd_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_pago_movil' => number_format(0, 2, '.', ''),
            'monto_apertura_pago_movil_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_usd_tasa_ves' => null,
            'monto_apertura_usd_tasa_ves_label' => null,
            'monto_apertura_usd_ves' => number_format(0, 2, '.', ''),
            'monto_apertura_usd_ves_label' => number_format(0, 2, ',', '.'),
            'apertura_detalles' => [],
            'monto_vendido' => number_format(0, 2, '.', ''),
            'monto_vendido_label' => number_format(0, 2, ',', '.'),
            'moneda' => 'VES',
            'ventas_emitidas' => 0,
            'pagos_registrados' => 0,
            'observaciones_apertura' => null,
            'observaciones_cierre' => null,
            'saldo_teorico' => number_format(0, 2, '.', ''),
            'saldo_teorico_label' => number_format(0, 2, ',', '.'),
        ];
        if ($includeCloseSummary) {
            $state['cierre'] = null;
        }

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyCashState(Request $request, bool $includeCloseSummary = false): array
    {
        $equipo = $this->readPosEquipoFromRequest($request);

        $state = [
            'habilitada' => true,
            'usa_caja_registradora' => true,
            'apertura_automatica' => $equipo !== null ? (bool) ($equipo['apertura_automatica'] ?? false) : false,
            'abierta' => false,
            'sesion_id' => null,
            'abierta_en' => null,
            'cerrada_en' => null,
            'usuario_id' => null,
            'usuario_nombre' => null,
            'sucursal_id' => $equipo !== null && isset($equipo['sucursal_id']) ? (int) $equipo['sucursal_id'] : null,
            'equipo_id' => $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null,
            'equipo_codigo' => $equipo !== null ? trim((string) ($equipo['codigo'] ?? '')) : null,
            'monto_apertura' => number_format(0, 2, '.', ''),
            'monto_apertura_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_bs' => number_format(0, 2, '.', ''),
            'monto_apertura_bs_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_usd' => number_format(0, 2, '.', ''),
            'monto_apertura_usd_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_pago_movil' => number_format(0, 2, '.', ''),
            'monto_apertura_pago_movil_label' => number_format(0, 2, ',', '.'),
            'monto_apertura_usd_tasa_ves' => null,
            'monto_apertura_usd_tasa_ves_label' => null,
            'monto_apertura_usd_ves' => number_format(0, 2, '.', ''),
            'monto_apertura_usd_ves_label' => number_format(0, 2, ',', '.'),
            'apertura_detalles' => [],
            'monto_vendido' => number_format(0, 2, '.', ''),
            'monto_vendido_label' => number_format(0, 2, ',', '.'),
            'moneda' => 'VES',
            'ventas_emitidas' => 0,
            'pagos_registrados' => 0,
            'observaciones_apertura' => null,
            'observaciones_cierre' => null,
            'saldo_teorico' => number_format(0, 2, '.', ''),
            'saldo_teorico_label' => number_format(0, 2, ',', '.'),
        ];
        if ($includeCloseSummary) {
            $state['cierre'] = null;
        }

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    private function readLegacyCashState(Request $request, bool $includeCloseSummary = false): array
    {
        $payload = $request->session()->get(self::POS_CASH_SESSION_KEY, []);
        if (!is_array($payload)) {
            $payload = [];
        }

        $isOpen = (bool) ($payload['abierta'] ?? false);
        $openingAmount = round((float) ($payload['monto_apertura'] ?? 0), 2);
        $openingBs = round((float) ($payload['monto_apertura_bs'] ?? 0), 2);
        $openingUsd = round((float) ($payload['monto_apertura_usd'] ?? 0), 2);
        $openingMobile = round((float) ($payload['monto_apertura_pago_movil'] ?? 0), 2);
        $openingUsdRateVes = isset($payload['monto_apertura_usd_tasa_ves']) && $payload['monto_apertura_usd_tasa_ves'] !== null
            ? round((float) $payload['monto_apertura_usd_tasa_ves'], 2)
            : null;
        $openingUsdVes = round((float) ($payload['monto_apertura_usd_ves'] ?? 0), 2);
        $soldAmount = round((float) ($payload['monto_vendido'] ?? 0), 2);

        $state = [
            'habilitada' => true,
            'usa_caja_registradora' => true,
            'apertura_automatica' => $this->currentEquipoAutoOpenCash($request),
            'abierta' => $isOpen,
            'sesion_id' => isset($payload['sesion_id']) && $payload['sesion_id'] !== null ? (int) $payload['sesion_id'] : null,
            'abierta_en' => $this->formatDateTimeInDisplayTimezone(isset($payload['abierta_en']) ? (string) $payload['abierta_en'] : null, 'Y-m-d h:i:s A'),
            'cerrada_en' => $this->formatDateTimeInDisplayTimezone(isset($payload['cerrada_en']) ? (string) $payload['cerrada_en'] : null, 'Y-m-d h:i:s A'),
            'usuario_id' => isset($payload['usuario_id']) ? (int) $payload['usuario_id'] : null,
            'usuario_nombre' => $payload['usuario_nombre'] ?? null,
            'sucursal_id' => isset($payload['sucursal_id']) ? (int) $payload['sucursal_id'] : null,
            'equipo_id' => isset($payload['equipo_id']) && $payload['equipo_id'] !== null ? (int) $payload['equipo_id'] : null,
            'equipo_codigo' => isset($payload['equipo_codigo']) ? trim((string) $payload['equipo_codigo']) : null,
            'monto_apertura' => number_format($openingAmount, 2, '.', ''),
            'monto_apertura_label' => number_format($openingAmount, 2, ',', '.'),
            'monto_apertura_bs' => number_format($openingBs, 2, '.', ''),
            'monto_apertura_bs_label' => number_format($openingBs, 2, ',', '.'),
            'monto_apertura_usd' => number_format($openingUsd, 2, '.', ''),
            'monto_apertura_usd_label' => number_format($openingUsd, 2, ',', '.'),
            'monto_apertura_pago_movil' => number_format($openingMobile, 2, '.', ''),
            'monto_apertura_pago_movil_label' => number_format($openingMobile, 2, ',', '.'),
            'monto_apertura_usd_tasa_ves' => $openingUsdRateVes !== null ? number_format($openingUsdRateVes, 2, '.', '') : null,
            'monto_apertura_usd_tasa_ves_label' => $openingUsdRateVes !== null ? number_format($openingUsdRateVes, 2, ',', '.') : null,
            'monto_apertura_usd_ves' => number_format($openingUsdVes, 2, '.', ''),
            'monto_apertura_usd_ves_label' => number_format($openingUsdVes, 2, ',', '.'),
            'apertura_detalles' => isset($payload['apertura_detalles']) && is_array($payload['apertura_detalles']) ? $payload['apertura_detalles'] : [],
            'monto_vendido' => number_format($soldAmount, 2, '.', ''),
            'monto_vendido_label' => number_format($soldAmount, 2, ',', '.'),
            'moneda' => $this->normalizeCurrency($payload['moneda'] ?? 'VES'),
            'ventas_emitidas' => (int) ($payload['ventas_emitidas'] ?? 0),
            'pagos_registrados' => (int) ($payload['pagos_registrados'] ?? 0),
            'observaciones_apertura' => $payload['observaciones_apertura'] ?? null,
            'observaciones_cierre' => $payload['observaciones_cierre'] ?? null,
            'saldo_teorico' => number_format($openingAmount + $soldAmount, 2, '.', ''),
            'saldo_teorico_label' => number_format($openingAmount + $soldAmount, 2, ',', '.'),
        ];
        if ($includeCloseSummary) {
            $state['cierre'] = null;
        }

        return $state;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveStoredOrLiveCashCloseSummary(Request $request, object $sessionRow): ?array
    {
        $stored = $this->decodeStoredCashCloseSummary($sessionRow);
        if (is_array($stored)) {
            return $stored;
        }

        return $this->buildCashCloseSummary($request, $sessionRow);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeStoredCashCloseSummary(object $sessionRow): ?array
    {
        if (
            !Schema::hasColumn('pos_caja_sesiones', 'resumen_cierre_json')
            || !property_exists($sessionRow, 'resumen_cierre_json')
            || $sessionRow->resumen_cierre_json === null
        ) {
            return null;
        }

        $decoded = json_decode((string) $sessionRow->resumen_cierre_json, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCashCloseSummary(Request $request, object $sessionRow): array
    {
        $sessionId = (int) ($sessionRow->id ?? 0);
        $closeUsdRate = $this->resolveCashCloseUsdRate($sessionRow);
        $activeMethodMap = $this->loadPaymentMethodMap();
        $methodRows = [];
        $ensureMethod = function (int $methodId, array $definition = []) use (&$methodRows, $closeUsdRate): void {
            if ($methodId <= 0) {
                return;
            }

            $currency = $this->normalizeCurrency((string) ($definition['moneda'] ?? 'VES'));
            $rateClose = $currency === 'VES'
                ? 1.0
                : ($currency === 'USD' && $closeUsdRate !== null && $closeUsdRate > 0
                    ? round($closeUsdRate, 2)
                    : $this->resolveRateBetweenCurrencies($currency, 'VES'));

            if (!isset($methodRows[$methodId])) {
                $methodRows[$methodId] = [
                    'metodo_pago_id' => $methodId,
                    'detalle_id' => null,
                    'nombre' => trim((string) ($definition['nombre'] ?? ('Metodo #' . $methodId))),
                    'tipo' => trim((string) ($definition['tipo'] ?? '')),
                    'moneda' => $currency,
                    'permite_cambio' => (bool) ($definition['permite_cambio'] ?? false),
                    'usa_en_caja' => (bool) ($definition['usa_en_caja'] ?? true),
                    'usa_en_apertura_caja' => (bool) ($definition['usa_en_apertura_caja'] ?? false),
                    'requiere_declaracion_cierre' => (bool) ($definition['requiere_declaracion_cierre'] ?? false),
                    'participa_arqueo_caja' => (bool) ($definition['participa_arqueo_caja'] ?? false),
                    'abre_gaveta' => (bool) ($definition['abre_gaveta'] ?? false),
                    'orden_caja' => (int) ($definition['orden_caja'] ?? $methodId),
                    'monto_apertura' => 0.0,
                    'tasa_apertura_ves' => $currency === 'VES' ? 1.0 : null,
                    'monto_apertura_ves' => 0.0,
                    'monto_cobros_ventas' => 0.0,
                    'monto_cobros_ventas_ves' => 0.0,
                    'monto_cobros_credito' => 0.0,
                    'monto_cobros_credito_ves' => 0.0,
                    'monto_cobros' => 0.0,
                    'monto_cobros_ves' => 0.0,
                    'monto_cambios' => 0.0,
                    'monto_cambios_ves' => 0.0,
                    'monto_neto' => 0.0,
                    'monto_neto_ves' => 0.0,
                    'monto_teorico' => 0.0,
                    'monto_teorico_ves' => 0.0,
                    'monto_cierre_declarado' => null,
                    'tasa_cierre_ves' => $rateClose !== null && $rateClose > 0 ? round($rateClose, 2) : null,
                    'monto_cierre_declarado_ves' => null,
                    'monto_cierre_declarado_default' => 0.0,
                    'monto_cierre_declarado_default_ves' => 0.0,
                    'diferencia' => 0.0,
                    'diferencia_ves' => 0.0,
                    'movimientos' => 0,
                ];
            } else {
                foreach ([
                    'nombre',
                    'tipo',
                    'moneda',
                    'permite_cambio',
                    'usa_en_caja',
                    'usa_en_apertura_caja',
                    'requiere_declaracion_cierre',
                    'participa_arqueo_caja',
                    'abre_gaveta',
                    'orden_caja',
                ] as $field) {
                    if (!array_key_exists($field, $definition)) {
                        continue;
                    }
                    $methodRows[$methodId][$field] = $field === 'moneda'
                        ? $this->normalizeCurrency((string) $definition[$field])
                        : $definition[$field];
                }
                if (($methodRows[$methodId]['tasa_cierre_ves'] ?? null) === null && $rateClose !== null && $rateClose > 0) {
                    $methodRows[$methodId]['tasa_cierre_ves'] = round($rateClose, 2);
                }
            }
        };

        foreach ($this->listCashOperationalMethods(false) as $method) {
            $methodId = (int) ($method['id'] ?? 0);
            if ($methodId <= 0) {
                continue;
            }
            $ensureMethod($methodId, $this->buildCashMethodSnapshot($method));
        }
        $detailRows = $this->loadCashSessionDetailRows($sessionId);
        $hasStructuredDetails = $detailRows !== [];
        foreach ($detailRows as $detailRow) {
            $metaMethod = is_array($detailRow['meta']['method'] ?? null) ? $detailRow['meta']['method'] : [];
            $methodId = (int) ($detailRow['metodo_pago_id'] ?? 0);
            $definition = $activeMethodMap[$methodId] ?? [
                'id' => $methodId,
                'nombre' => trim((string) ($metaMethod['nombre'] ?? ('Metodo #' . $methodId))),
                'tipo' => trim((string) ($metaMethod['tipo'] ?? '')),
                'moneda' => $this->normalizeCurrency((string) ($detailRow['moneda'] ?? ($metaMethod['moneda'] ?? 'VES'))),
                'permite_cambio' => (bool) ($metaMethod['permite_cambio'] ?? false),
                'usa_en_caja' => (bool) ($metaMethod['usa_en_caja'] ?? true),
                'usa_en_apertura_caja' => (bool) ($metaMethod['usa_en_apertura_caja'] ?? false),
                'requiere_declaracion_cierre' => (bool) ($metaMethod['requiere_declaracion_cierre'] ?? false),
                'participa_arqueo_caja' => (bool) ($metaMethod['participa_arqueo_caja'] ?? false),
                'abre_gaveta' => (bool) ($metaMethod['abre_gaveta'] ?? false),
                'orden_caja' => (int) ($detailRow['orden_caja'] ?? $metaMethod['orden_caja'] ?? $methodId),
            ];
            $ensureMethod($methodId, $definition);
            $methodRows[$methodId]['detalle_id'] = (int) ($detailRow['id'] ?? 0);
            $methodRows[$methodId]['monto_apertura'] = round((float) ($detailRow['monto_apertura'] ?? 0), 2);
            $methodRows[$methodId]['tasa_apertura_ves'] = $detailRow['tasa_apertura_ves'] !== null
                ? round((float) $detailRow['tasa_apertura_ves'], 2)
                : ($methodRows[$methodId]['moneda'] === 'VES' ? 1.0 : null);
            $methodRows[$methodId]['monto_apertura_ves'] = round((float) ($detailRow['monto_apertura_ves'] ?? 0), 2);
            $methodRows[$methodId]['monto_cierre_declarado'] = $detailRow['monto_cierre_declarado'] !== null
                ? round((float) $detailRow['monto_cierre_declarado'], 2)
                : null;
            $methodRows[$methodId]['tasa_cierre_ves'] = $detailRow['tasa_cierre_ves'] !== null
                ? round((float) $detailRow['tasa_cierre_ves'], 2)
                : ($methodRows[$methodId]['tasa_cierre_ves'] ?? null);
            $methodRows[$methodId]['monto_cierre_declarado_ves'] = $detailRow['monto_cierre_declarado_ves'] !== null
                ? round((float) $detailRow['monto_cierre_declarado_ves'], 2)
                : null;
        }
        if (!$hasStructuredDetails) {
            $legacyMethodPool = array_map(static fn (array $row): array => [
                'id' => (int) ($row['metodo_pago_id'] ?? 0),
                'moneda' => (string) ($row['moneda'] ?? 'VES'),
                'tipo' => (string) ($row['tipo'] ?? ''),
                'abre_gaveta' => (bool) ($row['abre_gaveta'] ?? false),
                'orden_caja' => (int) ($row['orden_caja'] ?? 0),
            ], array_values($methodRows));
            usort($legacyMethodPool, static function (array $left, array $right): int {
                return (int) ($left['orden_caja'] ?? 0) <=> (int) ($right['orden_caja'] ?? 0);
            });
            foreach ([
                'cash_ves' => [
                    'opening' => round((float) ($sessionRow->monto_apertura_bs ?? 0), 2),
                    'opening_ves' => round((float) ($sessionRow->monto_apertura_bs ?? 0), 2),
                    'declared' => Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_bs') ? $sessionRow->monto_cierre_bs : null,
                    'rate_open' => 1.0,
                    'rate_close' => 1.0,
                ],
                'cash_usd' => [
                    'opening' => round((float) ($sessionRow->monto_apertura_usd ?? 0), 2),
                    'opening_ves' => round((float) ($sessionRow->monto_apertura_usd_ves ?? 0), 2),
                    'declared' => Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd') ? $sessionRow->monto_cierre_usd : null,
                    'rate_open' => $sessionRow->monto_apertura_usd_tasa_ves !== null ? round((float) $sessionRow->monto_apertura_usd_tasa_ves, 2) : null,
                    'rate_close' => Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd_tasa_ves') && $sessionRow->monto_cierre_usd_tasa_ves !== null
                        ? round((float) $sessionRow->monto_cierre_usd_tasa_ves, 2)
                        : $closeUsdRate,
                ],
                'non_drawer_ves' => [
                    'opening' => round((float) ($sessionRow->monto_apertura_pago_movil ?? 0), 2),
                    'opening_ves' => round((float) ($sessionRow->monto_apertura_pago_movil ?? 0), 2),
                    'declared' => Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_pago_movil') ? $sessionRow->monto_cierre_pago_movil : null,
                    'rate_open' => 1.0,
                    'rate_close' => 1.0,
                ],
            ] as $bucket => $legacyValues) {
                $methodId = $this->resolveLegacyCashMethodId($legacyMethodPool, $bucket);
                if ($methodId === null || !isset($methodRows[$methodId])) {
                    continue;
                }
                $openingLegacy = round((float) ($legacyValues['opening'] ?? 0), 2);
                $openingLegacyVes = round((float) ($legacyValues['opening_ves'] ?? 0), 2);
                if ($openingLegacy > 0 && abs((float) ($methodRows[$methodId]['monto_apertura'] ?? 0)) <= 0.009) {
                    $methodRows[$methodId]['monto_apertura'] = $openingLegacy;
                    $methodRows[$methodId]['monto_apertura_ves'] = $openingLegacyVes;
                    $methodRows[$methodId]['tasa_apertura_ves'] = $legacyValues['rate_open'];
                }
                if (($legacyValues['declared'] ?? null) !== null && $methodRows[$methodId]['monto_cierre_declarado'] === null) {
                    $declaredLegacy = round((float) $legacyValues['declared'], 2);
                    if ($methodRows[$methodId]['moneda'] === 'VES') {
                        $declaredLegacyVes = $declaredLegacy;
                    } else {
                        $rate = $legacyValues['rate_close'] !== null ? round((float) $legacyValues['rate_close'], 2) : null;
                        $declaredLegacyVes = $rate !== null && $rate > 0 ? round($declaredLegacy * $rate, 2) : null;
                    }
                    $methodRows[$methodId]['monto_cierre_declarado'] = $declaredLegacy;
                    $methodRows[$methodId]['monto_cierre_declarado_ves'] = $declaredLegacyVes;
                    if ($legacyValues['rate_close'] !== null) {
                        $methodRows[$methodId]['tasa_cierre_ves'] = round((float) $legacyValues['rate_close'], 2);
                    }
                }
            }
        }

        $sales = [];
        $salesTotalVes = 0.0;
        $saleIds = [];
        if (Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'caja_sesion_id')) {
            $salesQuery = DB::table('ventas as v')
                ->where('v.caja_sesion_id', '=', $sessionId)
                ->orderBy('v.fecha')
                ->orderBy('v.id');
            if (Schema::hasColumn('ventas', 'estado')) {
                $salesQuery->where('v.estado', '=', 'emitida');
            }
            if (Schema::hasTable('clientes')) {
                $salesQuery->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id');
            }
            if (Schema::hasTable('ventas_credito')) {
                $salesQuery->leftJoin('ventas_credito as vc', 'vc.venta_id', '=', 'v.id');
            }

            $salesColumns = [
                'v.id',
                'v.documento_numero',
                'v.fecha',
                'v.total',
                'v.moneda',
            ];
            if (Schema::hasColumn('ventas', 'tasa_id')) {
                $salesColumns[] = 'v.tasa_id';
            }
            if (Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
                $salesColumns[] = 'v.tasa_valor_aplicada';
            }
            if (Schema::hasTable('clientes')) {
                $salesColumns[] = 'c.rif as cliente_rif';
                $salesColumns[] = 'c.razon_social as cliente_nombre';
            }
            if (Schema::hasTable('ventas_credito')) {
                $salesColumns[] = 'vc.id as credito_id';
            }

            $saleRows = $salesQuery->get($salesColumns);
            foreach ($saleRows as $saleRow) {
                $saleIds[] = (int) ($saleRow->id ?? 0);
                $saleTotalVes = $this->convertStoredSaleRowToVes($saleRow);
                $salesTotalVes += $saleTotalVes;
                $customerRif = trim((string) ($saleRow->cliente_rif ?? ''));
                $customerName = trim((string) ($saleRow->cliente_nombre ?? ''));
                $customerLabel = trim(implode(' | ', array_values(array_filter([$customerRif, $customerName], static fn ($value): bool => $value !== ''))));
                $isCreditSale = isset($saleRow->credito_id) && $saleRow->credito_id !== null && (int) $saleRow->credito_id > 0;

                $sales[] = [
                    'id' => (int) ($saleRow->id ?? 0),
                    'documento_numero' => trim((string) ($saleRow->documento_numero ?? '')),
                    'fecha' => $saleRow->fecha ? date('Y-m-d H:i:s', strtotime((string) $saleRow->fecha)) : null,
                    'fecha_label' => $saleRow->fecha ? date('d/m/Y H:i', strtotime((string) $saleRow->fecha)) : null,
                    'cliente' => $customerLabel !== '' ? $customerLabel : 'Cliente no disponible',
                    'condicion_cobro' => $isCreditSale ? self::PAYMENT_MODE_CREDIT : self::PAYMENT_MODE_CASH,
                    'condicion_cobro_label' => $isCreditSale ? 'Credito' : 'Contado',
                    'total_ves' => round($saleTotalVes, 2),
                    'total_ves_label' => number_format($saleTotalVes, 2, ',', '.'),
                ];
            }
        }

        $methodTotals = [];
        $paymentsTotalVes = 0.0;
        $changesTotalVes = 0.0;
        $paymentRowsCount = 0;
        $creditIssuedCount = 0;
        $creditIssuedTotalUsd = 0.0;
        $creditIssuedTotalVes = 0.0;
        $creditGeneratedSaldoUsd = 0.0;
        $creditPendingSaldoUsd = 0.0;
        $creditInstallmentsCount = 0;
        $creditInstallmentsTotalUsd = 0.0;
        $creditInstallmentsTotalVes = 0.0;
        if ($saleIds !== [] && Schema::hasTable('pagos')) {
            $paymentsQuery = DB::table('pagos as p')
                ->whereIn('p.venta_id', array_values(array_filter($saleIds, static fn (int $id): bool => $id > 0)))
                ->orderBy('p.venta_id')
                ->orderBy('p.id');
            if (Schema::hasTable('metodos_pago')) {
                $paymentsQuery->leftJoin('metodos_pago as mp', 'mp.id', '=', 'p.metodo_pago_id');
            }
            if (Schema::hasTable('ventas')) {
                $paymentsQuery->leftJoin('ventas as pv', 'pv.id', '=', 'p.venta_id');
            }

            $paymentColumns = [
                'p.venta_id',
                'p.metodo_pago_id',
                'p.monto',
                'p.moneda',
                'p.referencia',
            ];
            if (Schema::hasColumn('pagos', 'tipo_movimiento')) {
                $paymentColumns[] = 'p.tipo_movimiento';
            }
            if (Schema::hasColumn('pagos', 'tasa_id')) {
                $paymentColumns[] = 'p.tasa_id';
            }
            if (Schema::hasColumn('pagos', 'tasa_valor_aplicada')) {
                $paymentColumns[] = 'p.tasa_valor_aplicada';
            }
            if (Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'tasa_id')) {
                $paymentColumns[] = 'pv.tasa_id as venta_tasa_id';
            }
            if (Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
                $paymentColumns[] = 'pv.tasa_valor_aplicada as venta_tasa_valor_aplicada';
            }
            if (Schema::hasTable('metodos_pago')) {
                $paymentColumns[] = 'mp.nombre as metodo_nombre';
                $paymentColumns[] = 'mp.tipo as metodo_tipo';
                $paymentColumns[] = 'mp.moneda as metodo_moneda';
                if (Schema::hasColumn('metodos_pago', 'permite_cambio')) {
                    $paymentColumns[] = 'mp.permite_cambio as metodo_permite_cambio';
                }
                if (Schema::hasColumn('metodos_pago', 'usa_en_caja')) {
                    $paymentColumns[] = 'mp.usa_en_caja as metodo_usa_en_caja';
                }
                if (Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja')) {
                    $paymentColumns[] = 'mp.usa_en_apertura_caja as metodo_usa_en_apertura_caja';
                }
                if (Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre')) {
                    $paymentColumns[] = 'mp.requiere_declaracion_cierre as metodo_requiere_declaracion_cierre';
                }
                if (Schema::hasColumn('metodos_pago', 'participa_arqueo_caja')) {
                    $paymentColumns[] = 'mp.participa_arqueo_caja as metodo_participa_arqueo_caja';
                }
                if (Schema::hasColumn('metodos_pago', 'abre_gaveta')) {
                    $paymentColumns[] = 'mp.abre_gaveta as metodo_abre_gaveta';
                }
                if (Schema::hasColumn('metodos_pago', 'orden_caja')) {
                    $paymentColumns[] = 'mp.orden_caja as metodo_orden_caja';
                }
            }

            $paymentRows = $paymentsQuery->get($paymentColumns);
            foreach ($paymentRows as $paymentRow) {
                $paymentRowsCount++;
                $movementType = property_exists($paymentRow, 'tipo_movimiento')
                    ? trim((string) ($paymentRow->tipo_movimiento ?? self::MOVEMENT_PAYMENT))
                    : self::MOVEMENT_PAYMENT;
                $methodId = (int) ($paymentRow->metodo_pago_id ?? 0);
                $definition = $activeMethodMap[$methodId] ?? [
                    'id' => $methodId,
                    'nombre' => trim((string) ($paymentRow->metodo_nombre ?? ('Metodo #' . $methodId))),
                    'tipo' => trim((string) ($paymentRow->metodo_tipo ?? '')),
                    'moneda' => $this->normalizeCurrency((string) ($paymentRow->metodo_moneda ?? $paymentRow->moneda ?? 'VES')),
                    'permite_cambio' => property_exists($paymentRow, 'metodo_permite_cambio')
                        ? (bool) ($paymentRow->metodo_permite_cambio ?? false)
                        : false,
                    'usa_en_caja' => property_exists($paymentRow, 'metodo_usa_en_caja')
                        ? (bool) ($paymentRow->metodo_usa_en_caja ?? true)
                        : true,
                    'usa_en_apertura_caja' => property_exists($paymentRow, 'metodo_usa_en_apertura_caja')
                        ? (bool) ($paymentRow->metodo_usa_en_apertura_caja ?? false)
                        : false,
                    'requiere_declaracion_cierre' => property_exists($paymentRow, 'metodo_requiere_declaracion_cierre')
                        ? (bool) ($paymentRow->metodo_requiere_declaracion_cierre ?? false)
                        : false,
                    'participa_arqueo_caja' => property_exists($paymentRow, 'metodo_participa_arqueo_caja')
                        ? (bool) ($paymentRow->metodo_participa_arqueo_caja ?? false)
                        : false,
                    'abre_gaveta' => property_exists($paymentRow, 'metodo_abre_gaveta')
                        ? (bool) ($paymentRow->metodo_abre_gaveta ?? false)
                        : trim((string) ($paymentRow->metodo_tipo ?? '')) === 'efectivo',
                    'orden_caja' => property_exists($paymentRow, 'metodo_orden_caja')
                        ? (int) ($paymentRow->metodo_orden_caja ?? $methodId)
                        : $methodId,
                ];
                $ensureMethod($methodId, $definition);
                $amountVes = $this->convertStoredPaymentRowToVes($paymentRow);
                $isChange = $movementType === self::MOVEMENT_CHANGE;
                $rawAmount = round((float) ($paymentRow->monto ?? 0), 2);
                $sourceCurrency = $this->normalizeCurrency((string) ($paymentRow->moneda ?? $methodRows[$methodId]['moneda'] ?? 'VES'));
                $rateId = property_exists($paymentRow, 'tasa_id') && $paymentRow->tasa_id !== null
                    ? (int) $paymentRow->tasa_id
                    : null;
                $rateValue = property_exists($paymentRow, 'tasa_valor_aplicada') && $paymentRow->tasa_valor_aplicada !== null
                    ? round((float) $paymentRow->tasa_valor_aplicada, 2)
                    : null;
                $amountMethodCurrency = $this->convertStoredAmountToCurrency(
                    $rawAmount,
                    $sourceCurrency,
                    (string) ($methodRows[$methodId]['moneda'] ?? 'VES'),
                    $rateId,
                    $rateValue
                );
                if ($amountMethodCurrency === null) {
                    $amountMethodCurrency = $sourceCurrency === (string) ($methodRows[$methodId]['moneda'] ?? 'VES')
                        ? $rawAmount
                        : ($methodRows[$methodId]['moneda'] === 'VES' ? $amountVes : 0.0);
                }

                if (!isset($methodTotals[$methodId])) {
                    $methodCurrency = $this->normalizeCurrency((string) ($methodRows[$methodId]['moneda'] ?? 'VES'));
                    $methodTotals[$methodId] = [
                        'metodo_pago_id' => $methodId,
                        'label' => (string) ($methodRows[$methodId]['nombre'] ?? ('Metodo #' . $methodId)),
                        'moneda' => $methodCurrency,
                        'cobros_ventas' => 0.0,
                        'cobros_ventas_label' => number_format(0, 2, ',', '.'),
                        'cobros_ventas_ves' => 0.0,
                        'cobros_ventas_ves_label' => number_format(0, 2, ',', '.'),
                        'cobros_credito' => 0.0,
                        'cobros_credito_label' => number_format(0, 2, ',', '.'),
                        'cobros_credito_ves' => 0.0,
                        'cobros_credito_ves_label' => number_format(0, 2, ',', '.'),
                        'cobros' => 0.0,
                        'cobros_label' => number_format(0, 2, ',', '.'),
                        'cobros_ves' => 0.0,
                        'cobros_ves_label' => number_format(0, 2, ',', '.'),
                        'cambios' => 0.0,
                        'cambios_label' => number_format(0, 2, ',', '.'),
                        'cambios_ves' => 0.0,
                        'cambios_ves_label' => number_format(0, 2, ',', '.'),
                        'neto' => 0.0,
                        'neto_label' => number_format(0, 2, ',', '.'),
                        'neto_ves' => 0.0,
                        'neto_ves_label' => number_format(0, 2, ',', '.'),
                        'movimientos' => 0,
                    ];
                }

                if ($isChange) {
                    $changesTotalVes += $amountVes;
                    $methodTotals[$methodId]['cambios'] += $amountMethodCurrency;
                    $methodTotals[$methodId]['cambios_ves'] += $amountVes;
                    $methodRows[$methodId]['monto_cambios'] = round((float) $methodRows[$methodId]['monto_cambios'] + $amountMethodCurrency, 2);
                    $methodRows[$methodId]['monto_cambios_ves'] = round((float) $methodRows[$methodId]['monto_cambios_ves'] + $amountVes, 2);
                } else {
                    $paymentsTotalVes += $amountVes;
                    $methodTotals[$methodId]['cobros_ventas'] += $amountMethodCurrency;
                    $methodTotals[$methodId]['cobros_ventas_ves'] += $amountVes;
                    $methodTotals[$methodId]['cobros'] += $amountMethodCurrency;
                    $methodTotals[$methodId]['cobros_ves'] += $amountVes;
                    $methodRows[$methodId]['monto_cobros_ventas'] = round((float) $methodRows[$methodId]['monto_cobros_ventas'] + $amountMethodCurrency, 2);
                    $methodRows[$methodId]['monto_cobros_ventas_ves'] = round((float) $methodRows[$methodId]['monto_cobros_ventas_ves'] + $amountVes, 2);
                    $methodRows[$methodId]['monto_cobros'] = round((float) $methodRows[$methodId]['monto_cobros'] + $amountMethodCurrency, 2);
                    $methodRows[$methodId]['monto_cobros_ves'] = round((float) $methodRows[$methodId]['monto_cobros_ves'] + $amountVes, 2);
                }
                $methodTotals[$methodId]['neto'] = round(
                    (float) $methodTotals[$methodId]['cobros'] - (float) $methodTotals[$methodId]['cambios'],
                    2
                );
                $methodTotals[$methodId]['neto_ves'] = round(
                    (float) $methodTotals[$methodId]['cobros_ves'] - (float) $methodTotals[$methodId]['cambios_ves'],
                    2
                );
                $methodTotals[$methodId]['movimientos'] = (int) $methodTotals[$methodId]['movimientos'] + 1;
                $methodRows[$methodId]['movimientos'] = (int) $methodRows[$methodId]['movimientos'] + 1;
            }
        }

        if (Schema::hasTable('ventas_credito') && Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'caja_sesion_id')) {
            $creditIssuedRows = DB::table('ventas_credito as vc')
                ->join('ventas as v', 'v.id', '=', 'vc.venta_id')
                ->where('v.caja_sesion_id', '=', $sessionId)
                ->where('v.estado', '=', 'emitida')
                ->get([
                    'vc.total_usd',
                    'vc.abono_inicial_usd',
                    'vc.saldo_usd',
                    'vc.estado',
                    'v.total as venta_total_ves',
                ]);
            foreach ($creditIssuedRows as $creditIssuedRow) {
                $creditIssuedCount++;
                $totalUsd = round((float) ($creditIssuedRow->total_usd ?? 0), 2);
                $creditIssuedTotalUsd += $totalUsd;
                $creditIssuedTotalVes += round((float) ($creditIssuedRow->venta_total_ves ?? 0), 2);
                $creditGeneratedSaldoUsd += max(0, round(
                    (float) ($creditIssuedRow->total_usd ?? 0) - (float) ($creditIssuedRow->abono_inicial_usd ?? 0),
                    2
                ));
                if (trim((string) ($creditIssuedRow->estado ?? self::CREDIT_STATE_OPEN)) === self::CREDIT_STATE_OPEN) {
                    $creditPendingSaldoUsd += max(0, round((float) ($creditIssuedRow->saldo_usd ?? 0), 2));
                }
            }
        }

        if (Schema::hasTable('ventas_credito_abonos')) {
            $creditPaymentsQuery = DB::table('ventas_credito_abonos as a')
                ->where('a.caja_sesion_id', '=', $sessionId)
                ->orderBy('a.id');
            if (Schema::hasTable('metodos_pago')) {
                $creditPaymentsQuery->leftJoin('metodos_pago as mp', 'mp.id', '=', 'a.metodo_pago_id');
            }
            $creditPaymentRows = $creditPaymentsQuery->get([
                'a.metodo_pago_id',
                'a.monto',
                'a.moneda',
                'a.monto_ves',
                'a.monto_usd_equivalente',
                'a.tasa_id',
                'a.tasa_valor_aplicada',
                'mp.nombre as metodo_nombre',
                'mp.tipo as metodo_tipo',
                'mp.moneda as metodo_moneda',
                Schema::hasColumn('metodos_pago', 'permite_cambio') ? 'mp.permite_cambio as metodo_permite_cambio' : DB::raw('0 as metodo_permite_cambio'),
                Schema::hasColumn('metodos_pago', 'usa_en_caja') ? 'mp.usa_en_caja as metodo_usa_en_caja' : DB::raw('1 as metodo_usa_en_caja'),
                Schema::hasColumn('metodos_pago', 'usa_en_apertura_caja') ? 'mp.usa_en_apertura_caja as metodo_usa_en_apertura_caja' : DB::raw('0 as metodo_usa_en_apertura_caja'),
                Schema::hasColumn('metodos_pago', 'requiere_declaracion_cierre') ? 'mp.requiere_declaracion_cierre as metodo_requiere_declaracion_cierre' : DB::raw('0 as metodo_requiere_declaracion_cierre'),
                Schema::hasColumn('metodos_pago', 'participa_arqueo_caja') ? 'mp.participa_arqueo_caja as metodo_participa_arqueo_caja' : DB::raw('0 as metodo_participa_arqueo_caja'),
                Schema::hasColumn('metodos_pago', 'abre_gaveta') ? 'mp.abre_gaveta as metodo_abre_gaveta' : DB::raw('0 as metodo_abre_gaveta'),
                Schema::hasColumn('metodos_pago', 'orden_caja') ? 'mp.orden_caja as metodo_orden_caja' : DB::raw('0 as metodo_orden_caja'),
            ]);

            foreach ($creditPaymentRows as $paymentRow) {
                $creditInstallmentsCount++;
                $amountVes = round((float) ($paymentRow->monto_ves ?? 0), 2);
                $amountUsd = round((float) ($paymentRow->monto_usd_equivalente ?? 0), 2);
                $paymentRowsCount++;
                $paymentsTotalVes += $amountVes;
                $creditInstallmentsTotalVes += $amountVes;
                $creditInstallmentsTotalUsd += $amountUsd;

                $methodId = (int) ($paymentRow->metodo_pago_id ?? 0);
                if ($methodId <= 0) {
                    continue;
                }

                $definition = $activeMethodMap[$methodId] ?? [
                    'id' => $methodId,
                    'nombre' => trim((string) ($paymentRow->metodo_nombre ?? ('Metodo #' . $methodId))),
                    'tipo' => trim((string) ($paymentRow->metodo_tipo ?? '')),
                    'moneda' => $this->normalizeCurrency((string) ($paymentRow->metodo_moneda ?? $paymentRow->moneda ?? 'VES')),
                    'permite_cambio' => property_exists($paymentRow, 'metodo_permite_cambio')
                        ? (bool) ($paymentRow->metodo_permite_cambio ?? false)
                        : false,
                    'usa_en_caja' => property_exists($paymentRow, 'metodo_usa_en_caja')
                        ? (bool) ($paymentRow->metodo_usa_en_caja ?? true)
                        : true,
                    'usa_en_apertura_caja' => property_exists($paymentRow, 'metodo_usa_en_apertura_caja')
                        ? (bool) ($paymentRow->metodo_usa_en_apertura_caja ?? false)
                        : false,
                    'requiere_declaracion_cierre' => property_exists($paymentRow, 'metodo_requiere_declaracion_cierre')
                        ? (bool) ($paymentRow->metodo_requiere_declaracion_cierre ?? false)
                        : false,
                    'participa_arqueo_caja' => property_exists($paymentRow, 'metodo_participa_arqueo_caja')
                        ? (bool) ($paymentRow->metodo_participa_arqueo_caja ?? false)
                        : false,
                    'abre_gaveta' => property_exists($paymentRow, 'metodo_abre_gaveta')
                        ? (bool) ($paymentRow->metodo_abre_gaveta ?? false)
                        : trim((string) ($paymentRow->metodo_tipo ?? '')) === 'efectivo',
                    'orden_caja' => property_exists($paymentRow, 'metodo_orden_caja')
                        ? (int) ($paymentRow->metodo_orden_caja ?? $methodId)
                        : $methodId,
                ];
                $ensureMethod($methodId, $definition);

                $rawAmount = round((float) ($paymentRow->monto ?? 0), 2);
                $sourceCurrency = $this->normalizeCurrency((string) ($paymentRow->moneda ?? $methodRows[$methodId]['moneda'] ?? 'VES'));
                $rateId = $paymentRow->tasa_id !== null ? (int) $paymentRow->tasa_id : null;
                $rateValue = $paymentRow->tasa_valor_aplicada !== null
                    ? round((float) $paymentRow->tasa_valor_aplicada, 2)
                    : null;
                $amountMethodCurrency = $this->convertStoredAmountToCurrency(
                    $rawAmount,
                    $sourceCurrency,
                    (string) ($methodRows[$methodId]['moneda'] ?? 'VES'),
                    $rateId,
                    $rateValue
                );
                if ($amountMethodCurrency === null) {
                    $amountMethodCurrency = $sourceCurrency === (string) ($methodRows[$methodId]['moneda'] ?? 'VES')
                        ? $rawAmount
                        : ($methodRows[$methodId]['moneda'] === 'VES' ? $amountVes : 0.0);
                }

                if (!isset($methodTotals[$methodId])) {
                    $methodCurrency = $this->normalizeCurrency((string) ($methodRows[$methodId]['moneda'] ?? 'VES'));
                    $methodTotals[$methodId] = [
                        'metodo_pago_id' => $methodId,
                        'label' => (string) ($methodRows[$methodId]['nombre'] ?? ('Metodo #' . $methodId)),
                        'moneda' => $methodCurrency,
                        'cobros_ventas' => 0.0,
                        'cobros_ventas_label' => number_format(0, 2, ',', '.'),
                        'cobros_ventas_ves' => 0.0,
                        'cobros_ventas_ves_label' => number_format(0, 2, ',', '.'),
                        'cobros_credito' => 0.0,
                        'cobros_credito_label' => number_format(0, 2, ',', '.'),
                        'cobros_credito_ves' => 0.0,
                        'cobros_credito_ves_label' => number_format(0, 2, ',', '.'),
                        'cobros' => 0.0,
                        'cobros_label' => number_format(0, 2, ',', '.'),
                        'cobros_ves' => 0.0,
                        'cobros_ves_label' => number_format(0, 2, ',', '.'),
                        'cambios' => 0.0,
                        'cambios_label' => number_format(0, 2, ',', '.'),
                        'cambios_ves' => 0.0,
                        'cambios_ves_label' => number_format(0, 2, ',', '.'),
                        'neto' => 0.0,
                        'neto_label' => number_format(0, 2, ',', '.'),
                        'neto_ves' => 0.0,
                        'neto_ves_label' => number_format(0, 2, ',', '.'),
                        'movimientos' => 0,
                    ];
                }

                $methodTotals[$methodId]['cobros_credito'] += $amountMethodCurrency;
                $methodTotals[$methodId]['cobros_credito_ves'] += $amountVes;
                $methodTotals[$methodId]['cobros'] += $amountMethodCurrency;
                $methodTotals[$methodId]['cobros_ves'] += $amountVes;
                $methodTotals[$methodId]['neto'] = round(
                    (float) $methodTotals[$methodId]['cobros'] - (float) $methodTotals[$methodId]['cambios'],
                    2
                );
                $methodTotals[$methodId]['neto_ves'] = round(
                    (float) $methodTotals[$methodId]['cobros_ves'] - (float) $methodTotals[$methodId]['cambios_ves'],
                    2
                );
                $methodTotals[$methodId]['movimientos'] = (int) $methodTotals[$methodId]['movimientos'] + 1;

                $methodRows[$methodId]['monto_cobros_credito'] = round((float) $methodRows[$methodId]['monto_cobros_credito'] + $amountMethodCurrency, 2);
                $methodRows[$methodId]['monto_cobros_credito_ves'] = round((float) $methodRows[$methodId]['monto_cobros_credito_ves'] + $amountVes, 2);
                $methodRows[$methodId]['monto_cobros'] = round((float) $methodRows[$methodId]['monto_cobros'] + $amountMethodCurrency, 2);
                $methodRows[$methodId]['monto_cobros_ves'] = round((float) $methodRows[$methodId]['monto_cobros_ves'] + $amountVes, 2);
                $methodRows[$methodId]['movimientos'] = (int) $methodRows[$methodId]['movimientos'] + 1;
            }
        }

        foreach ($methodTotals as &$row) {
            $row['cobros_ventas'] = round((float) ($row['cobros_ventas'] ?? 0), 2);
            $row['cobros_ventas_label'] = number_format((float) $row['cobros_ventas'], 2, ',', '.');
            $row['cobros_ventas_ves'] = round((float) ($row['cobros_ventas_ves'] ?? 0), 2);
            $row['cobros_ventas_ves_label'] = number_format((float) $row['cobros_ventas_ves'], 2, ',', '.');
            $row['cobros_credito'] = round((float) ($row['cobros_credito'] ?? 0), 2);
            $row['cobros_credito_label'] = number_format((float) $row['cobros_credito'], 2, ',', '.');
            $row['cobros_credito_ves'] = round((float) ($row['cobros_credito_ves'] ?? 0), 2);
            $row['cobros_credito_ves_label'] = number_format((float) $row['cobros_credito_ves'], 2, ',', '.');
            $row['cobros'] = round((float) $row['cobros'], 2);
            $row['cobros_label'] = number_format((float) $row['cobros'], 2, ',', '.');
            $row['cobros_ves'] = round((float) $row['cobros_ves'], 2);
            $row['cobros_ves_label'] = number_format((float) $row['cobros_ves'], 2, ',', '.');
            $row['cambios'] = round((float) $row['cambios'], 2);
            $row['cambios_label'] = number_format((float) $row['cambios'], 2, ',', '.');
            $row['cambios_ves'] = round((float) $row['cambios_ves'], 2);
            $row['cambios_ves_label'] = number_format((float) $row['cambios_ves'], 2, ',', '.');
            $row['neto'] = round((float) $row['neto'], 2);
            $row['neto_label'] = number_format((float) $row['neto'], 2, ',', '.');
            $row['neto_ves'] = round((float) $row['neto_ves'], 2);
            $row['neto_ves_label'] = number_format((float) $row['neto_ves'], 2, ',', '.');
        }
        unset($row);
        uasort($methodTotals, function (array $left, array $right) use (&$methodRows): int {
            $leftMethod = $methodRows[(int) ($left['metodo_pago_id'] ?? 0)] ?? [];
            $rightMethod = $methodRows[(int) ($right['metodo_pago_id'] ?? 0)] ?? [];
            $compare = (int) ($leftMethod['orden_caja'] ?? 0) <=> (int) ($rightMethod['orden_caja'] ?? 0);
            if ($compare !== 0) {
                return $compare;
            }

            return strcasecmp((string) ($left['label'] ?? ''), (string) ($right['label'] ?? ''));
        });

        uasort($methodRows, static function (array $left, array $right): int {
            $compare = (int) ($left['orden_caja'] ?? 0) <=> (int) ($right['orden_caja'] ?? 0);
            if ($compare !== 0) {
                return $compare;
            }

            return strcasecmp((string) ($left['nombre'] ?? ''), (string) ($right['nombre'] ?? ''));
        });

        $openingDetails = [];
        $arqueoRows = [];
        $theoreticalArqueoTotalVes = 0.0;
        $declaredTotalVes = 0.0;
        $differenceTotalVes = 0.0;
        foreach ($methodRows as &$row) {
            $row['monto_cobros_ventas'] = round((float) ($row['monto_cobros_ventas'] ?? 0), 2);
            $row['monto_cobros_ventas_ves'] = round((float) ($row['monto_cobros_ventas_ves'] ?? 0), 2);
            $row['monto_cobros_credito'] = round((float) ($row['monto_cobros_credito'] ?? 0), 2);
            $row['monto_cobros_credito_ves'] = round((float) ($row['monto_cobros_credito_ves'] ?? 0), 2);
            $row['monto_cobros'] = round((float) $row['monto_cobros'], 2);
            $row['monto_cobros_ves'] = round((float) $row['monto_cobros_ves'], 2);
            $row['monto_cambios'] = round((float) $row['monto_cambios'], 2);
            $row['monto_cambios_ves'] = round((float) $row['monto_cambios_ves'], 2);
            $row['monto_neto'] = round((float) $row['monto_cobros'] - (float) $row['monto_cambios'], 2);
            $row['monto_neto_ves'] = round((float) $row['monto_cobros_ves'] - (float) $row['monto_cambios_ves'], 2);
            $row['monto_teorico'] = round((float) $row['monto_apertura'] + (float) $row['monto_neto'], 2);
            $row['monto_teorico_ves'] = round((float) $row['monto_apertura_ves'] + (float) $row['monto_neto_ves'], 2);
            $row['monto_cierre_declarado_default'] = $row['monto_teorico'];
            $row['monto_cierre_declarado_default_ves'] = $row['monto_teorico_ves'];
            $row['diferencia'] = $row['monto_cierre_declarado'] !== null
                ? round((float) $row['monto_cierre_declarado'] - (float) $row['monto_teorico'], 2)
                : 0.0;
            $valuationRateVes = $this->resolveCashCloseMethodValuationRate($row);
            $row['diferencia_ves'] = $row['monto_cierre_declarado'] !== null
                ? $this->convertCashCloseDifferenceToVes(
                    (float) $row['diferencia'],
                    (string) ($row['moneda'] ?? 'VES'),
                    $valuationRateVes,
                    false
                )
                : 0.0;
            if ($row['monto_cierre_declarado'] !== null) {
                $row['monto_cierre_declarado_ves'] = round((float) $row['monto_teorico_ves'] + (float) $row['diferencia_ves'], 2);
            } elseif ($row['monto_cierre_declarado_ves'] === null) {
                $row['monto_cierre_declarado_ves'] = null;
            }
            $row['monto_apertura_label'] = number_format((float) $row['monto_apertura'], 2, ',', '.');
            $row['monto_apertura_ves_label'] = number_format((float) $row['monto_apertura_ves'], 2, ',', '.');
            $row['monto_cobros_ventas_label'] = number_format((float) $row['monto_cobros_ventas'], 2, ',', '.');
            $row['monto_cobros_ventas_ves_label'] = number_format((float) $row['monto_cobros_ventas_ves'], 2, ',', '.');
            $row['monto_cobros_credito_label'] = number_format((float) $row['monto_cobros_credito'], 2, ',', '.');
            $row['monto_cobros_credito_ves_label'] = number_format((float) $row['monto_cobros_credito_ves'], 2, ',', '.');
            $row['monto_cobros_label'] = number_format((float) $row['monto_cobros'], 2, ',', '.');
            $row['monto_cobros_ves_label'] = number_format((float) $row['monto_cobros_ves'], 2, ',', '.');
            $row['monto_cambios_label'] = number_format((float) $row['monto_cambios'], 2, ',', '.');
            $row['monto_cambios_ves_label'] = number_format((float) $row['monto_cambios_ves'], 2, ',', '.');
            $row['monto_neto_label'] = number_format((float) $row['monto_neto'], 2, ',', '.');
            $row['monto_neto_ves_label'] = number_format((float) $row['monto_neto_ves'], 2, ',', '.');
            $row['monto_teorico_label'] = number_format((float) $row['monto_teorico'], 2, ',', '.');
            $row['monto_teorico_ves_label'] = number_format((float) $row['monto_teorico_ves'], 2, ',', '.');
            $row['monto_cierre_declarado_label'] = $row['monto_cierre_declarado'] !== null ? number_format((float) $row['monto_cierre_declarado'], 2, ',', '.') : null;
            $row['monto_cierre_declarado_ves_label'] = $row['monto_cierre_declarado_ves'] !== null ? number_format((float) $row['monto_cierre_declarado_ves'], 2, ',', '.') : null;
            $row['monto_cierre_declarado_default_label'] = number_format((float) $row['monto_cierre_declarado_default'], 2, ',', '.');
            $row['monto_cierre_declarado_default_ves_label'] = number_format((float) $row['monto_cierre_declarado_default_ves'], 2, ',', '.');
            $row['diferencia_label'] = number_format((float) $row['diferencia'], 2, ',', '.');
            $row['diferencia_ves_label'] = number_format((float) $row['diferencia_ves'], 2, ',', '.');
            $row['tasa_apertura_ves_label'] = $row['tasa_apertura_ves'] !== null ? number_format((float) $row['tasa_apertura_ves'], 2, ',', '.') : null;
            $row['tasa_cierre_ves_label'] = $row['tasa_cierre_ves'] !== null ? number_format((float) $row['tasa_cierre_ves'], 2, ',', '.') : null;

            if ((bool) ($row['usa_en_apertura_caja'] ?? false) || abs((float) $row['monto_apertura']) > 0.009) {
                $openingDetails[] = [
                    'metodo_pago_id' => (int) ($row['metodo_pago_id'] ?? 0),
                    'nombre' => (string) ($row['nombre'] ?? ''),
                    'tipo' => (string) ($row['tipo'] ?? ''),
                    'moneda' => (string) ($row['moneda'] ?? 'VES'),
                    'orden_caja' => (int) ($row['orden_caja'] ?? 0),
                    'abre_gaveta' => (bool) ($row['abre_gaveta'] ?? false),
                    'monto' => (float) ($row['monto_apertura'] ?? 0),
                    'monto_label' => $row['monto_apertura_label'],
                    'monto_ves' => (float) ($row['monto_apertura_ves'] ?? 0),
                    'monto_ves_label' => $row['monto_apertura_ves_label'],
                    'tasa_ves' => $row['tasa_apertura_ves'],
                    'tasa_ves_label' => $row['tasa_apertura_ves_label'],
                ];
            }
            if ((bool) ($row['participa_arqueo_caja'] ?? false) || (bool) ($row['requiere_declaracion_cierre'] ?? false) || $row['monto_cierre_declarado'] !== null) {
                $arqueoRows[] = $row;
            }
            if ((bool) ($row['participa_arqueo_caja'] ?? false)) {
                $theoreticalArqueoTotalVes += (float) $row['monto_teorico_ves'];
                $declaredTotalVes += $row['monto_cierre_declarado_ves'] !== null ? (float) $row['monto_cierre_declarado_ves'] : (float) $row['monto_cierre_declarado_default_ves'];
            }
        }
        unset($row);

        $theoreticalArqueoTotalVes = round($theoreticalArqueoTotalVes, 2);
        $declaredTotalVes = round($declaredTotalVes, 2);
        $differenceTotalVes = round($declaredTotalVes - $theoreticalArqueoTotalVes, 2);
        $salesTotalVes = round($salesTotalVes, 2);
        $paymentsTotalVes = round($paymentsTotalVes, 2);
        $changesTotalVes = round($changesTotalVes, 2);
        $openingTotalVes = round((float) ($sessionRow->monto_apertura_total_ves ?? 0), 2);
        $openUserId = $sessionRow->usuario_apertura_id !== null ? (int) $sessionRow->usuario_apertura_id : null;
        $closeUserId = $sessionRow->usuario_cierre_id !== null ? (int) $sessionRow->usuario_cierre_id : null;
        $equipoId = $sessionRow->equipo_id !== null ? (int) $sessionRow->equipo_id : 0;
        $branchId = $sessionRow->sucursal_id !== null ? (int) $sessionRow->sucursal_id : null;

        return [
            'sesion_id' => $sessionId,
            'estado' => trim((string) ($sessionRow->estado ?? 'abierta')),
            'abierta_en' => $this->formatDateTimeInDisplayTimezone(isset($sessionRow->abierta_en) ? (string) $sessionRow->abierta_en : null, 'Y-m-d h:i:s A'),
            'cerrada_en' => $this->formatDateTimeInDisplayTimezone(isset($sessionRow->cerrada_en) ? (string) $sessionRow->cerrada_en : null, 'Y-m-d h:i:s A'),
            'equipo_id' => $equipoId > 0 ? $equipoId : null,
            'equipo_codigo' => $equipoId > 0 ? $this->resolveCashEquipoCode($equipoId) : null,
            'equipo_label' => $equipoId > 0 ? $this->resolveCashEquipoLabel($equipoId) : null,
            'sucursal_id' => $branchId,
            'sucursal_label' => $this->resolveCashBranchLabel($branchId),
            'usuario_apertura_id' => $openUserId,
            'usuario_apertura_nombre' => $this->resolveCashUserDisplayName($openUserId),
            'usuario_cierre_id' => $closeUserId,
            'usuario_cierre_nombre' => $this->resolveCashUserDisplayName($closeUserId),
            'observaciones_apertura' => $sessionRow->observaciones_apertura !== null ? trim((string) $sessionRow->observaciones_apertura) : null,
            'observaciones_cierre' => $sessionRow->observaciones_cierre !== null ? trim((string) $sessionRow->observaciones_cierre) : null,
            'tasa_cierre_usd_ves' => $closeUsdRate !== null && $closeUsdRate > 0 ? round($closeUsdRate, 2) : null,
            'tasa_cierre_usd_ves_label' => $closeUsdRate !== null && $closeUsdRate > 0 ? number_format($closeUsdRate, 2, ',', '.') : null,
            'apertura' => [
                'total_ves' => $openingTotalVes,
                'total_ves_label' => number_format($openingTotalVes, 2, ',', '.'),
                'detalles' => array_values($openingDetails),
            ],
            'totales' => [
                'facturas_emitidas' => count($sales),
                'pagos_registrados' => $paymentRowsCount,
                'ventas_total_ves' => $salesTotalVes,
                'ventas_total_ves_label' => number_format($salesTotalVes, 2, ',', '.'),
                'cobros_total_ves' => $paymentsTotalVes,
                'cobros_total_ves_label' => number_format($paymentsTotalVes, 2, ',', '.'),
                'cambios_total_ves' => $changesTotalVes,
                'cambios_total_ves_label' => number_format($changesTotalVes, 2, ',', '.'),
                'neto_operacion_ves' => round($paymentsTotalVes - $changesTotalVes, 2),
                'neto_operacion_ves_label' => number_format($paymentsTotalVes - $changesTotalVes, 2, ',', '.'),
                'creditos_emitidos_count' => (int) $creditIssuedCount,
                'creditos_emitidos_total_usd' => round($creditIssuedTotalUsd, 2),
                'creditos_emitidos_total_usd_label' => number_format($creditIssuedTotalUsd, 2, ',', '.'),
                'creditos_emitidos_total_ves' => round($creditIssuedTotalVes, 2),
                'creditos_emitidos_total_ves_label' => number_format($creditIssuedTotalVes, 2, ',', '.'),
                'abonos_credito_count' => (int) $creditInstallmentsCount,
                'abonos_credito_total_usd' => round($creditInstallmentsTotalUsd, 2),
                'abonos_credito_total_usd_label' => number_format($creditInstallmentsTotalUsd, 2, ',', '.'),
                'abonos_credito_total_ves' => round($creditInstallmentsTotalVes, 2),
                'abonos_credito_total_ves_label' => number_format($creditInstallmentsTotalVes, 2, ',', '.'),
                'saldo_credito_generado_usd' => round($creditGeneratedSaldoUsd, 2),
                'saldo_credito_generado_usd_label' => number_format($creditGeneratedSaldoUsd, 2, ',', '.'),
                'saldo_credito_pendiente_usd' => round($creditPendingSaldoUsd, 2),
                'saldo_credito_pendiente_usd_label' => number_format($creditPendingSaldoUsd, 2, ',', '.'),
                'teorico_arqueo_total_ves' => $theoreticalArqueoTotalVes,
                'teorico_arqueo_total_ves_label' => number_format($theoreticalArqueoTotalVes, 2, ',', '.'),
                'declarado_total_ves' => $declaredTotalVes,
                'declarado_total_ves_label' => number_format($declaredTotalVes, 2, ',', '.'),
                'diferencia_total_ves' => $differenceTotalVes,
                'diferencia_total_ves_label' => number_format($differenceTotalVes, 2, ',', '.'),
            ],
            'metodos' => array_values($methodRows),
            'arqueo' => array_values($arqueoRows),
            'totales_por_metodo' => array_values($methodTotals),
            'facturas' => $sales,
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applyCashCloseDeclarations(array $summary, array $validated): array
    {
        $methods = isset($summary['metodos']) && is_array($summary['metodos'])
            ? array_values($summary['metodos'])
            : [];
        if ($methods === []) {
            return $summary;
        }

        $declaredByMethod = [];
        if (isset($validated['cierres']) && is_array($validated['cierres'])) {
            foreach ($validated['cierres'] as $index => $row) {
                $methodId = (int) ($row['metodo_pago_id'] ?? 0);
                $amount = round((float) ($row['monto'] ?? 0), 2);
                if ($methodId <= 0) {
                    throw ValidationException::withMessages([
                        "cierres.{$index}.metodo_pago_id" => 'Uno de los metodos del cierre no es valido.',
                    ]);
                }
                if ($amount < 0) {
                    throw ValidationException::withMessages([
                        "cierres.{$index}.monto" => 'El monto declarado no puede ser negativo.',
                    ]);
                }
                $declaredByMethod[$methodId] = $amount;
            }
        } else {
            $legacyMethods = [];
            foreach ($methods as $method) {
                $methodId = (int) ($method['metodo_pago_id'] ?? 0);
                if ($methodId > 0 && ((bool) ($method['requiere_declaracion_cierre'] ?? false) || (bool) ($method['participa_arqueo_caja'] ?? false))) {
                    $legacyMethods[] = [
                        'id' => $methodId,
                        'moneda' => $this->normalizeCurrency((string) ($method['moneda'] ?? 'VES')),
                        'tipo' => trim((string) ($method['tipo'] ?? '')),
                        'abre_gaveta' => (bool) ($method['abre_gaveta'] ?? false),
                        'orden_caja' => (int) ($method['orden_caja'] ?? $methodId),
                    ];
                }
            }
            usort($legacyMethods, static function (array $left, array $right): int {
                return (int) ($left['orden_caja'] ?? 0) <=> (int) ($right['orden_caja'] ?? 0);
            });

            $used = [];
            foreach ([
                'monto_cierre_bs' => 'cash_ves',
                'monto_cierre_usd' => 'cash_usd',
                'monto_cierre_pago_movil' => 'non_drawer_ves',
            ] as $field => $bucket) {
                if (!isset($validated[$field]) || trim((string) $validated[$field]) === '') {
                    continue;
                }
                $methodId = $this->resolveLegacyCashMethodId($legacyMethods, $bucket, $used);
                if ($methodId === null) {
                    continue;
                }
                $declaredByMethod[$methodId] = round((float) $validated[$field], 2);
                $used[$methodId] = true;
            }
        }

        $declaredTotalVes = 0.0;
        $differenceTotalVes = 0.0;
        $theoreticalTotalVes = 0.0;
        $arqueoRows = [];

        foreach ($methods as &$method) {
            $methodId = (int) ($method['metodo_pago_id'] ?? 0);
            $requiresDeclaration = (bool) ($method['requiere_declaracion_cierre'] ?? false);
            $participates = (bool) ($method['participa_arqueo_caja'] ?? false);
            $hasSubmitted = array_key_exists($methodId, $declaredByMethod);
            $hasStoredDeclared = $method['monto_cierre_declarado'] !== null;
            if (!$requiresDeclaration && !$participates && !$hasSubmitted && !$hasStoredDeclared) {
                continue;
            }
            $declaredAmount = array_key_exists($methodId, $declaredByMethod)
                ? round((float) $declaredByMethod[$methodId], 2)
                : ($method['monto_cierre_declarado'] !== null
                    ? round((float) $method['monto_cierre_declarado'], 2)
                    : round((float) ($method['monto_cierre_declarado_default'] ?? $method['monto_teorico'] ?? 0), 2));

            $difference = round($declaredAmount - (float) ($method['monto_teorico'] ?? 0), 2);
            $differenceVes = $this->convertCashCloseDifferenceToVes(
                $difference,
                (string) ($method['moneda'] ?? 'VES'),
                $this->resolveCashCloseMethodValuationRate($method),
                true
            );
            $declaredVes = round((float) ($method['monto_teorico_ves'] ?? 0) + $differenceVes, 2);

            $method['monto_cierre_declarado'] = $declaredAmount;
            $method['monto_cierre_declarado_label'] = number_format($declaredAmount, 2, ',', '.');
            $method['monto_cierre_declarado_ves'] = $declaredVes;
            $method['monto_cierre_declarado_ves_label'] = number_format($declaredVes, 2, ',', '.');
            $method['diferencia'] = $difference;
            $method['diferencia_label'] = number_format($difference, 2, ',', '.');
            $method['diferencia_ves'] = $differenceVes;
            $method['diferencia_ves_label'] = number_format($differenceVes, 2, ',', '.');

            if ($participates) {
                $theoreticalTotalVes += (float) ($method['monto_teorico_ves'] ?? 0);
                $declaredTotalVes += $declaredVes;
            }

            if (
                $participates
                || $requiresDeclaration
                || $method['monto_cierre_declarado'] !== null
            ) {
                $arqueoRows[] = $method;
            }
        }
        unset($method);

        $summary['metodos'] = $methods;
        $summary['arqueo'] = array_values($arqueoRows);
        $theoreticalTotalVes = round($theoreticalTotalVes, 2);
        $declaredTotalVes = round($declaredTotalVes, 2);
        $differenceTotalVes = round($declaredTotalVes - $theoreticalTotalVes, 2);

        $summary['totales']['teorico_arqueo_total_ves'] = $theoreticalTotalVes;
        $summary['totales']['teorico_arqueo_total_ves_label'] = number_format($theoreticalTotalVes, 2, ',', '.');
        $summary['totales']['declarado_total_ves'] = $declaredTotalVes;
        $summary['totales']['declarado_total_ves_label'] = number_format($declaredTotalVes, 2, ',', '.');
        $summary['totales']['diferencia_total_ves'] = $differenceTotalVes;
        $summary['totales']['diferencia_total_ves_label'] = number_format($differenceTotalVes, 2, ',', '.');

        return $summary;
    }

    /**
     * @param  array<int, array<string, mixed>>  $methods
     * @return array<string, float>
     */
    private function summarizeCashCloseLegacyAmounts(array $methods): array
    {
        $declaredBs = 0.0;
        $declaredUsd = 0.0;
        $declaredNonDrawerVes = 0.0;

        foreach ($methods as $method) {
            if (!((bool) ($method['requiere_declaracion_cierre'] ?? false) || (bool) ($method['participa_arqueo_caja'] ?? false))) {
                continue;
            }
            $declared = round((float) ($method['monto_cierre_declarado'] ?? 0), 2);
            $currency = $this->normalizeCurrency((string) ($method['moneda'] ?? 'VES'));
            $drawer = (bool) ($method['abre_gaveta'] ?? false);

            if ($drawer && $currency === 'VES') {
                $declaredBs += $declared;
            } elseif ($drawer && $currency === 'USD') {
                $declaredUsd += $declared;
            } elseif ($currency === 'VES') {
                $declaredNonDrawerVes += $declared;
            }
        }

        return [
            'declared_bs' => round($declaredBs, 2),
            'declared_usd' => round($declaredUsd, 2),
            'declared_non_drawer_ves' => round($declaredNonDrawerVes, 2),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $methods
     */
    private function persistCashCloseSessionDetails(int $sessionId, array $methods): void
    {
        if (!$this->supportsCashSessionDetails()) {
            return;
        }

        $activeMethodMap = $this->loadPaymentMethodMap();
        foreach ($methods as $method) {
            $methodId = (int) ($method['metodo_pago_id'] ?? 0);
            if ($methodId <= 0) {
                continue;
            }

            $current = DB::table('pos_caja_sesion_detalles')
                ->where('sesion_id', '=', $sessionId)
                ->where('metodo_pago_id', '=', $methodId)
                ->first(['id']);

            $definition = $activeMethodMap[$methodId] ?? [
                'id' => $methodId,
                'nombre' => trim((string) ($method['nombre'] ?? ('Metodo #' . $methodId))),
                'tipo' => trim((string) ($method['tipo'] ?? '')),
                'moneda' => $this->normalizeCurrency((string) ($method['moneda'] ?? 'VES')),
                'permite_cambio' => (bool) ($method['permite_cambio'] ?? false),
                'usa_en_caja' => (bool) ($method['usa_en_caja'] ?? true),
                'usa_en_apertura_caja' => (bool) ($method['usa_en_apertura_caja'] ?? false),
                'requiere_declaracion_cierre' => (bool) ($method['requiere_declaracion_cierre'] ?? false),
                'participa_arqueo_caja' => (bool) ($method['participa_arqueo_caja'] ?? false),
                'abre_gaveta' => (bool) ($method['abre_gaveta'] ?? false),
                'orden_caja' => (int) ($method['orden_caja'] ?? $methodId),
            ];

            $payload = [
                'moneda' => $this->normalizeCurrency((string) ($method['moneda'] ?? $definition['moneda'] ?? 'VES')),
                'orden_caja' => (int) ($method['orden_caja'] ?? $definition['orden_caja'] ?? $methodId),
                'monto_apertura' => number_format((float) ($method['monto_apertura'] ?? 0), 2, '.', ''),
                'tasa_apertura_ves' => isset($method['tasa_apertura_ves']) && $method['tasa_apertura_ves'] !== null
                    ? number_format((float) $method['tasa_apertura_ves'], 2, '.', '')
                    : null,
                'monto_apertura_ves' => number_format((float) ($method['monto_apertura_ves'] ?? 0), 2, '.', ''),
                'monto_cierre_declarado' => isset($method['monto_cierre_declarado']) && $method['monto_cierre_declarado'] !== null
                    ? number_format((float) $method['monto_cierre_declarado'], 2, '.', '')
                    : null,
                'tasa_cierre_ves' => isset($method['tasa_cierre_ves']) && $method['tasa_cierre_ves'] !== null
                    ? number_format((float) $method['tasa_cierre_ves'], 2, '.', '')
                    : null,
                'monto_cierre_declarado_ves' => isset($method['monto_cierre_declarado_ves']) && $method['monto_cierre_declarado_ves'] !== null
                    ? number_format((float) $method['monto_cierre_declarado_ves'], 2, '.', '')
                    : null,
                'monto_teorico' => number_format((float) ($method['monto_teorico'] ?? 0), 2, '.', ''),
                'monto_teorico_ves' => number_format((float) ($method['monto_teorico_ves'] ?? 0), 2, '.', ''),
                'diferencia' => isset($method['monto_cierre_declarado']) && $method['monto_cierre_declarado'] !== null
                    ? number_format((float) ($method['diferencia'] ?? 0), 2, '.', '')
                    : null,
                'diferencia_ves' => isset($method['monto_cierre_declarado']) && $method['monto_cierre_declarado'] !== null
                    ? number_format((float) ($method['diferencia_ves'] ?? 0), 2, '.', '')
                    : null,
                'meta_json' => json_encode([
                    'method' => $this->buildCashMethodSnapshot($definition),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ];

            if ($current !== null) {
                DB::table('pos_caja_sesion_detalles')
                    ->where('id', '=', (int) ($current->id ?? 0))
                    ->update($payload);
                continue;
            }

            DB::table('pos_caja_sesion_detalles')->insert([
                'sesion_id' => $sessionId,
                'metodo_pago_id' => $methodId,
                ...$payload,
                'created_at' => now(),
            ]);
        }
    }

    private function resolveCashCloseUsdRate(object $sessionRow): ?float
    {
        $storedRate = Schema::hasColumn('pos_caja_sesiones', 'monto_cierre_usd_tasa_ves')
            ? round((float) ($sessionRow->monto_cierre_usd_tasa_ves ?? 0), 2)
            : 0.0;
        if ($storedRate > 0) {
            return $storedRate;
        }

        $liveRate = $this->resolveRateBetweenCurrencies('USD', 'VES');
        if ($liveRate !== null && $liveRate > 0) {
            return round($liveRate, 2);
        }

        $openingRate = round((float) ($sessionRow->monto_apertura_usd_tasa_ves ?? 0), 2);

        return $openingRate > 0 ? $openingRate : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function makeCashCloseTrack(
        string $key,
        string $label,
        string $currency,
        float $opening,
        mixed $declared,
        ?float $usdRateVes
    ): array {
        $declaredValue = $declared !== null && trim((string) $declared) !== ''
            ? round((float) $declared, 2)
            : null;

        return [
            'key' => $key,
            'label' => $label,
            'moneda' => $currency,
            'apertura' => round($opening, 2),
            'ingresos' => 0.0,
            'salidas' => 0.0,
            'teorico' => round($opening, 2),
            'declarado' => $declaredValue,
            'declarado_default' => round($opening, 2),
            'diferencia' => 0.0,
            'teorico_ves' => $currency === 'USD' && $usdRateVes !== null && $usdRateVes > 0
                ? round($opening * $usdRateVes, 2)
                : round($opening, 2),
            'declarado_ves' => $declaredValue !== null
                ? ($currency === 'USD' && $usdRateVes !== null && $usdRateVes > 0
                    ? round($declaredValue * $usdRateVes, 2)
                    : round($declaredValue, 2))
                : null,
            'declarado_default_ves' => $currency === 'USD' && $usdRateVes !== null && $usdRateVes > 0
                ? round($opening * $usdRateVes, 2)
                : round($opening, 2),
            'diferencia_ves' => 0.0,
        ];
    }

    private function resolveCashSummaryMethodType(mixed $methodType): string
    {
        $normalized = Str::lower(trim((string) $methodType));

        return match ($normalized) {
            'efectivo' => 'efectivo',
            'transferencia' => 'transferencia',
            'tarjeta' => 'tarjeta',
            self::PAYMENT_TYPE_BIOPAGO => 'biopago',
            default => 'otros',
        };
    }

    private function resolveCashSummaryMethodLabel(string $methodType): string
    {
        return match ($methodType) {
            'efectivo' => 'Efectivo',
            'transferencia' => 'Transferencias / pago movil',
            'tarjeta' => 'Tarjeta',
            'biopago' => 'BioPago',
            default => 'Otros medios',
        };
    }

    private function convertStoredSaleRowToVes(object $saleRow): float
    {
        $amount = round((float) ($saleRow->total ?? 0), 2);
        $currency = $this->normalizeCurrency((string) ($saleRow->moneda ?? 'VES'));
        if ($currency === 'VES') {
            return $amount;
        }

        $rate = property_exists($saleRow, 'tasa_valor_aplicada') && $saleRow->tasa_valor_aplicada !== null
            ? round((float) $saleRow->tasa_valor_aplicada, 2)
            : null;
        if (($rate === null || $rate <= 0) && property_exists($saleRow, 'tasa_id') && $saleRow->tasa_id !== null) {
            $rate = $this->resolveRateBetweenFromId((int) $saleRow->tasa_id, $currency, 'VES');
        }
        if ($rate === null || $rate <= 0) {
            $rate = $this->resolveRateBetweenCurrencies($currency, 'VES');
        }

        return $rate !== null && $rate > 0 ? round($amount * $rate, 2) : $amount;
    }

    private function convertStoredPaymentRowToVes(object $paymentRow): float
    {
        $amount = round((float) ($paymentRow->monto ?? 0), 2);
        $currency = $this->normalizeCurrency((string) ($paymentRow->moneda ?? 'VES'));
        if ($currency === 'VES') {
            return $amount;
        }

        $rate = property_exists($paymentRow, 'tasa_valor_aplicada') && $paymentRow->tasa_valor_aplicada !== null
            ? round((float) $paymentRow->tasa_valor_aplicada, 2)
            : null;
        if (($rate === null || $rate <= 0) && property_exists($paymentRow, 'tasa_id') && $paymentRow->tasa_id !== null) {
            $rate = $this->resolveRateBetweenFromId((int) $paymentRow->tasa_id, $currency, 'VES');
        }
        if (
            ($rate === null || $rate <= 0)
            && property_exists($paymentRow, 'venta_tasa_valor_aplicada')
            && $paymentRow->venta_tasa_valor_aplicada !== null
        ) {
            $rate = round((float) $paymentRow->venta_tasa_valor_aplicada, 2);
        }
        if (
            ($rate === null || $rate <= 0)
            && property_exists($paymentRow, 'venta_tasa_id')
            && $paymentRow->venta_tasa_id !== null
        ) {
            $rate = $this->resolveRateBetweenFromId((int) $paymentRow->venta_tasa_id, $currency, 'VES');
        }
        if ($rate === null || $rate <= 0) {
            $rate = $this->resolveRateBetweenCurrencies($currency, 'VES');
        }

        return $rate !== null && $rate > 0 ? round($amount * $rate, 2) : $amount;
    }

    /**
     * @param  array<string, mixed>  $method
     */
    private function resolveCashCloseMethodValuationRate(array $method): ?float
    {
        $currency = $this->normalizeCurrency((string) ($method['moneda'] ?? 'VES'));
        if ($currency === 'VES') {
            return 1.0;
        }

        $theoretical = round((float) ($method['monto_teorico'] ?? 0), 2);
        $theoreticalVes = round((float) ($method['monto_teorico_ves'] ?? 0), 2);
        if (abs($theoretical) > 0.009 && abs($theoreticalVes) > 0.009) {
            return round(abs($theoreticalVes / $theoretical), 6);
        }

        $openRate = isset($method['tasa_apertura_ves']) && $method['tasa_apertura_ves'] !== null
            ? round((float) $method['tasa_apertura_ves'], 2)
            : null;
        if ($openRate !== null && $openRate > 0) {
            return $openRate;
        }

        $closeRate = isset($method['tasa_cierre_ves']) && $method['tasa_cierre_ves'] !== null
            ? round((float) $method['tasa_cierre_ves'], 2)
            : null;
        if ($closeRate !== null && $closeRate > 0) {
            return $closeRate;
        }

        return $this->resolveRateBetweenCurrencies($currency, 'VES');
    }

    private function convertCashCloseDifferenceToVes(
        float $difference,
        string $currency,
        ?float $valuationRateVes = null,
        bool $strict = false
    ): float {
        $safeDifference = round($difference, 2);
        $normalizedCurrency = $this->normalizeCurrency($currency);
        if ($normalizedCurrency === 'VES') {
            return $safeDifference;
        }

        if (abs($safeDifference) <= 0.009) {
            return 0.0;
        }

        $converted = $this->convertMethodAmountToVes(
            $safeDifference,
            $normalizedCurrency,
            $valuationRateVes !== null && $valuationRateVes > 0 ? $valuationRateVes : null
        );
        $rateVes = $converted['rate_ves'] ?? null;
        if ($rateVes === null || $rateVes <= 0) {
            if ($strict) {
                throw ValidationException::withMessages([
                    'cierres' => 'No existe tasa valida para valorar diferencias en ' . $normalizedCurrency . '.',
                ]);
            }

            return 0.0;
        }

        return round((float) ($converted['amount_ves'] ?? 0), 2);
    }

    /**
     * @return array<string, mixed>
     */
    private function registerCashSale(Request $request, float $saleAmount, string $currency, int $paymentCount, array $movementSummary = []): array
    {
        if (!$this->currentEquipoUsesCashRegister($request)) {
            return $this->readCashState($request);
        }

        $cashNet = round((float) ($movementSummary['cash_net_sale_currency'] ?? $saleAmount), 2);
        if ($this->supportsPersistentCashSessions()) {
            $sessionRow = $this->findOpenCashSession($request);
            if ($sessionRow === null) {
                return $this->readCashState($request);
            }

            $normalizedCurrency = $this->normalizeCurrency($currency);
            $amountInCashCurrency = round($cashNet, 2);
            $cashCurrency = $this->normalizeCurrency((string) ($sessionRow->moneda ?? 'VES'));

            if ($normalizedCurrency !== $cashCurrency) {
                $rate = $this->resolveRateBetweenCurrencies($normalizedCurrency, $cashCurrency);
                if ($rate !== null && $rate > 0) {
                    $amountInCashCurrency = round($cashNet * $rate, 2);
                } else {
                    $amountInCashCurrency = round($cashNet, 2);
                }
            }

            $nextSalesCount = (int) ($sessionRow->ventas_emitidas ?? 0) + 1;
            $nextPaymentsCount = (int) ($sessionRow->pagos_registrados ?? 0) + max(0, $paymentCount);
            $nextSold = round((float) ($sessionRow->monto_vendido_ves ?? 0) + $amountInCashCurrency, 2);

            try {
                DB::table('pos_caja_sesiones')
                    ->where('id', '=', (int) $sessionRow->id)
                    ->where('estado', '=', 'abierta')
                    ->update([
                        'ventas_emitidas' => $nextSalesCount,
                        'pagos_registrados' => $nextPaymentsCount,
                        'monto_vendido_ves' => number_format($nextSold, 2, '.', ''),
                        'updated_at' => now(),
                    ]);
            } catch (QueryException) {
                return $this->readCashState($request);
            }

            return $this->readCashState($request);
        }

        return $this->registerLegacyCashSale($request, $cashNet, $currency, $paymentCount);
    }

    /**
     * @return array<string, mixed>
     */
    private function registerCashInstallment(
        Request $request,
        float $amount,
        string $currency,
        int $paymentCount,
        array $movementSummary = []
    ): array {
        if (!$this->currentEquipoUsesCashRegister($request)) {
            return $this->readCashState($request);
        }

        $cashNet = round((float) ($movementSummary['cash_net_sale_currency'] ?? $amount), 2);
        if ($this->supportsPersistentCashSessions()) {
            $sessionRow = $this->findOpenCashSession($request);
            if ($sessionRow === null) {
                return $this->readCashState($request);
            }

            $normalizedCurrency = $this->normalizeCurrency($currency);
            $amountInCashCurrency = round($cashNet, 2);
            $cashCurrency = $this->normalizeCurrency((string) ($sessionRow->moneda ?? 'VES'));
            if ($normalizedCurrency !== $cashCurrency) {
                $rate = $this->resolveRateBetweenCurrencies($normalizedCurrency, $cashCurrency);
                if ($rate !== null && $rate > 0) {
                    $amountInCashCurrency = round($cashNet * $rate, 2);
                }
            }

            $nextPaymentsCount = (int) ($sessionRow->pagos_registrados ?? 0) + max(0, $paymentCount);
            $nextSold = round((float) ($sessionRow->monto_vendido_ves ?? 0) + $amountInCashCurrency, 2);

            try {
                DB::table('pos_caja_sesiones')
                    ->where('id', '=', (int) $sessionRow->id)
                    ->where('estado', '=', 'abierta')
                    ->update([
                        'pagos_registrados' => $nextPaymentsCount,
                        'monto_vendido_ves' => number_format($nextSold, 2, '.', ''),
                        'updated_at' => now(),
                    ]);
            } catch (QueryException) {
                return $this->readCashState($request);
            }

            return $this->readCashState($request);
        }

        $payload = $request->session()->get(self::POS_CASH_SESSION_KEY, []);
        if (!is_array($payload)) {
            $payload = [];
        }
        if (!((bool) ($payload['abierta'] ?? false))) {
            return $this->readLegacyCashState($request);
        }

        $normalizedCurrency = $this->normalizeCurrency($currency);
        $amountInCashCurrency = round($cashNet, 2);
        $cashCurrency = $this->normalizeCurrency((string) ($payload['moneda'] ?? 'VES'));
        if ($normalizedCurrency !== $cashCurrency) {
            $rate = $this->resolveRateBetweenCurrencies($normalizedCurrency, $cashCurrency);
            if ($rate !== null && $rate > 0) {
                $amountInCashCurrency = round($cashNet * $rate, 2);
            }
        }

        $payload['pagos_registrados'] = (int) ($payload['pagos_registrados'] ?? 0) + max(0, $paymentCount);
        $payload['monto_vendido'] = round((float) ($payload['monto_vendido'] ?? 0) + $amountInCashCurrency, 2);
        $request->session()->put(self::POS_CASH_SESSION_KEY, $payload);

        return $this->readLegacyCashState($request);
    }

    /**
     * @return array<string, mixed>
     */
    private function registerLegacyCashSale(Request $request, float $saleAmount, string $currency, int $paymentCount): array
    {
        $payload = $request->session()->get(self::POS_CASH_SESSION_KEY, []);
        if (!is_array($payload)) {
            $payload = [];
        }
        if (!((bool) ($payload['abierta'] ?? false))) {
            return $this->readLegacyCashState($request);
        }

        $normalizedCurrency = $this->normalizeCurrency($currency);
        $amountInCashCurrency = round($saleAmount, 2);
        $cashCurrency = $this->normalizeCurrency((string) ($payload['moneda'] ?? 'VES'));

        if ($normalizedCurrency !== $cashCurrency) {
            $rate = $this->resolveRateBetweenCurrencies($normalizedCurrency, $cashCurrency);
            if ($rate !== null && $rate > 0) {
                $amountInCashCurrency = round($saleAmount * $rate, 2);
            } else {
                // If conversion is unavailable, keep the original sale amount.
                $amountInCashCurrency = round($saleAmount, 2);
            }
        }

        $payload['ventas_emitidas'] = (int) ($payload['ventas_emitidas'] ?? 0) + 1;
        $payload['pagos_registrados'] = (int) ($payload['pagos_registrados'] ?? 0) + max(0, $paymentCount);
        $payload['monto_vendido'] = round((float) ($payload['monto_vendido'] ?? 0) + $amountInCashCurrency, 2);
        $request->session()->put(self::POS_CASH_SESSION_KEY, $payload);

        return $this->readLegacyCashState($request);
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    private function resolveBiopagoAvailability(Request $request, ?array $equipo = null): array
    {
        $equipo ??= $this->resolveCurrentPosEquipo($request);
        $driver = trim((string) ($equipo['integracion_driver'] ?? ''));
        if ($driver === '' || $driver === 'ninguno') {
            return [
                'ok' => false,
                'enabled' => false,
                'message' => 'BioPago esta deshabilitado para este equipo.',
                'configuracion_id' => null,
            ];
        }

        if ($driver !== '' && $driver !== 'biopago_bdv') {
            return [
                'ok' => false,
                'enabled' => false,
                'message' => 'El driver configurado para este equipo no soporta BioPago.',
                'configuracion_id' => null,
            ];
        }

        $equipoId = is_array($equipo) && isset($equipo['id']) ? (int) $equipo['id'] : null;
        $sucursalId = $request->user() && isset($request->user()->sucursal_id) ? (int) $request->user()->sucursal_id : null;
        $probe = $this->biopagoGateway->probeScope($equipoId, $sucursalId, [
            'source' => 'ventas.panel',
        ]);

        return [
            'ok' => (bool) ($probe['ok'] ?? false),
            'enabled' => (bool) ($probe['ok'] ?? false),
            'message' => $probe['message'] ?? 'BioPago no disponible.',
            'configuracion_id' => isset($probe['configuracion_id']) ? (int) $probe['configuracion_id'] : null,
            'duration_ms' => isset($probe['duration_ms']) ? (int) $probe['duration_ms'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $salePayload
     * @param  array<string, mixed>  $movementSummary
     * @return array<string, mixed>
     */
    private function authorizeBiopagoPayments(Request $request, array $salePayload, array $movementSummary, ?int $equipoId): array
    {
        $biopagoPayments = $movementSummary['biopago_payments'] ?? [];
        if (!is_array($biopagoPayments) || $biopagoPayments === []) {
            return [
                'ok' => true,
                'transactions' => [],
            ];
        }

        if (!Schema::hasTable('biopago_transacciones')) {
            return [
                'ok' => false,
                'message' => 'La tabla de transacciones BioPago no existe. Ejecuta las migraciones antes de cobrar con BioPago.',
                'transactions' => [],
            ];
        }

        $equipo = $this->resolveCurrentPosEquipo($request);
        $availability = $this->resolveBiopagoAvailability($request, $equipo);
        if (!($availability['ok'] ?? false)) {
            return [
                'ok' => false,
                'message' => $availability['message'] ?? 'BioPago no esta disponible para este equipo.',
                'transactions' => [],
            ];
        }

        $sucursalId = $request->user() && isset($request->user()->sucursal_id) ? (int) $request->user()->sucursal_id : null;
        $config = $this->biopagoGateway->resolveActiveConfiguration($equipoId, $sucursalId);
        if (!$config instanceof BiopagoConfiguracion) {
            return [
                'ok' => false,
                'message' => 'No se encontro una configuracion BioPago activa para este equipo.',
                'transactions' => [],
            ];
        }

        $transactions = [];
        foreach ($biopagoPayments as $payment) {
            if (!is_array($payment)) {
                continue;
            }

            $requestPayload = $this->prepareBiopagoAuthorizationPayload($request, $salePayload, $payment, $equipo);
            $result = $this->biopagoGateway->authorize($config, $requestPayload);
            try {
                $record = $this->storeBiopagoTransactionAttempt($request, $config, $payment, $requestPayload, $result, $equipoId);
            } catch (QueryException $exception) {
                return [
                    'ok' => false,
                    'message' => $this->databaseErrorMessage($exception, 'No se pudo registrar la transaccion BioPago en base de datos.'),
                    'transactions' => $transactions,
                    'configuracion_id' => (int) $config->id,
                ];
            }
            $transactions[(string) ($payment['row_uid'] ?? Str::uuid()->toString())] = $record;

            if (!($result['ok'] ?? false)) {
                return [
                    'ok' => false,
                    'message' => $result['message'] ?? 'BioPago rechazo la operacion.',
                    'transactions' => $transactions,
                    'configuracion_id' => (int) $config->id,
                ];
            }
        }

        return [
            'ok' => true,
            'transactions' => $transactions,
            'configuracion_id' => (int) $config->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $salePayload
     * @param  array<string, mixed>  $payment
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    private function prepareBiopagoAuthorizationPayload(Request $request, array $salePayload, array $payment, ?array $equipo = null): array
    {
        return [
            'operacion' => 'autorizar_venta',
            'venta' => [
                'documento_numero' => (string) ($salePayload['documento_numero'] ?? ''),
                'tipo_documento' => (string) ($salePayload['tipo_documento'] ?? ''),
                'fecha' => (string) ($salePayload['fecha'] ?? now()->format('Y-m-d H:i:s')),
                'subtotal' => number_format((float) ($salePayload['totals']['subtotal'] ?? 0), 2, '.', ''),
                'iva' => number_format((float) ($salePayload['totals']['iva'] ?? 0), 2, '.', ''),
                'igtf' => number_format((float) ($salePayload['totals']['igtf'] ?? 0), 2, '.', ''),
                'total' => number_format((float) ($salePayload['totals']['total'] ?? 0), 2, '.', ''),
                'moneda' => (string) ($salePayload['moneda'] ?? 'VES'),
            ],
            'pago' => [
                'monto' => number_format((float) ($payment['monto'] ?? 0), 2, '.', ''),
                'moneda' => (string) ($payment['moneda'] ?? 'VES'),
                'referencia' => $payment['referencia'] ?? null,
            ],
            'cliente_id' => $salePayload['cliente_id'] ?? null,
            'usuario_id' => $salePayload['usuario_id'] ?? null,
            'equipo' => [
                'id' => is_array($equipo) ? ($equipo['id'] ?? null) : null,
                'codigo' => is_array($equipo) ? ($equipo['codigo'] ?? null) : null,
                'nombre' => is_array($equipo) ? ($equipo['nombre'] ?? null) : null,
            ],
            'contexto' => [
                'ip' => $request->ip(),
                'host' => $request->getHost(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payment
     * @param  array<string, mixed>  $requestPayload
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function storeBiopagoTransactionAttempt(
        Request $request,
        BiopagoConfiguracion $config,
        array $payment,
        array $requestPayload,
        array $result,
        ?int $equipoId
    ): array {
        $user = $request->user();
        $sucursalId = $user && isset($user->sucursal_id) ? (int) $user->sucursal_id : null;
        $payloadSolicitud = json_encode($requestPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $responseBody = $result['body'] ?? null;
        $payloadRespuesta = is_string($responseBody)
            ? $responseBody
            : json_encode($responseBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $recordId = (int) DB::table('biopago_transacciones')->insertGetId([
            'configuracion_id' => (int) $config->id,
            'venta_id' => null,
            'sucursal_id' => $sucursalId,
            'equipo_id' => $equipoId,
            'usuario_id' => $user ? (int) $user->id : null,
            'estado' => ($result['ok'] ?? false) ? 'autorizado' : 'error',
            'referencia_externa' => $result['referencia'] ?? null,
            'codigo_respuesta' => $result['codigo'] ?? null,
            'mensaje_respuesta' => Str::limit((string) ($result['message'] ?? ''), 255, ''),
            'monto' => number_format((float) ($payment['monto'] ?? 0), 2, '.', ''),
            'moneda' => (string) ($payment['moneda'] ?? 'VES'),
            'intentos' => 1,
            'duracion_ms' => isset($result['duration_ms']) ? (int) $result['duration_ms'] : null,
            'payload_solicitud' => $payloadSolicitud,
            'payload_respuesta' => $payloadRespuesta,
            'solicitado_en' => now(),
            'completado_en' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'id' => $recordId,
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? null,
            'codigo' => $result['codigo'] ?? null,
            'referencia' => $result['referencia'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $transactions
     */
    private function linkBiopagoTransactionsToSale(int $saleId, array $transactions): void
    {
        if (!Schema::hasTable('biopago_transacciones')) {
            return;
        }

        $ids = collect($transactions)
            ->pluck('id')
            ->filter(fn ($id): bool => (int) $id > 0)
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
        if ($ids === []) {
            return;
        }

        DB::table('biopago_transacciones')
            ->whereIn('id', $ids)
            ->update([
                'venta_id' => $saleId,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, float>
     */
    private function extractProductReservationMap(array $items): array
    {
        $requestedByProduct = [];
        foreach ($items as $item) {
            if (!is_array($item) || ($item['tipo_linea'] ?? null) !== 'producto') {
                continue;
            }
            $productId = (int) ($item['item_id'] ?? 0);
            $qty = round((float) ($item['cantidad'] ?? 0), 4);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $requestedByProduct[$productId] = round((float) ($requestedByProduct[$productId] ?? 0) + $qty, 4);
        }

        return $this->expandReservationDemandByProduct($requestedByProduct);
    }

    /**
     * @param  array<int, float>  $requestedByProduct
     * @return array<int, float>
     */
    private function expandReservationDemandByProduct(array $requestedByProduct): array
    {
        $normalizedRequested = collect($requestedByProduct)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
        if ($normalizedRequested === []) {
            return [];
        }

        $composition = $this->resolveProductCompositionMap(array_keys($normalizedRequested));
        $expanded = [];

        foreach ($normalizedRequested as $productId => $qty) {
            $meta = $composition[(int) $productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );
            if (!$isComponentDriven) {
                $expanded[(int) $productId] = round((float) ($expanded[(int) $productId] ?? 0) + $qty, 4);
                continue;
            }

            $components = is_array($meta['componentes'] ?? null) ? $meta['componentes'] : [];
            if ($components === []) {
                $productName = trim((string) ($meta['nombre'] ?? ''));
                $label = $productName !== '' ? $productName : ('ID ' . $productId);
                throw ValidationException::withMessages([
                    'items' => "El producto compuesto {$label} no tiene componentes definidos.",
                ]);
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

        return collect($expanded)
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
     * @param  array<int, int>  $productIds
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
        if ($safeIds === []) {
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

        if ($componentDrivenIds === []) {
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

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, array<string, mixed>>
     */
    private function resolveEffectiveStockForProducts(
        array $productIds,
        ?string $excludeScopeToken = null,
        ?int $excludeSaleId = null
    ): array {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($safeIds === []) {
            return [];
        }

        $composition = $this->resolveProductCompositionMap($safeIds);
        $physicalIds = [];
        foreach ($safeIds as $productId) {
            $physicalIds[] = $productId;
            $meta = $composition[$productId] ?? null;
            if (!$this->isComponentDrivenProduct($meta['tipo_producto'] ?? null, $meta['modo_composicion'] ?? null)) {
                continue;
            }
            foreach ((array) ($meta['componentes'] ?? []) as $componentProductId => $requiredQty) {
                $componentId = (int) $componentProductId;
                if ($componentId <= 0 || (float) $requiredQty <= 0) {
                    continue;
                }
                $physicalIds[] = $componentId;
            }
        }
        $physicalIds = collect($physicalIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $stockTotals = DB::table('stock')
            ->whereIn('producto_id', $physicalIds)
            ->selectRaw('producto_id, SUM(cantidad) as stock_total')
            ->groupBy('producto_id')
            ->pluck('stock_total', 'producto_id');
        $reservedTotals = $this->resolveReservedTotalsByProduct($physicalIds, $excludeScopeToken, $excludeSaleId);

        $result = [];
        foreach ($safeIds as $productId) {
            $meta = $composition[$productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );

            if (!$isComponentDriven) {
                $stockTotal = round((float) ($stockTotals[$productId] ?? 0), 4);
                $stockReserved = round((float) ($reservedTotals[$productId] ?? 0), 4);
                $stockAvailable = round(max(0, $stockTotal - $stockReserved), 4);
                $result[$productId] = [
                    'stock_total' => $stockTotal,
                    'stock_reservado' => $stockReserved,
                    'stock_disponible' => $stockAvailable,
                    'stock_origen' => 'stock',
                    'componentes_total' => 0,
                    'compuesto_sin_componentes' => false,
                ];
                continue;
            }

            $components = (array) ($meta['componentes'] ?? []);
            if ($components === []) {
                $result[$productId] = [
                    'stock_total' => 0.0,
                    'stock_reservado' => 0.0,
                    'stock_disponible' => 0.0,
                    'stock_origen' => 'componentes',
                    'componentes_total' => 0,
                    'compuesto_sin_componentes' => true,
                ];
                continue;
            }

            $maxUnitsByStockTotal = null;
            $maxUnitsByStockAvailable = null;
            foreach ($components as $componentProductId => $requiredPerUnitRaw) {
                $componentId = (int) $componentProductId;
                $requiredPerUnit = round((float) $requiredPerUnitRaw, 4);
                if ($componentId <= 0 || $requiredPerUnit <= 0) {
                    continue;
                }

                $componentStockTotal = round((float) ($stockTotals[$componentId] ?? 0), 4);
                $componentStockReserved = round((float) ($reservedTotals[$componentId] ?? 0), 4);
                $componentStockAvailable = round(max(0, $componentStockTotal - $componentStockReserved), 4);

                $unitsByTotal = round(max(0, $componentStockTotal / $requiredPerUnit), 4);
                $unitsByAvailable = round(max(0, $componentStockAvailable / $requiredPerUnit), 4);

                $maxUnitsByStockTotal = $maxUnitsByStockTotal === null
                    ? $unitsByTotal
                    : min($maxUnitsByStockTotal, $unitsByTotal);
                $maxUnitsByStockAvailable = $maxUnitsByStockAvailable === null
                    ? $unitsByAvailable
                    : min($maxUnitsByStockAvailable, $unitsByAvailable);
            }

            $stockTotal = round(max(0, (float) ($maxUnitsByStockTotal ?? 0)), 4);
            $stockAvailable = round(max(0, (float) ($maxUnitsByStockAvailable ?? 0)), 4);
            $stockReserved = round(max(0, $stockTotal - $stockAvailable), 4);

            $result[$productId] = [
                'stock_total' => $stockTotal,
                'stock_reservado' => $stockReserved,
                'stock_disponible' => $stockAvailable,
                'stock_origen' => 'componentes',
                'componentes_total' => count($components),
                'compuesto_sin_componentes' => false,
            ];
        }

        return $result;
    }

    private function resolveReservationScopeToken(Request $request): ?string
    {
        $candidates = [
            $request->header(self::POS_RESERVATION_HEADER),
            $request->header(Str::lower(self::POS_RESERVATION_HEADER)),
            $request->input('pos_reserva_token'),
            $request->input('reserva_scope_token'),
        ];

        foreach ($candidates as $candidate) {
            $token = trim((string) $candidate);
            if ($token === '') {
                continue;
            }
            if (!preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
                continue;
            }

            return $token;
        }

        return null;
    }

    private function touchDraftLock(int $saleId, ?string $scopeToken, ?int $userId = null, ?int $equipoId = null): void
    {
        if ($saleId <= 0 || !Schema::hasTable('venta_bloqueos')) {
            return;
        }

        $token = trim((string) $scopeToken);
        if ($token === '' || !preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
            return;
        }

        $row = DB::table('venta_bloqueos')
            ->where('venta_id', '=', $saleId)
            ->lockForUpdate()
            ->first(['id']);

        $payload = [
            'scope_token' => $token,
            'usuario_id' => $userId,
            'dispositivo' => $this->resolveDeviceLabel(),
            'acquired_at' => now(),
            'expires_at' => now()->addMinutes(self::POS_DRAFT_LOCK_TTL_MINUTES),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
            $payload['equipo_id'] = $equipoId;
        }

        if ($row !== null) {
            DB::table('venta_bloqueos')
                ->where('id', '=', (int) $row->id)
                ->update($payload);

            return;
        }

        DB::table('venta_bloqueos')->insert(array_merge($payload, [
            'venta_id' => $saleId,
            'created_at' => now(),
        ]));
    }

    private function ensureDraftLock(Request $request, int $saleId, ?string $scopeToken = null): ?JsonResponse
    {
        if ($saleId <= 0 || !Schema::hasTable('venta_bloqueos')) {
            return null;
        }

        $token = $scopeToken !== null ? trim($scopeToken) : trim((string) $this->resolveReservationScopeToken($request));
        if ($token === '' || !preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes recargar el panel POS: falta token de sesion para bloquear borradores.',
            ], 422);
        }

        $userId = $request->user() ? (int) $request->user()->id : null;
        $equipoId = $this->resolveCurrentPosEquipoId($request);

        if (($equipoError = $this->ensureSaleEquipoAccess($request, $saleId, true)) !== null) {
            return $equipoError;
        }

        try {
            DB::beginTransaction();

            $lockColumns = [
                'id',
                'scope_token',
                'usuario_id',
                'dispositivo',
                'expires_at',
            ];
            if (Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
                $lockColumns[] = 'equipo_id';
            }
            $row = DB::table('venta_bloqueos')
                ->where('venta_id', '=', $saleId)
                ->lockForUpdate()
                ->first($lockColumns);

            if ($row !== null) {
                $currentToken = trim((string) ($row->scope_token ?? ''));
                $expiresAt = $row->expires_at !== null ? strtotime((string) $row->expires_at) : null;
                $isExpired = $expiresAt !== null && $expiresAt !== false && $expiresAt <= time();
                $isSameToken = $currentToken !== '' && hash_equals($currentToken, $token);
                $sameUser = $userId !== null && $row->usuario_id !== null && (int) $row->usuario_id === $userId;
                $currentDevice = trim((string) ($row->dispositivo ?? ''));
                $requestDevice = $this->resolveDeviceLabel();
                $sameDevice = $currentDevice !== '' && $requestDevice !== '' && hash_equals($currentDevice, $requestDevice);
                $rowEquipoId = property_exists($row, 'equipo_id') && $row->equipo_id !== null ? (int) $row->equipo_id : null;
                if ($equipoId !== null && $rowEquipoId !== null && $rowEquipoId !== $equipoId && !$isExpired) {
                    DB::rollBack();

                    return response()->json([
                        'ok' => false,
                        'message' => 'Este borrador pertenece a otro equipo POS y no puede abrirse desde este dispositivo.',
                    ], 423);
                }

                $sameEquipo = $equipoId !== null && $rowEquipoId !== null && $rowEquipoId === $equipoId;
                $canResume = $sameUser && $sameDevice && ($rowEquipoId === null || $sameEquipo);

                if (!$isSameToken && !$isExpired && !$canResume) {
                    DB::rollBack();

                    return response()->json([
                        'ok' => false,
                        'message' => 'Este borrador ya esta abierto en otro dispositivo. Cierra ese borrador o espera que expire el bloqueo.',
                    ], 423);
                }

                $updateData = [
                    'scope_token' => $token,
                    'usuario_id' => $userId,
                    'dispositivo' => $requestDevice,
                    'acquired_at' => now(),
                    'expires_at' => now()->addMinutes(self::POS_DRAFT_LOCK_TTL_MINUTES),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
                    $updateData['equipo_id'] = $equipoId;
                }
                DB::table('venta_bloqueos')
                    ->where('id', '=', (int) $row->id)
                    ->update($updateData);
                DB::commit();

                return null;
            }

            $insertData = [
                'venta_id' => $saleId,
                'scope_token' => $token,
                'usuario_id' => $userId,
                'dispositivo' => $this->resolveDeviceLabel(),
                'acquired_at' => now(),
                'expires_at' => now()->addMinutes(self::POS_DRAFT_LOCK_TTL_MINUTES),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
                $insertData['equipo_id'] = $equipoId;
            }
            DB::table('venta_bloqueos')->insert($insertData);
            DB::commit();

            return null;
        } catch (QueryException $exception) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo validar el bloqueo del borrador.'),
            ], 409);
        }
    }

    private function releaseDraftLock(int $saleId, ?string $scopeToken = null): void
    {
        if ($saleId <= 0 || !Schema::hasTable('venta_bloqueos')) {
            return;
        }

        $query = DB::table('venta_bloqueos')
            ->where('venta_id', '=', $saleId);
        $currentRequest = request();
        if ($currentRequest instanceof Request) {
            $equipoId = $this->resolveCurrentPosEquipoId($currentRequest);
            if ($equipoId !== null && Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
                $query->where('equipo_id', '=', $equipoId);
            }
        }

        $token = trim((string) $scopeToken);
        if ($token !== '' && preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
            $query->where('scope_token', '=', $token);
        }

        $query->delete();
    }

    private function resolveDeviceLabel(): string
    {
        $currentRequest = request();
        if ($currentRequest instanceof Request) {
            $equipo = $this->readPosEquipoFromRequest($currentRequest);
            if (is_array($equipo) && trim((string) ($equipo['codigo'] ?? '')) !== '') {
                return 'EQP:' . trim((string) $equipo['codigo']);
            }
        }

        $label = substr((string) request()->userAgent(), 0, 120);

        return trim($label) !== '' ? $label : 'POS';
    }

    private function resolveAvailableStockForProduct(
        int $productId,
        ?string $excludeScopeToken = null,
        ?int $excludeSaleId = null
    ): float {
        $snapshot = $this->resolveEffectiveStockForProducts([$productId], $excludeScopeToken, $excludeSaleId);

        return round((float) (($snapshot[$productId]['stock_disponible'] ?? 0)), 4);
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, float>
     */
    private function resolveReservedTotalsByProduct(
        array $productIds,
        ?string $excludeScopeToken = null,
        ?int $excludeSaleId = null
    ): array {
        if ($productIds === [] || !Schema::hasTable('stock_reservas')) {
            return [];
        }

        $query = $this->buildActiveReservationQuery()
            ->whereIn('sr.producto_id', $productIds);

        if ($excludeScopeToken !== null && trim($excludeScopeToken) !== '') {
            $safeScopeToken = trim($excludeScopeToken);
            $query->where(function ($builder) use ($safeScopeToken): void {
                $builder
                    ->whereNotNull('sr.venta_id')
                    ->orWhere(function ($subBuilder) use ($safeScopeToken): void {
                        $subBuilder
                            ->whereNull('sr.venta_id')
                            ->where('sr.scope_token', '<>', $safeScopeToken);
                    });
            });
        }

        if ($excludeSaleId !== null && $excludeSaleId > 0) {
            $query->where(function ($builder) use ($excludeSaleId): void {
                $builder
                    ->whereNull('sr.venta_id')
                    ->orWhere('sr.venta_id', '<>', $excludeSaleId);
            });
        }

        return $query
            ->selectRaw('sr.producto_id, SUM(sr.cantidad) as cantidad_reservada')
            ->groupBy('sr.producto_id')
            ->pluck('cantidad_reservada', 'sr.producto_id')
            ->map(static fn ($qty): float => round((float) $qty, 4))
            ->all();
    }

    private function buildActiveReservationQuery()
    {
        $query = DB::table('stock_reservas as sr')
            ->where('sr.estado', '=', 'activa');

        if (Schema::hasColumn('stock_reservas', 'expires_at')) {
            $query->where(function ($builder): void {
                $builder
                    ->whereNotNull('sr.venta_id')
                    ->orWhereNull('sr.expires_at')
                    ->orWhere('sr.expires_at', '>', now());
            });
        }

        return $query;
    }

    /**
     * @param  array<int, float>  $desiredByProduct
     */
    private function syncStockReservationsRows(
        string $scopeToken,
        array $desiredByProduct,
        ?int $saleId,
        ?int $userId,
        ?int $branchId,
        string $origin,
        ?int $equipoId = null
    ): void {
        if (!Schema::hasTable('stock_reservas')) {
            return;
        }

        $scopeToken = trim($scopeToken);
        if ($scopeToken === '') {
            return;
        }

        $normalizedDesired = collect($desiredByProduct)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
        $desiredProductIds = array_keys($normalizedDesired);

        if ($saleId !== null && $saleId > 0) {
            DB::table('stock_reservas')
                ->where('estado', '=', 'activa')
                ->where('venta_id', '=', $saleId)
                ->update([
                    'scope_token' => $scopeToken,
                    'expires_at' => null,
                    'updated_at' => now(),
                ]);
        }

        $existingRows = DB::table('stock_reservas')
            ->where('estado', '=', 'activa')
            ->where(function ($builder) use ($scopeToken, $saleId): void {
                if ($saleId !== null && $saleId > 0) {
                    $builder
                        ->where('venta_id', '=', $saleId)
                        ->orWhere(function ($subBuilder) use ($scopeToken): void {
                            $subBuilder
                                ->whereNull('venta_id')
                                ->where('scope_token', '=', $scopeToken);
                        });
                    return;
                }
                $builder
                    ->whereNull('venta_id')
                    ->where('scope_token', '=', $scopeToken);
            })
            ->lockForUpdate()
            ->get([
                'id',
                'scope_token',
                'venta_id',
                'producto_id',
                'cantidad',
            ]);

        if ($desiredProductIds !== []) {
            $stockRows = DB::table('stock')
                ->whereIn('producto_id', $desiredProductIds)
                ->selectRaw('producto_id, SUM(cantidad) as stock_total')
                ->groupBy('producto_id')
                ->lockForUpdate()
                ->get()
                ->pluck('stock_total', 'producto_id');

            $activeRows = $this->buildActiveReservationQuery()
                ->whereIn('sr.producto_id', $desiredProductIds)
                ->lockForUpdate()
                ->get([
                    'sr.id',
                    'sr.scope_token',
                    'sr.venta_id',
                    'sr.producto_id',
                    'sr.cantidad',
                ]);

            $reservedOthers = [];
            foreach ($activeRows as $row) {
                $productId = (int) $row->producto_id;
                $rowSaleId = $row->venta_id !== null ? (int) $row->venta_id : null;
                $rowScopeToken = trim((string) $row->scope_token);
                $isSameContext = false;
                if ($saleId !== null && $saleId > 0) {
                    $isSameContext = $rowSaleId === $saleId
                        || ($rowSaleId === null && $rowScopeToken === $scopeToken);
                } else {
                    $isSameContext = $rowSaleId === null && $rowScopeToken === $scopeToken;
                }
                if ($isSameContext) {
                    continue;
                }
                $reservedOthers[$productId] = round(
                    (float) ($reservedOthers[$productId] ?? 0) + (float) $row->cantidad,
                    4
                );
            }

            foreach ($normalizedDesired as $productId => $desiredQty) {
                $stockTotal = round((float) ($stockRows[$productId] ?? 0), 4);
                $otherQty = round((float) ($reservedOthers[$productId] ?? 0), 4);
                $available = round(max(0, $stockTotal - $otherQty), 4);
                if ($desiredQty > ($available + 0.0001)) {
                    $productName = DB::table('productos')
                        ->where('id', '=', $productId)
                        ->value('nombre');
                    $label = trim((string) $productName) !== '' ? trim((string) $productName) : ('ID ' . $productId);
                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente para {$label}. Disponible: " . number_format($available, 4, ',', '.'),
                    ]);
                }
            }
        }

        $rowsByProduct = [];
        foreach ($existingRows as $row) {
            $productId = (int) $row->producto_id;
            if (!isset($rowsByProduct[$productId])) {
                $rowsByProduct[$productId] = [];
            }
            $rowsByProduct[$productId][] = $row;
        }

        $releaseIds = [];
        foreach ($rowsByProduct as $productId => $rows) {
            $desiredQty = $normalizedDesired[(int) $productId] ?? null;
            if ($desiredQty === null) {
                foreach ($rows as $row) {
                    $releaseIds[] = (int) $row->id;
                }
                continue;
            }

            $primary = $rows[0];
            $updateData = [
                'scope_token' => $scopeToken,
                'venta_id' => $saleId,
                'usuario_id' => $userId,
                'sucursal_id' => $branchId,
                'cantidad' => number_format($desiredQty, 4, '.', ''),
                'origen' => $origin,
                'expires_at' => $saleId !== null ? null : now()->addMinutes(self::POS_RESERVATION_TTL_MINUTES),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('stock_reservas', 'equipo_id')) {
                $updateData['equipo_id'] = $equipoId;
            }
            DB::table('stock_reservas')
                ->where('id', '=', (int) $primary->id)
                ->update($updateData);

            if (count($rows) > 1) {
                foreach (array_slice($rows, 1) as $duplicate) {
                    $releaseIds[] = (int) $duplicate->id;
                }
            }

            unset($normalizedDesired[(int) $productId]);
        }

        foreach ($normalizedDesired as $productId => $desiredQty) {
            $insertData = [
                'scope_token' => $scopeToken,
                'venta_id' => $saleId,
                'usuario_id' => $userId,
                'sucursal_id' => $branchId,
                'producto_id' => (int) $productId,
                'cantidad' => number_format($desiredQty, 4, '.', ''),
                'estado' => 'activa',
                'origen' => $origin,
                'expires_at' => $saleId !== null ? null : now()->addMinutes(self::POS_RESERVATION_TTL_MINUTES),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('stock_reservas', 'equipo_id')) {
                $insertData['equipo_id'] = $equipoId;
            }
            DB::table('stock_reservas')->insert($insertData);
        }

        if ($releaseIds !== []) {
            DB::table('stock_reservas')
                ->whereIn('id', array_values(array_unique($releaseIds)))
                ->where('estado', '=', 'activa')
                ->update([
                    'estado' => 'liberada',
                    'expires_at' => null,
                    'updated_at' => now(),
                ]);
        }
    }

    private function releaseSaleReservations(int $saleId): void
    {
        if ($saleId <= 0 || !Schema::hasTable('stock_reservas')) {
            return;
        }

        DB::table('stock_reservas')
            ->where('estado', '=', 'activa')
            ->where('venta_id', '=', $saleId)
            ->update([
                'estado' => 'liberada',
                'expires_at' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<int, int>  $productIds
     */
    private function consumeSaleReservations(?int $saleId, ?string $scopeToken = null, array $productIds = []): void
    {
        if (!Schema::hasTable('stock_reservas')) {
            return;
        }

        $query = DB::table('stock_reservas')
            ->where('estado', '=', 'activa');

        if ($saleId !== null && $saleId > 0) {
            $query->where('venta_id', '=', $saleId);
        } elseif ($scopeToken !== null && trim($scopeToken) !== '') {
            $query->where('scope_token', '=', trim($scopeToken));
        } else {
            return;
        }

        if ($productIds !== []) {
            $safeIds = collect($productIds)
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();
            if ($safeIds !== []) {
                $query->whereIn('producto_id', $safeIds);
            }
        }

        $query->update([
            'estado' => 'consumida',
            'expires_at' => null,
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<int, float>  $productDemand
     */
    private function consumePhysicalStockForSale(array $productDemand, ?int $preferredBranchId = null): void
    {
        $normalizedDemand = collect($productDemand)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
        if ($normalizedDemand === []) {
            return;
        }
        if (!Schema::hasTable('stock')) {
            throw ValidationException::withMessages([
                'items' => 'No se encontro la tabla de stock para descontar la venta emitida.',
            ]);
        }

        $productIds = array_keys($normalizedDemand);
        $productLabels = DB::table('productos')
            ->whereIn('id', $productIds)
            ->pluck('nombre', 'id')
            ->map(static fn ($label): string => trim((string) $label))
            ->all();

        $stockQuery = DB::table('stock as st')
            ->whereIn('st.producto_id', $productIds);

        if (Schema::hasTable('almacenes')) {
            $stockQuery->leftJoin('almacenes as a', 'a.id', '=', 'st.almacen_id');
        }

        $stockQuery->select([
            'st.almacen_id',
            'st.producto_id',
            'st.cantidad',
        ]);

        if (Schema::hasTable('almacenes')) {
            if (Schema::hasColumn('almacenes', 'sucursal_id')) {
                $stockQuery->addSelect('a.sucursal_id');
                if ($preferredBranchId !== null && $preferredBranchId > 0) {
                    $stockQuery->orderByRaw(
                        'CASE WHEN a.sucursal_id = ? THEN 0 ELSE 1 END',
                        [$preferredBranchId]
                    );
                }
            }
            if (Schema::hasColumn('almacenes', 'activo')) {
                $stockQuery->addSelect('a.activo');
                $stockQuery->orderByDesc('a.activo');
            }
            if (Schema::hasColumn('almacenes', 'predeterminado')) {
                $stockQuery->orderByDesc('a.predeterminado');
            }
            if (Schema::hasColumn('almacenes', 'principal')) {
                $stockQuery->orderByDesc('a.principal');
            }
            if (Schema::hasColumn('almacenes', 'es_principal')) {
                $stockQuery->orderByDesc('a.es_principal');
            }
            if (Schema::hasColumn('almacenes', 'orden')) {
                $stockQuery->orderBy('a.orden');
            }
            if (Schema::hasColumn('almacenes', 'nombre')) {
                $stockQuery->orderBy('a.nombre');
            }
        }

        $stockRows = $stockQuery
            ->orderBy('st.producto_id')
            ->orderBy('st.almacen_id')
            ->lockForUpdate()
            ->get();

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

        foreach ($normalizedDemand as $productId => $requiredQty) {
            $rows = $rowsByProduct[(int) $productId] ?? [];
            $availableQty = round(collect($rows)->sum(static function ($row): float {
                return max(0, round((float) ($row->cantidad ?? 0), 4));
            }), 4);
            if ($availableQty + 0.0001 < $requiredQty) {
                $label = trim((string) ($productLabels[(int) $productId] ?? ''));
                if ($label === '') {
                    $label = 'ID ' . (int) $productId;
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
                    ->where('producto_id', '=', (int) $productId)
                    ->update($updateData);

                $remaining = round($remaining - $consumedQty, 4);
            }

            if ($remaining > 0.0001) {
                $label = trim((string) ($productLabels[(int) $productId] ?? ''));
                if ($label === '') {
                    $label = 'ID ' . (int) $productId;
                }

                throw ValidationException::withMessages([
                    'items' => "No se pudo descontar completamente el stock de {$label}. Reintenta la venta.",
                ]);
            }
        }
    }

    private function databaseErrorMessage(QueryException $exception, string $fallback): string
    {
        $message = trim((string) ($exception->errorInfo[2] ?? ''));
        if ($message === '') {
            return $fallback;
        }
        $lower = Str::lower($message);
        if (str_contains($lower, 'la venta ya esta emitida')) {
            return 'La venta ya esta emitida. Usa nota de credito/debito para correcciones.';
        }
        if (str_contains($lower, 'stock insuficiente')) {
            return 'No hay stock suficiente para emitir la venta.';
        }
        if (str_contains($lower, 'no existe almacen activo')) {
            return 'No existe almacen activo para la sucursal seleccionada.';
        }
        if (str_contains($lower, 'productos compuestos sin componentes')) {
            return 'Hay productos compuestos sin componentes definidos.';
        }
        if (str_contains($lower, 'ventas emitidas')) {
            return 'No se permite eliminar ventas emitidas.';
        }
        if (str_contains($lower, 'foreign key')) {
            return 'No se pudo completar la operacion por una restriccion de integridad referencial.';
        }

        return $message;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writePosSecurityAudit(Request $request, string $action, string $detail, array $payload = []): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $roleId = $this->resolveRoleId($userId);
        $equipo = $this->readPosEquipoFromRequest($request);
        $equipoId = $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
        $equipoCodigo = $equipo !== null ? trim((string) ($equipo['codigo'] ?? '')) : '';
        $normalizedAction = Str::lower(trim($action));
        $allowedActions = ['insert', 'update', 'delete', 'login', 'logout', 'anulacion', 'otros'];
        if (!in_array($normalizedAction, $allowedActions, true)) {
            $normalizedAction = 'otros';
        }

        $auditData = [
            'tabla' => 'ventas_pos',
            'registro_id' => 0,
            'accion' => $normalizedAction,
            'usuario_id' => $userId,
            'equipo_id' => $equipoId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'payload_json' => json_encode(array_merge([
                'module' => 'ventas.panel.security',
                'security_action' => $action,
                'route' => $request->path(),
                'method' => $request->method(),
                'equipo_id' => $equipoId,
                'equipo_codigo' => $equipoCodigo !== '' ? $equipoCodigo : null,
            ], $payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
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

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(
        Request $request,
        string $action,
        int $saleId,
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
        $equipo = $this->readPosEquipoFromRequest($request);
        $equipoId = $equipo !== null && isset($equipo['id']) ? (int) $equipo['id'] : null;
        $equipoCodigo = $equipo !== null ? trim((string) ($equipo['codigo'] ?? '')) : '';

        $auditData = [
            'tabla' => 'ventas',
            'registro_id' => $saleId,
            'accion' => $action,
            'usuario_id' => $userId,
            'equipo_id' => $equipoId,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode([
                'module' => 'ventas.panel',
                'route' => $request->path(),
                'method' => $request->method(),
                'sale_id' => $saleId,
                'equipo_id' => $equipoId,
                'equipo_codigo' => $equipoCodigo !== '' ? $equipoCodigo : null,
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

    /**
     * @param  object|array<string, mixed>  $saleRow
     */
    private function resolveAppliedUsdRateToVes($saleRow): ?float
    {
        $appliedValue = null;
        if (is_object($saleRow) && isset($saleRow->tasa_valor_aplicada)) {
            $appliedValue = (float) $saleRow->tasa_valor_aplicada;
        }
        if (is_array($saleRow) && isset($saleRow['tasa_valor_aplicada'])) {
            $appliedValue = (float) $saleRow['tasa_valor_aplicada'];
        }
        if ($appliedValue !== null && $appliedValue > 0) {
            return round($appliedValue, 2);
        }

        $rateId = null;
        if (is_object($saleRow) && isset($saleRow->tasa_id)) {
            $rateId = (int) $saleRow->tasa_id;
        }
        if (is_array($saleRow) && isset($saleRow['tasa_id'])) {
            $rateId = (int) $saleRow['tasa_id'];
        }
        if ($rateId !== null && $rateId > 0) {
            $byId = $this->resolveRateToVesFromId($rateId, 'USD');
            if ($byId !== null) {
                return $byId;
            }
        }

        return $this->resolveRateToVes('USD');
    }

    /**
     * @return array{id:int,value:float}
     */
    private function resolveAppliedSaleRate(?int $preferredRateId = null): array
    {
        if ($preferredRateId !== null && $preferredRateId > 0) {
            $byId = $this->resolveRateToVesFromId($preferredRateId, 'USD');
            if ($byId !== null && $byId > 0) {
                return [
                    'id' => $preferredRateId,
                    'value' => round($byId, 2),
                ];
            }
        }

        $row = DB::table('tasas_cambio')
            ->when(
                Schema::hasColumn('tasas_cambio', 'aprobado'),
                static fn ($builder) => $builder->where('aprobado', '=', 1),
                static fn ($builder) => $builder->when(
                    Schema::hasColumn('tasas_cambio', 'activo'),
                    static fn ($sub) => $sub->where('activo', '=', 1)
                )
            )
            ->where(function ($query): void {
                $query
                    ->where(function ($sub): void {
                        $sub
                            ->where('moneda_origen', '=', 'USD')
                            ->where('moneda_destino', '=', 'VES');
                    })
                    ->orWhere(function ($sub): void {
                        $sub
                            ->where('moneda_origen', '=', 'VES')
                            ->where('moneda_destino', '=', 'USD');
                    });
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first(['id', 'moneda_origen', 'moneda_destino', 'valor']);

        if ($row === null) {
            throw ValidationException::withMessages([
                'tasa_id' => 'Debes tener una tasa USD/VES activa para registrar la venta.',
            ]);
        }

        $rateId = (int) $row->id;
        $usdToVes = $this->resolveRateToVesFromId($rateId, 'USD');
        if ($usdToVes === null || $usdToVes <= 0) {
            throw ValidationException::withMessages([
                'tasa_id' => 'No existe una tasa USD/VES valida para registrar la venta.',
            ]);
        }

        return [
            'id' => $rateId,
            'value' => round($usdToVes, 2),
        ];
    }

    /**
     * @param  object|array<string, mixed>  $saleRow
     */
    private function resolveSaleRateToVes($saleRow, string $currency): ?float
    {
        if ($currency === 'VES') {
            return 1.0;
        }

        if ($currency === 'USD') {
            $appliedUsdRate = $this->resolveAppliedUsdRateToVes($saleRow);
            if ($appliedUsdRate !== null && $appliedUsdRate > 0) {
                return $appliedUsdRate;
            }
        }

        $rateId = null;
        if (is_object($saleRow) && isset($saleRow->tasa_id)) {
            $rateId = (int) $saleRow->tasa_id;
        }
        if (is_array($saleRow) && isset($saleRow['tasa_id'])) {
            $rateId = (int) $saleRow['tasa_id'];
        }
        if ($rateId !== null && $rateId > 0) {
            $byId = $this->resolveRateToVesFromId($rateId, $currency);
            if ($byId !== null) {
                return $byId;
            }
        }

        return $this->resolveRateToVes($currency);
    }

    private function resolveRateToVesFromId(int $rateId, string $currency): ?float
    {
        $row = DB::table('tasas_cambio')
            ->when(
                Schema::hasColumn('tasas_cambio', 'aprobado'),
                static fn ($builder) => $builder->where('aprobado', '=', 1),
                static fn ($builder) => $builder->when(
                    Schema::hasColumn('tasas_cambio', 'activo'),
                    static fn ($sub) => $sub->where('activo', '=', 1)
                )
            )
            ->where('id', '=', $rateId)
            ->first(['moneda_origen', 'moneda_destino', 'valor']);
        if ($row === null) {
            return null;
        }
        $origen = $this->normalizeCurrency((string) $row->moneda_origen);
        $destino = $this->normalizeCurrency((string) $row->moneda_destino);
        $value = round((float) $row->valor, 2);
        if ($value <= 0) {
            return null;
        }
        if ($currency === 'VES') {
            return 1.0;
        }
        if ($origen === $currency && $destino === 'VES') {
            return $value;
        }
        if ($origen === 'VES' && $destino === $currency) {
            return round(1 / $value, 2);
        }

        return null;
    }

    private function resolveRateBetweenFromId(int $rateId, string $fromCurrency, string $toCurrency): ?float
    {
        $from = $this->normalizeCurrency($fromCurrency);
        $to = $this->normalizeCurrency($toCurrency);
        if ($from === $to) {
            return 1.0;
        }

        $row = DB::table('tasas_cambio')
            ->when(
                Schema::hasColumn('tasas_cambio', 'aprobado'),
                static fn ($builder) => $builder->where('aprobado', '=', 1),
                static fn ($builder) => $builder->when(
                    Schema::hasColumn('tasas_cambio', 'activo'),
                    static fn ($sub) => $sub->where('activo', '=', 1)
                )
            )
            ->where('id', '=', $rateId)
            ->first(['moneda_origen', 'moneda_destino', 'valor']);
        if ($row === null) {
            return null;
        }

        $origin = $this->normalizeCurrency((string) $row->moneda_origen);
        $target = $this->normalizeCurrency((string) $row->moneda_destino);
        $value = round((float) $row->valor, 2);
        if ($value <= 0) {
            return null;
        }

        if ($origin === $from && $target === $to) {
            return round($value, 2);
        }
        if ($origin === $to && $target === $from) {
            return round(1 / $value, 2);
        }

        if ($origin === $from && $target === 'VES') {
            $toRate = $this->resolveRateToVes($to);
            if ($toRate !== null && $toRate > 0) {
                return round($value / $toRate, 2);
            }
        }
        if ($origin === 'VES' && $target === $from) {
            $fromToVes = round(1 / $value, 2);
            $toRate = $this->resolveRateToVes($to);
            if ($toRate !== null && $toRate > 0) {
                return round($fromToVes / $toRate, 2);
            }
        }

        return null;
    }

    private function resolveRateBetweenCurrencies(string $fromCurrency, string $toCurrency): ?float
    {
        $from = $this->normalizeCurrency($fromCurrency);
        $to = $this->normalizeCurrency($toCurrency);
        if ($from === $to) {
            return 1.0;
        }
        $fromToVes = $this->resolveRateToVes($from);
        $toToVes = $this->resolveRateToVes($to);
        if ($fromToVes === null || $toToVes === null || $toToVes <= 0) {
            return null;
        }

        return round($fromToVes / $toToVes, 2);
    }

    private function convertAmountBetweenCurrencies(float $amount, string $fromCurrency, string $toCurrency): ?float
    {
        $rate = $this->resolveRateBetweenCurrencies($fromCurrency, $toCurrency);
        if ($rate === null || $rate <= 0) {
            return null;
        }

        return round($amount * $rate, 2);
    }

    private function resolveRateToVes(string $currency): ?float
    {
        $from = $this->normalizeCurrency($currency);
        if ($from === 'VES') {
            return 1.0;
        }

        $baseQuery = DB::table('tasas_cambio')->when(
            Schema::hasColumn('tasas_cambio', 'aprobado'),
            static fn ($builder) => $builder->where('aprobado', '=', 1),
            static fn ($builder) => $builder->when(
                Schema::hasColumn('tasas_cambio', 'activo'),
                static fn ($sub) => $sub->where('activo', '=', 1)
            )
        );

        $direct = (clone $baseQuery)
            ->where('moneda_origen', '=', $from)
            ->where('moneda_destino', '=', 'VES')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($direct !== null && (float) $direct > 0) {
            return round((float) $direct, 2);
        }

        $inverse = (clone $baseQuery)
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $from)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($inverse !== null && (float) $inverse > 0) {
            return round(1 / (float) $inverse, 2);
        }

        return null;
    }

    private function normalizeCurrency(?string $value): string
    {
        $currency = strtoupper(trim((string) $value));
        if ($currency === '' || $currency === 'VEF') {
            return 'VES';
        }

        return $currency;
    }

    private function supportsCreditAccounts(): bool
    {
        return Schema::hasTable('ventas_credito') && Schema::hasTable('ventas_credito_abonos');
    }

    private function supportsCreditLocks(): bool
    {
        return $this->supportsCreditAccounts()
            && Schema::hasColumn('ventas_credito', 'lock_equipo_id')
            && Schema::hasColumn('ventas_credito', 'lock_expires_at');
    }

    private function resolveCreditLockEquipoLabel(?int $equipoId): ?string
    {
        $id = $equipoId !== null ? (int) $equipoId : 0;
        if ($id <= 0) {
            return null;
        }

        $code = $this->resolveCashEquipoCode($id);
        $label = $this->resolveCashEquipoLabel($id);
        if ($label !== null && trim($label) !== '') {
            return trim($label);
        }
        if ($code !== null && trim($code) !== '') {
            return 'caja ' . trim($code);
        }

        return null;
    }

    private function releaseOtherCreditLocksByEquipo(int $equipoId, int $exceptCreditId = 0): void
    {
        if ($equipoId <= 0 || !$this->supportsCreditLocks()) {
            return;
        }

        DB::table('ventas_credito')
            ->where('estado', '=', self::CREDIT_STATE_OPEN)
            ->where('lock_equipo_id', '=', $equipoId)
            ->when($exceptCreditId > 0, static fn ($builder) => $builder->where('id', '<>', $exceptCreditId))
            ->update([
                'lock_equipo_id' => null,
                'lock_expires_at' => null,
                'updated_at' => now(),
            ]);
    }

    private function resolveAssetPath(?string $path): ?string
    {
        $value = trim((string) $path);
        if ($value === '') {
            return null;
        }
        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        return asset(ltrim($value, '/'));
    }

    private function documentTypeLabel(string $type): string
    {
        return match ($type) {
            'factura' => 'Factura',
            'factura_simplificada' => 'Factura simplificada',
            'ticket' => 'Ticket',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    private function stateLabel(string $state): string
    {
        return match ($state) {
            'emitida' => 'Emitida',
            'anulada' => 'Anulada',
            default => 'Borrador',
        };
    }

    private function creditStateLabel(string $state): string
    {
        return match (Str::lower(trim($state))) {
            self::CREDIT_STATE_OPEN => 'Vigente',
            self::CREDIT_STATE_PAID => 'Pagada',
            self::CREDIT_STATE_CANCELED => 'Anulada',
            default => 'Vigente',
        };
    }
}

