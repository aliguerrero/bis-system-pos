@props([
    'paginator',
    'class' => '',
])

@php
    $currentPage = method_exists($paginator, 'currentPage') ? (int) $paginator->currentPage() : 1;
    $lastPage = method_exists($paginator, 'lastPage') ? (int) $paginator->lastPage() : 1;
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);
@endphp

@if ($lastPage > 1)
    <div class="master-pagination products-pagination {{ $class }} mt-3">
        @if ($paginator->onFirstPage())
            <span class="master-page-btn disabled" aria-disabled="true" aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="master-page-btn" aria-label="Pagina anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </a>
        @endif

        @for ($page = $pageStart; $page <= $pageEnd; $page++)
            @if ($page === $currentPage)
                <span class="master-page-btn is-active" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="master-page-btn" aria-label="Pagina {{ $page }}">{{ $page }}</a>
            @endif
        @endfor

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="master-page-btn" aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </a>
        @else
            <span class="master-page-btn disabled" aria-disabled="true" aria-label="Pagina siguiente">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </span>
        @endif

        <span class="master-page-info">Pagina {{ $currentPage }} de {{ $lastPage }}</span>
    </div>
@endif
