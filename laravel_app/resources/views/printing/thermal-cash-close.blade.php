<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trim((string) ($document['title'] ?? 'Ticket cierre de caja')) }}</title>
    @if (!empty($inlineCss))
        <style>{!! $inlineCss !!}</style>
    @else
        @php
            $hasViteManifest = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'));
        @endphp
        @if ($hasViteManifest)
            @vite(['resources/css/app.css', 'resources/js/ticket-print-browser.js'])
        @else
            @php
                $cssFallbackFiles = glob(public_path('build/assets/app-*.css')) ?: [];
                usort($cssFallbackFiles, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
                $cssFallback = $cssFallbackFiles[0] ?? null;

                $jsFallbackFiles = glob(public_path('build/assets/ticket-print-browser-*.js')) ?: [];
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
    @endif
    @php
        $pageWidthMm = ((int) data_get($document ?? [], 'template.ancho_mm', 58) <= 58) ? 58 : 80;
    @endphp
    <style>
        body.ticket-print-page {
            margin: 0;
            background: #eef3fb;
            color: #111827;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        .ticket-print-shell {
            min-height: 100vh;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
        }

        .ticket-print-toolbar {
            width: min(100%, 520px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.9rem 1rem;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 20px 42px rgba(15, 23, 42, 0.12);
        }

        .ticket-print-toolbar-copy small {
            display: block;
            color: #64748b;
        }

        .ticket-print-stack {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .ticket-print-copy {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        @media (max-width: 767px) {
            .ticket-print-shell {
                padding: 0.8rem;
            }

            .ticket-print-toolbar {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }
        }

        @media print {
            @page {
                size: auto;
                margin: 0;
            }

            html,
            body.ticket-print-page {
                background: #ffffff;
                margin: 0 !important;
                padding: 0 !important;
                min-height: auto !important;
                height: auto !important;
                overflow: visible !important;
            }

            .ticket-print-shell {
                min-height: auto !important;
                height: auto !important;
                padding: 0 !important;
                margin: 0 !important;
                gap: 0 !important;
                display: block !important;
            }

            .ticket-print-toolbar {
                display: none !important;
            }

            .ticket-print-stack,
            .ticket-print-copy {
                width: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
                break-after: page;
                page-break-after: always;
            }

            .ticket-print-stack {
                gap: 0 !important;
            }

            .ticket-print-copy:last-child {
                break-after: auto;
                page-break-after: auto;
            }

            .ticket-preview-paper {
                box-sizing: border-box !important;
                width: {{ $pageWidthMm }}mm !important;
                min-width: {{ $pageWidthMm }}mm !important;
                max-width: {{ $pageWidthMm }}mm !important;
                box-shadow: none !important;
                border: 0 !important;
                border-radius: 0 !important;
                margin: 0 !important;
                padding: 2.4mm 2.2mm !important;
                overflow: visible !important;
                transform: none !important;
            }
        }
    </style>
</head>
@php
    $company = is_array($document['company'] ?? null) ? $document['company'] : [];
    $template = is_array($document['template'] ?? null) ? $document['template'] : [];
    $close = is_array($document['close'] ?? null) ? $document['close'] : [];
    $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
    $print = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
    $head = is_array($config['encabezado'] ?? null) ? $config['encabezado'] : [];
    $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
    $style = is_array($config['formato'] ?? null) ? $config['formato'] : [];
    $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];
    $copies = max(1, (int) ($print['copias'] ?? 1));
    if (!empty($forcedCopyCount)) {
        $copies = max(1, (int) $forcedCopyCount);
    }
    $renderCopyStart = !empty($forcedCopyIndex) ? max(1, (int) $forcedCopyIndex) : 1;
    $renderCopyEnd = !empty($forcedCopyIndex) ? max($renderCopyStart, (int) $forcedCopyIndex) : $copies;
    $widthClass = ((int) ($template['ancho_mm'] ?? 58) <= 58) ? 'is-width-58' : 'is-width-80';
    $fontClass = trim((string) ($style['familia_fuente'] ?? 'mono')) === 'clean' ? 'is-font-clean' : 'is-font-mono';
    $densityClass = 'is-density-' . trim((string) ($style['densidad'] ?? 'normal'));
    $logoUrl = (bool) ($head['mostrar_logo'] ?? false) ? trim((string) ($company['logo_data_uri'] ?? $company['logo_url'] ?? '')) : '';
    $separatorLength = ((int) ($template['ancho_mm'] ?? 58) <= 58) ? 28 : 40;
    $separatorChar = match (trim((string) ($style['estilo_separador'] ?? 'guiones'))) {
        'doble' => '=',
        'puntos' => '.',
        'espacio' => ' ',
        default => '-',
    };
    $separator = str_repeat($separatorChar, $separatorLength);
    $headerLines = [];
    if ((bool) ($head['mostrar_nombre_comercial'] ?? true) && trim((string) ($company['nombre_comercial'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'title', 'value' => trim((string) $company['nombre_comercial'])];
    }
    if ((bool) ($head['mostrar_razon_social'] ?? false) && trim((string) ($company['razon_social'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'text', 'value' => trim((string) $company['razon_social'])];
    }
    if ((bool) ($head['mostrar_documento_fiscal'] ?? true) && trim((string) ($company['documento_fiscal'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'text', 'value' => trim((string) $company['documento_fiscal'])];
    }
    if (trim((string) ($head['linea_personalizada'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'accent', 'value' => trim((string) ($head['linea_personalizada'] ?? ''))];
    }
    $headerMeta = array_values(array_filter([
        (bool) ($head['mostrar_sucursal'] ?? true) ? trim((string) ($close['branch'] ?? '')) : '',
        (bool) ($head['mostrar_fecha_hora'] ?? true) ? trim((string) ($close['closed_at'] ?? '')) : '',
        (bool) ($head['mostrar_numero_documento'] ?? true) ? trim((string) ($close['documento_numero'] ?? '')) : '',
    ]));
    $monogram = mb_strtoupper(mb_substr(trim((string) ($company['nombre_comercial'] ?? 'E')), 0, 1));
    $opening = is_array($close['opening'] ?? null) ? $close['opening'] : [];
    $totals = is_array($close['totals'] ?? null) ? $close['totals'] : [];
    $methods = is_array($close['methods'] ?? null) ? $close['methods'] : [];
    $arqueo = is_array($close['arqueo'] ?? null) ? $close['arqueo'] : [];
    $facturas = is_array($close['facturas'] ?? null) ? $close['facturas'] : [];
    $formatMoney = static fn ($amount, $currency = 'VES') => trim((string) $currency) . ' ' . number_format((float) $amount, 2, ',', '.');
    $formatSigned = static fn ($amount) => ((float) $amount > 0 ? '+' : ((float) $amount < 0 ? '-' : '')) . $formatMoney(abs((float) $amount), 'VES');
@endphp
<body
    class="ticket-print-page"
    data-ticket-print-page
    data-ticket-auto-print="{{ !empty($autoprint) ? '1' : '0' }}"
    data-ticket-embedded="{{ !empty($embedded) ? '1' : '0' }}"
>
    <main class="ticket-print-shell">
        @if (empty($embedded))
            <section class="ticket-print-toolbar">
                <div class="ticket-print-toolbar-copy">
                    <strong>{{ trim((string) ($document['title'] ?? 'Ticket cierre de caja')) }}</strong>
                    <small>{{ trim((string) ($template['nombre'] ?? 'Plantilla cierre')) }} | {{ (int) ($template['ancho_mm'] ?? 58) }} mm</small>
                </div>
                <button type="button" class="btn page-btn-primary js-ticket-print-now">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>
                    Imprimir ahora
                </button>
            </section>
        @endif

        <section class="ticket-print-stack">
            @for ($copyIndex = $renderCopyStart; $copyIndex <= $renderCopyEnd; $copyIndex++)
                <article class="ticket-print-copy {{ $copyIndex > 1 ? 'is-secondary' : '' }}">
                    <div
                        class="ticket-preview-paper {{ $widthClass }} {{ $fontClass }} {{ $densityClass }}"
                        style="--ticket-base-size:{{ (int) ($style['tamano_base'] ?? 11) }}px; --ticket-title-size:{{ (int) ($style['tamano_titulo'] ?? 15) }}px; --ticket-line-height:{{ (float) ($style['altura_linea'] ?? 1.28) }};"
                    >
                        <article class="ticket-paper">
                            <header class="ticket-paper-header is-{{ trim((string) ($head['alineacion'] ?? 'center')) }}">
                                @if ($logoUrl !== '')
                                    <div class="ticket-paper-logo-wrap">
                                        <img src="{{ $logoUrl }}" alt="Logo" class="ticket-paper-logo" style="--ticket-logo-scale:{{ (float) ($style['escala_logo'] ?? 1) }};">
                                    </div>
                                @else
                                    <div class="ticket-paper-monogram">{{ $monogram !== '' ? $monogram : 'E' }}</div>
                                @endif

                                @foreach ($headerLines as $line)
                                    <div class="{{ $line['type'] === 'title' ? 'ticket-paper-company' : ($line['type'] === 'accent' ? 'ticket-paper-accent' : 'ticket-paper-line') }}">
                                        {{ $line['value'] }}
                                    </div>
                                @endforeach

                                @if ($headerMeta !== [])
                                    <div class="ticket-paper-meta-line">{{ implode(' | ', $headerMeta) }}</div>
                                @endif
                            </header>

                            <div class="ticket-paper-separator">{{ $separator }}</div>

                            <section class="ticket-paper-section">
                                @if (!empty($detail['mostrar_usuario_apertura']))
                                    <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Usr apertura:</span><span class="ticket-paper-kv-value">{{ trim((string) ($close['opening_user'] ?? 'N/D')) }}</span></div>
                                @endif
                                @if (!empty($detail['mostrar_usuario_cierre']))
                                    <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Usr cierre:</span><span class="ticket-paper-kv-value">{{ trim((string) ($close['closing_user'] ?? 'N/D')) }}</span></div>
                                @endif
                                <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Apertura:</span><span class="ticket-paper-kv-value">{{ trim((string) ($close['opened_at'] ?? 'N/D')) }}</span></div>
                                <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Cierre:</span><span class="ticket-paper-kv-value">{{ trim((string) ($close['closed_at'] ?? 'N/D')) }}</span></div>
                                @if (trim((string) ($close['equipo'] ?? '')) !== '')
                                    <div class="ticket-paper-kv"><span class="ticket-paper-kv-label">Equipo:</span><span class="ticket-paper-kv-value">{{ trim((string) $close['equipo']) }}</span></div>
                                @endif
                            </section>

                            @if (!empty($detail['mostrar_apertura']) && !empty($opening['detalles']))
                                <div class="ticket-paper-separator">{{ $separator }}</div>
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Montos de apertura</div>
                                    @foreach ((array) ($opening['detalles'] ?? []) as $row)
                                        <div class="ticket-paper-row">
                                            <span>{{ trim((string) ($row['nombre'] ?? 'Metodo')) }}</span>
                                            <strong>{{ $formatMoney((float) ($row['monto'] ?? 0), trim((string) ($row['moneda'] ?? 'VES'))) }}</strong>
                                        </div>
                                    @endforeach
                                </section>
                            @endif

                            @if (!empty($detail['mostrar_totales_operacion']))
                                <div class="ticket-paper-separator">{{ $separator }}</div>
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Resumen de operacion</div>
                                    <div class="ticket-paper-row"><span>Facturas emitidas</span><strong>{{ (int) ($totals['facturas_emitidas'] ?? 0) }}</strong></div>
                                    <div class="ticket-paper-row"><span>Cobros VES</span><strong>{{ $formatMoney((float) ($totals['cobros_total_ves'] ?? 0), 'VES') }}</strong></div>
                                    <div class="ticket-paper-row"><span>Cambio VES</span><strong>{{ $formatMoney((float) ($totals['cambios_total_ves'] ?? 0), 'VES') }}</strong></div>
                                    <div class="ticket-paper-row is-total"><span>Neto operacion</span><strong>{{ $formatMoney((float) ($totals['neto_operacion_ves'] ?? 0), 'VES') }}</strong></div>
                                    <div class="ticket-paper-row"><span>Teorico arqueo</span><strong>{{ $formatMoney((float) ($totals['teorico_arqueo_total_ves'] ?? 0), 'VES') }}</strong></div>
                                    <div class="ticket-paper-row"><span>Declarado</span><strong>{{ $formatMoney((float) ($totals['declarado_total_ves'] ?? 0), 'VES') }}</strong></div>
                                    @if (!empty($detail['mostrar_diferencia']))
                                        <div class="ticket-paper-row is-total"><span>Diferencia total</span><strong>{{ $formatSigned((float) ($totals['diferencia_total_ves'] ?? 0)) }}</strong></div>
                                    @endif
                                </section>
                            @endif

                            @if (!empty($detail['mostrar_totales_por_metodo']) && $methods !== [])
                                <div class="ticket-paper-separator">{{ $separator }}</div>
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Totales por medio</div>
                                    <div class="ticket-paper-items">
                                        @foreach ($methods as $row)
                                            @php
                                                $methodCurrency = trim((string) ($row['moneda'] ?? 'VES'));
                                                $methodNet = array_key_exists('neto', (array) $row) ? (float) ($row['neto'] ?? 0) : (float) ($row['neto_ves'] ?? 0);
                                                $methodPayments = array_key_exists('cobros', (array) $row) ? (float) ($row['cobros'] ?? 0) : (float) ($row['cobros_ves'] ?? 0);
                                                $methodChanges = array_key_exists('cambios', (array) $row) ? (float) ($row['cambios'] ?? 0) : (float) ($row['cambios_ves'] ?? 0);
                                            @endphp
                                            <article class="ticket-paper-item">
                                                <div class="ticket-paper-item-main">
                                                    <span>{{ trim((string) ($row['label'] ?? $row['nombre'] ?? 'Medio')) }}</span>
                                                    <strong>{{ $formatMoney($methodNet, $methodCurrency) }}</strong>
                                                </div>
                                                <div class="ticket-paper-item-meta {{ ((int) ($template['ancho_mm'] ?? 58) <= 58) ? 'is-stack' : '' }}">
                                                    <span>Cobros {{ $formatMoney($methodPayments, $methodCurrency) }}</span>
                                                    <span>Cambio {{ $formatMoney($methodChanges, $methodCurrency) }}</span>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            @if (!empty($detail['mostrar_arqueo']) && $arqueo !== [])
                                <div class="ticket-paper-separator">{{ $separator }}</div>
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Arqueo</div>
                                    <div class="ticket-paper-items">
                                        @foreach ($arqueo as $row)
                                            <article class="ticket-paper-item">
                                                <div class="ticket-paper-item-main">
                                                    <span>{{ trim((string) ($row['nombre'] ?? 'Saldo')) }}</span>
                                                    <strong>{{ $formatMoney((float) ($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0), trim((string) ($row['moneda'] ?? 'VES'))) }}</strong>
                                                </div>
                                                <div class="ticket-paper-item-meta {{ ((int) ($template['ancho_mm'] ?? 58) <= 58) ? 'is-stack' : '' }}">
                                                    <span>Teorico {{ $formatMoney((float) ($row['monto_teorico'] ?? 0), trim((string) ($row['moneda'] ?? 'VES'))) }}</span>
                                                    <span>Dif. {{ $formatSigned((float) ($row['diferencia_ves'] ?? 0)) }}</span>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            @if (!empty($detail['mostrar_facturas']) && $facturas !== [])
                                <div class="ticket-paper-separator">{{ $separator }}</div>
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Facturas</div>
                                    <div class="ticket-paper-items">
                                        @foreach ($facturas as $row)
                                            <article class="ticket-paper-item">
                                                <div class="ticket-paper-item-main">
                                                    <span>{{ trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))) }}</span>
                                                    <strong>{{ $formatMoney((float) ($row['total_ves'] ?? 0), 'VES') }}</strong>
                                                </div>
                                                <div class="ticket-paper-item-meta is-stack">
                                                    <span>{{ trim((string) ($row['cliente'] ?? 'Cliente no disponible')) }}</span>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            <div class="ticket-paper-separator">{{ $separator }}</div>

                            <footer class="ticket-paper-footer">
                                @if (!empty($foot['mostrar_gracias']) && trim((string) ($foot['mensaje_gracias'] ?? '')) !== '')
                                    <div class="ticket-paper-thanks">{{ trim((string) ($foot['mensaje_gracias'] ?? '')) }}</div>
                                @endif
                                @if (!empty($detail['mostrar_observaciones']) && trim((string) ($close['observaciones_apertura'] ?? '')) !== '')
                                    <div class="ticket-paper-legal">Apertura: {{ trim((string) ($close['observaciones_apertura'] ?? '')) }}</div>
                                @endif
                                @if (!empty($detail['mostrar_observaciones']) && trim((string) ($close['observaciones_cierre'] ?? '')) !== '')
                                    <div class="ticket-paper-legal">Cierre: {{ trim((string) ($close['observaciones_cierre'] ?? '')) }}</div>
                                @endif
                                @if (trim((string) ($foot['nota_legal'] ?? '')) !== '')
                                    <div class="ticket-paper-legal">{{ trim((string) ($foot['nota_legal'] ?? '')) }}</div>
                                @endif
                                @if (!empty($foot['mostrar_etiqueta_copia']) && $copies > 1)
                                    <div class="ticket-paper-copy">{{ trim((string) ($print['etiqueta_copia'] ?? 'CIERRE')) }} {{ $copyIndex }}/{{ $copies }}</div>
                                @endif
                                @if (!empty($foot['mostrar_linea_corte']) || !empty($print['corte_final']))
                                    <div class="ticket-paper-cut">{{ $separator }}</div>
                                @endif
                            </footer>
                        </article>
                    </div>
                </article>
            @endfor
        </section>
    </main>
</body>
</html>
