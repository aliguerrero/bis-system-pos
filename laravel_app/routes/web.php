<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\DeviceAccessStatusController;
use App\Http\Controllers\Auth\DeviceRegistrationController;
use App\Http\Controllers\Clientes\ClienteModuloController;
use App\Http\Controllers\Configuracion\AlmacenController;
use App\Http\Controllers\Configuracion\BiopagoConfiguracionController;
use App\Http\Controllers\Configuracion\CashCloseTicketController;
use App\Http\Controllers\Configuracion\CuentaFinancieraController;
use App\Http\Controllers\Configuracion\IgtfReglaController;
use App\Http\Controllers\Configuracion\ImpuestoController;
use App\Http\Controllers\Configuracion\ListaPrecioController;
use App\Http\Controllers\Configuracion\MasterCatalogController;
use App\Http\Controllers\Configuracion\MetodoPagoController;
use App\Http\Controllers\Configuracion\PosEquipoComercialController;
use App\Http\Controllers\Configuracion\ImpresoraPosController;
use App\Http\Controllers\Configuracion\ProductoCategoriaController;
use App\Http\Controllers\Configuracion\SerieCorrelativoController;
use App\Http\Controllers\Configuracion\SucursalController;
use App\Http\Controllers\Configuracion\TasaCambioController;
use App\Http\Controllers\Configuracion\TicketTermicoController;
use App\Http\Controllers\Configuracion\TiendaOnlineController;
use App\Http\Controllers\Configuracion\TiendaOnlineOperationsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inventario\ComponenteController;
use App\Http\Controllers\Inventario\EtiquetaController;
use App\Http\Controllers\Inventario\EquipoMonitorAgentController;
use App\Http\Controllers\Inventario\EquipoMonitorController;
use App\Http\Controllers\Inventario\InventarioHubController;
use App\Http\Controllers\Inventario\MovimientoController;
use App\Http\Controllers\Inventario\ProductoController;
use App\Http\Controllers\Inventario\ProveedorController;
use App\Http\Controllers\Inventario\LectorRemotoController;
use App\Http\Controllers\Inventario\StockController;
use App\Http\Controllers\Inventario\TransferenciaController;
use App\Http\Controllers\Reportes\ReporteFinanzasController;
use App\Http\Controllers\Reportes\ReporteInventarioController;
use App\Http\Controllers\Reportes\ReporteVentasController;
use App\Http\Controllers\Sistema\ModuloController;
use App\Http\Controllers\Sistema\SectionHubController;
use App\Http\Controllers\Seguridad\AuditoriaController;
use App\Http\Controllers\Seguridad\IntentoAccesoController;
use App\Http\Controllers\Seguridad\RolController;
use App\Http\Controllers\Seguridad\UsuarioController;
use App\Http\Controllers\Tienda\TiendaPublicController;
use App\Http\Controllers\Tienda\TiendaDeliveryController;
use App\Http\Controllers\Ventas\CarritoWebPosController;
use App\Http\Controllers\Ventas\CobrosPagosController;
use App\Http\Controllers\Ventas\DocumentosFiscalesController;
use App\Http\Controllers\Ventas\HistorialCierreZController;
use App\Http\Controllers\Ventas\IgtfMovimientoController;
use App\Http\Controllers\Ventas\NotasCreditoDebitoController;
use App\Http\Controllers\Ventas\PosAdminRequestController;
use App\Http\Controllers\Ventas\PosVisualTelemetryController;
use App\Http\Controllers\Ventas\VentaAdminController;
use App\Http\Controllers\Ventas\VentasHubController;
use App\Http\Controllers\Ventas\VentaPanelController;
use Illuminate\Support\Facades\Route;

Route::prefix('tienda')->group(function (): void {
    Route::get('/s/{slug}', [TiendaPublicController::class, 'storefront'])->name('tienda.public.storefront');
    Route::get('/api/s/{slug}/catalogo', [TiendaPublicController::class, 'catalog'])->name('tienda.public.api.catalog');
    Route::post('/api/s/{slug}/carrito/sync', [TiendaPublicController::class, 'sync'])->name('tienda.public.api.sync');
    Route::post('/api/s/{slug}/carrito/guardar', [TiendaPublicController::class, 'save'])->name('tienda.public.api.save');
    Route::get('/api/s/{slug}/carrito/estado', [TiendaPublicController::class, 'status'])->name('tienda.public.api.status');
    Route::get('/api/s/{slug}/clientes/consulta', [TiendaPublicController::class, 'customerLookup'])->name('tienda.public.api.customer.lookup');
    Route::post('/api/s/{slug}/checkout/cotizar', [TiendaPublicController::class, 'quoteCheckout'])->name('tienda.public.api.checkout.quote');
    Route::post('/api/s/{slug}/checkout/confirmar', [TiendaPublicController::class, 'confirmCheckout'])->name('tienda.public.api.checkout.confirm');
    Route::get('/api/s/{slug}/pedidos/consulta', [TiendaPublicController::class, 'orderLookup'])->name('tienda.public.api.order.lookup');
    Route::get('/api/s/{slug}/pedidos/{token}', [TiendaPublicController::class, 'orderStatus'])->name('tienda.public.api.order.status');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/registro-equipo', [DeviceRegistrationController::class, 'create'])->name('device.register');
    Route::post('/registro-equipo', [DeviceRegistrationController::class, 'store'])->name('device.register.store');
    Route::get('/equipo/acceso/estado', [DeviceAccessStatusController::class, 'show'])->name('device.access.status');

    Route::middleware('role.access:admin,supervisor,cajero')->group(function (): void {
        Route::get('/inventario/lector-remoto', [LectorRemotoController::class, 'index'])
            ->name('inventario.lector-remoto.index');
    });
    
    Route::middleware('equipo.registrado')->group(function (): void {
        Route::middleware('role.access:admin,supervisor')->group(function (): void {
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('/dashboard/pos-admin-requests', [PosAdminRequestController::class, 'dashboardList'])
                ->name('dashboard.pos-admin-requests.index');
            Route::post('/dashboard/pos-admin-requests/{posAdminRequest}/approve', [PosAdminRequestController::class, 'approve'])
                ->whereNumber('posAdminRequest')
                ->name('dashboard.pos-admin-requests.approve');
            Route::post('/dashboard/pos-admin-requests/{posAdminRequest}/reject', [PosAdminRequestController::class, 'reject'])
                ->whereNumber('posAdminRequest')
                ->name('dashboard.pos-admin-requests.reject');
        });

        Route::middleware('role.access:admin,supervisor,cajero')->group(function (): void {
            Route::get('/ventas', [VentaPanelController::class, 'index'])->name('ventas.panel.index');
            Route::get('/ventas/hub', [VentasHubController::class, 'index'])->name('ventas.hub.index');
            Route::get('/ventas/administracion', [VentaAdminController::class, 'index'])->name('ventas.admin.index');
            Route::get('/ventas/administracion/borradores/lista', [VentaAdminController::class, 'draftList'])
                ->name('ventas.admin.drafts.list');
            Route::get('/ventas/administracion/borradores/{venta}', [VentaAdminController::class, 'draftShow'])
                ->whereNumber('venta')
                ->name('ventas.admin.drafts.show');
            Route::post('/ventas/administracion/borradores/{venta}/transferir', [VentaAdminController::class, 'transferDraft'])
                ->whereNumber('venta')
                ->name('ventas.admin.drafts.transfer');
            Route::post('/ventas/administracion/borradores/{venta}/secure-delete', [VentaAdminController::class, 'secureDeleteDraft'])
                ->whereNumber('venta')
                ->name('ventas.admin.drafts.secure-delete');
            Route::get('/ventas/lista', [VentaPanelController::class, 'list'])->name('ventas.panel.list');
            Route::get('/ventas/opciones', [VentaPanelController::class, 'options'])->name('ventas.panel.options');
            Route::get('/ventas/caja/estado', [VentaPanelController::class, 'cashStatus'])->name('ventas.panel.cash.status');
            Route::post('/ventas/caja/abrir', [VentaPanelController::class, 'openCash'])->name('ventas.panel.cash.open');
            Route::post('/ventas/caja/cerrar', [VentaPanelController::class, 'closeCash'])->name('ventas.panel.cash.close');
            Route::post('/ventas/admin-requests', [PosAdminRequestController::class, 'store'])
                ->name('ventas.panel.admin-requests.store');
            Route::get('/ventas/admin-requests/{posAdminRequest}', [PosAdminRequestController::class, 'show'])
                ->whereNumber('posAdminRequest')
                ->name('ventas.panel.admin-requests.show');
            Route::post('/ventas/admin-requests/{posAdminRequest}/cancel', [PosAdminRequestController::class, 'cancel'])
                ->whereNumber('posAdminRequest')
                ->name('ventas.panel.admin-requests.cancel');
            Route::get('/ventas/caja/{sesion}/ticket-cierre', [VentaPanelController::class, 'cashCloseBrowserPrint'])
                ->whereNumber('sesion')
                ->name('ventas.panel.cash.close.browser');
            Route::get('/ventas/caja/{sesion}/reporte', [VentaPanelController::class, 'cashCloseReport'])
                ->whereNumber('sesion')
                ->name('ventas.panel.cash.close.report');
            Route::post('/ventas/clientes', [VentaPanelController::class, 'storeCustomer'])->name('ventas.panel.customers.store');
            Route::put('/ventas/clientes/{cliente}', [VentaPanelController::class, 'updateCustomer'])
                ->whereNumber('cliente')
                ->name('ventas.panel.customers.update');
            Route::post('/ventas/productos/quick-store', [VentaPanelController::class, 'quickStoreProduct'])
                ->name('ventas.panel.quick-product.store');
            Route::post('/ventas/stock/quick-upsert', [VentaPanelController::class, 'quickUpsertStock'])
                ->name('ventas.panel.quick-stock.upsert');
            Route::post('/ventas/reservas/sync', [VentaPanelController::class, 'syncReservations'])->name('ventas.panel.reservas.sync');
            Route::get('/ventas/stock/live', [VentaPanelController::class, 'liveStock'])->name('ventas.panel.stock.live');
            Route::post('/ventas/equipo/monitor-frame', [PosVisualTelemetryController::class, 'storeFrame'])
                ->name('ventas.panel.monitor-frame');
            Route::get('/ventas/carritos-web/lista', [CarritoWebPosController::class, 'list'])->name('ventas.carritos-web.list');
            Route::get('/ventas/carritos-web/{carrito}', [CarritoWebPosController::class, 'show'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.show');
            Route::post('/ventas/carritos-web/{carrito}/abrir', [CarritoWebPosController::class, 'open'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.open');
            Route::put('/ventas/carritos-web/{carrito}/sync', [CarritoWebPosController::class, 'sync'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.sync');
            Route::post('/ventas/carritos-web/{carrito}/liberar', [CarritoWebPosController::class, 'release'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.release');
            Route::get('/ventas/carritos-web/{carrito}/delivery-opciones', [CarritoWebPosController::class, 'deliveryOptions'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.delivery-options');
            Route::post('/ventas/carritos-web/{carrito}/delivery-asignar', [CarritoWebPosController::class, 'assignDelivery'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.delivery-assign');
            Route::post('/ventas/carritos-web/{carrito}/secure-delete', [CarritoWebPosController::class, 'secureDelete'])
                ->whereNumber('carrito')
                ->name('ventas.carritos-web.secure-delete');
            Route::get('/ventas/creditos/lista', [VentaPanelController::class, 'creditList'])
                ->name('ventas.creditos.list');
            Route::get('/ventas/creditos/{credito}', [VentaPanelController::class, 'creditShow'])
                ->whereNumber('credito')
                ->name('ventas.creditos.show');
            Route::post('/ventas/creditos/{credito}/abrir', [VentaPanelController::class, 'creditOpen'])
                ->whereNumber('credito')
                ->name('ventas.creditos.open');
            Route::post('/ventas/creditos/{credito}/liberar', [VentaPanelController::class, 'creditRelease'])
                ->whereNumber('credito')
                ->name('ventas.creditos.release');
            Route::post('/ventas/creditos/{credito}/abonar', [VentaPanelController::class, 'creditPay'])
                ->whereNumber('credito')
                ->name('ventas.creditos.pay');
            Route::post('/ventas/creditos/{credito}/secure-cancel', [VentaAdminController::class, 'secureCancelCredit'])
                ->whereNumber('credito')
                ->name('ventas.creditos.secure-cancel');
            Route::post('/ventas/creditos/{credito}/secure-delete', [VentaAdminController::class, 'secureDeleteCredit'])
                ->whereNumber('credito')
                ->name('ventas.creditos.secure-delete');
            Route::post('/ventas/finalizar', [VentaPanelController::class, 'finalize'])->name('ventas.panel.finalize');
            Route::post('/ventas/{venta}/imprimir', [VentaPanelController::class, 'print'])
                ->whereNumber('venta')
                ->name('ventas.panel.print');
            Route::get('/ventas/{venta}/ticket-termico', [VentaPanelController::class, 'browserPrint'])
                ->whereNumber('venta')
                ->name('ventas.panel.print.browser');
            Route::post('/ventas/secure-exit', [VentaPanelController::class, 'secureExit'])->name('ventas.panel.secure-exit');
            Route::post('/ventas/{venta}/secure-delete', [VentaPanelController::class, 'secureDeleteDraft'])
                ->whereNumber('venta')
                ->name('ventas.panel.secure-delete');
            Route::post('/ventas/{venta}/transferir', [VentaPanelController::class, 'transferDraft'])
                ->whereNumber('venta')
                ->name('ventas.panel.transfer');
            Route::get('/ventas/{venta}', [VentaPanelController::class, 'show'])
                ->whereNumber('venta')
                ->name('ventas.panel.show');
            Route::post('/ventas', [VentaPanelController::class, 'store'])->name('ventas.panel.store');
            Route::put('/ventas/{venta}', [VentaPanelController::class, 'update'])
                ->whereNumber('venta')
                ->name('ventas.panel.update');
            Route::post('/ventas/{venta}/emitir', [VentaPanelController::class, 'emit'])
                ->whereNumber('venta')
                ->name('ventas.panel.emit');
            Route::post('/ventas/{venta}/unlock', [VentaPanelController::class, 'unlockDraft'])
                ->whereNumber('venta')
                ->name('ventas.panel.unlock');
            Route::delete('/ventas/{venta}', [VentaPanelController::class, 'destroy'])
                ->whereNumber('venta')
                ->name('ventas.panel.destroy');
            Route::get('/ventas/documentos', [DocumentosFiscalesController::class, 'index'])
                ->name('ventas.documentos.index');
            Route::get('/ventas/pagos', [CobrosPagosController::class, 'index'])
                ->name('ventas.pagos.index');
            Route::get('/ventas/pagos/opciones', [CobrosPagosController::class, 'options'])
                ->name('ventas.pagos.options');
            Route::get('/ventas/pagos/lista', [CobrosPagosController::class, 'list'])
                ->name('ventas.pagos.list');
            Route::get('/ventas/pagos/detalle/{tab}/{id}', [CobrosPagosController::class, 'detail'])
                ->where('tab', 'pagos|abonos')
                ->whereNumber('id')
                ->name('ventas.pagos.detail');
            Route::get('/ventas/pagos/export.csv', [CobrosPagosController::class, 'exportCsv'])
                ->name('ventas.pagos.export');
            Route::get('/ventas/cierre-z', [HistorialCierreZController::class, 'index'])
                ->name('ventas.cierre-z.index');
            Route::get('/ventas/cierre-z/opciones', [HistorialCierreZController::class, 'options'])
                ->name('ventas.cierre-z.options');
            Route::get('/ventas/cierre-z/lista', [HistorialCierreZController::class, 'list'])
                ->name('ventas.cierre-z.list');
            Route::get('/ventas/cierre-z/export.csv', [HistorialCierreZController::class, 'exportCsv'])
                ->name('ventas.cierre-z.export');
            Route::get('/ventas/cierre-z/{sesion}', [HistorialCierreZController::class, 'show'])
                ->whereNumber('sesion')
                ->name('ventas.cierre-z.show');
            Route::post('/ventas/cierre-z/{sesion}/reimprimir', [HistorialCierreZController::class, 'reprint'])
                ->whereNumber('sesion')
                ->name('ventas.cierre-z.reprint');
            Route::get('/ventas/cierre-z/{sesion}/ticket', [HistorialCierreZController::class, 'ticket'])
                ->whereNumber('sesion')
                ->name('ventas.cierre-z.ticket');
            Route::get('/ventas/cierre-z/{sesion}/reporte', [HistorialCierreZController::class, 'report'])
                ->whereNumber('sesion')
                ->name('ventas.cierre-z.report');
            Route::get('/ventas/notas', [NotasCreditoDebitoController::class, 'index'])
                ->name('ventas.notas.index');
            Route::post('/ventas/notas', [NotasCreditoDebitoController::class, 'store'])
                ->name('ventas.notas.store');
            Route::post('/ventas/notas/{nota}/anular', [NotasCreditoDebitoController::class, 'cancel'])
                ->whereNumber('nota')
                ->name('ventas.notas.cancel');
            Route::get('/ventas/igtf', [IgtfMovimientoController::class, 'index'])
                ->name('ventas.igtf.index');
        });

        Route::middleware('role.access:admin,supervisor')->group(function (): void {
            Route::redirect('/proveedores', '/inventario?tab=proveedores')->name('proveedores.index');

    Route::get('/servicios', [ModuloController::class, 'index'])
        ->defaults('modulo', 'servicios-panel')
        ->name('servicios.index');

    Route::get('/clientes/hub', function (\Illuminate\Http\Request $request) {
        return redirect()->route('clientes.maestro.index', $request->query());
    })->name('clientes.hub.index');
    Route::get('/seguridad/hub', [SectionHubController::class, 'seguridad'])->name('seguridad.hub.index');
    Route::get('/reportes/hub', [SectionHubController::class, 'reportes'])->name('reportes.hub.index');
    Route::get('/tienda/hub', [SectionHubController::class, 'tienda'])->name('tienda.hub.index');
    Route::get('/configuracion/hub', [SectionHubController::class, 'configuracion'])->name('config.hub.index');

    Route::get('/seguridad/usuarios', [UsuarioController::class, 'index'])
        ->name('seguridad.usuarios.index');
    Route::get('/seguridad/usuarios/lista', [UsuarioController::class, 'list'])
        ->name('seguridad.usuarios.list');
    Route::get('/seguridad/usuarios/opciones', [UsuarioController::class, 'options'])
        ->name('seguridad.usuarios.options');
    Route::post('/seguridad/usuarios', [UsuarioController::class, 'store'])
        ->name('seguridad.usuarios.store');
    Route::get('/seguridad/usuarios/{usuario}', [UsuarioController::class, 'show'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.show');
    Route::put('/seguridad/usuarios/{usuario}', [UsuarioController::class, 'update'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.update');
    Route::post('/seguridad/usuarios/{usuario}/activar', [UsuarioController::class, 'activate'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.activate');
    Route::post('/seguridad/usuarios/{usuario}/desactivar', [UsuarioController::class, 'deactivate'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.deactivate');
    Route::post('/seguridad/usuarios/{usuario}/bloquear', [UsuarioController::class, 'lock'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.lock');
    Route::post('/seguridad/usuarios/{usuario}/desbloquear', [UsuarioController::class, 'unlock'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.unlock');
    Route::delete('/seguridad/usuarios/{usuario}', [UsuarioController::class, 'destroy'])
        ->whereNumber('usuario')
        ->name('seguridad.usuarios.destroy');
    Route::get('/seguridad/roles', [RolController::class, 'index'])
        ->name('seguridad.roles.index');
    Route::get('/seguridad/roles/lista', [RolController::class, 'list'])
        ->name('seguridad.roles.list');
    Route::get('/seguridad/roles/exportar', [RolController::class, 'export'])
        ->name('seguridad.roles.export');
    Route::get('/seguridad/roles/{rol}', [RolController::class, 'show'])
        ->whereNumber('rol')
        ->name('seguridad.roles.show');
    Route::get('/seguridad/auditoria', [AuditoriaController::class, 'index'])
        ->name('seguridad.auditoria.index');
    Route::get('/seguridad/auditoria/opciones', [AuditoriaController::class, 'options'])
        ->name('seguridad.auditoria.options');
    Route::get('/seguridad/auditoria/lista', [AuditoriaController::class, 'list'])
        ->name('seguridad.auditoria.list');
    Route::get('/seguridad/auditoria/exportar', [AuditoriaController::class, 'export'])
        ->name('seguridad.auditoria.export');
    Route::get('/seguridad/auditoria/{evento}', [AuditoriaController::class, 'show'])
        ->whereNumber('evento')
        ->name('seguridad.auditoria.show');
    Route::get('/seguridad/intentos-acceso', [IntentoAccesoController::class, 'index'])
        ->name('seguridad.throttle.index');
    Route::get('/seguridad/intentos-acceso/lista', [IntentoAccesoController::class, 'list'])
        ->name('seguridad.throttle.list');
    Route::get('/seguridad/intentos-acceso/opciones', [IntentoAccesoController::class, 'options'])
        ->name('seguridad.throttle.options');
    Route::get('/seguridad/intentos-acceso/exportar', [IntentoAccesoController::class, 'export'])
        ->name('seguridad.throttle.export');
    Route::get('/seguridad/intentos-acceso/{intento}', [IntentoAccesoController::class, 'show'])
        ->whereNumber('intento')
        ->name('seguridad.throttle.show');

    Route::get('/reportes/ventas', [ReporteVentasController::class, 'index'])
        ->name('reportes.ventas.index');
    Route::get('/reportes/ventas/opciones', [ReporteVentasController::class, 'options'])
        ->name('reportes.ventas.options');
    Route::get('/reportes/ventas/dashboard', [ReporteVentasController::class, 'dashboard'])
        ->name('reportes.ventas.dashboard');
    Route::get('/reportes/ventas/lista', [ReporteVentasController::class, 'list'])
        ->name('reportes.ventas.list');
    Route::get('/reportes/ventas/preview', [ReporteVentasController::class, 'preview'])
        ->name('reportes.ventas.preview');
    Route::post('/reportes/ventas/pdf', [ReporteVentasController::class, 'pdf'])
        ->name('reportes.ventas.pdf');
    Route::get('/reportes/inventario', [ReporteInventarioController::class, 'index'])
        ->name('reportes.inventario.index');
    Route::get('/reportes/inventario/opciones', [ReporteInventarioController::class, 'options'])
        ->name('reportes.inventario.options');
    Route::get('/reportes/inventario/dashboard', [ReporteInventarioController::class, 'dashboard'])
        ->name('reportes.inventario.dashboard');
    Route::get('/reportes/inventario/lista', [ReporteInventarioController::class, 'list'])
        ->name('reportes.inventario.list');
    Route::get('/reportes/inventario/preview', [ReporteInventarioController::class, 'preview'])
        ->name('reportes.inventario.preview');
    Route::post('/reportes/inventario/pdf', [ReporteInventarioController::class, 'pdf'])
        ->name('reportes.inventario.pdf');
    Route::get('/reportes/finanzas', [ReporteFinanzasController::class, 'index'])
        ->name('reportes.finanzas.index');
    Route::get('/reportes/finanzas/opciones', [ReporteFinanzasController::class, 'options'])
        ->name('reportes.finanzas.options');
    Route::get('/reportes/finanzas/dashboard', [ReporteFinanzasController::class, 'dashboard'])
        ->name('reportes.finanzas.dashboard');
    Route::get('/reportes/finanzas/lista', [ReporteFinanzasController::class, 'list'])
        ->name('reportes.finanzas.list');
    Route::get('/reportes/finanzas/preview', [ReporteFinanzasController::class, 'preview'])
        ->name('reportes.finanzas.preview');
    Route::post('/reportes/finanzas/pdf', [ReporteFinanzasController::class, 'pdf'])
        ->name('reportes.finanzas.pdf');

    Route::get('/inventario', [InventarioHubController::class, 'index'])->name('inventario.index');
    Route::get('/inventario/tab-content/{tab}', [InventarioHubController::class, 'tabContent'])
        ->name('inventario.index.tab-content');

    Route::get('/productos', function (\Illuminate\Http\Request $request) {
        return redirect()->route('inventario.index', array_merge($request->query(), ['tab' => 'productos']));
    })->name('productos.index');

    Route::get('/inventario/proveedores', function (\Illuminate\Http\Request $request) {
        return redirect()->route('inventario.index', array_merge($request->query(), ['tab' => 'proveedores']));
    })->name('inventario.proveedores.index');

    Route::get('/inventario/componentes', function (\Illuminate\Http\Request $request) {
        return redirect()->route('inventario.index', array_merge($request->query(), ['tab' => 'componentes']));
    })->name('inventario.componentes.index');

    Route::get('/inventario/stock', function (\Illuminate\Http\Request $request) {
        return redirect()->route('inventario.index', array_merge($request->query(), ['tab' => 'stock']));
    })->name('inventario.stock.index');

    Route::get('/inventario/movimientos', function (\Illuminate\Http\Request $request) {
        return redirect()->route('inventario.index', array_merge($request->query(), ['tab' => 'movimientos']));
    })->name('inventario.movimientos.index');

    Route::get('/inventario/transferencias', function (\Illuminate\Http\Request $request) {
        return redirect()->route('inventario.index', array_merge($request->query(), ['tab' => 'transferencias']));
    })->name('inventario.transferencias.index');

    Route::get('/inventario/etiquetas/config', [EtiquetaController::class, 'getConfig'])
        ->name('inventario.etiquetas.config.get');
    Route::put('/inventario/etiquetas/config', [EtiquetaController::class, 'saveConfig'])
        ->name('inventario.etiquetas.config.save');
    Route::post('/inventario/etiquetas/preview', [EtiquetaController::class, 'preview'])
        ->name('inventario.etiquetas.preview');
    Route::get('/inventario/etiquetas/productos', [EtiquetaController::class, 'products'])
        ->name('inventario.etiquetas.products');
    Route::get('/inventario/etiquetas/printer-status', [EtiquetaController::class, 'printerStatus'])
        ->name('inventario.etiquetas.status');
    Route::post('/inventario/etiquetas/print', [EtiquetaController::class, 'print'])
        ->name('inventario.etiquetas.print');
    Route::post('/inventario/etiquetas/pdf', [EtiquetaController::class, 'pdf'])
        ->name('inventario.etiquetas.pdf');

    Route::get('/productos/lista', [ProductoController::class, 'list'])->name('productos.list');
    Route::get('/productos/opciones', [ProductoController::class, 'options'])->name('productos.options');
    Route::get('/productos/{producto}', [ProductoController::class, 'show'])->name('productos.show');
    Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::post('/productos/{producto}/deactivate', [ProductoController::class, 'deactivate'])->name('productos.deactivate');
    Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');

    Route::get('/inventario/componentes/lista', [ComponenteController::class, 'list'])
        ->name('inventario.componentes.list');
    Route::get('/inventario/componentes/opciones', [ComponenteController::class, 'options'])
        ->name('inventario.componentes.options');
    Route::post('/inventario/componentes', [ComponenteController::class, 'store'])
        ->name('inventario.componentes.store');
    Route::put('/inventario/componentes/{componente}', [ComponenteController::class, 'update'])
        ->name('inventario.componentes.update');
    Route::delete('/inventario/componentes/{componente}', [ComponenteController::class, 'destroy'])
        ->name('inventario.componentes.destroy');
    Route::get('/inventario/stock/lista', [StockController::class, 'list'])
        ->name('inventario.stock.list');
    Route::get('/inventario/stock/opciones', [StockController::class, 'options'])
        ->name('inventario.stock.options');
    Route::post('/inventario/stock', [StockController::class, 'store'])
        ->name('inventario.stock.store');
    Route::put('/inventario/stock/{almacen}/{producto}', [StockController::class, 'update'])
        ->whereNumber('almacen')
        ->whereNumber('producto')
        ->name('inventario.stock.update');
    Route::delete('/inventario/stock/{almacen}/{producto}', [StockController::class, 'destroy'])
        ->whereNumber('almacen')
        ->whereNumber('producto')
        ->name('inventario.stock.destroy');
    Route::get('/inventario/movimientos/lista', [MovimientoController::class, 'list'])
        ->name('inventario.movimientos.list');
    Route::get('/inventario/movimientos/opciones', [MovimientoController::class, 'options'])
        ->name('inventario.movimientos.options');
    Route::post('/inventario/movimientos', [MovimientoController::class, 'store'])
        ->name('inventario.movimientos.store');
    Route::put('/inventario/movimientos/{movimiento}', [MovimientoController::class, 'update'])
        ->whereNumber('movimiento')
        ->name('inventario.movimientos.update');
    Route::delete('/inventario/movimientos/{movimiento}', [MovimientoController::class, 'destroy'])
        ->whereNumber('movimiento')
        ->name('inventario.movimientos.destroy');
    Route::get('/inventario/transferencias/lista', [TransferenciaController::class, 'list'])
        ->name('inventario.transferencias.list');
    Route::get('/inventario/transferencias/opciones', [TransferenciaController::class, 'options'])
        ->name('inventario.transferencias.options');
    Route::post('/inventario/transferencias', [TransferenciaController::class, 'store'])
        ->name('inventario.transferencias.store');
    Route::put('/inventario/transferencias/{transferencia}', [TransferenciaController::class, 'update'])
        ->whereNumber('transferencia')
        ->name('inventario.transferencias.update');
    Route::delete('/inventario/transferencias/{transferencia}', [TransferenciaController::class, 'destroy'])
        ->whereNumber('transferencia')
        ->name('inventario.transferencias.destroy');
    Route::get('/inventario/proveedores/lista', [ProveedorController::class, 'list'])
        ->name('inventario.proveedores.list');
    Route::get('/inventario/proveedores/opciones', [ProveedorController::class, 'options'])
        ->name('inventario.proveedores.options');
    Route::get('/inventario/proveedores/{proveedor}/productos', [ProveedorController::class, 'products'])
        ->whereNumber('proveedor')
        ->name('inventario.proveedores.products');
    Route::post('/inventario/proveedores', [ProveedorController::class, 'store'])
        ->name('inventario.proveedores.store');
    Route::put('/inventario/proveedores/{proveedor}', [ProveedorController::class, 'update'])
        ->whereNumber('proveedor')
        ->name('inventario.proveedores.update');
    Route::post('/inventario/proveedores/{proveedor}/desactivar', [ProveedorController::class, 'deactivate'])
        ->whereNumber('proveedor')
        ->name('inventario.proveedores.deactivate');
    Route::delete('/inventario/proveedores/{proveedor}', [ProveedorController::class, 'destroy'])
        ->whereNumber('proveedor')
        ->name('inventario.proveedores.destroy');
    Route::get('/inventario/equipos-monitor', [EquipoMonitorController::class, 'index'])
        ->name('inventario.equipos-monitor.index');
    Route::get('/inventario/equipos-monitor/lista', [EquipoMonitorController::class, 'list'])
        ->name('inventario.equipos-monitor.list');
    Route::get('/inventario/equipos-monitor/agente', [EquipoMonitorAgentController::class, 'index'])
        ->name('inventario.equipos-monitor.agent');
    Route::get('/inventario/equipos-monitor/agente/sesiones', [EquipoMonitorAgentController::class, 'pending'])
        ->name('inventario.equipos-monitor.agent.sessions');
    Route::post('/inventario/equipos-monitor/agente/sesiones/{session}/offer', [EquipoMonitorAgentController::class, 'offer'])
        ->name('inventario.equipos-monitor.agent.offer');
    Route::post('/inventario/equipos-monitor/agente/sesiones/{session}/host-candidate', [EquipoMonitorAgentController::class, 'hostCandidate'])
        ->name('inventario.equipos-monitor.agent.host-candidate');
    Route::post('/inventario/equipos-monitor/agente/sesiones/{session}/close', [EquipoMonitorAgentController::class, 'close'])
        ->name('inventario.equipos-monitor.agent.close');
    Route::get('/inventario/equipos-monitor/{equipo}', [EquipoMonitorController::class, 'show'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.show');
    Route::get('/inventario/equipos-monitor/{equipo}/pantalla', [EquipoMonitorController::class, 'frame'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.frame');
    Route::post('/inventario/equipos-monitor/{equipo}/stream', [EquipoMonitorController::class, 'createStream'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.stream.create');
    Route::get('/inventario/equipos-monitor/{equipo}/stream/{session}', [EquipoMonitorController::class, 'showStream'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.stream.show');
    Route::post('/inventario/equipos-monitor/{equipo}/stream/{session}/answer', [EquipoMonitorController::class, 'answerStream'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.stream.answer');
    Route::post('/inventario/equipos-monitor/{equipo}/stream/{session}/viewer-candidate', [EquipoMonitorController::class, 'viewerCandidate'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.stream.viewer-candidate');
    Route::post('/inventario/equipos-monitor/{equipo}/stream/{session}/close', [EquipoMonitorController::class, 'closeStream'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.stream.close');
    Route::patch('/inventario/equipos-monitor/{equipo}/nombre', [EquipoMonitorController::class, 'updateName'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.rename');
    Route::post('/inventario/equipos-monitor/{equipo}/bloquear', [EquipoMonitorController::class, 'block'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.block');
    Route::post('/inventario/equipos-monitor/{equipo}/desbloquear', [EquipoMonitorController::class, 'unblock'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.unblock');
    Route::delete('/inventario/equipos-monitor/{equipo}', [EquipoMonitorController::class, 'destroy'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.destroy');
    Route::post('/inventario/equipos-monitor/{equipo}/terminal', [EquipoMonitorController::class, 'terminal'])
        ->whereNumber('equipo')
        ->name('inventario.equipos-monitor.terminal');
    Route::get('/clientes/opciones', [ClienteModuloController::class, 'options'])
        ->name('clientes.options');
    Route::get('/clientes/lista', [ClienteModuloController::class, 'list'])
        ->name('clientes.list');
    Route::get('/clientes/ventas/{venta}/ticket-termico', [ClienteModuloController::class, 'saleBrowserPrint'])
        ->whereNumber('venta')
        ->name('clientes.sales.print');
    Route::post('/clientes/ventas/{venta}/imprimir', [ClienteModuloController::class, 'salePrint'])
        ->whereNumber('venta')
        ->name('clientes.sales.dispatch');
    Route::post('/clientes', [ClienteModuloController::class, 'store'])
        ->name('clientes.store');
    Route::get('/clientes', [ClienteModuloController::class, 'index'])
        ->name('clientes.maestro.index');
    Route::get('/clientes/ventas', function (\Illuminate\Http\Request $request) {
        return redirect()->route('clientes.maestro.index', array_merge($request->query(), ['focus' => 'compras']));
    })->name('clientes.ventas.index');
    Route::get('/clientes/pagos', function (\Illuminate\Http\Request $request) {
        return redirect()->route('clientes.maestro.index', array_merge($request->query(), ['focus' => 'pagos']));
    })->name('clientes.pagos.index');
    Route::get('/clientes/documentos-fiscales', function (\Illuminate\Http\Request $request) {
        return redirect()->route('clientes.maestro.index', array_merge($request->query(), ['focus' => 'compras']));
    })->name('clientes.documentos.index');
    Route::get('/clientes/notas', function (\Illuminate\Http\Request $request) {
        return redirect()->route('clientes.maestro.index', array_merge($request->query(), ['focus' => 'compras']));
    })->name('clientes.notas.index');
    Route::get('/clientes/{cliente}', [ClienteModuloController::class, 'show'])
        ->whereNumber('cliente')
        ->name('clientes.show');
    Route::put('/clientes/{cliente}', [ClienteModuloController::class, 'update'])
        ->whereNumber('cliente')
        ->name('clientes.update');
    Route::post('/clientes/{cliente}/estado', [ClienteModuloController::class, 'toggleState'])
        ->whereNumber('cliente')
        ->name('clientes.state');
    Route::get('/clientes/{cliente}/compras', [ClienteModuloController::class, 'sales'])
        ->whereNumber('cliente')
        ->name('clientes.sales');
    Route::get('/clientes/{cliente}/creditos', [ClienteModuloController::class, 'credits'])
        ->whereNumber('cliente')
        ->name('clientes.credits');
    Route::get('/clientes/{cliente}/pagos', [ClienteModuloController::class, 'payments'])
        ->whereNumber('cliente')
        ->name('clientes.payments');
    Route::get('/clientes/{cliente}/compras/{venta}', [ClienteModuloController::class, 'saleShow'])
        ->whereNumber('cliente')
        ->whereNumber('venta')
        ->name('clientes.sales.show');
    Route::get('/clientes/{cliente}/creditos/{credito}', [ClienteModuloController::class, 'creditShow'])
        ->whereNumber('cliente')
        ->whereNumber('credito')
        ->name('clientes.credits.show');

    Route::get('/configuracion/sucursales', [SucursalController::class, 'index'])->name('config.sucursales.index');
    Route::get('/configuracion/sucursales/lista', [SucursalController::class, 'list'])->name('config.sucursales.list');
    Route::post('/configuracion/sucursales', [SucursalController::class, 'store'])->name('config.sucursales.store');
    Route::put('/configuracion/sucursales/{sucursal}', [SucursalController::class, 'update'])->name('config.sucursales.update');
    Route::delete('/configuracion/sucursales/{sucursal}', [SucursalController::class, 'destroy'])->name('config.sucursales.destroy');

    Route::get('/configuracion/almacenes/lista', [AlmacenController::class, 'list'])->name('config.almacenes.list');
    Route::get('/configuracion/almacenes/sucursales', [AlmacenController::class, 'branches'])->name('config.almacenes.sucursales');
    Route::post('/configuracion/almacenes', [AlmacenController::class, 'store'])->name('config.almacenes.store');
    Route::put('/configuracion/almacenes/{almacen}', [AlmacenController::class, 'update'])->name('config.almacenes.update');
    Route::delete('/configuracion/almacenes/{almacen}', [AlmacenController::class, 'destroy'])->name('config.almacenes.destroy');

    Route::get('/configuracion/impuestos/lista', [ImpuestoController::class, 'list'])->name('config.impuestos.list');
    Route::post('/configuracion/impuestos', [ImpuestoController::class, 'store'])->name('config.impuestos.store');
    Route::put('/configuracion/impuestos/{impuesto}', [ImpuestoController::class, 'update'])->name('config.impuestos.update');
    Route::delete('/configuracion/impuestos/{impuesto}', [ImpuestoController::class, 'destroy'])->name('config.impuestos.destroy');

    Route::get('/configuracion/igtf-reglas/lista', [IgtfReglaController::class, 'list'])->name('config.igtf.list');
    Route::post('/configuracion/igtf-reglas', [IgtfReglaController::class, 'store'])->name('config.igtf.store');
    Route::put('/configuracion/igtf-reglas/{igtfRegla}', [IgtfReglaController::class, 'update'])->name('config.igtf.update');
    Route::delete('/configuracion/igtf-reglas/{igtfRegla}', [IgtfReglaController::class, 'destroy'])->name('config.igtf.destroy');

    Route::get('/configuracion/series-correlativos/lista', [SerieCorrelativoController::class, 'list'])->name('config.series.list');
    Route::get('/configuracion/series-correlativos/sucursales', [SerieCorrelativoController::class, 'branches'])->name('config.series.sucursales');
    Route::post('/configuracion/series-correlativos', [SerieCorrelativoController::class, 'store'])->name('config.series.store');
    Route::put('/configuracion/series-correlativos/{serieCorrelativo}', [SerieCorrelativoController::class, 'update'])->name('config.series.update');
    Route::delete('/configuracion/series-correlativos/{serieCorrelativo}', [SerieCorrelativoController::class, 'destroy'])->name('config.series.destroy');

    Route::get('/configuracion/tasas-cambio/lista', [TasaCambioController::class, 'list'])->name('config.tasas.list');
    Route::post('/configuracion/tasas-cambio/auto', [TasaCambioController::class, 'autoRate'])->name('config.tasas.auto');
    Route::post('/configuracion/tasas-cambio', [TasaCambioController::class, 'store'])->name('config.tasas.store');
    Route::put('/configuracion/tasas-cambio/{tasaCambio}', [TasaCambioController::class, 'update'])->name('config.tasas.update');
    Route::delete('/configuracion/tasas-cambio/{tasaCambio}', [TasaCambioController::class, 'destroy'])->name('config.tasas.destroy');

    Route::get('/configuracion/metodos-pago/lista', [MetodoPagoController::class, 'list'])->name('config.metodos.list');
    Route::get('/configuracion/metodos-pago/opciones', [MetodoPagoController::class, 'options'])->name('config.metodos.options');
    Route::post('/configuracion/metodos-pago', [MetodoPagoController::class, 'store'])->name('config.metodos.store');
    Route::put('/configuracion/metodos-pago/{metodoPago}', [MetodoPagoController::class, 'update'])->name('config.metodos.update');
    Route::delete('/configuracion/metodos-pago/{metodoPago}', [MetodoPagoController::class, 'destroy'])->name('config.metodos.destroy');

    Route::get('/configuracion/cuentas-financieras/lista', [CuentaFinancieraController::class, 'list'])->name('config.cuentas-financieras.list');
    Route::get('/configuracion/cuentas-financieras/opciones', [CuentaFinancieraController::class, 'options'])->name('config.cuentas-financieras.options');
    Route::post('/configuracion/cuentas-financieras', [CuentaFinancieraController::class, 'store'])->name('config.cuentas-financieras.store');
    Route::put('/configuracion/cuentas-financieras/{cuentaFinanciera}', [CuentaFinancieraController::class, 'update'])->name('config.cuentas-financieras.update');
    Route::delete('/configuracion/cuentas-financieras/{cuentaFinanciera}', [CuentaFinancieraController::class, 'destroy'])->name('config.cuentas-financieras.destroy');

    Route::get('/configuracion/pos-equipos-comercial/lista', [PosEquipoComercialController::class, 'list'])->name('config.pos-equipos.list');
    Route::put('/configuracion/pos-equipos-comercial/{equipo}', [PosEquipoComercialController::class, 'update'])
        ->whereNumber('equipo')
        ->name('config.pos-equipos.update');

    Route::get('/configuracion/biopago/lista', [BiopagoConfiguracionController::class, 'list'])->name('config.biopago.list');
    Route::get('/configuracion/biopago/opciones', [BiopagoConfiguracionController::class, 'options'])->name('config.biopago.options');
    Route::post('/configuracion/biopago', [BiopagoConfiguracionController::class, 'store'])->name('config.biopago.store');
    Route::put('/configuracion/biopago/{biopagoConfiguracion}', [BiopagoConfiguracionController::class, 'update'])->name('config.biopago.update');
    Route::delete('/configuracion/biopago/{biopagoConfiguracion}', [BiopagoConfiguracionController::class, 'destroy'])->name('config.biopago.destroy');

    Route::get('/configuracion/categorias-producto/lista', [ProductoCategoriaController::class, 'list'])->name('config.categorias.list');
    Route::post('/configuracion/categorias-producto', [ProductoCategoriaController::class, 'store'])->name('config.categorias.store');
    Route::put('/configuracion/categorias-producto/{productoCategoria}', [ProductoCategoriaController::class, 'update'])->name('config.categorias.update');
    Route::delete('/configuracion/categorias-producto/{productoCategoria}', [ProductoCategoriaController::class, 'destroy'])->name('config.categorias.destroy');

    Route::get('/configuracion/listas-precios/lista', [ListaPrecioController::class, 'list'])->name('config.listas.list');
    Route::post('/configuracion/listas-precios', [ListaPrecioController::class, 'store'])->name('config.listas.store');
    Route::put('/configuracion/listas-precios/{listaPrecio}', [ListaPrecioController::class, 'update'])->name('config.listas.update');
    Route::delete('/configuracion/listas-precios/{listaPrecio}', [ListaPrecioController::class, 'destroy'])->name('config.listas.destroy');

    Route::get('/configuracion/tickets-termicos', [TicketTermicoController::class, 'index'])->name('config.tickets.index');
    Route::post('/configuracion/tickets-termicos/empresa', [TicketTermicoController::class, 'saveCompany'])->name('config.tickets.company.save');
    Route::put('/configuracion/tickets-termicos/plantillas/{codigo}', [TicketTermicoController::class, 'saveTemplate'])->name('config.tickets.template.save');
    Route::post('/configuracion/tickets-termicos/plantillas/{codigo}/preview-raster', [TicketTermicoController::class, 'previewRaster'])->name('config.tickets.template.preview-raster');
    Route::post('/configuracion/tickets-termicos/plantillas/{codigo}/preview-native', [TicketTermicoController::class, 'previewNative'])->name('config.tickets.template.preview-native');
    Route::post('/configuracion/tickets-termicos/plantillas/{codigo}/test', [TicketTermicoController::class, 'testTemplate'])->name('config.tickets.template.test');
    Route::get('/configuracion/tickets-termicos/plantillas/{codigo}/test/browser', [TicketTermicoController::class, 'testTemplateBrowser'])->name('config.tickets.template.test.browser');
    Route::get('/configuracion/tickets-cierre-caja', [CashCloseTicketController::class, 'index'])->name('config.cash-close-tickets.index');
    Route::put('/configuracion/tickets-cierre-caja/plantillas/{codigo}', [CashCloseTicketController::class, 'saveTemplate'])->name('config.cash-close-tickets.template.save');

    Route::get('/configuracion/impresoras-pos', [ImpresoraPosController::class, 'index'])->name('config.printers.index');
    Route::put('/configuracion/impresoras-pos/{equipo}', [ImpresoraPosController::class, 'update'])->name('config.printers.update');
    Route::post('/configuracion/impresoras-pos/{equipo}/test', [ImpresoraPosController::class, 'test'])->name('config.printers.test');
    Route::get('/configuracion/impresoras-pos/{equipo}/test/browser', [ImpresoraPosController::class, 'testBrowser'])->name('config.printers.test.browser');
    Route::get('/tienda-online', [TiendaOnlineController::class, 'index'])->name('config.tienda-online.index');
    Route::get('/tienda-online/configuracion', [TiendaOnlineController::class, 'config'])->name('config.tienda-online.config');
    Route::put('/tienda-online/configuracion', [TiendaOnlineController::class, 'updateConfig'])->name('config.tienda-online.update');
    Route::get('/tienda-online/operacion', [TiendaOnlineOperationsController::class, 'index'])->name('config.tienda-online.operations.index');
    Route::put('/tienda-online/operacion/sucursales', [TiendaOnlineOperationsController::class, 'updateBranches'])->name('config.tienda-online.operations.branches.update');
    Route::post('/tienda-online/operacion/bancos', [TiendaOnlineOperationsController::class, 'storeBank'])->name('config.tienda-online.operations.banks.store');
    Route::put('/tienda-online/operacion/bancos/{banco}', [TiendaOnlineOperationsController::class, 'updateBank'])->whereNumber('banco')->name('config.tienda-online.operations.banks.update');
    Route::delete('/tienda-online/operacion/bancos/{banco}', [TiendaOnlineOperationsController::class, 'destroyBank'])->whereNumber('banco')->name('config.tienda-online.operations.banks.destroy');
    Route::post('/tienda-online/operacion/cuentas-cobro', [TiendaOnlineOperationsController::class, 'storePaymentAccount'])->name('config.tienda-online.operations.accounts.store');
    Route::put('/tienda-online/operacion/cuentas-cobro/{cuenta}', [TiendaOnlineOperationsController::class, 'updatePaymentAccount'])->whereNumber('cuenta')->name('config.tienda-online.operations.accounts.update');
    Route::delete('/tienda-online/operacion/cuentas-cobro/{cuenta}', [TiendaOnlineOperationsController::class, 'destroyPaymentAccount'])->whereNumber('cuenta')->name('config.tienda-online.operations.accounts.destroy');
    Route::post('/tienda-online/operacion/delivery-perfiles', [TiendaOnlineOperationsController::class, 'storeDeliveryProfile'])->name('config.tienda-online.operations.delivery.store');
    Route::post('/tienda-online/operacion/delivery-perfiles/{perfil}', [TiendaOnlineOperationsController::class, 'updateDeliveryProfile'])->whereNumber('perfil')->name('config.tienda-online.operations.delivery.update');
    Route::delete('/tienda-online/operacion/delivery-perfiles/{perfil}', [TiendaOnlineOperationsController::class, 'destroyDeliveryProfile'])->whereNumber('perfil')->name('config.tienda-online.operations.delivery.destroy');
    Route::get('/tienda-online/plantilla-qr', [TiendaOnlineController::class, 'template'])->name('config.tienda-online.template');
    Route::put('/tienda-online/plantilla-qr', [TiendaOnlineController::class, 'updateTemplate'])->name('config.tienda-online.template.update');
    Route::get('/tienda-online/poster-assets/{asset}', [TiendaOnlineController::class, 'posterAsset'])
        ->where('asset', '[A-Za-z0-9._-]+')
        ->name('config.tienda-online.poster-asset');
    Route::get('/tienda-online/plantilla-qr/{sucursal}/pdf', [TiendaOnlineController::class, 'templatePosterPdf'])
        ->whereNumber('sucursal')
        ->name('config.tienda-online.template.pdf');
        });

        Route::middleware('role.access:admin,supervisor,cajero')->group(function (): void {
            Route::get('/utilidades/tasas/quick', [TasaCambioController::class, 'quickSummary'])->name('util.tasas.quick');
            Route::post('/utilidades/tasas/quick/auto', [TasaCambioController::class, 'quickAutoRefresh'])->name('util.tasas.quick.auto');
            Route::post('/utilidades/tasas/quick/manual', [TasaCambioController::class, 'quickManualUpsert'])->name('util.tasas.quick.manual');
            Route::get('/inventario/lector-remoto/equipos', [LectorRemotoController::class, 'equipos'])
                ->name('inventario.lector-remoto.equipos');
            Route::post('/inventario/lector-remoto/sesiones', [LectorRemotoController::class, 'createSession'])
                ->name('inventario.lector-remoto.sesiones.store');
            Route::get('/inventario/lector-remoto/sesiones/estado', [LectorRemotoController::class, 'status'])
                ->name('inventario.lector-remoto.sesiones.status');
            Route::post('/inventario/lector-remoto/sesiones/cerrar', [LectorRemotoController::class, 'closeSession'])
                ->name('inventario.lector-remoto.sesiones.cerrar');
            Route::post('/inventario/lector-remoto/sesiones/conectar', [LectorRemotoController::class, 'connect'])
                ->name('inventario.lector-remoto.sesiones.conectar');
            Route::post('/inventario/lector-remoto/sesiones/heartbeat', [LectorRemotoController::class, 'heartbeat'])
                ->name('inventario.lector-remoto.sesiones.heartbeat');
            Route::post('/inventario/lector-remoto/sesiones/scan', [LectorRemotoController::class, 'scan'])
                ->name('inventario.lector-remoto.sesiones.scan');
            Route::post('/inventario/lector-remoto/sesiones/desconectar', [LectorRemotoController::class, 'disconnect'])
                ->name('inventario.lector-remoto.sesiones.desconectar');
            Route::get('/inventario/lector-remoto/desktop/eventos', [LectorRemotoController::class, 'desktopEvents'])
                ->name('inventario.lector-remoto.desktop.eventos');
        });

        Route::middleware('role.access:admin,supervisor,delivery')->group(function (): void {
            Route::get('/tienda-online/delivery/panel', [TiendaDeliveryController::class, 'index'])->name('tienda.delivery.index');
            Route::get('/tienda-online/delivery/dashboard', [TiendaDeliveryController::class, 'dashboard'])->name('tienda.delivery.dashboard');
            Route::post('/tienda-online/delivery/pedidos/{pedido}/tomar', [TiendaDeliveryController::class, 'take'])->whereNumber('pedido')->name('tienda.delivery.take');
            Route::post('/tienda-online/delivery/pedidos/{pedido}/estado', [TiendaDeliveryController::class, 'updateState'])->whereNumber('pedido')->name('tienda.delivery.update-state');
            Route::post('/tienda-online/delivery/pedidos/{pedido}/cobrar', [TiendaDeliveryController::class, 'collect'])->whereNumber('pedido')->name('tienda.delivery.collect');
        });

        Route::middleware('role.access:admin,supervisor')->group(function (): void {
            Route::get('/configuracion/maestras', [MasterCatalogController::class, 'index'])->name('config.maestras.index');
            Route::get('/configuracion/maestras/data/{key}', [MasterCatalogController::class, 'data'])->name('config.maestras.data');
        });

        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    });
});
