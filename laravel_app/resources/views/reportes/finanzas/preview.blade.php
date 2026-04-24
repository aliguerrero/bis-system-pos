<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reporte de finanzas 360</title>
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
            --rfp-ink: #0f2733;
            --rfp-soft-ink: #527182;
            --rfp-border: #cfe8ea;
            --rfp-surface: #ffffff;
            --rfp-soft: #f2fbf9;
            --rfp-accent: #0f766e;
            --rfp-success: #059669;
            --rfp-shadow: 0 22px 48px rgba(15, 23, 42, 0.14);
        }

        * { box-sizing: border-box; }

        body.reportes-finanzas-preview-page {
            margin: 0;
            background:
                radial-gradient(circle at top left, rgba(20, 184, 166, 0.15), transparent 34%),
                linear-gradient(180deg, #eefdfa 0%, #f5fbff 100%);
            color: var(--rfp-ink);
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
        }

        .reportes-finanzas-preview-shell {
            min-height: 100vh;
            padding: 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
        }

        .reportes-finanzas-preview-toolbar {
            width: min(100%, 1040px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 1.3rem;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(207, 232, 234, 0.95);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.1);
        }

        .reportes-finanzas-preview-toolbar small,
        .reportes-finanzas-chip span,
        .reportes-finanzas-summary-box span,
        .reportes-finanzas-preview-panel span,
        .reportes-finanzas-preview-insight small {
            display: block;
            color: var(--rfp-soft-ink);
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
        }

        .reportes-finanzas-preview-toolbar strong {
            color: var(--rfp-ink);
            font-size: 1rem;
        }

        .reportes-finanzas-preview-toolbar-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .reportes-finanzas-preview-toolbar-status {
            color: var(--rfp-soft-ink);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .reportes-finanzas-preview-pages {
            width: min(100%, 210mm);
            display: grid;
            gap: 1rem;
        }

        .reportes-finanzas-paper {
            width: 210mm;
            min-height: 297mm;
            background: var(--rfp-surface);
            border-radius: 1.45rem;
            box-shadow: var(--rfp-shadow);
            padding: 13mm 12mm;
            display: flex;
            flex-direction: column;
            gap: 0.86rem;
            position: relative;
            overflow: hidden;
        }

        .reportes-finanzas-paper::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 7px;
            background: linear-gradient(90deg, #0f766e, #059669 55%, #0ea5e9);
        }

        .reportes-finanzas-paper-head {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.8fr);
            gap: 1rem;
            align-items: start;
            padding-bottom: 0.9rem;
            border-bottom: 1px solid var(--rfp-border);
        }

        .reportes-finanzas-paper-head h1,
        .reportes-finanzas-paper-head h2,
        .reportes-finanzas-preview-section-title {
            margin: 0.2rem 0 0.35rem;
            color: var(--rfp-ink);
            line-height: 1.05;
        }

        .reportes-finanzas-paper-head p,
        .reportes-finanzas-paper-company p,
        .reportes-finanzas-chip p,
        .reportes-finanzas-summary-box p,
        .reportes-finanzas-preview-panel p,
        .reportes-finanzas-preview-insight p {
            margin: 0.28rem 0 0;
            color: var(--rfp-soft-ink);
            font-size: 0.8rem;
            line-height: 1.45;
        }

        .reportes-finanzas-paper-company,
        .reportes-finanzas-chip,
        .reportes-finanzas-summary-box,
        .reportes-finanzas-preview-panel,
        .reportes-finanzas-preview-insight {
            border: 1px solid var(--rfp-border);
            border-radius: 1rem;
            background: linear-gradient(180deg, #ffffff 0%, var(--rfp-soft) 100%);
            padding: 0.82rem 0.92rem;
        }

        .reportes-finanzas-paper-company-brand {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 0.35rem;
        }

        .reportes-finanzas-paper-logo {
            width: 54px;
            height: 54px;
            border-radius: 1rem;
            overflow: hidden;
            border: 1px solid var(--rfp-border);
            background: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .reportes-finanzas-paper-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .reportes-finanzas-chip-grid,
        .reportes-finanzas-summary-grid,
        .reportes-finanzas-preview-chart-grid,
        .reportes-finanzas-preview-rank-grid {
            display: grid;
            gap: 0.75rem;
        }

        .reportes-finanzas-chip-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .reportes-finanzas-summary-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .reportes-finanzas-preview-chart-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .reportes-finanzas-preview-rank-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }

        .reportes-finanzas-chip strong,
        .reportes-finanzas-summary-box strong,
        .reportes-finanzas-preview-panel strong,
        .reportes-finanzas-preview-insight strong {
            display: block;
            color: var(--rfp-ink);
            margin-top: 0.24rem;
            font-size: 0.96rem;
            line-height: 1.15;
        }

        .reportes-finanzas-preview-chart {
            min-height: 172px;
        }

        .reportes-finanzas-preview-ranking {
            display: grid;
            gap: 0.55rem;
            margin-top: 0.6rem;
        }

        .reportes-finanzas-preview-ranking-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.68rem 0.75rem;
            border-radius: 0.9rem;
            background: rgba(242, 251, 249, 0.86);
            border: 1px solid rgba(207, 232, 234, 0.9);
        }

        .reportes-finanzas-preview-ranking-item small {
            display: block;
            color: var(--rfp-soft-ink);
            margin-top: 0.16rem;
            font-size: 0.77rem;
        }

        .reportes-finanzas-preview-ranking-metric {
            color: var(--rfp-success);
            font-weight: 800;
            white-space: nowrap;
        }

        .reportes-finanzas-preview-detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .reportes-finanzas-preview-detail-table thead th {
            padding: 0.64rem 0.68rem;
            background: #e8f8f5;
            color: #14524d;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
            border-bottom: 1px solid var(--rfp-border);
        }

        .reportes-finanzas-preview-detail-table tbody td {
            padding: 0.62rem 0.68rem;
            border-bottom: 1px solid #e1f0ef;
            color: #23464c;
            font-size: 0.76rem;
            vertical-align: top;
        }

        .reportes-finanzas-preview-detail-table .is-right { text-align: right; }

        .reportes-finanzas-preview-footer {
            margin-top: auto;
            padding-top: 0.55rem;
            border-top: 1px solid var(--rfp-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            color: var(--rfp-soft-ink);
            font-size: 0.76rem;
            font-weight: 700;
        }

        @media (max-width: 1024px) {
            .reportes-finanzas-preview-toolbar,
            .reportes-finanzas-paper,
            .reportes-finanzas-preview-pages {
                width: 100%;
            }

            .reportes-finanzas-paper {
                min-height: auto;
                padding: 1rem;
            }

            .reportes-finanzas-paper-head,
            .reportes-finanzas-chip-grid,
            .reportes-finanzas-summary-grid,
            .reportes-finanzas-preview-chart-grid,
            .reportes-finanzas-preview-rank-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body.reportes-finanzas-preview-page { background: #ffffff !important; }
            .reportes-finanzas-preview-shell { padding: 0; }
            .reportes-finanzas-preview-toolbar { display: none !important; }
            .reportes-finanzas-preview-pages { gap: 0; }
            .reportes-finanzas-paper {
                box-shadow: none;
                border-radius: 0;
                page-break-after: always;
                margin: 0;
                min-height: 277mm;
            }
        }
    </style>
</head>
<body class="reportes-finanzas-preview-page">
@php
    $summary = is_array($dashboard['summary'] ?? null) ? $dashboard['summary'] : [];
    $insights = is_array($dashboard['insights'] ?? null) ? $dashboard['insights'] : [];
    $accounts = data_get($dashboard, 'rankings.accounts.items', []);
    $methods = data_get($dashboard, 'rankings.methods.items', []);
    $balances = is_array($summary['balance_by_currency'] ?? null) ? $summary['balance_by_currency'] : [];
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
    id="reportes-finanzas-preview"
    data-auto-download="{{ $autoDownload ? '1' : '0' }}"
    data-pdf-url="{{ $pdfUrl }}"
    data-download-filename="{{ $downloadFilename }}"
>
    <div class="reportes-finanzas-preview-shell">
        <div class="reportes-finanzas-preview-toolbar">
            <div>
                <small>Reporte A4 profesional</small>
                <strong>{{ $preview['title'] ?? 'Reporte de finanzas 360' }}</strong>
            </div>
            <div class="reportes-finanzas-preview-toolbar-actions">
                <span class="reportes-finanzas-preview-toolbar-status js-reportes-finanzas-preview-status">Vista previa lista.</span>
                <button type="button" class="btn page-btn-soft js-reportes-finanzas-preview-print">Imprimir</button>
                <button type="button" class="btn page-btn-primary js-reportes-finanzas-preview-download">Descargar PDF</button>
            </div>
        </div>

        <div class="reportes-finanzas-preview-pages">
            <section class="reportes-finanzas-paper js-reportes-finanzas-paper">
                <div class="reportes-finanzas-paper-head">
                    <div>
                        <small class="d-block text-uppercase fw-bold text-secondary">Reporte financiero</small>
                        <h1>{{ $preview['title'] ?? 'Reporte de finanzas 360' }}</h1>
                        <p>{{ $preview['subtitle'] ?? 'Analitica financiera consolidada.' }}</p>
                    </div>

                    <div class="reportes-finanzas-paper-company">
                        <div class="reportes-finanzas-paper-company-brand">
                            @if (!empty($company['logo_data_uri']))
                                <span class="reportes-finanzas-paper-logo">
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

                <div class="reportes-finanzas-chip-grid">
                    @foreach (($preview['filters_snapshot'] ?? []) as $item)
                        <article class="reportes-finanzas-chip">
                            <span>{{ $item['label'] ?? 'Dato' }}</span>
                            <strong>{{ $item['value'] ?? '-' }}</strong>
                        </article>
                    @endforeach
                </div>

                <div class="reportes-finanzas-summary-grid">
                    <article class="reportes-finanzas-summary-box">
                        <span>Saldo</span>
                        <strong>{{ $summary['balance_total_label'] ?? '0,00' }}</strong>
                        <p>{{ $summary['balance_caption'] ?? 'Saldo por moneda' }}</p>
                    </article>
                    <article class="reportes-finanzas-summary-box">
                        <span>Ingresos</span>
                        <strong>{{ $summary['income_total_label'] ?? '0,00' }}</strong>
                        <p>Creditos y cobros</p>
                    </article>
                    <article class="reportes-finanzas-summary-box">
                        <span>Egresos</span>
                        <strong>{{ $summary['expense_total_label'] ?? '0,00' }}</strong>
                        <p>Debitos e IGTF</p>
                    </article>
                    <article class="reportes-finanzas-summary-box">
                        <span>Neto</span>
                        <strong>{{ $summary['net_total_label'] ?? '0,00' }}</strong>
                        <p>Flujo del periodo</p>
                    </article>
                    <article class="reportes-finanzas-summary-box">
                        <span>Cobros</span>
                        <strong>{{ $summary['payments_count_label'] ?? '0' }}</strong>
                        <p>Pagos autorizados</p>
                    </article>
                    <article class="reportes-finanzas-summary-box">
                        <span>IGTF</span>
                        <strong>{{ $summary['igtf_total_label'] ?? '0,00' }}</strong>
                        <p>Movimientos detectados</p>
                    </article>
                </div>

                <div class="reportes-finanzas-chip-grid">
                    @forelse ($insights as $insight)
                        <article class="reportes-finanzas-preview-insight">
                            <small>{{ $insight['title'] ?? 'Insight' }}</small>
                            <strong>{{ $insight['title'] ?? 'Lectura ejecutiva' }}</strong>
                            <p>{{ $insight['body'] ?? '' }}</p>
                        </article>
                    @empty
                        <article class="reportes-finanzas-preview-insight">
                            <small>Insight</small>
                            <strong>Sin lecturas automaticas</strong>
                            <p>No hay datos suficientes para generar insights del periodo.</p>
                        </article>
                    @endforelse
                </div>

                <div class="reportes-finanzas-preview-chart-grid">
                    <article class="reportes-finanzas-preview-panel">
                        <span>Flujo diario</span>
                        <strong>{{ data_get($dashboard, 'charts.daily.subtitle', 'Tendencia diaria') }}</strong>
                        <div class="reportes-finanzas-preview-chart js-reportes-finanzas-preview-chart" data-chart="daily"></div>
                    </article>
                    <article class="reportes-finanzas-preview-panel">
                        <span>Ingresos vs egresos</span>
                        <strong>{{ data_get($dashboard, 'charts.nature.subtitle', 'Comparacion del periodo') }}</strong>
                        <div class="reportes-finanzas-preview-chart js-reportes-finanzas-preview-chart" data-chart="nature"></div>
                    </article>
                    <article class="reportes-finanzas-preview-panel">
                        <span>Saldos por cuenta</span>
                        <strong>{{ data_get($dashboard, 'charts.balances.subtitle', 'Liquidez por cuenta') }}</strong>
                        <div class="reportes-finanzas-preview-chart js-reportes-finanzas-preview-chart" data-chart="balances"></div>
                    </article>
                    <article class="reportes-finanzas-preview-panel">
                        <span>Mix por metodo</span>
                        <strong>{{ data_get($dashboard, 'charts.methods.subtitle', 'Cobros autorizados') }}</strong>
                        <div class="reportes-finanzas-preview-chart js-reportes-finanzas-preview-chart" data-chart="methods"></div>
                    </article>
                </div>

                <div class="reportes-finanzas-preview-footer">
                    <span>Generado {{ \Carbon\Carbon::parse($generatedAt)->format('d/m/Y h:i A') }}</span>
                    <span>Pagina 1 de {{ $totalPages }}</span>
                </div>
            </section>

            <section class="reportes-finanzas-paper js-reportes-finanzas-paper">
                <div>
                    <small class="d-block text-uppercase fw-bold text-secondary">Liquidez y cobros</small>
                    <h2 class="reportes-finanzas-preview-section-title">Rankings ejecutivos</h2>
                </div>

                <div class="reportes-finanzas-preview-rank-grid">
                    <article class="reportes-finanzas-preview-panel">
                        <span>{{ data_get($dashboard, 'rankings.accounts.title', 'Top cuentas') }}</span>
                        <strong>{{ data_get($dashboard, 'rankings.accounts.subtitle', 'Cuentas con mayor saldo.') }}</strong>
                        <div class="reportes-finanzas-preview-ranking">
                            @forelse ($accounts as $item)
                                <article class="reportes-finanzas-preview-ranking-item">
                                    <div>
                                        <strong>{{ $item['label'] ?? 'Cuenta' }}</strong>
                                        <small>{{ $item['support_label'] ?? '' }}</small>
                                    </div>
                                    <span class="reportes-finanzas-preview-ranking-metric">{{ $item['metric_label'] ?? '0,00' }}</span>
                                </article>
                            @empty
                                <article class="reportes-finanzas-preview-ranking-item">
                                    <div>
                                        <strong>Sin datos</strong>
                                        <small>No hay cuentas para el filtro.</small>
                                    </div>
                                    <span class="reportes-finanzas-preview-ranking-metric">0,00</span>
                                </article>
                            @endforelse
                        </div>
                    </article>

                    <article class="reportes-finanzas-preview-panel">
                        <span>{{ data_get($dashboard, 'rankings.methods.title', 'Top metodos') }}</span>
                        <strong>{{ data_get($dashboard, 'rankings.methods.subtitle', 'Metodos con mayor cobro.') }}</strong>
                        <div class="reportes-finanzas-preview-ranking">
                            @forelse ($methods as $item)
                                <article class="reportes-finanzas-preview-ranking-item">
                                    <div>
                                        <strong>{{ $item['label'] ?? 'Metodo' }}</strong>
                                        <small>{{ $item['support_label'] ?? '' }}</small>
                                    </div>
                                    <span class="reportes-finanzas-preview-ranking-metric">{{ $item['metric_label'] ?? '0,00' }}</span>
                                </article>
                            @empty
                                <article class="reportes-finanzas-preview-ranking-item">
                                    <div>
                                        <strong>Sin datos</strong>
                                        <small>No hay cobros autorizados en el rango.</small>
                                    </div>
                                    <span class="reportes-finanzas-preview-ranking-metric">0,00</span>
                                </article>
                            @endforelse
                        </div>
                    </article>
                </div>

                <div class="reportes-finanzas-chip-grid">
                    @forelse ($balances as $balance)
                        <article class="reportes-finanzas-chip">
                            <span>Saldo {{ $balance['currency'] ?? '' }}</span>
                            <strong>{{ $balance['total_label'] ?? '0,00' }}</strong>
                            <p>
                                {{ number_format((int) ($balance['accounts'] ?? 0), 0, ',', '.') }} cuentas incluidas.
                                @if (!empty($balance['total_alternate_equivalent_label']))
                                    Equiv. {{ $balance['total_alternate_equivalent_label'] }}.
                                @endif
                            </p>
                        </article>
                    @empty
                        <article class="reportes-finanzas-chip">
                            <span>Saldo</span>
                            <strong>0,00</strong>
                            <p>No hay cuentas financieras disponibles.</p>
                        </article>
                    @endforelse
                    <article class="reportes-finanzas-chip">
                        <span>Detalle incluido</span>
                        <strong>{{ number_format((int) ($preview['detail_count'] ?? 0), 0, ',', '.') }} registros</strong>
                        <p>{{ !empty($preview['truncated']) ? 'El detalle se limito para mantener el PDF legible.' : 'Se incluyo el detalle completo disponible para la vista previa.' }}</p>
                    </article>
                    <article class="reportes-finanzas-chip">
                        <span>Generacion</span>
                        <strong>{{ \Carbon\Carbon::parse($generatedAt)->format('d/m/Y h:i A') }}</strong>
                        <p>Snapshot financiero alineado con los filtros activos.</p>
                    </article>
                </div>

                <div class="reportes-finanzas-preview-footer">
                    <span>Reporte profesional de finanzas 360</span>
                    <span>Pagina 2 de {{ $totalPages }}</span>
                </div>
            </section>

            @foreach ($detailChunks as $chunkIndex => $chunk)
                <section class="reportes-finanzas-paper js-reportes-finanzas-paper">
                    <div>
                        <small class="d-block text-uppercase fw-bold text-secondary">Timeline financiero</small>
                        <h2 class="reportes-finanzas-preview-section-title">Operaciones del periodo</h2>
                    </div>

                    <table class="reportes-finanzas-preview-detail-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Origen</th>
                                <th>Cuenta / metodo</th>
                                <th>Nat.</th>
                                <th>Moneda</th>
                                <th class="is-right">Monto</th>
                                <th class="is-right">Equivalente</th>
                                <th>Referencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chunk as $row)
                                <tr>
                                    <td>{{ $row['date_label'] ?? '-' }}</td>
                                    <td>{{ $row['source_label'] ?? 'Movimiento' }}</td>
                                    <td>{{ ($row['account_label'] ?? 'Sin cuenta') . ' / ' . ($row['method_label'] ?? 'Sin metodo') }}</td>
                                    <td>{{ $row['naturaleza_label'] ?? '-' }}</td>
                                    <td>{{ $row['moneda'] ?? 'VES' }}</td>
                                    <td class="is-right">{{ $row['amount_native_label'] ?? '0,00' }}</td>
                                    <td class="is-right">{{ ($row['amount_alternate_equivalent_label'] ?? '') ?: 'N/D' }}</td>
                                    <td>{{ $row['reference'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="reportes-finanzas-preview-footer">
                        <span>{{ !empty($preview['truncated']) ? 'Detalle parcial del periodo filtrado.' : 'Detalle consolidado del periodo filtrado.' }}</span>
                        <span>Pagina {{ 3 + $chunkIndex }} de {{ $totalPages }}</span>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>

<script id="reportes-finanzas-preview-payload" type="application/json">@json($dashboard)</script>
</body>
</html>
