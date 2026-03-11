<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trim((string) ($document['title'] ?? 'Ticket termico')) }}</title>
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

        .ticket-print-toolbar-copy {
            min-width: 0;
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

        .ticket-print-copy.is-secondary .ticket-preview-paper {
            opacity: 0.98;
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
    $sale = is_array($document['sale'] ?? null) ? $document['sale'] : [];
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
    $qrMaxSize = ((int) ($template['ancho_mm'] ?? 58) <= 58) ? 176 : 220;
    $codeSize = max(72, min($qrMaxSize, (int) ($foot['tamano_qr'] ?? (((int) ($template['ancho_mm'] ?? 58) <= 58) ? 96 : 112))));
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
    if ((bool) ($head['mostrar_telefonos'] ?? false)) {
        $phones = implode(' | ', array_values(array_filter([
            trim((string) ($company['telefono_principal'] ?? '')),
            trim((string) ($company['telefono_secundario'] ?? '')),
        ])));
        if (trim($phones) !== '') {
            $headerLines[] = ['type' => 'text', 'value' => trim($phones)];
        }
    }
    if ((bool) ($head['mostrar_email'] ?? false) && trim((string) ($company['email'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'text', 'value' => trim((string) $company['email'])];
    }
    if ((bool) ($head['mostrar_sitio_web'] ?? false) && trim((string) ($company['sitio_web'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'text', 'value' => trim((string) $company['sitio_web'])];
    }
    if ((bool) ($head['mostrar_direccion'] ?? false) && trim((string) ($company['direccion_fiscal'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'text', 'value' => trim((string) $company['direccion_fiscal'])];
    }
    if (trim((string) ($company['slogan'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'accent', 'value' => trim((string) $company['slogan'])];
    }
    if (trim((string) ($head['linea_personalizada'] ?? '')) !== '') {
        $headerLines[] = ['type' => 'accent', 'value' => trim((string) ($head['linea_personalizada'] ?? ''))];
    }
    $headerMeta = array_values(array_filter([
        (bool) ($head['mostrar_sucursal'] ?? true) ? trim((string) ($sale['branch'] ?? '')) : '',
        (bool) ($head['mostrar_fecha_hora'] ?? true) ? trim((string) ($sale['fecha_label'] ?? '')) : '',
        (bool) ($head['mostrar_numero_documento'] ?? true) ? trim((string) ($sale['documento_numero'] ?? '')) : '',
    ]));
    $codeType = trim((string) ($sale['machine_code_type'] ?? ($foot['codigo_tipo'] ?? 'qr'))) === 'barcode' ? 'barcode' : 'qr';
    $codeValue = trim((string) ($sale['machine_code_value'] ?? ''));
    if ($codeValue === '') {
        $codeValue = trim((string) ($sale['documento_numero'] ?? ''));
    }
    $codeLabel = trim((string) ($sale['machine_code_label'] ?? ''));
    if ($codeLabel === '') {
        $codeLabel = trim((string) ($foot['texto_qr'] ?? ''));
    }
    if ($codeLabel === '') {
        $codeLabel = $codeValue;
    }
    $codeDataUri = trim((string) ($sale['machine_code_data_uri'] ?? ''));
    $monogram = mb_strtoupper(mb_substr(trim((string) ($company['nombre_comercial'] ?? 'E')), 0, 1));
    $formatMoney = static fn ($amount, $currency) => trim((string) $currency) . ' ' . number_format((float) $amount, 2, ',', '.');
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
                    <strong>{{ trim((string) ($document['title'] ?? 'Ticket termico')) }}</strong>
                    <small>{{ trim((string) ($template['nombre'] ?? 'Plantilla termica')) }} | {{ (int) ($template['ancho_mm'] ?? 58) }} mm</small>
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
                        style="--ticket-base-size:{{ (int) ($style['tamano_base'] ?? 11) }}px; --ticket-title-size:{{ (int) ($style['tamano_titulo'] ?? 15) }}px; --ticket-line-height:{{ (float) ($style['altura_linea'] ?? 1.28) }}; --ticket-qr-size:{{ $codeSize }}px;"
                    >
                        <article class="ticket-paper">
                            <header class="ticket-paper-header is-{{ trim((string) ($head['alineacion'] ?? 'center')) }}">
                                @if ($logoUrl !== '')
                                    <div class="ticket-paper-logo-wrap">
                                        <img src="{{ $logoUrl }}" alt="Logo" class="ticket-paper-logo" style="--ticket-logo-scale:{{ (float) ($style['escala_logo'] ?? 1) }};">
                                    </div>
                                @elseif (!empty($head['mostrar_logo']))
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

                            @if (!empty($detail['mostrar_cliente']) || !empty($detail['mostrar_cajero']))
                                <section class="ticket-paper-section">
                                    @if (!empty($detail['mostrar_cliente']))
                                        <div class="ticket-paper-row"><span>Cliente</span><span>{{ trim((string) ($sale['customer'] ?? 'Cliente no disponible')) }}</span></div>
                                    @endif
                                    @if (!empty($detail['mostrar_cajero']))
                                        <div class="ticket-paper-row"><span>Cajero</span><span>{{ trim((string) ($sale['cashier'] ?? 'Sistema')) }}</span></div>
                                    @endif
                                </section>
                            @endif

                            <section class="ticket-paper-section">
                                <div class="ticket-paper-subtitle">Detalle</div>
                                <div class="ticket-paper-items">
                                    @foreach ((array) ($sale['items'] ?? []) as $item)
                                        <article class="ticket-paper-item">
                                            <div class="ticket-paper-item-main">
                                                <span>{{ trim((string) ($item['name'] ?? 'Item')) }}</span>
                                                <strong>{{ $formatMoney((float) ($item['total'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</strong>
                                            </div>
                                            <div class="ticket-paper-item-meta {{ ((int) ($template['ancho_mm'] ?? 58) <= 58) ? 'is-stack' : '' }}">
                                                @if (!empty($detail['mostrar_sku']) && trim((string) ($item['sku'] ?? '')) !== '')
                                                    <span>{{ trim((string) $item['sku']) }}</span>
                                                @endif
                                                @if (!empty($detail['mostrar_precio_unitario']))
                                                    <span>{{ trim((string) ($item['qty_label'] ?? '1')) }} x {{ $formatMoney((float) ($item['unit_price_display'] ?? $item['unit_price'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</span>
                                                @else
                                                    <span>Cant. {{ trim((string) ($item['qty_label'] ?? '1')) }}</span>
                                                @endif
                                                @if (!empty($detail['mostrar_descuentos']) && abs((float) ($item['discount'] ?? 0)) > 0.009)
                                                    <span>Desc. {{ $formatMoney((float) ($item['discount'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</span>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </section>

                            <div class="ticket-paper-separator">{{ $separator }}</div>

                            <section class="ticket-paper-section">
                                @if (!empty($detail['mostrar_impuestos']))
                                    <div class="ticket-paper-row"><span>Subtotal</span><strong>{{ $formatMoney((float) ($sale['subtotal'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</strong></div>
                                    <div class="ticket-paper-row"><span>IVA</span><strong>{{ $formatMoney((float) ($sale['iva'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</strong></div>
                                @endif
                                @if (!empty($detail['mostrar_igtf']) && abs((float) ($sale['igtf'] ?? 0)) > 0.009)
                                    <div class="ticket-paper-row"><span>IGTF</span><strong>{{ $formatMoney((float) ($sale['igtf'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</strong></div>
                                @endif
                                <div class="ticket-paper-row is-total"><span>Total</span><strong>{{ $formatMoney((float) ($sale['total'] ?? 0), trim((string) ($sale['currency'] ?? 'VES'))) }}</strong></div>
                                @if (!empty($detail['mostrar_totales_alternos']))
                                    <div class="ticket-paper-row"><span>Total VES</span><strong>{{ $formatMoney((float) ($sale['total_ves'] ?? 0), 'VES') }}</strong></div>
                                    @if (($sale['total_usd'] ?? null) !== null)
                                        <div class="ticket-paper-row"><span>Total USD</span><strong>{{ $formatMoney((float) $sale['total_usd'], 'USD') }}</strong></div>
                                    @endif
                                    @if (($sale['usd_rate_to_ves'] ?? null) !== null)
                                        <div class="ticket-paper-row is-note"><span>Tasa USD/VES</span><span>{{ number_format((float) $sale['usd_rate_to_ves'], 2, ',', '.') }}</span></div>
                                    @endif
                                @endif
                            </section>

                            @if (!empty($detail['mostrar_formas_pago']) && !empty($sale['payments']))
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Formas de pago</div>
                                    @foreach ((array) ($sale['payments'] ?? []) as $movement)
                                        <div class="ticket-paper-row">
                                            <span>{{ trim((string) ($movement['name'] ?? 'Metodo')) }}</span>
                                            <strong>{{ $formatMoney((float) ($movement['amount'] ?? 0), trim((string) ($movement['currency'] ?? 'VES'))) }}</strong>
                                        </div>
                                        @if (trim((string) ($movement['note'] ?? '')) !== '')
                                            <div class="ticket-paper-row is-note">
                                                <span>{{ trim((string) $movement['note']) }}</span>
                                                <span></span>
                                            </div>
                                        @endif
                                    @endforeach
                                </section>
                            @endif

                            @if (!empty($detail['mostrar_cambio']) && !empty($sale['changes']))
                                <section class="ticket-paper-section">
                                    <div class="ticket-paper-subtitle">Cambio</div>
                                    @foreach ((array) ($sale['changes'] ?? []) as $movement)
                                        <div class="ticket-paper-row">
                                            <span>{{ trim((string) ($movement['name'] ?? 'Metodo')) }}</span>
                                            <strong>{{ $formatMoney((float) ($movement['amount'] ?? 0), trim((string) ($movement['currency'] ?? 'VES'))) }}</strong>
                                        </div>
                                        @if (trim((string) ($movement['note'] ?? '')) !== '')
                                            <div class="ticket-paper-row is-note">
                                                <span>{{ trim((string) $movement['note']) }}</span>
                                                <span></span>
                                            </div>
                                        @endif
                                    @endforeach
                                </section>
                            @endif

                            <div class="ticket-paper-separator">{{ $separator }}</div>

                            <footer class="ticket-paper-footer">
                                @if (!empty($foot['mostrar_gracias']))
                                    <div class="ticket-paper-thanks">{{ trim((string) ($foot['mensaje_gracias'] ?? 'Gracias por su compra')) }}</div>
                                @endif
                                @if (trim((string) ($foot['nota_legal'] ?? '')) !== '')
                                    <div class="ticket-paper-legal">{{ trim((string) ($foot['nota_legal'] ?? '')) }}</div>
                                @endif
                                @if (!empty($foot['mostrar_qr']) && $codeValue !== '')
                                    <div class="ticket-paper-machine-code is-{{ $codeType }}">
                                        @if ($codeType === 'barcode' && $codeDataUri !== '')
                                            <img src="{{ $codeDataUri }}" alt="Codigo de barras" class="ticket-paper-barcode-image">
                                        @elseif ($codeType === 'barcode')
                                            <div class="ticket-paper-barcode-host js-ticket-print-barcode" data-ticket-barcode="{{ $codeValue }}" data-ticket-code-size="{{ $codeSize }}"></div>
                                        @elseif ($codeDataUri !== '')
                                            <img src="{{ $codeDataUri }}" alt="QR" class="ticket-paper-qr-image">
                                        @else
                                            <div class="ticket-paper-qr-code js-ticket-print-qr" data-ticket-qr="{{ $codeValue }}" data-ticket-code-size="{{ $codeSize }}"></div>
                                        @endif
                                        <div class="ticket-paper-code-text">{{ $codeLabel }}</div>
                                    </div>
                                @endif
                                @if (!empty($foot['mostrar_etiqueta_copia']) && $copies > 1)
                                    <div class="ticket-paper-copy">{{ trim((string) ($print['etiqueta_copia'] ?? 'COPIA')) }} {{ $copyIndex }}/{{ $copies }}</div>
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
