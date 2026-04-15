@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $embedParams = request()->boolean('embed') ? ['embed' => 1] : [];
    $refreshUrl = route('ventas.documentos.index', array_merge(request()->query(), $embedParams));
    $clearUrl = route('ventas.documentos.index', $embedParams);
    $seriesConfigUrl = route('config.maestras.index', array_merge($embedParams, ['table' => 'series_correlativos']));
    $hasActiveFilters = trim((string) ($filters['q'] ?? '')) !== ''
        || trim((string) ($filters['tipo'] ?? '')) !== ''
        || trim((string) ($filters['estado'] ?? '')) !== ''
        || (($filters['sucursal_id'] ?? null) !== null);
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Ventas</p>
        <h1 class="page-title mb-2">Documentos fiscales</h1>
        <p class="page-description mb-0">
            Consulta estado documental, correlativos y series activas desde una vista operativa consistente con el resto del centro de ventas.
        </p>
    </div>
</section>

<section class="ventas-documentos-page">
    <article class="ventas-documentos-card">
        <header class="ventas-documentos-toolbar">
            <div class="ventas-documentos-tabs" role="tablist" aria-label="Secciones de documentos fiscales">
                <button type="button" class="btn page-btn-soft is-active" aria-current="page">
                    <i class="bi bi-file-earmark-text me-1"></i>
                    Documentos
                </button>
                <a href="#series-fiscales" class="btn page-btn-soft">
                    <i class="bi bi-123 me-1"></i>
                    Series
                </a>
            </div>
            <div class="ventas-documentos-toolbar-actions">
                <div class="ventas-toolbar-action-cluster" role="group" aria-label="Acciones de documentos fiscales">
                    <a href="{{ $refreshUrl }}" class="btn page-btn-soft btn-icon-only" title="Recargar" aria-label="Recargar">
                        <i class="bi bi-arrow-clockwise"></i>
                    </a>
                    <a href="{{ $clearUrl }}" class="btn page-btn-soft btn-icon-only" title="Limpiar" aria-label="Limpiar">
                        <i class="bi bi-eraser"></i>
                    </a>
                    <a href="{{ $seriesConfigUrl }}" class="btn page-btn-primary btn-icon-only" title="Series y correlativos" aria-label="Series y correlativos">
                        <i class="bi bi-sliders"></i>
                    </a>
                </div>
            </div>
        </header>

        <details class="ventas-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Buscador y filtros</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
        <form method="GET" action="{{ route('ventas.documentos.index') }}" class="ventas-documentos-filters">
            @if (request()->boolean('embed'))
                <input type="hidden" name="embed" value="1">
            @endif
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3 col-lg-2">
                    <label class="form-label mb-1">Sucursal</label>
                    <select name="sucursal_id" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch['id'] }}" {{ (int) ($filters['sucursal_id'] ?? 0) === (int) $branch['id'] ? 'selected' : '' }}>
                                {{ $branch['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label mb-1">Tipo</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($docTypes as $option)
                            <option value="{{ $option['id'] }}" {{ (string) ($filters['tipo'] ?? '') === (string) $option['id'] ? 'selected' : '' }}>
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label mb-1">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option['id'] }}" {{ (string) ($filters['estado'] ?? '') === (string) $option['id'] ? 'selected' : '' }}>
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label mb-1">Buscar</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            class="form-control"
                            placeholder="Correlativo, cliente, hash, terminal..."
                        >
                    </div>
                </div>
                <div class="col-12 col-lg-2">
                    <div class="ventas-documentos-filter-actions">
                        <button type="submit" class="btn page-btn-primary btn-icon-only" title="Aplicar filtros" aria-label="Aplicar filtros">
                            <i class="bi bi-funnel" aria-hidden="true"></i>
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ $clearUrl }}" class="btn page-btn-soft btn-icon-only" title="Restablecer filtros" aria-label="Restablecer filtros">
                                <i class="bi bi-eraser" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
            <small class="text-muted">Buscador y acciones alineados con las otras vistas del centro de ventas.</small>
        </form>
            </div>
        </details>

        <details class="ventas-control-disclosure">
            <summary class="ventas-control-disclosure-summary">
                <span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Resumen documental</span>
                <i class="bi bi-chevron-down ventas-control-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-control-disclosure-body">
        <div class="ventas-documentos-summary">
            <div class="ventas-documentos-summary-item">
                <span class="ventas-documentos-summary-icon"><i class="bi bi-files"></i></span>
                <div>
                    <small>Documentos</small>
                    <strong>{{ number_format((int) ($summary['documents_total'] ?? 0)) }}</strong>
                </div>
            </div>
            <div class="ventas-documentos-summary-item">
                <span class="ventas-documentos-summary-icon"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <small>Emitidos</small>
                    <strong>{{ number_format((int) ($summary['documents_issued'] ?? 0)) }}</strong>
                </div>
            </div>
            <div class="ventas-documentos-summary-item">
                <span class="ventas-documentos-summary-icon"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <small>Pendientes</small>
                    <strong>{{ number_format((int) ($summary['documents_pending'] ?? 0)) }}</strong>
                </div>
            </div>
            <div class="ventas-documentos-summary-item">
                <span class="ventas-documentos-summary-icon"><i class="bi bi-123"></i></span>
                <div>
                    <small>Series activas</small>
                    <strong>{{ number_format((int) ($summary['series_active'] ?? 0)) }} / {{ number_format((int) ($summary['series_total'] ?? 0)) }}</strong>
                </div>
            </div>
        </div>
            </div>
        </details>

        @if (! $documentsReady)
            <div class="ventas-documentos-empty">
                <i class="bi bi-exclamation-diamond"></i>
                <div>
                    <h2>Tabla no disponible</h2>
                    <p class="mb-0">La tabla `documentos_fiscales` todavia no existe en esta instalacion.</p>
                </div>
            </div>
        @elseif (count($documentRows) === 0)
            <div class="ventas-documentos-empty">
                <i class="bi bi-inbox"></i>
                <div>
                    <h2>Sin documentos para mostrar</h2>
                    <p class="mb-0">
                        {{ $hasActiveFilters ? 'No hubo coincidencias con los filtros aplicados.' : 'Todavia no hay documentos fiscales emitidos para mostrar en esta vista.' }}
                    </p>
                </div>
                <div class="ventas-documentos-empty-actions">
                    <a href="{{ $seriesConfigUrl }}" class="btn page-btn-primary">
                        <i class="bi bi-sliders me-1"></i>
                        Configurar series
                    </a>
                </div>
            </div>
        @else
            <div class="ventas-documentos-table-wrap">
                <table class="table master-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Correlativo</th>
                            <th>Tipo</th>
                            <th>Cliente</th>
                            <th>Monto</th>
                            <th>Serie</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($documentRows as $row)
                            <tr>
                                <td>
                                    <div class="ventas-documentos-cell-stack">
                                        <strong>{{ $row['emitido_label'] }}</strong>
                                        <span>{{ $row['sucursal_label'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="ventas-documentos-cell-stack">
                                        <strong>{{ $row['correlativo'] !== '' ? $row['correlativo'] : 'Sin correlativo' }}</strong>
                                        <span>{{ $row['venta_label'] }}</span>
                                    </div>
                                </td>
                                <td><span class="ventas-documentos-type {{ $row['tipo_class'] }}">{{ $row['tipo_label'] }}</span></td>
                                <td>{{ $row['cliente_label'] }}</td>
                                <td>{{ $row['monto_label'] }}</td>
                                <td>
                                    <div class="ventas-documentos-cell-stack">
                                        <strong>{{ $row['serie_label'] }}</strong>
                                        <span>{{ $row['hash_short'] ? 'Hash ' . $row['hash_short'] : 'Sin hash visible' }}</span>
                                    </div>
                                </td>
                                <td><span class="ventas-documentos-status {{ $row['estado_class'] }}">{{ $row['estado_label'] }}</span></td>
                                <td class="text-end">
                                    <div class="ventas-documentos-actions">
                                        @if ($row['pdf_url'])
                                            <a href="{{ $row['pdf_url'] }}" target="_blank" rel="noopener noreferrer" class="ventas-documentos-action-btn ventas-documentos-action-btn-pdf">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                                PDF
                                            </a>
                                        @else
                                            <span class="text-muted small">Sin PDF</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ventas-documentos-mobile-list">
                @foreach ($documentRows as $row)
                    <article class="ventas-documentos-mobile-card">
                        <div class="ventas-documentos-mobile-head">
                            <div>
                                <strong>{{ $row['correlativo'] !== '' ? $row['correlativo'] : 'Sin correlativo' }}</strong>
                                <span>{{ $row['venta_label'] }}</span>
                            </div>
                            <span class="ventas-documentos-status {{ $row['estado_class'] }}">{{ $row['estado_label'] }}</span>
                        </div>
                        <div class="ventas-documentos-mobile-meta">
                            <span>{{ $row['emitido_label'] }}</span>
                            <span>{{ $row['tipo_label'] }}</span>
                            <span>{{ $row['monto_label'] }}</span>
                            <span>{{ $row['cliente_label'] }}</span>
                            <span>{{ $row['serie_label'] }}</span>
                        </div>
                        <div class="ventas-documentos-mobile-actions">
                            @if ($row['pdf_url'])
                                <a href="{{ $row['pdf_url'] }}" target="_blank" rel="noopener noreferrer" class="btn page-btn-soft">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>
                                    Abrir PDF
                                </a>
                            @else
                                <span class="text-muted small">Sin PDF disponible</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <x-master-pagination :paginator="$documentPaginator" class="ventas-documentos-pagination" />
    </article>

    <article id="series-fiscales" class="ventas-documentos-series-card">
        <div class="ventas-documentos-series-head">
            <div>
                <p class="ventas-documentos-series-kicker mb-1">Series</p>
                <h2 class="ventas-documentos-series-title mb-1">Series y correlativos activos</h2>
                <p class="ventas-documentos-series-description mb-0">
                    Referencia rapida por terminal para la sucursal filtrada.
                </p>
            </div>
            <a href="{{ $seriesConfigUrl }}" class="btn page-btn-soft">
                <i class="bi bi-box-arrow-up-right me-1"></i>
                Abrir configuracion
            </a>
        </div>

        @if (! $seriesReady)
            <div class="ventas-documentos-empty">
                <i class="bi bi-123"></i>
                <div>
                    <h2>Sin tabla de series</h2>
                    <p class="mb-0">La estructura `series_correlativos` no esta disponible en esta instalacion.</p>
                </div>
            </div>
        @elseif ($seriesRows === [])
            <div class="ventas-documentos-empty">
                <i class="bi bi-collection"></i>
                <div>
                    <h2>Sin series configuradas</h2>
                    <p class="mb-0">Configura al menos una serie para empezar a operar documentos fiscales desde caja.</p>
                </div>
            </div>
        @else
            <div class="ventas-documentos-series-grid">
                @foreach ($seriesRows as $series)
                    <article class="ventas-documentos-series-item">
                        <div class="ventas-documentos-series-item-head">
                            <strong>{{ $series['terminal'] }}</strong>
                            <span class="ventas-documentos-series-state {{ $series['estado_class'] }}">{{ $series['estado_label'] }}</span>
                        </div>
                        <p class="ventas-documentos-series-type">{{ $series['tipo_label'] }}</p>
                        <div class="ventas-documentos-series-meta">
                            <span>Sucursal</span>
                            <strong>{{ $series['sucursal_label'] }}</strong>
                        </div>
                        <div class="ventas-documentos-series-meta">
                            <span>Actual</span>
                            <strong>{{ $series['correlativo_actual_label'] }}</strong>
                        </div>
                        <div class="ventas-documentos-series-meta">
                            <span>Siguiente</span>
                            <strong>{{ $series['siguiente_label'] }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </article>
</section>
@endsection
