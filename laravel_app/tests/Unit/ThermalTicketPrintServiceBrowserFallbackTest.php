<?php

namespace Tests\Unit;

use App\Support\ThermalTicketPrintService;
use Tests\TestCase;

class ThermalTicketPrintServiceBrowserFallbackTest extends TestCase
{
    public function test_dispatch_document_falls_back_to_browser_when_direct_print_is_not_ready(): void
    {
        $service = app(ThermalTicketPrintService::class);

        $response = $service->dispatchDocument([
            'printer' => [
                'enabled' => true,
                'is_ready' => false,
                'issues' => ['La cola Windows configurada no existe o no pudo consultarse desde el servidor.'],
                'driver' => 'windows_queue',
            ],
            'template' => [
                'configuracion' => [
                    'impresion' => [
                        'auto_imprimir' => true,
                        'copias' => 1,
                    ],
                ],
            ],
            'meta' => [
                'sale_id' => 25,
                'documento_numero' => 'FAC-000025',
            ],
        ], 'https://example.test/ventas/ticket/25', false);

        $this->assertTrue((bool) ($response['ok'] ?? false));
        $this->assertTrue((bool) ($response['requires_client'] ?? false));
        $this->assertSame('browser_client', $response['mode'] ?? null);
        $this->assertSame('https://example.test/ventas/ticket/25', $response['url'] ?? null);
        $this->assertStringContainsString('navegador', (string) ($response['message'] ?? ''));
    }

    public function test_dispatch_document_falls_back_to_browser_for_forced_reprint_even_if_printer_is_disabled(): void
    {
        $service = app(ThermalTicketPrintService::class);

        $response = $service->dispatchDocument([
            'printer' => [
                'enabled' => false,
                'is_ready' => false,
                'issues' => [],
                'driver' => 'windows_queue',
            ],
            'template' => [
                'configuracion' => [
                    'impresion' => [
                        'auto_imprimir' => false,
                        'copias' => 1,
                    ],
                ],
            ],
            'meta' => [
                'sale_id' => 26,
                'documento_numero' => 'FAC-000026',
            ],
        ], 'https://example.test/ventas/ticket/26', true);

        $this->assertTrue((bool) ($response['ok'] ?? false));
        $this->assertTrue((bool) ($response['requires_client'] ?? false));
        $this->assertSame('browser_client', $response['mode'] ?? null);
        $this->assertSame('https://example.test/ventas/ticket/26', $response['url'] ?? null);
        $this->assertStringContainsString('impresora termica', strtolower((string) ($response['message'] ?? '')));
    }
}
