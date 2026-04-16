<?php

namespace Tests\Feature;

use App\Http\Controllers\Inventario\EtiquetaController;
use App\Support\PosEquipoRegistry;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class InventarioEtiquetasPreviewTest extends TestCase
{
    public function test_preview_partial_renders_scaled_vertical_thermal_markup(): void
    {
        $html = view('inventario.etiquetas.partials.preview', [
            'mode' => 'preview',
            'config' => [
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
                    'mostrar_codigo' => true,
                    'codigo_tipo' => 'qr',
                    'texto_adicional' => 'Promo',
                ],
            ],
            'labels' => [[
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
            ]],
        ])->render();

        $this->assertStringContainsString('inventario-etiquetas-preview-stage', $html);
        $this->assertStringContainsString('is-thermal-paper', $html);
        $this->assertStringContainsString('is-orientation-vertical', $html);
        $this->assertStringContainsString('is-thermal-vertical', $html);
        $this->assertStringContainsString('--paper-width-mm: 58.00', $html);
        $this->assertStringContainsString('segment-code', $html);
    }

    public function test_print_partial_keeps_print_grid_markup(): void
    {
        $html = view('inventario.etiquetas.partials.preview', [
            'mode' => 'print',
            'config' => [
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
                    'mostrar_codigo' => false,
                    'codigo_tipo' => 'qr',
                    'texto_adicional' => '',
                ],
            ],
            'labels' => [[
                'nombre' => 'Producto demo',
                'precio_mostrar_moneda' => 'VES',
                'precio_mostrar_label' => '10,00',
                'precio_label' => '10,00',
            ]],
        ])->render();

        $this->assertStringContainsString('inventario-etiquetas-preview-grid-print', $html);
        $this->assertStringNotContainsString('inventario-etiquetas-preview-stage', $html);
    }

    public function test_preview_partial_renders_landscape_thermal_paper_for_horizontal_orientation(): void
    {
        $html = view('inventario.etiquetas.partials.preview', [
            'mode' => 'preview',
            'config' => [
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
                    'mostrar_codigo' => true,
                    'codigo_tipo' => 'barcode',
                    'texto_adicional' => '',
                ],
            ],
            'labels' => [[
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
            ]],
        ])->render();

        $this->assertStringContainsString('is-orientation-horizontal', $html);
        $this->assertStringContainsString('is-thermal-horizontal', $html);
        $this->assertStringContainsString('--paper-width-mm: 90.00', $html);
        $this->assertStringContainsString('--preview-scale: 3.25', $html);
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
}
