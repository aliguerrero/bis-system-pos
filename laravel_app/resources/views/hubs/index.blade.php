@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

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

    $sectionRoute = isset($section['route']) ? (string) $section['route'] : '';
    $sectionIndexUrl = $sectionRoute !== '' ? route($sectionRoute) : request()->url();
@endphp

@unless (in_array($sectionKey, ['seguridad', 'reportes'], true))
    <section class="page-hero">
        <div>
            <p class="page-kicker mb-2">{{ $section['kicker'] ?? 'Modulo' }}</p>
            <h1 class="page-title mb-2">{{ $section['title'] ?? 'Centro de modulo' }}</h1>
            <p class="page-description mb-0">
                {{ $section['description'] ?? 'Gestion centralizada por pestanas sin recargar la vista principal.' }}
            </p>
        </div>
    </section>
@endunless

<section
    id="{{ $sectionKey }}-hub-app"
    class="module-hub-layout"
    data-module-hub="1"
    data-active-tab="{{ $activeTab }}"
    data-index-url="{{ $sectionIndexUrl }}"
>
    <article class="products-card module-hub-card">
        <div class="module-hub-tabs js-module-hub-tabs" role="tablist" aria-label="Secciones del modulo">
            @foreach ($tabs as $tabCode => $tab)
                @php
                    $isActive = $activeTab === $tabCode;
                    $embeddedUrl = $buildEmbeddedUrl($tab);
                @endphp
                <a
                    href="{{ $sectionRoute !== '' ? route($sectionRoute, ['tab' => $tabCode]) : '#' }}"
                    class="module-hub-tab js-module-hub-tab {{ $isActive ? 'is-active' : '' }}"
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

    <div class="module-hub-content-wrap js-module-hub-content">
        @foreach ($tabs as $tabCode => $tab)
            @php
                $isActive = $activeTab === $tabCode;
                $embeddedUrl = $buildEmbeddedUrl($tab);
                $tabLabel = $tab['label'] ?? $tabCode;
            @endphp
            <section
                class="module-hub-panel js-module-hub-panel {{ $isActive ? '' : 'd-none' }}"
                data-tab-panel="{{ $tabCode }}"
                aria-hidden="{{ $isActive ? 'false' : 'true' }}"
            >
                @if ($isActive)
                    <iframe
                        class="module-hub-frame js-module-hub-frame"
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
