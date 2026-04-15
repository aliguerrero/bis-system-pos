@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
@php
    $isReady = count($accounts ?? []) > 0;
    $topTarget = request()->boolean('embed') ? '_top' : '_self';
    $embedParams = request()->boolean('embed') ? ['embed' => 1] : [];
    $refreshUrl = route('ventas.notas.index', array_merge(request()->query(), $embedParams));
    $clearUrl = route('ventas.notas.index', $embedParams);
@endphp

<section class="page-hero">
    <div>
        <p class="page-kicker mb-2">Ventas</p>
        <h1 class="page-title mb-2">Notas de credito y debito</h1>
        <p class="page-description mb-0">
            Control operativo de egresos, reintegros y ajustes sobre cuentas financieras.
        </p>
    </div>
</section>

<section
    id="ventas-notas-app"
    class="products-layout ventas-notas-page"
    data-accounts='@json($accounts)'
    data-is-embed="{{ request()->boolean('embed') ? '1' : '0' }}"
    data-bis-frame-modal-mode="contained"
>
    @if ($flashSuccess)
        <div class="alert alert-success ventas-notas-alert" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-check-circle-fill mt-1" aria-hidden="true"></i>
                <div>{{ $flashSuccess }}</div>
            </div>
        </div>
    @endif

    @if ($flashError)
        <div class="alert alert-danger ventas-notas-alert" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-octagon-fill mt-1" aria-hidden="true"></i>
                <div>{{ $flashError }}</div>
            </div>
        </div>
    @endif

    @if (! $isReady)
        <article class="products-card ventas-notas-card">
            <div class="ventas-notas-empty-state">
                <div class="ventas-notas-empty-copy">
                    <span class="ventas-notas-empty-icon" aria-hidden="true">
                        <i class="bi bi-bank2"></i>
                    </span>
                    <div>
                        <p class="ventas-notas-empty-kicker mb-2">Configuracion requerida</p>
                        <h2 class="ventas-notas-empty-title">Antes de registrar notas debes crear una cuenta financiera</h2>
                        <p class="ventas-notas-empty-text mb-0">
                            Esta vista mueve saldo real por cuenta. Crea al menos una cuenta financiera activa para registrar creditos y debitos.
                        </p>
                    </div>
                </div>
                <div class="ventas-notas-empty-actions">
                    <a href="{{ $configAccountsUrl }}" target="{{ $topTarget }}" class="btn page-btn-primary">
                        <i class="bi bi-bank me-1" aria-hidden="true"></i>
                        Abrir cuentas financieras
                    </a>
                </div>
            </div>
        </article>
    @endif

    <article class="products-card ventas-notas-card">
        <header class="products-toolbar ventas-notas-toolbar">
            <div class="products-toolbar-main ventas-notas-toolbar-main">
                <div>
                    <p class="ventas-notas-toolbar-kicker mb-2">Tesoreria operativa</p>
                    <h2 class="ventas-notas-toolbar-title mb-0">
                        Registro y consulta de movimientos. Las notas de credito suman saldo y las de debito descuentan saldo sobre cuentas financieras.
                    </h2>
                </div>
                <div class="ventas-toolbar-action-cluster products-toolbar-actions ventas-notas-toolbar-cluster" role="group" aria-label="Acciones de notas">
                    <a href="{{ $refreshUrl }}" class="btn page-btn-soft btn-icon-only" title="Actualizar" aria-label="Actualizar">
                        <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                    </a>
                    <button type="button" class="btn page-btn-soft btn-icon-only js-ventas-notas-fullscreen" title="Pantalla completa" aria-label="Pantalla completa" aria-pressed="false">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="btn page-btn-primary btn-icon-only"
                        data-bs-toggle="modal"
                        data-bs-target="#ventasNotaCreateModal"
                        title="Nueva nota"
                        aria-label="Nueva nota"
                        {{ $isReady ? '' : 'disabled' }}
                    >
                        <i class="bi bi-plus-circle" aria-hidden="true"></i>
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
                <form method="GET" action="{{ route('ventas.notas.index') }}" class="ventas-notas-filters mb-4">
                    @if (request()->boolean('embed'))
                        <input type="hidden" name="embed" value="1">
                    @endif
                    <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-2">
                            <label for="ventas_notas_sucursal" class="form-label">Sucursal</label>
                            <select id="ventas_notas_sucursal" name="sucursal_id" class="form-select">
                                <option value="0">Todas</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch['id'] }}" {{ (int) ($filters['sucursal_id'] ?? 0) === (int) $branch['id'] ? 'selected' : '' }}>
                                        {{ $branch['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2">
                            <label for="ventas_notas_tipo" class="form-label">Tipo</label>
                            <select id="ventas_notas_tipo" name="tipo" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($tipoOptions as $key => $label)
                                    <option value="{{ $key }}" {{ (string) ($filters['tipo'] ?? '') === (string) $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-6 col-xl-2">
                            <label for="ventas_notas_estado" class="form-label">Estado</label>
                            <select id="ventas_notas_estado" name="estado" class="form-select">
                                @foreach ($estadoOptions as $key => $label)
                                    <option value="{{ $key }}" {{ (string) ($filters['estado'] ?? 'todos') === (string) $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-xl-2">
                            <label for="ventas_notas_categoria" class="form-label">Categoria</label>
                            <select id="ventas_notas_categoria" name="categoria" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($categoryOptions as $key => $label)
                                    <option value="{{ $key }}" {{ (string) ($filters['categoria'] ?? '') === (string) $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-xl-2">
                            <label for="ventas_notas_cuenta" class="form-label">Cuenta</label>
                            <select id="ventas_notas_cuenta" name="cuenta_financiera_id" class="form-select">
                                <option value="0">Todas</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account['id'] }}" {{ (int) ($filters['cuenta_financiera_id'] ?? 0) === (int) $account['id'] ? 'selected' : '' }}>
                                        {{ $account['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label for="ventas_notas_desde" class="form-label">Desde</label>
                            <input id="ventas_notas_desde" type="date" name="desde" class="form-control" value="{{ $filters['desde'] ?? '' }}">
                        </div>
                        <div class="col-6 col-md-4 col-xl-2">
                            <label for="ventas_notas_hasta" class="form-label">Hasta</label>
                            <input id="ventas_notas_hasta" type="date" name="hasta" class="form-control" value="{{ $filters['hasta'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-4 col-xl-4">
                            <label for="ventas_notas_q" class="form-label">Buscar</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                                <input
                                    id="ventas_notas_q"
                                    type="search"
                                    name="q"
                                    class="form-control"
                                    maxlength="120"
                                    value="{{ $filters['q'] ?? '' }}"
                                    placeholder="Codigo, motivo, referencia o tercero..."
                                >
                            </div>
                        </div>
                <div class="col-12 col-xl-4">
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
                        <span class="ventas-notas-summary-icon" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
                        <div>
                            <small>Registros</small>
                            <strong>{{ $summary['count'] ?? 0 }}</strong>
                        </div>
                    </div>
                    @foreach (($summary['currency_totals'] ?? []) as $currencyTotal)
                <div class="ventas-notas-summary-item">
                    <span class="ventas-notas-summary-icon is-credit" aria-hidden="true"><i class="bi bi-plus-circle"></i></span>
                    <div>
                        <small>Creditos {{ $currencyTotal['moneda'] ?? '' }}</small>
                        <strong>{{ $currencyTotal['credit_label'] ?? '0,00' }}</strong>
                        @if (! empty($currencyTotal['credit_equivalences']))
                            <span class="ventas-notas-summary-equivalences">{{ implode(' | ', $currencyTotal['credit_equivalences']) }}</span>
                        @endif
                    </div>
                </div>
                <div class="ventas-notas-summary-item">
                    <span class="ventas-notas-summary-icon is-debit" aria-hidden="true"><i class="bi bi-dash-circle"></i></span>
                    <div>
                        <small>Debitos {{ $currencyTotal['moneda'] ?? '' }}</small>
                        <strong>{{ $currencyTotal['debit_label'] ?? '0,00' }}</strong>
                        @if (! empty($currencyTotal['debit_equivalences']))
                            <span class="ventas-notas-summary-equivalences">{{ implode(' | ', $currencyTotal['debit_equivalences']) }}</span>
                        @endif
                    </div>
                </div>
                @php
                    $netTone = (string) ($currencyTotal['net_tone'] ?? 'neutral');
                    $netIconClass = $netTone === 'positive' ? 'is-credit' : ($netTone === 'negative' ? 'is-debit' : 'is-neutral');
                @endphp
                <div class="ventas-notas-summary-item">
                    <span class="ventas-notas-summary-icon {{ $netIconClass }}" aria-hidden="true"><i class="bi bi-arrow-left-right"></i></span>
                    <div>
                        <small>Balance {{ $currencyTotal['moneda'] ?? '' }}</small>
                        <strong>{{ $currencyTotal['net_label'] ?? '0,00' }}</strong>
                        @if (! empty($currencyTotal['net_equivalences']))
                            <span class="ventas-notas-summary-equivalences">{{ implode(' | ', $currencyTotal['net_equivalences']) }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
            <div class="ventas-notas-summary-item">
                <span class="ventas-notas-summary-icon is-warning" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></span>
                <div>
                    <small>Cuentas en negativo</small>
                    <strong>{{ $summary['negative_accounts'] ?? 0 }} / {{ $summary['active_accounts'] ?? 0 }}</strong>
                </div>
                    </div>
                </div>
            </div>
        </details>

            @if (count($rows) > 0)
                <div class="products-table-wrap ventas-notas-table-wrap d-none d-lg-block">
                    <div class="table-responsive">
                        <table class="table products-table align-middle table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Codigo / motivo</th>
                                    <th>Cuenta</th>
                                    <th>Tipo</th>
                                    <th>Monto base</th>
                                    <th>Equivalencias</th>
                                    <th>Estado</th>
                                    <th class="text-end master-actions-col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    @php
                                        $typeBadge = ($row['tipo'] ?? '') === 'credito' ? 'text-bg-success' : 'text-bg-danger';
                                        $statusBadge = ($row['estado'] ?? '') === 'anulada' ? 'text-bg-secondary' : 'text-bg-primary';
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            <div class="fw-semibold">{{ $row['fecha_operacion'] }}</div>
                                            @if (! empty($row['anulada_en']))
                                                <div class="small text-muted">Anulada: {{ $row['anulada_en'] }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $row['codigo'] ?: 'Sin codigo' }}</div>
                                            <div>{{ $row['motivo'] ?: 'Sin motivo' }}</div>
                                            <div class="small text-muted">
                                                {{ $row['categoria_label'] }}
                                                @if (! empty($row['referencia']))
                                                    | Ref. {{ $row['referencia'] }}
                                                @endif
                                                @if (! empty($row['tercero']))
                                                    | {{ $row['tercero'] }}
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $row['cuenta_nombre'] }}</div>
                                            <div class="small text-muted">{{ $row['cuenta_institucion'] ?: $row['cuenta_moneda'] }}</div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $typeBadge }}">{{ $row['tipo_label'] }}</span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $row['monto_label'] }} {{ $row['moneda'] }}</div>
                                            <div class="small text-muted">Saldo actual: {{ $row['cuenta_saldo_actual_label'] }} {{ $row['cuenta_moneda'] }}</div>
                                        </td>
                                        <td>
                                            <div class="small">USD: <span class="fw-semibold">{{ $row['monto_usd_label'] }}</span></div>
                                            <div class="small">VES: <span class="fw-semibold">{{ $row['monto_ves_label'] }}</span></div>
                                            <div class="small text-muted">Tasa: {{ $row['tasa_ves_label'] }}</div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $statusBadge }}">{{ $row['estado_label'] }}</span>
                                        </td>
                                        <td class="text-end master-actions-col">
                                            @if ($row['can_cancel'])
                                                <form method="POST" action="{{ route('ventas.notas.cancel', ['nota' => $row['id']]) }}" class="d-inline js-ventas-nota-cancel-form">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm master-action-btn master-action-btn-delete ventas-notas-cancel-action" title="Anular nota" aria-label="Anular nota">
                                                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="small text-muted">Sin acciones</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="products-mobile-cards ventas-notas-mobile-list d-lg-none">
                    @foreach ($rows as $row)
                        @php
                            $typeBadge = ($row['tipo'] ?? '') === 'credito' ? 'text-bg-success' : 'text-bg-danger';
                            $statusBadge = ($row['estado'] ?? '') === 'anulada' ? 'text-bg-secondary' : 'text-bg-primary';
                        @endphp
                        <article class="products-mobile-card ventas-notas-mobile-card">
                                <div class="d-flex justify-content-between gap-3 mb-3">
                                    <div>
                                        <h3 class="ventas-notas-mobile-title">{{ $row['codigo'] ?: 'Sin codigo' }}</h3>
                                        <div class="ventas-notas-mobile-meta small">{{ $row['fecha_operacion'] }}</div>
                                    </div>
                                    <div class="d-flex flex-column align-items-end gap-2">
                                        <span class="badge {{ $typeBadge }}">{{ $row['tipo_label'] }}</span>
                                        <span class="badge {{ $statusBadge }}">{{ $row['estado_label'] }}</span>
                                    </div>
                                </div>
                                <p class="mb-2 fw-semibold">{{ $row['motivo'] ?: 'Sin motivo' }}</p>
                                <div class="small text-muted mb-1">{{ $row['categoria_label'] }}</div>
                                <div class="small text-muted mb-3">
                                    {{ $row['cuenta_nombre'] }} | {{ $row['cuenta_moneda'] }}
                                </div>

                                <div class="row g-2 small mb-3">
                                    <div class="col-6">
                                        <div class="text-muted">Monto base</div>
                                        <div class="fw-semibold">{{ $row['monto_label'] }} {{ $row['moneda'] }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted">Saldo actual</div>
                                        <div class="fw-semibold">{{ $row['cuenta_saldo_actual_label'] }} {{ $row['cuenta_moneda'] }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted">USD</div>
                                        <div class="fw-semibold">{{ $row['monto_usd_label'] }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted">VES</div>
                                        <div class="fw-semibold">{{ $row['monto_ves_label'] }}</div>
                                    </div>
                                </div>

                                @if ($row['can_cancel'])
                                    <form method="POST" action="{{ route('ventas.notas.cancel', ['nota' => $row['id']]) }}" class="ventas-notas-mobile-actions js-ventas-nota-cancel-form">
                                        @csrf
                                        <button type="submit" class="btn btn-sm master-action-btn master-action-btn-delete ventas-notas-cancel-action" title="Anular nota" aria-label="Anular nota">
                                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                        </article>
                    @endforeach
                </div>
                <x-master-pagination :paginator="$rowPaginator" class="ventas-notas-pagination" />
            @else
                <div class="ventas-notas-empty">
                    <div class="mb-3">
                        <span class="ventas-notas-empty-icon" aria-hidden="true">
                            <i class="bi bi-journal-x"></i>
                        </span>
                    </div>
                    <h2 class="ventas-notas-empty-title">No hay notas para los filtros aplicados</h2>
                    <p class="ventas-notas-empty-text mb-4">
                        Ajusta la busqueda o registra tu primera nota para empezar a mover saldo sobre cuentas financieras.
                    </p>
                    <div class="ventas-notas-empty-actions justify-content-center">
                            <a href="{{ $clearUrl }}" class="btn page-btn-soft btn-icon-only" title="Limpiar filtros" aria-label="Limpiar filtros">
                                <i class="bi bi-eraser" aria-hidden="true"></i>
                            </a>
                            <button
                                type="button"
                                class="btn page-btn-primary btn-icon-only"
                                data-bs-toggle="modal"
                                data-bs-target="#ventasNotaCreateModal"
                                title="Registrar nota"
                                aria-label="Registrar nota"
                                {{ $isReady ? '' : 'disabled' }}
                            >
                                <i class="bi bi-plus-circle" aria-hidden="true"></i>
                            </button>
                    </div>
                </div>
            @endif
    </article>
</section>

<div class="modal fade ventas-notas-modal" id="ventasNotaCreateModal" tabindex="-1" aria-labelledby="ventasNotaCreateModalLabel" aria-hidden="true" data-bis-frame-overlay="contained">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ventasNotaCreateModalLabel">Registrar nota de credito o debito</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="{{ route('ventas.notas.store') }}" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_tipo" class="form-label">Tipo de nota</label>
                            <select id="ventas_nota_tipo" name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                                <option value="">Selecciona una opcion...</option>
                                @foreach ($tipoOptions as $key => $label)
                                    <option value="{{ $key }}" {{ old('tipo') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback @error('tipo') d-block @enderror">@error('tipo'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_categoria" class="form-label">Categoria operativa</label>
                            <select id="ventas_nota_categoria" name="categoria" class="form-select @error('categoria') is-invalid @enderror" required>
                                <option value="">Selecciona una categoria...</option>
                                @foreach ($categoryOptions as $key => $label)
                                    <option value="{{ $key }}" {{ old('categoria') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback @error('categoria') d-block @enderror">@error('categoria'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_fecha" class="form-label">Fecha de operacion</label>
                            <input
                                id="ventas_nota_fecha"
                                type="datetime-local"
                                name="fecha_operacion"
                                class="form-control @error('fecha_operacion') is-invalid @enderror"
                                value="{{ old('fecha_operacion', now()->format('Y-m-d\TH:i')) }}"
                            >
                            <div class="invalid-feedback @error('fecha_operacion') d-block @enderror">@error('fecha_operacion'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_sucursal" class="form-label">Sucursal</label>
                            <select id="ventas_nota_sucursal" name="sucursal_id" class="form-select @error('sucursal_id') is-invalid @enderror">
                                <option value="">Sin sucursal especifica</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch['id'] }}" {{ (string) old('sucursal_id') === (string) $branch['id'] ? 'selected' : '' }}>
                                        {{ $branch['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback @error('sucursal_id') d-block @enderror">@error('sucursal_id'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12">
                            <label for="ventas_nota_cuenta" class="form-label">Cuenta financiera</label>
                            <select id="ventas_nota_cuenta" name="cuenta_financiera_id" class="form-select js-ventas-nota-account @error('cuenta_financiera_id') is-invalid @enderror" required>
                                <option value="">Selecciona una cuenta...</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account['id'] }}" {{ (string) old('cuenta_financiera_id') === (string) $account['id'] ? 'selected' : '' }}>
                                        {{ $account['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback @error('cuenta_financiera_id') d-block @enderror">@error('cuenta_financiera_id'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-info ventas-notas-currency-hint mb-0 js-ventas-nota-currency-hint" role="alert">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Selecciona una cuenta para ver moneda y saldo disponible.
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_monto" class="form-label">Monto</label>
                            <input
                                id="ventas_nota_monto"
                                type="number"
                                name="monto"
                                class="form-control @error('monto') is-invalid @enderror"
                                step="0.01"
                                min="0.01"
                                max="999999999999.99"
                                value="{{ old('monto') }}"
                                required
                            >
                            <div class="invalid-feedback @error('monto') d-block @enderror">@error('monto'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_tercero" class="form-label">Tercero</label>
                            <input
                                id="ventas_nota_tercero"
                                type="text"
                                name="tercero"
                                class="form-control @error('tercero') is-invalid @enderror"
                                maxlength="160"
                                value="{{ old('tercero') }}"
                                placeholder="Proveedor, organismo o referencia humana"
                            >
                            <div class="invalid-feedback @error('tercero') d-block @enderror">@error('tercero'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_referencia" class="form-label">Referencia</label>
                            <input
                                id="ventas_nota_referencia"
                                type="text"
                                name="referencia"
                                class="form-control @error('referencia') is-invalid @enderror"
                                maxlength="80"
                                value="{{ old('referencia') }}"
                                placeholder="Planilla, recibo, transferencia..."
                            >
                            <div class="invalid-feedback @error('referencia') d-block @enderror">@error('referencia'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ventas_nota_motivo" class="form-label">Motivo</label>
                            <input
                                id="ventas_nota_motivo"
                                type="text"
                                name="motivo"
                                class="form-control @error('motivo') is-invalid @enderror"
                                maxlength="255"
                                value="{{ old('motivo') }}"
                                placeholder="Ej: Pago de impuestos, reintegro, ajuste..."
                                required
                            >
                            <div class="invalid-feedback @error('motivo') d-block @enderror">@error('motivo'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-12">
                            <label for="ventas_nota_descripcion" class="form-label">Descripcion</label>
                            <textarea
                                id="ventas_nota_descripcion"
                                name="descripcion"
                                class="form-control @error('descripcion') is-invalid @enderror"
                                rows="4"
                                maxlength="1200"
                                placeholder="Detalle operativo opcional para auditoria interna."
                            >{{ old('descripcion') }}</textarea>
                            <div class="invalid-feedback @error('descripcion') d-block @enderror">@error('descripcion'){{ $message }}@enderror</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" {{ $isReady ? '' : 'disabled' }}>
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                        Guardar nota
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
