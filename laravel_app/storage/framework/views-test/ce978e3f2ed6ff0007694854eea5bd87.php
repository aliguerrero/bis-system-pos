<?php
    $scene = is_array($scene ?? null) ? $scene : [];
    $surface = is_array($scene['surface_mm'] ?? null) ? $scene['surface_mm'] : ['width' => 50, 'height' => 30];
    $printable = is_array($scene['printable_area_mm'] ?? null) ? $scene['printable_area_mm'] : ['x' => 0, 'y' => 0, 'width' => $surface['width'] ?? 50, 'height' => $surface['height'] ?? 30];
    $elements = is_array($scene['elements'] ?? null) ? $scene['elements'] : [];
    $showPrintableGuide = $showPrintableGuide ?? true;
?>

<article
    class="inventario-label-scene <?php echo e($wrapperClass ?? ''); ?>"
    style="--scene-width-mm: <?php echo e(number_format((float) ($surface['width'] ?? 50), 2, '.', '')); ?>; --scene-height-mm: <?php echo e(number_format((float) ($surface['height'] ?? 30), 2, '.', '')); ?>;"
>
    <?php if($showPrintableGuide): ?>
        <div
            class="inventario-label-scene__printable"
            style="left: <?php echo e(number_format((float) ($printable['x'] ?? 0), 2, '.', '')); ?>mm; top: <?php echo e(number_format((float) ($printable['y'] ?? 0), 2, '.', '')); ?>mm; width: <?php echo e(number_format((float) ($printable['width'] ?? ($surface['width'] ?? 50)), 2, '.', '')); ?>mm; height: <?php echo e(number_format((float) ($printable['height'] ?? ($surface['height'] ?? 30)), 2, '.', '')); ?>mm;"
        ></div>
    <?php endif; ?>
    <?php $__currentLoopData = $elements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $element): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(is_array($element) && ($element['visible'] ?? false)): ?>
            <?php
                $kind = trim((string) ($element['kind'] ?? ''));
                $type = trim((string) ($element['type'] ?? 'text'));
                $elementClass = 'inventario-label-element inventario-label-element--' . $kind;
                if ($kind === 'codigo') {
                    $elementClass .= ' inventario-label-element--code';
                    $elementClass .= trim((string) ($element['code_type'] ?? 'qr')) === 'barcode'
                        ? ' is-code-barcode'
                        : ' is-code-qr';
                }
                if ($type === 'frame') {
                    $elementClass .= ' inventario-label-element--frame';
                }
                if ($element['outside_printable'] ?? false) {
                    $elementClass .= ' is-outside-printable';
                }
                $elementStyle = implode(' ', [
                    'left: ' . number_format((float) ($element['x_mm'] ?? 0), 2, '.', '') . 'mm;',
                    'top: ' . number_format((float) ($element['y_mm'] ?? 0), 2, '.', '') . 'mm;',
                    'width: ' . number_format((float) ($element['width_mm'] ?? 10), 2, '.', '') . 'mm;',
                    'height: ' . number_format((float) ($element['height_mm'] ?? 5), 2, '.', '') . 'mm;',
                    'z-index: ' . (int) ($element['z_index'] ?? 1) . ';',
                    'transform: rotate(' . number_format((float) ($element['rotation_deg'] ?? 0), 2, '.', '') . 'deg);',
                    'text-align: ' . e((string) ($element['text_align'] ?? 'left')) . ';',
                    '--label-align-items: ' . e(match ((string) ($element['vertical_align'] ?? 'center')) {
                        'top' => 'flex-start',
                        'bottom' => 'flex-end',
                        default => 'center',
                    }) . ';',
                    '--label-text-justify: ' . e(match ((string) ($element['vertical_align'] ?? 'center')) {
                        'top' => 'flex-start',
                        'bottom' => 'flex-end',
                        default => 'center',
                    }) . ';',
                    'font-size: ' . number_format((float) ($element['font_size_pt'] ?? 10), 2, '.', '') . 'pt;',
                    '--label-stroke-mm: ' . number_format((float) ($element['stroke_mm'] ?? 0.45), 2, '.', '') . ';',
                    '--label-radius-mm: ' . number_format((float) ($element['radius_mm'] ?? 1.4), 2, '.', '') . ';',
                    '--label-max-lines: ' . (int) ($element['max_lines'] ?? 1) . ';',
                    'font-family: ' . e((string) ($element['font_family'] ?? 'Arial')) . ', sans-serif;',
                ]);
            ?>
            <div class="<?php echo e($elementClass); ?>" data-kind="<?php echo e($kind); ?>" style="<?php echo e($elementStyle); ?>">
                <?php if($type === 'image'): ?>
                    <img src="<?php echo e($element['src'] ?? ''); ?>" alt="<?php echo e($element['alt'] ?? $kind); ?>" loading="lazy">
                <?php elseif($type === 'frame'): ?>
                    <span aria-hidden="true"></span>
                <?php else: ?>
                    <span class="inventario-label-element__text"><span class="inventario-label-element__text-inner"><?php echo e($element['text'] ?? ''); ?></span></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</article>
<?php /**PATH C:\xampp\htdocs\app_bis\laravel_app\resources\views/inventario/etiquetas/partials/scene.blade.php ENDPATH**/ ?>