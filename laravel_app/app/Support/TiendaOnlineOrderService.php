<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TiendaOnlineOrderService
{
    public const ORDER_STATE_PENDING_CASH = 'pendiente_caja';
    public const ORDER_STATE_CONFIRMED = 'confirmado';
    public const ORDER_STATE_PENDING_ASSIGNMENT = 'pendiente_asignacion';
    public const ORDER_STATE_PENDING_TAKE = 'pendiente_toma';
    public const ORDER_STATE_ASSIGNED = 'asignado';
    public const ORDER_STATE_TAKEN = 'tomado';
    public const ORDER_STATE_ON_ROUTE = 'en_ruta';
    public const ORDER_STATE_DELIVERED = 'entregado';
    public const ORDER_STATE_FINISHED = 'finalizado';
    public const ORDER_STATE_CANCELED = 'cancelado';

    public const PAYMENT_STATUS_PENDING = 'pendiente';
    public const PAYMENT_STATUS_REPORTED = 'reportado';
    public const PAYMENT_STATUS_PAID_POS = 'cobrado_pos';
    public const PAYMENT_STATUS_PAID_DELIVERY = 'cobrado_delivery';

    private const DELIVERY_TYPE_PICKUP = 'retiro';
    private const DELIVERY_TYPE_DELIVERY = 'delivery';

    private const DELIVERY_PAYMENT_MODE_WITH_ORDER = 'junto_pedido';
    private const DELIVERY_PAYMENT_MODE_ON_SITE = 'contra_entrega';
    private const DELIVERY_PAYMENT_MODE_IN_STORE = 'en_tienda';

    /**
     * @var array<string, float>
     */
    private array $rateToVesCache = [];

    public function __construct(
        private readonly TiendaOnlineCartService $cartService,
        private readonly TiendaOnlineRoutingService $routingService
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function publicCheckoutContext(int $branchId): array
    {
        return [
            'branch' => $this->resolveBranchSnapshot($branchId),
            'payment_accounts' => $this->listPublicPaymentAccounts($branchId),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function quote(int $branchId, string $scopeToken, array $payload): array
    {
        $prepared = $this->prepareQuote($branchId, $scopeToken, $payload, false);
        if (!($prepared['ok'] ?? false)) {
            return $prepared;
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Cotizacion calculada correctamente.',
            'data' => [
                'quote' => $prepared['quote'],
                'cart' => $prepared['cart'],
                'checkout' => $this->publicCheckoutContext($branchId),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function confirm(int $branchId, string $scopeToken, array $payload): array
    {
        $prepared = $this->prepareQuote($branchId, $scopeToken, $payload, true);
        if (!($prepared['ok'] ?? false)) {
            return $prepared;
        }

        $quote = is_array($prepared['quote'] ?? null) ? $prepared['quote'] : [];
        $cart = is_array($prepared['cart'] ?? null) ? $prepared['cart'] : [];
        $cartId = (int) ($cart['id'] ?? 0);
        if ($cartId <= 0) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El carrito no esta disponible para confirmar el pedido.',
            ];
        }

        $paymentStatus = $this->normalizePaymentStatus((string) ($payload['payment_status'] ?? self::PAYMENT_STATUS_PENDING));
        $deliveryType = $this->normalizeDeliveryType((string) ($quote['tipo_entrega'] ?? self::DELIVERY_TYPE_PICKUP));
        $deliveryPaymentMode = $this->normalizeDeliveryPaymentMode(
            (string) ($payload['delivery_payment_mode'] ?? ($quote['delivery_payment_mode'] ?? '')),
            $deliveryType,
            $paymentStatus
        );

        if (
            $deliveryType === self::DELIVERY_TYPE_DELIVERY
            && $deliveryPaymentMode === self::DELIVERY_PAYMENT_MODE_WITH_ORDER
            && $paymentStatus !== self::PAYMENT_STATUS_REPORTED
        ) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Si el delivery se cancela junto al pedido debes reportar el pago antes de confirmar.',
            ];
        }

        $accountId = isset($payload['tienda_cuenta_cobro_id']) ? (int) $payload['tienda_cuenta_cobro_id'] : 0;
        $selectedAccount = $accountId > 0 ? $this->findPaymentAccount($accountId, $branchId) : null;
        $operationType = trim((string) ($payload['tipo_operacion'] ?? ''));
        $paymentReference = trim((string) ($payload['referencia_last6'] ?? ''));

        if ($paymentStatus === self::PAYMENT_STATUS_REPORTED) {
            if ($selectedAccount === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Debes seleccionar una cuenta de cobro valida para reportar el pago.',
                ];
            }
            if (!preg_match('/^\d{6,40}$/', $paymentReference)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Debes indicar la referencia completa de la operacion usando solo numeros.',
                ];
            }
        }

        $document = $this->normalizeCustomerDocument((string) ($quote['cliente_documento'] ?? ''));
        $customerName = trim((string) ($quote['cliente_nombre'] ?? ''));
        $phone = trim((string) ($quote['cliente_telefono'] ?? ''));
        $address = trim((string) ($quote['cliente_direccion'] ?? ''));
        $customerId = $this->upsertCustomer($branchId, $document, $customerName, $phone, $address);

        try {
            DB::beginTransaction();

            $cartRow = DB::table('tienda_carritos')
                ->where('id', '=', $cartId)
                ->lockForUpdate()
                ->first();
            if ($cartRow === null) {
                DB::rollBack();

                return [
                    'ok' => false,
                    'status' => 404,
                    'message' => 'El carrito ya no existe para crear el pedido.',
                ];
            }

            $existing = $this->findOrderByCartId($cartId);
            if ($existing !== null && trim((string) ($existing->estado ?? '')) !== self::ORDER_STATE_CANCELED) {
                DB::rollBack();

                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'Este carrito ya fue convertido en un pedido online.',
                    'data' => [
                        'order' => $this->buildOrderPayload($existing),
                    ],
                ];
            }

            $dispatchState = $this->resolveInitialOrderState(
                $deliveryType,
                (string) ($quote['dispatch_mode'] ?? 'manual'),
                $paymentStatus
            );
            $deliveryProfileId = null;
            if ($deliveryType === self::DELIVERY_TYPE_DELIVERY && (string) ($quote['dispatch_mode'] ?? '') === 'automatica') {
                $deliveryProfileId = $this->resolveAutomaticDeliveryProfileId($branchId);
                if ($deliveryProfileId !== null && $deliveryProfileId > 0) {
                    $dispatchState = self::ORDER_STATE_ASSIGNED;
                }
            }

            $cartMeta = is_array(json_decode((string) ($cartRow->meta_json ?? ''), true))
                ? json_decode((string) $cartRow->meta_json, true)
                : [];
            $cartMeta['checkout'] = [
                'tipo_entrega' => $deliveryType,
                'cliente_telefono' => $phone,
                'cliente_direccion' => $address,
            ];

            DB::table('tienda_carritos')
                ->where('id', '=', $cartId)
                ->update([
                    'estado' => TiendaOnlineCartService::STATE_SAVED,
                    'cliente_id' => $customerId > 0 ? $customerId : null,
                    'meta_json' => json_encode($cartMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'expires_at' => now()->addMinutes((int) ($this->cartService->getConfig()['carrito_ttl_minutos'] ?? 25)),
                    'updated_at' => now(),
                ]);

            $publicToken = Str::lower(bin2hex(random_bytes(24)));
            $orderId = (int) DB::table('tienda_pedidos')->insertGetId([
                'carrito_id' => $cartId,
                'sucursal_id' => $branchId,
                'cliente_id' => $customerId > 0 ? $customerId : null,
                'public_token' => $publicToken,
                'estado' => $dispatchState,
                'tipo_entrega' => $deliveryType,
                'payment_status' => $paymentStatus,
                'delivery_payment_mode' => $deliveryPaymentMode,
                'tienda_cuenta_cobro_id' => $selectedAccount !== null ? (int) $selectedAccount['id'] : null,
                'metodo_pago_id' => $selectedAccount !== null ? (int) ($selectedAccount['metodo_pago_id'] ?? 0) : null,
                'banco_id' => $selectedAccount !== null && isset($selectedAccount['banco_id']) ? (int) $selectedAccount['banco_id'] : null,
                'delivery_perfil_id' => $deliveryProfileId,
                'cliente_documento' => Str::limit($document, 40, ''),
                'cliente_nombre' => Str::limit($customerName, 180, ''),
                'cliente_telefono' => $phone !== '' ? Str::limit($phone, 40, '') : null,
                'cliente_direccion' => $address !== '' ? Str::limit($address, 255, '') : null,
                'tipo_operacion' => $operationType !== '' ? Str::limit($operationType, 40, '') : null,
                'referencia_last6' => $paymentReference !== '' ? Str::limit($paymentReference, 40, '') : null,
                'subtotal_ves' => number_format((float) ($quote['subtotal_ves'] ?? 0), 2, '.', ''),
                'subtotal_usd' => number_format((float) ($quote['subtotal_usd'] ?? 0), 2, '.', ''),
                'delivery_costo_ves' => number_format((float) ($quote['delivery_costo_ves'] ?? 0), 2, '.', ''),
                'delivery_costo_usd' => number_format((float) ($quote['delivery_costo_usd'] ?? 0), 2, '.', ''),
                'total_ves' => number_format((float) ($quote['total_ves'] ?? 0), 2, '.', ''),
                'total_usd' => number_format((float) ($quote['total_usd'] ?? 0), 2, '.', ''),
                'delivery_latitud' => isset($quote['delivery_latitud']) ? number_format((float) $quote['delivery_latitud'], 8, '.', '') : null,
                'delivery_longitud' => isset($quote['delivery_longitud']) ? number_format((float) $quote['delivery_longitud'], 8, '.', '') : null,
                'delivery_referencia' => trim((string) ($quote['delivery_referencia'] ?? '')) !== ''
                    ? Str::limit((string) $quote['delivery_referencia'], 255, '')
                    : null,
                'delivery_distancia_km' => isset($quote['delivery_distancia_km'])
                    ? number_format((float) $quote['delivery_distancia_km'], 3, '.', '')
                    : null,
                'delivery_eta_minutos' => isset($quote['delivery_eta_minutos']) ? (int) $quote['delivery_eta_minutos'] : null,
                'pago_reportado_at' => $paymentStatus === self::PAYMENT_STATUS_REPORTED ? now() : null,
                'asignado_at' => $dispatchState === self::ORDER_STATE_ASSIGNED ? now() : null,
                'meta_json' => json_encode([
                    'branch_dispatch_mode' => $quote['dispatch_mode'] ?? 'manual',
                    'quote_provider' => $quote['route_provider'] ?? null,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $itemRows = collect(is_array($cart['items'] ?? null) ? $cart['items'] : [])
                ->map(static function (array $item) use ($orderId): array {
                    return [
                        'pedido_id' => $orderId,
                        'producto_id' => isset($item['producto_id']) ? (int) $item['producto_id'] : null,
                        'descripcion' => Str::limit(trim((string) ($item['descripcion'] ?? 'Producto')), 255, ''),
                        'sku' => trim((string) ($item['sku'] ?? '')) !== '' ? Str::limit(trim((string) $item['sku']), 80, '') : null,
                        'precio_unitario_ves' => number_format((float) ($item['precio_unitario'] ?? 0), 4, '.', ''),
                        'precio_unitario_usd' => number_format((float) ($item['precio_unitario_usd'] ?? 0), 4, '.', ''),
                        'cantidad' => number_format((float) ($item['cantidad'] ?? 0), 4, '.', ''),
                        'total_ves' => number_format((float) ($item['total'] ?? 0), 2, '.', ''),
                        'total_usd' => number_format((float) ($item['total_usd'] ?? 0), 2, '.', ''),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })
                ->values()
                ->all();

            if ($itemRows !== []) {
                DB::table('tienda_pedido_items')->insert($itemRows);
            }

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            return [
                'ok' => false,
                'status' => 409,
                'message' => trim($exception->getMessage()) !== ''
                    ? $exception->getMessage()
                    : 'No se pudo confirmar el pedido online.',
            ];
        }

        $order = DB::table('tienda_pedidos')->where('id', '=', $orderId)->first();

        return [
            'ok' => true,
            'status' => 201,
            'message' => 'Pedido online confirmado correctamente.',
            'data' => [
                'order' => $order !== null ? $this->buildOrderPayload($order) : null,
                'public_token' => $publicToken,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function status(int $branchId, string $publicToken): array
    {
        if (!Schema::hasTable('tienda_pedidos')) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Los pedidos online no estan disponibles en esta instalacion.',
            ];
        }

        $token = trim($publicToken);
        if (!preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'El token del pedido no es valido.',
            ];
        }

        $order = DB::table('tienda_pedidos')
            ->where('sucursal_id', '=', $branchId)
            ->where('public_token', '=', $token)
            ->first();
        if ($order === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El pedido solicitado no existe para esta sucursal.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'order' => $this->buildOrderPayload($order),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lookupActiveOrdersByCustomerDocument(int $branchId, string $customerDocument): array
    {
        if (!Schema::hasTable('tienda_pedidos')) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Los pedidos online no estan disponibles en esta instalacion.',
            ];
        }

        $document = $this->normalizeCustomerDocument($customerDocument);
        if ($document === '') {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Debes indicar la cedula del cliente para consultar el pedido.',
            ];
        }

        $documentCandidates = $this->buildCustomerDocumentCandidates($document);

        $ordersQuery = DB::table('tienda_pedidos')
            ->where('sucursal_id', '=', $branchId);
        if ($documentCandidates !== []) {
            $ordersQuery->whereIn('cliente_documento', $documentCandidates);
        } else {
            $ordersQuery->where('cliente_documento', '=', $document);
        }

        $orders = $ordersQuery
            ->whereNotIn('estado', [
                self::ORDER_STATE_FINISHED,
                self::ORDER_STATE_CANCELED,
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return [
            'ok' => true,
            'status' => 200,
            'message' => $orders->isEmpty()
                ? 'No hay pedidos activos para la cedula indicada.'
                : 'Pedidos activos consultados correctamente.',
            'data' => [
                'orders' => $orders
                    ->map(fn (object $row): array => $this->buildOrderPayload($row))
                    ->values()
                    ->all(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lookupCustomerByDocument(int $branchId, string $customerDocument): array
    {
        if (!Schema::hasTable('clientes')) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Los clientes no estan disponibles en esta instalacion.',
            ];
        }

        $document = $this->normalizeCustomerDocument($customerDocument);
        if ($document === '') {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Debes indicar el documento del cliente para consultar sus datos.',
            ];
        }

        $documentCandidates = $this->buildCustomerDocumentCandidates($document);

        $query = DB::table('clientes');
        if ($documentCandidates !== []) {
            $query->whereIn('rif', $documentCandidates);
        } else {
            $query->where('rif', '=', $document);
        }

        if (Schema::hasColumn('clientes', 'activo')) {
            $query->where('activo', '=', 1);
        }
        if (Schema::hasColumn('clientes', 'sucursal_id')) {
            $query->orderByRaw('CASE WHEN sucursal_id = ? THEN 0 ELSE 1 END', [$branchId]);
        }

        $row = $query
            ->orderByRaw('CASE WHEN rif = ? THEN 0 ELSE 1 END', [$document])
            ->orderByDesc('id')
            ->first([
                'id',
                'rif',
                'razon_social',
                DB::raw(Schema::hasColumn('clientes', 'telefono') ? 'telefono' : "'' as telefono"),
                DB::raw(Schema::hasColumn('clientes', 'direccion_fiscal') ? 'direccion_fiscal' : "'' as direccion_fiscal"),
            ]);

        return [
            'ok' => true,
            'status' => 200,
            'message' => $row === null
                ? 'No se encontro un cliente registrado con ese documento.'
                : 'Cliente localizado correctamente.',
            'data' => [
                'found' => $row !== null,
                'customer' => $row === null ? null : [
                    'id' => (int) $row->id,
                    'documento' => trim((string) ($row->rif ?? '')),
                    'nombre' => trim((string) ($row->razon_social ?? '')),
                    'telefono' => trim((string) ($row->telefono ?? '')),
                    'direccion' => trim((string) ($row->direccion_fiscal ?? '')),
                ],
            ],
        ];
    }

    /**
     * @param  array<int, int>  $cartIds
     * @return array<int, array<string, mixed>>
     */
    public function buildOrderSummaryByCartIds(array $cartIds): array
    {
        $ids = collect($cartIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($ids === [] || !Schema::hasTable('tienda_pedidos')) {
            return [];
        }

        $deliveryNameSelect = DB::connection()->getDriverName() === 'sqlite'
            ? DB::raw("TRIM(COALESCE(u.first_name, '') || ' ' || COALESCE(u.last_name, '')) as delivery_nombre")
            : DB::raw("TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) as delivery_nombre");

        $rows = DB::table('tienda_pedidos as p')
            ->leftJoin('delivery_perfiles as dp', 'dp.id', '=', 'p.delivery_perfil_id')
            ->leftJoin('users as u', 'u.id', '=', 'dp.user_id')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'p.metodo_pago_id')
            ->leftJoin('bancos as b', 'b.id', '=', 'p.banco_id')
            ->whereIn('p.carrito_id', $ids)
            ->get([
                'p.*',
                'mp.nombre as metodo_pago_nombre',
                'b.nombre as banco_nombre',
                $deliveryNameSelect,
                'u.username as delivery_username',
            ]);

        $mapped = [];
        foreach ($rows as $row) {
            $deliveryLabel = trim((string) ($row->delivery_nombre ?? ''));
            if ($deliveryLabel === '') {
                $deliveryLabel = trim((string) ($row->delivery_username ?? ''));
            }

            $mapped[(int) $row->carrito_id] = [
                'pedido_id' => (int) $row->id,
                'public_token' => trim((string) ($row->public_token ?? '')),
                'estado' => trim((string) ($row->estado ?? '')),
                'estado_label' => $this->orderStateLabel((string) ($row->estado ?? '')),
                'payment_status' => trim((string) ($row->payment_status ?? '')),
                'payment_status_label' => $this->paymentStatusLabel((string) ($row->payment_status ?? '')),
                'tipo_entrega' => trim((string) ($row->tipo_entrega ?? self::DELIVERY_TYPE_PICKUP)),
                'tipo_entrega_label' => $this->deliveryTypeLabel((string) ($row->tipo_entrega ?? self::DELIVERY_TYPE_PICKUP)),
                'delivery_payment_mode' => trim((string) ($row->delivery_payment_mode ?? '')),
                'delivery_payment_mode_label' => $this->deliveryPaymentModeLabel((string) ($row->delivery_payment_mode ?? '')),
                'referencia_last6' => trim((string) ($row->referencia_last6 ?? '')),
                'metodo_pago_nombre' => trim((string) ($row->metodo_pago_nombre ?? '')),
                'banco_nombre' => trim((string) ($row->banco_nombre ?? '')),
                'delivery_perfil_label' => $deliveryLabel !== '' ? $deliveryLabel : null,
                'delivery_distancia_km' => $row->delivery_distancia_km !== null ? round((float) $row->delivery_distancia_km, 3) : null,
                'delivery_distancia_km_label' => $row->delivery_distancia_km !== null ? number_format((float) $row->delivery_distancia_km, 3, ',', '.') : null,
                'delivery_eta_minutos' => $row->delivery_eta_minutos !== null ? (int) $row->delivery_eta_minutos : null,
                'delivery_eta_label' => $row->delivery_eta_minutos !== null ? ((int) $row->delivery_eta_minutos . ' min') : null,
                'subtotal_ves' => number_format((float) ($row->subtotal_ves ?? 0), 2, '.', ''),
                'subtotal_ves_label' => number_format((float) ($row->subtotal_ves ?? 0), 2, ',', '.'),
                'subtotal_usd' => number_format((float) ($row->subtotal_usd ?? 0), 2, '.', ''),
                'subtotal_usd_label' => number_format((float) ($row->subtotal_usd ?? 0), 2, ',', '.'),
                'delivery_costo_ves' => number_format((float) ($row->delivery_costo_ves ?? 0), 2, '.', ''),
                'delivery_costo_ves_label' => number_format((float) ($row->delivery_costo_ves ?? 0), 2, ',', '.'),
                'delivery_costo_usd' => number_format((float) ($row->delivery_costo_usd ?? 0), 2, '.', ''),
                'delivery_costo_usd_label' => number_format((float) ($row->delivery_costo_usd ?? 0), 2, ',', '.'),
                'total_ves' => number_format((float) ($row->total_ves ?? 0), 2, '.', ''),
                'total_ves_label' => number_format((float) ($row->total_ves ?? 0), 2, ',', '.'),
                'total_usd' => number_format((float) ($row->total_usd ?? 0), 2, '.', ''),
                'total_usd_label' => number_format((float) ($row->total_usd ?? 0), 2, ',', '.'),
            ];
        }

        return $mapped;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buildOrderPayloadByCartId(int $cartId): ?array
    {
        if ($cartId <= 0 || !Schema::hasTable('tienda_pedidos')) {
            return null;
        }

        $order = DB::table('tienda_pedidos')
            ->where('carrito_id', '=', $cartId)
            ->first();

        return $order !== null ? $this->buildOrderPayload($order) : null;
    }

    public function cartHasFrozenOrder(int $cartId): bool
    {
        if ($cartId <= 0 || !Schema::hasTable('tienda_pedidos')) {
            return false;
        }

        return DB::table('tienda_pedidos')
            ->where('carrito_id', '=', $cartId)
            ->where('estado', '<>', self::ORDER_STATE_CANCELED)
            ->exists();
    }

    public function syncOrderAfterCartConsumed(int $cartId, int $saleId): void
    {
        if ($cartId <= 0 || $saleId <= 0 || !Schema::hasTable('tienda_pedidos')) {
            return;
        }

        $order = DB::table('tienda_pedidos')
            ->where('carrito_id', '=', $cartId)
            ->first();
        if ($order === null) {
            return;
        }

        $state = trim((string) ($order->estado ?? ''));
        $delivery = trim((string) ($order->tipo_entrega ?? self::DELIVERY_TYPE_PICKUP)) === self::DELIVERY_TYPE_DELIVERY;
        $nextState = $delivery
            ? ($state === self::ORDER_STATE_DELIVERED ? self::ORDER_STATE_FINISHED : $state)
            : self::ORDER_STATE_FINISHED;

        $meta = is_array(json_decode((string) ($order->meta_json ?? ''), true)) ? json_decode((string) $order->meta_json, true) : [];
        $meta['venta_id'] = $saleId;

        DB::table('tienda_pedidos')
            ->where('id', '=', (int) $order->id)
            ->update([
                'payment_status' => self::PAYMENT_STATUS_PAID_POS,
                'estado' => $nextState,
                'finalizado_at' => $nextState === self::ORDER_STATE_FINISHED ? now() : $order->finalizado_at,
                'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAssignableProfiles(int $branchId): array
    {
        if ($branchId <= 0 || !Schema::hasTable('delivery_perfiles')) {
            return [];
        }

        return DB::table('delivery_perfiles as dp')
            ->join('users as u', 'u.id', '=', 'dp.user_id')
            ->where('dp.sucursal_id', '=', $branchId)
            ->where('dp.activo', '=', 1)
            ->orderByDesc('dp.disponible')
            ->orderBy('u.first_name')
            ->orderBy('u.username')
            ->get([
                'dp.id',
                'dp.disponible',
                'dp.vehiculo_tipo',
                'dp.vehiculo_descripcion',
                'u.username',
                'u.first_name',
                'u.last_name',
            ])
            ->map(static function (object $row): array {
                $label = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
                if ($label === '') {
                    $label = trim((string) ($row->username ?? 'Delivery'));
                }
                $vehicle = trim((string) ($row->vehiculo_tipo ?? ''));
                $vehicleDescription = trim((string) ($row->vehiculo_descripcion ?? ''));

                return [
                    'id' => (int) $row->id,
                    'label' => $label,
                    'disponible' => (bool) ($row->disponible ?? false),
                    'vehiculo' => trim(implode(' | ', array_values(array_filter([$vehicle, $vehicleDescription], static fn ($value): bool => $value !== '')))),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function assignOrderToProfile(int $cartId, int $branchId, ?int $profileId, int $actorUserId): array
    {
        if ($cartId <= 0 || $branchId <= 0 || !Schema::hasTable('tienda_pedidos')) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'No se pudo localizar el pedido online vinculado a este carrito.',
            ];
        }

        $order = DB::table('tienda_pedidos')
            ->where('carrito_id', '=', $cartId)
            ->where('sucursal_id', '=', $branchId)
            ->first();
        if ($order === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El carrito seleccionado no tiene un pedido delivery asignable.',
            ];
        }
        if (trim((string) ($order->tipo_entrega ?? '')) !== self::DELIVERY_TYPE_DELIVERY) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Solo los pedidos con delivery admiten asignacion de repartidor.',
            ];
        }

        $update = [
            'delivery_perfil_id' => null,
            'estado' => self::ORDER_STATE_PENDING_ASSIGNMENT,
            'asignado_at' => null,
            'updated_at' => now(),
        ];

        if ($profileId !== null && $profileId > 0) {
            $profile = DB::table('delivery_perfiles')
                ->where('id', '=', $profileId)
                ->where('sucursal_id', '=', $branchId)
                ->where('activo', '=', 1)
                ->first();
            if ($profile === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'El delivery seleccionado no existe o no pertenece a esta sucursal.',
                ];
            }
            $update['delivery_perfil_id'] = $profileId;
            $update['estado'] = self::ORDER_STATE_ASSIGNED;
            $update['asignado_at'] = now();
        }

        $meta = is_array(json_decode((string) ($order->meta_json ?? ''), true)) ? json_decode((string) $order->meta_json, true) : [];
        $meta['assignment_actor_user_id'] = $actorUserId;
        $update['meta_json'] = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        DB::table('tienda_pedidos')
            ->where('id', '=', (int) $order->id)
            ->update($update);

        $fresh = DB::table('tienda_pedidos')->where('id', '=', (int) $order->id)->first();

        return [
            'ok' => true,
            'status' => 200,
            'message' => $profileId !== null && $profileId > 0
                ? 'Pedido asignado al delivery seleccionado.'
                : 'Pedido devuelto a asignacion manual.',
            'data' => [
                'order' => $fresh !== null ? $this->buildOrderPayload($fresh) : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listDeliveryDashboard(int $userId): array
    {
        $profile = $this->resolveDeliveryProfileByUser($userId);
        if ($profile === null) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'No tienes un perfil delivery activo para operar pedidos online.',
            ];
        }

        $branchId = (int) ($profile['sucursal_id'] ?? 0);
        $available = DB::table('tienda_pedidos')
            ->where('sucursal_id', '=', $branchId)
            ->where('tipo_entrega', '=', self::DELIVERY_TYPE_DELIVERY)
            ->where('estado', '=', self::ORDER_STATE_PENDING_TAKE)
            ->orderBy('created_at')
            ->get();

        $assigned = DB::table('tienda_pedidos')
            ->where('delivery_perfil_id', '=', (int) $profile['id'])
            ->whereIn('estado', [
                self::ORDER_STATE_ASSIGNED,
                self::ORDER_STATE_TAKEN,
                self::ORDER_STATE_ON_ROUTE,
                self::ORDER_STATE_DELIVERED,
            ])
            ->orderByDesc('updated_at')
            ->get();

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'profile' => $profile,
                'available_orders' => collect($available)->map(fn (object $row): array => $this->buildOrderPayload($row))->values()->all(),
                'assigned_orders' => collect($assigned)->map(fn (object $row): array => $this->buildOrderPayload($row))->values()->all(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function takeOrder(int $orderId, int $userId): array
    {
        $profile = $this->resolveDeliveryProfileByUser($userId);
        if ($profile === null) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'No tienes un perfil delivery activo para tomar pedidos.',
            ];
        }

        $order = DB::table('tienda_pedidos')->where('id', '=', $orderId)->first();
        if ($order === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El pedido solicitado no existe.',
            ];
        }
        if (trim((string) ($order->tipo_entrega ?? '')) !== self::DELIVERY_TYPE_DELIVERY) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Solo los pedidos delivery pueden ser tomados desde este panel.',
            ];
        }
        if ((int) ($order->sucursal_id ?? 0) !== (int) ($profile['sucursal_id'] ?? 0)) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'Este pedido pertenece a otra sucursal.',
            ];
        }
        if ($this->requiresCashProcessing($order)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El cliente reporto el pago online y caja debe procesarlo antes de que delivery opere este pedido.',
            ];
        }

        $state = trim((string) ($order->estado ?? ''));
        $currentProfileId = $order->delivery_perfil_id !== null ? (int) $order->delivery_perfil_id : null;
        if (!in_array($state, [self::ORDER_STATE_PENDING_TAKE, self::ORDER_STATE_ASSIGNED], true)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El pedido ya no esta disponible para ser tomado.',
            ];
        }
        if ($currentProfileId !== null && $currentProfileId > 0 && $currentProfileId !== (int) $profile['id']) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El pedido fue asignado a otro delivery.',
            ];
        }

        DB::table('tienda_pedidos')
            ->where('id', '=', $orderId)
            ->update([
                'delivery_perfil_id' => (int) $profile['id'],
                'estado' => self::ORDER_STATE_TAKEN,
                'asignado_at' => $order->asignado_at ?? now(),
                'tomado_at' => now(),
                'updated_at' => now(),
            ]);

        $fresh = DB::table('tienda_pedidos')->where('id', '=', $orderId)->first();

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Pedido tomado correctamente.',
            'data' => [
                'order' => $fresh !== null ? $this->buildOrderPayload($fresh) : null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function collectAndCompleteDelivery(int $orderId, int $userId, array $payload): array
    {
        $profile = $this->resolveDeliveryProfileByUser($userId);
        if ($profile === null) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'No tienes un perfil delivery activo para cobrar pedidos.',
            ];
        }

        $order = DB::table('tienda_pedidos')
            ->where('id', '=', $orderId)
            ->first();
        if ($order === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El pedido solicitado no existe.',
            ];
        }
        if ((int) ($order->delivery_perfil_id ?? 0) !== (int) ($profile['id'] ?? 0)) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'Este pedido no esta asignado a tu perfil delivery.',
            ];
        }
        if (trim((string) ($order->tipo_entrega ?? '')) !== self::DELIVERY_TYPE_DELIVERY) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Solo los pedidos con delivery permiten cobro desde este panel.',
            ];
        }
        if (trim((string) ($order->delivery_payment_mode ?? '')) !== self::DELIVERY_PAYMENT_MODE_ON_SITE) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Solo los pedidos contra entrega pueden cobrarse desde delivery.',
            ];
        }
        if ($this->requiresCashProcessing($order)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Este pedido sigue pendiente por validacion de caja y no puede cobrarse desde delivery.',
            ];
        }

        $currentState = trim((string) ($order->estado ?? ''));
        if (!in_array($currentState, [self::ORDER_STATE_TAKEN, self::ORDER_STATE_ON_ROUTE], true)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El pedido debe estar tomado o en ruta para cobrarlo y entregarlo.',
            ];
        }

        $paymentStatus = $this->normalizePaymentStatus((string) ($order->payment_status ?? self::PAYMENT_STATUS_PENDING));
        if ($paymentStatus !== self::PAYMENT_STATUS_PENDING) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El pedido ya tiene un pago procesado y no admite un nuevo cobro delivery.',
            ];
        }

        $method = Str::limit(trim((string) ($payload['payment']['method'] ?? '')), 80, '');
        $reference = Str::limit(trim((string) ($payload['payment']['reference'] ?? '')), 80, '');
        $note = Str::limit(trim((string) ($payload['payment']['note'] ?? '')), 255, '');
        $amountVes = round((float) ($payload['payment']['amount_ves'] ?? 0), 2);
        $expectedTotal = round((float) ($order->total_ves ?? 0), 2);
        if ($method === '') {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Debes indicar el metodo usado para el cobro delivery.',
            ];
        }
        if ($amountVes <= 0) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Debes indicar un monto valido para el cobro delivery.',
            ];
        }
        if ($expectedTotal > 0 && abs($amountVes - $expectedTotal) > 0.01) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'El monto cobrado por delivery debe coincidir con el total del pedido.',
            ];
        }

        $meta = is_array(json_decode((string) ($order->meta_json ?? ''), true))
            ? json_decode((string) $order->meta_json, true)
            : [];
        $meta['delivery_collection'] = [
            'user_id' => $userId,
            'profile_id' => (int) ($profile['id'] ?? 0),
            'method' => $method,
            'reference' => $reference !== '' ? $reference : null,
            'amount_ves' => number_format($amountVes, 2, '.', ''),
            'note' => $note !== '' ? $note : null,
            'collected_at' => now()->toDateTimeString(),
        ];

        DB::table('tienda_pedidos')
            ->where('id', '=', $orderId)
            ->update([
                'payment_status' => self::PAYMENT_STATUS_PAID_DELIVERY,
                'estado' => self::ORDER_STATE_FINISHED,
                'entregado_at' => now(),
                'finalizado_at' => now(),
                'updated_at' => now(),
                'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

        $fresh = DB::table('tienda_pedidos')->where('id', '=', $orderId)->first();

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Cobro delivery registrado y pedido finalizado correctamente.',
            'data' => [
                'order' => $fresh !== null ? $this->buildOrderPayload($fresh) : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function updateDeliveryState(int $orderId, int $userId, string $targetState): array
    {
        $profile = $this->resolveDeliveryProfileByUser($userId);
        if ($profile === null) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'No tienes un perfil delivery activo para actualizar pedidos.',
            ];
        }

        $allowedTargets = [
            self::ORDER_STATE_TAKEN,
            self::ORDER_STATE_ON_ROUTE,
            self::ORDER_STATE_DELIVERED,
            self::ORDER_STATE_FINISHED,
        ];
        if (!in_array($targetState, $allowedTargets, true)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'El estado solicitado no es valido para delivery.',
            ];
        }

        $order = DB::table('tienda_pedidos')
            ->where('id', '=', $orderId)
            ->first();
        if ($order === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El pedido solicitado no existe.',
            ];
        }
        if ((int) ($order->delivery_perfil_id ?? 0) !== (int) ($profile['id'] ?? 0)) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'Este pedido no esta asignado a tu perfil delivery.',
            ];
        }
        if ($this->requiresCashProcessing($order)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El cliente reporto el pago online y caja debe procesarlo antes de que delivery cambie este pedido.',
            ];
        }

        $currentState = trim((string) ($order->estado ?? ''));
        $validTransition = match ($targetState) {
            self::ORDER_STATE_TAKEN => in_array($currentState, [self::ORDER_STATE_ASSIGNED, self::ORDER_STATE_PENDING_TAKE], true),
            self::ORDER_STATE_ON_ROUTE => in_array($currentState, [self::ORDER_STATE_TAKEN, self::ORDER_STATE_ASSIGNED], true),
            self::ORDER_STATE_DELIVERED => in_array($currentState, [self::ORDER_STATE_ON_ROUTE, self::ORDER_STATE_TAKEN], true),
            self::ORDER_STATE_FINISHED => in_array($currentState, [self::ORDER_STATE_DELIVERED], true),
            default => false,
        };
        if (!$validTransition) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'La transicion de estado no es valida para este pedido.',
            ];
        }

        $update = [
            'estado' => $targetState,
            'updated_at' => now(),
        ];
        if ($targetState === self::ORDER_STATE_TAKEN) {
            $update['tomado_at'] = now();
        }
        if ($targetState === self::ORDER_STATE_ON_ROUTE) {
            $update['en_ruta_at'] = now();
        }
        if ($targetState === self::ORDER_STATE_DELIVERED) {
            $update['entregado_at'] = now();
        }
        if ($targetState === self::ORDER_STATE_FINISHED) {
            $update['finalizado_at'] = now();
        }

        DB::table('tienda_pedidos')
            ->where('id', '=', $orderId)
            ->update($update);

        $fresh = DB::table('tienda_pedidos')->where('id', '=', $orderId)->first();

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Estado del pedido actualizado correctamente.',
            'data' => [
                'order' => $fresh !== null ? $this->buildOrderPayload($fresh) : null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function prepareQuote(int $branchId, string $scopeToken, array $payload, bool $requireDeliveryPhone = true): array
    {
        if (!Schema::hasTable('tienda_pedidos')) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Los pedidos online aun no estan habilitados en esta instalacion.',
            ];
        }

        $token = trim($scopeToken);
        if (!preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'El token del carrito no es valido.',
            ];
        }

        $branch = $this->resolveBranchSnapshot($branchId);
        if ((int) ($branch['id'] ?? 0) <= 0) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'La sucursal seleccionada no existe o no esta disponible para tienda online.',
            ];
        }

        $cartRow = $this->findCartRowByScope($branchId, $token);
        if ($cartRow === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El carrito no existe o ya vencio.',
            ];
        }

        $cartState = trim((string) ($cartRow->estado ?? ''));
        if (in_array($cartState, [
            TiendaOnlineCartService::STATE_CONSUMED,
            TiendaOnlineCartService::STATE_EXPIRED,
            TiendaOnlineCartService::STATE_CANCELED,
        ], true)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El carrito no esta disponible para checkout. Arma uno nuevo para continuar.',
                'reset_required' => true,
            ];
        }

        $existing = $this->findOrderByCartId((int) $cartRow->id);
        if ($existing !== null && trim((string) ($existing->estado ?? '')) !== self::ORDER_STATE_CANCELED) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Este carrito ya fue convertido en un pedido online.',
                'data' => [
                    'order' => $this->buildOrderPayload($existing),
                ],
            ];
        }

        $cartStatus = $this->cartService->getPublicCartStatus($branchId, $token);
        $cart = is_array($cartStatus['data']['cart'] ?? null) ? $cartStatus['data']['cart'] : null;
        if ($cart === null || !is_array($cart['items'] ?? null) || $cart['items'] === []) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Agrega productos antes de continuar con el checkout.',
            ];
        }

        $deliveryType = $this->normalizeDeliveryType((string) ($payload['tipo_entrega'] ?? self::DELIVERY_TYPE_PICKUP));
        $dispatchMode = $this->normalizeDispatchMode((string) ($branch['delivery_dispatch_mode'] ?? 'manual'));
        $paymentStatus = $this->normalizePaymentStatus((string) ($payload['payment_status'] ?? self::PAYMENT_STATUS_PENDING));

        $document = $this->normalizeCustomerDocument((string) ($payload['cliente_documento'] ?? ($cart['cliente_documento'] ?? '')));
        $customerName = trim((string) ($payload['cliente_nombre'] ?? ($cart['cliente_nombre'] ?? '')));
        $phone = trim((string) ($payload['cliente_telefono'] ?? ''));
        $address = trim((string) ($payload['cliente_direccion'] ?? ''));
        $deliveryReference = trim((string) ($payload['delivery_referencia'] ?? ''));
        $deliveryLat = $this->parseCoordinate($payload['delivery_latitud'] ?? $payload['lat'] ?? null);
        $deliveryLng = $this->parseCoordinate($payload['delivery_longitud'] ?? $payload['lng'] ?? null);

        if ($document === '' || $customerName === '') {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Debes indicar documento y nombre del cliente para continuar.',
            ];
        }
        if (mb_strlen($document) > 40 || mb_strlen($customerName) > 180) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Los datos del cliente exceden el tamano permitido.',
            ];
        }

        $routeProvider = null;
        $distanceKm = null;
        $etaMinutes = null;
        $deliveryCostVes = 0.0;
        $deliveryCostUsd = 0.0;
        $routeEstimated = false;
        $routeNotice = '';
        $routePath = null;

        if ($deliveryType === self::DELIVERY_TYPE_DELIVERY) {
            if (!($branch['delivery_activo'] ?? false)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Esta sucursal no tiene delivery habilitado por ahora.',
                ];
            }
            if ($requireDeliveryPhone && $phone === '') {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Debes indicar el telefono del cliente para pedidos delivery.',
                ];
            }
            if ($deliveryLat === null || $deliveryLng === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Debes seleccionar una ubicacion valida para cotizar el delivery.',
                ];
            }
            if ($requireDeliveryPhone && $deliveryReference === '') {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Debes indicar el punto de referencia para completar el pedido delivery.',
                ];
            }
            $branchLat = isset($branch['tienda_latitud']) ? (float) $branch['tienda_latitud'] : null;
            $branchLng = isset($branch['tienda_longitud']) ? (float) $branch['tienda_longitud'] : null;
            if ($branchLat === null || $branchLng === null) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'La sucursal no tiene coordenadas GPS configuradas para calcular la ruta.',
                ];
            }

            $route = $this->routingService->route($branchLat, $branchLng, $deliveryLat, $deliveryLng);
            if (!($route['ok'] ?? false)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => trim((string) ($route['message'] ?? 'No se pudo calcular la ruta del delivery.')),
                ];
            }

            $routePath = $this->normalizeRoutePath($route['path'] ?? null);
            $distanceKm = round((float) ($route['distance_km'] ?? 0), 3);
            $etaMinutes = max(1, (int) round((float) ($route['eta_minutes'] ?? 0)));
            $routeProvider = trim((string) ($route['provider'] ?? ''));
            $billableDistanceKm = max(1.0, $distanceKm);
            $minimumKmApplied = $billableDistanceKm > $distanceKm;
            $deliveryCostUsd = round($billableDistanceKm * (float) ($branch['delivery_tarifa_km_publica'] ?? 0), 2);
            $deliveryCostVes = $deliveryCostUsd > 0 ? $this->convertUsdToVes($deliveryCostUsd) : 0.0;
            $routeEstimated = (bool) ($route['is_estimated'] ?? false);
            $routeNotice = trim((string) ($route['message'] ?? ''));
            if ($routeEstimated && (bool) config('services.tienda_online_routing.require_exact', true)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => trim($routeNotice !== ''
                        ? ($routeNotice . ' Para evitar un cobro incorrecto, vuelve a intentarlo en unos segundos.')
                        : 'No se pudo medir el recorrido exacto del delivery. Para evitar un cobro incorrecto, vuelve a intentarlo en unos segundos.'
                    ),
                ];
            }

            if ($address === '' && $deliveryReference !== '') {
                $address = $deliveryReference;
            }
        }

        $subtotalVes = round((float) ($cart['total'] ?? 0), 2);
        $subtotalUsd = round((float) ($cart['total_usd'] ?? 0), 2);
        if ($subtotalUsd <= 0 && $subtotalVes > 0) {
            $subtotalUsd = $this->convertVesToUsd($subtotalVes);
        }
        $totalVes = round($subtotalVes + $deliveryCostVes, 2);
        $totalUsd = round($subtotalUsd + $deliveryCostUsd, 2);
        $normalizedDeliveryPaymentMode = $this->normalizeDeliveryPaymentMode(
            (string) ($payload['delivery_payment_mode'] ?? ''),
            $deliveryType,
            $paymentStatus
        );

        $quote = [
            'cart_id' => (int) $cartRow->id,
            'cliente_documento' => $document,
            'cliente_nombre' => $customerName,
            'cliente_telefono' => $phone,
            'cliente_direccion' => $address,
            'tipo_entrega' => $deliveryType,
            'tipo_entrega_label' => $this->deliveryTypeLabel($deliveryType),
            'dispatch_mode' => $dispatchMode,
            'payment_status' => $paymentStatus,
            'payment_status_label' => $this->paymentStatusLabel($paymentStatus),
            'delivery_payment_mode' => $normalizedDeliveryPaymentMode,
            'delivery_payment_mode_label' => $this->deliveryPaymentModeLabel($normalizedDeliveryPaymentMode),
            'subtotal_ves' => $subtotalVes,
            'subtotal_ves_label' => number_format($subtotalVes, 2, ',', '.'),
            'subtotal_usd' => $subtotalUsd,
            'subtotal_usd_label' => number_format($subtotalUsd, 2, ',', '.'),
            'delivery_costo_ves' => $deliveryCostVes,
            'delivery_costo_ves_label' => number_format($deliveryCostVes, 2, ',', '.'),
            'delivery_costo_usd' => $deliveryCostUsd,
            'delivery_costo_usd_label' => number_format($deliveryCostUsd, 2, ',', '.'),
            'total_ves' => $totalVes,
            'total_ves_label' => number_format($totalVes, 2, ',', '.'),
            'total_usd' => $totalUsd,
            'total_usd_label' => number_format($totalUsd, 2, ',', '.'),
            'delivery_latitud' => $deliveryLat,
            'delivery_longitud' => $deliveryLng,
            'delivery_referencia' => $deliveryReference,
            'delivery_distancia_km' => $distanceKm,
            'delivery_distancia_km_label' => $distanceKm !== null ? number_format($distanceKm, 3, ',', '.') : null,
            'delivery_facturable_km' => isset($billableDistanceKm) ? $billableDistanceKm : null,
            'delivery_facturable_km_label' => isset($billableDistanceKm) ? number_format($billableDistanceKm, 3, ',', '.') : null,
            'delivery_aplica_minimo_km' => $minimumKmApplied ?? false,
            'delivery_eta_minutos' => $etaMinutes,
            'delivery_eta_label' => $etaMinutes !== null ? ($etaMinutes . ' min') : null,
            'route_provider' => $routeProvider !== '' ? $routeProvider : null,
            'route_estimated' => $routeEstimated ?? false,
            'route_notice' => isset($routeNotice) && $routeNotice !== '' ? $routeNotice : null,
            'route_path' => $routePath,
        ];

        return [
            'ok' => true,
            'status' => 200,
            'cart' => $cart,
            'quote' => $quote,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveBranchSnapshot(int $branchId): array
    {
        if ($branchId <= 0 || !Schema::hasTable('sucursales')) {
            return [];
        }

        $columns = Schema::getColumnListing('sucursales');
        $selects = [
            'id',
            'codigo',
            'nombre',
        ];
        foreach ([
            'direccion',
            'activo',
            'tienda_online_habilitada',
            'tienda_online_slug',
            'tienda_latitud',
            'tienda_longitud',
            'tienda_whatsapp_url',
            'delivery_activo',
            'delivery_tarifa_km_publica',
            'delivery_dispatch_mode',
        ] as $column) {
            if (in_array($column, $columns, true)) {
                $selects[] = $column;
            }
        }

        $row = DB::table('sucursales')->where('id', '=', $branchId)->first($selects);
        if ($row === null) {
            return [];
        }

        $publicBase = (string) ($this->cartService->getConfig()['url_publica_base'] ?? '');
        $slug = trim((string) ($row->tienda_online_slug ?? ''));

        return [
            'id' => (int) $row->id,
            'codigo' => trim((string) ($row->codigo ?? '')),
            'nombre' => trim((string) ($row->nombre ?? '')),
            'direccion' => trim((string) ($row->direccion ?? '')),
            'activo' => (bool) ($row->activo ?? true),
            'tienda_online_habilitada' => (bool) ($row->tienda_online_habilitada ?? false),
            'tienda_online_slug' => $slug,
            'public_url' => $slug !== '' ? $this->cartService->buildPublicStoreUrl($slug, $publicBase) : null,
            'tienda_latitud' => $row->tienda_latitud !== null ? round((float) $row->tienda_latitud, 8) : null,
            'tienda_longitud' => $row->tienda_longitud !== null ? round((float) $row->tienda_longitud, 8) : null,
            'tienda_whatsapp_url' => $this->normalizeWhatsappUrl((string) ($row->tienda_whatsapp_url ?? ''))
                ?? $this->resolveCompanyWhatsappUrl(),
            'delivery_activo' => (bool) ($row->delivery_activo ?? false),
            'delivery_tarifa_km_publica' => round((float) ($row->delivery_tarifa_km_publica ?? 0), 2),
            'delivery_tarifa_km_publica_label' => number_format((float) ($row->delivery_tarifa_km_publica ?? 0), 2, ',', '.'),
            'delivery_tarifa_km_publica_ves' => $this->convertUsdToVes((float) ($row->delivery_tarifa_km_publica ?? 0)),
            'delivery_tarifa_km_publica_ves_label' => number_format($this->convertUsdToVes((float) ($row->delivery_tarifa_km_publica ?? 0)), 2, ',', '.'),
            'delivery_dispatch_mode' => $this->normalizeDispatchMode((string) ($row->delivery_dispatch_mode ?? 'manual')),
        ];
    }

    /**
     * @return object|null
     */
    private function findCartRowByScope(int $branchId, string $scopeToken): ?object
    {
        if ($branchId <= 0 || !Schema::hasTable('tienda_carritos')) {
            return null;
        }

        return DB::table('tienda_carritos')
            ->where('sucursal_origen_id', '=', $branchId)
            ->where('scope_token', '=', trim($scopeToken))
            ->first();
    }

    /**
     * @return object|null
     */
    private function findOrderByCartId(int $cartId): ?object
    {
        if ($cartId <= 0 || !Schema::hasTable('tienda_pedidos')) {
            return null;
        }

        return DB::table('tienda_pedidos')
            ->where('carrito_id', '=', $cartId)
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPaymentAccount(int $accountId, int $branchId): ?array
    {
        if ($accountId <= 0 || $branchId <= 0 || !Schema::hasTable('tienda_cuentas_cobro')) {
            return null;
        }

        $row = DB::table('tienda_cuentas_cobro as tc')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'tc.metodo_pago_id')
            ->leftJoin('bancos as b', 'b.id', '=', 'tc.banco_id')
            ->where('tc.id', '=', $accountId)
            ->where('tc.sucursal_id', '=', $branchId)
            ->where('tc.activo', '=', 1)
            ->first([
                'tc.*',
                'mp.nombre as metodo_pago_nombre',
                'b.nombre as banco_nombre',
            ]);
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'sucursal_id' => (int) ($row->sucursal_id ?? 0),
            'metodo_pago_id' => (int) ($row->metodo_pago_id ?? 0),
            'metodo_pago_nombre' => trim((string) ($row->metodo_pago_nombre ?? '')),
            'banco_id' => $row->banco_id !== null ? (int) $row->banco_id : null,
            'banco_nombre' => trim((string) ($row->banco_nombre ?? '')),
            'alias' => trim((string) ($row->alias ?? '')),
            'titular' => trim((string) ($row->titular ?? '')),
            'numero_cuenta' => trim((string) ($row->numero_cuenta ?? '')),
            'identificador' => trim((string) ($row->identificador ?? '')),
            'telefono' => trim((string) ($row->telefono ?? '')),
            'email' => trim((string) ($row->email ?? '')),
            'instrucciones' => trim((string) ($row->instrucciones ?? '')),
        ];
    }

    private function upsertCustomer(int $branchId, string $document, string $name, string $phone, string $address): int
    {
        $normalizedDocument = $this->normalizeCustomerDocument($document);
        if ($branchId <= 0 || $normalizedDocument === '' || $name === '' || !Schema::hasTable('clientes')) {
            return 0;
        }

        $payload = [
            'razon_social' => Str::limit($name, 150, ''),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('clientes', 'tipo')) {
            $payload['tipo'] = 'final';
        }
        if (Schema::hasColumn('clientes', 'limite_credito')) {
            $payload['limite_credito'] = number_format(0, 2, '.', '');
        }
        if (Schema::hasColumn('clientes', 'sucursal_id')) {
            $payload['sucursal_id'] = $branchId;
        }
        if (Schema::hasColumn('clientes', 'activo')) {
            $payload['activo'] = 1;
        }
        if (Schema::hasColumn('clientes', 'telefono') && $phone !== '') {
            $payload['telefono'] = Str::limit($phone, 40, '');
        }
        if (Schema::hasColumn('clientes', 'direccion_fiscal') && $address !== '') {
            $payload['direccion_fiscal'] = Str::limit($address, 255, '');
        }

        $documentCandidates = $this->buildCustomerDocumentCandidates($normalizedDocument);
        $query = DB::table('clientes');
        if ($documentCandidates !== []) {
            $query->whereIn('rif', $documentCandidates);
        } else {
            $query->where('rif', '=', $normalizedDocument);
        }

        $customerId = (int) ($query
            ->orderByRaw('CASE WHEN rif = ? THEN 0 ELSE 1 END', [$normalizedDocument])
            ->orderByDesc('id')
            ->value('id') ?? 0);

        if ($customerId > 0) {
            DB::table('clientes')->where('id', '=', $customerId)->update($payload);

            return $customerId;
        }

        $payload['rif'] = Str::limit($normalizedDocument, 40, '');
        $payload['created_at'] = now();

        return (int) DB::table('clientes')->insertGetId($payload);
    }

    private function normalizeCustomerDocument(string $document): string
    {
        $raw = Str::upper(trim($document));
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^([JGEPV])\s*-\s*(\d+)\s*-\s*(\d)$/', $raw, $matches) === 1) {
            return Str::limit(((string) $matches[1]) . '-' . ((string) $matches[2]) . '-' . ((string) $matches[3]), 40, '');
        }

        $compact = preg_replace('/[^A-Z0-9]/', '', $raw);
        if (!is_string($compact) || $compact === '') {
            return '';
        }

        if (preg_match('/^([JGEPV])(\d{2,})(\d)$/', $compact, $matches) === 1) {
            $prefix = (string) $matches[1];
            $body = (string) $matches[2];
            $checkDigit = (string) $matches[3];
            if (in_array($prefix, ['J', 'G', 'P'], true)) {
                return Str::limit($prefix . '-' . $body . '-' . $checkDigit, 40, '');
            }
        }

        if (preg_match('/^([VE])(\d{4,10})$/', $compact, $matches) === 1) {
            return Str::limit(((string) $matches[1]) . '-' . ((string) $matches[2]), 40, '');
        }

        if (preg_match('/^\d{4,10}$/', $compact) === 1) {
            return Str::limit('V-' . $compact, 40, '');
        }

        return Str::limit($raw, 40, '');
    }

    /**
     * @return array<int, string>
     */
    private function buildCustomerDocumentCandidates(string $document): array
    {
        $normalized = $this->normalizeCustomerDocument($document);
        if ($normalized === '') {
            return [];
        }

        $candidates = [$normalized];
        if (preg_match('/^([VE])-(\d{4,10})$/', $normalized, $matches) === 1) {
            $prefix = (string) $matches[1];
            $digits = (string) $matches[2];
            $candidates[] = $digits;
            $candidates[] = $prefix . $digits;
        }
        if (preg_match('/^([JGEPV])-(\d{2,})-(\d)$/', $normalized, $matches) === 1) {
            $candidates[] = ((string) $matches[1]) . ((string) $matches[2]) . ((string) $matches[3]);
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($value): string => Str::limit(Str::upper(trim((string) $value)), 40, ''),
            $candidates
        ), static fn (string $value): bool => $value !== '')));
    }

    private function resolveInitialOrderState(string $deliveryType, string $dispatchMode, string $paymentStatus): string
    {
        if ($deliveryType !== self::DELIVERY_TYPE_DELIVERY) {
            return $paymentStatus === self::PAYMENT_STATUS_REPORTED
                ? self::ORDER_STATE_CONFIRMED
                : self::ORDER_STATE_PENDING_CASH;
        }

        return match ($dispatchMode) {
            'cola_abierta' => self::ORDER_STATE_PENDING_TAKE,
            'automatica' => self::ORDER_STATE_PENDING_TAKE,
            default => self::ORDER_STATE_PENDING_ASSIGNMENT,
        };
    }

    private function resolveAutomaticDeliveryProfileId(int $branchId): ?int
    {
        if ($branchId <= 0 || !Schema::hasTable('delivery_perfiles')) {
            return null;
        }

        $rows = DB::table('delivery_perfiles as dp')
            ->leftJoin('tienda_pedidos as p', function ($join): void {
                $join->on('p.delivery_perfil_id', '=', 'dp.id')
                    ->whereIn('p.estado', [
                        self::ORDER_STATE_ASSIGNED,
                        self::ORDER_STATE_TAKEN,
                        self::ORDER_STATE_ON_ROUTE,
                    ]);
            })
            ->where('dp.sucursal_id', '=', $branchId)
            ->where('dp.activo', '=', 1)
            ->where('dp.disponible', '=', 1)
            ->groupBy('dp.id', 'dp.updated_at')
            ->orderByRaw('COUNT(p.id) asc')
            ->orderBy('dp.updated_at')
            ->get([
                'dp.id',
                'dp.updated_at',
                DB::raw('COUNT(p.id) as pedidos_abiertos'),
            ]);

        $candidate = $rows->first();

        return $candidate !== null ? (int) $candidate->id : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOrderPayload(object $order): array
    {
        $branch = $this->resolveBranchSnapshot((int) ($order->sucursal_id ?? 0));
        $account = $order->tienda_cuenta_cobro_id !== null
            ? $this->findPaymentAccount((int) $order->tienda_cuenta_cobro_id, (int) ($order->sucursal_id ?? 0))
            : null;

        $deliveryProfile = null;
        if ($order->delivery_perfil_id !== null && Schema::hasTable('delivery_perfiles')) {
            $profile = DB::table('delivery_perfiles as dp')
                ->leftJoin('users as u', 'u.id', '=', 'dp.user_id')
                ->where('dp.id', '=', (int) $order->delivery_perfil_id)
                ->first([
                    'dp.id',
                    'dp.user_id',
                    'dp.disponible',
                    'dp.vehiculo_tipo',
                    'dp.vehiculo_descripcion',
                    'dp.vehiculo_placa',
                    'dp.vehiculo_foto_path',
                    'u.username',
                    'u.first_name',
                    'u.last_name',
                ]);
            if ($profile !== null) {
                $label = trim((string) (($profile->first_name ?? '') . ' ' . ($profile->last_name ?? '')));
                if ($label === '') {
                    $label = trim((string) ($profile->username ?? 'Delivery'));
                }

                $deliveryProfile = [
                    'id' => (int) $profile->id,
                    'user_id' => (int) ($profile->user_id ?? 0),
                    'label' => $label,
                    'disponible' => (bool) ($profile->disponible ?? false),
                    'vehiculo_tipo' => trim((string) ($profile->vehiculo_tipo ?? '')),
                    'vehiculo_descripcion' => trim((string) ($profile->vehiculo_descripcion ?? '')),
                    'vehiculo_placa' => trim((string) ($profile->vehiculo_placa ?? '')),
                    'vehiculo_foto_url' => trim((string) ($profile->vehiculo_foto_path ?? '')) !== ''
                        ? asset(ltrim(str_replace('\\', '/', (string) $profile->vehiculo_foto_path), '/'))
                        : null,
                ];
            }
        }

        $items = [];
        if (Schema::hasTable('tienda_pedido_items')) {
            $items = DB::table('tienda_pedido_items')
                ->where('pedido_id', '=', (int) $order->id)
                ->orderBy('id')
                ->get()
                ->map(static function (object $item): array {
                    $qty = round((float) ($item->cantidad ?? 0), 4);
                    $showDecimals = abs($qty - round($qty)) > 0.0001;

                    return [
                        'id' => (int) $item->id,
                        'producto_id' => $item->producto_id !== null ? (int) $item->producto_id : null,
                        'descripcion' => trim((string) ($item->descripcion ?? 'Producto')),
                        'sku' => trim((string) ($item->sku ?? '')),
                        'precio_unitario_ves' => number_format((float) ($item->precio_unitario_ves ?? 0), 2, '.', ''),
                        'precio_unitario_ves_label' => number_format((float) ($item->precio_unitario_ves ?? 0), 2, ',', '.'),
                        'precio_unitario_usd' => number_format((float) ($item->precio_unitario_usd ?? 0), 2, '.', ''),
                        'precio_unitario_usd_label' => number_format((float) ($item->precio_unitario_usd ?? 0), 2, ',', '.'),
                        'cantidad' => number_format($qty, 4, '.', ''),
                        'cantidad_label' => number_format($qty, $showDecimals ? 3 : 0, ',', '.'),
                        'total_ves' => number_format((float) ($item->total_ves ?? 0), 2, '.', ''),
                        'total_ves_label' => number_format((float) ($item->total_ves ?? 0), 2, ',', '.'),
                        'total_usd' => number_format((float) ($item->total_usd ?? 0), 2, '.', ''),
                        'total_usd_label' => number_format((float) ($item->total_usd ?? 0), 2, ',', '.'),
                    ];
                })
                ->values()
                ->all();
        }

        $meta = is_array(json_decode((string) ($order->meta_json ?? ''), true)) ? json_decode((string) $order->meta_json, true) : [];
        $message = $this->buildWhatsappMessage($order, $items, $branch, $account);

        $requiresCashProcessing = $this->requiresCashProcessing($order);
        $canCollectDeliveryPayment = $this->canCollectDeliveryPayment($order);

        return [
            'id' => (int) $order->id,
            'carrito_id' => (int) ($order->carrito_id ?? 0),
            'sucursal_id' => (int) ($order->sucursal_id ?? 0),
            'cliente_id' => $order->cliente_id !== null ? (int) $order->cliente_id : null,
            'public_token' => trim((string) ($order->public_token ?? '')),
            'estado' => trim((string) ($order->estado ?? '')),
            'estado_label' => $this->orderStateLabel((string) ($order->estado ?? '')),
            'tipo_entrega' => trim((string) ($order->tipo_entrega ?? self::DELIVERY_TYPE_PICKUP)),
            'tipo_entrega_label' => $this->deliveryTypeLabel((string) ($order->tipo_entrega ?? self::DELIVERY_TYPE_PICKUP)),
            'payment_status' => trim((string) ($order->payment_status ?? self::PAYMENT_STATUS_PENDING)),
            'payment_status_label' => $this->paymentStatusLabel((string) ($order->payment_status ?? self::PAYMENT_STATUS_PENDING)),
            'delivery_payment_mode' => trim((string) ($order->delivery_payment_mode ?? '')),
            'delivery_payment_mode_label' => $this->deliveryPaymentModeLabel((string) ($order->delivery_payment_mode ?? '')),
            'cliente_documento' => trim((string) ($order->cliente_documento ?? '')),
            'cliente_nombre' => trim((string) ($order->cliente_nombre ?? '')),
            'cliente_telefono' => trim((string) ($order->cliente_telefono ?? '')),
            'cliente_direccion' => trim((string) ($order->cliente_direccion ?? '')),
            'tipo_operacion' => trim((string) ($order->tipo_operacion ?? '')),
            'referencia_last6' => trim((string) ($order->referencia_last6 ?? '')),
            'subtotal_ves' => number_format((float) ($order->subtotal_ves ?? 0), 2, '.', ''),
            'subtotal_ves_label' => number_format((float) ($order->subtotal_ves ?? 0), 2, ',', '.'),
            'subtotal_usd' => number_format((float) ($order->subtotal_usd ?? 0), 2, '.', ''),
            'subtotal_usd_label' => number_format((float) ($order->subtotal_usd ?? 0), 2, ',', '.'),
            'delivery_costo_ves' => number_format((float) ($order->delivery_costo_ves ?? 0), 2, '.', ''),
            'delivery_costo_ves_label' => number_format((float) ($order->delivery_costo_ves ?? 0), 2, ',', '.'),
            'delivery_costo_usd' => number_format((float) ($order->delivery_costo_usd ?? 0), 2, '.', ''),
            'delivery_costo_usd_label' => number_format((float) ($order->delivery_costo_usd ?? 0), 2, ',', '.'),
            'total_ves' => number_format((float) ($order->total_ves ?? 0), 2, '.', ''),
            'total_ves_label' => number_format((float) ($order->total_ves ?? 0), 2, ',', '.'),
            'total_usd' => number_format((float) ($order->total_usd ?? 0), 2, '.', ''),
            'total_usd_label' => number_format((float) ($order->total_usd ?? 0), 2, ',', '.'),
            'delivery_latitud' => $order->delivery_latitud !== null ? round((float) $order->delivery_latitud, 8) : null,
            'delivery_longitud' => $order->delivery_longitud !== null ? round((float) $order->delivery_longitud, 8) : null,
            'delivery_coordinates_label' => $this->formatDeliveryCoordinatesLabel(
                $order->delivery_latitud ?? null,
                $order->delivery_longitud ?? null
            ),
            'delivery_google_maps_url' => $this->buildDeliveryGoogleMapsUrl(
                $order->delivery_latitud ?? null,
                $order->delivery_longitud ?? null
            ),
            'delivery_referencia' => trim((string) ($order->delivery_referencia ?? '')),
            'delivery_distancia_km' => $order->delivery_distancia_km !== null ? round((float) $order->delivery_distancia_km, 3) : null,
            'delivery_distancia_km_label' => $order->delivery_distancia_km !== null ? number_format((float) $order->delivery_distancia_km, 3, ',', '.') : null,
            'delivery_eta_minutos' => $order->delivery_eta_minutos !== null ? (int) $order->delivery_eta_minutos : null,
            'delivery_eta_label' => $order->delivery_eta_minutos !== null ? ((int) $order->delivery_eta_minutos . ' min') : null,
            'pago_reportado_at' => $this->formatDisplayDateTime($order->pago_reportado_at, 'Y-m-d H:i:s'),
            'pago_reportado_at_label' => $this->formatDisplayDateTime($order->pago_reportado_at, 'd/m/Y h:i A'),
            'asignado_at' => $this->formatDisplayDateTime($order->asignado_at, 'Y-m-d H:i:s'),
            'asignado_at_label' => $this->formatDisplayDateTime($order->asignado_at, 'd/m/Y h:i A'),
            'tomado_at' => $this->formatDisplayDateTime($order->tomado_at, 'Y-m-d H:i:s'),
            'tomado_at_label' => $this->formatDisplayDateTime($order->tomado_at, 'd/m/Y h:i A'),
            'en_ruta_at' => $this->formatDisplayDateTime($order->en_ruta_at, 'Y-m-d H:i:s'),
            'en_ruta_at_label' => $this->formatDisplayDateTime($order->en_ruta_at, 'd/m/Y h:i A'),
            'entregado_at' => $this->formatDisplayDateTime($order->entregado_at, 'Y-m-d H:i:s'),
            'entregado_at_label' => $this->formatDisplayDateTime($order->entregado_at, 'd/m/Y h:i A'),
            'finalizado_at' => $this->formatDisplayDateTime($order->finalizado_at, 'Y-m-d H:i:s'),
            'finalizado_at_label' => $this->formatDisplayDateTime($order->finalizado_at, 'd/m/Y h:i A'),
            'created_at' => $this->formatDisplayDateTime($order->created_at, 'Y-m-d H:i:s'),
            'created_at_label' => $this->formatDisplayDateTime($order->created_at, 'd/m/Y h:i A'),
            'updated_at' => $this->formatDisplayDateTime($order->updated_at, 'Y-m-d H:i:s'),
            'updated_at_label' => $this->formatDisplayDateTime($order->updated_at, 'd/m/Y h:i A'),
            'payment_account' => $account,
            'delivery_profile' => $deliveryProfile,
            'branch' => $branch,
            'items' => $items,
            'meta' => $meta,
            'whatsapp_message' => $message,
            'whatsapp_url' => $this->buildWhatsappDeepLink((string) ($branch['tienda_whatsapp_url'] ?? ''), $message),
            'requires_cash_processing' => $requiresCashProcessing,
            'can_collect_delivery_payment' => $canCollectDeliveryPayment,
            'can_take' => !$requiresCashProcessing
                && in_array(trim((string) ($order->estado ?? '')), [self::ORDER_STATE_PENDING_TAKE, self::ORDER_STATE_ASSIGNED], true),
            'can_mark_on_route' => !$requiresCashProcessing
                && in_array(trim((string) ($order->estado ?? '')), [self::ORDER_STATE_ASSIGNED, self::ORDER_STATE_TAKEN], true),
            'can_mark_delivered' => !$requiresCashProcessing
                && in_array(trim((string) ($order->estado ?? '')), [self::ORDER_STATE_TAKEN, self::ORDER_STATE_ON_ROUTE], true),
            'can_finish' => !$requiresCashProcessing
                && trim((string) ($order->estado ?? '')) === self::ORDER_STATE_DELIVERED,
        ];
    }

    private function buildWhatsappMessage(object $order, array $items, array $branch, ?array $account): string
    {
        $customerName = trim((string) ($order->cliente_nombre ?? 'Cliente'));
        $customerDocument = trim((string) ($order->cliente_documento ?? ''));
        $deliveryType = $this->deliveryTypeLabel((string) ($order->tipo_entrega ?? self::DELIVERY_TYPE_PICKUP));
        $totalVes = number_format((float) ($order->total_ves ?? 0), 2, ',', '.');
        $totalUsd = number_format((float) ($order->total_usd ?? 0), 2, ',', '.');

        $lines = [
            'Hola, tengo un pedido online en espera.',
            'Cliente: ' . trim($customerName . ($customerDocument !== '' ? ' | ' . $customerDocument : '')),
            'Pedido: #' . (int) ($order->id ?? 0),
            'Entrega: ' . $deliveryType,
            'Total: Bs ' . $totalVes . ' | USD ' . $totalUsd,
        ];

        if (trim((string) ($order->payment_status ?? '')) === self::PAYMENT_STATUS_REPORTED) {
            $paymentParts = array_values(array_filter([
                trim((string) ($account['metodo_pago_nombre'] ?? '')),
                trim((string) ($account['banco_nombre'] ?? '')),
                trim((string) ($order->tipo_operacion ?? '')),
                trim((string) ($order->referencia_last6 ?? '')) !== ''
                    ? 'Ref. ' . trim((string) $order->referencia_last6)
                    : '',
            ], static fn (string $value): bool => $value !== ''));
            if ($paymentParts !== []) {
                $lines[] = 'Pago reportado: ' . implode(' | ', $paymentParts);
            }
        }

        if (trim((string) ($order->tipo_entrega ?? '')) === self::DELIVERY_TYPE_DELIVERY) {
            $address = trim((string) ($order->cliente_direccion ?? $order->delivery_referencia ?? ''));
            if ($address !== '') {
                $lines[] = 'Direccion: ' . $address;
            }
            if ($order->delivery_distancia_km !== null) {
                $lines[] = 'Ruta: ' . number_format((float) $order->delivery_distancia_km, 3, ',', '.') . ' km';
            }
        }

        if ($items !== []) {
            $lines[] = 'Items:';
            foreach ($items as $item) {
                $lines[] = '- ' . trim((string) ($item['descripcion'] ?? 'Producto')) . ' x ' . trim((string) ($item['cantidad_label'] ?? '1'));
            }
        }

        if (trim((string) ($branch['nombre'] ?? '')) !== '') {
            $lines[] = 'Sucursal: ' . trim((string) $branch['nombre']);
        }

        return implode("\n", $lines);
    }

    private function buildWhatsappDeepLink(string $rawUrl, string $message): ?string
    {
        $base = trim($rawUrl);
        if ($base === '') {
            return null;
        }

        $separator = str_contains($base, '?') ? '&' : '?';

        return $base . $separator . http_build_query([
            'text' => $message,
        ]);
    }

    private function formatDeliveryCoordinatesLabel(mixed $lat, mixed $lng): ?string
    {
        $latitude = is_numeric($lat) ? round((float) $lat, 8) : null;
        $longitude = is_numeric($lng) ? round((float) $lng, 8) : null;
        if ($latitude === null || $longitude === null) {
            return null;
        }

        return number_format($latitude, 6, '.', '') . ', ' . number_format($longitude, 6, '.', '');
    }

    private function buildDeliveryGoogleMapsUrl(mixed $lat, mixed $lng): ?string
    {
        $latitude = is_numeric($lat) ? round((float) $lat, 8) : null;
        $longitude = is_numeric($lng) ? round((float) $lng, 8) : null;
        if ($latitude === null || $longitude === null) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination='
            . rawurlencode(number_format($latitude, 6, '.', '') . ',' . number_format($longitude, 6, '.', ''))
            . '&travelmode=driving';
    }

    private function convertVesToUsd(float $amountVes): float
    {
        $rate = $this->resolveVesToUsdRate();
        if ($rate <= 0 || $amountVes <= 0) {
            return 0.0;
        }

        return round($amountVes * $rate, 2);
    }

    private function convertUsdToVes(float $amountUsd): float
    {
        $rate = $this->resolveCurrencyToVesRate('USD');
        if ($rate <= 0 || $amountUsd <= 0) {
            return 0.0;
        }

        return round($amountUsd * $rate, 2);
    }

    private function resolveCurrencyToVesRate(string $currency): float
    {
        $currency = Str::upper(trim($currency));
        if ($currency === '' || $currency === 'VES') {
            return 1.0;
        }
        if (array_key_exists($currency, $this->rateToVesCache)) {
            return $this->rateToVesCache[$currency];
        }

        $direct = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', $currency)
            ->where('moneda_destino', '=', 'VES')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($direct !== null && (float) $direct > 0) {
            return $this->rateToVesCache[$currency] = round((float) $direct, 6);
        }

        $reverse = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $currency)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($reverse !== null && (float) $reverse > 0) {
            return $this->rateToVesCache[$currency] = round(1 / (float) $reverse, 6);
        }

        return $this->rateToVesCache[$currency] = 1.0;
    }

    private function resolveVesToUsdRate(): float
    {
        $usdToVes = $this->resolveCurrencyToVesRate('USD');
        if ($usdToVes <= 0) {
            return 0.0;
        }

        return round(1 / $usdToVes, 6);
    }

    private function parseCoordinate(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $parsed = (float) str_replace(',', '.', trim((string) $value));
        if (!is_finite($parsed) || abs($parsed) > 180) {
            return null;
        }

        return round($parsed, 8);
    }

    /**
     * @return array<int, array{0: float, 1: float}>|null
     */
    private function normalizeRoutePath(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $points = [];
        foreach ($value as $point) {
            if (!is_array($point) || count($point) < 2) {
                continue;
            }
            if (!is_numeric($point[0]) || !is_numeric($point[1])) {
                continue;
            }

            $lat = (float) $point[0];
            $lng = (float) $point[1];
            if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) {
                continue;
            }

            $points[] = [
                round($lat, 6),
                round($lng, 6),
            ];
        }

        return count($points) >= 2 ? $points : null;
    }

    private function normalizeDeliveryType(string $value): string
    {
        return Str::lower(trim($value)) === self::DELIVERY_TYPE_DELIVERY
            ? self::DELIVERY_TYPE_DELIVERY
            : self::DELIVERY_TYPE_PICKUP;
    }

    private function normalizeDispatchMode(string $value): string
    {
        $candidate = Str::lower(trim($value));

        return in_array($candidate, ['manual', 'cola_abierta', 'automatica'], true)
            ? $candidate
            : 'manual';
    }

    private function normalizePaymentStatus(string $value): string
    {
        $candidate = Str::lower(trim($value));

        return in_array($candidate, [
            self::PAYMENT_STATUS_PENDING,
            self::PAYMENT_STATUS_REPORTED,
            self::PAYMENT_STATUS_PAID_POS,
            self::PAYMENT_STATUS_PAID_DELIVERY,
        ], true)
            ? $candidate
            : self::PAYMENT_STATUS_PENDING;
    }

    private function normalizeDeliveryPaymentMode(string $value, string $deliveryType, string $paymentStatus): string
    {
        if ($deliveryType !== self::DELIVERY_TYPE_DELIVERY) {
            return self::DELIVERY_PAYMENT_MODE_IN_STORE;
        }

        if ($paymentStatus === self::PAYMENT_STATUS_REPORTED) {
            return self::DELIVERY_PAYMENT_MODE_WITH_ORDER;
        }

        $candidate = Str::lower(trim($value));

        return in_array($candidate, [
            self::DELIVERY_PAYMENT_MODE_WITH_ORDER,
            self::DELIVERY_PAYMENT_MODE_ON_SITE,
        ], true)
            ? $candidate
            : self::DELIVERY_PAYMENT_MODE_ON_SITE;
    }

    private function deliveryTypeLabel(string $value): string
    {
        return $this->normalizeDeliveryType($value) === self::DELIVERY_TYPE_DELIVERY
            ? 'Delivery'
            : 'Retiro en tienda';
    }

    private function orderStateLabel(string $value): string
    {
        return match (trim($value)) {
            self::ORDER_STATE_PENDING_CASH => 'Pendiente en caja',
            self::ORDER_STATE_CONFIRMED => 'Confirmado',
            self::ORDER_STATE_PENDING_ASSIGNMENT => 'Pendiente de asignacion',
            self::ORDER_STATE_PENDING_TAKE => 'Disponible para delivery',
            self::ORDER_STATE_ASSIGNED => 'Asignado',
            self::ORDER_STATE_TAKEN => 'Tomado por delivery',
            self::ORDER_STATE_ON_ROUTE => 'En ruta',
            self::ORDER_STATE_DELIVERED => 'Entregado',
            self::ORDER_STATE_FINISHED => 'Finalizado',
            self::ORDER_STATE_CANCELED => 'Cancelado',
            default => 'N/D',
        };
    }

    private function paymentStatusLabel(string $value): string
    {
        return match (trim($value)) {
            self::PAYMENT_STATUS_REPORTED => 'Pago reportado',
            self::PAYMENT_STATUS_PAID_POS => 'Cobrado en POS',
            self::PAYMENT_STATUS_PAID_DELIVERY => 'Cobrado por delivery',
            default => 'Pago pendiente',
        };
    }

    private function requiresCashProcessing(object $order): bool
    {
        return trim((string) ($order->payment_status ?? '')) === self::PAYMENT_STATUS_REPORTED;
    }

    private function canCollectDeliveryPayment(object $order): bool
    {
        return trim((string) ($order->tipo_entrega ?? '')) === self::DELIVERY_TYPE_DELIVERY
            && trim((string) ($order->delivery_payment_mode ?? '')) === self::DELIVERY_PAYMENT_MODE_ON_SITE
            && trim((string) ($order->payment_status ?? '')) === self::PAYMENT_STATUS_PENDING
            && in_array(trim((string) ($order->estado ?? '')), [self::ORDER_STATE_TAKEN, self::ORDER_STATE_ON_ROUTE], true);
    }

    private function deliveryPaymentModeLabel(string $value): string
    {
        return match (trim($value)) {
            self::DELIVERY_PAYMENT_MODE_WITH_ORDER => 'Se paga junto al pedido',
            self::DELIVERY_PAYMENT_MODE_ON_SITE => 'Se paga al recibir',
            self::DELIVERY_PAYMENT_MODE_IN_STORE => 'Se paga en tienda',
            default => 'N/D',
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveDeliveryProfileByUser(int $userId): ?array
    {
        if ($userId <= 0 || !Schema::hasTable('delivery_perfiles')) {
            return null;
        }

        $row = DB::table('delivery_perfiles as dp')
            ->join('users as u', 'u.id', '=', 'dp.user_id')
            ->where('dp.user_id', '=', $userId)
            ->where('dp.activo', '=', 1)
            ->first([
                'dp.*',
                'u.username',
                'u.first_name',
                'u.last_name',
            ]);
        if ($row === null) {
            return null;
        }

        $label = trim((string) (($row->first_name ?? '') . ' ' . ($row->last_name ?? '')));
        if ($label === '') {
            $label = trim((string) ($row->username ?? 'Delivery'));
        }

        return [
            'id' => (int) $row->id,
            'user_id' => (int) ($row->user_id ?? 0),
            'sucursal_id' => (int) ($row->sucursal_id ?? 0),
            'label' => $label,
            'activo' => (bool) ($row->activo ?? false),
            'disponible' => (bool) ($row->disponible ?? false),
            'vehiculo_tipo' => trim((string) ($row->vehiculo_tipo ?? '')),
            'vehiculo_descripcion' => trim((string) ($row->vehiculo_descripcion ?? '')),
            'vehiculo_placa' => trim((string) ($row->vehiculo_placa ?? '')),
            'vehiculo_foto_url' => trim((string) ($row->vehiculo_foto_path ?? '')) !== ''
                ? asset(ltrim(str_replace('\\', '/', (string) $row->vehiculo_foto_path), '/'))
                : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listPublicPaymentAccounts(int $branchId): array
    {
        if ($branchId <= 0 || !Schema::hasTable('tienda_cuentas_cobro')) {
            return [];
        }

        $select = [
            'tc.*',
            'mp.nombre as metodo_pago_nombre',
            'b.nombre as banco_nombre',
        ];
        $select[] = Schema::hasColumn('metodos_pago', 'moneda')
            ? 'mp.moneda as metodo_pago_moneda'
            : DB::raw("'VES' as metodo_pago_moneda");

        return DB::table('tienda_cuentas_cobro as tc')
            ->leftJoin('metodos_pago as mp', 'mp.id', '=', 'tc.metodo_pago_id')
            ->leftJoin('bancos as b', 'b.id', '=', 'tc.banco_id')
            ->where('tc.sucursal_id', '=', $branchId)
            ->where('tc.activo', '=', 1)
            ->orderBy('tc.orden')
            ->orderBy('tc.alias')
            ->get($select)
            ->map(function (object $row): array {
                $currency = Str::upper(trim((string) ($row->metodo_pago_moneda ?? 'VES')));
                if ($currency === '' || in_array($currency, ['BS', 'BS.', 'BOLIVAR', 'BOLIVARES'], true)) {
                    $currency = 'VES';
                }

                return [
                    'id' => (int) $row->id,
                    'metodo_pago_id' => (int) ($row->metodo_pago_id ?? 0),
                    'metodo_pago_nombre' => trim((string) ($row->metodo_pago_nombre ?? '')),
                    'moneda' => $currency,
                    'tasa_a_ves' => round($this->resolveCurrencyToVesRate($currency), 6),
                    'banco_id' => $row->banco_id !== null ? (int) $row->banco_id : null,
                    'banco_nombre' => trim((string) ($row->banco_nombre ?? '')),
                    'alias' => trim((string) ($row->alias ?? '')),
                    'titular' => trim((string) ($row->titular ?? '')),
                    'numero_cuenta' => trim((string) ($row->numero_cuenta ?? '')),
                    'identificador' => trim((string) ($row->identificador ?? '')),
                    'telefono' => trim((string) ($row->telefono ?? '')),
                    'email' => trim((string) ($row->email ?? '')),
                    'instrucciones' => trim((string) ($row->instrucciones ?? '')),
                    'label' => trim(implode(' | ', array_values(array_filter([
                        trim((string) ($row->alias ?? '')),
                        trim((string) ($row->metodo_pago_nombre ?? '')),
                        trim((string) ($row->banco_nombre ?? '')),
                    ], static fn (string $value): bool => $value !== '')))),
                ];
            })
            ->values()
            ->all();
    }

    private function displayTimezone(): string
    {
        return (string) config('app.timezone', 'America/Caracas');
    }

    private function formatDisplayDateTime(mixed $value, string $format): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)
                ->setTimezone($this->displayTimezone())
                ->format($format);
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveCompanyWhatsappUrl(): ?string
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return null;
        }

        $value = (string) (DB::table('empresa_configuraciones')
            ->where('codigo', '=', 'principal')
            ->value('whatsapp_url') ?? '');

        return $this->normalizeWhatsappUrl($value);
    }

    private function normalizeWhatsappUrl(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '') {
            return null;
        }
        if (Str::startsWith(Str::lower($clean), ['http://', 'https://'])) {
            return $clean;
        }

        $digits = preg_replace('/[^0-9]/', '', $clean);
        if (!is_string($digits) || $digits === '') {
            return null;
        }

        return 'https://wa.me/' . $digits;
    }
}
