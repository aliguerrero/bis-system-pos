<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e(trim((string) ($title ?? 'Etiquetas termicas'))); ?></title>
    <?php
        $safePaperWidth = max(20, (int) ($paperWidthMm ?? 58));
    ?>
    <style>
        * { box-sizing: border-box; }

        body.label-print-page {
            margin: 0;
            background: #eef3fb;
            color: #0f172a;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        .label-print-shell {
            min-height: 100vh;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
        }

        .label-print-toolbar {
            width: min(100%, 560px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.95rem 1rem;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.94);
            box-shadow: 0 20px 42px rgba(15, 23, 42, 0.12);
        }

        .label-print-toolbar-copy {
            min-width: 0;
        }

        .label-print-toolbar-copy strong,
        .label-print-toolbar-copy small {
            display: block;
        }

        .label-print-toolbar-copy small {
            color: #64748b;
        }

        .label-print-btn {
            border: 0;
            border-radius: 999px;
            padding: 0.78rem 1.15rem;
            background: #0f172a;
            color: #ffffff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .label-print-stack {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .label-print-copy {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .label-print-card {
            width: <?php echo e($safePaperWidth); ?>mm;
            max-width: <?php echo e($safePaperWidth); ?>mm;
            padding: 0;
            background: #ffffff;
            border-radius: 0;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }

        .label-print-image {
            display: block;
            width: <?php echo e($safePaperWidth); ?>mm;
            max-width: <?php echo e($safePaperWidth); ?>mm;
            height: auto;
            background: #ffffff;
        }

        @media (max-width: 767px) {
            .label-print-shell {
                padding: 0.8rem;
            }

            .label-print-toolbar {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }

            .label-print-btn {
                width: 100%;
            }
        }

        @media print {
            @page {
                size: auto;
                margin: 0;
            }

            html,
            body.label-print-page {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                min-height: auto !important;
                height: auto !important;
                overflow: visible !important;
            }

            .label-print-shell {
                min-height: auto !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
            }

            .label-print-toolbar {
                display: none !important;
            }

            .label-print-stack,
            .label-print-copy {
                width: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
                break-after: page;
                page-break-after: always;
            }

            .label-print-copy:last-child {
                break-after: auto;
                page-break-after: auto;
            }

            .label-print-card,
            .label-print-image {
                width: <?php echo e($safePaperWidth); ?>mm !important;
                max-width: <?php echo e($safePaperWidth); ?>mm !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: 0 !important;
            }
        }
    </style>
</head>
<body
    class="label-print-page"
    data-label-print-page
    data-label-auto-print="<?php echo e(!empty($autoprint) ? '1' : '0'); ?>"
    data-label-embedded="<?php echo e(!empty($embedded) ? '1' : '0'); ?>"
>
    <main class="label-print-shell">
        <?php if(empty($embedded)): ?>
            <section class="label-print-toolbar">
                <div class="label-print-toolbar-copy">
                    <strong><?php echo e(trim((string) ($title ?? 'Etiquetas termicas'))); ?></strong>
                    <small><?php echo e(count($images ?? [])); ?> etiqueta(s) | <?php echo e($safePaperWidth); ?> mm</small>
                </div>
                <button type="button" class="label-print-btn js-label-print-now">Imprimir ahora</button>
            </section>
        <?php endif; ?>

        <section class="label-print-stack">
            <?php $__currentLoopData = ($images ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <article class="label-print-copy">
                    <div class="label-print-card">
                        <img
                            src="<?php echo e($image['src'] ?? ''); ?>"
                            alt="<?php echo e($image['alt'] ?? 'Etiqueta termica'); ?>"
                            class="label-print-image"
                        >
                    </div>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>
    </main>

    <script>
        (() => {
            const root = document.querySelector('[data-label-print-page]');
            if (!(root instanceof HTMLElement)) {
                return;
            }

            const waitForImages = async () => {
                const images = Array.from(root.querySelectorAll('img'));
                await Promise.all(images.map((image) => {
                    if (!(image instanceof HTMLImageElement) || image.complete) {
                        return Promise.resolve();
                    }

                    return new Promise((resolve) => {
                        const done = () => resolve();
                        image.addEventListener('load', done, { once: true });
                        image.addEventListener('error', done, { once: true });
                    });
                }));
            };

            const triggerPrint = async () => {
                await waitForImages();
                window.setTimeout(() => window.print(), 140);
            };

            root.querySelectorAll('.js-label-print-now').forEach((button) => {
                if (!(button instanceof HTMLButtonElement)) {
                    return;
                }

                button.addEventListener('click', () => {
                    void triggerPrint();
                });
            });

            if (String(root.dataset.labelAutoPrint || '0') === '1') {
                window.addEventListener('load', () => {
                    void triggerPrint();
                }, { once: true });
            }
        })();
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\app_bis\laravel_app\resources\views/printing/thermal-labels.blade.php ENDPATH**/ ?>