<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiquetas de inventario</title>
    @php
        $printGrid = is_array($render['grid'] ?? null) ? $render['grid'] : [];
        $pageOrientation = trim((string) ($printGrid['page_orientation'] ?? 'portrait'));
        if (!in_array($pageOrientation, ['portrait', 'landscape'], true)) {
            $pageOrientation = 'portrait';
        }
    @endphp
    <style>
        @page {
            size: A4 {{ $pageOrientation }};
            margin: 0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #111827;
            font-family: Arial, sans-serif;
        }
        .print-wrap {
            width: calc(var(--sheet-page-width-mm, 210) * 1mm);
            min-height: calc(var(--sheet-page-height-mm, 297) * 1mm);
            margin: 0 auto;
        }
        .inventario-label-sheet-page {
            width: calc(var(--sheet-page-width-mm, 210) * 1mm);
            min-height: calc(var(--sheet-page-height-mm, 297) * 1mm);
        }
        .inventario-label-sheet-page--break {
            page-break-after: always;
            break-after: page;
        }
        .inventario-label-sheet-grid {
            display: grid;
            grid-template-columns: repeat(var(--sheet-columns, 4), minmax(0, max-content));
            gap: calc(var(--sheet-gap-v-mm, 3) * 1mm) calc(var(--sheet-gap-h-mm, 3) * 1mm);
            padding:
                calc(var(--sheet-margin-top-mm, 8) * 1mm)
                calc(var(--sheet-margin-right-mm, 8) * 1mm)
                calc(var(--sheet-margin-bottom-mm, 8) * 1mm)
                calc(var(--sheet-margin-left-mm, 8) * 1mm);
            align-content: start;
            align-items: start;
            width: calc(var(--sheet-page-width-mm, 210) * 1mm);
            min-height: calc(var(--sheet-page-height-mm, 297) * 1mm);
        }
        .inventario-label-scene {
            position: relative;
            width: calc(var(--scene-width-mm, 50) * 1mm);
            height: calc(var(--scene-height-mm, 30) * 1mm);
            background: #fff;
            overflow: hidden;
            isolation: isolate;
            break-inside: avoid;
        }
        .inventario-label-scene__printable {
            position: absolute;
            border: 0.18mm dashed rgba(17, 24, 39, 0.18);
            pointer-events: none;
        }
        .inventario-label-element {
            position: absolute;
            transform-origin: center center;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .inventario-label-element span,
        .inventario-label-element img {
            width: 100%;
            height: 100%;
            display: block;
        }
        .inventario-label-element span {
            line-height: 1.12;
            word-break: break-word;
            overflow: hidden;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: var(--label-max-lines, 1);
        }
        .inventario-label-element--empresa span,
        .inventario-label-element--sku span {
            color: #4b5563;
        }
        .inventario-label-element--producto span,
        .inventario-label-element--precio span {
            font-weight: 800;
        }
        .inventario-label-element--frame span {
            border: calc(var(--label-stroke-mm, 0.45) * 1mm) solid #111827;
            border-radius: calc(var(--label-radius-mm, 1.4) * 1mm);
            width: 100%;
            height: 100%;
        }
        .inventario-label-element--logo img,
        .inventario-label-element--code img {
            object-fit: contain;
        }
        .inventario-label-element--code.is-code-barcode img {
            object-fit: fill;
        }
        @media print {
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="print-wrap">
        @include('inventario.etiquetas.partials.preview', ['render' => $render])
    </div>
</body>
</html>
