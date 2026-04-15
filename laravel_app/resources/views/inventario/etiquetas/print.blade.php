<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiquetas de inventario</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #101827;
            background: #fff;
            padding: 0;
        }
        .print-wrap { width: 100%; }
        .inventario-etiquetas-preview-grid {
            display: grid;
            grid-template-columns: repeat(var(--label-columns, 4), var(--label-width, 50mm));
            grid-auto-rows: var(--label-height, 30mm);
            gap: var(--label-gap-v, 3mm) var(--label-gap-h, 3mm);
            padding: var(--label-margin-top, 0mm) var(--label-margin-right, 0mm) var(--label-margin-bottom, 0mm) var(--label-margin-left, 0mm);
            align-items: stretch;
            align-content: start;
        }
        .inventario-etiquetas-preview-item {
            border: 0.2mm solid #d3dae8;
            border-radius: 1.8mm;
            padding: 2.2mm;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            overflow: hidden;
            background: #fff;
        }
        .inventario-etiquetas-preview-logo img {
            max-width: 100%;
            height: auto;
            display: inline-block;
        }
        .inventario-etiquetas-preview-company,
        .inventario-etiquetas-preview-name,
        .inventario-etiquetas-preview-sku,
        .inventario-etiquetas-preview-price,
        .inventario-etiquetas-preview-note {
            margin: 0;
            line-height: 1.2;
            word-break: break-word;
        }
        .inventario-etiquetas-preview-name,
        .inventario-etiquetas-preview-price {
            font-weight: 700;
        }
        .is-thermal-vertical .segment-logo { order: 1; }
        .is-thermal-vertical .segment-name { order: 2; }
        .is-thermal-vertical .segment-code { order: 3; }
        .is-thermal-vertical .segment-price { order: 4; }
        .is-thermal-vertical .segment-company { order: 5; opacity: 0.78; }
        .is-thermal-vertical .segment-sku { order: 6; opacity: 0.8; }
        .is-thermal-vertical .segment-note { order: 7; }
        .is-thermal-horizontal .segment-logo { order: 1; }
        .is-thermal-horizontal .segment-company { order: 2; opacity: 0.82; }
        .is-thermal-horizontal .segment-name { order: 3; }
        .is-thermal-horizontal .segment-price { order: 4; }
        .is-thermal-horizontal .segment-code { order: 5; }
        .is-thermal-horizontal .segment-sku { order: 6; opacity: 0.82; }
        .is-thermal-horizontal .segment-note { order: 7; }
        .inventario-etiquetas-preview-item.is-thermal-horizontal {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            grid-auto-rows: min-content;
            align-items: center;
            align-content: center;
            gap: 1.5mm;
            text-align: center !important;
        }
        .is-thermal-horizontal .inventario-etiquetas-preview-logo {
            grid-column: 1;
            grid-row: 1 / span 5;
            justify-self: center;
            max-width: 45%;
        }
        .is-thermal-horizontal .inventario-etiquetas-preview-logo img {
            max-height: 44mm;
            object-fit: contain;
        }
        .is-thermal-horizontal .segment-company,
        .is-thermal-horizontal .segment-name,
        .is-thermal-horizontal .segment-sku,
        .is-thermal-horizontal .segment-note {
            grid-column: 2;
            justify-self: center;
            min-width: 0;
            max-width: 100%;
        }
        .is-thermal-horizontal .segment-price {
            grid-column: 2;
            justify-self: center;
            min-width: 0;
            max-width: 100%;
            line-height: 1;
            white-space: nowrap;
            word-break: normal;
            overflow-wrap: normal;
        }
        .is-thermal-horizontal .segment-code {
            grid-column: 3;
            grid-row: 1 / span 5;
            justify-self: center;
            margin-left: 0;
            min-height: 0;
        }
        .inventario-etiquetas-preview-code {
            margin-top: 1mm;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 10mm;
        }
        .inventario-etiquetas-preview-code img {
            max-width: 100%;
            max-height: 18mm;
            width: auto;
            height: auto;
        }
        .inventario-etiquetas-preview-code.is-barcode img {
            width: 100%;
            max-height: 16mm;
            object-fit: contain;
        }
        .inventario-etiquetas-preview-code.is-qr img {
            max-width: 18mm;
            max-height: 18mm;
        }
        .is-thermal-horizontal .inventario-etiquetas-preview-code {
            margin-top: 0;
        }
        .is-thermal-horizontal .inventario-etiquetas-preview-code img {
            max-height: 36mm;
        }
        .is-thermal-horizontal .inventario-etiquetas-preview-code.is-barcode img {
            width: 34mm;
            max-height: 20mm;
        }
        .is-thermal-horizontal .inventario-etiquetas-preview-code.is-qr img {
            max-width: 36mm;
            max-height: 36mm;
        }
        @media print {
            body {
                padding: 0;
            }
            .inventario-etiquetas-preview-item {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="print-wrap">
        @include('inventario.etiquetas.partials.preview', ['labels' => $labels, 'config' => $config, 'mode' => 'print'])
    </div>
</body>
</html>
