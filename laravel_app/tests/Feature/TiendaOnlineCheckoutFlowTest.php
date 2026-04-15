<?php

namespace Tests\Feature;

use Illuminate\Contracts\Http\Kernel;
use App\Support\TiendaOnlineCartService;
use App\Support\TiendaOnlineOrderService;
use App\Support\TiendaOnlineRoutingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TiendaOnlineCheckoutFlowTest extends TestCase
{
    private string $sqlitePath;

    private TiendaOnlineCartService $cartService;

    private TiendaOnlineOrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureSqliteConnection();

        config([
            'app.url' => 'http://localhost',
            'app.timezone' => 'America/Caracas',
        ]);

        $this->dropKnownTables();
        $this->createSchema();
        $this->seedBaseData();
        $this->bindServices([
            'ok' => true,
            'distance_km' => 3.75,
            'eta_minutes' => 11,
            'provider' => 'osrm-test',
        ]);
    }

    protected function tearDown(): void
    {
        $this->dropKnownTables();

        if (isset($this->sqlitePath) && is_file($this->sqlitePath)) {
            @unlink($this->sqlitePath);
        }

        parent::tearDown();
    }

    public function test_public_catalog_returns_non_zero_usd_prices_with_precise_rate(): void
    {
        $catalog = $this->cartService->publicCatalog(1);

        $this->assertSame('0.014261', $catalog['ves_to_usd_rate']);
        $this->assertCount(1, $catalog['products']);
        $this->assertSame('100.00', $catalog['products'][0]['precio_ves']);
        $this->assertSame('1.43', $catalog['products'][0]['precio_usd']);
    }

    public function test_storefront_shows_friendly_message_when_branch_store_is_disabled(): void
    {
        DB::table('sucursales')
            ->where('id', '=', 1)
            ->update([
                'tienda_online_habilitada' => 0,
                'updated_at' => now(),
            ]);

        $kernel = $this->app->make(Kernel::class);
        $request = Request::create('/tienda/s/principal', 'GET', [], [], [], [
            'HTTP_HOST' => 'localhost',
            'HTTPS' => 'off',
        ]);

        $response = $kernel->handle($request);
        $content = $response->getContent();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('La tienda online de esta sucursal esta descansando un momento', $content);
        $this->assertStringContainsString('Escribir por WhatsApp', $content);
        $this->assertStringContainsString('Sucursal Principal', $content);
        $this->assertStringNotContainsString('404', $content);

        $kernel->terminate($request, $response);
    }

    public function test_delivery_quote_can_preview_without_customer_phone(): void
    {
        $result = $this->orderService->quote(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame(200, $result['status']);
        $this->assertSame(7.5, $result['data']['quote']['delivery_costo_usd']);
        $this->assertSame(525.93, $result['data']['quote']['delivery_costo_ves']);
    }

    public function test_delivery_confirm_requires_customer_phone(): void
    {
        $result = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['status']);
        $this->assertStringContainsString('telefono', mb_strtolower((string) $result['message']));
    }

    public function test_delivery_quote_calculates_distance_eta_and_totals(): void
    {
        $result = $this->orderService->quote(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'cliente_direccion' => 'Av. Principal',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame(200, $result['status']);
        $this->assertSame(3.75, $result['data']['quote']['delivery_distancia_km']);
        $this->assertSame(11, $result['data']['quote']['delivery_eta_minutos']);
        $this->assertSame(7.5, $result['data']['quote']['delivery_costo_usd']);
        $this->assertSame(525.93, $result['data']['quote']['delivery_costo_ves']);
        $this->assertSame(625.93, $result['data']['quote']['total_ves']);
        $this->assertSame(8.93, $result['data']['quote']['total_usd']);
    }

    public function test_delivery_quote_applies_minimum_one_kilometer_charge_when_route_is_short(): void
    {
        $this->bindServices([
            'ok' => true,
            'distance_km' => 0.35,
            'eta_minutes' => 3,
            'provider' => 'osrm-test',
        ]);

        $result = $this->orderService->quote(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame(0.35, $result['data']['quote']['delivery_distancia_km']);
        $this->assertSame(1.0, $result['data']['quote']['delivery_facturable_km']);
        $this->assertTrue($result['data']['quote']['delivery_aplica_minimo_km']);
        $this->assertSame(2.0, $result['data']['quote']['delivery_costo_usd']);
    }

    public function test_delivery_quote_rejects_estimated_route_when_exact_measurement_is_required(): void
    {
        $this->bindServices([
            'ok' => true,
            'distance_km' => 1.52,
            'eta_minutes' => 4,
            'provider' => 'estimado',
            'is_estimated' => true,
            'message' => 'No pudimos medir el recorrido exacto del delivery en este momento.',
        ]);

        $result = $this->orderService->quote(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['status']);
        $this->assertStringContainsString('recorrido exacto', mb_strtolower((string) $result['message']));
    }

    public function test_delivery_confirm_requires_reference_point(): void
    {
        $result = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['status']);
        $this->assertStringContainsString('referencia', mb_strtolower((string) $result['message']));
    }

    public function test_confirm_creates_order_and_freezes_public_cart_updates(): void
    {
        $result = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'retiro',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame(201, $result['status']);
        $this->assertNotEmpty($result['data']['public_token']);
        $this->assertSame('1.43', $result['data']['order']['subtotal_usd']);
        $this->assertSame('1.43', $result['data']['order']['total_usd']);
        $this->assertDatabaseCount('tienda_pedidos', 1);
        $this->assertDatabaseCount('tienda_pedido_items', 1);
        $this->assertDatabaseHas('tienda_carritos', [
            'id' => 1,
            'estado' => TiendaOnlineCartService::STATE_SAVED,
            'cliente_id' => 1,
        ]);

        $status = $this->orderService->status(1, (string) $result['data']['public_token']);
        $this->assertTrue($status['ok']);
        $this->assertSame('V-12345678', $status['data']['order']['cliente_documento']);

        $sync = $this->cartService->syncPublicCart(1, $this->scopeToken(), [
            [
                'producto_id' => 1,
                'cantidad' => 2,
            ],
        ]);

        $this->assertFalse($sync['ok']);
        $this->assertSame(409, $sync['status']);
        $this->assertStringContainsString('pedido online', mb_strtolower((string) $sync['message']));
    }

    public function test_confirm_allows_reported_payment_without_operation_type_field(): void
    {
        $paymentReference = '456789123456';

        $result = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'retiro',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'payment_status' => 'reportado',
            'tienda_cuenta_cobro_id' => 1,
            'referencia_last6' => $paymentReference,
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame(201, $result['status']);
        $this->assertSame('reportado', $result['data']['order']['payment_status']);
        $this->assertSame($paymentReference, $result['data']['order']['referencia_last6']);
        $this->assertDatabaseHas('tienda_pedidos', [
            'carrito_id' => 1,
            'tienda_cuenta_cobro_id' => 1,
            'payment_status' => 'reportado',
            'referencia_last6' => $paymentReference,
            'tipo_operacion' => null,
        ]);
    }

    public function test_confirm_rejects_reported_payment_reference_with_letters_or_symbols(): void
    {
        $result = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'retiro',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'payment_status' => 'reportado',
            'tienda_cuenta_cobro_id' => 1,
            'referencia_last6' => '45A67-89',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['status']);
        $this->assertStringContainsString('solo numeros', mb_strtolower((string) $result['message']));
    }

    public function test_pos_cart_open_and_detail_include_reported_payment_summary(): void
    {
        $paymentReference = '456789123456';

        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'retiro',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'payment_status' => 'reportado',
            'tienda_cuenta_cobro_id' => 1,
            'referencia_last6' => $paymentReference,
        ]);

        $this->assertTrue($confirmed['ok']);

        $locked = $this->cartService->lockCartForPos(1, 1, 5);
        $this->assertTrue($locked['ok']);
        $this->assertSame(TiendaOnlineCartService::STATE_LOCKED_POS, $locked['data']['cart']['estado']);
        $this->assertSame('reportado', $locked['data']['cart']['pedido_online']['payment_status']);
        $this->assertSame($paymentReference, $locked['data']['cart']['pedido_online']['referencia_last6']);

        $show = $this->cartService->showPosCart(1, 1, 5);
        $this->assertTrue($show['ok']);
        $this->assertSame('reportado', $show['data']['cart']['pedido_online']['payment_status']);
        $this->assertSame($paymentReference, $show['data']['cart']['pedido_online']['referencia_last6']);
    }

    public function test_pos_can_resolve_and_consume_locked_web_cart_after_online_checkout(): void
    {
        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'retiro',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
        ]);

        $this->assertTrue($confirmed['ok']);

        $locked = $this->cartService->lockCartForPos(1, 1, 5);
        $this->assertTrue($locked['ok']);

        $resolvedByScope = $this->cartService->resolveCartIdForFinalize(1, 5, $this->scopeToken());
        $this->assertSame(1, $resolvedByScope);

        $resolvedByLock = $this->cartService->resolveCartIdForFinalize(1, 5, null);
        $this->assertSame(1, $resolvedByLock);

        $consumed = $this->cartService->consumeCartForSale(1, 1, 5, 99);
        $this->assertTrue($consumed['ok']);

        $this->assertDatabaseHas('tienda_carritos', [
            'id' => 1,
            'estado' => TiendaOnlineCartService::STATE_CONSUMED,
            'venta_id' => 99,
        ]);
        $this->assertDatabaseHas('tienda_pedidos', [
            'carrito_id' => 1,
            'estado' => TiendaOnlineOrderService::ORDER_STATE_FINISHED,
            'payment_status' => TiendaOnlineOrderService::PAYMENT_STATUS_PAID_POS,
        ]);
    }

    public function test_order_lookup_returns_only_active_orders_for_customer_document(): void
    {
        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'retiro',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
        ]);

        $this->assertTrue($confirmed['ok']);

        DB::table('tienda_pedidos')->insert([
            'carrito_id' => 2,
            'sucursal_id' => 1,
            'cliente_id' => null,
            'public_token' => 'finalizado-token-1234567890abcd',
            'estado' => TiendaOnlineOrderService::ORDER_STATE_FINISHED,
            'tipo_entrega' => 'retiro',
            'payment_status' => TiendaOnlineOrderService::PAYMENT_STATUS_PENDING,
            'delivery_payment_mode' => 'en_tienda',
            'tienda_cuenta_cobro_id' => null,
            'metodo_pago_id' => null,
            'banco_id' => null,
            'delivery_perfil_id' => null,
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'cliente_direccion' => null,
            'tipo_operacion' => null,
            'referencia_last6' => null,
            'subtotal_ves' => 100.00,
            'subtotal_usd' => 1.43,
            'delivery_costo_ves' => 0,
            'delivery_costo_usd' => 0,
            'total_ves' => 100.00,
            'total_usd' => 1.43,
            'delivery_latitud' => null,
            'delivery_longitud' => null,
            'delivery_referencia' => null,
            'delivery_distancia_km' => null,
            'delivery_eta_minutos' => null,
            'pago_reportado_at' => null,
            'asignado_at' => null,
            'tomado_at' => null,
            'en_ruta_at' => null,
            'entregado_at' => null,
            'finalizado_at' => now(),
            'meta_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lookup = $this->orderService->lookupActiveOrdersByCustomerDocument(1, 'V-12345678');

        $this->assertTrue($lookup['ok']);
        $this->assertSame(200, $lookup['status']);
        $this->assertCount(1, $lookup['data']['orders']);
        $this->assertSame(TiendaOnlineOrderService::ORDER_STATE_PENDING_CASH, $lookup['data']['orders'][0]['estado']);
        $this->assertSame('V-12345678', $lookup['data']['orders'][0]['cliente_documento']);
    }

    public function test_customer_lookup_endpoint_returns_existing_customer_profile(): void
    {
        DB::table('clientes')->insert([
            'rif' => 'V99887766',
            'razon_social' => 'Cliente Demo',
            'tipo' => 'final',
            'limite_credito' => 0,
            'sucursal_id' => 1,
            'activo' => 1,
            'telefono' => '04145554444',
            'direccion_fiscal' => 'Av. Libertador, Torre Norte',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            '/tienda/api/s/principal/clientes/consulta',
            route('tienda.public.api.customer.lookup', ['slug' => 'principal'], false)
        );

        $lookup = $this->orderService->lookupCustomerByDocument(1, 'V99887766');

        $this->assertTrue($lookup['ok']);
        $this->assertSame(200, $lookup['status']);
        $this->assertSame([
            'found' => true,
            'customer' => [
                'id' => 1,
                'documento' => 'V99887766',
                'nombre' => 'Cliente Demo',
                'telefono' => '04145554444',
                'direccion' => 'Av. Libertador, Torre Norte',
            ],
        ], $lookup['data']);
    }

    public function test_reported_payment_cart_stays_visible_in_pos_and_blocks_delivery_until_cash_processes_it(): void
    {
        $this->seedDeliveryProfile();

        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
            'payment_status' => 'reportado',
            'tienda_cuenta_cobro_id' => 1,
            'referencia_last6' => '456789123456',
        ]);

        $this->assertTrue($confirmed['ok']);
        $orderId = (int) ($confirmed['data']['order']['id'] ?? 0);

        $assigned = $this->orderService->assignOrderToProfile(1, 1, 1, 99);
        $this->assertTrue($assigned['ok']);

        $delete = $this->cartService->deleteCartFromPos(1, 1);
        $this->assertFalse($delete['ok']);
        $this->assertSame(409, $delete['status']);
        $this->assertStringContainsString('pago reportado', mb_strtolower((string) $delete['message']));

        DB::table('tienda_carritos')
            ->where('id', '=', 1)
            ->update([
                'expires_at' => now()->subMinute(),
                'updated_at' => now(),
            ]);

        $this->cartService->cleanupExpiredCarts();

        $this->assertDatabaseHas('tienda_carritos', [
            'id' => 1,
            'estado' => TiendaOnlineCartService::STATE_SAVED,
        ]);

        $rows = $this->cartService->listPosCarts(1);
        $this->assertCount(1, $rows);
        $this->assertSame('reportado', $rows[0]['pedido_online']['payment_status']);
        $this->assertSame('525.93', $rows[0]['pedido_online']['delivery_costo_ves']);
        $this->assertSame('625.93', $rows[0]['pedido_online']['total_ves']);
        $this->assertSame('8.93', $rows[0]['pedido_online']['total_usd']);

        $dashboard = $this->orderService->listDeliveryDashboard(1);
        $this->assertTrue($dashboard['ok']);
        $this->assertCount(1, $dashboard['data']['assigned_orders']);
        $this->assertTrue($dashboard['data']['assigned_orders'][0]['requires_cash_processing']);
        $this->assertFalse($dashboard['data']['assigned_orders'][0]['can_take']);
        $this->assertFalse($dashboard['data']['assigned_orders'][0]['can_mark_on_route']);

        $take = $this->orderService->takeOrder($orderId, 1);
        $this->assertFalse($take['ok']);
        $this->assertSame(409, $take['status']);

        $move = $this->orderService->updateDeliveryState($orderId, 1, TiendaOnlineOrderService::ORDER_STATE_ON_ROUTE);
        $this->assertFalse($move['ok']);
        $this->assertSame(409, $move['status']);
    }

    public function test_pos_cart_today_totals_use_latest_rate_for_products_and_delivery(): void
    {
        DB::table('productos')
            ->where('id', '=', 1)
            ->update([
                'precio_base' => 10.00,
                'moneda' => 'USD',
                'updated_at' => now(),
            ]);

        DB::table('tienda_carrito_items')
            ->where('id', '=', 1)
            ->update([
                'precio_unitario' => 700.00,
                'precio_unitario_base' => 10.00,
                'moneda_base' => 'USD',
                'precio_unitario_usd' => 10.00,
                'total' => 700.00,
                'total_usd' => 10.00,
                'updated_at' => now(),
            ]);

        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
            'payment_status' => 'pendiente',
        ]);

        $this->assertTrue($confirmed['ok']);

        DB::table('tasas_cambio')->insert([
            'moneda_origen' => 'USD',
            'moneda_destino' => 'VES',
            'valor' => 80.000000,
            'fecha' => now()->addDay()->toDateString(),
            'created_at' => now()->addDay(),
            'updated_at' => now()->addDay(),
        ]);

        $freshCartService = new TiendaOnlineCartService();

        $rows = $freshCartService->listPosCarts(1);
        $this->assertCount(1, $rows);
        $this->assertSame('800.00', $rows[0]['productos_hoy_ves']);
        $this->assertSame('10.00', $rows[0]['productos_hoy_usd']);
        $this->assertSame('600.00', $rows[0]['delivery_hoy_ves']);
        $this->assertSame('7.50', $rows[0]['delivery_hoy_usd']);
        $this->assertSame('1400.00', $rows[0]['total_hoy_ves']);
        $this->assertSame('17.50', $rows[0]['total_hoy_usd']);

        $show = $freshCartService->showPosCart(1, 1);
        $this->assertTrue($show['ok']);
        $this->assertSame('800.00', $show['data']['cart']['items'][0]['precio_unitario_hoy_ves']);
        $this->assertSame('10.00', $show['data']['cart']['items'][0]['base_price']);
        $this->assertSame('USD', $show['data']['cart']['items'][0]['base_currency']);
        $this->assertSame('1400.00', $show['data']['cart']['total_hoy_ves']);
    }

    public function test_pos_cart_keeps_stored_usd_when_cross_rate_changes(): void
    {
        DB::table('productos')->insert([
            'id' => 2,
            'sku' => 'EUR-1',
            'nombre' => 'Producto EUR',
            'descripcion' => 'Producto en euros',
            'precio_base' => 10.00,
            'moneda' => 'EUR',
            'impuesto_id' => null,
            'categoria_id' => 1,
            'imagen' => null,
            'activo' => 1,
            'tipo_producto' => 'simple',
            'modo_composicion' => 'stock_propio',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tienda_carritos')
            ->where('id', '=', 1)
            ->update([
                'estado' => TiendaOnlineCartService::STATE_SAVED,
                'updated_at' => now(),
            ]);

        DB::table('tienda_carrito_items')
            ->where('id', '=', 1)
            ->update([
                'producto_id' => 2,
                'descripcion' => 'Producto EUR',
                'sku' => 'EUR-1',
                'precio_unitario' => 950.00,
                'precio_unitario_base' => 10.00,
                'moneda_base' => 'EUR',
                'precio_unitario_usd' => 12.00,
                'cantidad' => 1,
                'total' => 950.00,
                'total_usd' => 12.00,
                'updated_at' => now(),
            ]);

        DB::table('tasas_cambio')->insert([
            [
                'moneda_origen' => 'USD',
                'moneda_destino' => 'VES',
                'valor' => 80.000000,
                'fecha' => now()->addDay()->toDateString(),
                'created_at' => now()->addDay(),
                'updated_at' => now()->addDay(),
            ],
            [
                'moneda_origen' => 'EUR',
                'moneda_destino' => 'VES',
                'valor' => 100.000000,
                'fecha' => now()->addDay()->toDateString(),
                'created_at' => now()->addDay(),
                'updated_at' => now()->addDay(),
            ],
        ]);

        $freshCartService = new TiendaOnlineCartService();

        $rows = $freshCartService->listPosCarts(1);
        $this->assertCount(1, $rows);
        $this->assertSame('1000.00', $rows[0]['productos_hoy_ves']);
        $this->assertSame('12.00', $rows[0]['productos_hoy_usd']);
        $this->assertSame('1000.00', $rows[0]['total_hoy_ves']);
        $this->assertSame('12.00', $rows[0]['total_hoy_usd']);

        $show = $freshCartService->showPosCart(1, 1);
        $this->assertTrue($show['ok']);
        $this->assertSame('1000.00', $show['data']['cart']['items'][0]['precio_unitario_hoy_ves']);
        $this->assertSame('12.00', $show['data']['cart']['items'][0]['precio_unitario_hoy_usd']);
        $this->assertSame('12.00', $show['data']['cart']['items'][0]['total_hoy_usd']);
        $this->assertSame('1000.00', $show['data']['cart']['total_hoy_ves']);
        $this->assertSame('12.00', $show['data']['cart']['total_hoy_usd']);
    }

    public function test_reported_payment_cart_can_be_deleted_with_admin_override(): void
    {
        $this->seedDeliveryProfile();

        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
            'payment_status' => 'reportado',
            'tienda_cuenta_cobro_id' => 1,
            'referencia_last6' => '456789123456',
        ]);

        $this->assertTrue($confirmed['ok']);
        $orderId = (int) ($confirmed['data']['order']['id'] ?? 0);

        $assigned = $this->orderService->assignOrderToProfile(1, $orderId, 1, 99);
        $this->assertTrue($assigned['ok']);

        $delete = $this->cartService->deleteCartFromPos(1, 1, true);
        $this->assertTrue($delete['ok']);
        $this->assertSame(200, $delete['status']);

        $this->assertDatabaseMissing('tienda_carritos', [
            'id' => 1,
        ]);
        $this->assertDatabaseMissing('tienda_carrito_items', [
            'carrito_id' => 1,
        ]);
        $this->assertDatabaseMissing('tienda_pedidos', [
            'id' => $orderId,
        ]);
        $this->assertDatabaseMissing('tienda_pedido_items', [
            'pedido_id' => $orderId,
        ]);

        $dashboard = $this->orderService->listDeliveryDashboard(1);
        $this->assertTrue($dashboard['ok']);
        $this->assertCount(0, $dashboard['data']['assigned_orders']);
    }

    public function test_delivery_can_collect_and_complete_counter_delivery_orders(): void
    {
        $this->seedDeliveryProfile();

        $confirmed = $this->orderService->confirm(1, $this->scopeToken(), [
            'tipo_entrega' => 'delivery',
            'cliente_documento' => 'V-12345678',
            'cliente_nombre' => 'Ali Guerrero',
            'cliente_telefono' => '04121234567',
            'delivery_referencia' => 'Torre Sur',
            'delivery_latitud' => '10.5001',
            'delivery_longitud' => '-66.9001',
            'delivery_payment_mode' => 'contra_entrega',
        ]);

        $this->assertTrue($confirmed['ok']);
        $orderId = (int) ($confirmed['data']['order']['id'] ?? 0);

        $assigned = $this->orderService->assignOrderToProfile(1, 1, 1, 99);
        $this->assertTrue($assigned['ok']);

        $take = $this->orderService->takeOrder($orderId, 1);
        $this->assertTrue($take['ok']);

        $collect = $this->orderService->collectAndCompleteDelivery($orderId, 1, [
            'payment' => [
                'method' => 'Efectivo',
                'reference' => '',
                'amount_ves' => 625.93,
                'note' => 'Cobrado al entregar.',
            ],
        ]);

        $this->assertTrue($collect['ok']);
        $this->assertSame(200, $collect['status']);
        $this->assertSame(TiendaOnlineOrderService::PAYMENT_STATUS_PAID_DELIVERY, $collect['data']['order']['payment_status']);
        $this->assertSame(TiendaOnlineOrderService::ORDER_STATE_FINISHED, $collect['data']['order']['estado']);
        $this->assertFalse($collect['data']['order']['can_collect_delivery_payment']);

        $orderRow = DB::table('tienda_pedidos')->where('id', '=', $orderId)->first();
        $this->assertNotNull($orderRow);
        $meta = json_decode((string) ($orderRow->meta_json ?? ''), true);

        $this->assertDatabaseHas('tienda_pedidos', [
            'id' => $orderId,
            'payment_status' => TiendaOnlineOrderService::PAYMENT_STATUS_PAID_DELIVERY,
            'estado' => TiendaOnlineOrderService::ORDER_STATE_FINISHED,
        ]);
        $this->assertSame('Efectivo', $meta['delivery_collection']['method'] ?? null);
        $this->assertSame('625.93', $meta['delivery_collection']['amount_ves'] ?? null);
    }

    public function test_delivery_dashboard_exposes_google_maps_navigation_for_customer_coordinates(): void
    {
        $this->seedDeliveryProfile();

        DB::table('tienda_pedidos')->insert([
            'id' => 1,
            'carrito_id' => 1,
            'sucursal_id' => 1,
            'cliente_id' => null,
            'public_token' => 'delivery-maps-token-1234567890abcd',
            'estado' => TiendaOnlineOrderService::ORDER_STATE_PENDING_TAKE,
            'tipo_entrega' => 'delivery',
            'payment_status' => TiendaOnlineOrderService::PAYMENT_STATUS_PENDING,
            'delivery_payment_mode' => 'contra_entrega',
            'tienda_cuenta_cobro_id' => null,
            'metodo_pago_id' => null,
            'banco_id' => null,
            'delivery_perfil_id' => null,
            'cliente_documento' => 'V-44556677',
            'cliente_nombre' => 'Cliente Delivery',
            'cliente_telefono' => '04125556677',
            'cliente_direccion' => 'Av. Los Proceres',
            'tipo_operacion' => null,
            'referencia_last6' => null,
            'subtotal_ves' => 100.00,
            'subtotal_usd' => 1.43,
            'delivery_costo_ves' => 210.37,
            'delivery_costo_usd' => 3.00,
            'total_ves' => 310.37,
            'total_usd' => 4.43,
            'delivery_latitud' => 10.50010000,
            'delivery_longitud' => -66.90010000,
            'delivery_referencia' => 'Torre Sur',
            'delivery_distancia_km' => 1.500,
            'delivery_eta_minutos' => 8,
            'pago_reportado_at' => null,
            'asignado_at' => null,
            'tomado_at' => null,
            'en_ruta_at' => null,
            'entregado_at' => null,
            'finalizado_at' => null,
            'meta_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dashboard = $this->orderService->listDeliveryDashboard(1);

        $this->assertTrue($dashboard['ok']);
        $this->assertSame(200, $dashboard['status']);
        $this->assertCount(1, $dashboard['data']['available_orders']);
        $this->assertSame('10.500100, -66.900100', $dashboard['data']['available_orders'][0]['delivery_coordinates_label']);
        $this->assertSame(
            'https://www.google.com/maps/dir/?api=1&destination=10.500100%2C-66.900100&travelmode=driving',
            $dashboard['data']['available_orders'][0]['delivery_google_maps_url']
        );
    }

    /**
     * @param  array<string, mixed>  $routeResponse
     */
    private function bindServices(array $routeResponse): void
    {
        $this->cartService = new TiendaOnlineCartService();
        $routingService = new class($routeResponse) extends TiendaOnlineRoutingService
        {
            /**
             * @param  array<string, mixed>  $response
             */
            public function __construct(private array $response)
            {
            }

            /**
             * @return array<string, mixed>
             */
            public function route(float $originLat, float $originLng, float $destLat, float $destLng): array
            {
                return $this->response;
            }
        };

        $this->orderService = new TiendaOnlineOrderService($this->cartService, $routingService);

        $this->app->instance(TiendaOnlineCartService::class, $this->cartService);
        $this->app->instance(TiendaOnlineOrderService::class, $this->orderService);
        $this->app->instance(TiendaOnlineRoutingService::class, $routingService);
    }

    private function seedDeliveryProfile(int $userId = 1, int $profileId = 1): void
    {
        DB::table('users')->insert([
            'id' => $userId,
            'username' => 'delivery.demo',
            'first_name' => 'Rider',
            'last_name' => 'Demo',
            'email' => 'delivery@example.test',
            'password' => bcrypt('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('delivery_perfiles')->insert([
            'id' => $profileId,
            'user_id' => $userId,
            'sucursal_id' => 1,
            'activo' => 1,
            'disponible' => 1,
            'vehiculo_tipo' => 'Moto',
            'vehiculo_descripcion' => 'Moto demo',
            'vehiculo_placa' => 'AA123BB',
            'vehiculo_foto_path' => null,
            'costo_km_operativo' => 1.25,
            'ultimo_ping_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function configureSqliteConnection(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bis-tienda-online-');
        if ($path === false) {
            $this->fail('No se pudo crear la base temporal para pruebas de tienda online.');
        }

        $this->sqlitePath = $path;

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'url' => null,
                'database' => $this->sqlitePath,
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->app['db']->setDefaultConnection('sqlite');
        DB::reconnect('sqlite');
    }

    private function createSchema(): void
    {
        Schema::create('tienda_online_configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->boolean('activa')->default(true);
            $table->unsignedSmallInteger('carrito_ttl_minutos')->default(25);
            $table->string('mensaje_caja', 255)->nullable();
            $table->string('url_publica_base', 255)->nullable();
            $table->json('qr_template_json')->nullable();
            $table->timestamps();
        });

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('codigo', 40);
            $table->string('nombre', 120);
            $table->string('direccion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('tienda_online_habilitada')->default(true);
            $table->string('tienda_online_slug', 120)->nullable();
            $table->decimal('tienda_latitud', 11, 8)->nullable();
            $table->decimal('tienda_longitud', 11, 8)->nullable();
            $table->string('tienda_whatsapp_url', 220)->nullable();
            $table->boolean('delivery_activo')->default(false);
            $table->decimal('delivery_tarifa_km_publica', 18, 2)->default(0);
            $table->string('delivery_dispatch_mode', 24)->default('manual');
            $table->timestamps();
        });

        Schema::create('producto_categorias', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('sku', 80)->nullable();
            $table->string('nombre', 180);
            $table->text('descripcion')->nullable();
            $table->decimal('precio_base', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->unsignedBigInteger('impuesto_id')->nullable();
            $table->unsignedBigInteger('categoria_id')->nullable();
            $table->string('imagen', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->string('tipo_producto', 24)->default('simple');
            $table->string('modo_composicion', 32)->default('stock_propio');
            $table->timestamps();
        });

        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6);
            $table->date('fecha')->nullable();
            $table->timestamps();
        });

        Schema::create('clientes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('rif', 40)->unique();
            $table->string('razon_social', 150);
            $table->string('tipo', 40)->nullable();
            $table->decimal('limite_credito', 18, 2)->default(0);
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->string('telefono', 40)->nullable();
            $table->string('direccion_fiscal', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tienda_carritos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('scope_token', 64)->unique();
            $table->string('estado', 24)->default(TiendaOnlineCartService::STATE_EDITING);
            $table->unsignedBigInteger('sucursal_origen_id');
            $table->unsignedBigInteger('equipo_origen_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->string('cliente_documento', 40)->nullable();
            $table->string('cliente_nombre', 180)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('lock_equipo_id')->nullable();
            $table->timestamp('lock_expires_at')->nullable();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });

        Schema::create('tienda_carrito_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('carrito_id');
            $table->unsignedBigInteger('producto_id');
            $table->string('descripcion', 255);
            $table->string('sku', 80)->nullable();
            $table->decimal('precio_unitario', 18, 4)->default(0);
            $table->decimal('precio_unitario_base', 18, 4)->default(0);
            $table->string('moneda_base', 10)->default('VES');
            $table->decimal('precio_unitario_usd', 18, 4)->default(0);
            $table->decimal('impuesto_pct', 8, 4)->default(0);
            $table->decimal('cantidad', 18, 4)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('total_usd', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('metodos_pago', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('nombre', 120);
            $table->timestamps();
        });

        Schema::create('bancos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('nombre', 120);
            $table->string('codigo', 40)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tienda_cuentas_cobro', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('sucursal_id');
            $table->unsignedBigInteger('metodo_pago_id');
            $table->unsignedBigInteger('banco_id')->nullable();
            $table->string('alias', 120);
            $table->string('titular', 160)->nullable();
            $table->string('numero_cuenta', 80)->nullable();
            $table->string('identificador', 80)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('email', 180)->nullable();
            $table->text('instrucciones')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('username', 80)->unique();
            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->string('email', 180)->nullable();
            $table->string('password');
            $table->timestamps();
        });

        Schema::create('delivery_perfiles', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('sucursal_id');
            $table->boolean('activo')->default(true);
            $table->boolean('disponible')->default(true);
            $table->string('vehiculo_tipo', 60);
            $table->string('vehiculo_descripcion', 180)->nullable();
            $table->string('vehiculo_placa', 30)->nullable();
            $table->string('vehiculo_foto_path', 255)->nullable();
            $table->decimal('costo_km_operativo', 18, 2)->default(0);
            $table->timestamp('ultimo_ping_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tienda_pedidos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('carrito_id');
            $table->unsignedBigInteger('sucursal_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->string('public_token', 64)->unique();
            $table->string('estado', 32)->default('pendiente_caja');
            $table->string('tipo_entrega', 24)->default('retiro');
            $table->string('payment_status', 32)->default('pendiente');
            $table->string('delivery_payment_mode', 32)->nullable();
            $table->unsignedBigInteger('tienda_cuenta_cobro_id')->nullable();
            $table->unsignedBigInteger('metodo_pago_id')->nullable();
            $table->unsignedBigInteger('banco_id')->nullable();
            $table->unsignedBigInteger('delivery_perfil_id')->nullable();
            $table->string('cliente_documento', 40);
            $table->string('cliente_nombre', 180);
            $table->string('cliente_telefono', 40)->nullable();
            $table->string('cliente_direccion', 255)->nullable();
            $table->string('tipo_operacion', 40)->nullable();
            $table->string('referencia_last6', 40)->nullable();
            $table->decimal('subtotal_ves', 18, 2)->default(0);
            $table->decimal('subtotal_usd', 18, 2)->default(0);
            $table->decimal('delivery_costo_ves', 18, 2)->default(0);
            $table->decimal('delivery_costo_usd', 18, 2)->default(0);
            $table->decimal('total_ves', 18, 2)->default(0);
            $table->decimal('total_usd', 18, 2)->default(0);
            $table->decimal('delivery_latitud', 11, 8)->nullable();
            $table->decimal('delivery_longitud', 11, 8)->nullable();
            $table->string('delivery_referencia', 255)->nullable();
            $table->decimal('delivery_distancia_km', 12, 3)->nullable();
            $table->unsignedInteger('delivery_eta_minutos')->nullable();
            $table->timestamp('pago_reportado_at')->nullable();
            $table->timestamp('asignado_at')->nullable();
            $table->timestamp('tomado_at')->nullable();
            $table->timestamp('en_ruta_at')->nullable();
            $table->timestamp('entregado_at')->nullable();
            $table->timestamp('finalizado_at')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });

        Schema::create('tienda_pedido_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('pedido_id');
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->string('descripcion', 255);
            $table->string('sku', 80)->nullable();
            $table->decimal('precio_unitario_ves', 18, 4)->default(0);
            $table->decimal('precio_unitario_usd', 18, 4)->default(0);
            $table->decimal('cantidad', 18, 4)->default(0);
            $table->decimal('total_ves', 18, 2)->default(0);
            $table->decimal('total_usd', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    private function seedBaseData(): void
    {
        DB::table('tienda_online_configuraciones')->insert([
            'codigo' => TiendaOnlineCartService::CONFIG_CODE,
            'activa' => 1,
            'carrito_ttl_minutos' => 25,
            'mensaje_caja' => 'Pase por caja.',
            'url_publica_base' => 'https://tienda.test',
            'qr_template_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sucursales')->insert([
            'id' => 1,
            'codigo' => 'PRINC',
            'nombre' => 'Sucursal Principal',
            'direccion' => 'Av. Principal',
            'activo' => 1,
            'tienda_online_habilitada' => 1,
            'tienda_online_slug' => 'principal',
            'tienda_latitud' => 10.50000000,
            'tienda_longitud' => -66.90000000,
            'tienda_whatsapp_url' => 'https://wa.me/584120000000',
            'delivery_activo' => 1,
            'delivery_tarifa_km_publica' => 2.00,
            'delivery_dispatch_mode' => 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('producto_categorias')->insert([
            'id' => 1,
            'nombre' => 'General',
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('productos')->insert([
            'id' => 1,
            'sku' => 'SKU-1',
            'nombre' => 'Producto Demo',
            'descripcion' => 'Producto de prueba',
            'precio_base' => 100.00,
            'moneda' => 'VES',
            'impuesto_id' => null,
            'categoria_id' => 1,
            'imagen' => null,
            'activo' => 1,
            'tipo_producto' => 'simple',
            'modo_composicion' => 'stock_propio',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tasas_cambio')->insert([
            'moneda_origen' => 'USD',
            'moneda_destino' => 'VES',
            'valor' => 70.123456,
            'fecha' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tienda_carritos')->insert([
            'id' => 1,
            'scope_token' => $this->scopeToken(),
            'estado' => TiendaOnlineCartService::STATE_EDITING,
            'sucursal_origen_id' => 1,
            'equipo_origen_id' => null,
            'cliente_id' => null,
            'cliente_documento' => null,
            'cliente_nombre' => null,
            'expires_at' => now()->addMinutes(30),
            'lock_equipo_id' => null,
            'lock_expires_at' => null,
            'venta_id' => null,
            'meta_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tienda_carrito_items')->insert([
            'id' => 1,
            'carrito_id' => 1,
            'producto_id' => 1,
            'descripcion' => 'Producto Demo',
            'sku' => 'SKU-1',
            'precio_unitario' => 100.00,
            'precio_unitario_base' => 100.00,
            'moneda_base' => 'VES',
            'precio_unitario_usd' => 1.43,
            'impuesto_pct' => 0,
            'cantidad' => 1,
            'total' => 100.00,
            'total_usd' => 1.43,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('metodos_pago')->insert([
            'id' => 1,
            'nombre' => 'Pago movil',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('bancos')->insert([
            'id' => 1,
            'nombre' => 'Banco Demo',
            'codigo' => '0102',
            'activo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tienda_cuentas_cobro')->insert([
            'id' => 1,
            'sucursal_id' => 1,
            'metodo_pago_id' => 1,
            'banco_id' => 1,
            'alias' => 'Pago movil principal',
            'titular' => 'Sucursal Principal',
            'numero_cuenta' => null,
            'identificador' => 'J-12345678-9',
            'telefono' => '04121234567',
            'email' => null,
            'instrucciones' => 'Realiza el pago y reporta la referencia.',
            'activo' => 1,
            'orden' => 1,
            'meta_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function dropKnownTables(): void
    {
        foreach ([
            'tienda_pedido_items',
            'tienda_pedidos',
            'delivery_perfiles',
            'users',
            'tienda_cuentas_cobro',
            'bancos',
            'metodos_pago',
            'tienda_carrito_items',
            'tienda_carritos',
            'clientes',
            'tasas_cambio',
            'productos',
            'producto_categorias',
            'sucursales',
            'tienda_online_configuraciones',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function scopeToken(): string
    {
        return 'scope-token-abcdefghijklmnop';
    }
}

