@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Dashboard Analytics</p>
        <h1 class="page-title mb-2">Resumen operativo de facturacion e inventario</h1>
        <p class="page-description mb-0">
            Vista inspirada en ArchitectUI para monitorear ventas, alertas y rendimiento en desktop, tablet y movil.
        </p>
    </div>
    <div class="page-hero-actions">
        <button class="btn btn-secondary page-btn-soft" type="button">Exportar</button>
        <button class="btn page-btn-primary" type="button">Nueva factura</button>
    </div>
</section>

<div
    id="dashboard-root"
    data-user-name="{{ auth()->user()->name }}"
    data-pos-admin-requests-url="{{ route('dashboard.pos-admin-requests.index') }}"
    data-pos-admin-request-approve-template="{{ route('dashboard.pos-admin-requests.approve', ['posAdminRequest' => '__id__']) }}"
    data-pos-admin-request-reject-template="{{ route('dashboard.pos-admin-requests.reject', ['posAdminRequest' => '__id__']) }}"
></div>
@endsection
