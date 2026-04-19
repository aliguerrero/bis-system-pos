<?php
    $render = is_array($render ?? null) ? $render : [];
    $mode = trim((string) ($render['mode'] ?? 'preview'));
    $format = trim((string) ($render['format'] ?? 'a4'));
    $grid = is_array($render['grid'] ?? null) ? $render['grid'] : [];
    $labels = is_array($render['labels'] ?? null) ? $render['labels'] : [];
    $surface = is_array($render['surface_mm'] ?? null) ? $render['surface_mm'] : ['width' => 50, 'height' => 30];
    $previewScale = (float) ($render['preview_scale'] ?? 5.2);
    $sheetPreviewSlots = is_array($render['sheet_preview_slots'] ?? null) ? $render['sheet_preview_slots'] : [];
    $firstScene = $labels[0] ?? null;
?>

<?php if($labels === []): ?>
    <div class="inventario-etiquetas-preview-empty">No hay vista previa disponible.</div>
<?php elseif($mode === 'print'): ?>
    <div
        class="inventario-label-sheet-grid inventario-label-sheet-grid--print"
        style="--sheet-columns: <?php echo e(max(1, (int) ($grid['columns'] ?? 4))); ?>; --sheet-gap-h-mm: <?php echo e(number_format((float) ($grid['gap_h_mm'] ?? 3), 2, '.', '')); ?>; --sheet-gap-v-mm: <?php echo e(number_format((float) ($grid['gap_v_mm'] ?? 3), 2, '.', '')); ?>; --sheet-margin-top-mm: <?php echo e(number_format((float) ($grid['margin_top_mm'] ?? 8), 2, '.', '')); ?>; --sheet-margin-right-mm: <?php echo e(number_format((float) ($grid['margin_right_mm'] ?? 8), 2, '.', '')); ?>; --sheet-margin-bottom-mm: <?php echo e(number_format((float) ($grid['margin_bottom_mm'] ?? 8), 2, '.', '')); ?>; --sheet-margin-left-mm: <?php echo e(number_format((float) ($grid['margin_left_mm'] ?? 8), 2, '.', '')); ?>;"
    >
        <?php $__currentLoopData = $labels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $scene): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php echo $__env->make('inventario.etiquetas.partials.scene', ['scene' => $scene, 'wrapperClass' => 'inventario-label-scene--print', 'showPrintableGuide' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php else: ?>
    <div class="inventario-label-preview-shell <?php echo e($format !== 'a4' ? 'is-thermal-preview' : 'is-sheet-preview'); ?>">
        <div class="inventario-label-preview-card">
            <header class="inventario-label-preview-card__header">
                <strong>Etiqueta editable</strong>
                <span><?php echo e($format === 'a4' ? 'Base individual replicada en la hoja' : 'Area visible vs. area imprimible real'); ?></span>
            </header>
            <div class="inventario-label-preview-stage">
                <div
                    class="inventario-label-preview-paper <?php echo e($format !== 'a4' ? 'is-thermal-paper' : 'is-sheet-paper'); ?>"
                    style="--preview-scale: <?php echo e(number_format($previewScale, 2, '.', '')); ?>; --paper-width-mm: <?php echo e(number_format((float) ($surface['width'] ?? 50), 2, '.', '')); ?>; --paper-height-mm: <?php echo e(number_format((float) ($surface['height'] ?? 30), 2, '.', '')); ?>;"
                >
                    <?php if(is_array($firstScene)): ?>
                        <?php echo $__env->make('inventario.etiquetas.partials.scene', ['scene' => $firstScene, 'wrapperClass' => 'inventario-label-scene--preview', 'showPrintableGuide' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if($format === 'a4' && is_array($firstScene)): ?>
            <div class="inventario-label-preview-card inventario-label-preview-card--mini">
                <header class="inventario-label-preview-card__header">
                    <strong>Repeticion en hoja A4</strong>
                    <span>Columnas, margenes y gaps aplicados a la misma etiqueta.</span>
                </header>
                <div class="inventario-label-sheet-mini-stage">
                    <div
                        class="inventario-label-sheet-grid inventario-label-sheet-grid--mini"
                        style="--sheet-columns: <?php echo e(max(1, (int) ($grid['columns'] ?? 4))); ?>; --sheet-gap-h-mm: <?php echo e(number_format((float) ($grid['gap_h_mm'] ?? 3), 2, '.', '')); ?>; --sheet-gap-v-mm: <?php echo e(number_format((float) ($grid['gap_v_mm'] ?? 3), 2, '.', '')); ?>; --sheet-margin-top-mm: <?php echo e(number_format((float) ($grid['margin_top_mm'] ?? 8), 2, '.', '')); ?>; --sheet-margin-right-mm: <?php echo e(number_format((float) ($grid['margin_right_mm'] ?? 8), 2, '.', '')); ?>; --sheet-margin-bottom-mm: <?php echo e(number_format((float) ($grid['margin_bottom_mm'] ?? 8), 2, '.', '')); ?>; --sheet-margin-left-mm: <?php echo e(number_format((float) ($grid['margin_left_mm'] ?? 8), 2, '.', '')); ?>;"
                    >
                        <?php $__currentLoopData = $sheetPreviewSlots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php echo $__env->make('inventario.etiquetas.partials.scene', ['scene' => $firstScene, 'wrapperClass' => 'inventario-label-scene--mini', 'showPrintableGuide' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\app_bis\laravel_app\resources\views/inventario/etiquetas/partials/preview.blade.php ENDPATH**/ ?>