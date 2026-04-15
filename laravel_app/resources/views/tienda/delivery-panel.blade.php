@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section
    id="tienda-delivery-app"
    class="store-delivery-page"
    data-dashboard-url="{{ route('tienda.delivery.dashboard') }}"
    data-take-template="{{ route('tienda.delivery.take', ['pedido' => '__id__']) }}"
    data-state-template="{{ route('tienda.delivery.update-state', ['pedido' => '__id__']) }}"
    data-collect-template="{{ route('tienda.delivery.collect', ['pedido' => '__id__']) }}"
    data-allowed="{{ $allowed ? '1' : '0' }}"
>
    <section class="page-hero">
        <div>
            <p class="page-kicker mb-2">Delivery</p>
            <h1 class="page-title mb-2">Panel operativo</h1>
            <p class="page-description mb-0">
                Atiende pedidos online disponibles, toma rutas y marca el avance de cada entrega.
            </p>
        </div>
    </section>

    @if (!$allowed)
        <section class="store-delivery-card">
            <div class="ventas-pos-empty">{{ $message ?: 'Tu usuario no tiene un perfil delivery activo.' }}</div>
        </section>
    @else
        <div class="store-delivery-grid">
            <section class="store-delivery-card">
                <div class="store-delivery-head">
                    <div>
                        <p class="store-config-card-kicker mb-1">Disponibles</p>
                        <h2 class="store-config-card-title mb-0">Pedidos por tomar</h2>
                    </div>
                    <button type="button" class="btn page-btn-soft js-store-delivery-refresh">Actualizar</button>
                </div>
                <div class="store-delivery-list js-store-delivery-available"></div>
            </section>

            <section class="store-delivery-card">
                <div class="store-delivery-head">
                    <div>
                        <p class="store-config-card-kicker mb-1">Asignados</p>
                        <h2 class="store-config-card-title mb-0">Tus pedidos</h2>
                    </div>
                </div>
                <div class="store-delivery-list js-store-delivery-assigned"></div>
            </section>
        </div>
    @endif
</section>

<script type="application/json" id="tienda-delivery-bootstrap">
{!! json_encode($bootstrap ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>

@if ($allowed)
<div class="modal fade" id="tiendaDeliveryCollectModal" tabindex="-1" aria-labelledby="tiendaDeliveryCollectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form class="js-store-delivery-collect-form">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-5" id="tiendaDeliveryCollectModalLabel">Cobrar y entregar</h2>
                        <p class="text-muted mb-0 small js-store-delivery-collect-order-copy">Pedido delivery</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" class="js-store-delivery-collect-order-id" value="">
                    <div class="mb-3">
                        <label class="form-label" for="storeDeliveryCollectMethod">Metodo</label>
                        <input type="text" class="form-control js-store-delivery-collect-method" id="storeDeliveryCollectMethod" maxlength="80" placeholder="Efectivo, pago movil, transferencia..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="storeDeliveryCollectReference">Referencia</label>
                        <input type="text" class="form-control js-store-delivery-collect-reference" id="storeDeliveryCollectReference" maxlength="80" placeholder="Opcional">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="storeDeliveryCollectAmount">Monto en Bs</label>
                        <input type="number" class="form-control js-store-delivery-collect-amount" id="storeDeliveryCollectAmount" min="0.01" step="0.01" placeholder="0.00" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="storeDeliveryCollectNote">Observacion</label>
                        <textarea class="form-control js-store-delivery-collect-note" id="storeDeliveryCollectNote" rows="3" maxlength="255" placeholder="Opcional"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn page-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn page-btn-primary js-store-delivery-collect-submit">Cobrar y entregar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
