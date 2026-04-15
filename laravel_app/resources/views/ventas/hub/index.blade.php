@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'ventas-hub-embed-content')

@section('content')
@php
    $buildEmbeddedUrl = static function (array $tab): string {
        $routeName = isset($tab['route']) ? (string) $tab['route'] : '';
        if ($routeName === '') {
            return '#';
        }

        $routeParams = isset($tab['route_params']) && is_array($tab['route_params']) ? $tab['route_params'] : [];
        $baseUrl = route($routeName, $routeParams);

        return $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'embed=1';
    };
@endphp

<section class="ventas-hub-header mb-3">
    <h1 class="page-title mb-0">Centro de ventas</h1>
</section>

<section
    id="ventas-hub-app"
    class="ventas-hub-layout"
    data-active-tab="{{ $activeTab }}"
    data-index-url="{{ route('ventas.hub.index') }}"
>
    <article class="products-card ventas-hub-card">
        <div class="ventas-hub-tabs" role="tablist" aria-label="Secciones de ventas">
            @foreach ($tabs as $tabCode => $tab)
                @php
                    $isActive = $activeTab === $tabCode;
                    $embeddedUrl = $buildEmbeddedUrl($tab);
                @endphp
                <a
                    href="{{ route('ventas.hub.index', ['tab' => $tabCode]) }}"
                    class="ventas-hub-tab {{ $isActive ? 'is-active' : '' }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    aria-label="{{ $tab['label'] ?? $tabCode }}"
                    title="{{ $tab['label'] ?? $tabCode }}"
                    data-tab="{{ $tabCode }}"
                    data-tab-url="{{ $embeddedUrl }}"
                >
                    <i class="bi {{ $tab['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
                    <span>{{ $tab['label'] ?? $tabCode }}</span>
                </a>
            @endforeach
        </div>
    </article>

    <div class="ventas-hub-content-wrap">
        @foreach ($tabs as $tabCode => $tab)
            @php
                $isActive = $activeTab === $tabCode;
                $embeddedUrl = $buildEmbeddedUrl($tab);
                $tabLabel = $tab['label'] ?? $tabCode;
            @endphp
            <section
                class="ventas-hub-panel {{ $isActive ? '' : 'd-none' }}"
                data-tab-panel="{{ $tabCode }}"
                aria-hidden="{{ $isActive ? 'false' : 'true' }}"
            >
                @if ($isActive)
                    <iframe
                        class="ventas-hub-frame js-ventas-hub-frame"
                        data-tab-frame="{{ $tabCode }}"
                        src="{{ $embeddedUrl }}"
                        title="{{ $tabLabel }}"
                        loading="eager"
                        referrerpolicy="same-origin"
                    ></iframe>
                @endif
            </section>
        @endforeach
    </div>
</section>
@endsection
