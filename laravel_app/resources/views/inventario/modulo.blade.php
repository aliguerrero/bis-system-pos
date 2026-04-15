@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="inventory-module-page">
    <article class="inventory-module-card">
        <p class="inventory-module-kicker">Inventario</p>
        <div class="inventory-module-head">
            <div class="inventory-module-icon" aria-hidden="true">
                <i class="bi {{ $meta['icono'] ?? 'bi-box-seam' }}"></i>
            </div>
            <div class="inventory-module-copy">
                <h1 class="inventory-module-title">{{ $meta['titulo'] ?? 'Modulo de inventario' }}</h1>
                <p class="inventory-module-description">{{ $meta['descripcion'] ?? 'Vista en construccion.' }}</p>
            </div>
        </div>
        <div class="inventory-module-note">
            <i class="bi bi-tools" aria-hidden="true"></i>
            <span>Este modulo queda preparado en el menu para continuar con su CRUD y flujo operativo.</span>
        </div>
    </article>
</section>
@endsection
