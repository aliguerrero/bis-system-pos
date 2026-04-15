@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $buildEmbeddedUrl = static function (string $tabCode): string {
        $baseUrl = route('inventario.index.tab-content', ['tab' => $tabCode]);
        return $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'embed=1';
    };

    $indexUrl = route('inventario.index');
@endphp

<section
    id="inventario-hub-app"
    class="inventario-hub-layout module-hub-layout"
    data-module-hub="1"
    data-active-tab="{{ $activeTab }}"
    data-index-url="{{ $indexUrl }}"
>
    <article class="products-card module-hub-card inventario-hub-card">
        <div class="module-hub-tabs inventario-hub-tabs js-module-hub-tabs" role="tablist" aria-label="Secciones de inventario">
            @foreach ($tabs as $tabCode => $tab)
                @php
                    $isActive = $activeTab === $tabCode;
                    $embeddedUrl = $buildEmbeddedUrl($tabCode);
                @endphp
                <a
                    href="{{ route('inventario.index', ['tab' => $tabCode]) }}"
                    class="module-hub-tab inventario-hub-tab js-module-hub-tab {{ $isActive ? 'is-active' : '' }}"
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

    <div class="module-hub-content-wrap inventario-hub-content-wrap js-module-hub-content">
        @foreach ($tabs as $tabCode => $tab)
            @php
                $isActive = $activeTab === $tabCode;
                $embeddedUrl = $buildEmbeddedUrl($tabCode);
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
