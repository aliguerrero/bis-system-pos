<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trim((string) ($title ?? 'Reporte de cierre de caja')) }}</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f3f6fb;
            --card: #ffffff;
            --line: #dbe2ef;
            --ink: #122033;
            --muted: #5d6a7d;
            --accent: #0f766e;
            --danger: #b91c1c;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font: 14px/1.45 "Segoe UI", Arial, sans-serif;
        }
        .report-shell {
            width: min(1100px, calc(100% - 2rem));
            margin: 1rem auto 2rem;
            display: grid;
            gap: 1rem;
        }
        .report-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 1rem 1.1rem;
            box-shadow: 0 16px 34px rgba(15, 23, 42, 0.08);
        }
        .report-hero {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: flex-start;
        }
        .report-hero h1 {
            margin: 0 0 .2rem;
            font-size: 1.5rem;
        }
        .report-hero p, .report-hero small { margin: 0; color: var(--muted); }
        .report-actions { display: flex; gap: .75rem; flex-wrap: wrap; }
        .report-btn {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .7rem .9rem;
            border-radius: 12px;
            border: 1px solid var(--line);
            text-decoration: none;
            color: var(--ink);
            background: #f8fafc;
        }
        .report-btn:hover { background: #eef2f7; }
        .report-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .9rem;
        }
        .report-stat span,
        .report-section-head small { color: var(--muted); }
        .report-stat strong {
            display: block;
            margin-top: .35rem;
            font-size: 1.1rem;
        }
        .report-two-col {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        .report-section-head {
            display: flex;
            justify-content: space-between;
            gap: .75rem;
            align-items: baseline;
            margin-bottom: .8rem;
        }
        .report-section-head h2 {
            margin: 0;
            font-size: 1rem;
        }
        .report-list {
            display: grid;
            gap: .7rem;
        }
        .report-row {
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: .8rem .9rem;
            display: flex;
            justify-content: space-between;
            gap: .8rem;
            align-items: flex-start;
        }
        .report-row p, .report-row small {
            margin: 0;
        }
        .report-row small { color: var(--muted); display: block; }
        .report-row strong { white-space: nowrap; }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: .95rem;
        }
        .report-table th,
        .report-table td {
            padding: .7rem .6rem;
            border-bottom: 1px solid var(--line);
            text-align: left;
            vertical-align: top;
        }
        .report-table th { color: var(--muted); font-weight: 600; }
        .report-table td:last-child,
        .report-table th:last-child { text-align: right; }
        .report-diff-negative { color: var(--danger); }
        .report-diff-positive { color: var(--accent); }
        .report-notes {
            display: grid;
            gap: .75rem;
        }
        @media (max-width: 980px) {
            .report-grid,
            .report-two-col { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 680px) {
            .report-shell { width: min(100%, calc(100% - 1rem)); }
            .report-hero,
            .report-grid,
            .report-two-col { grid-template-columns: 1fr; display: grid; }
        }
        @media print {
            body { background: #fff; }
            .report-shell { width: 100%; margin: 0; }
            .report-card { box-shadow: none; break-inside: avoid; }
            .report-actions { display: none; }
        }
    </style>
</head>
@php
    $summary = is_array($summary ?? null) ? $summary : [];
    $opening = is_array($summary['apertura'] ?? null) ? $summary['apertura'] : [];
    $totals = is_array($summary['totales'] ?? null) ? $summary['totales'] : [];
    $methods = is_array($summary['totales_por_metodo'] ?? null) ? $summary['totales_por_metodo'] : [];
    $arqueo = is_array($summary['arqueo'] ?? null) ? $summary['arqueo'] : [];
    $facturas = is_array($summary['facturas'] ?? null) ? $summary['facturas'] : [];
@endphp
<body>
    <main class="report-shell">
        <section class="report-card report-hero">
            <div>
                <h1>{{ trim((string) ($title ?? 'Reporte de cierre de caja')) }}</h1>
                <p>{{ trim((string) ($company['nombre_comercial'] ?? 'Empresa')) }}</p>
                <small>Sesion #{{ (int) ($summary['sesion_id'] ?? 0) }} · {{ trim((string) ($summary['cerrada_en'] ?? $summary['abierta_en'] ?? '')) }}</small>
            </div>
            @if (empty($embedded))
                <div class="report-actions">
                    <a class="report-btn" href="{{ request()->fullUrlWithQuery(['download' => 1]) }}">Descargar HTML</a>
                    <button class="report-btn" type="button" onclick="window.print()">Imprimir</button>
                </div>
            @endif
        </section>

        <section class="report-card">
            <div class="report-grid">
                <article class="report-stat">
                    <span>Sesion</span>
                    <strong>#{{ (int) ($summary['sesion_id'] ?? 0) }}</strong>
                </article>
                <article class="report-stat">
                    <span>Apertura total</span>
                    <strong>VES {{ number_format((float) ($opening['total_ves'] ?? 0), 2, ',', '.') }}</strong>
                </article>
                <article class="report-stat">
                    <span>Neto operacion</span>
                    <strong>VES {{ number_format((float) ($totals['neto_operacion_ves'] ?? 0), 2, ',', '.') }}</strong>
                </article>
                <article class="report-stat">
                    <span>Diferencia total</span>
                    <strong>VES {{ number_format((float) ($totals['diferencia_total_ves'] ?? 0), 2, ',', '.') }}</strong>
                </article>
            </div>
        </section>

        <section class="report-two-col">
            <article class="report-card">
                <div class="report-section-head">
                    <h2>Resumen general</h2>
                    <small>{{ trim((string) ($summary['equipo_label'] ?? $summary['equipo_codigo'] ?? '')) }}</small>
                </div>
                <div class="report-list">
                    <div class="report-row"><div><p>Abierta</p><small>{{ trim((string) ($summary['abierta_en'] ?? 'N/D')) }}</small></div><strong>{{ trim((string) ($summary['usuario_apertura_nombre'] ?? 'N/D')) }}</strong></div>
                    <div class="report-row"><div><p>Cerrada</p><small>{{ trim((string) ($summary['cerrada_en'] ?? 'N/D')) }}</small></div><strong>{{ trim((string) ($summary['usuario_cierre_nombre'] ?? 'N/D')) }}</strong></div>
                    <div class="report-row"><div><p>Facturas emitidas</p><small>Pagos registrados: {{ (int) ($totals['pagos_registrados'] ?? 0) }}</small></div><strong>{{ (int) ($totals['facturas_emitidas'] ?? 0) }}</strong></div>
                    <div class="report-row"><div><p>Cobros totales</p><small>Cambio total: VES {{ number_format((float) ($totals['cambios_total_ves'] ?? 0), 2, ',', '.') }}</small></div><strong>VES {{ number_format((float) ($totals['cobros_total_ves'] ?? 0), 2, ',', '.') }}</strong></div>
                </div>
            </article>

            <article class="report-card">
                <div class="report-section-head">
                    <h2>Montos de apertura</h2>
                    <small>Total VES {{ number_format((float) ($opening['total_ves'] ?? 0), 2, ',', '.') }}</small>
                </div>
                <div class="report-list">
                    @forelse ((array) ($opening['detalles'] ?? []) as $row)
                        <div class="report-row">
                            <div>
                                <p>{{ trim((string) ($row['nombre'] ?? 'Metodo')) }}</p>
                                <small>Equiv. VES {{ number_format((float) ($row['monto_ves'] ?? 0), 2, ',', '.') }}</small>
                            </div>
                            <strong>{{ trim((string) ($row['moneda'] ?? 'VES')) }} {{ number_format((float) ($row['monto'] ?? 0), 2, ',', '.') }}</strong>
                        </div>
                    @empty
                        <div class="report-row"><div><p>Sin montos</p><small>No hubo apertura declarada por metodo.</small></div><strong>0</strong></div>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="report-two-col">
            <article class="report-card">
                <div class="report-section-head">
                    <h2>Totales por medio</h2>
                    <small>Cobros, cambio y neto por moneda del metodo</small>
                </div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Metodo</th>
                            <th>Moneda</th>
                            <th>Cobros</th>
                            <th>Cambio</th>
                            <th>Neto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($methods as $row)
                            @php
                                $methodCurrency = trim((string) ($row['moneda'] ?? 'VES'));
                                $methodPayments = array_key_exists('cobros', (array) $row) ? (float) ($row['cobros'] ?? 0) : (float) ($row['cobros_ves'] ?? 0);
                                $methodChanges = array_key_exists('cambios', (array) $row) ? (float) ($row['cambios'] ?? 0) : (float) ($row['cambios_ves'] ?? 0);
                                $methodNet = array_key_exists('neto', (array) $row) ? (float) ($row['neto'] ?? 0) : (float) ($row['neto_ves'] ?? 0);
                            @endphp
                            <tr>
                                <td>{{ trim((string) ($row['label'] ?? $row['nombre'] ?? 'Metodo')) }}</td>
                                <td>{{ $methodCurrency }}</td>
                                <td>{{ $methodCurrency }} {{ number_format($methodPayments, 2, ',', '.') }}</td>
                                <td>{{ $methodCurrency }} {{ number_format($methodChanges, 2, ',', '.') }}</td>
                                <td>{{ $methodCurrency }} {{ number_format($methodNet, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Sin movimientos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </article>

            <article class="report-card">
                <div class="report-section-head">
                    <h2>Arqueo</h2>
                    <small>Tasa USD/VES cierre: {{ trim((string) ($summary['tasa_cierre_usd_ves_label'] ?? 'N/D')) }}</small>
                </div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Saldo</th>
                            <th>Teorico</th>
                            <th>Declarado</th>
                            <th>Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($arqueo as $row)
                            @php $difference = (float) ($row['diferencia_ves'] ?? 0); @endphp
                            <tr>
                                <td>{{ trim((string) ($row['nombre'] ?? 'Saldo')) }}</td>
                                <td>{{ trim((string) ($row['moneda'] ?? 'VES')) }} {{ number_format((float) ($row['monto_teorico'] ?? 0), 2, ',', '.') }}</td>
                                <td>{{ trim((string) ($row['moneda'] ?? 'VES')) }} {{ number_format((float) ($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0), 2, ',', '.') }}</td>
                                <td class="{{ $difference < 0 ? 'report-diff-negative' : ($difference > 0 ? 'report-diff-positive' : '') }}">VES {{ number_format($difference, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Sin filas de arqueo disponibles.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </article>
        </section>

        <section class="report-card">
            <div class="report-section-head">
                <h2>Facturas emitidas</h2>
                <small>{{ count($facturas) }} documentos</small>
            </div>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th>Total VES</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($facturas as $row)
                        <tr>
                            <td>{{ trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))) }}</td>
                            <td>{{ trim((string) ($row['cliente'] ?? 'Cliente no disponible')) }}</td>
                            <td>{{ trim((string) ($row['fecha_label'] ?? 'N/D')) }}</td>
                            <td>VES {{ number_format((float) ($row['total_ves'] ?? 0), 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No hay facturas emitidas en esta sesion.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="report-card">
            <div class="report-section-head">
                <h2>Observaciones</h2>
                <small>Notas registradas durante el arqueo</small>
            </div>
            <div class="report-notes">
                <div><strong>Apertura:</strong> {{ trim((string) ($summary['observaciones_apertura'] ?? 'Sin observacion')) }}</div>
                <div><strong>Cierre:</strong> {{ trim((string) ($summary['observaciones_cierre'] ?? 'Sin observacion')) }}</div>
            </div>
        </section>
    </main>
</body>
</html>
