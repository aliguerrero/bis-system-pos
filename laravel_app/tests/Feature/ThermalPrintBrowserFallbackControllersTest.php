<?php

namespace Tests\Feature;

use App\Http\Controllers\Configuracion\ImpresoraPosController;
use App\Http\Controllers\Configuracion\TicketTermicoController;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
use Illuminate\Http\Request;
use Tests\TestCase;

class ThermalPrintBrowserFallbackControllersTest extends TestCase
{
    public function test_printer_config_test_passes_browser_fallback_url_to_dispatch_service(): void
    {
        $equipo = [
            'id' => 5,
            'codigo' => 'POS-01',
            'nombre' => 'Caja principal',
            'usa_impresora_termica' => true,
            'impresora_driver' => 'windows_queue',
            'impresora_ancho_mm' => 58,
            'impresora_nombre' => '\\\\caja\\ticket',
            'ticket_plantilla_codigo' => 'ticket_58mm',
        ];
        $document = ['printer' => ['enabled' => true], 'template' => [], 'meta' => []];
        $browserUrl = route('config.printers.test.browser', ['equipo' => 5]);

        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('resolveById')
            ->with(5)
            ->willReturn($equipo);

        $service = $this->createMock(ThermalTicketPrintService::class);
        $service
            ->expects($this->once())
            ->method('buildTestDocument')
            ->with($equipo)
            ->willReturn($document);
        $service
            ->expects($this->once())
            ->method('dispatchDocument')
            ->with($document, $browserUrl, true)
            ->willReturn([
                'ok' => true,
                'message' => 'Se abrira el ticket en este navegador para imprimirlo localmente.',
                'requires_client' => true,
                'url' => $browserUrl,
            ]);
        $service
            ->expects($this->once())
            ->method('inspectPrinterTarget')
            ->willReturn([
                'summary' => 'Impresion local en navegador',
                'items' => [],
            ]);

        $controller = new ImpresoraPosController($registry, $service);
        $response = $controller->test(Request::create('/configuracion/impresoras-pos/5/test', 'POST'), 5);

        $payload = $response->getData(true);

        $this->assertTrue((bool) ($payload['ok'] ?? false));
        $this->assertTrue((bool) ($payload['data']['printing']['requires_client'] ?? false));
        $this->assertSame($browserUrl, $payload['data']['printing']['url'] ?? null);
    }

    public function test_ticket_template_test_passes_browser_fallback_url_to_dispatch_service(): void
    {
        $equipo = [
            'id' => 7,
            'codigo' => 'POS-07',
            'nombre' => 'Caja remota',
            'usa_impresora_termica' => true,
            'impresora_driver' => 'escpos_red',
            'impresora_host' => '192.168.1.44',
            'impresora_puerto' => 9100,
        ];
        $document = ['printer' => ['enabled' => true], 'template' => [], 'meta' => []];
        $browserUrl = route('config.tickets.template.test.browser', [
            'codigo' => 'ticket_58mm',
            'target' => '7',
        ]);

        $registry = $this->createMock(PosEquipoRegistry::class);
        $registry
            ->expects($this->once())
            ->method('resolveById')
            ->with(7)
            ->willReturn($equipo);

        $service = $this->createMock(ThermalTicketPrintService::class);
        $service
            ->expects($this->once())
            ->method('buildTestDocument')
            ->with(
                $this->callback(static function (array $context): bool {
                    return ($context['id'] ?? null) === 7
                        && ($context['ticket_plantilla_codigo'] ?? '') === 'ticket_58mm';
                }),
                null,
                null
            )
            ->willReturn($document);
        $service
            ->expects($this->once())
            ->method('dispatchDocument')
            ->with($document, $browserUrl, true)
            ->willReturn([
                'ok' => true,
                'message' => 'Se abrira el ticket en este navegador para imprimirlo localmente.',
                'requires_client' => true,
                'url' => $browserUrl,
            ]);

        $controller = new TicketTermicoController($service, $registry);
        $request = Request::create('/configuracion/tickets-termicos/plantillas/ticket_58mm/test', 'POST', [
            'target' => '7',
        ]);
        $response = $controller->testTemplate($request, 'ticket_58mm');

        $payload = $response->getData(true);

        $this->assertTrue((bool) ($payload['ok'] ?? false));
        $this->assertTrue((bool) ($payload['data']['printing']['requires_client'] ?? false));
        $this->assertSame($browserUrl, $payload['data']['printing']['url'] ?? null);
        $this->assertSame('7', $payload['data']['target'] ?? null);
    }
}
