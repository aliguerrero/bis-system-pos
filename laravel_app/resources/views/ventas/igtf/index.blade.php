@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $isEmbed = request()->boolean('embed');
    $topTarget = $isEmbed ? '_top' : '_self';
    $embedParams = $isEmbed ? ['embed' => 1] : [];
    $refreshUrl = route('ventas.igtf.index', array_merge(request()->query(), $embedParams));
    $clearUrl = route('ventas.igtf.index', $embedParams);
    $hasRows = count($rows ?? []) > 0;
    $hasRules = (int) ($summary['rules_total'] ?? 0) > 0;
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Ventas</p>
        <h1 class="page-title mb-2">Movimientos IGTF</h1>
        <p class="page-description mb-0">
            Seguimiento del impuesto aplicado por venta, documento y regla fiscal, con equivalencias por moneda.
        </p>
    </div>
</section>

<section
    id="ventas-igtf-app"
    class="products-layout ventas-igtf-page ventas-notas-page"
    data-is-embed="{{ $isEmbed ? '1' : '0' }}"
    data-bis-frame-modal-mode="contained"
>
    @if (! $hasRules)
        <article class="products-card ventas-notas-card">
            <div class="ventas-notas-empty-state">
                <div class="ventas-notas-empty-copy">
                    <span class="ventas-notas-empty-icon ventas-igtf-empty-icon" aria-hidden="true">
                        <i class="bi bi-percent"></i>
                    </span>
                    <div>
                        <p class="ventas-notas-empty-kicker ventas-igtf-kicker mb-2">Configuracion requerida</p>
                        <h2 class="ventas-notas-empty-title">No hay reglas IGTF configuradas</h2>
                        <p class="ventas-notas-empty-text mb-0">
                            Crea reglas por moneda para que el sistema pueda identificar y auditar el IGTF aplicado en ventas.
                        </p>
                    </div>
                </div>
                <div class="ventas-notas-empty-actions">
                    <a href="{{ $configRulesUrl }}" target="{{ $topTarget }}" class="btn page-btn-primary">
                        <i class="bi bi-sliders2 me-1" aria-hidden="true"></i>
                        Configurar reglas
                    </a>
                </div>
            </div>
        </article>
    @endif

    <article class="products-card ventas-notas-card">
        <header class="products-toolbar ventas-notas-toolbar">
            <div class="products-toolbar-main ventas-notas-toolbar-main">
                <div>
                    <p class="ventas-notas-toolbar-kicker ventas-igtf-kicker mb-2">Control fiscal</p>
                    <h2 class="ventas-notas-toolbar-title mb-0">
                        Consulta los movimientos IGTF registrados y las ventas con IGTF aplicado, sin perder trazabilidad del documento origen.
                    </h2>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions ventas-notas-toolbar-cluster" role="group" aria-label="Acciones IGTF">
                    <a href="{{ $refreshUrl }}" class="btn page-btn-soft btn-icon-only" title="Actualizar" aria-label="Actualizar">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </a>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-ventas-igtf-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </header>

        <details class="ventas-notas-disclosure">
            <summary class="ventas-notas-disclosure-summary">
                <span><i class="bi bi-search" aria-hidden="true"></i> Buscador</span>
                <i class="bi bi-chevron-down ventas-notas-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-notas-disclosure-body">
                <form method="GET" action="{{ route('ventas.igtf.index') }}" class="ventas-notas-filters mb-4">
                    @if ($isEmbed)
                        <input type="hidden" name="embed" value="1">
                    @endif
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-6 col-xl-2">
                            <label for="ventas_igtf_sucursal" class="form-label">Sucursal</label>
                            <select id="ventas_igtf_sucursal" name="sucursal_id" class="form-select">
                                <option value="0">Todas</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch['id'] }}" {{ (int) ($filters['sucursal_id'] ?? 0) === (int) $branch['id'] ? 'selected' : '' }}>
                                        {{ $branch['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-xl-3">
                            <label for="ventas_igtf_regla" class="form-label">Regla</label>
                            <select id="ventas_igtf_regla" name="regla_id" class="form-select">
                                <option value="0">Todas</option>
                                @foreach ($rules as $rule)
                                    <option value="{{ $rule['id'] }}" {{ (int) ($filters['regla_id'] ?? 0) === (int) $rule['id'] ? 'selected' : '' }}>
                                        {{ $rule['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label for="ventas_igtf_moneda" class="form-label">Moneda</label>
                            <select id="ventas_igtf_moneda" name="moneda" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($currencyOptions as $currency)
                                    <option value="{{ $currency }}" {{ (string) ($filters['moneda'] ?? '') === (string) $currency ? 'selected' : '' }}>
                                        {{ $currency }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label for="ventas_igtf_desde" class="form-label">Desde</label>
                            <input id="ventas_igtf_desde" type="date" name="desde" class="form-control" value="{{ $filters['desde'] ?? '' }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label for="ventas_igtf_hasta" class="form-label">Hasta</label>
                            <input id="ventas_igtf_hasta" type="date" name="hasta" class="form-control" value="{{ $filters['hasta'] ?? '' }}">
                        </div>
                        <div class="col-12 col-xl-5">
                            <label for="ventas_igtf_q" class="form-label">Buscar</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                                <input
                                    id="ventas_igtf_q"
                                    type="search"
                                    name="q"
                                    class="form-control"
                                    maxlength="120"
                                    value="{{ $filters['q'] ?? '' }}"
                                    placeholder="Documento, venta, correlativo o regla..."
                                >
                            </div>
                        </div>
                        <div class="col-12 col-xl-2">
                            <div class="ventas-notas-filter-actions">
                                <a href="{{ $clearUrl }}" class="btn page-btn-soft btn-icon-only" title="Limpiar filtros" aria-label="Limpiar filtros">
                                    <i class="bi bi-eraser" aria-hidden="true"></i>
                                </a>
                                <button type="submit" class="btn page-btn-primary btn-icon-only" title="Aplicar filtros" aria-label="Aplicar filtros">
                                    <i class="bi bi-funnel" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </details>

        <details class="ventas-notas-disclosure">
            <summary class="ventas-notas-disclosure-summary">
                <span><i class="bi bi-speedometer2" aria-hidden="true"></i> Indicadores</span>
                <i class="bi bi-chevron-down ventas-notas-disclosure-icon" aria-hidden="true"></i>
            </summary>
            <div class="ventas-notas-disclosure-body">
                <div class="ventas-notas-summary">
                    <div class="ventas-notas-summary-item">
                        <span class="ventas-notas-summary-icon ventas-igtf-summary-icon" aria-hidden="true"><i class="bi bi-percent"></i></span>
                        <div>
                            <small>Movimientos</small>
                            <strong>{{ $summary['count'] ?? 0 }}</strong>
                        </div>
                    </div>
                    <div class="ventas-notas-summary-item">
                        <span class="ventas-notas-summary-icon is-neutral" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                        <div>
                            <small>Desde ventas</small>
                            <strong>{{ $summary['sales_count'] ?? 0 }}</strong>
                        </div>
                    </div>
                    <div class="ventas-notas-summary-item">
                        <span class="ventas-notas-summary-icon is-credit" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <small>Reglas activas</small>
                            <strong>{{ $summary['rules_active'] ?? 0 }} / {{ $summary['rules_total'] ?? 0 }}</strong>
                        </div>
                    </div>
                    <div class="ventas-notas-summary-item">
                        <span class="ventas-notas-summary-icon is-warning" aria-hidden="true"><i class="bi bi-graph-up-arrow"></i></span>
                        <div>
                            <small>Tasa ponderada</small>
                            <strong>{{ $summary['weighted_rate_label'] ?? 'N/D' }}</strong>
                        </div>
                    </div>
                    <div class="ventas-notas-summary-item">
                        <span class="ventas-notas-summary-icon is-debit" aria-hidden="true"><i class="bi bi-cash-coin"></i></span>
                        <div>
                            <small>Total IGTF</small>
                            <strong>{{ $summary['total_igtf_label'] ?? '0,00' }}</strong>
                            @if (!empty($summary['total_igtf_equivalences']))
                                <span class="ventas-notas-summary-equivalences">{{ implode(' | ', $summary['total_igtf_equivalences']) }}</span>
                            @endif
                        </div>
                    </div>
                    @foreach (($summary['currency_totals'] ?? []) as $currencyTotal)
                        <div class="ventas-notas-summary-item">
                            <span class="ventas-notas-summary-icon ventas-igtf-summary-icon" aria-hidden="true"><i class="bi bi-currency-exchange"></i></span>
                            <div>
                                <small>{{ $currencyTotal['moneda'] }} | {{ $currencyTotal['count'] }} mov.</small>
                                <strong>{{ $currencyTotal['amount_label'] }}</strong>
                                @if (!empty($currencyTotal['amount_equivalences']))
                                    <span class="ventas-notas-summary-equivalences">{{ implode(' | ', $currencyTotal['amount_equivalences']) }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </details>

        @if ($hasRows)
            <div class="products-table-wrap ventas-notas-table-wrap d-none d-lg-block">
                <table class="table products-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Documento</th>
                            <th>Regla</th>
                            <th>Moneda</th>
                            <th>Base</th>
                            <th>%</th>
                            <th>IGTF</th>
                            <th>Origen</th>
                            <th class="text-end master-actions-col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td><span class="ventas-notas-date">{{ $row['fecha'] }}</span></td>
                                <td>
                                    <strong>{{ $row['documento_label'] }}</strong>
                                    <div class="small text-muted">{{ $row['venta_label'] }}</div>
                                </td>
                                <td>
                                    <strong>{{ $row['regla_nombre'] }}</strong>
                                    <div class="small text-muted">{{ $row['sucursal_label'] }}</div>
                                </td>
                                <td><span class="ventas-igtf-currency">{{ $row['moneda'] }}</span></td>
                                <td>{{ $row['base_label'] }}</td>
                                <td><span class="ventas-igtf-rate-chip">{{ $row['porcentaje_label'] }}</span></td>
                                <td>
                                    <strong class="ventas-notas-amount">{{ $row['monto_label'] }}</strong>
                                    @if (!empty($row['equivalencias']))
                                        <div class="small text-muted">{{ implode(' | ', $row['equivalencias']) }}</div>
                                    @endif
                                </td>
                                <td><span class="ventas-igtf-source-chip is-{{ $row['source_tone'] }}">{{ $row['source_label'] }}</span></td>
                                <td class="text-end master-actions-col">
                                    <button
                                        type="button"
                                        class="btn btn-sm master-action-btn master-action-btn-edit js-ventas-igtf-detail"
                                        title="Ver detalle"
                                        aria-label="Ver detalle"
                                        data-fecha="{{ $row['fecha'] }}"
                                        data-documento="{{ $row['documento_label'] }}"
                                        data-venta="{{ $row['venta_label'] }}"
                                        data-regla="{{ $row['regla_nombre'] }}"
                                        data-sucursal="{{ $row['sucursal_label'] }}"
                                        data-moneda="{{ $row['moneda'] }}"
                                        data-base="{{ $row['base_label'] }}"
                                        data-porcentaje="{{ $row['porcentaje_label'] }}"
                                        data-monto="{{ $row['monto_label'] }}"
                                        data-equivalencias="{{ implode(' | ', $row['equivalencias'] ?? []) }}"
                                        data-estado="{{ $row['estado_label'] }}"
                                        data-origen="{{ $row['source_label'] }}"
                                    >
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="products-mobile-cards ventas-notas-mobile-list d-lg-none">
                @foreach ($rows as $row)
                    <article class="products-mobile-card ventas-notas-mobile-card">
                        <div class="ventas-notas-mobile-head">
                            <div>
                                <h3 class="ventas-notas-mobile-title">{{ $row['documento_label'] }}</h3>
                                <div class="ventas-notas-mobile-meta small">{{ $row['fecha'] }} | {{ $row['sucursal_label'] }}</div>
                            </div>
                            <span class="ventas-igtf-source-chip is-{{ $row['source_tone'] }}">{{ $row['source_label'] }}</span>
                        </div>
                        <div class="row g-2 small">
                            <div class="col-6">
                                <span class="text-muted d-block">Regla</span>
                                <strong>{{ $row['regla_nombre'] }}</strong>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block">Porcentaje</span>
                                <strong>{{ $row['porcentaje_label'] }}</strong>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block">Base</span>
                                <strong>{{ $row['base_label'] }}</strong>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block">IGTF</span>
                                <strong class="ventas-notas-mobile-amount">{{ $row['monto_label'] }}</strong>
                            </div>
                        </div>
                        @if (!empty($row['equivalencias']))
                            <p class="ventas-notas-mobile-meta small mb-0 mt-2">{{ implode(' | ', $row['equivalencias']) }}</p>
                        @endif
                        <div class="ventas-notas-mobile-actions">
                            <button
                                type="button"
                                class="btn btn-sm master-action-btn master-action-btn-edit js-ventas-igtf-detail"
                                title="Ver detalle"
                                aria-label="Ver detalle"
                                data-fecha="{{ $row['fecha'] }}"
                                data-documento="{{ $row['documento_label'] }}"
                                data-venta="{{ $row['venta_label'] }}"
                                data-regla="{{ $row['regla_nombre'] }}"
                                data-sucursal="{{ $row['sucursal_label'] }}"
                                data-moneda="{{ $row['moneda'] }}"
                                data-base="{{ $row['base_label'] }}"
                                data-porcentaje="{{ $row['porcentaje_label'] }}"
                                data-monto="{{ $row['monto_label'] }}"
                                data-equivalencias="{{ implode(' | ', $row['equivalencias'] ?? []) }}"
                                data-estado="{{ $row['estado_label'] }}"
                                data-origen="{{ $row['source_label'] }}"
                            >
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
            <x-master-pagination :paginator="$rowPaginator" class="ventas-igtf-pagination" />
        @else
            <div class="ventas-notas-empty">
                <div class="d-flex flex-column align-items-center gap-2">
                    <span class="ventas-notas-empty-icon ventas-igtf-empty-icon" aria-hidden="true">
                        <i class="bi bi-percent"></i>
                    </span>
                    <h2 class="ventas-notas-empty-title">No hay movimientos IGTF para los filtros aplicados</h2>
                    <p class="ventas-notas-empty-text mb-0">
                        Ajusta el rango de fechas o valida que existan ventas con IGTF aplicado.
                    </p>
                </div>
            </div>
        @endif
    </article>
</section>

<div class="modal fade ventas-igtf-modal" id="ventasIgtfDetailModal" tabindex="-1" aria-labelledby="ventasIgtfDetailModalLabel" aria-hidden="true" data-bis-frame-overlay="contained">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="ventas-igtf-modal-kicker mb-1">Detalle fiscal</p>
                    <h2 class="modal-title fs-5" id="ventasIgtfDetailModalLabel">Movimiento IGTF</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="ventas-igtf-detail-hero">
                    <span class="ventas-igtf-detail-icon" aria-hidden="true"><i class="bi bi-percent"></i></span>
                    <div>
                        <small>IGTF calculado</small>
                        <strong data-igtf-detail-field="monto">0,00</strong>
                        <span data-igtf-detail-field="equivalencias">Sin equivalencias disponibles</span>
                    </div>
                </div>
                <div class="ventas-igtf-detail-grid">
                    <div class="ventas-igtf-detail-item">
                        <small>Fecha</small>
                        <strong data-igtf-detail-field="fecha">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Documento</small>
                        <strong data-igtf-detail-field="documento">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Venta</small>
                        <strong data-igtf-detail-field="venta">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Regla</small>
                        <strong data-igtf-detail-field="regla">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Sucursal</small>
                        <strong data-igtf-detail-field="sucursal">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Moneda</small>
                        <strong data-igtf-detail-field="moneda">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Base</small>
                        <strong data-igtf-detail-field="base">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Porcentaje</small>
                        <strong data-igtf-detail-field="porcentaje">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Estado</small>
                        <strong data-igtf-detail-field="estado">N/D</strong>
                    </div>
                    <div class="ventas-igtf-detail-item">
                        <small>Origen</small>
                        <strong data-igtf-detail-field="origen">N/D</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn page-btn-soft btn-icon-only" data-bs-dismiss="modal" title="Cerrar" aria-label="Cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
