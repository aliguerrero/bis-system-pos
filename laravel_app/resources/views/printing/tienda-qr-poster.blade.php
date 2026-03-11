<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Poster QR sucursal</title>
    <style>
        @page { size: 140mm 216mm; margin: 6mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Poppins", "Trebuchet MS", "Segoe UI", Arial, sans-serif;
            background: #f6f9ff;
            color: #153758;
        }
        .poster-stage {
            min-height: 100vh;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .poster-card {
            width: 140mm;
            min-height: 216mm;
            border-radius: 16px;
            border: 1px solid #d1dff1;
            background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
            box-shadow: 0 20px 48px -34px rgba(12, 34, 62, 0.4);
            padding: 8mm;
            display: grid;
            gap: 8px;
        }
        .poster-canvas {
            position: relative;
            width: 100%;
            aspect-ratio: var(--canvas-ratio, 1100 / 1700);
            border: 1px solid #ccdbee;
            border-radius: 12px;
            overflow: hidden;
            background: var(--canvas-bg, #f7fbff);
        }
        .poster-layer {
            position: absolute;
            overflow: hidden;
        }
        .poster-layer img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .poster-layer-text {
            width: 100%;
            height: 100%;
            white-space: pre-wrap;
            line-height: 1.12;
            padding: 1px 2px;
        }
        .poster-footer {
            text-align: center;
            color: #426282;
            font-size: 12px;
            display: grid;
            gap: 2px;
        }
        .poster-footer strong {
            color: #1a446d;
            letter-spacing: 0.02em;
        }
        @media print {
            body { background: #fff; }
            .poster-stage { padding: 0; min-height: auto; }
            .poster-card {
                border: 0;
                border-radius: 0;
                box-shadow: none;
                width: auto;
                min-height: auto;
                padding: 0;
            }
        }
    </style>
</head>
<body>
@php
    $layout = is_array($template['editor_layout'] ?? null) ? $template['editor_layout'] : [];
    $canvas = is_array($layout['canvas'] ?? null) ? $layout['canvas'] : [];
    $canvasWidth = max(600, min(2000, (int) ($canvas['width'] ?? 1100)));
    $canvasHeight = max(900, min(2600, (int) ($canvas['height'] ?? 1700)));
    $canvasBg = (string) ($canvas['background'] ?? '#f7fbff');
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $canvasBg)) {
        $canvasBg = '#f7fbff';
    }
    $elements = collect(is_array($layout['elements'] ?? null) ? $layout['elements'] : []);
    $socialProfiles = collect(is_array($companySocialProfiles ?? null) ? $companySocialProfiles : []);
    $socialBySource = $socialProfiles
        ->mapWithKeys(static fn (array $row): array => ['social_' . trim((string) ($row['key'] ?? '')) => $row])
        ->all();
    $titleText = trim((string) ($template['titulo'] ?? 'Escanea y compra'));
    $subtitleText = trim((string) ($template['subtitulo'] ?? 'Arma tu carrito desde tu movil'));
    $fontStack = static function (string $token): string {
        return match (trim($token)) {
            'arial' => 'Arial, Helvetica, sans-serif',
            'times_new_roman' => '"Times New Roman", Times, serif',
            'cambria' => 'Cambria, Georgia, serif',
            'georgia' => 'Georgia, serif',
            'verdana' => 'Verdana, Geneva, sans-serif',
            'tahoma' => 'Tahoma, Geneva, sans-serif',
            'trebuchet_ms' => '"Trebuchet MS", "Segoe UI", sans-serif',
            'courier_new' => '"Courier New", Courier, monospace',
            'consolas' => 'Consolas, "Courier New", monospace',
            'garamond' => 'Garamond, "Times New Roman", serif',
            default => 'Calibri, "Segoe UI", Arial, sans-serif',
        };
    };
@endphp
<main class="poster-stage">
    <article class="poster-card">
        <section class="poster-canvas" style="--canvas-ratio: {{ $canvasWidth }} / {{ $canvasHeight }}; --canvas-bg: {{ $canvasBg }};">
            @foreach ($elements->sortBy('z') as $row)
                @php
                    $type = trim((string) ($row['type'] ?? ''));
                    $source = trim((string) ($row['source'] ?? ''));
                    $hidden = (bool) ($row['hidden'] ?? false);
                    if ($hidden || $type === '' || $source === '') {
                        continue;
                    }
                    $w = max(1.5, min(100, (float) ($row['w'] ?? 10)));
                    $h = max(1.5, min(100, (float) ($row['h'] ?? 10)));
                    $x = max(0, min(100 - $w, (float) ($row['x'] ?? 0)));
                    $y = max(0, min(100 - $h, (float) ($row['y'] ?? 0)));
                    $z = max(1, min(999, (int) ($row['z'] ?? 1)));
                    $opacity = max(0.2, min(1, (float) ($row['opacity'] ?? 1)));
                    $layerStyle = 'left:' . number_format($x, 2, '.', '') . '%;'
                        . 'top:' . number_format($y, 2, '.', '') . '%;'
                        . 'width:' . number_format($w, 2, '.', '') . '%;'
                        . 'height:' . number_format($h, 2, '.', '') . '%;'
                        . 'z-index:' . $z . ';'
                        . 'opacity:' . number_format($opacity, 2, '.', '') . ';';

                    $src = null;
                    $label = '';
                    $badgeColor = '#24507d';
                    $text = null;

                    if ($type === 'text') {
                        $customText = trim((string) ($row['text_value'] ?? ''));
                        if ($source === 'titulo') {
                            $text = $titleText;
                        } elseif ($source === 'subtitulo') {
                            $text = $subtitleText;
                        } elseif ($source === 'custom_text') {
                            $text = $customText !== '' ? $customText : 'Texto libre';
                        } else {
                            $text = $customText !== '' ? $customText : $source;
                        }
                    } elseif ($type === 'image') {
                        if ($source === 'mascota') {
                            $src = $mascotDataUri ?? null;
                            $label = 'Mascota';
                            $badgeColor = '#35648f';
                        } elseif ($source === 'logo') {
                            $src = $companyLogoDataUri ?? null;
                            $label = 'Logo';
                            $badgeColor = '#35648f';
                        } elseif ($source === 'custom_image') {
                            $asset = trim((string) ($row['asset_src'] ?? ''));
                            $src = $asset !== '' ? $asset : null;
                            $label = 'Imagen';
                            $badgeColor = '#35648f';
                        }
                    } elseif ($type === 'qr') {
                        if ($source === 'tienda') {
                            $src = $qrDataUri ?? null;
                            $label = 'QR tienda';
                            $badgeColor = '#24507d';
                        } elseif (array_key_exists($source, $socialBySource)) {
                            $social = $socialBySource[$source];
                            $src = $social['qr_data_uri'] ?? null;
                            $label = trim((string) ($social['label'] ?? 'QR'));
                            $badgeColor = trim((string) ($social['color'] ?? '#345f8a'));
                            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $badgeColor)) {
                                $badgeColor = '#345f8a';
                            }
                        } else {
                            $label = str_replace('_', ' ', $source);
                        }
                    }

                    if ($type !== 'text' && (!is_string($src) || trim($src) === '')) {
                        continue;
                    }
                @endphp
                <article class="poster-layer" style="{{ $layerStyle }}">
                    @if ($type === 'text')
                        @php
                            $color = trim((string) ($row['color'] ?? '#1f3e67'));
                            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                                $color = '#1f3e67';
                            }
                            $fontSize = max(10, min(120, (int) ($row['font_size'] ?? 24)));
                            $fontWeight = max(400, min(900, (int) ($row['font_weight'] ?? 600)));
                            $fontFamily = $fontStack((string) ($row['font_family'] ?? 'calibri'));
                            $align = trim((string) ($row['align'] ?? 'left'));
                            if (!in_array($align, ['left', 'center', 'right'], true)) {
                                $align = 'left';
                            }
                        @endphp
                        <div class="poster-layer-text" style="color: {{ $color }}; font-size: {{ $fontSize }}px; font-weight: {{ $fontWeight }}; font-family: {{ $fontFamily }}; text-align: {{ $align }};">
                            {{ $text }}
                        </div>
                    @else
                        <img src="{{ $src }}" alt="{{ $label !== '' ? $label : 'elemento' }}">
                    @endif
                </article>
            @endforeach
        </section>
        <footer class="poster-footer">
            <strong>Escanea y compra en minutos</strong>
            <span>En caja indica nombre o cedula para cancelar.</span>
        </footer>
    </article>
</main>
</body>
</html>
