<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reporte de ventas 360</title>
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
            --rvp-ink: #12284f;
            --rvp-soft-ink: #4f6486;
            --rvp-border: #d7e4f7;
            --rvp-surface: #ffffff;
            --rvp-soft: #f5f8ff;
            --rvp-accent: #1d4ed8;
            --rvp-success: #0f9f6e;
            --rvp-shadow: 0 22px 48px rgba(15, 23, 42, 0.14);
        }

        * { box-sizing: border-box; }

        body.reportes-ventas-preview-page {
            margin: 0;
            background:
                radial-gradient(circle at top left, rgba(59, 130, 246, 0.12), transparent 34%),
                linear-gradient(180deg, #eef4ff 0%, #f5f8ff 100%);
            color: var(--rvp-ink);
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
        }

        .reportes-ventas-preview-shell {
            min-height: 100vh;
            padding: 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
        }

        .reportes-ventas-preview-toolbar {
            width: min(100%, 1040px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 1.3rem;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(215, 228, 247, 0.9);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.1);
        }

        .reportes-ventas-preview-toolbar small {
            display: block;
            color: var(--rvp-soft-ink);
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .reportes-ventas-preview-toolbar strong {
            color: var(--rvp-ink);
            font-size: 1rem;
        }

        .reportes-ventas-preview-toolbar-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .reportes-ventas-preview-toolbar-status {
            color: var(--rvp-soft-ink);
            font-size: 0.82rem;
            font-weight: 600;
        }

        .reportes-ventas-preview-pages {
            width: min(100%, 210mm);
            display: grid;
            gap: 1rem;
        }

        .reportes-ventas-paper {
            width: 210mm;
            min-height: 297mm;
            background: var(--rvp-surface);
            border-radius: 1.45rem;
            box-shadow: var(--rvp-shadow);
            padding: 13mm 12mm;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            position: relative;
            overflow: hidden;
        }

        .reportes-ventas-paper::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 7px;
            background: linear-gradient(90deg, #1d4ed8, #0f9f6e 58%, #0ea5e9);
        }

        .reportes-ventas-paper-head {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(280px, 0.75fr);
            gap: 1rem;
            align-items: start;
            padding-bottom: 0.9rem;
            border-bottom: 1px solid var(--rvp-border);
        }

        .reportes-ventas-paper-head-copy small {
            display: block;
            color: var(--rvp-soft-ink);
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .reportes-ventas-paper-head-copy h1,
        .reportes-ventas-paper-head-copy h2 {
            margin: 0.2rem 0 0.35rem;
            color: var(--rvp-ink);
            line-height: 1.04;
        }

        .reportes-ventas-paper-head-copy p,
        .reportes-ventas-paper-company p {
            margin: 0;
            color: var(--rvp-soft-ink);
            font-size: 0.88rem;
            line-height: 1.48;
        }

        .reportes-ventas-paper-company {
            display: grid;
            gap: 0.3rem;
            padding: 0.9rem 1rem;
            border: 1px solid var(--rvp-border);
            border-radius: 1rem;
            background: linear-gradient(180deg, #ffffff 0%, var(--rvp-soft) 100%);
        }

        .reportes-ventas-paper-company-brand {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .reportes-ventas-paper-logo {
            width: 54px;
            height: 54px;
            border-radius: 1rem;
            overflow: hidden;
            border: 1px solid var(--rvp-border);
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .reportes-ventas-paper-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .reportes-ventas-chip-grid,
        .reportes-ventas-summary-grid,
        .reportes-ventas-preview-chart-grid,
        .reportes-ventas-preview-rank-grid {
            display: grid;
            gap: 0.75rem;
        }

        .reportes-ventas-chip-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .reportes-ventas-summary-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .reportes-ventas-preview-chart-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .reportes-ventas-preview-rank-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .reportes-ventas-chip,
        .reportes-ventas-summary-box,
        .reportes-ventas-preview-panel,
        .reportes-ventas-preview-insight {
            border: 1px solid var(--rvp-border);
            border-radius: 1rem;
            background: linear-gradient(180deg, #ffffff 0%, var(--rvp-soft) 100%);
            padding: 0.85rem 0.95rem;
        }

        .reportes-ventas-chip span,
        .reportes-ventas-summary-box span,
        .reportes-ventas-preview-panel span,
        .reportes-ventas-preview-insight small {
            display: block;
            color: var(--rvp-soft-ink);
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .reportes-ventas-chip strong,
        .reportes-ventas-summary-box strong,
        .reportes-ventas-preview-panel strong,
        .reportes-ventas-preview-insight strong {
            display: block;
            color: var(--rvp-ink);
            margin-top: 0.24rem;
            font-size: 0.98rem;
            line-height: 1.15;
        }

        .reportes-ventas-chip p,
        .reportes-ventas-summary-box p,
        .reportes-ventas-preview-panel p,
        .reportes-ventas-preview-insight p {
            margin: 0.28rem 0 0;
            color: var(--rvp-soft-ink);
            font-size: 0.8rem;
            line-height: 1.45;
        }

        .reportes-ventas-preview-section-title {
            margin: 0;
            color: var(--rvp-ink);
            font-size: 1rem;
        }

        .reportes-ventas-preview-chart {
            min-height: 180px;
        }

        .reportes-ventas-preview-ranking {
            display: grid;
            gap: 0.55rem;
            margin-top: 0.6rem;
        }

        .reportes-ventas-preview-ranking-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.68rem 0.75rem;
            border-radius: 0.9rem;
            background: rgba(245, 248, 255, 0.86);
            border: 1px solid rgba(215, 228, 247, 0.9);
        }

        .reportes-ventas-preview-ranking-item strong {
            font-size: 0.88rem;
        }

        .reportes-ventas-preview-ranking-item small {
            display: block;
            color: var(--rvp-soft-ink);
            margin-top: 0.16rem;
            font-size: 0.77rem;
        }

        .reportes-ventas-preview-ranking-metric {
            color: var(--rvp-success);
            font-weight: 800;
            white-space: nowrap;
        }

        .reportes-ventas-preview-detail-table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
        }

        .reportes-ventas-preview-detail-table thead th {
            padding: 0.68rem 0.75rem;
            background: #edf4ff;
            color: #214271;
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
            border-bottom: 1px solid var(--rvp-border);
        }

        .reportes-ventas-preview-detail-table tbody td {
            padding: 0.66rem 0.75rem;
            border-bottom: 1px solid #e8eef9;
            color: #2a446d;
            font-size: 0.8rem;
            vertical-align: top;
        }

        .reportes-ventas-preview-detail-table .is-right {
            text-align: right;
        }

        .reportes-ventas-preview-footer {
            margin-top: auto;
            padding-top: 0.55rem;
            border-top: 1px solid var(--rvp-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            color: var(--rvp-soft-ink);
            font-size: 0.76rem;
            font-weight: 600;
        }

        @media (max-width: 1024px) {
            .reportes-ventas-preview-toolbar,
            .reportes-ventas-paper,
            .reportes-ventas-preview-pages {
                width: 100%;
            }

            .reportes-ventas-paper {
                min-height: auto;
                padding: 1rem;
            }

            .reportes-ventas-paper-head,
            .reportes-ventas-chip-grid,
            .reportes-ventas-summary-grid,
            .reportes-ventas-preview-chart-grid,
            .reportes-ventas-preview-rank-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }

            body.reportes-ventas-preview-page {
                background: #ffffff !important;
            }

            .reportes-ventas-preview-shell {
                padding: 0;
            }

            .reportes-ventas-preview-toolbar {
                display: none !important;
            }

            .reportes-ventas-preview-pages {
                gap: 0;
            }

            .reportes-ventas-paper {
                box-shadow: none;
                border-radius: 0;
                page-break-after: always;
                margin: 0;
                min-height: 277mm;
            }
        }
    </style>
</head>
<body class="reportes-ventas-preview-page">
@php
    $summary = is_array($dashboard['summary'] ?? null) ? $dashboard['summary'] : [];
    $insights = is_array($dashboard['insights'] ?? null) ? $dashboard['insights'] : [];
    $products = data_get($dashboard, 'rankings.products.items', []);
    $clients = data_get($dashboard, 'rankings.clients.items', []);
    $generatedAt = trim((string) ($dashboard['generated_at'] ?? now()->format('Y-m-d H:i:s')));
    $detailChunks = is_array($preview['detail_chunks'] ?? null) ? $preview['detail_chunks'] : [];
    $totalPages = 2 + count($detailChunks);
    $companyLines = array_values(array_filter([
        trim((string) ($company['razon_social'] ?? '')),
        trim((string) ($company['documento_fiscal'] ?? '')),
        trim((string) ($company['telefono_principal'] ?? '')),
        trim((string) ($company['email'] ?? '')),
        trim((string) ($company['direccion_fiscal'] ?? '')),
    ], static fn ($value): bool => $value !== ''));
@endphp

<div
    id="reportes-ventas-preview"
    data-auto-download="{{ $autoDownload ? '1' : '0' }}"
    data-pdf-url="{{ $pdfUrl }}"
    data-download-filename="{{ $downloadFilename }}"
>
    <div class="reportes-ventas-preview-shell">
        <div class="reportes-ventas-preview-toolbar">
            <div>
                <small>Reporte A4 profesional</small>
                <strong>{{ $preview['title'] ?? 'Reporte de ventas 360' }}</strong>
            </div>
            <div class="reportes-ventas-preview-toolbar-actions">
                <span class="reportes-ventas-preview-toolbar-status js-reportes-preview-status">Vista previa lista.</span>
                <button type="button" class="btn page-btn-soft js-reportes-preview-print">Imprimir</button>
                <button type="button" class="btn page-btn-primary js-reportes-preview-download">Descargar PDF</button>
            </div>
        </div>

        <div class="reportes-ventas-preview-pages">
            <section class="reportes-ventas-paper js-reportes-ventas-paper">
                <div class="reportes-ventas-paper-head">
                    <div class="reportes-ventas-paper-head-copy">
                        <small>Reporte comercial</small>
                        <h1>{{ $preview['title'] ?? 'Reporte de ventas 360' }}</h1>
                        <p>{{ $preview['subtitle'] ?? 'Analitica comercial consolidada.' }}</p>
                    </div>

                    <div class="reportes-ventas-paper-company">
                        <div class="reportes-ventas-paper-company-brand">
                            @if (!empty($company['logo_data_uri']))
                                <span class="reportes-ventas-paper-logo">
                                    <img src="{{ $company['logo_data_uri'] }}" alt="Logo de la empresa">
                                </span>
                            @endif
                            <div>
                                <strong>{{ $company['nombre_comercial'] !== '' ? $company['nombre_comercial'] : 'Empresa' }}</strong>
                                @if (!empty($company['slogan']))
                                    <p>{{ $company['slogan'] }}</p>
                                @endif
                            </div>
                        </div>
                        @foreach ($companyLines as $line)
                            <p>{{ $line }}</p>
                        @endforeach
                    </div>
                </div>

                <div class="reportes-ventas-chip-grid">
                    @foreach (($preview['filters_snapshot'] ?? []) as $item)
                        <article class="reportes-ventas-chip">
                            <span>{{ $item['label'] ?? 'Dato' }}</span>
                            <strong>{{ $item['value'] ?? '-' }}</strong>
                        </article>
                    @endforeach
                </div>

                <div class="reportes-ventas-summary-grid">
                    <article class="reportes-ventas-summary-box">
                        <span>Ventas emitidas</span>
                        <strong>{{ $summary['sales_count_label'] ?? '0' }}</strong>
                        <p>Tickets del periodo</p>
                    </article>
                    <article class="reportes-ventas-summary-box">
                        <span>Total comparable</span>
                        <strong>{{ $summary['comparable_total_label'] ?? '0,00' }}</strong>
                        <p>{{ $summary['comparable_caption'] ?? 'Monto comparable' }}</p>
                    </article>
                    <article class="reportes-ventas-summary-box">
                        <span>Ticket promedio</span>
                        <strong>{{ $summary['average_ticket_label'] ?? '0,00' }}</strong>
                        <p>{{ $summary['average_ticket_caption'] ?? 'Promedio del periodo' }}</p>
                    </article>
                    <article class="reportes-ventas-summary-box">
                        <span>Clientes unicos</span>
                        <strong>{{ $summary['customers_count_label'] ?? '0' }}</strong>
                        <p>Base atendida</p>
                    </article>
                    <article class="reportes-ventas-summary-box">
                        <span>Unidades vendidas</span>
                        <strong>{{ $summary['units_sold_label'] ?? '0,00' }}</strong>
                        <p>Cantidad total</p>
                    </article>
                </div>

                <div class="reportes-ventas-chip-grid">
                    @foreach ($insights as $insight)
                        <article class="reportes-ventas-preview-insight">
                            <small>{{ $insight['title'] ?? 'Insight' }}</small>
                            <strong>{{ $insight['title'] ?? 'Lectura ejecutiva' }}</strong>
                            <p>{{ $insight['body'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>

                <div class="reportes-ventas-preview-chart-grid">
                    <article class="reportes-ventas-preview-panel">
                        <span>Evolucion diaria</span>
                        <strong>{{ data_get($dashboard, 'charts.daily.subtitle', 'Tendencia diaria') }}</strong>
                        <div class="reportes-ventas-preview-chart js-reportes-preview-chart" data-chart="daily"></div>
                    </article>
                    <article class="reportes-ventas-preview-panel">
                        <span>Sucursales</span>
                        <strong>{{ data_get($dashboard, 'charts.branches.subtitle', 'Comparacion comercial') }}</strong>
                        <div class="reportes-ventas-preview-chart js-reportes-preview-chart" data-chart="branches"></div>
                    </article>
                    <article class="reportes-ventas-preview-panel">
                        <span>Documentos</span>
                        <strong>{{ data_get($dashboard, 'charts.documents.subtitle', 'Mezcla del periodo') }}</strong>
                        <div class="reportes-ventas-preview-chart js-reportes-preview-chart" data-chart="documents"></div>
                    </article>
                </div>

                <div class="reportes-ventas-preview-footer">
                    <span>Generado {{ \Carbon\Carbon::parse($generatedAt)->format('d/m/Y h:i A') }}</span>
                    <span>Pagina 1 de {{ $totalPages }}</span>
                </div>
            </section>

            <section class="reportes-ventas-paper js-reportes-ventas-paper">
                <div>
                    <small class="d-block text-uppercase fw-bold text-secondary">Rankings ejecutivos</small>
                    <h2 class="reportes-ventas-preview-section-title">Lecturas de mayor impacto</h2>
                </div>

                <div class="reportes-ventas-preview-rank-grid">
                    <article class="reportes-ventas-preview-panel">
                        <span>{{ data_get($dashboard, 'rankings.products.title', 'Top productos') }}</span>
                        <strong>{{ data_get($dashboard, 'rankings.products.subtitle', 'Productos con mayor traccion.') }}</strong>
                        <div class="reportes-ventas-preview-ranking">
                            @forelse ($products as $item)
                                <article class="reportes-ventas-preview-ranking-item">
                                    <div>
                                        <strong>{{ $item['label'] ?? 'Producto' }}</strong>
                                        <small>{{ $item['support_label'] ?? '' }}</small>
                                    </div>
                                    <span class="reportes-ventas-preview-ranking-metric">{{ $item['metric_label'] ?? '0,00' }}</span>
                                </article>
                            @empty
                                <article class="reportes-ventas-preview-ranking-item">
                                    <div>
                                        <strong>Sin datos</strong>
                                        <small>No hay productos con ventas en el rango.</small>
                                    </div>
                                    <span class="reportes-ventas-preview-ranking-metric">0,00</span>
                                </article>
                            @endforelse
                        </div>
                    </article>

                    <article class="reportes-ventas-preview-panel">
                        <span>{{ data_get($dashboard, 'rankings.clients.title', 'Top clientes') }}</span>
                        <strong>{{ data_get($dashboard, 'rankings.clients.subtitle', 'Clientes con mayor aporte.') }}</strong>
                        <div class="reportes-ventas-preview-ranking">
                            @forelse ($clients as $item)
                                <article class="reportes-ventas-preview-ranking-item">
                                    <div>
                                        <strong>{{ $item['label'] ?? 'Cliente' }}</strong>
                                        <small>{{ $item['support_label'] ?? '' }}</small>
                                    </div>
                                    <span class="reportes-ventas-preview-ranking-metric">{{ $item['metric_label'] ?? '0,00' }}</span>
                                </article>
                            @empty
                                <article class="reportes-ventas-preview-ranking-item">
                                    <div>
                                        <strong>Sin datos</strong>
                                        <small>No hay clientes con ventas en el rango.</small>
                                    </div>
                                    <span class="reportes-ventas-preview-ranking-metric">0,00</span>
                                </article>
                            @endforelse
                        </div>
                    </article>
                </div>

                <div class="reportes-ventas-chip-grid">
                    <article class="reportes-ventas-chip">
                        <span>Contexto monetario</span>
                        <strong>{{ data_get($dashboard, 'summary.comparable_caption', 'Monto comparable') }}</strong>
                        <p>Referencia usada para los acumulados y la lectura visual del reporte.</p>
                    </article>
                    <article class="reportes-ventas-chip">
                        <span>Detalle incluido</span>
                        <strong>{{ number_format((int) ($preview['detail_count'] ?? 0), 0, ',', '.') }} registros</strong>
                        <p>{{ !empty($preview['truncated']) ? 'El detalle se limito para mantener un PDF fluido y legible.' : 'Se incluyo el detalle completo disponible para la vista previa.' }}</p>
                    </article>
                    <article class="reportes-ventas-chip">
                        <span>Generacion</span>
                        <strong>{{ \Carbon\Carbon::parse($generatedAt)->format('d/m/Y h:i A') }}</strong>
                        <p>Snapshot ejecutivo alineado con los filtros activos del reporte.</p>
                    </article>
                </div>

                <div class="reportes-ventas-preview-footer">
                    <span>Reporte profesional de ventas 360</span>
                    <span>Pagina 2 de {{ $totalPages }}</span>
                </div>
            </section>

            @foreach ($detailChunks as $chunkIndex => $chunk)
                <section class="reportes-ventas-paper js-reportes-ventas-paper">
                    <div>
                        <small class="d-block text-uppercase fw-bold text-secondary">Detalle del periodo</small>
                        <h2 class="reportes-ventas-preview-section-title">Ventas emitidas registradas</h2>
                    </div>

                    <table class="reportes-ventas-preview-detail-table">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Sucursal</th>
                                <th>Moneda</th>
                                <th class="is-right">Total nativo</th>
                                <th class="is-right">Total comparable</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chunk as $row)
                                <tr>
                                    <td>{{ $row['documento'] ?? '-' }}</td>
                                    <td>{{ $row['fecha'] ?? '-' }}</td>
                                    <td>{{ $row['cliente'] ?? 'Consumidor final' }}</td>
                                    <td>{{ $row['sucursal'] ?? '-' }}</td>
                                    <td>{{ $row['moneda'] ?? 'VES' }}</td>
                                    <td class="is-right">{{ $row['total_nativo'] ?? '0,00' }}</td>
                                    <td class="is-right">{{ $row['total_comparable'] ?? '0,00' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="reportes-ventas-preview-footer">
                        <span>{{ !empty($preview['truncated']) ? 'Detalle parcial del periodo filtrado.' : 'Detalle consolidado del periodo filtrado.' }}</span>
                        <span>Pagina {{ 3 + $chunkIndex }} de {{ $totalPages }}</span>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>

<script id="reportes-ventas-preview-payload" type="application/json">@json($dashboard)</script>
</body>
</html>
