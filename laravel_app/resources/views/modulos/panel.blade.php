@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">{{ $meta['kicker'] ?? 'Modulo' }}</p>
        <h1 class="page-title mb-2">{{ $meta['titulo'] ?? 'Panel de modulo' }}</h1>
        <p class="page-description mb-0">
            {{ $meta['descripcion'] ?? 'Vista base para iniciar implementacion del modulo.' }}
        </p>
    </div>
</section>

<section class="inventory-module-page">
    <article class="inventory-module-card">
        <div class="inventory-module-head mb-3">
            <div class="inventory-module-icon" aria-hidden="true">
                <i class="bi {{ $meta['icono'] ?? 'bi-grid' }}"></i>
            </div>
            <div class="inventory-module-copy">
                <h2 class="inventory-module-title mb-1">Tablas clave del modulo</h2>
                <p class="inventory-module-description mb-0">
                    Tabla principal: <strong>{{ $meta['tabla_principal'] ?? 'N/D' }}</strong>. Este panel organiza el alcance para construir la vista y CRUD en el siguiente paso.
                </p>
            </div>
        </div>

        <div class="row g-3">
            @foreach ($stats as $item)
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="master-sucursal-stat h-100">
                        <p class="master-sucursal-stat-label mb-1">{{ strtoupper(str_replace('_', ' ', $item['table'])) }}</p>
                        <p class="master-sucursal-stat-value mb-1">{{ $item['exists'] ? number_format((int) $item['count']) : 'N/D' }}</p>
                        <p class="mb-0 small {{ $item['exists'] ? 'text-muted' : 'text-danger' }}">
                            {{ $item['exists'] ? 'Tabla disponible en BD' : 'Tabla no encontrada en BD' }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="inventory-module-note mt-3">
            <i class="bi bi-diagram-3" aria-hidden="true"></i>
            <span>Relaciones clave: {{ implode(' | ', $meta['relaciones'] ?? []) }}</span>
        </div>
    </article>
</section>
@endsection
