@php
    $render = is_array($render ?? null) ? $render : [];
    $mode = trim((string) ($render['mode'] ?? 'preview'));
    $format = trim((string) ($render['format'] ?? 'a4'));
    $grid = is_array($render['grid'] ?? null) ? $render['grid'] : [];
    $labels = is_array($render['labels'] ?? null) ? $render['labels'] : [];
    $surface = is_array($render['surface_mm'] ?? null) ? $render['surface_mm'] : ['width' => 50, 'height' => 30];
    $previewScale = (float) ($render['preview_scale'] ?? 5.2);
    $sheetPreviewSlots = is_array($render['sheet_preview_slots'] ?? null) ? $render['sheet_preview_slots'] : [];
    $firstScene = $labels[0] ?? null;
    $sheetColumns = max(1, (int) ($grid['columns'] ?? 4));
    $sheetCapacity = max(1, (int) ($grid['capacity'] ?? $sheetColumns));
    $sheetGapH = number_format((float) ($grid['gap_h_mm'] ?? 3), 2, '.', '');
    $sheetGapV = number_format((float) ($grid['gap_v_mm'] ?? 3), 2, '.', '');
    $sheetMarginTop = number_format((float) ($grid['margin_top_mm'] ?? 8), 2, '.', '');
    $sheetMarginRight = number_format((float) ($grid['margin_right_mm'] ?? 8), 2, '.', '');
    $sheetMarginBottom = number_format((float) ($grid['margin_bottom_mm'] ?? 8), 2, '.', '');
    $sheetMarginLeft = number_format((float) ($grid['margin_left_mm'] ?? 8), 2, '.', '');
    $sheetPageWidth = number_format((float) ($grid['page_width_mm'] ?? 210), 2, '.', '');
    $sheetPageHeight = number_format((float) ($grid['page_height_mm'] ?? 297), 2, '.', '');
    $labelPages = $mode === 'print'
        ? array_chunk($labels, $sheetCapacity)
        : [];
@endphp

@if ($labels === [])
    <div class="inventario-etiquetas-preview-empty">No hay vista previa disponible.</div>
@elseif ($mode === 'print')
    @foreach ($labelPages as $pageIndex => $pageScenes)
        <section
            class="inventario-label-sheet-page {{ $pageIndex < count($labelPages) - 1 ? 'inventario-label-sheet-page--break' : '' }}"
        >
            <div
                class="inventario-label-sheet-grid inventario-label-sheet-grid--print"
                style="--sheet-columns: {{ $sheetColumns }}; --sheet-gap-h-mm: {{ $sheetGapH }}; --sheet-gap-v-mm: {{ $sheetGapV }}; --sheet-margin-top-mm: {{ $sheetMarginTop }}; --sheet-margin-right-mm: {{ $sheetMarginRight }}; --sheet-margin-bottom-mm: {{ $sheetMarginBottom }}; --sheet-margin-left-mm: {{ $sheetMarginLeft }}; --sheet-page-width-mm: {{ $sheetPageWidth }}; --sheet-page-height-mm: {{ $sheetPageHeight }};"
            >
                @foreach ($pageScenes as $scene)
                    @include('inventario.etiquetas.partials.scene', ['scene' => $scene, 'wrapperClass' => 'inventario-label-scene--print', 'showPrintableGuide' => false])
                @endforeach
            </div>
        </section>
    @endforeach
@else
    <div class="inventario-label-preview-shell {{ $format !== 'a4' ? 'is-thermal-preview' : 'is-sheet-preview' }}">
        <div class="inventario-label-preview-card">
            <header class="inventario-label-preview-card__header">
                <strong>Etiqueta editable</strong>
                <span>{{ $format === 'a4' ? 'Base individual replicada en la hoja' : 'Area visible vs. area imprimible real' }}</span>
            </header>
            <div class="inventario-label-preview-stage">
                <div
                    class="inventario-label-preview-paper {{ $format !== 'a4' ? 'is-thermal-paper' : 'is-sheet-paper' }}"
                    style="--preview-scale: {{ number_format($previewScale, 2, '.', '') }}; --paper-width-mm: {{ number_format((float) ($surface['width'] ?? 50), 2, '.', '') }}; --paper-height-mm: {{ number_format((float) ($surface['height'] ?? 30), 2, '.', '') }};"
                >
                    @if (is_array($firstScene))
                        @include('inventario.etiquetas.partials.scene', ['scene' => $firstScene, 'wrapperClass' => 'inventario-label-scene--preview', 'showPrintableGuide' => true])
                    @endif
                </div>
            </div>
        </div>

        @if ($format === 'a4' && is_array($firstScene))
            <div class="inventario-label-preview-card inventario-label-preview-card--mini">
                <header class="inventario-label-preview-card__header">
                    <strong>Repeticion en hoja A4</strong>
                    <span>Distribucion automatica con margenes minimos para aprovechar mejor la hoja.</span>
                </header>
                <div class="inventario-label-sheet-mini-stage">
                    <div
                        class="inventario-label-sheet-grid inventario-label-sheet-grid--mini"
                        style="--sheet-columns: {{ $sheetColumns }}; --sheet-gap-h-mm: {{ $sheetGapH }}; --sheet-gap-v-mm: {{ $sheetGapV }}; --sheet-margin-top-mm: {{ $sheetMarginTop }}; --sheet-margin-right-mm: {{ $sheetMarginRight }}; --sheet-margin-bottom-mm: {{ $sheetMarginBottom }}; --sheet-margin-left-mm: {{ $sheetMarginLeft }}; --sheet-page-width-mm: {{ $sheetPageWidth }}; --sheet-page-height-mm: {{ $sheetPageHeight }};"
                    >
                        @foreach ($sheetPreviewSlots as $slot)
                            @include('inventario.etiquetas.partials.scene', ['scene' => $firstScene, 'wrapperClass' => 'inventario-label-scene--mini', 'showPrintableGuide' => false])
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif
