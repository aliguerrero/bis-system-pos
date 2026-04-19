<?php

namespace Tests\Feature;

use App\Http\Controllers\Inventario\EtiquetaController;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class InventarioEtiquetasPreviewTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function normalizeConfig(array $config): array
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'normalizeConfig');
        $method->setAccessible(true);

        return $method->invoke($controller, $config);
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>|null
     */
    private function templateElementByKind(array $template, string $kind): ?array
    {
        $elements = is_array($template['elements'] ?? null) ? $template['elements'] : [];
        foreach ($elements as $element) {
            if (is_array($element) && ($element['kind'] ?? null) === $kind) {
                return $element;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $scene
     * @return array<string, mixed>|null
     */
    private function sceneElementByKind(array $scene, string $kind): ?array
    {
        $elements = is_array($scene['elements'] ?? null) ? $scene['elements'] : [];
        foreach ($elements as $element) {
            if (is_array($element) && ($element['kind'] ?? null) === $kind) {
                return $element;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<int, array<string, mixed>>  $labels
     * @return array<string, mixed>
     */
    private function buildRenderPayload(array $config, array $labels, string $mode = 'preview'): array
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'buildLabelRenderPayload');
        $method->setAccessible(true);

        return $method->invoke($controller, collect($labels), $config, $mode);
    }

    private function buildRenderedPdfBinary(array $render, array $labels, array $config): ?string
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'buildRenderedLabelsPdfBinary');
        $method->setAccessible(true);

        return $method->invoke($controller, $render, collect($labels), $config);
    }

    public function test_normalize_config_migrates_legacy_payload_to_designer_v2_templates(): void
    {
        $normalized = $this->normalizeConfig([
            'formato' => 'thermal_80',
            'layout' => [
                'label_width_mm' => 77,
                'label_height_mm' => 55,
                'thermal_orientation' => 'vertical',
                'align' => 'center',
                'font_size_pt' => 10,
                'title_size_pt' => 14,
                'price_size_pt' => 20,
                'logo_width_mm' => 16,
                'code_size_px' => 128,
            ],
            'contenido' => [
                'mostrar_logo' => true,
                'mostrar_empresa' => true,
                'mostrar_producto' => true,
                'mostrar_sku' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_codigo' => true,
                'codigo_tipo' => 'barcode',
                'texto_adicional' => 'Oferta',
            ],
        ]);

        $this->assertSame(2, $normalized['version']);
        $this->assertSame('thermal_80_vertical', data_get($normalized, 'designer.active_template_key'));
        $this->assertSame(['a4', 'thermal_58_horizontal', 'thermal_58_vertical', 'thermal_80_horizontal', 'thermal_80_vertical'], array_keys(data_get($normalized, 'designer.templates', [])));
        $this->assertSame(77.0, data_get($normalized, 'designer.templates.thermal_80_vertical.surface_mm.width'));
        $this->assertSame(55.0, data_get($normalized, 'designer.templates.thermal_80_vertical.surface_mm.height'));
        $this->assertFalse((bool) data_get($normalized, 'contenido.mostrar_marco'));
        $this->assertNotNull($this->templateElementByKind(data_get($normalized, 'designer.templates.thermal_80_vertical', []), 'marco'));
        $this->assertNotNull($this->templateElementByKind(data_get($normalized, 'designer.templates.a4', []), 'producto'));
    }

    public function test_normalize_config_preserves_independent_template_layouts(): void
    {
        $normalized = $this->normalizeConfig([
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 60,
                'label_height_mm' => 51.5,
                'thermal_orientation' => 'horizontal',
                'align' => 'center',
            ],
            'contenido' => [
                'mostrar_producto' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
            ],
            'designer' => [
                'active_template_key' => 'thermal_58_horizontal',
                'templates' => [
                    'a4' => [
                        'surface_mm' => ['width' => 50, 'height' => 30],
                        'printable_area_mm' => ['x' => 0, 'y' => 0, 'width' => 50, 'height' => 30],
                        'elements' => [
                            [
                                'id' => 'element_producto',
                                'kind' => 'producto',
                                'visible' => true,
                                'locked' => false,
                                'x_mm' => 5,
                                'y_mm' => 6,
                                'width_mm' => 24,
                                'height_mm' => 8,
                                'rotation_deg' => 0,
                                'z_index' => 30,
                                'text_align' => 'center',
                                'font_size_pt' => 12,
                                'stroke_mm' => 0.45,
                                'radius_mm' => 1.4,
                            ],
                        ],
                    ],
                    'thermal_58_horizontal' => [
                        'surface_mm' => ['width' => 60, 'height' => 51.5],
                        'printable_area_mm' => ['x' => 1.2, 'y' => 1.2, 'width' => 57.6, 'height' => 49.1],
                        'elements' => [
                            [
                                'id' => 'element_producto',
                                'kind' => 'producto',
                                'visible' => true,
                                'locked' => false,
                                'x_mm' => 22,
                                'y_mm' => 11,
                                'width_mm' => 16,
                                'height_mm' => 9,
                                'rotation_deg' => 90,
                                'z_index' => 30,
                                'text_align' => 'left',
                                'font_size_pt' => 20,
                                'stroke_mm' => 0.45,
                                'radius_mm' => 1.4,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $a4Product = $this->templateElementByKind(data_get($normalized, 'designer.templates.a4', []), 'producto');
        $thermalProduct = $this->templateElementByKind(data_get($normalized, 'designer.templates.thermal_58_horizontal', []), 'producto');

        $this->assertSame('thermal_58_horizontal', data_get($normalized, 'designer.active_template_key'));
        $this->assertNotNull($a4Product);
        $this->assertNotNull($thermalProduct);
        $this->assertSame(5.0, (float) ($a4Product['x_mm'] ?? 0));
        $this->assertSame(6.0, (float) ($a4Product['y_mm'] ?? 0));
        $this->assertSame(22.0, (float) ($thermalProduct['x_mm'] ?? 0));
        $this->assertSame(11.0, (float) ($thermalProduct['y_mm'] ?? 0));
        $this->assertSame(90.0, (float) ($thermalProduct['rotation_deg'] ?? 0));
        $this->assertSame(20.0, (float) ($thermalProduct['font_size_pt'] ?? 0));
    }

    public function test_normalize_config_syncs_content_visibility_from_active_template_only(): void
    {
        $normalized = $this->normalizeConfig([
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 60,
                'label_height_mm' => 51.5,
                'thermal_orientation' => 'horizontal',
            ],
            'contenido' => [
                'mostrar_marco' => false,
            ],
            'designer' => [
                'active_template_key' => 'thermal_58_horizontal',
                'templates' => [
                    'a4' => [
                        'surface_mm' => ['width' => 50, 'height' => 30],
                        'printable_area_mm' => ['x' => 0, 'y' => 0, 'width' => 50, 'height' => 30],
                        'elements' => [
                            [
                                'id' => 'element_marco',
                                'kind' => 'marco',
                                'visible' => false,
                                'locked' => false,
                                'x_mm' => 1,
                                'y_mm' => 1,
                                'width_mm' => 48,
                                'height_mm' => 28,
                                'rotation_deg' => 0,
                                'z_index' => 5,
                                'text_align' => 'center',
                                'vertical_align' => 'center',
                                'bold' => false,
                                'font_size_pt' => 10,
                                'stroke_mm' => 0.45,
                                'radius_mm' => 1.4,
                            ],
                        ],
                    ],
                    'thermal_58_horizontal' => [
                        'surface_mm' => ['width' => 60, 'height' => 51.5],
                        'printable_area_mm' => ['x' => 1, 'y' => 1, 'width' => 58, 'height' => 49.5],
                        'elements' => [
                            [
                                'id' => 'element_marco',
                                'kind' => 'marco',
                                'visible' => true,
                                'locked' => false,
                                'x_mm' => 1,
                                'y_mm' => 1,
                                'width_mm' => 58,
                                'height_mm' => 49.5,
                                'rotation_deg' => 0,
                                'z_index' => 5,
                                'text_align' => 'center',
                                'vertical_align' => 'center',
                                'bold' => false,
                                'font_size_pt' => 10,
                                'stroke_mm' => 0.45,
                                'radius_mm' => 1.4,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertTrue((bool) data_get($normalized, 'contenido.mostrar_marco'));
        $this->assertFalse((bool) data_get($normalized, 'designer.templates.a4.elements.0.visible'));
        $this->assertTrue((bool) data_get($normalized, 'designer.templates.thermal_58_horizontal.elements.0.visible'));
    }

    public function test_normalize_config_assigns_vertical_alignment_defaults_and_keeps_custom_value(): void
    {
        $normalized = $this->normalizeConfig([
            'formato' => 'a4',
            'layout' => [
                'label_width_mm' => 50,
                'label_height_mm' => 30,
            ],
            'designer' => [
                'active_template_key' => 'a4',
                'templates' => [
                    'a4' => [
                        'surface_mm' => ['width' => 50, 'height' => 30],
                        'printable_area_mm' => ['x' => 0, 'y' => 0, 'width' => 50, 'height' => 30],
                        'elements' => [
                            [
                                'id' => 'element_producto',
                                'kind' => 'producto',
                                'visible' => true,
                                'locked' => false,
                                'x_mm' => 4,
                                'y_mm' => 5,
                                'width_mm' => 28,
                                'height_mm' => 10,
                                'rotation_deg' => 0,
                                'z_index' => 30,
                                'text_align' => 'center',
                                'vertical_align' => 'bottom',
                                'font_size_pt' => 14,
                                'stroke_mm' => 0.45,
                                'radius_mm' => 1.4,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $product = $this->templateElementByKind(data_get($normalized, 'designer.templates.a4', []), 'producto');
        $sku = $this->templateElementByKind(data_get($normalized, 'designer.templates.a4', []), 'sku');

        $this->assertSame('bottom', data_get($product, 'vertical_align'));
        $this->assertSame('center', data_get($sku, 'vertical_align'));
    }

    public function test_preview_partial_renders_scaled_vertical_thermal_markup(): void
    {
        $config = [
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 54,
                'label_height_mm' => 48,
                'margin_top_mm' => 2,
                'margin_right_mm' => 2,
                'margin_bottom_mm' => 2,
                'margin_left_mm' => 2,
                'gap_h_mm' => 0,
                'gap_v_mm' => 0,
                'columns' => 1,
                'thermal_orientation' => 'vertical',
                'align' => 'center',
                'font_family' => 'Arial',
                'font_size_pt' => 8,
                'title_size_pt' => 10,
                'price_size_pt' => 18,
                'logo_width_mm' => 12,
                'code_size_px' => 106,
            ],
            'contenido' => [
                'mostrar_logo' => true,
                'mostrar_empresa' => true,
                'mostrar_producto' => true,
                'mostrar_sku' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => true,
                'codigo_tipo' => 'qr',
                'texto_adicional' => 'Promo',
            ],
            'designer' => [
                'active_template_key' => 'thermal_58_vertical',
                'templates' => [],
            ],
        ];
        $render = $this->buildRenderPayload($config, [[
            'empresa_nombre' => 'BIS Demo',
            'empresa_logo_url' => 'https://example.test/logo.png',
            'empresa_logo_data_uri' => '',
            'nombre' => 'Cafe molido 250g',
            'sku' => 'CAF-250',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '199,99',
            'precio_label' => '199,99',
            'codigo_tipo' => 'qr',
            'codigo_data_uri' => 'data:image/png;base64,ZmFrZQ==',
            'texto_adicional' => 'Promo',
        ]], 'preview');
        $html = view('inventario.etiquetas.partials.preview', [
            'render' => $render,
        ])->render();

        $this->assertStringContainsString('inventario-label-preview-shell', $html);
        $this->assertStringContainsString('inventario-label-preview-paper is-thermal-paper', $html);
        $this->assertStringContainsString('inventario-label-scene__printable', $html);
        $this->assertStringContainsString('inventario-label-element--codigo', $html);
        $this->assertStringContainsString('inventario-label-element--marco', $html);
        $this->assertStringContainsString('--paper-width-mm: 54.00', $html);
    }

    public function test_render_payload_uses_active_template_visibility_even_if_global_content_differs(): void
    {
        $config = $this->normalizeConfig([
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 60,
                'label_height_mm' => 51.5,
                'thermal_orientation' => 'horizontal',
                'font_family' => 'Arial',
            ],
            'contenido' => [
                'mostrar_marco' => false,
                'mostrar_producto' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
            ],
            'designer' => [
                'active_template_key' => 'thermal_58_horizontal',
                'templates' => [
                    'thermal_58_horizontal' => [
                        'surface_mm' => ['width' => 60, 'height' => 51.5],
                        'printable_area_mm' => ['x' => 1, 'y' => 1, 'width' => 58, 'height' => 49.5],
                        'elements' => [
                            [
                                'id' => 'element_marco',
                                'kind' => 'marco',
                                'visible' => true,
                                'locked' => false,
                                'x_mm' => 1,
                                'y_mm' => 1,
                                'width_mm' => 58,
                                'height_mm' => 49.5,
                                'rotation_deg' => 0,
                                'z_index' => 5,
                                'text_align' => 'center',
                                'vertical_align' => 'center',
                                'bold' => false,
                                'font_size_pt' => 10,
                                'stroke_mm' => 0.45,
                                'radius_mm' => 1.4,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $render = $this->buildRenderPayload($config, [[
            'nombre' => 'Producto demo',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '10,00',
            'precio_label' => '10,00',
        ]], 'preview');

        $scene = data_get($render, 'labels.0', []);
        $frame = $this->sceneElementByKind($scene, 'marco');

        $this->assertNotNull($frame);
        $this->assertTrue((bool) data_get($frame, 'visible'));
    }

    public function test_scene_partial_hides_disabled_content_and_outputs_vertical_alignment_style(): void
    {
        $html = view('inventario.etiquetas.partials.scene', [
            'scene' => [
                'surface_mm' => ['width' => 50, 'height' => 30],
                'printable_area_mm' => ['x' => 0, 'y' => 0, 'width' => 50, 'height' => 30],
                'elements' => [
                    [
                        'kind' => 'producto',
                        'type' => 'text',
                        'visible' => true,
                        'x_mm' => 2,
                        'y_mm' => 3,
                        'width_mm' => 26,
                        'height_mm' => 9,
                        'rotation_deg' => 0,
                        'z_index' => 30,
                        'text_align' => 'left',
                        'vertical_align' => 'bottom',
                        'bold' => true,
                        'font_size_pt' => 12,
                        'font_family' => 'Arial',
                        'text' => 'Producto visible',
                    ],
                    [
                        'kind' => 'sku',
                        'type' => 'text',
                        'visible' => false,
                        'x_mm' => 2,
                        'y_mm' => 14,
                        'width_mm' => 18,
                        'height_mm' => 4,
                        'rotation_deg' => 0,
                        'z_index' => 20,
                        'text_align' => 'left',
                        'vertical_align' => 'top',
                        'font_size_pt' => 8,
                        'font_family' => 'Arial',
                        'text' => 'SKU oculto',
                    ],
                ],
            ],
        ])->render();

        $this->assertStringContainsString('Producto visible', $html);
        $this->assertStringContainsString('--label-align-items: flex-end;', $html);
        $this->assertStringContainsString('font-weight: 700;', $html);
        $this->assertStringNotContainsString('SKU oculto', $html);
    }

    public function test_print_partial_keeps_print_grid_markup(): void
    {
        $config = [
            'formato' => 'a4',
            'layout' => [
                'label_width_mm' => 50,
                'label_height_mm' => 30,
                'margin_top_mm' => 8,
                'margin_right_mm' => 8,
                'margin_bottom_mm' => 8,
                'margin_left_mm' => 8,
                'gap_h_mm' => 3,
                'gap_v_mm' => 3,
                'columns' => 4,
                'thermal_orientation' => 'horizontal',
                'align' => 'left',
                'font_family' => 'Arial',
                'font_size_pt' => 10,
                'title_size_pt' => 11,
                'price_size_pt' => 12,
                'logo_width_mm' => 14,
                'code_size_px' => 120,
            ],
            'contenido' => [
                'mostrar_logo' => false,
                'mostrar_empresa' => false,
                'mostrar_producto' => true,
                'mostrar_sku' => false,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => false,
                'codigo_tipo' => 'qr',
                'texto_adicional' => '',
            ],
            'designer' => [
                'active_template_key' => 'a4',
                'templates' => [],
            ],
        ];
        $render = $this->buildRenderPayload($config, [[
            'nombre' => 'Producto demo',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '10,00',
            'precio_label' => '10,00',
        ]], 'print');
        $html = view('inventario.etiquetas.partials.preview', [
            'render' => $render,
        ])->render();

        $this->assertStringContainsString('inventario-label-sheet-grid--print', $html);
        $this->assertStringContainsString('inventario-label-scene--print', $html);
        $this->assertStringContainsString('inventario-label-element--precio', $html);
        $this->assertStringNotContainsString('inventario-label-preview-shell', $html);
    }

    public function test_build_render_payload_auto_packs_a4_into_the_best_sheet_orientation(): void
    {
        $config = [
            'formato' => 'a4',
            'layout' => [
                'label_width_mm' => 80,
                'label_height_mm' => 50,
                'margin_top_mm' => 8,
                'margin_right_mm' => 8,
                'margin_bottom_mm' => 8,
                'margin_left_mm' => 8,
                'gap_h_mm' => 4,
                'gap_v_mm' => 4,
                'columns' => 2,
                'thermal_orientation' => 'horizontal',
                'align' => 'left',
                'font_family' => 'Arial',
                'font_size_pt' => 10,
                'title_size_pt' => 11,
                'price_size_pt' => 12,
                'logo_width_mm' => 14,
                'code_size_px' => 120,
            ],
            'contenido' => [
                'mostrar_logo' => false,
                'mostrar_empresa' => false,
                'mostrar_producto' => true,
                'mostrar_sku' => false,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => false,
                'codigo_tipo' => 'qr',
                'texto_adicional' => '',
            ],
            'designer' => [
                'active_template_key' => 'a4',
                'templates' => [
                    'a4' => [
                        'surface_mm' => ['width' => 80, 'height' => 50],
                        'printable_area_mm' => ['x' => 0, 'y' => 0, 'width' => 80, 'height' => 50],
                        'elements' => [],
                    ],
                ],
            ],
        ];

        $render = $this->buildRenderPayload($config, [[
            'nombre' => 'Producto demo',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '10,00',
            'precio_label' => '10,00',
        ]], 'print');

        $this->assertSame('landscape', data_get($render, 'grid.page_orientation'));
        $this->assertSame(3, data_get($render, 'grid.columns'));
        $this->assertSame(4, data_get($render, 'grid.rows'));
        $this->assertSame(12, data_get($render, 'grid.capacity'));
        $this->assertSame(1.2, (float) data_get($render, 'grid.gap_h_mm'));
        $this->assertSame(1.2, (float) data_get($render, 'grid.gap_v_mm'));
    }

    public function test_print_preview_chunks_a4_labels_by_sheet_capacity(): void
    {
        $config = [
            'formato' => 'a4',
            'layout' => [
                'label_width_mm' => 80,
                'label_height_mm' => 50,
                'thermal_orientation' => 'horizontal',
            ],
            'contenido' => [
                'mostrar_producto' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
            ],
            'designer' => [
                'active_template_key' => 'a4',
                'templates' => [
                    'a4' => [
                        'surface_mm' => ['width' => 80, 'height' => 50],
                        'printable_area_mm' => ['x' => 0, 'y' => 0, 'width' => 80, 'height' => 50],
                        'elements' => [],
                    ],
                ],
            ],
        ];

        $labels = [];
        for ($index = 1; $index <= 13; $index++) {
            $labels[] = [
                'nombre' => 'Producto ' . $index,
                'precio_mostrar_moneda' => 'VES',
                'precio_mostrar_label' => '10,00',
                'precio_label' => '10,00',
            ];
        }

        $render = $this->buildRenderPayload($config, $labels, 'print');
        $html = view('inventario.etiquetas.partials.preview', [
            'render' => $render,
        ])->render();

        $this->assertSame(2, preg_match_all('/inventario-label-sheet-page(?:\\s|")/u', $html));
        $this->assertSame(1, substr_count($html, 'inventario-label-sheet-page--break'));
    }

    public function test_preview_partial_renders_landscape_thermal_paper_for_horizontal_orientation(): void
    {
        $config = [
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 86,
                'label_height_mm' => 54,
                'margin_top_mm' => 2,
                'margin_right_mm' => 2,
                'margin_bottom_mm' => 2,
                'margin_left_mm' => 2,
                'gap_h_mm' => 0,
                'gap_v_mm' => 0,
                'columns' => 1,
                'thermal_orientation' => 'horizontal',
                'align' => 'center',
                'font_family' => 'Arial',
                'font_size_pt' => 9,
                'title_size_pt' => 11,
                'price_size_pt' => 38,
                'logo_width_mm' => 18,
                'code_size_px' => 132,
            ],
            'contenido' => [
                'mostrar_logo' => true,
                'mostrar_empresa' => true,
                'mostrar_producto' => true,
                'mostrar_sku' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => true,
                'codigo_tipo' => 'barcode',
                'texto_adicional' => '',
            ],
            'designer' => [
                'active_template_key' => 'thermal_58_horizontal',
                'templates' => [],
            ],
        ];
        $render = $this->buildRenderPayload($config, [[
            'empresa_nombre' => 'BIS Demo',
            'empresa_logo_url' => 'https://example.test/logo.png',
            'empresa_logo_data_uri' => '',
            'nombre' => 'Cafe molido 250g',
            'sku' => 'CAF-250',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '199,99',
            'precio_label' => '199,99',
            'codigo_tipo' => 'barcode',
            'codigo_data_uri' => 'data:image/png;base64,ZmFrZQ==',
        ]], 'preview');
        $html = view('inventario.etiquetas.partials.preview', [
            'render' => $render,
        ])->render();

        $this->assertStringContainsString('inventario-label-preview-paper is-thermal-paper', $html);
        $this->assertStringContainsString('inventario-label-element--codigo', $html);
        $this->assertStringContainsString('--paper-width-mm: 86.00', $html);
        $this->assertStringContainsString('--preview-scale: 4.20', $html);
    }

    public function test_barcode_renderer_returns_png_barcode_used_by_preview_and_thermal_print(): void
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'buildBarcodeDataUri');
        $method->setAccessible(true);

        $uri = $method->invoke($controller, 'CAF-250', 180, 70);
        $this->assertIsString($uri);
        $this->assertStringStartsWith('data:image/png;base64,', $uri);

        $binary = base64_decode(substr($uri, strpos($uri, ',') + 1), true);
        $this->assertIsString($binary);

        $size = getimagesizefromstring($binary);
        $this->assertIsArray($size);
        $this->assertSame(180, $size[0]);
        $this->assertSame(70, $size[1]);
    }

    public function test_thermal_label_raster_includes_designer_segments_as_png(): void
    {
        $controller = app(EtiquetaController::class);
        $codeMethod = new ReflectionMethod($controller, 'buildCodeDataUri');
        $codeMethod->setAccessible(true);
        $rasterMethod = new ReflectionMethod($controller, 'buildThermalLabelPngBinary');
        $rasterMethod->setAccessible(true);

        $logo = imagecreatetruecolor(80, 30);
        $this->assertNotFalse($logo);
        imagefill($logo, 0, 0, imagecolorallocate($logo, 255, 255, 255));
        imagestring($logo, 5, 8, 7, 'LOGO', imagecolorallocate($logo, 0, 0, 0));
        ob_start();
        imagepng($logo);
        $logoBinary = ob_get_clean();
        imagedestroy($logo);
        $this->assertIsString($logoBinary);

        $config = [
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 86,
                'label_height_mm' => 54,
                'thermal_orientation' => 'horizontal',
                'align' => 'center',
                'font_size_pt' => 9,
                'title_size_pt' => 11,
                'price_size_pt' => 38,
                'logo_width_mm' => 18,
                'code_size_px' => 132,
            ],
            'contenido' => [
                'mostrar_logo' => true,
                'mostrar_empresa' => true,
                'mostrar_producto' => true,
                'mostrar_sku' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_codigo' => true,
                'codigo_tipo' => 'qr',
                'texto_adicional' => 'Promo',
            ],
        ];

        $binary = $rasterMethod->invoke($controller, [
            'empresa_nombre' => 'BIS Demo',
            'empresa_logo_binary' => $logoBinary,
            'nombre' => 'Cafe molido 250g',
            'sku' => 'CAF-250',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '199,99',
            'codigo_tipo' => 'qr',
            'codigo_valor' => 'CAF-250',
            'codigo_data_uri' => $codeMethod->invoke($controller, 'qr', 'CAF-250', 120),
            'texto_adicional' => 'Promo',
        ], $config, 58);

        $this->assertIsString($binary);
        $size = getimagesizefromstring($binary);
        $this->assertIsArray($size);
        $this->assertGreaterThan(250, $size[0]);
        $this->assertGreaterThan(120, $size[1]);
        $this->assertGreaterThan($size[0], $size[1]);
        $this->assertSame('image/png', $size['mime']);
    }

    public function test_horizontal_thermal_label_raster_draws_frame_on_all_sides(): void
    {
        $controller = app(EtiquetaController::class);
        $codeMethod = new ReflectionMethod($controller, 'buildCodeDataUri');
        $codeMethod->setAccessible(true);
        $rasterMethod = new ReflectionMethod($controller, 'buildThermalLabelPngBinary');
        $rasterMethod->setAccessible(true);

        $config = [
            'formato' => 'thermal_58',
            'layout' => [
                'label_width_mm' => 60,
                'label_height_mm' => 51.5,
                'thermal_orientation' => 'horizontal',
                'align' => 'center',
                'font_size_pt' => 9,
                'title_size_pt' => 11,
                'price_size_pt' => 38,
                'logo_width_mm' => 18,
                'code_size_px' => 132,
            ],
            'contenido' => [
                'mostrar_logo' => false,
                'mostrar_empresa' => true,
                'mostrar_producto' => true,
                'mostrar_sku' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => true,
                'codigo_tipo' => 'barcode',
                'texto_adicional' => '',
            ],
        ];

        $binary = $rasterMethod->invoke($controller, [
            'empresa_nombre' => 'BIS Demo',
            'nombre' => 'Banner 80x200 cm',
            'sku' => 'BNR-80200',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '11.451,60',
            'codigo_tipo' => 'barcode',
            'codigo_valor' => 'BNR-80200',
            'codigo_data_uri' => $codeMethod->invoke($controller, 'barcode', 'BNR-80200', 132),
        ], $config, 58);

        $this->assertIsString($binary);
        $image = imagecreatefromstring($binary);
        $this->assertNotFalse($image);

        $width = imagesx($image);
        $height = imagesy($image);
        $this->assertGreaterThan(0, $width);
        $this->assertGreaterThan(0, $height);

        $darkPixelNearEdge = static function ($image, int $startX, int $endX, int $startY, int $endY): bool {
            $minX = max(0, min($startX, $endX));
            $maxX = max($startX, $endX);
            $minY = max(0, min($startY, $endY));
            $maxY = max($startY, $endY);

            for ($y = $minY; $y <= $maxY; $y++) {
                for ($x = $minX; $x <= $maxX; $x++) {
                    $color = imagecolorat($image, $x, $y);
                    $red = ($color >> 16) & 0xFF;
                    $green = ($color >> 8) & 0xFF;
                    $blue = $color & 0xFF;
                    if ($red < 90 && $green < 90 && $blue < 90) {
                        return true;
                    }
                }
            }

            return false;
        };

        $band = 14;
        $centerX = (int) floor($width / 2);
        $centerY = (int) floor($height / 2);

        $this->assertTrue($darkPixelNearEdge($image, $centerX - 20, $centerX + 20, 0, $band));
        $this->assertTrue($darkPixelNearEdge($image, $centerX - 20, $centerX + 20, $height - $band - 1, $height - 1));
        $this->assertTrue($darkPixelNearEdge($image, 0, $band, $centerY - 20, $centerY + 20));
        $this->assertTrue($darkPixelNearEdge($image, $width - $band - 1, $width - 1, $centerY - 20, $centerY + 20));

        imagedestroy($image);
    }

    public function test_normalize_console_text_handles_non_utf8_bytes_without_throwing(): void
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'normalizeConsoleText');
        $method->setAccessible(true);

        $raw = function_exists('iconv')
            ? (string) iconv('UTF-8', 'CP850//IGNORE', 'Impresion rechazada: cola termica')
            : "\x49\x6D\x70\x72\x65\x73\x69\x6F\x6E\x20\x72\x65\x63\x68\x61\x7A\x61\x64\x61";

        $normalized = $method->invoke($controller, $raw);

        $this->assertIsString($normalized);
        $this->assertNotSame('', $normalized);
        $this->assertStringContainsString('cola', strtolower($normalized));
    }

    public function test_sanitize_json_payload_removes_binary_fields_and_normalizes_strings(): void
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'sanitizeJsonPayload');
        $method->setAccessible(true);

        $rawText = function_exists('iconv')
            ? (string) iconv('UTF-8', 'Windows-1252//IGNORE', 'Diseño de ñandú')
            : "Dise\xf1o de \xf1and\xfa";

        $sanitized = $method->invoke($controller, [
            'sample_label' => [
                'empresa_logo_binary' => "\x89PNG\r\n\x1a\n",
                'nombre' => $rawText,
            ],
            'html' => '<div>ok</div>',
        ]);

        $this->assertIsArray($sanitized);
        $this->assertArrayNotHasKey('empresa_logo_binary', $sanitized['sample_label']);
        $this->assertSame('Diseño de ñandú', $sanitized['sample_label']['nombre']);
        $this->assertSame('<div>ok</div>', $sanitized['html']);
    }

    public function test_store_temp_binary_png_uses_system_temp_directory(): void
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'storeTempBinaryPng');
        $method->setAccessible(true);

        $path = $method->invoke($controller, 'png-binary-demo', 'label-win-gdi-');

        $this->assertIsString($path);
        $this->assertFileExists($path);
        $this->assertStringStartsWith(
            rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, sys_get_temp_dir()), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path)
        );

        @unlink($path);
    }

    public function test_windows_queue_runtime_issue_reports_incompatible_environment(): void
    {
        $controller = app(EtiquetaController::class);
        $method = new ReflectionMethod($controller, 'resolveWindowsQueueRuntimeIssue');
        $method->setAccessible(true);

        $issue = $method->invoke($controller, 'Linux', false);
        $this->assertIsString($issue);
        $this->assertStringContainsString('Cola Windows RAW', $issue);
        $this->assertStringContainsString('Linux', $issue);
        $this->assertStringContainsString('exec()', $issue);

        $ok = $method->invoke($controller, 'Windows', true);
        $this->assertNull($ok);
    }

    public function test_printer_status_respects_runtime_template_override(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry->method('resolve')->willReturn(null);

        $controller = new EtiquetaController($registry);
        $request = Request::create('/inventario/etiquetas/status', 'GET', [
            'template_key' => 'thermal_58_vertical',
            'formato' => 'thermal_58',
            'thermal_orientation' => 'vertical',
        ]);
        $request->setLaravelSession(app('session.store'));

        $response = $controller->printerStatus($request);
        $payload = $response->getData(true);

        $this->assertTrue((bool) ($payload['ok'] ?? false));
        $this->assertSame('thermal_58', data_get($payload, 'data.format'));
        $this->assertSame('thermal_58_vertical', data_get($payload, 'data.config.designer.active_template_key'));
        $this->assertSame('vertical', data_get($payload, 'data.config.layout.thermal_orientation'));
    }

    public function test_thermal_printer_availability_reports_direct_windows_queue_when_ready(): void
    {
        $controller = new EtiquetaController($this->createMock(PosEquipoRegistry::class));
        $method = new ReflectionMethod($controller, 'resolveThermalPrinterAvailability');
        $method->setAccessible(true);

        $status = $method->invoke($controller, [
            'usa_impresora_termica' => true,
            'impresora_driver' => 'windows_queue',
            'impresora_ancho_mm' => 58,
            'impresora_nombre' => '\\\\caja\\zebra',
        ], 58, null);

        $this->assertIsArray($status);
        $this->assertTrue((bool) ($status['can_print'] ?? false));
        $this->assertFalse((bool) ($status['requires_client'] ?? true));
        $this->assertSame('windows_queue', $status['print_mode'] ?? null);
        $this->assertStringContainsString('Windows RAW', (string) ($status['message'] ?? ''));
    }

    public function test_thermal_printer_availability_reports_runtime_issue_when_windows_queue_is_unavailable(): void
    {
        $controller = new EtiquetaController($this->createMock(PosEquipoRegistry::class));
        $method = new ReflectionMethod($controller, 'resolveThermalPrinterAvailability');
        $method->setAccessible(true);

        $status = $method->invoke(
            $controller,
            [
                'usa_impresora_termica' => true,
                'impresora_driver' => 'windows_queue',
                'impresora_ancho_mm' => 58,
                'impresora_nombre' => '\\\\caja\\zebra',
            ],
            58,
            'La Cola Windows RAW no esta disponible en este entorno porque el servidor actual usa Linux.'
        );

        $this->assertIsArray($status);
        $this->assertFalse((bool) ($status['can_print'] ?? true));
        $this->assertFalse((bool) ($status['requires_client'] ?? true));
        $this->assertSame('windows_queue', $status['print_mode'] ?? null);
        $this->assertStringContainsString('no esta disponible', (string) ($status['message'] ?? ''));
        $this->assertStringContainsString('Linux', (string) ($status['message'] ?? ''));
        $this->assertIsArray($status['debug'] ?? null);
        $this->assertSame('windows_queue', $status['debug']['driver'] ?? null);
        $this->assertContains(
            'La Cola Windows RAW no esta disponible en este entorno porque el servidor actual usa Linux.',
            $status['debug']['issues'] ?? []
        );
    }

    public function test_label_printer_equipo_recovers_registered_device_when_token_is_missing(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('resolve')
            ->willReturn(null);
        $registry
            ->expects($this->once())
            ->method('recoverPermanentDeviceForRequest')
            ->with(
                $this->isInstanceOf(Request::class),
                7,
                true
            )
            ->willReturn([
                'token' => str_repeat('a', 64),
                'equipo' => [
                    'id' => 15,
                    'nombre' => 'Caja principal',
                    'tipo_registro' => PosEquipoRegistry::MODE_PERMANENTE,
                ],
            ]);

        $controller = new EtiquetaController($registry);
        $method = new ReflectionMethod($controller, 'resolveLabelPrinterEquipo');
        $method->setAccessible(true);

        $request = Request::create('/inventario/etiquetas/printer-status', 'GET');
        $request->setLaravelSession(app('session.store'));
        $request->setUserResolver(static fn () => new class {
            public int $id = 7;
        });

        $equipo = $method->invoke($controller, $request);

        $this->assertIsArray($equipo);
        $this->assertSame(15, $equipo['id'] ?? null);
        $this->assertSame(str_repeat('a', 64), $request->session()->get('pos_equipo_token'));
        $this->assertSame(str_repeat('a', 64), $request->attributes->get('label_printer_recovered_token'));
        $this->assertSame(
            'recovered_permanent_device',
            $request->attributes->get('label_printer_resolution_debug')['resolution_source'] ?? null
        );
        $this->assertTrue(
            (bool) ($request->attributes->get('label_printer_resolution_debug')['recovery_successful'] ?? false)
        );
    }

    public function test_printer_status_returns_debug_payload_and_restores_recovered_device_cookie(): void
    {
        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('resolve')
            ->willReturn(null);
        $registry
            ->expects($this->once())
            ->method('recoverPermanentDeviceForRequest')
            ->with(
                $this->isInstanceOf(Request::class),
                11,
                true
            )
            ->willReturn([
                'token' => str_repeat('b', 64),
                'equipo' => [
                    'id' => 22,
                    'nombre' => 'Caja Tailscale',
                    'tipo_registro' => PosEquipoRegistry::MODE_PERMANENTE,
                    'usa_impresora_termica' => true,
                    'impresora_driver' => 'windows_queue',
                    'impresora_ancho_mm' => 58,
                    'impresora_nombre' => '\\\\ali\\zebra',
                ],
            ]);

        $controller = new EtiquetaController($registry);
        $request = Request::create('/inventario/etiquetas/printer-status', 'GET');
        $request->setLaravelSession(app('session.store'));
        $request->setUserResolver(static fn () => new class {
            public int $id = 11;
        });

        $response = $controller->printerStatus($request);
        $payload = $response->getData(true);

        $this->assertTrue((bool) ($payload['ok'] ?? false));
        $this->assertIsArray($payload['data']['debug'] ?? null);
        $this->assertSame('recovered_permanent_device', $payload['data']['debug']['resolution_source'] ?? null);
        $this->assertTrue((bool) ($payload['data']['debug']['recovery_attempted'] ?? false));
        $this->assertTrue((bool) ($payload['data']['debug']['recovery_successful'] ?? false));
        $this->assertTrue((bool) ($payload['data']['debug']['recovered_cookie_pending'] ?? false));
        $this->assertSame(22, $payload['data']['debug']['equipo']['id'] ?? null);
        $this->assertSame('Caja Tailscale', $payload['data']['debug']['equipo']['nombre'] ?? null);

        $cookies = $response->headers->getCookies();
        $cookieNames = array_map(static fn ($cookie) => $cookie->getName(), $cookies);
        $this->assertContains('pos_equipo_token', $cookieNames);
    }

    public function test_thermal_labels_browser_print_view_renders_autoprint_page(): void
    {
        $html = view('printing.thermal-labels', [
            'images' => [[
                'src' => 'data:image/png;base64,ZmFrZQ==',
                'alt' => 'Etiqueta demo',
            ]],
            'paperWidthMm' => 54,
            'autoprint' => true,
            'embedded' => false,
            'title' => 'Etiquetas termicas de inventario',
        ])->render();

        $this->assertStringContainsString('data-label-print-page', $html);
        $this->assertStringContainsString('data-label-auto-print="1"', $html);
        $this->assertStringContainsString('js-label-print-now', $html);
        $this->assertStringContainsString('label-print-image', $html);
        $this->assertStringContainsString('54mm', $html);
    }

    public function test_a4_render_payload_grows_uniformly_when_product_names_need_more_height(): void
    {
        $config = $this->normalizeConfig([
            'formato' => 'a4',
            'layout' => [
                'label_width_mm' => 50,
                'label_height_mm' => 30,
                'margin_top_mm' => 8,
                'margin_right_mm' => 8,
                'margin_bottom_mm' => 8,
                'margin_left_mm' => 8,
                'gap_h_mm' => 1,
                'gap_v_mm' => 1,
                'columns' => 4,
                'font_family' => 'Arial',
                'font_size_pt' => 9,
                'title_size_pt' => 11,
                'price_size_pt' => 12,
            ],
            'contenido' => [
                'mostrar_logo' => false,
                'mostrar_empresa' => false,
                'mostrar_producto' => true,
                'mostrar_sku' => false,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => false,
            ],
            'designer' => [
                'active_template_key' => 'a4',
                'templates' => [],
            ],
        ]);

        $render = $this->buildRenderPayload($config, [
            [
                'nombre' => 'Banner corto',
                'precio_mostrar_moneda' => 'VES',
                'precio_mostrar_label' => '10,00',
                'precio_label' => '10,00',
            ],
            [
                'nombre' => 'Banner frontlit microperforado laminado con terminacion especial para exteriores y estructura liviana',
                'precio_mostrar_moneda' => 'VES',
                'precio_mostrar_label' => '25,00',
                'precio_label' => '25,00',
            ],
        ], 'print');

        $this->assertGreaterThan(30.0, (float) data_get($render, 'surface_mm.height'));

        $shortScene = data_get($render, 'labels.0', []);
        $longScene = data_get($render, 'labels.1', []);
        $shortProduct = $this->sceneElementByKind($shortScene, 'producto');
        $longProduct = $this->sceneElementByKind($longScene, 'producto');

        $this->assertNotNull($shortProduct);
        $this->assertNotNull($longProduct);
        $this->assertSame(
            (float) data_get($shortScene, 'surface_mm.height'),
            (float) data_get($longScene, 'surface_mm.height')
        );
        $this->assertSame(
            (float) ($shortProduct['height_mm'] ?? 0.0),
            (float) ($longProduct['height_mm'] ?? 0.0)
        );
        $this->assertGreaterThanOrEqual(4, (int) ($longProduct['max_lines'] ?? 1));
    }

    public function test_a4_pdf_binary_uses_rendered_label_images_instead_of_plain_text_export(): void
    {
        $config = $this->normalizeConfig([
            'formato' => 'a4',
            'layout' => [
                'label_width_mm' => 50,
                'label_height_mm' => 30,
                'margin_top_mm' => 8,
                'margin_right_mm' => 8,
                'margin_bottom_mm' => 8,
                'margin_left_mm' => 8,
                'gap_h_mm' => 1,
                'gap_v_mm' => 1,
                'font_family' => 'Arial',
            ],
            'contenido' => [
                'mostrar_logo' => false,
                'mostrar_empresa' => false,
                'mostrar_producto' => true,
                'mostrar_sku' => false,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'mostrar_marco' => true,
                'mostrar_codigo' => false,
            ],
            'designer' => [
                'active_template_key' => 'a4',
                'templates' => [],
            ],
        ]);

        $labels = [[
            'nombre' => 'Banner 80x200 cm',
            'precio_mostrar_moneda' => 'VES',
            'precio_mostrar_label' => '11.451,60',
            'precio_label' => '11.451,60',
        ]];

        $render = $this->buildRenderPayload($config, $labels, 'print');
        $pdf = $this->buildRenderedPdfBinary($render, $labels, $config);

        $this->assertIsString($pdf);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        $this->assertStringContainsString('/DCTDecode', $pdf);
    }
}
