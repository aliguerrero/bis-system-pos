@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section
    id="tienda-online-operations-app"
    class="store-ops-page"
    data-branches-url="{{ route('config.tienda-online.operations.branches.update') }}"
    data-bank-store-url="{{ route('config.tienda-online.operations.banks.store') }}"
    data-bank-update-template="{{ route('config.tienda-online.operations.banks.update', ['banco' => '__id__']) }}"
    data-bank-delete-template="{{ route('config.tienda-online.operations.banks.destroy', ['banco' => '__id__']) }}"
    data-account-store-url="{{ route('config.tienda-online.operations.accounts.store') }}"
    data-account-update-template="{{ route('config.tienda-online.operations.accounts.update', ['cuenta' => '__id__']) }}"
    data-account-delete-template="{{ route('config.tienda-online.operations.accounts.destroy', ['cuenta' => '__id__']) }}"
    data-delivery-store-url="{{ route('config.tienda-online.operations.delivery.store') }}"
    data-delivery-update-template="{{ route('config.tienda-online.operations.delivery.update', ['perfil' => '__id__']) }}"
    data-delivery-delete-template="{{ route('config.tienda-online.operations.delivery.destroy', ['perfil' => '__id__']) }}"
>
    <section class="page-hero">
        <div>
            <p class="page-kicker mb-2">Tienda</p>
            <h1 class="page-title mb-2">Checkout, bancos y delivery</h1>
            <p class="page-description mb-0">
                Ajusta GPS de sucursales, cuentas de cobro publicas y los perfiles que atenderan pedidos online.
            </p>
        </div>
    </section>

    <div class="store-ops-grid">
        <section class="store-ops-card">
            <div class="store-ops-head">
                <div>
                    <p class="store-config-card-kicker mb-1">Sucursales</p>
                    <h2 class="store-config-card-title mb-0">GPS, WhatsApp y despacho</h2>
                </div>
                <button type="button" class="btn page-btn-primary js-store-ops-save-branches">Guardar sucursales</button>
            </div>
            <div class="store-ops-branch-list js-store-ops-branch-list"></div>
        </section>

        <section class="store-ops-card">
            <div class="store-ops-head">
                <div>
                    <p class="store-config-card-kicker mb-1">Bancos</p>
                    <h2 class="store-config-card-title mb-0">Instituciones disponibles</h2>
                </div>
            </div>
            <form class="store-ops-form js-store-ops-bank-form" novalidate>
                <input type="hidden" class="js-store-ops-bank-id">
                <div class="store-ops-form-grid">
                    <input type="text" class="form-control js-store-ops-bank-name" placeholder="Nombre banco">
                    <input type="text" class="form-control js-store-ops-bank-code" placeholder="Codigo">
                    <label class="store-ops-switch"><input type="checkbox" class="js-store-ops-bank-active" checked> Activo</label>
                </div>
                <div class="store-ops-form-actions">
                    <button type="submit" class="btn page-btn-primary">Guardar banco</button>
                    <button type="button" class="btn page-btn-soft js-store-ops-bank-reset">Limpiar</button>
                </div>
            </form>
            <div class="store-ops-list js-store-ops-bank-list"></div>
        </section>

        <section class="store-ops-card">
            <div class="store-ops-head">
                <div>
                    <p class="store-config-card-kicker mb-1">Cobro</p>
                    <h2 class="store-config-card-title mb-0">Cuentas publicas por sucursal</h2>
                </div>
            </div>
            <form class="store-ops-form js-store-ops-account-form" novalidate>
                <input type="hidden" class="js-store-ops-account-id">
                <div class="store-ops-form-grid is-two">
                    <select class="form-select js-store-ops-account-branch"></select>
                    <select class="form-select js-store-ops-account-method"></select>
                    <select class="form-select js-store-ops-account-bank"></select>
                    <input type="text" class="form-control js-store-ops-account-alias" placeholder="Alias visible">
                    <input type="text" class="form-control js-store-ops-account-holder" placeholder="Titular">
                    <input type="text" class="form-control js-store-ops-account-number" placeholder="Numero de cuenta">
                    <input type="text" class="form-control js-store-ops-account-identifier" placeholder="Identificador">
                    <input type="text" class="form-control js-store-ops-account-phone" placeholder="Telefono">
                    <input type="email" class="form-control js-store-ops-account-email" placeholder="Email">
                    <input type="number" min="0" step="1" class="form-control js-store-ops-account-order" placeholder="Orden">
                    <label class="store-ops-switch"><input type="checkbox" class="js-store-ops-account-active" checked> Activo</label>
                    <textarea rows="2" class="form-control js-store-ops-account-notes" placeholder="Instrucciones para el cliente"></textarea>
                </div>
                <div class="store-ops-form-actions">
                    <button type="submit" class="btn page-btn-primary">Guardar cuenta</button>
                    <button type="button" class="btn page-btn-soft js-store-ops-account-reset">Limpiar</button>
                </div>
            </form>
            <div class="store-ops-list js-store-ops-account-list"></div>
        </section>

        <section class="store-ops-card">
            <div class="store-ops-head">
                <div>
                    <p class="store-config-card-kicker mb-1">Delivery</p>
                    <h2 class="store-config-card-title mb-0">Perfiles operativos</h2>
                </div>
            </div>
            <form class="store-ops-form js-store-ops-delivery-form" novalidate enctype="multipart/form-data">
                <input type="hidden" class="js-store-ops-delivery-id">
                <div class="store-ops-form-grid is-two">
                    <select class="form-select js-store-ops-delivery-user"></select>
                    <select class="form-select js-store-ops-delivery-branch"></select>
                    <input type="text" class="form-control js-store-ops-delivery-vehicle-type" placeholder="Tipo de vehiculo">
                    <input type="text" class="form-control js-store-ops-delivery-vehicle-desc" placeholder="Descripcion vehiculo">
                    <input type="text" class="form-control js-store-ops-delivery-plate" placeholder="Placa">
                    <input type="number" min="0" step="0.01" class="form-control js-store-ops-delivery-cost" placeholder="Costo operativo por km">
                    <input type="file" class="form-control js-store-ops-delivery-photo" accept="image/*">
                    <label class="store-ops-switch"><input type="checkbox" class="js-store-ops-delivery-active" checked> Activo</label>
                    <label class="store-ops-switch"><input type="checkbox" class="js-store-ops-delivery-available" checked> Disponible</label>
                </div>
                <div class="store-ops-form-actions">
                    <button type="submit" class="btn page-btn-primary">Guardar delivery</button>
                    <button type="button" class="btn page-btn-soft js-store-ops-delivery-reset">Limpiar</button>
                </div>
            </form>
            <div class="store-ops-list js-store-ops-delivery-list"></div>
        </section>
    </div>
</section>

<script type="application/json" id="tienda-online-operations-bootstrap">
{!! json_encode($bootstrap ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endsection
