<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reporte de inventario 360</title>
    @php
        $hasViteManifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
    @endphp
    @if ($hasViteManifest)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        @php
            $cssFallbackFiles = glob(public_path('build/assets/app-*.css')) ?: [];
            usort($cssFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $cssFallback = $cssFallbackFiles[0] ?? null;
            $jsFallbackFiles = glob(public_path('build/assets/app-*.js')) ?: [];
            usort($jsFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
            $jsFallback = $jsFallbackFiles[0] ?? null;
        @endphp
        @if (!empty($cssFallback))
            <link rel="stylesheet" href="{{ asset('build/assets/' . basename((string) $cssFallback)) }}">
        @endif
        @if (!empty($jsFallback))
            <script type="module" src="{{ asset('build/assets/' . basename((string) $jsFallback)) }}"></script>
        @endif
    @endif
    <style>
        :root {
            --rip-ink: #102a43;
            --rip-muted: #5d718e;
            --rip-border: #d8e7ee;
            --rip-surface: #ffffff;
            --rip-soft: #f3fbf8;
            --rip-accent: #0f766e;
            --rip-success: #16a34a;
            --rip-warning: #f59e0b;
            --rip-danger: #ef4444;
            --rip-shadow: 0 22px 52px rgba(15, 23, 42, 0.15);
        }

        * { box-sizing: border-box; }

        body.reportes-inventario-preview-page {
            margin: 0;
            background:
                radial-gradient(circle at top left, rgba(20, 184, 166, 0.16), transparent 34%),
                linear-gradient(180deg, #eefbf7 0%, #f7fbff 100%);
            color: var(--rip-ink);
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
        }

        .reportes-inventario-preview-shell {
            min-height: 100vh;
            padding: 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
        }

        .reportes-inventario-preview-toolbar {
            width: min(100%, 1040px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 1.3rem;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(216, 231, 238, 0.95);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.1);
        }

        .reportes-inventario-preview-toolbar small {
            display: block;
            color: var(--rip-muted);
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .reportes-inventario-preview-toolbar strong {
            color: var(--rip-ink);
            font-size: 1rem;
        }

        .reportes-inventario-preview-toolbar-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.55rem;
            flex-wrap: wrap;
        }

        .reportes-inventario-preview-status {
            color: var(--rip-muted);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .reportes-inventario-preview-pages {
            width: min(100%, 210mm);
            display: grid;
            gap: 1rem;
        }

        .reportes-inventario-paper {
            width: 210mm;
            min-height: 297mm;
            background: var(--rip-surface);
            border-radius: 1.45rem;
            box-shadow: var(--rip-shadow);
            padding: 12mm;
            display: flex;
            flex-direction: column;
            gap: 0.82rem;
            position: relative;
            overflow: hidden;
        }

        .reportes-inventario-paper::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 7px;
            background: linear-gradient(90deg, #0f766e, #22c55e 55%, #f59e0b);
        }

        .reportes-inventario-paper-head {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.8fr);
            gap: 1rem;
            align-items: start;
            padding-bottom: 0.78rem;
            border-bottom: 1px solid var(--rip-border);
        }

        .reportes-inventario-paper-head small,
        .reportes-inventario-section-kicker {
            display: block;
            color: var(--rip-muted);
            font-size: 0.68rem;
            font-weight: 900;
            letter-spacing: 0.09em;
            text-transform: uppercase;
        }

        .reportes-inventario-paper-head h1,
        .reportes-inventario-paper-head h2 {
            margin: 0.2rem 0 0.35rem;
            color: var(--rip-ink);
            line-height: 1.05;
        }

        .reportes-inventario-paper-head p,
        .reportes-inventario-company p {
            margin: 0;
            color: var(--rip-muted);
            font-size: 0.84rem;
            line-height: 1.42;
        }

        .reportes-inventario-company {
            display: grid;
            gap: 0.28rem;
            padding: 0.82rem 0.95rem;
            border: 1px solid var(--rip-border);
            border-radius: 1rem;
            background: linear-gradient(180deg, #ffffff 0%, var(--rip-soft) 100%);
        }

        .reportes-inventario-company-brand {
            display: flex;
            align-items: center;
            gap: 0.72rem;
        }

        .reportes-inventario-logo {
            width: 54px;
            height: 54px;
            border-radius: 1rem;
            border: 1px solid var(--rip-border);
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .reportes-inventario-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .reportes-inventario-chip-grid,
        .reportes-inventario-summary-grid,
        .reportes-inventario-chart-grid,
        .reportes-inventario-rank-grid {
            display: grid;
            gap: 0.62rem;
        }

        .reportes-inventario-chip-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .reportes-inventario-summary-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .reportes-inventario-chart-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .reportes-inventario-rank-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .reportes-inventario-chip,
        .reportes-inventario-summary-box,
        .reportes-inventario-chart-box,
        .reportes-inventario-rank-box,
        .reportes-inventario-insight {
            border: 1px solid var(--rip-border);
            border-radius: 0.95rem;
            background: linear-gradient(180deg, #ffffff 0%, #f8fcfb 100%);
            padding: 0.7rem;
            min-width: 0;
        }

        .reportes-inventario-chip span,
        .reportes-inventario-summary-box span {
            display: block;
            color: var(--rip-muted);
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .reportes-inventario-chip strong,
        .reportes-inventario-summary-box strong {
            display: block;
            color: var(--rip-ink);
            font-size: 0.9rem;
            line-height: 1.15;
            margin-top: 0.18rem;
            word-break: break-word;
        }

        .reportes-inventario-summary-box strong {
            color: var(--rip-accent);
            font-size: 1rem;
        }

        .reportes-inventario-insights {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.62rem;
        }

        .reportes-inventario-insight strong {
            display: block;
            color: var(--rip-ink);
            font-size: 0.82rem;
            margin-bottom: 0.2rem;
        }

        .reportes-inventario-insight p {
            margin: 0;
            color: var(--rip-muted);
            font-size: 0.72rem;
            line-height: 1.35;
        }

        .reportes-inventario-chart-box h3,
        .reportes-inventario-rank-box h3,
        .reportes-inventario-detail-title {
            margin: 0 0 0.45rem;
            color: var(--rip-ink);
            font-size: 0.88rem;
        }

        .reportes-inventario-detail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.69rem;
        }

        .reportes-inventario-detail-table th,
        .reportes-inventario-detail-table td {
            padding: 0.34rem 0.38rem;
            border-bottom: 1px solid #e7eef5;
            text-align: left;
            vertical-align: top;
        }

        .reportes-inventario-detail-table th {
            color: #14524d;
            background: #ecfdf8;
            font-size: 0.62rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .reportes-inventario-state {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.16rem 0.42rem;
            color: #ffffff;
            background: #16a34a;
            font-weight: 800;
            font-size: 0.62rem;
        }

        .reportes-inventario-state.is-warning { background: #f59e0b; color: #341b00; }
        .reportes-inventario-state.is-danger { background: #ef4444; }
        .reportes-inventario-state.is-neutral { background: #2563eb; }

        .reportes-inventario-footer {
            margin-top: auto;
            padding-top: 0.65rem;
            border-top: 1px solid var(--rip-border);
            color: var(--rip-muted);
            font-size: 0.68rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        @media print {
            body.reportes-inventario-preview-page { background: #ffffff; }
            .reportes-inventario-preview-toolbar { display: none; }
            .reportes-inventario-preview-shell { padding: 0; }
            .reportes-inventario-preview-pages { gap: 0; width: 210mm; }
            .reportes-inventario-paper {
                border-radius: 0;
                box-shadow: none;
                page-break-after: always;
            }
        }
    </style>
</head>
@php
    $summary = $dashboard['summary'] ?? [];
    $chunks = $preview['detail_chunks'] ?? [];
    $totalPages = max(1, count($chunks));
    $renderHead = static function (int $page) use ($preview, $company, $totalPages) {
@endphp
        <header class="reportes-inventario-paper-head">
            <div>
                <small>Inventario 360</small>
                <h1>{{ $preview['title'] ?? 'Reporte de inventario 360' }}</h1>
                <p>{{ $preview['subtitle'] ?? 'Stock, valor y movimientos.' }}</p>
            </div>
            <aside class="reportes-inventario-company">
                <div class="reportes-inventario-company-brand">
                    <span class="reportes-inventario-logo">
                        @if (!empty($company['logo_data_uri']))
                            <img src="{{ $company['logo_data_uri'] }}" alt="Logo empresa">
                        @else
                            <i class="bi bi-box-seam" aria-hidden="true"></i>
                        @endif
                    </span>
                    <div>
                        <strong>{{ $company['nombre_comercial'] ?: 'Empresa' }}</strong>
                        <p>{{ $company['razon_social'] ?: 'Razon social no configurada' }}</p>
                    </div>
                </div>
                <p>{{ $company['documento_fiscal'] ?: 'Documento fiscal no configurado' }}</p>
                <p>{{ $company['direccion_fiscal'] ?: 'Direccion fiscal no configurada' }}</p>
                <p>{{ trim(($company['telefono_principal'] ?? '') . ' ' . ($company['email'] ?? '')) }}</p>
            </aside>
        </header>
@php
    };
@endphp
<body
    class="reportes-inventario-preview-page"
    data-auto-download="{{ $autoDownload ? '1' : '0' }}"
    data-pdf-url="{{ $pdfUrl }}"
    data-download-filename="{{ $downloadFilename }}"
>
    <section id="reportes-inventario-preview" class="reportes-inventario-preview-shell">
        <div class="reportes-inventario-preview-toolbar">
            <div>
                <small>Vista previa A4</small>
                <strong>Reporte de inventario 360</strong>
            </div>
            <div class="reportes-inventario-preview-toolbar-actions">
                <span class="reportes-inventario-preview-status js-reportes-inventario-preview-status">Listo para exportar.</span>
                <button type="button" class="btn page-btn-soft btn-icon-only js-reportes-inventario-preview-print" title="Imprimir" aria-label="Imprimir">
                    <i class="bi bi-printer" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn page-btn-primary btn-icon-only js-reportes-inventario-preview-download" title="Descargar PDF" aria-label="Descargar PDF">
                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="reportes-inventario-preview-pages">
            @forelse ($chunks as $pageIndex => $rows)
                <article class="reportes-inventario-paper js-reportes-inventario-preview-page">
                    {{ $renderHead($pageIndex + 1) }}

                    @if ($pageIndex === 0)
                        <section class="reportes-inventario-chip-grid">
                            @foreach (($preview['filters_snapshot'] ?? []) as $filter)
                                <div class="reportes-inventario-chip">
                                    <span>{{ $filter['label'] ?? 'Filtro' }}</span>
                                    <strong>{{ $filter['value'] ?? 'Todos' }}</strong>
                                </div>
                            @endforeach
                        </section>

                        <section class="reportes-inventario-summary-grid">
                            <div class="reportes-inventario-summary-box"><span>Registros</span><strong>{{ $summary['stock_items'] ?? 0 }}</strong></div>
                            <div class="reportes-inventario-summary-box"><span>Valor</span><strong>{{ $summary['inventory_value_label'] ?? '0,00' }}</strong></div>
                            <div class="reportes-inventario-summary-box"><span>Unidades</span><strong>{{ $summary['quantity_total_label'] ?? '0' }}</strong></div>
                            <div class="reportes-inventario-summary-box"><span>Alertas</span><strong>{{ (int) ($summary['low_stock'] ?? 0) + (int) ($summary['out_stock'] ?? 0) }}</strong></div>
                            <div class="reportes-inventario-summary-box"><span>Movimientos</span><strong>{{ $summary['movements_count'] ?? 0 }}</strong></div>
                        </section>

                        <section class="reportes-inventario-insights">
                            @foreach (array_slice($dashboard['insights'] ?? [], 0, 4) as $insight)
                                <article class="reportes-inventario-insight">
                                    <strong>{{ $insight['title'] ?? 'Insight' }}</strong>
                                    <p>{{ $insight['body'] ?? '' }}</p>
                                </article>
                            @endforeach
                        </section>

                        <section class="reportes-inventario-chart-grid">
                            <div class="reportes-inventario-chart-box">
                                <h3>Neto diario</h3>
                                <div class="reportes-ventas-chart js-reportes-inventario-preview-chart" data-chart="daily"></div>
                            </div>
                            <div class="reportes-inventario-chart-box">
                                <h3>Por sucursal</h3>
                                <div class="reportes-ventas-chart js-reportes-inventario-preview-chart" data-chart="branches"></div>
                            </div>
                            <div class="reportes-inventario-chart-box">
                                <h3>Estados</h3>
                                <div class="reportes-ventas-chart js-reportes-inventario-preview-chart" data-chart="states"></div>
                            </div>
                        </section>

                        <section class="reportes-inventario-rank-grid">
                            <div class="reportes-inventario-rank-box">
                                <h3>Criticos</h3>
                                @foreach (array_slice($dashboard['rankings']['critical'] ?? [], 0, 5) as $row)
                                    <p class="mb-1"><strong>{{ $row['label'] ?? '-' }}</strong> <span>{{ $row['metric_label'] ?? '' }}</span></p>
                                @endforeach
                            </div>
                            <div class="reportes-inventario-rank-box">
                                <h3>Top valor</h3>
                                @foreach (array_slice($dashboard['rankings']['value'] ?? [], 0, 5) as $row)
                                    <p class="mb-1"><strong>{{ $row['label'] ?? '-' }}</strong> <span>{{ $row['metric_label'] ?? '' }}</span></p>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <section>
                        <h3 class="reportes-inventario-detail-title">Detalle de stock {{ $preview['truncated'] ?? false ? '(muestra)' : '' }}</h3>
                        <table class="reportes-inventario-detail-table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>SKU</th>
                                    <th>Sucursal</th>
                                    <th>Almacen</th>
                                    <th>Estado</th>
                                    <th>Cantidad</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td>{{ $row['producto_nombre'] ?? '-' }}</td>
                                        <td>{{ $row['producto_sku'] ?? '-' }}</td>
                                        <td>{{ $row['sucursal_label'] ?? '-' }}</td>
                                        <td>{{ $row['almacen_label'] ?? '-' }}</td>
                                        <td><span class="reportes-inventario-state {{ $row['estado_badge'] ?? '' }}">{{ $row['estado_label'] ?? '-' }}</span></td>
                                        <td>{{ $row['cantidad_label'] ?? '0' }}</td>
                                        <td>{{ $row['valor_total_label'] ?? '0,00' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>

                    <footer class="reportes-inventario-footer">
                        <span>Generado {{ now()->format('d/m/Y H:i') }}</span>
                        <span>Pagina {{ $pageIndex + 1 }} de {{ $totalPages }}</span>
                    </footer>
                </article>
            @empty
                <article class="reportes-inventario-paper js-reportes-inventario-preview-page">
                    {{ $renderHead(1) }}
                    <section class="reportes-inventario-chip-grid">
                        @foreach (($preview['filters_snapshot'] ?? []) as $filter)
                            <div class="reportes-inventario-chip">
                                <span>{{ $filter['label'] ?? 'Filtro' }}</span>
                                <strong>{{ $filter['value'] ?? 'Todos' }}</strong>
                            </div>
                        @endforeach
                    </section>
                    <p>No hay registros de stock para los filtros seleccionados.</p>
                    <footer class="reportes-inventario-footer">
                        <span>Generado {{ now()->format('d/m/Y H:i') }}</span>
                        <span>Pagina 1 de 1</span>
                    </footer>
                </article>
            @endforelse
        </div>
    </section>

    <script type="application/json" id="reportes-inventario-preview-charts">@json($dashboard['charts'] ?? [])</script>
</body>
</html>
