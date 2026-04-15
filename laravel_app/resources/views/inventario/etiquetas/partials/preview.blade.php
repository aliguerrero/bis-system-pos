@php
    $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
    $content = is_array($config['contenido'] ?? null) ? $config['contenido'] : [];
    $format = trim((string) ($config['formato'] ?? 'a4'));
    $mode = trim((string) ($mode ?? 'preview'));
    $labelWidth = (float) ($layout['label_width_mm'] ?? 50);
    $labelHeight = (float) ($layout['label_height_mm'] ?? 30);
    $marginTop = (float) ($layout['margin_top_mm'] ?? 8);
    $marginRight = (float) ($layout['margin_right_mm'] ?? 8);
    $marginBottom = (float) ($layout['margin_bottom_mm'] ?? 8);
    $marginLeft = (float) ($layout['margin_left_mm'] ?? 8);
    $gapH = (float) ($layout['gap_h_mm'] ?? 3);
    $gapV = (float) ($layout['gap_v_mm'] ?? 3);
    $columns = max(1, (int) ($layout['columns'] ?? 4));
    $font = trim((string) ($layout['font_family'] ?? 'Arial'));
    $fontSize = (float) ($layout['font_size_pt'] ?? 10);
    $titleSize = (float) ($layout['title_size_pt'] ?? 11);
    $priceSize = (float) ($layout['price_size_pt'] ?? 12);
    $logoWidth = (float) ($layout['logo_width_mm'] ?? 14);
    $align = trim((string) ($layout['align'] ?? 'left'));
    $thermalOrientation = strtolower(trim((string) ($layout['thermal_orientation'] ?? 'horizontal')));
    if (!in_array($thermalOrientation, ['horizontal', 'vertical'], true)) {
        $thermalOrientation = 'horizontal';
    }
    $isThermal = str_starts_with($format, 'thermal_');
    $previewCols = $isThermal ? 1 : $columns;
    $thermalPaperWidthMm = match ($format) {
        'thermal_80' => 80.0,
        'thermal_58' => 58.0,
        default => 210.0,
    };
    $paperWidthMm = $isThermal && $thermalOrientation === 'horizontal'
        ? max($labelWidth + $marginLeft + $marginRight, $thermalPaperWidthMm)
        : $thermalPaperWidthMm;
    $paperHeightMm = $isThermal
        ? ($thermalOrientation === 'horizontal'
            ? max($labelHeight + $marginTop + $marginBottom, $thermalPaperWidthMm)
            : max($labelHeight + $marginTop + $marginBottom + 18, 72.0))
        : 297.0;
    $previewScale = match ($format) {
        'thermal_58' => $thermalOrientation === 'vertical' ? 5.15 : 3.25,
        'thermal_80' => $thermalOrientation === 'vertical' ? 4.55 : 2.85,
        default => 3.08,
    };
    $itemClass = $isThermal
        ? 'inventario-etiquetas-preview-item is-thermal-item is-thermal-' . $thermalOrientation
        : 'inventario-etiquetas-preview-item is-sheet-item';
@endphp

@if ($mode === 'print')
    <div
        class="inventario-etiquetas-preview-grid inventario-etiquetas-preview-grid-print"
        style="--label-width: {{ number_format($labelWidth, 2, '.', '') }}mm; --label-height: {{ number_format($labelHeight, 2, '.', '') }}mm; --label-margin-top: {{ number_format($marginTop, 2, '.', '') }}mm; --label-margin-right: {{ number_format($marginRight, 2, '.', '') }}mm; --label-margin-bottom: {{ number_format($marginBottom, 2, '.', '') }}mm; --label-margin-left: {{ number_format($marginLeft, 2, '.', '') }}mm; --label-gap-h: {{ number_format($gapH, 2, '.', '') }}mm; --label-gap-v: {{ number_format($gapV, 2, '.', '') }}mm; --label-columns: {{ $previewCols }};"
    >
        @foreach ($labels as $label)
            @php
                $logoDataUri = trim((string) ($label['empresa_logo_data_uri'] ?? ''));
                $logoUrl = trim((string) ($label['empresa_logo_url'] ?? ''));
                $logoSrc = $logoDataUri !== '' ? $logoDataUri : $logoUrl;
                $codeDataUri = trim((string) ($label['codigo_data_uri'] ?? ''));
                $codeClass = trim((string) ($label['codigo_tipo'] ?? 'qr')) === 'barcode' ? 'is-barcode' : 'is-qr';
            @endphp
            <article class="{{ $itemClass }}" style="font-family: {{ $font !== '' ? $font : 'Arial' }}, sans-serif; text-align: {{ $align }};">
                @if (($content['mostrar_logo'] ?? true) && $logoSrc !== '')
                    <div class="inventario-etiquetas-preview-logo segment-logo">
                        <img src="{{ $logoSrc }}" alt="Logo empresa" style="width: {{ number_format($logoWidth, 2, '.', '') }}mm;">
                    </div>
                @endif

                @if ($content['mostrar_empresa'] ?? true)
                    <p class="inventario-etiquetas-preview-company segment-company mb-1" style="font-size: {{ number_format($fontSize, 2, '.', '') }}pt;">
                        {{ $label['empresa_nombre'] ?? '' }}
                    </p>
                @endif

                @if ($content['mostrar_producto'] ?? true)
                    <p class="inventario-etiquetas-preview-name segment-name mb-1" style="font-size: {{ number_format($titleSize, 2, '.', '') }}pt;">
                        {{ $label['nombre'] ?? '' }}
                    </p>
                @endif

                @if (($content['mostrar_sku'] ?? true) && !empty($label['sku']))
                    <p class="inventario-etiquetas-preview-sku segment-sku mb-1" style="font-size: {{ number_format($fontSize, 2, '.', '') }}pt;">
                        SKU: {{ $label['sku'] }}
                    </p>
                @endif

                @if ($content['mostrar_precio'] ?? true)
                    <p class="inventario-etiquetas-preview-price segment-price mb-1" style="font-size: {{ number_format($priceSize, 2, '.', '') }}pt;">
                        @if ($content['mostrar_moneda'] ?? true)
                            {{ $label['precio_mostrar_moneda'] ?? ($label['moneda'] ?? 'VES') }}
                        @endif
                        {{ $label['precio_mostrar_label'] ?? ($label['precio_label'] ?? '0,00') }}
                    </p>
                @endif

                @if (($content['mostrar_codigo'] ?? true) && $codeDataUri !== '')
                    <div class="inventario-etiquetas-preview-code segment-code {{ $codeClass }} mb-1">
                        <img src="{{ $codeDataUri }}" alt="Codigo {{ $label['codigo_tipo'] ?? 'qr' }}">
                    </div>
                @endif

                @if (!empty($label['texto_adicional']))
                    <p class="inventario-etiquetas-preview-note segment-note mb-0" style="font-size: {{ number_format($fontSize, 2, '.', '') }}pt;">
                        {{ $label['texto_adicional'] }}
                    </p>
                @endif
            </article>
        @endforeach
    </div>
@else
    <div class="inventario-etiquetas-preview-stage">
        <div
            class="inventario-etiquetas-preview-paper {{ $isThermal ? 'is-thermal-paper' : 'is-sheet-paper' }} is-orientation-{{ $thermalOrientation }}"
            style="--paper-width-mm: {{ number_format($paperWidthMm, 2, '.', '') }}; --paper-height-mm: {{ number_format($paperHeightMm, 2, '.', '') }}; --preview-scale: {{ number_format($previewScale, 2, '.', '') }};"
        >
            <div
                class="inventario-etiquetas-preview-grid inventario-etiquetas-preview-grid-preview"
                style="--label-width-mm: {{ number_format($labelWidth, 2, '.', '') }}; --label-height-mm: {{ number_format($labelHeight, 2, '.', '') }}; --label-width: {{ number_format($labelWidth, 2, '.', '') }}mm; --label-height: {{ number_format($labelHeight, 2, '.', '') }}mm; --label-margin-top-mm: {{ number_format($marginTop, 2, '.', '') }}; --label-margin-right-mm: {{ number_format($marginRight, 2, '.', '') }}; --label-margin-bottom-mm: {{ number_format($marginBottom, 2, '.', '') }}; --label-margin-left-mm: {{ number_format($marginLeft, 2, '.', '') }}; --label-margin-top: {{ number_format($marginTop, 2, '.', '') }}mm; --label-margin-right: {{ number_format($marginRight, 2, '.', '') }}mm; --label-margin-bottom: {{ number_format($marginBottom, 2, '.', '') }}mm; --label-margin-left: {{ number_format($marginLeft, 2, '.', '') }}mm; --label-gap-h-mm: {{ number_format($gapH, 2, '.', '') }}; --label-gap-v-mm: {{ number_format($gapV, 2, '.', '') }}; --label-gap-h: {{ number_format($gapH, 2, '.', '') }}mm; --label-gap-v: {{ number_format($gapV, 2, '.', '') }}mm; --label-columns: {{ $previewCols }};"
            >
                @foreach ($labels as $label)
                    @php
                        $logoDataUri = trim((string) ($label['empresa_logo_data_uri'] ?? ''));
                        $logoUrl = trim((string) ($label['empresa_logo_url'] ?? ''));
                        $logoSrc = $logoDataUri !== '' ? $logoDataUri : $logoUrl;
                        $codeDataUri = trim((string) ($label['codigo_data_uri'] ?? ''));
                        $codeClass = trim((string) ($label['codigo_tipo'] ?? 'qr')) === 'barcode' ? 'is-barcode' : 'is-qr';
                    @endphp
                    <article class="{{ $itemClass }}" style="font-family: {{ $font !== '' ? $font : 'Arial' }}, sans-serif; text-align: {{ $align }};">
                        @if (($content['mostrar_logo'] ?? true) && $logoSrc !== '')
                            <div class="inventario-etiquetas-preview-logo segment-logo">
                                <img src="{{ $logoSrc }}" alt="Logo empresa" style="--logo-width-mm: {{ number_format($logoWidth, 2, '.', '') }};">
                            </div>
                        @endif

                        @if ($content['mostrar_empresa'] ?? true)
                            <p class="inventario-etiquetas-preview-company segment-company mb-1" style="font-size: {{ number_format($fontSize, 2, '.', '') }}pt;">
                                {{ $label['empresa_nombre'] ?? '' }}
                            </p>
                        @endif

                        @if ($content['mostrar_producto'] ?? true)
                            <p class="inventario-etiquetas-preview-name segment-name mb-1" style="font-size: {{ number_format($titleSize, 2, '.', '') }}pt;">
                                {{ $label['nombre'] ?? '' }}
                            </p>
                        @endif

                        @if (($content['mostrar_sku'] ?? true) && !empty($label['sku']))
                            <p class="inventario-etiquetas-preview-sku segment-sku mb-1" style="font-size: {{ number_format($fontSize, 2, '.', '') }}pt;">
                                SKU: {{ $label['sku'] }}
                            </p>
                        @endif

                        @if ($content['mostrar_precio'] ?? true)
                            <p class="inventario-etiquetas-preview-price segment-price mb-1" style="font-size: {{ number_format($priceSize, 2, '.', '') }}pt;">
                                @if ($content['mostrar_moneda'] ?? true)
                                    {{ $label['precio_mostrar_moneda'] ?? ($label['moneda'] ?? 'VES') }}
                                @endif
                                {{ $label['precio_mostrar_label'] ?? ($label['precio_label'] ?? '0,00') }}
                            </p>
                        @endif

                        @if (($content['mostrar_codigo'] ?? true) && $codeDataUri !== '')
                            <div class="inventario-etiquetas-preview-code segment-code {{ $codeClass }} mb-1">
                                <img src="{{ $codeDataUri }}" alt="Codigo {{ $label['codigo_tipo'] ?? 'qr' }}">
                            </div>
                        @endif

                        @if (!empty($label['texto_adicional']))
                            <p class="inventario-etiquetas-preview-note segment-note mb-0" style="font-size: {{ number_format($fontSize, 2, '.', '') }}pt;">
                                {{ $label['texto_adicional'] }}
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </div>
@endif
