<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VentaAdminController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const POS_ALLOWED_ROLE_NAMES = ['admin', 'supervisor', 'cajero', 'cajera'];

    private const CREDIT_STATE_OPEN = 'vigente';
    private const CREDIT_STATE_PAID = 'pagado';
    private const CREDIT_STATE_CANCELED = 'anulada';

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $roleNames = $this->resolveRoleNames($user ? (int) $user->id : null);
        $canUsePos = $this->hasAllowedPosRole($roleNames);
        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);

        return view('ventas.administracion.index', [
            'canUsePos' => $canUsePos,
            'posRoleNames' => $roleNames,
            'isAdminPos' => $this->hasAdminRole($roleNames),
            'branchId' => $branchId,
            'equipoId' => $equipoId,
            'usdRateVes' => $this->resolveRateToVes('USD'),
        ]);
    }

    public function draftList(Request $request): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => true,
                'rows' => [],
                'meta' => [
                    'sucursal_id' => null,
                    'transfer_targets' => [],
                ],
                'message' => 'No se pudo resolver una sucursal valida para listar borradores.',
            ]);
        }

        $search = trim((string) $request->query('q', ''));
        $equipoId = $this->resolveCurrentEquipoId($request);
        try {
            $hasPosEquiposTable = Schema::hasTable('pos_equipos');
            $hasOwnerEquipoId = Schema::hasColumn('ventas', 'equipo_id');
            $hasPosCodigo = $hasPosEquiposTable && Schema::hasColumn('pos_equipos', 'codigo');
            $hasPosNombre = $hasPosEquiposTable && Schema::hasColumn('pos_equipos', 'nombre');

            $hasVentaBloqueosTable = Schema::hasTable('venta_bloqueos');
            $hasBloqueoVentaId = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'venta_id');
            $hasBloqueoEquipoId = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'equipo_id');
            $hasBloqueoScope = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'scope_token');
            $hasBloqueoExpires = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'expires_at');

            $ownerJoinEnabled = $hasPosEquiposTable && $hasOwnerEquipoId;
            $lockJoinEnabled = $hasBloqueoVentaId;
            $lockEquipoJoinEnabled = $lockJoinEnabled && $hasBloqueoEquipoId && $hasPosEquiposTable;

            $query = DB::table('ventas as v')
                ->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
                ->where('v.sucursal_id', '=', $branchId)
                ->where('v.estado', '=', 'borrador')
                ->select([
                    'v.id',
                    'v.documento_numero',
                    'v.fecha',
                    'v.igtf',
                    'v.total',
                    'v.moneda',
                    'v.updated_at',
                    'c.rif as cliente_documento',
                    'c.razon_social as cliente_nombre',
                    $hasOwnerEquipoId ? 'v.equipo_id' : DB::raw('NULL as equipo_id'),
                ]);

            if ($ownerJoinEnabled) {
                $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'v.equipo_id');
            }
            if ($lockJoinEnabled) {
                $query->leftJoin('venta_bloqueos as vb', 'vb.venta_id', '=', 'v.id');
            }
            if ($lockEquipoJoinEnabled) {
                $query->leftJoin('pos_equipos as lpe', 'lpe.id', '=', 'vb.equipo_id');
            }

            $query->addSelect([
                ($ownerJoinEnabled && $hasPosCodigo) ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
                ($ownerJoinEnabled && $hasPosNombre) ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
                $lockJoinEnabled ? 'vb.id as lock_id' : DB::raw('NULL as lock_id'),
                ($lockJoinEnabled && $hasBloqueoScope) ? 'vb.scope_token as lock_scope_token' : DB::raw('NULL as lock_scope_token'),
                ($lockJoinEnabled && $hasBloqueoExpires) ? 'vb.expires_at as lock_expires_at' : DB::raw('NULL as lock_expires_at'),
                ($lockJoinEnabled && $hasBloqueoEquipoId) ? 'vb.equipo_id as lock_equipo_id' : DB::raw('NULL as lock_equipo_id'),
                ($lockEquipoJoinEnabled && $hasPosCodigo) ? 'lpe.codigo as lock_equipo_codigo' : DB::raw('NULL as lock_equipo_codigo'),
                ($lockEquipoJoinEnabled && $hasPosNombre) ? 'lpe.nombre as lock_equipo_nombre' : DB::raw('NULL as lock_equipo_nombre'),
            ]);

            if ($search !== '') {
                $query->where(function ($builder) use ($search, $ownerJoinEnabled, $hasPosCodigo, $hasPosNombre): void {
                    $builder
                        ->where('v.documento_numero', 'like', '%' . $search . '%')
                        ->orWhere('c.rif', 'like', '%' . $search . '%')
                        ->orWhere('c.razon_social', 'like', '%' . $search . '%');
                    if ($ownerJoinEnabled && $hasPosCodigo) {
                        $builder->orWhere('pe.codigo', 'like', '%' . $search . '%');
                    }
                    if ($ownerJoinEnabled && $hasPosNombre) {
                        $builder->orWhere('pe.nombre', 'like', '%' . $search . '%');
                    }
                });
            }

            $rows = $query
                ->orderByDesc('v.updated_at')
                ->orderByDesc('v.id')
                ->limit(200)
                ->get()
                ->map(function (object $row) use ($equipoId): array {
                    $lockExpiresAt = $row->lock_expires_at ? Carbon::parse((string) $row->lock_expires_at) : null;
                    $lockVigente = $row->lock_id !== null
                        && ($lockExpiresAt === null || !$lockExpiresAt->isPast());
                    $lockEquipoId = $row->lock_equipo_id !== null ? (int) $row->lock_equipo_id : null;
                    $lockCode = trim((string) ($row->lock_equipo_codigo ?? ''));
                    $lockName = trim((string) ($row->lock_equipo_nombre ?? ''));
                    $lockLabel = trim(implode(' | ', array_values(array_filter([$lockCode, $lockName], static fn ($value): bool => $value !== ''))));
                    $blockedElsewhere = $lockVigente
                        && $equipoId !== null
                        && $equipoId > 0
                        && $lockEquipoId !== null
                        && $lockEquipoId > 0
                        && $lockEquipoId !== $equipoId;
                    $ownerCode = trim((string) ($row->equipo_codigo ?? ''));
                    $ownerName = trim((string) ($row->equipo_nombre ?? ''));
                    $ownerLabel = trim(implode(' | ', array_values(array_filter([$ownerCode, $ownerName], static fn ($value): bool => $value !== ''))));
                    $customerDoc = trim((string) ($row->cliente_documento ?? ''));
                    $customerName = trim((string) ($row->cliente_nombre ?? ''));
                    $customerLabel = trim(implode(' | ', array_values(array_filter([$customerDoc, $customerName], static fn ($value): bool => $value !== ''))));
                    $todayPricing = $this->buildDraftCurrentPricing(
                        (int) $row->id,
                        trim((string) ($row->moneda ?? 'VES')),
                        (float) ($row->igtf ?? 0)
                    );

                    return array_merge([
                        'id' => (int) $row->id,
                        'documento_numero' => trim((string) ($row->documento_numero ?? '')),
                        'fecha' => $row->fecha ? date('Y-m-d H:i:s', strtotime((string) $row->fecha)) : null,
                        'fecha_label' => $row->fecha ? date('d/m/Y h:i A', strtotime((string) $row->fecha)) : null,
                        'total' => number_format((float) ($row->total ?? 0), 2, '.', ''),
                        'total_label' => number_format((float) ($row->total ?? 0), 2, ',', '.'),
                        'moneda' => trim((string) ($row->moneda ?? 'VES')),
                        'cliente_documento' => $customerDoc !== '' ? $customerDoc : null,
                        'cliente_nombre' => $customerName !== '' ? $customerName : 'Consumidor final',
                        'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Consumidor final',
                        'equipo_id' => $row->equipo_id !== null ? (int) $row->equipo_id : null,
                        'equipo_codigo' => $ownerCode !== '' ? $ownerCode : null,
                        'equipo_nombre' => $ownerName !== '' ? $ownerName : null,
                        'equipo_label' => $ownerLabel !== '' ? $ownerLabel : 'Sin caja asignada',
                        'lock_vigente' => $lockVigente,
                        'lock_equipo_id' => $lockVigente ? $lockEquipoId : null,
                        'lock_equipo_codigo' => $lockVigente && $lockCode !== '' ? $lockCode : null,
                        'lock_equipo_nombre' => $lockVigente && $lockName !== '' ? $lockName : null,
                        'lock_equipo_label' => $lockVigente && $lockLabel !== '' ? $lockLabel : null,
                        'lock_expires_at' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('Y-m-d H:i:s') : null,
                        'lock_expires_at_label' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('d/m/Y h:i A') : null,
                        'bloqueado_en_otra_caja' => $blockedElsewhere,
                        'can_transfer' => !$blockedElsewhere,
                        'can_delete' => !$blockedElsewhere,
                        'updated_at' => $row->updated_at ? date('Y-m-d H:i:s', strtotime((string) $row->updated_at)) : null,
                        'updated_at_label' => $row->updated_at ? date('d/m/Y h:i A', strtotime((string) $row->updated_at)) : null,
                    ], $todayPricing);
                })
                ->values();

            return response()->json([
                'ok' => true,
                'rows' => $rows,
                'meta' => [
                    'sucursal_id' => $branchId,
                    'transfer_targets' => $this->resolveBranchTransferTargets($branchId),
                    'tasa_hoy_usd_ves' => $this->resolveRateToVes('USD'),
                ],
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'ok' => true,
                'rows' => [],
                'meta' => [
                    'sucursal_id' => $branchId,
                    'transfer_targets' => [],
                    'tasa_hoy_usd_ves' => $this->resolveRateToVes('USD'),
                ],
                'message' => 'No se pudieron cargar los borradores en este servidor. Verifica migraciones pendientes de POS.',
            ]);
        }
    }

    public function draftShow(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $branchId = $this->resolveCurrentBranchId($request);
        if ($branchId === null || $branchId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver una sucursal valida para consultar el borrador.',
            ], 422);
        }
        try {
            $hasPosEquiposTable = Schema::hasTable('pos_equipos');
            $hasOwnerEquipoId = Schema::hasColumn('ventas', 'equipo_id');
            $hasPosCodigo = $hasPosEquiposTable && Schema::hasColumn('pos_equipos', 'codigo');
            $hasPosNombre = $hasPosEquiposTable && Schema::hasColumn('pos_equipos', 'nombre');

            $hasVentaBloqueosTable = Schema::hasTable('venta_bloqueos');
            $hasBloqueoVentaId = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'venta_id');
            $hasBloqueoEquipoId = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'equipo_id');
            $hasBloqueoExpires = $hasVentaBloqueosTable && Schema::hasColumn('venta_bloqueos', 'expires_at');
            $ownerJoinEnabled = $hasPosEquiposTable && $hasOwnerEquipoId;
            $lockJoinEnabled = $hasBloqueoVentaId;
            $lockEquipoJoinEnabled = $lockJoinEnabled && $hasBloqueoEquipoId && $hasPosEquiposTable;

            $query = DB::table('ventas as v')
                ->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
                ->leftJoin('users as u', 'u.id', '=', 'v.usuario_id')
                ->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id')
                ->where('v.id', '=', $venta)
                ->select([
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
                    Schema::hasColumn('ventas', 'subtotal_usd') ? 'v.subtotal_usd' : DB::raw('NULL as subtotal_usd'),
                    Schema::hasColumn('ventas', 'iva_usd') ? 'v.iva_usd' : DB::raw('NULL as iva_usd'),
                    Schema::hasColumn('ventas', 'igtf_usd') ? 'v.igtf_usd' : DB::raw('NULL as igtf_usd'),
                    Schema::hasColumn('ventas', 'total_usd') ? 'v.total_usd' : DB::raw('NULL as total_usd'),
                    'v.moneda',
                    'v.estado',
                    $hasOwnerEquipoId ? 'v.equipo_id' : DB::raw('NULL as equipo_id'),
                    'v.created_at',
                    'v.updated_at',
                    'c.rif as cliente_documento',
                    'c.razon_social as cliente_nombre',
                    'u.username as usuario_nombre',
                    's.codigo as sucursal_codigo',
                    's.nombre as sucursal_nombre',
                ]);

            if ($ownerJoinEnabled) {
                $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'v.equipo_id');
            }
            if ($lockJoinEnabled) {
                $query->leftJoin('venta_bloqueos as vb', 'vb.venta_id', '=', 'v.id');
            }
            if ($lockEquipoJoinEnabled) {
                $query->leftJoin('pos_equipos as lpe', 'lpe.id', '=', 'vb.equipo_id');
            }

            $query->addSelect([
                ($ownerJoinEnabled && $hasPosCodigo) ? 'pe.codigo as equipo_codigo' : DB::raw('NULL as equipo_codigo'),
                ($ownerJoinEnabled && $hasPosNombre) ? 'pe.nombre as equipo_nombre' : DB::raw('NULL as equipo_nombre'),
                $lockJoinEnabled ? 'vb.id as lock_id' : DB::raw('NULL as lock_id'),
                ($lockJoinEnabled && $hasBloqueoExpires) ? 'vb.expires_at as lock_expires_at' : DB::raw('NULL as lock_expires_at'),
                ($lockJoinEnabled && $hasBloqueoEquipoId) ? 'vb.equipo_id as lock_equipo_id' : DB::raw('NULL as lock_equipo_id'),
                ($lockEquipoJoinEnabled && $hasPosCodigo) ? 'lpe.codigo as lock_equipo_codigo' : DB::raw('NULL as lock_equipo_codigo'),
                ($lockEquipoJoinEnabled && $hasPosNombre) ? 'lpe.nombre as lock_equipo_nombre' : DB::raw('NULL as lock_equipo_nombre'),
            ]);

            $head = $query->first();

            if ($head === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador solicitado no existe.',
                ], 404);
            }
            if ((int) ($head->sucursal_id ?? 0) !== $branchId) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador pertenece a otra sucursal.',
                ], 403);
            }

            $items = DB::table('ventas_detalle as d')
                ->leftJoin('productos as p', 'p.id', '=', 'd.producto_id')
                ->leftJoin('servicios as sv', 'sv.id', '=', 'd.servicio_id')
                ->where('d.venta_id', '=', $venta)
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
                    Schema::hasColumn('ventas_detalle', 'precio_unitario_base') ? 'd.precio_unitario_base' : DB::raw('NULL as precio_unitario_base'),
                    Schema::hasColumn('ventas_detalle', 'moneda_base') ? 'd.moneda_base' : DB::raw('NULL as moneda_base'),
                    Schema::hasColumn('ventas_detalle', 'precio_unitario_usd') ? 'd.precio_unitario_usd' : DB::raw('NULL as precio_unitario_usd'),
                    Schema::hasColumn('ventas_detalle', 'descuento_usd') ? 'd.descuento_usd' : DB::raw('NULL as descuento_usd'),
                    Schema::hasColumn('ventas_detalle', 'total_usd') ? 'd.total_usd' : DB::raw('NULL as total_usd'),
                    'p.nombre as producto_nombre',
                    'sv.nombre as servicio_nombre',
                ])
                ->map(static function (object $row): array {
                    $description = trim((string) ($row->descripcion ?? ''));
                    if ($description === '') {
                        $description = trim((string) ($row->producto_nombre ?? ''));
                    }
                    if ($description === '') {
                        $description = trim((string) ($row->servicio_nombre ?? ''));
                    }
                    if ($description === '') {
                        $description = 'Item sin descripcion';
                    }

                    return [
                        'id' => (int) $row->id,
                        'tipo_linea' => $row->producto_id !== null ? 'producto' : 'servicio',
                        'item_id' => $row->producto_id !== null ? (int) $row->producto_id : (int) $row->servicio_id,
                        'sku' => trim((string) ($row->sku ?? '')),
                        'descripcion' => $description,
                        'cantidad' => number_format((float) ($row->cantidad ?? 0), 4, '.', ''),
                        'cantidad_label' => number_format((float) ($row->cantidad ?? 0), 4, ',', '.'),
                        'base_price' => $row->precio_unitario_base !== null ? number_format((float) ($row->precio_unitario_base ?? 0), 4, '.', '') : null,
                        'base_currency' => trim((string) ($row->moneda_base ?? '')) !== '' ? strtoupper(trim((string) $row->moneda_base)) : null,
                        'precio_unitario' => number_format((float) ($row->precio_unitario ?? 0), 4, '.', ''),
                        'precio_unitario_label' => number_format((float) ($row->precio_unitario ?? 0), 4, ',', '.'),
                        'precio_unitario_usd' => $row->precio_unitario_usd !== null ? number_format((float) ($row->precio_unitario_usd ?? 0), 4, '.', '') : null,
                        'descuento' => number_format((float) ($row->descuento ?? 0), 2, '.', ''),
                        'descuento_label' => number_format((float) ($row->descuento ?? 0), 2, ',', '.'),
                        'descuento_usd' => $row->descuento_usd !== null ? number_format((float) ($row->descuento_usd ?? 0), 2, '.', '') : null,
                        'total' => number_format((float) ($row->total ?? 0), 2, '.', ''),
                        'total_label' => number_format((float) ($row->total ?? 0), 2, ',', '.'),
                        'total_usd' => $row->total_usd !== null ? number_format((float) ($row->total_usd ?? 0), 2, '.', '') : null,
                    ];
                })
                ->values();
            $todayPricing = $this->buildDraftCurrentPricing(
                $venta,
                trim((string) ($head->moneda ?? 'VES')),
                (float) ($head->igtf ?? 0)
            );
            $todayItemsById = collect(is_array($todayPricing['items'] ?? null) ? $todayPricing['items'] : [])
                ->keyBy(static fn (array $item): int => (int) ($item['id'] ?? 0));
            $items = $items->map(static function (array $item) use ($todayItemsById): array {
                $todayItem = $todayItemsById->get((int) ($item['id'] ?? 0));
                if (!is_array($todayItem)) {
                    return $item;
                }

                return array_merge($item, $todayItem);
            })->values();

            $lockExpiresAt = $head->lock_expires_at ? Carbon::parse((string) $head->lock_expires_at) : null;
            $lockVigente = $head->lock_id !== null && ($lockExpiresAt === null || !$lockExpiresAt->isPast());
            $lockCode = trim((string) ($head->lock_equipo_codigo ?? ''));
            $lockName = trim((string) ($head->lock_equipo_nombre ?? ''));
            $lockLabel = trim(implode(' | ', array_values(array_filter([$lockCode, $lockName], static fn ($value): bool => $value !== ''))));
            $ownerCode = trim((string) ($head->equipo_codigo ?? ''));
            $ownerName = trim((string) ($head->equipo_nombre ?? ''));
            $ownerLabel = trim(implode(' | ', array_values(array_filter([$ownerCode, $ownerName], static fn ($value): bool => $value !== ''))));
            $customerDoc = trim((string) ($head->cliente_documento ?? ''));
            $customerName = trim((string) ($head->cliente_nombre ?? ''));
            $customerLabel = trim(implode(' | ', array_values(array_filter([$customerDoc, $customerName], static fn ($value): bool => $value !== ''))));

            return response()->json([
                'ok' => true,
                'data' => [
                    'id' => (int) $head->id,
                    'estado' => trim((string) ($head->estado ?? 'borrador')),
                    'documento_numero' => trim((string) ($head->documento_numero ?? '')),
                    'tipo_documento' => trim((string) ($head->tipo_documento ?? '')),
                    'fecha' => $head->fecha ? date('Y-m-d H:i:s', strtotime((string) $head->fecha)) : null,
                    'fecha_label' => $head->fecha ? date('d/m/Y h:i A', strtotime((string) $head->fecha)) : null,
                    'cliente_id' => $head->cliente_id !== null ? (int) $head->cliente_id : null,
                    'cliente_documento' => $customerDoc !== '' ? $customerDoc : null,
                    'cliente_nombre' => $customerName !== '' ? $customerName : 'Consumidor final',
                    'cliente_label' => $customerLabel !== '' ? $customerLabel : 'Consumidor final',
                    'usuario_id' => $head->usuario_id !== null ? (int) $head->usuario_id : null,
                    'usuario_nombre' => trim((string) ($head->usuario_nombre ?? '')) !== ''
                        ? trim((string) $head->usuario_nombre)
                        : 'Sistema',
                    'sucursal_id' => (int) ($head->sucursal_id ?? 0),
                    'sucursal_codigo' => trim((string) ($head->sucursal_codigo ?? '')),
                    'sucursal_nombre' => trim((string) ($head->sucursal_nombre ?? '')),
                    'equipo_id' => $head->equipo_id !== null ? (int) $head->equipo_id : null,
                    'equipo_label' => $ownerLabel !== '' ? $ownerLabel : 'Sin caja asignada',
                    'subtotal' => number_format((float) ($head->subtotal ?? 0), 2, '.', ''),
                    'subtotal_label' => number_format((float) ($head->subtotal ?? 0), 2, ',', '.'),
                    'subtotal_usd' => $head->subtotal_usd !== null ? number_format((float) ($head->subtotal_usd ?? 0), 2, '.', '') : null,
                    'iva' => number_format((float) ($head->iva ?? 0), 2, '.', ''),
                    'iva_label' => number_format((float) ($head->iva ?? 0), 2, ',', '.'),
                    'iva_usd' => $head->iva_usd !== null ? number_format((float) ($head->iva_usd ?? 0), 2, '.', '') : null,
                    'igtf' => number_format((float) ($head->igtf ?? 0), 2, '.', ''),
                    'igtf_label' => number_format((float) ($head->igtf ?? 0), 2, ',', '.'),
                    'igtf_usd' => $head->igtf_usd !== null ? number_format((float) ($head->igtf_usd ?? 0), 2, '.', '') : null,
                    'total' => number_format((float) ($head->total ?? 0), 2, '.', ''),
                    'total_label' => number_format((float) ($head->total ?? 0), 2, ',', '.'),
                    'total_usd' => $head->total_usd !== null ? number_format((float) ($head->total_usd ?? 0), 2, '.', '') : null,
                    'subtotal_hoy' => $todayPricing['subtotal_hoy'] ?? number_format((float) ($head->subtotal ?? 0), 2, '.', ''),
                    'subtotal_hoy_label' => $todayPricing['subtotal_hoy_label'] ?? number_format((float) ($head->subtotal ?? 0), 2, ',', '.'),
                    'subtotal_hoy_usd' => $todayPricing['subtotal_hoy_usd'] ?? null,
                    'subtotal_hoy_usd_label' => $todayPricing['subtotal_hoy_usd_label'] ?? null,
                    'iva_hoy' => $todayPricing['iva_hoy'] ?? number_format((float) ($head->iva ?? 0), 2, '.', ''),
                    'iva_hoy_label' => $todayPricing['iva_hoy_label'] ?? number_format((float) ($head->iva ?? 0), 2, ',', '.'),
                    'iva_hoy_usd' => $todayPricing['iva_hoy_usd'] ?? null,
                    'iva_hoy_usd_label' => $todayPricing['iva_hoy_usd_label'] ?? null,
                    'igtf_hoy' => $todayPricing['igtf_hoy'] ?? number_format((float) ($head->igtf ?? 0), 2, '.', ''),
                    'igtf_hoy_label' => $todayPricing['igtf_hoy_label'] ?? number_format((float) ($head->igtf ?? 0), 2, ',', '.'),
                    'igtf_hoy_usd' => $todayPricing['igtf_hoy_usd'] ?? null,
                    'igtf_hoy_usd_label' => $todayPricing['igtf_hoy_usd_label'] ?? null,
                    'total_hoy' => $todayPricing['total_hoy'] ?? number_format((float) ($head->total ?? 0), 2, '.', ''),
                    'total_hoy_label' => $todayPricing['total_hoy_label'] ?? number_format((float) ($head->total ?? 0), 2, ',', '.'),
                    'total_hoy_usd' => $todayPricing['total_hoy_usd'] ?? null,
                    'total_hoy_usd_label' => $todayPricing['total_hoy_usd_label'] ?? null,
                    'tasa_hoy_usd_ves' => $todayPricing['tasa_hoy_usd_ves'] ?? null,
                    'tasa_hoy_usd_ves_label' => $todayPricing['tasa_hoy_usd_ves_label'] ?? null,
                    'moneda' => trim((string) ($head->moneda ?? 'VES')),
                    'items' => $items,
                    'lock_vigente' => $lockVigente,
                    'lock_equipo_id' => $lockVigente && $head->lock_equipo_id !== null ? (int) $head->lock_equipo_id : null,
                    'lock_equipo_label' => $lockVigente && $lockLabel !== '' ? $lockLabel : null,
                    'lock_expires_at' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('Y-m-d H:i:s') : null,
                    'lock_expires_at_label' => $lockVigente && $lockExpiresAt !== null ? $lockExpiresAt->format('d/m/Y h:i A') : null,
                    'created_at' => $head->created_at ? date('Y-m-d H:i:s', strtotime((string) $head->created_at)) : null,
                    'updated_at' => $head->updated_at ? date('Y-m-d H:i:s', strtotime((string) $head->updated_at)) : null,
                ],
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo cargar el detalle del borrador en este servidor. Verifica migraciones pendientes de POS.',
            ], 422);
        }
    }

    public function transferDraft(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $validated = $request->validate([
            'destino_equipo_id' => ['required', 'integer', 'min:1', Rule::exists('pos_equipos', 'id')],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:120'],
        ], [
            'destino_equipo_id.required' => 'Debes seleccionar el equipo destino para transferir el borrador.',
            'destino_equipo_id.exists' => 'El equipo destino seleccionado no existe.',
            'admin_password.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $adminAuth = $this->authorizeSensitiveAction($request, 'admin_password');
        if ($adminAuth instanceof JsonResponse) {
            return $adminAuth;
        }

        $destinoEquipoId = (int) $validated['destino_equipo_id'];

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
        if ((int) ($destino->sucursal_id ?? 0) !== $branchId) {
            return response()->json([
                'ok' => false,
                'message' => 'Solo puedes transferir borradores a equipos de la misma sucursal.',
            ], 422);
        }

        $before = $this->basicSaleSnapshot($venta);

        try {
            DB::beginTransaction();

            $sale = DB::table('ventas')
                ->where('id', '=', $venta)
                ->lockForUpdate()
                ->first(['id', 'sucursal_id', 'estado', 'equipo_id', 'documento_numero']);
            if ($sale === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador seleccionado no existe.',
                ], 404);
            }
            if ((int) ($sale->sucursal_id ?? 0) !== $branchId) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador pertenece a otra sucursal.',
                ], 403);
            }
            if (trim((string) ($sale->estado ?? '')) !== 'borrador') {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Solo puedes transferir ventas en estado borrador.',
                ], 409);
            }

            if (($lockError = $this->ensureDraftEditableForEquipo($venta, $equipoId)) !== null) {
                DB::rollBack();
                return $lockError;
            }

            if (Schema::hasColumn('ventas', 'equipo_id')) {
                $updated = DB::table('ventas')
                    ->where('id', '=', $venta)
                    ->where('estado', '=', 'borrador')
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
            }

            if (Schema::hasTable('stock_reservas') && Schema::hasColumn('stock_reservas', 'equipo_id')) {
                DB::table('stock_reservas')
                    ->where('estado', '=', 'activa')
                    ->where('venta_id', '=', $venta)
                    ->update([
                        'equipo_id' => $destinoEquipoId,
                        'updated_at' => now(),
                    ]);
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

        $after = $this->basicSaleSnapshot($venta);
        $destinoLabel = trim((string) ($destino->codigo ?? '')) . ' | ' . trim((string) ($destino->nombre ?? ''));
        $this->writeAudit(
            $request,
            'update',
            'ventas',
            $venta,
            $before,
            $after,
            'Transferencia de borrador desde administracion POS.',
            [
                'module' => 'ventas.admin',
                'source_equipo_id' => $equipoId,
                'destino_equipo_id' => $destinoEquipoId,
                'authorized_by_admin_user_id' => (int) ($adminAuth['authorized_by_admin_user_id'] ?? 0),
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Borrador transferido correctamente a ' . trim($destinoLabel) . '.',
            'data' => [
                'venta_id' => $venta,
                'destino_equipo_id' => $destinoEquipoId,
                'destino_equipo_label' => trim($destinoLabel),
            ],
        ]);
    }

    public function secureDeleteDraft(Request $request, int $venta): JsonResponse
    {
        if (($forbidden = $this->guardPosAccess($request)) !== null) {
            return $forbidden;
        }

        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $adminAuth = $this->authorizeSensitiveAction($request, 'admin_password');
        if ($adminAuth instanceof JsonResponse) {
            return $adminAuth;
        }

        $before = $this->basicSaleSnapshot($venta);

        try {
            DB::beginTransaction();

            $sale = DB::table('ventas')
                ->where('id', '=', $venta)
                ->lockForUpdate()
                ->first(['id', 'sucursal_id', 'estado']);
            if ($sale === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador seleccionado no existe.',
                ], 404);
            }
            if ((int) ($sale->sucursal_id ?? 0) !== $branchId) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'El borrador pertenece a otra sucursal.',
                ], 403);
            }
            if (trim((string) ($sale->estado ?? '')) !== 'borrador') {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Solo puedes eliminar ventas en estado borrador.',
                ], 409);
            }

            if (($lockError = $this->ensureDraftEditableForEquipo($venta, $equipoId)) !== null) {
                DB::rollBack();
                return $lockError;
            }

            if (Schema::hasTable('stock_reservas')) {
                DB::table('stock_reservas')
                    ->where('estado', '=', 'activa')
                    ->where('venta_id', '=', $venta)
                    ->update([
                        'estado' => 'liberada',
                        'expires_at' => null,
                        'updated_at' => now(),
                    ]);
            }

            if (Schema::hasTable('venta_bloqueos')) {
                DB::table('venta_bloqueos')
                    ->where('venta_id', '=', $venta)
                    ->delete();
            }

            $deleted = DB::table('ventas')
                ->where('id', '=', $venta)
                ->where('estado', '=', 'borrador')
                ->delete();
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
            'ventas',
            $venta,
            $before,
            null,
            'Eliminacion de borrador desde administracion POS.',
            [
                'module' => 'ventas.admin',
                'authorized_by_admin_user_id' => (int) ($adminAuth['authorized_by_admin_user_id'] ?? 0),
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Borrador eliminado correctamente.',
            'data' => [
                'venta_id' => $venta,
            ],
        ]);
    }

    public function secureCancelCredit(Request $request, int $credito): JsonResponse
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

        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $adminAuth = $this->authorizeSensitiveAction($request, 'admin_password');
        if ($adminAuth instanceof JsonResponse) {
            return $adminAuth;
        }

        $before = $this->basicCreditSnapshot($credito);

        try {
            DB::beginTransaction();

            $creditSelect = ['id', 'venta_id', 'sucursal_id', 'estado', 'saldo_usd'];
            if (Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
                $creditSelect[] = 'lock_equipo_id';
            }
            if (Schema::hasColumn('ventas_credito', 'lock_expires_at')) {
                $creditSelect[] = 'lock_expires_at';
            }

            $creditRow = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->lockForUpdate()
                ->first($creditSelect);

            if ($creditRow === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'La cuenta a credito solicitada no existe.',
                ], 404);
            }
            if ((int) ($creditRow->sucursal_id ?? 0) !== $branchId) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Esta cuenta a credito pertenece a otra sucursal.',
                ], 403);
            }

            $state = Str::lower(trim((string) ($creditRow->estado ?? self::CREDIT_STATE_OPEN)));
            if ($state === self::CREDIT_STATE_CANCELED) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'La cuenta a credito ya estaba anulada.',
                ], 409);
            }
            if ($state === self::CREDIT_STATE_PAID) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'No puedes anular una cuenta a credito ya pagada.',
                ], 409);
            }

            $abonosCount = Schema::hasTable('ventas_credito_abonos')
                ? (int) DB::table('ventas_credito_abonos')
                    ->where('venta_credito_id', '=', $credito)
                    ->count()
                : 0;
            if ($abonosCount > 0) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'No puedes anular una cuenta con abonos registrados.',
                ], 409);
            }

            if ($this->supportsCreditLocks()) {
                $lockEquipoId = property_exists($creditRow, 'lock_equipo_id') && $creditRow->lock_equipo_id !== null
                    ? (int) $creditRow->lock_equipo_id
                    : null;
                $lockExpiresAt = property_exists($creditRow, 'lock_expires_at') && $creditRow->lock_expires_at
                    ? Carbon::parse((string) $creditRow->lock_expires_at)
                    : null;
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
                    $equipoLabel = $this->resolveEquipoLabel($lockEquipoId);
                    $message = $equipoLabel !== null
                        ? "Esta cuenta esta abierta en {$equipoLabel}. Debes liberarla desde esa caja antes de anular."
                        : 'Esta cuenta esta abierta en otra caja. Debes liberarla antes de anular.';

                    return response()->json([
                        'ok' => false,
                        'message' => $message,
                    ], 423);
                }
            }

            $updateData = [
                'estado' => self::CREDIT_STATE_CANCELED,
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('ventas_credito', 'pagada_en')) {
                $updateData['pagada_en'] = null;
            }
            if (Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
                $updateData['lock_equipo_id'] = null;
            }
            if (Schema::hasColumn('ventas_credito', 'lock_expires_at')) {
                $updateData['lock_expires_at'] = null;
            }

            DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->update($updateData);

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo anular la cuenta a credito.'),
            ], 409);
        }

        $after = $this->basicCreditSnapshot($credito);
        $this->writeAudit(
            $request,
            'anulacion',
            'ventas_credito',
            $credito,
            $before,
            $after,
            'Anulacion de cuenta a credito desde administracion POS.',
            [
                'module' => 'ventas.admin',
                'authorized_by_admin_user_id' => (int) ($adminAuth['authorized_by_admin_user_id'] ?? 0),
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta a credito anulada correctamente.',
            'data' => [
                'credito_id' => $credito,
            ],
        ]);
    }

    public function secureDeleteCredit(Request $request, int $credito): JsonResponse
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
        if (!Schema::hasTable('registros_eliminados')) {
            return response()->json([
                'ok' => false,
                'message' => 'Falta la tabla universal registros_eliminados. Ejecuta migraciones antes de eliminar cuentas a credito.',
            ], 503);
        }

        $branchId = $this->resolveCurrentBranchId($request);
        $equipoId = $this->resolveCurrentEquipoId($request);
        if ($branchId === null || $branchId <= 0 || $equipoId === null || $equipoId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo resolver equipo/sucursal del POS actual.',
            ], 422);
        }

        $adminAuth = $this->authorizeSensitiveAction($request, 'admin_password', true);
        if ($adminAuth instanceof JsonResponse) {
            return $adminAuth;
        }

        $before = $this->basicCreditSnapshot($credito);

        try {
            DB::beginTransaction();

            $creditSelect = ['id', 'venta_id', 'sucursal_id', 'estado'];
            if (Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
                $creditSelect[] = 'lock_equipo_id';
            }
            if (Schema::hasColumn('ventas_credito', 'lock_expires_at')) {
                $creditSelect[] = 'lock_expires_at';
            }

            $creditRow = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->lockForUpdate()
                ->first($creditSelect);

            if ($creditRow === null) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'La cuenta a credito solicitada no existe.',
                ], 404);
            }
            if ((int) ($creditRow->sucursal_id ?? 0) !== $branchId) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Esta cuenta a credito pertenece a otra sucursal.',
                ], 403);
            }

            $abonosCount = (int) DB::table('ventas_credito_abonos')
                ->where('venta_credito_id', '=', $credito)
                ->count();

            if ($this->supportsCreditLocks()) {
                $lockEquipoId = property_exists($creditRow, 'lock_equipo_id') && $creditRow->lock_equipo_id !== null
                    ? (int) $creditRow->lock_equipo_id
                    : null;
                $lockExpiresAt = property_exists($creditRow, 'lock_expires_at') && $creditRow->lock_expires_at
                    ? Carbon::parse((string) $creditRow->lock_expires_at)
                    : null;
                if ($lockExpiresAt !== null && $lockExpiresAt->isPast()) {
                    $lockEquipoId = null;
                }
                if ($lockEquipoId !== null && $lockEquipoId > 0 && $lockEquipoId !== $equipoId) {
                    DB::rollBack();
                    $equipoLabel = $this->resolveEquipoLabel($lockEquipoId);
                    $message = $equipoLabel !== null
                        ? "Esta cuenta esta abierta en {$equipoLabel}. Debes liberarla desde esa caja antes de eliminar."
                        : 'Esta cuenta esta abierta en otra caja. Debes liberarla antes de eliminar.';

                    return response()->json([
                        'ok' => false,
                        'message' => $message,
                    ], 423);
                }
            }

            $saleId = (int) ($creditRow->venta_id ?? 0);
            $creditBackup = $this->snapshotTableRow('ventas_credito', 'id', $credito);
            $creditPaymentsBackup = $this->snapshotTableRows('ventas_credito_abonos', 'venta_credito_id', $credito);
            $saleBackup = $saleId > 0 ? $this->snapshotTableRow('ventas', 'id', $saleId) : null;
            $saleDetailsBackup = $saleId > 0 ? $this->snapshotTableRows('ventas_detalle', 'venta_id', $saleId) : [];
            $salePaymentsBackup = $saleId > 0 && Schema::hasTable('pagos')
                ? $this->snapshotTableRows('pagos', 'venta_id', $saleId)
                : [];
            $stockImpact = $saleId > 0
                ? $this->restorePhysicalStockForCreditSale($saleId, $branchId, $request)
                : [];

            if ($saleId > 0 && Schema::hasTable('ventas')) {
                $saleUpdateData = [
                    'estado' => 'anulada',
                ];
                if (Schema::hasColumn('ventas', 'updated_at')) {
                    $saleUpdateData['updated_at'] = now();
                }
                DB::table('ventas')
                    ->where('id', '=', $saleId)
                    ->update($saleUpdateData);
            }

            DB::table('ventas_credito_abonos')
                ->where('venta_credito_id', '=', $credito)
                ->delete();

            $deleted = DB::table('ventas_credito')
                ->where('id', '=', $credito)
                ->delete();
            if ($deleted <= 0) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudo eliminar la cuenta a credito seleccionada.',
                ], 409);
            }

            $this->writeDeletedRecord($request, [
                'module' => 'ventas.admin',
                'table' => 'ventas_credito',
                'record_id' => $credito,
                'record_key' => $saleBackup !== null ? (string) ($saleBackup['documento_numero'] ?? '') : null,
                'title' => 'Cuenta a credito #' . $credito,
                'action' => 'delete',
                'importance' => 'critica',
                'reason' => 'Eliminacion de cuenta a credito desde administracion POS.',
                'authorized_by_admin_user_id' => (int) ($adminAuth['authorized_by_admin_user_id'] ?? 0),
                'sucursal_id' => $branchId,
                'equipo_id' => $equipoId,
                'data' => [
                    'credito' => $creditBackup,
                    'venta' => $saleBackup,
                ],
                'relations' => [
                    'ventas_credito_abonos' => $creditPaymentsBackup,
                    'ventas_detalle' => $saleDetailsBackup,
                    'pagos' => $salePaymentsBackup,
                ],
                'impact' => [
                    'abonos_eliminados' => $abonosCount,
                    'venta_id' => $saleId > 0 ? $saleId : null,
                    'venta_estado_nuevo' => $saleId > 0 ? 'anulada' : null,
                    'stock_reversado' => $stockImpact,
                ],
            ]);

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => $this->databaseErrorMessage($exception, 'No se pudo eliminar la cuenta a credito.'),
            ], 409);
        }

        $this->writeAudit(
            $request,
            'delete',
            'ventas_credito',
            $credito,
            $before,
            null,
            'Eliminacion de cuenta a credito desde administracion POS.',
            [
                'module' => 'ventas.admin',
                'authorized_by_admin_user_id' => (int) ($adminAuth['authorized_by_admin_user_id'] ?? 0),
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Cuenta a credito eliminada correctamente.',
            'data' => [
                'credito_id' => $credito,
            ],
        ]);
    }

    private function guardPosAccess(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para usar este modulo.',
            ], 401);
        }

        $roleNames = $this->resolveRoleNames((int) $user->id);
        if (!$this->hasAllowedPosRole($roleNames)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permisos para operar este modulo POS.',
            ], 403);
        }

        if (!Schema::hasTable('pos_equipos')) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontro la tabla pos_equipos. Ejecuta migraciones para habilitar sesiones por equipo POS.',
            ], 503);
        }

        $equipo = $this->equipoRegistry->resolve($request);
        if (is_array($equipo) && isset($equipo['id']) && (int) $equipo['id'] > 0) {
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
    private function resolveCurrentEquipo(Request $request): ?array
    {
        $cached = $request->attributes->get('pos_equipo');
        if (is_array($cached) && isset($cached['id']) && (int) $cached['id'] > 0) {
            return $cached;
        }

        $equipo = $this->equipoRegistry->resolve($request);
        if (is_array($equipo) && isset($equipo['id']) && (int) $equipo['id'] > 0) {
            $request->attributes->set('pos_equipo', $equipo);

            return $equipo;
        }

        return null;
    }

    private function resolveCurrentEquipoId(Request $request): ?int
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if (!is_array($equipo)) {
            return null;
        }
        $id = isset($equipo['id']) ? (int) $equipo['id'] : 0;

        return $id > 0 ? $id : null;
    }

    private function resolveCurrentBranchId(Request $request): ?int
    {
        $equipo = $this->resolveCurrentEquipo($request);
        if (is_array($equipo) && isset($equipo['sucursal_id']) && (int) $equipo['sucursal_id'] > 0) {
            return (int) $equipo['sucursal_id'];
        }

        $requestBranchId = (int) $request->input('sucursal_id', 0);
        if ($requestBranchId <= 0) {
            $requestBranchId = (int) $request->query('sucursal_id', 0);
        }
        if ($requestBranchId <= 0) {
            $requestBranchId = (int) $request->input('branch_id', 0);
        }
        if ($requestBranchId <= 0) {
            $requestBranchId = (int) $request->query('branch_id', 0);
        }
        if ($requestBranchId > 0) {
            return $requestBranchId;
        }

        return $request->user() && isset($request->user()->sucursal_id) && (int) $request->user()->sucursal_id > 0
            ? (int) $request->user()->sucursal_id
            : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resolveBranchTransferTargets(int $branchId, ?int $excludeEquipoId = null): array
    {
        if ($branchId <= 0 || !Schema::hasTable('pos_equipos')) {
            return [];
        }
        $hasSucursal = Schema::hasColumn('pos_equipos', 'sucursal_id');
        $hasCodigo = Schema::hasColumn('pos_equipos', 'codigo');
        $hasNombre = Schema::hasColumn('pos_equipos', 'nombre');

        $query = DB::table('pos_equipos');
        if ($hasSucursal) {
            $query->where('sucursal_id', '=', $branchId);
        }
        if (Schema::hasColumn('pos_equipos', 'activo')) {
            $query->where('activo', '=', 1);
        }
        if ($excludeEquipoId !== null && $excludeEquipoId > 0) {
            $query->where('id', '<>', $excludeEquipoId);
        }

        if ($hasCodigo) {
            $query->orderBy('codigo');
        }
        if ($hasNombre) {
            $query->orderBy('nombre');
        }
        $query->orderBy('id');

        $select = ['id'];
        $select[] = $hasCodigo ? 'codigo' : DB::raw('NULL as codigo');
        $select[] = $hasNombre ? 'nombre' : DB::raw('NULL as nombre');
        $select[] = $hasSucursal ? 'sucursal_id' : DB::raw('NULL as sucursal_id');

        try {
            return $query
                ->get($select)
                ->map(static function (object $row): array {
                    $code = trim((string) ($row->codigo ?? ''));
                    $name = trim((string) ($row->nombre ?? ''));
                    $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

                    return [
                        'id' => (int) ($row->id ?? 0),
                        'codigo' => $code !== '' ? $code : null,
                        'nombre' => $name !== '' ? $name : null,
                        'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
                        'label' => $label !== '' ? $label : ('Equipo #' . (int) ($row->id ?? 0)),
                    ];
                })
                ->filter(static fn (array $row): bool => (int) ($row['id'] ?? 0) > 0)
                ->values()
                ->all();
        } catch (QueryException $exception) {
            report($exception);

            return [];
        }
    }

    private function ensureDraftEditableForEquipo(int $venta, int $equipoId): ?JsonResponse
    {
        if ($venta <= 0 || $equipoId <= 0 || !Schema::hasTable('venta_bloqueos')) {
            return null;
        }

        $lockColumns = ['id'];
        if (Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
            $lockColumns[] = 'equipo_id';
        }
        if (Schema::hasColumn('venta_bloqueos', 'expires_at')) {
            $lockColumns[] = 'expires_at';
        }

        $row = DB::table('venta_bloqueos')
            ->where('venta_id', '=', $venta)
            ->lockForUpdate()
            ->first($lockColumns);

        if ($row === null) {
            return null;
        }

        $lockExpiresAt = property_exists($row, 'expires_at') && $row->expires_at
            ? Carbon::parse((string) $row->expires_at)
            : null;
        if ($lockExpiresAt !== null && $lockExpiresAt->isPast()) {
            DB::table('venta_bloqueos')
                ->where('id', '=', (int) $row->id)
                ->delete();

            return null;
        }

        $lockEquipoId = property_exists($row, 'equipo_id') && $row->equipo_id !== null
            ? (int) $row->equipo_id
            : null;
        if ($lockEquipoId !== null && $lockEquipoId > 0 && $lockEquipoId !== $equipoId) {
            $equipoLabel = $this->resolveEquipoLabel($lockEquipoId);
            $message = $equipoLabel !== null
                ? "Este borrador esta abierto en {$equipoLabel}. Debes liberarlo desde esa caja o esperar que venza el bloqueo."
                : 'Este borrador esta abierto en otra caja. Debes liberarlo desde esa caja o esperar que venza el bloqueo.';

            return response()->json([
                'ok' => false,
                'message' => $message,
            ], 423);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDraftCurrentPricing(int $saleId, string $saleCurrency, float $igtf = 0.0): array
    {
        $currency = $this->normalizeCurrency($saleCurrency);
        $usdRateVes = $this->resolveRateToVes('USD');
        $taxById = Schema::hasTable('impuestos')
            ? DB::table('impuestos')
                ->pluck('porcentaje', 'id')
                ->map(static fn ($value): float => round((float) $value, 4))
                ->all()
            : [];
        $hasServicesTable = Schema::hasTable('servicios');

        $items = DB::table('ventas_detalle as d')
            ->leftJoin('productos as p', 'p.id', '=', 'd.producto_id')
            ->when(
                $hasServicesTable,
                static fn ($query) => $query->leftJoin('servicios as sv', 'sv.id', '=', 'd.servicio_id')
            )
            ->where('d.venta_id', '=', $saleId)
            ->orderBy('d.id')
            ->get([
                'd.id',
                'd.producto_id',
                'd.servicio_id',
                'd.sku',
                'd.descripcion',
                'd.cantidad',
                'd.precio_unitario',
                Schema::hasColumn('ventas_detalle', 'precio_unitario_base') ? 'd.precio_unitario_base' : DB::raw('NULL as precio_unitario_base'),
                Schema::hasColumn('ventas_detalle', 'moneda_base') ? 'd.moneda_base' : DB::raw('NULL as moneda_base'),
                Schema::hasColumn('ventas_detalle', 'precio_unitario_usd') ? 'd.precio_unitario_usd' : DB::raw('NULL as precio_unitario_usd'),
                'd.descuento',
                Schema::hasColumn('ventas_detalle', 'descuento_usd') ? 'd.descuento_usd' : DB::raw('NULL as descuento_usd'),
                'd.impuesto_id',
                'd.total',
                Schema::hasColumn('ventas_detalle', 'total_usd') ? 'd.total_usd' : DB::raw('NULL as total_usd'),
                'p.nombre as producto_nombre',
                'p.precio_base as producto_precio_base',
                'p.moneda as producto_moneda',
                'p.impuesto_id as producto_impuesto_id',
                $hasServicesTable ? 'sv.nombre as servicio_nombre' : DB::raw('NULL as servicio_nombre'),
                $hasServicesTable ? 'sv.tarifa as servicio_tarifa' : DB::raw('NULL as servicio_tarifa'),
                $hasServicesTable ? 'sv.moneda as servicio_moneda' : DB::raw('NULL as servicio_moneda'),
                $hasServicesTable ? 'sv.impuesto_id as servicio_impuesto_id' : DB::raw('NULL as servicio_impuesto_id'),
            ]);

        $subtotal = 0.0;
        $iva = 0.0;
        $subtotalUsd = 0.0;
        $ivaUsd = 0.0;
        $igtf = round(max(0, $igtf), 2);
        $detailRows = [];

        foreach ($items as $row) {
            $description = trim((string) ($row->descripcion ?? ''));
            if ($description === '') {
                $description = trim((string) ($row->producto_nombre ?? ''));
            }
            if ($description === '') {
                $description = trim((string) ($row->servicio_nombre ?? ''));
            }
            if ($description === '') {
                $description = 'Item sin descripcion';
            }

            $lineType = $row->producto_id !== null
                ? 'producto'
                : ($row->servicio_id !== null ? 'servicio' : 'cargo');
            $storedUnit = round((float) ($row->precio_unitario ?? 0), 4);
            $quantity = round((float) ($row->cantidad ?? 0), 4);
            $discount = round((float) ($row->descuento ?? 0), 2);
            $hasStoredBase = $row->precio_unitario_base !== null
                && trim((string) ($row->moneda_base ?? '')) !== '';
            $storedBasePrice = round((float) ($row->precio_unitario_base ?? 0), 4);
            $storedBaseCurrency = $this->normalizeCurrency((string) ($row->moneda_base ?? $currency));
            $unitPrice = $storedUnit;
            $taxId = $row->impuesto_id !== null ? (int) $row->impuesto_id : null;
            $itemCurrency = $storedBaseCurrency;
            $unitBasePrice = $storedBasePrice;

            if ($lineType === 'producto') {
                $taxId = $taxId ?? ($row->producto_impuesto_id !== null ? (int) $row->producto_impuesto_id : null);
                if ($hasStoredBase) {
                    $itemCurrency = $storedBaseCurrency;
                    $unitBasePrice = $storedBasePrice;
                } else {
                    $hasCurrentProductPrice = $row->producto_precio_base !== null;
                    $itemCurrency = $hasCurrentProductPrice
                        ? $this->normalizeCurrency((string) ($row->producto_moneda ?? $currency))
                        : $storedBaseCurrency;
                    $unitBasePrice = $hasCurrentProductPrice
                        ? round((float) ($row->producto_precio_base ?? 0), 4)
                        : $storedBasePrice;
                }
                $unitPrice = $unitBasePrice;
                if ($itemCurrency !== $currency) {
                    $rate = $this->resolveRateBetweenCurrencies($itemCurrency, $currency);
                    $unitPrice = $rate !== null && $rate > 0
                        ? round($unitBasePrice * $rate, 4)
                        : $storedUnit;
                }
            } elseif ($lineType === 'servicio') {
                $taxId = $taxId ?? ($row->servicio_impuesto_id !== null ? (int) $row->servicio_impuesto_id : null);
                if ($hasStoredBase) {
                    $itemCurrency = $storedBaseCurrency;
                    $unitBasePrice = $storedBasePrice;
                } else {
                    $hasCurrentServicePrice = $row->servicio_tarifa !== null;
                    $itemCurrency = $hasCurrentServicePrice
                        ? $this->normalizeCurrency((string) ($row->servicio_moneda ?? $currency))
                        : $storedBaseCurrency;
                    $unitBasePrice = $hasCurrentServicePrice
                        ? round((float) ($row->servicio_tarifa ?? 0), 4)
                        : $storedBasePrice;
                }
                $unitPrice = $unitBasePrice;
                if ($itemCurrency !== $currency) {
                    $rate = $this->resolveRateBetweenCurrencies($itemCurrency, $currency);
                    $unitPrice = $rate !== null && $rate > 0
                        ? round($unitBasePrice * $rate, 4)
                        : $storedUnit;
                }
            } elseif ($storedBasePrice > 0) {
                $unitPrice = $storedBasePrice;
                if ($itemCurrency !== $currency) {
                    $rate = $this->resolveRateBetweenCurrencies($itemCurrency, $currency);
                    $unitPrice = $rate !== null && $rate > 0
                        ? round($storedBasePrice * $rate, 4)
                        : $storedUnit;
                }
            }

            $discountUsd = round((float) ($row->descuento_usd ?? 0), 2);
            if ($discountUsd > 0) {
                $discountLive = $this->convertAmountBetweenCurrencies($discountUsd, 'USD', $currency);
                if ($discountLive !== null && $discountLive >= 0) {
                    $discount = round($discountLive, 2);
                }
            }
            $gross = round($quantity * $unitPrice, 2);
            if ($discount > $gross) {
                $discount = $gross;
            }
            $taxPct = round((float) ($taxById[$taxId] ?? 0), 4);
            $lineTotal = round($gross - $discount, 2);
            if ($taxPct > 0) {
                $divider = 1 + ($taxPct / 100);
                $lineBase = round($lineTotal / $divider, 2);
                $lineTax = round($lineTotal - $lineBase, 2);
            } else {
                $lineBase = $lineTotal;
                $lineTax = 0.0;
            }

            $subtotal = round($subtotal + $lineBase, 2);
            $iva = round($iva + $lineTax, 2);

            $unitUsd = $row->precio_unitario_usd !== null
                ? round((float) ($row->precio_unitario_usd ?? 0), 4)
                : $this->convertAmountBetweenCurrencies($unitBasePrice, $itemCurrency, 'USD');
            if ($unitUsd !== null) {
                $unitUsd = round((float) $unitUsd, 4);
            }
            $totalUsd = $row->total_usd !== null
                ? round((float) ($row->total_usd ?? 0), 2)
                : ($unitUsd !== null ? round(max(0, ($quantity * $unitUsd) - $discountUsd), 2) : null);
            if ($totalUsd !== null) {
                if ($taxPct > 0) {
                    $divider = 1 + ($taxPct / 100);
                    $lineBaseUsd = round($totalUsd / $divider, 2);
                    $lineTaxUsd = round($totalUsd - $lineBaseUsd, 2);
                } else {
                    $lineBaseUsd = $totalUsd;
                    $lineTaxUsd = 0.0;
                }
                $subtotalUsd = round($subtotalUsd + $lineBaseUsd, 2);
                $ivaUsd = round($ivaUsd + $lineTaxUsd, 2);
            }

            $detailRows[] = [
                'id' => (int) $row->id,
                'tipo_linea' => $lineType,
                'sku' => trim((string) ($row->sku ?? '')),
                'descripcion' => $description,
                'cantidad' => number_format($quantity, 4, '.', ''),
                'cantidad_label' => number_format($quantity, 4, ',', '.'),
                'precio_unitario_hoy' => number_format($unitPrice, 4, '.', ''),
                'precio_unitario_hoy_label' => number_format($unitPrice, 4, ',', '.'),
                'precio_unitario_hoy_usd' => $unitUsd !== null ? number_format($unitUsd, 2, '.', '') : null,
                'precio_unitario_hoy_usd_label' => $unitUsd !== null ? number_format($unitUsd, 2, ',', '.') : null,
                'descuento_hoy' => number_format($discount, 2, '.', ''),
                'descuento_hoy_label' => number_format($discount, 2, ',', '.'),
                'total_hoy' => number_format($lineTotal, 2, '.', ''),
                'total_hoy_label' => number_format($lineTotal, 2, ',', '.'),
                'total_hoy_usd' => $totalUsd !== null ? number_format($totalUsd, 2, '.', '') : null,
                'total_hoy_usd_label' => $totalUsd !== null ? number_format($totalUsd, 2, ',', '.') : null,
            ];
        }

        $total = round($subtotal + $iva + $igtf, 2);
        $igtfUsd = $this->convertAmountBetweenCurrencies($igtf, $currency, 'USD');
        if ($igtfUsd !== null) {
            $igtfUsd = round((float) $igtfUsd, 2);
        }
        $totalUsd = round($subtotalUsd + $ivaUsd + (float) ($igtfUsd ?? 0), 2);

        return [
            'items' => $detailRows,
            'subtotal_hoy' => number_format($subtotal, 2, '.', ''),
            'subtotal_hoy_label' => number_format($subtotal, 2, ',', '.'),
            'subtotal_hoy_usd' => $subtotalUsd !== null ? number_format($subtotalUsd, 2, '.', '') : null,
            'subtotal_hoy_usd_label' => $subtotalUsd !== null ? number_format($subtotalUsd, 2, ',', '.') : null,
            'iva_hoy' => number_format($iva, 2, '.', ''),
            'iva_hoy_label' => number_format($iva, 2, ',', '.'),
            'iva_hoy_usd' => $ivaUsd !== null ? number_format($ivaUsd, 2, '.', '') : null,
            'iva_hoy_usd_label' => $ivaUsd !== null ? number_format($ivaUsd, 2, ',', '.') : null,
            'igtf_hoy' => number_format($igtf, 2, '.', ''),
            'igtf_hoy_label' => number_format($igtf, 2, ',', '.'),
            'igtf_hoy_usd' => $igtfUsd !== null ? number_format($igtfUsd, 2, '.', '') : null,
            'igtf_hoy_usd_label' => $igtfUsd !== null ? number_format($igtfUsd, 2, ',', '.') : null,
            'total_hoy' => number_format($total, 2, '.', ''),
            'total_hoy_label' => number_format($total, 2, ',', '.'),
            'total_hoy_usd' => $totalUsd !== null ? number_format($totalUsd, 2, '.', '') : null,
            'total_hoy_usd_label' => $totalUsd !== null ? number_format($totalUsd, 2, ',', '.') : null,
            'tasa_hoy_usd_ves' => $usdRateVes !== null ? number_format($usdRateVes, 2, '.', '') : null,
            'tasa_hoy_usd_ves_label' => $usdRateVes !== null ? number_format($usdRateVes, 2, ',', '.') : null,
        ];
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

        return round($fromToVes / $toToVes, 6);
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

        if (!Schema::hasTable('tasas_cambio')) {
            return null;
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

    private function resolveEquipoLabel(int $equipoId): ?string
    {
        if ($equipoId <= 0 || !Schema::hasTable('pos_equipos')) {
            return null;
        }
        $hasCodigo = Schema::hasColumn('pos_equipos', 'codigo');
        $hasNombre = Schema::hasColumn('pos_equipos', 'nombre');
        $columns = [];
        if ($hasCodigo) {
            $columns[] = 'codigo';
        } else {
            $columns[] = DB::raw('NULL as codigo');
        }
        if ($hasNombre) {
            $columns[] = 'nombre';
        } else {
            $columns[] = DB::raw('NULL as nombre');
        }

        try {
            $row = DB::table('pos_equipos')
                ->where('id', '=', $equipoId)
                ->first($columns);
            if ($row === null) {
                return null;
            }
        } catch (QueryException $exception) {
            report($exception);

            return null;
        }

        $code = trim((string) ($row->codigo ?? ''));
        $name = trim((string) ($row->nombre ?? ''));
        $label = trim(implode(' | ', array_values(array_filter([$code, $name], static fn ($value): bool => $value !== ''))));

        return $label !== '' ? $label : ('caja #' . $equipoId);
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function authorizeSensitiveAction(Request $request, string $passwordField = 'admin_password', bool $forcePassword = false): array|JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes iniciar sesion para ejecutar esta accion.',
            ], 401);
        }

        $roleNames = $this->resolveRoleNames((int) $user->id);
        if (!$forcePassword && $this->hasAdminRole($roleNames)) {
            return [
                'authorized_by_admin_user_id' => (int) $user->id,
                'is_current_user_admin' => true,
            ];
        }

        $validated = $request->validate([
            $passwordField => ['required', 'string', 'min:6', 'max:120'],
        ], [
            $passwordField . '.required' => 'Debes ingresar la clave de administrador para continuar.',
            $passwordField . '.min' => 'La clave de administrador ingresada no es valida.',
        ]);

        $password = trim((string) ($validated[$passwordField] ?? ''));
        $adminUser = $this->resolveAdminUserByPassword($password);
        if ($adminUser === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La clave de administrador no es valida.',
            ], 422);
        }

        return [
            'authorized_by_admin_user_id' => (int) ($adminUser['id'] ?? 0),
            'is_current_user_admin' => false,
        ];
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    private function hasAllowedPosRole(array $roleNames): bool
    {
        if ($roleNames === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            $normalized = Str::lower(trim((string) $roleName));
            if (in_array($normalized, self::POS_ALLOWED_ROLE_NAMES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    private function hasAdminRole(array $roleNames): bool
    {
        if ($roleNames === []) {
            return false;
        }

        foreach ($roleNames as $roleName) {
            $normalized = Str::lower(trim((string) $roleName));
            if ($normalized === 'admin' || Str::contains($normalized, 'admin')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveAdminUserByPassword(string $plainPassword): ?array
    {
        $password = trim($plainPassword);
        if ($password === '' || !Schema::hasTable('users') || !Schema::hasTable('user_roles') || !Schema::hasTable('roles')) {
            return null;
        }
        if (!Schema::hasColumn('user_roles', 'user_id')) {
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

        $roleNameColumn = null;
        if (Schema::hasColumn('roles', 'nombre')) {
            $roleNameColumn = 'nombre';
        } elseif (Schema::hasColumn('roles', 'name')) {
            $roleNameColumn = 'name';
        }
        if ($roleNameColumn === null) {
            return null;
        }

        $passwordColumn = null;
        if (Schema::hasColumn('users', 'password_hash')) {
            $passwordColumn = 'password_hash';
        } elseif (Schema::hasColumn('users', 'password')) {
            $passwordColumn = 'password';
        }
        if ($passwordColumn === null) {
            return null;
        }

        $query = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.' . $roleColumn)
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where(function ($builder) use ($roleNameColumn): void {
                $builder
                    ->whereRaw('LOWER(TRIM(r.' . $roleNameColumn . ')) = ?', ['admin'])
                    ->orWhereRaw('LOWER(TRIM(r.' . $roleNameColumn . ')) LIKE ?', ['%admin%']);
            });

        if (Schema::hasColumn('users', 'status')) {
            $query->where('u.status', '=', 'active');
        }
        if (Schema::hasColumn('users', 'locked_until')) {
            $query->where(function ($builder): void {
                $builder
                    ->whereNull('u.locked_until')
                    ->orWhere('u.locked_until', '<=', now());
            });
        }

        $users = $query
            ->distinct()
            ->get([
                'u.id',
                DB::raw('u.' . $passwordColumn . ' as password_value'),
            ]);

        foreach ($users as $candidate) {
            $hash = trim((string) ($candidate->password_value ?? ''));
            if ($hash === '') {
                continue;
            }
            if (Hash::check($password, $hash)) {
                return [
                    'id' => (int) $candidate->id,
                ];
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function resolveRoleNames(?int $userId): array
    {
        if ($userId === null || $userId <= 0 || !Schema::hasTable('roles') || !Schema::hasTable('user_roles')) {
            return [];
        }
        if (!Schema::hasColumn('user_roles', 'user_id')) {
            return [];
        }

        $roleFkColumn = null;
        if (Schema::hasColumn('user_roles', 'role_id')) {
            $roleFkColumn = 'role_id';
        } elseif (Schema::hasColumn('user_roles', 'rol_id')) {
            $roleFkColumn = 'rol_id';
        }
        if ($roleFkColumn === null) {
            return [];
        }

        $roleNameColumn = null;
        if (Schema::hasColumn('roles', 'nombre')) {
            $roleNameColumn = 'nombre';
        } elseif (Schema::hasColumn('roles', 'name')) {
            $roleNameColumn = 'name';
        }
        if ($roleNameColumn === null) {
            return [];
        }

        return DB::table('roles as r')
            ->join('user_roles as ur', 'ur.' . $roleFkColumn, '=', 'r.id')
            ->where('ur.user_id', '=', $userId)
            ->orderBy('r.' . $roleNameColumn)
            ->pluck('r.' . $roleNameColumn)
            ->map(static fn ($value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotTableRow(string $table, string $column, int $id): ?array
    {
        if ($id <= 0 || !Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return null;
        }

        $row = DB::table($table)->where($column, '=', $id)->first();

        return $row !== null ? $this->normalizeSnapshotRow($row) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function snapshotTableRows(string $table, string $column, int $id): array
    {
        if ($id <= 0 || !Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return [];
        }

        $query = DB::table($table)->where($column, '=', $id);
        if (Schema::hasColumn($table, 'id')) {
            $query->orderBy('id');
        }

        return $query
            ->get()
            ->map(fn (object $row): array => $this->normalizeSnapshotRow($row))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeSnapshotRow(object $row): array
    {
        $result = [];
        foreach ((array) $row as $key => $value) {
            $result[$key] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d H:i:s')
                : $value;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeDeletedRecord(Request $request, array $payload): void
    {
        if (!Schema::hasTable('registros_eliminados')) {
            return;
        }

        $user = $request->user();
        $data = [
            'modulo' => trim((string) ($payload['module'] ?? 'sistema')),
            'tabla' => trim((string) ($payload['table'] ?? '')),
            'registro_id' => isset($payload['record_id']) ? (int) $payload['record_id'] : null,
            'registro_clave' => isset($payload['record_key']) && trim((string) $payload['record_key']) !== ''
                ? Str::limit(trim((string) $payload['record_key']), 160, '')
                : null,
            'titulo' => isset($payload['title']) && trim((string) $payload['title']) !== ''
                ? Str::limit(trim((string) $payload['title']), 220, '')
                : null,
            'accion' => trim((string) ($payload['action'] ?? 'delete')) ?: 'delete',
            'importancia' => trim((string) ($payload['importance'] ?? 'alta')) ?: 'alta',
            'motivo' => isset($payload['reason']) && trim((string) $payload['reason']) !== ''
                ? Str::limit(trim((string) $payload['reason']), 255, '')
                : null,
            'datos_json' => json_encode($payload['data'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'relaciones_json' => json_encode($payload['relations'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'impacto_json' => json_encode($payload['impact'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'eliminado_por_user_id' => $user ? (int) $user->id : null,
            'autorizado_por_user_id' => isset($payload['authorized_by_admin_user_id'])
                ? (int) $payload['authorized_by_admin_user_id']
                : null,
            'equipo_id' => isset($payload['equipo_id']) ? (int) $payload['equipo_id'] : null,
            'sucursal_id' => isset($payload['sucursal_id']) ? (int) $payload['sucursal_id'] : null,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'eliminado_en' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('registros_eliminados'));
        $insertData = array_intersect_key($data, $columns);
        if ($insertData === [] || trim((string) ($insertData['tabla'] ?? '')) === '') {
            return;
        }

        DB::table('registros_eliminados')->insert($insertData);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function restorePhysicalStockForCreditSale(int $saleId, int $branchId, Request $request): array
    {
        if ($saleId <= 0 || !Schema::hasTable('ventas_detalle') || !Schema::hasTable('stock')) {
            return [];
        }

        $requested = DB::table('ventas_detalle')
            ->where('venta_id', '=', $saleId)
            ->whereNotNull('producto_id')
            ->get(['producto_id', 'cantidad'])
            ->reduce(static function (array $carry, object $row): array {
                $productId = (int) ($row->producto_id ?? 0);
                $qty = round((float) ($row->cantidad ?? 0), 4);
                if ($productId > 0 && $qty > 0) {
                    $carry[$productId] = round((float) ($carry[$productId] ?? 0) + $qty, 4);
                }

                return $carry;
            }, []);

        $demand = $this->expandStockDemandByProduct($requested);
        if ($demand === []) {
            return [];
        }

        $result = [];
        foreach ($demand as $productId => $qty) {
            $stockRow = $this->resolveRestockTargetRow((int) $productId, $branchId);
            $almacenId = $stockRow !== null
                ? (int) ($stockRow->almacen_id ?? 0)
                : $this->resolveRestockWarehouseId($branchId);
            if ($almacenId <= 0) {
                $result[] = [
                    'producto_id' => (int) $productId,
                    'cantidad' => number_format((float) $qty, 4, '.', ''),
                    'restaurado' => false,
                    'motivo' => 'No se encontro almacen para restaurar stock.',
                ];
                continue;
            }

            $before = $stockRow !== null ? round((float) ($stockRow->cantidad ?? 0), 4) : 0.0;
            $after = round($before + (float) $qty, 4);
            $stockCost = $stockRow !== null && property_exists($stockRow, 'costo_promedio')
                ? $stockRow->costo_promedio
                : null;
            $cost = $stockCost !== null
                ? round((float) $stockCost, 4)
                : $this->resolveProductCost((int) $productId);

            if ($stockRow !== null) {
                $updateData = ['cantidad' => number_format($after, 4, '.', '')];
                if (Schema::hasColumn('stock', 'actualizado_en')) {
                    $updateData['actualizado_en'] = now();
                }
                if (Schema::hasColumn('stock', 'updated_at')) {
                    $updateData['updated_at'] = now();
                }

                DB::table('stock')
                    ->where('almacen_id', '=', $almacenId)
                    ->where('producto_id', '=', (int) $productId)
                    ->update($updateData);
            } else {
                $insertData = [
                    'almacen_id' => $almacenId,
                    'producto_id' => (int) $productId,
                    'cantidad' => number_format($after, 4, '.', ''),
                    'costo_promedio' => number_format($cost, 4, '.', ''),
                    'actualizado_en' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $stockColumns = array_flip(Schema::getColumnListing('stock'));
                DB::table('stock')->insert(array_intersect_key($insertData, $stockColumns));
            }

            $movementId = $this->writeStockReturnMovement($request, $almacenId, (int) $productId, (float) $qty, $cost, $saleId);
            $result[] = [
                'producto_id' => (int) $productId,
                'almacen_id' => $almacenId,
                'cantidad' => number_format((float) $qty, 4, '.', ''),
                'stock_before' => number_format($before, 4, '.', ''),
                'stock_after' => number_format($after, 4, '.', ''),
                'inventario_movimiento_id' => $movementId,
                'restaurado' => true,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, float>  $requestedByProduct
     * @return array<int, float>
     */
    private function expandStockDemandByProduct(array $requestedByProduct): array
    {
        $normalized = collect($requestedByProduct)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
        if ($normalized === []) {
            return [];
        }
        if (!Schema::hasTable('productos') || !Schema::hasTable('producto_componentes')) {
            return $normalized;
        }
        if (
            !Schema::hasColumn('productos', 'tipo_producto')
            || !Schema::hasColumn('productos', 'modo_composicion')
            || !Schema::hasColumn('producto_componentes', 'producto_padre_id')
            || !Schema::hasColumn('producto_componentes', 'producto_componente_id')
        ) {
            return $normalized;
        }

        $composition = $this->resolveProductCompositionMap(array_keys($normalized));
        $expanded = [];
        foreach ($normalized as $productId => $qty) {
            $meta = $composition[(int) $productId] ?? null;
            if (!$this->isComponentDrivenProduct($meta['tipo_producto'] ?? null, $meta['modo_composicion'] ?? null)) {
                $expanded[(int) $productId] = round((float) ($expanded[(int) $productId] ?? 0) + $qty, 4);
                continue;
            }

            $components = is_array($meta['componentes'] ?? null) ? $meta['componentes'] : [];
            if ($components === []) {
                $expanded[(int) $productId] = round((float) ($expanded[(int) $productId] ?? 0) + $qty, 4);
                continue;
            }
            foreach ($components as $componentProductId => $requiredQtyPerUnit) {
                $componentId = (int) $componentProductId;
                $requiredPerUnit = round((float) $requiredQtyPerUnit, 4);
                if ($componentId <= 0 || $requiredPerUnit <= 0) {
                    continue;
                }
                $expanded[$componentId] = round((float) ($expanded[$componentId] ?? 0) + ($qty * $requiredPerUnit), 4);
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

    private function isComponentDrivenProduct($tipoProducto, $modoComposicion): bool
    {
        $tipo = Str::lower(trim((string) $tipoProducto));
        $modo = Str::lower(trim((string) $modoComposicion));
        if ($tipo !== 'compuesto') {
            return false;
        }

        return $modo === 'descontar_componentes' || $modo === 'stock_propio' || $modo === '';
    }

    private function resolveRestockTargetRow(int $productId, int $branchId): ?object
    {
        if ($productId <= 0 || !Schema::hasTable('stock')) {
            return null;
        }

        $query = DB::table('stock as st')
            ->where('st.producto_id', '=', $productId);
        if (Schema::hasTable('almacenes')) {
            $query->leftJoin('almacenes as a', 'a.id', '=', 'st.almacen_id');
            if (Schema::hasColumn('almacenes', 'sucursal_id') && $branchId > 0) {
                $query->orderByRaw('CASE WHEN a.sucursal_id = ? THEN 0 ELSE 1 END', [$branchId]);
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
        }

        $select = ['st.almacen_id', 'st.producto_id', 'st.cantidad'];
        if (Schema::hasColumn('stock', 'costo_promedio')) {
            $select[] = 'st.costo_promedio';
        }

        return $query
            ->orderBy('st.almacen_id')
            ->lockForUpdate()
            ->first($select);
    }

    private function resolveRestockWarehouseId(int $branchId): int
    {
        if (!Schema::hasTable('almacenes')) {
            return 0;
        }

        $query = DB::table('almacenes');
        if (Schema::hasColumn('almacenes', 'activo')) {
            $query->where('activo', '=', 1);
        }
        if (Schema::hasColumn('almacenes', 'sucursal_id') && $branchId > 0) {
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

    private function resolveProductCost(int $productId): float
    {
        if ($productId <= 0 || !Schema::hasTable('productos')) {
            return 0.0;
        }

        foreach (['costo_base', 'costo_promedio', 'costo'] as $column) {
            if (!Schema::hasColumn('productos', $column)) {
                continue;
            }
            $value = DB::table('productos')->where('id', '=', $productId)->value($column);
            if ($value !== null && (float) $value > 0) {
                return round((float) $value, 4);
            }
        }

        return 0.0;
    }

    private function writeStockReturnMovement(
        Request $request,
        int $almacenId,
        int $productId,
        float $qty,
        float $cost,
        int $saleId
    ): ?int {
        if (!Schema::hasTable('inventario_movimientos') || $almacenId <= 0 || $productId <= 0 || $qty <= 0) {
            return null;
        }

        $data = [
            'almacen_id' => $almacenId,
            'producto_id' => $productId,
            'tipo' => 'entrada',
            'motivo' => 'Reverso por eliminacion de cuenta a credito',
            'referencia_documento' => 'VENTA-' . $saleId,
            'cantidad' => number_format($qty, 4, '.', ''),
            'costo_unitario' => number_format($cost, 4, '.', ''),
            'total' => number_format(round($qty * $cost, 4), 4, '.', ''),
            'usuario_id' => $request->user() ? (int) $request->user()->id : null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $columns = array_flip(Schema::getColumnListing('inventario_movimientos'));
        $insertData = array_intersect_key($data, $columns);
        if ($insertData === []) {
            return null;
        }

        try {
            return (int) DB::table('inventario_movimientos')->insertGetId($insertData);
        } catch (QueryException) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function basicSaleSnapshot(int $saleId): ?array
    {
        if ($saleId <= 0 || !Schema::hasTable('ventas')) {
            return null;
        }

        $row = DB::table('ventas')
            ->where('id', '=', $saleId)
            ->first([
                'id',
                'sucursal_id',
                'equipo_id',
                'cliente_id',
                'usuario_id',
                'documento_numero',
                'estado',
                'subtotal',
                'iva',
                'igtf',
                'total',
                'moneda',
                'updated_at',
            ]);
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
            'equipo_id' => $row->equipo_id !== null ? (int) $row->equipo_id : null,
            'cliente_id' => $row->cliente_id !== null ? (int) $row->cliente_id : null,
            'usuario_id' => $row->usuario_id !== null ? (int) $row->usuario_id : null,
            'documento_numero' => trim((string) ($row->documento_numero ?? '')),
            'estado' => trim((string) ($row->estado ?? '')),
            'subtotal' => $row->subtotal !== null ? round((float) $row->subtotal, 2) : null,
            'iva' => $row->iva !== null ? round((float) $row->iva, 2) : null,
            'igtf' => $row->igtf !== null ? round((float) $row->igtf, 2) : null,
            'total' => $row->total !== null ? round((float) $row->total, 2) : null,
            'moneda' => trim((string) ($row->moneda ?? '')),
            'updated_at' => $row->updated_at ? date('Y-m-d H:i:s', strtotime((string) $row->updated_at)) : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function basicCreditSnapshot(int $creditId): ?array
    {
        if ($creditId <= 0 || !Schema::hasTable('ventas_credito')) {
            return null;
        }

        $columns = [
            'id',
            'venta_id',
            'sucursal_id',
            'cliente_id',
            'total_usd',
            'abono_inicial_usd',
            'abonado_usd',
            'saldo_usd',
            'estado',
            'emitida_en',
            'pagada_en',
            'updated_at',
        ];
        if (Schema::hasColumn('ventas_credito', 'lock_equipo_id')) {
            $columns[] = 'lock_equipo_id';
        }
        if (Schema::hasColumn('ventas_credito', 'lock_expires_at')) {
            $columns[] = 'lock_expires_at';
        }

        $row = DB::table('ventas_credito')
            ->where('id', '=', $creditId)
            ->first($columns);

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'venta_id' => $row->venta_id !== null ? (int) $row->venta_id : null,
            'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
            'cliente_id' => $row->cliente_id !== null ? (int) $row->cliente_id : null,
            'total_usd' => $row->total_usd !== null ? round((float) $row->total_usd, 2) : null,
            'abono_inicial_usd' => $row->abono_inicial_usd !== null ? round((float) $row->abono_inicial_usd, 2) : null,
            'abonado_usd' => $row->abonado_usd !== null ? round((float) $row->abonado_usd, 2) : null,
            'saldo_usd' => $row->saldo_usd !== null ? round((float) $row->saldo_usd, 2) : null,
            'estado' => trim((string) ($row->estado ?? '')),
            'emitida_en' => $row->emitida_en ? date('Y-m-d H:i:s', strtotime((string) $row->emitida_en)) : null,
            'pagada_en' => $row->pagada_en ? date('Y-m-d H:i:s', strtotime((string) $row->pagada_en)) : null,
            'lock_equipo_id' => property_exists($row, 'lock_equipo_id') && $row->lock_equipo_id !== null
                ? (int) $row->lock_equipo_id
                : null,
            'lock_expires_at' => property_exists($row, 'lock_expires_at') && $row->lock_expires_at
                ? date('Y-m-d H:i:s', strtotime((string) $row->lock_expires_at))
                : null,
            'updated_at' => $row->updated_at ? date('Y-m-d H:i:s', strtotime((string) $row->updated_at)) : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $extraPayload
     */
    private function writeAudit(
        Request $request,
        string $action,
        string $table,
        int $recordId,
        ?array $before,
        ?array $after,
        string $detail,
        array $extraPayload = []
    ): void {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $userId = $user ? (int) $user->id : null;
        $roleId = $this->resolveRoleId($userId);
        $equipo = $this->resolveCurrentEquipo($request);
        $equipoId = is_array($equipo) && isset($equipo['id']) ? (int) $equipo['id'] : null;
        $equipoCode = is_array($equipo) ? trim((string) ($equipo['codigo'] ?? '')) : '';
        $sucursalId = is_array($equipo) && isset($equipo['sucursal_id']) && (int) $equipo['sucursal_id'] > 0
            ? (int) $equipo['sucursal_id']
            : ($user && isset($user->sucursal_id) ? (int) $user->sucursal_id : null);

        $normalizedAction = Str::lower(trim($action));
        if (!in_array($normalizedAction, ['insert', 'update', 'delete', 'anulacion', 'login', 'logout', 'otros'], true)) {
            $normalizedAction = 'otros';
        }

        $payload = array_merge([
            'module' => 'ventas.admin',
            'route' => $request->path(),
            'method' => $request->method(),
            'equipo_id' => $equipoId,
            'equipo_codigo' => $equipoCode !== '' ? $equipoCode : null,
        ], $extraPayload);

        $auditData = [
            'tabla' => $table,
            'registro_id' => $recordId,
            'accion' => $normalizedAction,
            'usuario_id' => $userId,
            'equipo_id' => $equipoId,
            'sucursal_id' => $sucursalId,
            'datos_anteriores' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'datos_nuevos' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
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
        if ($userId === null || $userId <= 0 || !Schema::hasTable('user_roles') || !Schema::hasColumn('user_roles', 'user_id')) {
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

        $roleId = DB::table('user_roles')
            ->where('user_id', '=', $userId)
            ->value($roleColumn);

        return $roleId !== null ? (int) $roleId : null;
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
}
