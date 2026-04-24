<?php

namespace App\Support;

use App\Models\EmpresaConfiguracion;
use App\Models\TicketTermicoPlantilla;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mike42\Escpos\EscposImage;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use RuntimeException;
use Throwable;

class ThermalTicketPrintService
{
    private const COMPANY_CODE = 'principal';

    /**
     * @var array<string, array{width:int,label:string,context:string}>
     */
    private const TEMPLATE_MAP = [
        'ticket_58mm' => ['width' => 58, 'label' => 'Ticket 58 mm', 'context' => 'sale'],
        'ticket_80mm' => ['width' => 80, 'label' => 'Ticket 80 mm', 'context' => 'sale'],
        'cash_close_58mm' => ['width' => 58, 'label' => 'Cierre de caja 58 mm', 'context' => 'cash_close'],
        'cash_close_80mm' => ['width' => 80, 'label' => 'Cierre de caja 80 mm', 'context' => 'cash_close'],
    ];

    /**
     * @var array<string, string>
     */
    private const DRIVER_LABELS = [
        'browser' => 'Navegador legado',
        'windows_queue' => 'Cola Windows RAW',
        'escpos_red' => 'ESC/POS por red',
    ];

    /**
     * @var string[]
     */
    private const CODE39_CHARACTERS = [
        '0', '1', '2', '3', '4', '5', '6', '7', '8', '9',
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J',
        'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T',
        'U', 'V', 'W', 'X', 'Y', 'Z', '-', '.', ' ', '$',
        '/', '+', '%', '*',
    ];

    /**
     * @var int[]
     */
    private const CODE39_ENCODINGS = [
        20957, 29783, 23639, 30485, 20951, 29813, 23669, 20855, 29789, 23645,
        29975, 23831, 30533, 22295, 30149, 24005, 21623, 29981, 23837, 22301,
        30023, 23879, 30545, 22343, 30161, 24017, 21959, 30065, 23921, 22385,
        29015, 18263, 29141, 17879, 29045, 18293, 17783, 29021, 18269, 17477,
        17489, 17681, 20753, 35770,
    ];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    public function buildSaleDocument(int $saleId, ?array $equipo = null): array
    {
        $sale = $this->loadSaleHead($saleId);
        if ($sale === null) {
            throw new RuntimeException('La venta solicitada no existe o no puede imprimirse.');
        }

        $resolvedEquipo = $this->resolveEquipoForDocument($equipo, $sale);
        $template = $this->resolveTemplate(trim((string) ($resolvedEquipo['ticket_plantilla_codigo'] ?? '')));
        $company = $this->resolveCompany();
        $items = $this->loadSaleItems($saleId);
        $movements = $this->loadSaleMovements($saleId, $sale);
        $credit = $this->loadSaleCredit($saleId, $sale);
        $salePayload = [
            'id' => $saleId,
            'documento_numero' => trim((string) ($sale['documento_numero'] ?? '')),
            'tipo_documento' => trim((string) ($sale['tipo_documento'] ?? 'ticket')),
            'fecha_label' => trim((string) ($sale['fecha_label'] ?? '')),
            'branch' => trim((string) ($sale['sucursal_label'] ?? '')),
            'customer' => trim((string) ($sale['cliente_label'] ?? 'Cliente no disponible')),
            'cashier' => trim((string) ($sale['usuario_label'] ?? 'Sistema')),
            'currency' => trim((string) ($sale['moneda'] ?? 'VES')),
            'subtotal' => round((float) ($sale['subtotal'] ?? 0), 2),
            'iva' => round((float) ($sale['iva'] ?? 0), 2),
            'igtf' => round((float) ($sale['igtf'] ?? 0), 2),
            'total' => round((float) ($sale['total'] ?? 0), 2),
            'total_ves' => round((float) ($sale['total_ves'] ?? 0), 2),
            'total_usd' => isset($sale['total_usd']) ? round((float) $sale['total_usd'], 2) : null,
            'usd_rate_to_ves' => isset($sale['usd_rate_to_ves']) ? (float) $sale['usd_rate_to_ves'] : null,
            'items' => $items,
            'payments' => $movements['payments'],
            'changes' => $movements['changes'],
            'credit' => $credit,
            'has_drawer_movement' => (bool) ($movements['has_drawer_movement'] ?? false),
        ];
        $machineCodePayload = $this->buildMachineCodePayload($salePayload, $template);
        $salePayload['machine_code_type'] = $machineCodePayload['type'];
        $salePayload['machine_code_value'] = $machineCodePayload['value'];
        $salePayload['machine_code_label'] = $machineCodePayload['label'];
        $salePayload['machine_code_data_uri'] = $machineCodePayload['data_uri'];

        return [
            'kind' => 'sale',
            'title' => 'Ticket ' . trim((string) ($sale['documento_numero'] ?? ('#' . $saleId))),
            'company' => $company,
            'template' => $template,
            'printer' => $this->normalizePrinterConfig($resolvedEquipo, $template),
            'meta' => [
                'sale_id' => $saleId,
                'equipo_id' => isset($resolvedEquipo['id']) ? (int) $resolvedEquipo['id'] : null,
                'documento_numero' => trim((string) ($sale['documento_numero'] ?? '')),
            ],
            'sale' => $salePayload,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    public function buildTestDocument(
        ?array $equipo = null,
        ?array $companyOverride = null,
        ?array $templateOverride = null
    ): array
    {
        $resolvedEquipo = $this->resolveEquipoForDocument($equipo, null);
        $template = $templateOverride !== null
            ? $this->normalizeResolvedTemplate($templateOverride)
            : $this->resolveTemplate(trim((string) ($resolvedEquipo['ticket_plantilla_codigo'] ?? '')));
        $company = $companyOverride !== null
            ? $this->normalizeResolvedCompany($companyOverride)
            : $this->resolveCompany();
        $now = now();
        $documentNumber = 'PRUEBA-' . str_pad((string) ((int) ($resolvedEquipo['id'] ?? 0)), 3, '0', STR_PAD_LEFT);

        $sale = [
            'id' => null,
            'documento_numero' => $documentNumber,
            'tipo_documento' => 'ticket',
            'fecha_label' => $this->formatTicketDateTime($now->format('Y-m-d H:i:s')),
            'branch' => trim((string) (($resolvedEquipo['codigo'] ?? 'POS') . ' | ' . ($resolvedEquipo['nombre'] ?? 'Equipo POS')), ' |'),
            'customer' => 'Cliente de prueba',
            'cashier' => 'Usuario de prueba',
            'currency' => 'VES',
            'subtotal' => 1175.00,
            'iva' => 188.00,
            'igtf' => 0.00,
            'total' => 1363.00,
            'total_ves' => 1363.00,
            'total_usd' => 18.04,
            'usd_rate_to_ves' => 75.550000,
            'items' => [
                [
                    'sku' => 'PRD-001',
                    'name' => 'Producto de prueba 58/80 mm',
                    'qty' => 1.00,
                    'qty_label' => '1',
                    'unit_price' => 650.00,
                    'unit_price_display' => 650.00,
                    'discount' => 0.00,
                    'total' => 650.00,
                ],
                [
                    'sku' => 'SRV-010',
                    'name' => 'Servicio tecnico con observacion larga para validar saltos',
                    'qty' => 1.00,
                    'qty_label' => '1',
                    'unit_price' => 525.00,
                    'unit_price_display' => 525.00,
                    'discount' => 0.00,
                    'total' => 525.00,
                ],
            ],
            'payments' => [
                [
                    'name' => 'Efectivo Bs',
                    'currency' => 'VES',
                    'amount' => 1400.00,
                    'amount_ves' => 1400.00,
                    'reference' => '',
                    'note' => 'Monto entregado por el cliente',
                    'opens_drawer' => true,
                ],
            ],
            'changes' => [
                [
                    'name' => 'Efectivo Bs',
                    'currency' => 'VES',
                    'amount' => 37.00,
                    'amount_ves' => 37.00,
                    'reference' => '',
                    'note' => 'Cambio entregado',
                    'opens_drawer' => true,
                ],
            ],
            'has_drawer_movement' => true,
        ];
        $machineCodePayload = $this->buildMachineCodePayload($sale, $template);
        $sale['machine_code_type'] = $machineCodePayload['type'];
        $sale['machine_code_value'] = $machineCodePayload['value'];
        $sale['machine_code_label'] = $machineCodePayload['label'];
        $sale['machine_code_data_uri'] = $machineCodePayload['data_uri'];

        return [
            'kind' => 'test',
            'title' => 'Prueba de impresion',
            'company' => $company,
            'template' => $template,
            'printer' => $this->normalizePrinterConfig($resolvedEquipo, $template),
            'meta' => [
                'sale_id' => null,
                'equipo_id' => isset($resolvedEquipo['id']) ? (int) $resolvedEquipo['id'] : null,
                'documento_numero' => $documentNumber,
            ],
            'sale' => $sale,
        ];
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function buildRasterPreviewPayload(array $document): array
    {
        $binary = $this->buildPhpRasterTicketBinary($document, 1, 1);
        if ($binary === null || $binary === '') {
            throw new RuntimeException('No se pudo generar la vista previa raster del ticket.');
        }

        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $prepared = $this->prepareDocumentPngForEscpos($binary, $template);
        if ($prepared === null || $prepared === '') {
            throw new RuntimeException('No se pudo preparar la vista previa raster del ticket.');
        }

        $size = @getimagesizefromstring($prepared);

        return [
            'mime' => 'image/png',
            'data_uri' => 'data:image/png;base64,' . base64_encode($prepared),
            'width_px' => is_array($size) ? (int) ($size[0] ?? 0) : 0,
            'height_px' => is_array($size) ? (int) ($size[1] ?? 0) : 0,
            'paper_width_mm' => max(58, (int) data_get($document, 'template.ancho_mm', 58)),
            'document_kind' => trim((string) ($document['kind'] ?? 'sale')),
        ];
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function buildNativePreviewPayload(array $document): array
    {
        $layout = $this->buildNativeLayoutModel($document, 1, 1);

        return [
            'paper_width_mm' => max(58, (int) data_get($document, 'template.ancho_mm', 58)),
            'document_kind' => trim((string) ($document['kind'] ?? 'sale')),
            'width_mm' => max(58, (int) data_get($document, 'template.ancho_mm', 58)),
            'columns' => (int) ($layout['columns'] ?? 32),
            'font_mode' => trim((string) ($layout['font_mode'] ?? 'mono')),
            'html' => $this->renderNativePreviewHtml($layout),
            'blocks' => $this->serializeNativePreviewBlocks((array) ($layout['blocks'] ?? []), $layout),
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    public function buildCashCloseDocument(array $summary, ?array $equipo = null): array
    {
        $resolvedEquipo = $this->resolveEquipoForDocument($equipo, null);
        $templateCode = $this->resolveCashCloseTemplateCode($resolvedEquipo);
        $template = $this->resolveTemplate($templateCode);
        $company = $this->resolveCompany();
        $sessionId = (int) ($summary['sesion_id'] ?? 0);
        $documentNumber = 'CIE-' . str_pad((string) max(1, $sessionId), 6, '0', STR_PAD_LEFT);
        $openedAt = $this->formatTicketDateTime(trim((string) ($summary['abierta_en'] ?? '')));
        $closedAt = $this->formatTicketDateTime(trim((string) ($summary['cerrada_en'] ?? '')));

        $equipoWithCloseTemplate = $resolvedEquipo;
        $equipoWithCloseTemplate['ticket_plantilla_codigo'] = $templateCode;
        $close = [
            'session_id' => $sessionId,
            'documento_numero' => $documentNumber,
            'branch' => trim((string) ($summary['sucursal_label'] ?? $summary['branch'] ?? '')),
            'equipo' => trim((string) ($summary['equipo_label'] ?? '')),
            'opened_at' => $openedAt !== '' ? $openedAt : trim((string) ($summary['abierta_en'] ?? '')),
            'closed_at' => $closedAt !== '' ? $closedAt : trim((string) ($summary['cerrada_en'] ?? '')),
            'opening_user' => trim((string) ($summary['usuario_apertura_nombre'] ?? '')),
            'closing_user' => trim((string) ($summary['usuario_cierre_nombre'] ?? '')),
            'opening' => is_array($summary['apertura'] ?? null) ? $summary['apertura'] : [],
            'totals' => is_array($summary['totales'] ?? null) ? $summary['totales'] : [],
            'methods' => is_array($summary['totales_por_metodo'] ?? null) ? $summary['totales_por_metodo'] : [],
            'arqueo' => is_array($summary['arqueo'] ?? null) ? $summary['arqueo'] : [],
            'facturas' => is_array($summary['facturas'] ?? null) ? $summary['facturas'] : [],
            'observaciones_apertura' => trim((string) ($summary['observaciones_apertura'] ?? '')),
            'observaciones_cierre' => trim((string) ($summary['observaciones_cierre'] ?? '')),
            'tasa_cierre_usd_ves_label' => trim((string) ($summary['tasa_cierre_usd_ves_label'] ?? '')),
            'has_drawer_movement' => false,
        ];

        return [
            'kind' => 'cash_close',
            'title' => 'Cierre de caja ' . $documentNumber,
            'company' => $company,
            'template' => $template,
            'printer' => $this->normalizePrinterConfig($equipoWithCloseTemplate, $template),
            'meta' => [
                'cash_session_id' => $sessionId,
                'equipo_id' => isset($resolvedEquipo['id']) ? (int) $resolvedEquipo['id'] : null,
                'documento_numero' => $documentNumber,
            ],
            'close' => $close,
        ];
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function dispatchDocument(array $document, ?string $browserUrl = null, bool $force = false): array
    {
        $printer = is_array($document['printer'] ?? null) ? $document['printer'] : [];
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $printSettings = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $autoPrint = $force || (bool) ($printSettings['auto_imprimir'] ?? false);
        $driver = trim((string) ($printer['driver'] ?? ''));
        $copies = max(1, (int) ($printSettings['copias'] ?? 1));
        $clientPrintUrl = $this->normalizeClientPrintUrl($browserUrl);

        $response = [
            'ok' => false,
            'available' => false,
            'attempted' => false,
            'requires_client' => false,
            'mode' => $driver !== '' ? $driver : 'none',
            'copies' => $copies,
            'message' => '',
            'url' => null,
            'sale_id' => isset($document['meta']['sale_id']) ? (int) $document['meta']['sale_id'] : null,
            'documento_numero' => trim((string) ($document['meta']['documento_numero'] ?? '')),
        ];

        if (!($printer['enabled'] ?? false)) {
            $response['message'] = 'La impresion termica esta desactivada para este equipo.';
            if ($autoPrint && $clientPrintUrl !== '') {
                return $this->finalizeDispatchResponse(
                    $this->buildClientPrintResponse($response, $clientPrintUrl, $response['message'])
                );
            }
            return $this->finalizeDispatchResponse($response);
        }

        if (!($printer['is_ready'] ?? false)) {
            $response['message'] = trim((string) ($printer['issues'][0] ?? 'La configuracion de impresora del equipo esta incompleta.'));
            if ($autoPrint && $clientPrintUrl !== '') {
                return $this->finalizeDispatchResponse(
                    $this->buildClientPrintResponse($response, $clientPrintUrl, $response['message'])
                );
            }
            return $this->finalizeDispatchResponse($response);
        }

        $response['available'] = true;
        if (!$autoPrint) {
            $response['message'] = 'La impresora esta lista, pero la autoimpresion esta desactivada en la plantilla.';
            return $this->finalizeDispatchResponse($response);
        }

        if ($driver === 'browser') {
            $response['message'] = 'El navegador ya no es un driver termico valido. Configura el equipo con Cola Windows RAW o ESC/POS por red.';
            if ($clientPrintUrl !== '') {
                return $this->finalizeDispatchResponse(
                    $this->buildClientPrintResponse($response, $clientPrintUrl, $response['message'])
                );
            }
            return $this->finalizeDispatchResponse($response);
        }

        $environmentIssue = $this->resolveDirectPrintEnvironmentIssue($document);
        if ($environmentIssue !== null) {
            $response['message'] = $environmentIssue;
            if ($clientPrintUrl !== '') {
                return $this->finalizeDispatchResponse(
                    $this->buildClientPrintResponse($response, $clientPrintUrl, $response['message'])
                );
            }
            return $this->finalizeDispatchResponse($response);
        }

        try {
            $this->printDirect($document);
            $response['attempted'] = true;
            $response['ok'] = true;
            $response['message'] = $driver === 'escpos_red'
                ? 'Ticket enviado a la impresora de red.'
                : 'Ticket enviado a la cola de impresion del equipo.';

            return $this->finalizeDispatchResponse($response);
        } catch (Throwable $exception) {
            report($exception);
            $response['attempted'] = true;
            $response['message'] = 'No se pudo enviar el ticket a la impresora: '
                . $this->normalizeConsoleText((string) $exception->getMessage());
            if ($clientPrintUrl !== '') {
                return $this->finalizeDispatchResponse(
                    $this->buildClientPrintResponse($response, $clientPrintUrl, $response['message'])
                );
            }

            return $this->finalizeDispatchResponse($response);
        }
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function buildClientPrintResponse(array $response, string $browserUrl, string $reason = ''): array
    {
        $response['ok'] = true;
        $response['available'] = true;
        $response['attempted'] = false;
        $response['requires_client'] = true;
        $response['mode'] = 'browser_client';
        $response['url'] = $browserUrl;
        $response['message'] = $this->buildClientPrintMessage($reason);

        return $response;
    }

    private function normalizeClientPrintUrl(?string $browserUrl): string
    {
        return trim((string) ($browserUrl ?? ''));
    }

    private function buildClientPrintMessage(string $reason = ''): string
    {
        $message = 'Se abrira el ticket en este navegador para imprimirlo localmente. Selecciona la impresora termica del equipo y confirma.';
        $reason = trim($reason);

        return $reason !== ''
            ? $message . ' Motivo: ' . $reason
            : $message;
    }

    private function canRenderPhpRasterDocument(): bool
    {
        return extension_loaded('gd');
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function renderPhpRasterEscposDocument(Printer $printer, array $document): void
    {
        if (!$this->canRenderPhpRasterDocument()) {
            throw new RuntimeException('La extension GD es obligatoria para imprimir tickets termicos sin usar el navegador.');
        }

        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $sale = is_array($document['sale'] ?? null) ? $document['sale'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $printSettings = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $copies = max(1, (int) ($printSettings['copias'] ?? 1));
        $pulseDrawer = (bool) ($printSettings['abrir_gaveta'] ?? false) && (bool) ($sale['has_drawer_movement'] ?? false);

        for ($copyIndex = 1; $copyIndex <= $copies; $copyIndex++) {
            $binary = $this->buildPhpRasterTicketBinary($document, $copyIndex, $copies);
            if ($binary === null || $binary === '') {
                throw new RuntimeException('No se pudo construir el ticket rasterizado directo para la impresora.');
            }

            $printer->initialize();
            if (!$this->printBinaryPngInChunks($printer, $binary, 'ticket-php-raster-')) {
                throw new RuntimeException('No se pudo enviar el ticket rasterizado directo a la impresora.');
            }

            if ((bool) ($printSettings['corte_final'] ?? true)) {
                $printer->cut();
            } else {
                $printer->feed(3);
            }

            if ($pulseDrawer && $copyIndex === $copies) {
                $printer->pulse();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function renderNativeLayoutEscposDocument(Printer $printer, array $document): void
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $sale = is_array($document['sale'] ?? null) ? $document['sale'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $printSettings = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $copies = max(1, (int) ($printSettings['copias'] ?? 1));
        $pulseDrawer = (bool) ($printSettings['abrir_gaveta'] ?? false) && (bool) ($sale['has_drawer_movement'] ?? false);

        for ($copyIndex = 1; $copyIndex <= $copies; $copyIndex++) {
            $layout = $this->buildNativeLayoutModel($document, $copyIndex, $copies);
            $printer->initialize();
            $this->resetEscposBaseTextMode($printer, $template);

            foreach ((array) ($layout['blocks'] ?? []) as $block) {
                if (!is_array($block)) {
                    continue;
                }

                $this->renderEscposLayoutBlock($printer, $block, $layout);
            }

            $printer->feed($this->resolvePostTicketFeedLines($template));
            if ((bool) ($printSettings['corte_final'] ?? true)) {
                $printer->cut();
            } else {
                $printer->feed(2);
            }

            if ($pulseDrawer && $copyIndex === $copies) {
                $printer->pulse();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    private function buildNativeLayoutModel(array $document, int $copyIndex, int $copyCount): array
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $context = $this->buildRasterContext($template);
        $kind = trim((string) ($document['kind'] ?? ''));
        $blocks = $kind === 'cash_close'
            ? $this->buildCashCloseRasterBlocks($document, $copyIndex, $copyCount, $context)
            : $this->buildSaleRasterBlocks($document, $copyIndex, $copyCount, $context);

        return [
            'kind' => $kind !== '' ? $kind : 'sale',
            'template' => $template,
            'context' => $context,
            'columns' => $this->lineWidth($template),
            'font_mode' => $this->resolveEscposFontMode($template) === Printer::MODE_FONT_B ? 'mono' : 'clean',
            'blocks' => $blocks,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $layout
     * @return array<int, array<string, mixed>>
     */
    private function serializeNativePreviewBlocks(array $blocks, array $layout): array
    {
        return array_values(array_filter(array_map(function (array $block) use ($layout): ?array {
            $kind = trim((string) ($block['kind'] ?? ''));
            if ($kind === '') {
                return null;
            }

            if ($kind === 'image') {
                $binary = $block['binary'] ?? null;
                if (!is_string($binary) || $binary === '') {
                    return null;
                }

                return [
                    'kind' => 'image',
                    'align' => trim((string) ($block['align'] ?? 'left')),
                    'margin_top' => (int) ($block['margin_top'] ?? 0),
                    'margin_bottom' => (int) ($block['margin_bottom'] ?? 0),
                    'src' => 'data:image/png;base64,' . base64_encode($binary),
                ];
            }

            if ($kind === 'rows') {
                return [
                    'kind' => 'rows',
                    'rows' => array_map(static function (array $row): array {
                        return [
                            'left' => trim((string) ($row['left'] ?? '')),
                            'right' => trim((string) ($row['right'] ?? '')),
                            'left_bold' => (bool) ($row['left_bold'] ?? false),
                            'right_bold' => (bool) ($row['right_bold'] ?? false),
                            'bold' => (bool) ($row['bold'] ?? false),
                        ];
                    }, array_values(array_filter(is_array($block['rows'] ?? null) ? $block['rows'] : [], 'is_array'))),
                    'variant' => $this->resolveNativeBlockVariant($block, $layout),
                    'margin_top' => (int) ($block['margin_top'] ?? 0),
                    'margin_bottom' => (int) ($block['margin_bottom'] ?? 0),
                ];
            }

            return [
                'kind' => 'text',
                'text' => trim((string) ($block['text'] ?? '')),
                'align' => trim((string) ($block['align'] ?? 'left')),
                'bold' => (bool) ($block['bold'] ?? false),
                'variant' => $this->resolveNativeBlockVariant($block, $layout),
                'margin_top' => (int) ($block['margin_top'] ?? 0),
                'margin_bottom' => (int) ($block['margin_bottom'] ?? 0),
            ];
        }, $blocks)));
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    private function renderNativePreviewHtml(array $layout): string
    {
        $blocks = $this->serializeNativePreviewBlocks((array) ($layout['blocks'] ?? []), $layout);
        $widthMm = max(58, (int) data_get($layout, 'template.ancho_mm', 58));
        $classes = [
            'ticket-native-preview',
            $widthMm <= 58 ? 'is-58mm' : 'is-80mm',
            trim((string) ($layout['font_mode'] ?? 'mono')) === 'clean' ? 'font-clean' : 'font-mono',
        ];

        $html = '<div class="' . e(implode(' ', $classes)) . '" data-columns="' . (int) ($layout['columns'] ?? 32) . '">';
        foreach ($blocks as $block) {
            $kind = trim((string) ($block['kind'] ?? ''));
            $styles = [];
            if ((int) ($block['margin_top'] ?? 0) > 0) {
                $styles[] = 'margin-top:' . (int) ($block['margin_top']) . 'px';
            }
            if ((int) ($block['margin_bottom'] ?? 0) > 0) {
                $styles[] = 'margin-bottom:' . (int) ($block['margin_bottom']) . 'px';
            }
            $styleAttr = $styles !== [] ? ' style="' . e(implode(';', $styles)) . '"' : '';

            if ($kind === 'image') {
                $html .= '<div class="ticket-native-preview-block is-image align-' . e((string) ($block['align'] ?? 'left')) . '"' . $styleAttr . '>'
                    . '<img src="' . e((string) ($block['src'] ?? '')) . '" alt="Bloque del ticket"></div>';
                continue;
            }

            if ($kind === 'rows') {
                $html .= '<div class="ticket-native-preview-block is-rows variant-' . e((string) ($block['variant'] ?? 'body')) . '"' . $styleAttr . '>';
                foreach ((array) ($block['rows'] ?? []) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }

                    $html .= '<div class="ticket-native-preview-row">'
                        . '<span class="ticket-native-preview-left' . (!empty($row['left_bold']) ? ' is-bold' : '') . '">' . e((string) ($row['left'] ?? '')) . '</span>'
                        . '<span class="ticket-native-preview-right' . (!empty($row['right_bold']) ? ' is-bold' : '') . '">' . e((string) ($row['right'] ?? '')) . '</span>'
                        . '</div>';
                }
                $html .= '</div>';
                continue;
            }

            $html .= '<div class="ticket-native-preview-block is-text align-' . e((string) ($block['align'] ?? 'left')) . ' variant-' . e((string) ($block['variant'] ?? 'body')) . (!empty($block['bold']) ? ' is-bold' : '') . '"' . $styleAttr . '>'
                . nl2br(e((string) ($block['text'] ?? '')))
                . '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function renderEscposLayoutBlock(Printer $printer, array $block, array $layout): void
    {
        $this->applyEscposBlockMargin($printer, (int) ($block['margin_top'] ?? 0), $layout);

        $kind = trim((string) ($block['kind'] ?? ''));
        if ($kind === 'image') {
            $this->renderEscposImageBlock($printer, $block, $layout);
        } elseif ($kind === 'rows') {
            $this->renderEscposRowsBlock($printer, $block, $layout);
        } elseif ($kind === 'text') {
            $this->renderEscposTextBlock($printer, $block, $layout);
        } elseif ($kind === 'space') {
            $this->applyEscposBlockMargin($printer, (int) ($block['height'] ?? 0), $layout);
        }

        $this->applyEscposBlockMargin($printer, (int) ($block['margin_bottom'] ?? 0), $layout);
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    private function applyEscposBlockMargin(Printer $printer, int $marginPx, array $layout): void
    {
        if ($marginPx <= 0) {
            return;
        }

        $baseline = max(10, (int) round((float) data_get($layout, 'context.base_size', 12)));
        $feeds = max(0, (int) round($marginPx / max(10, $baseline)));
        if ($feeds > 0) {
            $printer->feed($feeds);
        }
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function renderEscposImageBlock(Printer $printer, array $block, array $layout): void
    {
        $binary = $block['binary'] ?? null;
        if (!is_string($binary) || $binary === '') {
            return;
        }

        $printer->setJustification($this->resolvePrinterJustification(trim((string) ($block['align'] ?? 'left'))));
        $this->printBinaryPng($printer, $binary, 'ticket-native-block-');
        $this->resetEscposBaseTextMode($printer, is_array($layout['template'] ?? null) ? $layout['template'] : []);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function renderEscposTextBlock(Printer $printer, array $block, array $layout): void
    {
        $text = trim((string) ($block['text'] ?? ''));
        if ($text === '') {
            return;
        }

        $template = is_array($layout['template'] ?? null) ? $layout['template'] : [];
        $width = (int) ($layout['columns'] ?? $this->lineWidth($template));
        $this->applyEscposBlockTextStyle($printer, $block, $layout);

        foreach ($this->wrapText($text, $width) as $line) {
            $printer->text($line . "\n");
        }

        $this->resetEscposBaseTextMode($printer, $template);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function renderEscposRowsBlock(Printer $printer, array $block, array $layout): void
    {
        $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
        if ($rows === []) {
            return;
        }

        $gap = max(0, (int) ($block['row_gap'] ?? 0));
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $this->applyEscposBlockTextStyle($printer, $row, $layout);
            $this->renderWrappedEscposRow($printer, $row, $layout);

            if ($gap > 0 && $index < count($rows) - 1) {
                $this->applyEscposBlockMargin($printer, $gap, $layout);
            }
        }

        $template = is_array($layout['template'] ?? null) ? $layout['template'] : [];
        $this->resetEscposBaseTextMode($printer, $template);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $layout
     */
    private function renderWrappedEscposRow(Printer $printer, array $row, array $layout): void
    {
        $template = is_array($layout['template'] ?? null) ? $layout['template'] : [];
        $width = (int) ($layout['columns'] ?? $this->lineWidth($template));
        $left = trim((string) ($row['left'] ?? ''));
        $right = trim((string) ($row['right'] ?? ''));

        if ($right === '') {
            foreach ($this->wrapText($left, $width) as $line) {
                $printer->text($line . "\n");
            }

            return;
        }

        $rightWidth = min(max(8, mb_strlen($right)), (int) floor($width * 0.45));
        $leftWidth = max(4, $width - $rightWidth - 1);
        $leftLines = $this->wrapText($left, $leftWidth);
        $firstLine = array_shift($leftLines) ?? '';

        $printer->text(str_pad($firstLine, $leftWidth) . ' ' . str_pad($right, $rightWidth, ' ', STR_PAD_LEFT) . "\n");

        foreach ($leftLines as $line) {
            $printer->text($line . "\n");
        }
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function applyEscposBlockTextStyle(Printer $printer, array $block, array $layout): void
    {
        $template = is_array($layout['template'] ?? null) ? $layout['template'] : [];
        $printer->setJustification($this->resolvePrinterJustification(trim((string) ($block['align'] ?? 'left'))));
        $this->resetEscposBaseTextMode($printer, $template);

        $variant = $this->resolveNativeBlockVariant($block, $layout);
        $bold = (bool) ($block['bold'] ?? $block['left_bold'] ?? false) || (bool) ($block['right_bold'] ?? false);

        $printer->setEmphasis($bold || $variant === 'title');
        $printer->setTextSize(1, $this->resolveEscposHeightMultiplier($template, $variant));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveEscposHeightMultiplier(array $template, string $variant): int
    {
        $base = (int) data_get($template, 'configuracion.formato.tamano_base', 11);
        $title = (int) data_get($template, 'configuracion.formato.tamano_titulo', 15);

        if ($variant === 'title') {
            return $title >= 17 ? 2 : 1;
        }

        if ($variant === 'small') {
            return 1;
        }

        return $base >= 13 ? 2 : 1;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function resolveNativeBlockVariant(array $block, array $layout): string
    {
        $fontSize = max(0, (int) ($block['font_size'] ?? $block['row_font_size'] ?? 0));
        $titleSize = max(0, (int) data_get($layout, 'context.title_size', 16));
        $smallSize = max(0, (int) data_get($layout, 'context.small_size', 10));

        if ($fontSize >= max(1, $titleSize - 1)) {
            return 'title';
        }

        if ($fontSize > 0 && $fontSize <= $smallSize) {
            return 'small';
        }

        return 'body';
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function buildPhpRasterTicketBinary(array $document, int $copyIndex, int $copyCount): ?string
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $context = $this->buildRasterContext($template);
        $kind = trim((string) ($document['kind'] ?? ''));
        $blocks = $kind === 'cash_close'
            ? $this->buildCashCloseRasterBlocks($document, $copyIndex, $copyCount, $context)
            : $this->buildSaleRasterBlocks($document, $copyIndex, $copyCount, $context);

        if ($blocks === []) {
            return null;
        }

        $topPadding = 12;
        $bottomPadding = 12;
        $height = $topPadding + $bottomPadding;
        foreach ($blocks as $block) {
            $height += (int) ($block['margin_top'] ?? 0);
            $height += $this->measureRasterBlockHeight($block, $context);
            $height += (int) ($block['margin_bottom'] ?? 0);
        }
        $height = max(64, $height);

        $image = imagecreate($context['canvas_width'], $height);
        if ($image === false) {
            return null;
        }

        try {
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefill($image, 0, 0, $white);

            $cursorY = $topPadding;
            foreach ($blocks as $block) {
                $cursorY += (int) ($block['margin_top'] ?? 0);
                $cursorY += $this->drawRasterBlock($image, $block, $cursorY, $context, $black);
                $cursorY += (int) ($block['margin_bottom'] ?? 0);
            }

            ob_start();
            imagepng($image, null, 9);
            $png = ob_get_clean();

            return is_string($png) && $png !== '' ? $png : null;
        } finally {
            if (is_object($image) || is_resource($image)) {
                imagedestroy($image);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    private function buildRasterContext(array $template): array
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $style = is_array($config['formato'] ?? null) ? $config['formato'] : [];
        $paperScale = $this->resolveRasterPaperScale($template);
        $baseSize = max(11, (int) round(max(8, min(18, (int) ($style['tamano_base'] ?? 11))) * $paperScale));
        $titleSize = max(
            $baseSize + 2,
            (int) round(max((int) ($style['tamano_base'] ?? 11) + 1, min(24, (int) ($style['tamano_titulo'] ?? 15))) * $paperScale)
        );
        $smallSize = max(10, $baseSize - max(1, (int) round(1 * $paperScale)));
        $canvasWidth = $this->resolveLogoCanvasWidth($template);
        $paddingX = max(18, (int) round(($canvasWidth <= 384 ? 14 : 18) * $paperScale));
        $lineHeightFactor = max(1.0, min(1.8, (float) ($style['altura_linea'] ?? 1.28)));
        $density = trim((string) ($style['densidad'] ?? 'normal'));
        $densitySpacing = match ($density) {
            'compacta' => -1,
            'amplia' => 2,
            default => 0,
        };

        return [
            'canvas_width' => $canvasWidth,
            'padding_x' => $paddingX,
            'content_width' => $canvasWidth - ($paddingX * 2),
            'base_size' => $baseSize,
            'title_size' => $titleSize,
            'small_size' => $smallSize,
            'line_height_factor' => $lineHeightFactor,
            'line_height_extra' => $densitySpacing + max(1, (int) round($paperScale)),
            'paper_scale' => $paperScale,
            'font_regular' => $this->resolveRasterFontPath($template, false),
            'font_bold' => $this->resolveRasterFontPath($template, true) ?: $this->resolveRasterFontPath($template, false),
        ];
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    private function buildSaleRasterBlocks(array $document, int $copyIndex, int $copyCount, array $context): array
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $company = is_array($document['company'] ?? null) ? $document['company'] : [];
        $sale = is_array($document['sale'] ?? null) ? $document['sale'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $print = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $head = is_array($config['encabezado'] ?? null) ? $config['encabezado'] : [];
        $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];
        $alignment = $this->resolveLogoAlignment($template);
        $currency = trim((string) ($sale['currency'] ?? 'VES'));
        $blocks = [];

        if ((bool) ($head['mostrar_logo'] ?? false)) {
            $logoBinary = $this->buildRasterLogoBinary($company, $template);
            if ($logoBinary !== null) {
                $blocks[] = [
                    'kind' => 'image',
                    'binary' => $logoBinary,
                    'align' => $alignment,
                    'margin_bottom' => 8,
                ];
            }
        }

        foreach ($this->buildHeaderLines($company, $template) as $line) {
            $blocks[] = [
                'kind' => 'text',
                'text' => trim((string) ($line['value'] ?? '')),
                'align' => $alignment,
                'font_size' => ($line['type'] ?? 'text') === 'title' ? $context['title_size'] : $context['base_size'],
                'bold' => ($line['type'] ?? 'text') === 'title',
                'margin_bottom' => 2,
            ];
        }

        $headerMeta = array_values(array_filter([
            (bool) ($head['mostrar_sucursal'] ?? true) ? trim((string) ($sale['branch'] ?? '')) : '',
            (bool) ($head['mostrar_fecha_hora'] ?? true) ? trim((string) ($sale['fecha_label'] ?? '')) : '',
            (bool) ($head['mostrar_numero_documento'] ?? true) ? trim((string) ($sale['documento_numero'] ?? '')) : '',
        ]));
        if ($headerMeta !== []) {
            $blocks[] = [
                'kind' => 'text',
                'text' => implode(' | ', $headerMeta),
                'align' => $alignment,
                'font_size' => $context['small_size'],
                'bold' => true,
                'margin_bottom' => 4,
            ];
        }

        $blocks[] = $this->makeRasterSeparatorBlock($template);

        $hasIdentityBlock = false;
        if ((bool) ($detail['mostrar_cliente'] ?? false)) {
            $blocks[] = [
                'kind' => 'text',
                'text' => 'Cliente: ' . trim((string) ($sale['customer'] ?? 'Cliente no disponible')),
                'align' => 'left',
                'font_size' => $context['base_size'],
            ];
            $hasIdentityBlock = true;
        }
        if ((bool) ($detail['mostrar_cajero'] ?? false)) {
            $blocks[] = [
                'kind' => 'text',
                'text' => 'Cajero: ' . trim((string) ($sale['cashier'] ?? 'Sistema')),
                'align' => 'left',
                'font_size' => $context['base_size'],
            ];
            $hasIdentityBlock = true;
        }
        if ($hasIdentityBlock) {
            $blocks[] = ['kind' => 'space', 'height' => 6];
        }

        $blocks[] = [
            'kind' => 'text',
            'text' => 'DETALLE',
            'align' => 'left',
            'font_size' => $context['base_size'],
            'bold' => true,
            'margin_bottom' => 4,
        ];

        $items = is_array($sale['items'] ?? null) ? $sale['items'] : [];
        foreach ($items as $index => $item) {
            $blocks[] = [
                'kind' => 'rows',
                'rows' => [[
                    'left' => trim((string) ($item['name'] ?? 'Item')),
                    'right' => $this->formatCompactAmount((float) ($item['total'] ?? 0), $currency),
                    'left_bold' => true,
                    'right_bold' => true,
                    'font_size' => $context['base_size'],
                ]],
                'margin_bottom' => 2,
            ];

            $meta = [];
            if ((bool) ($detail['mostrar_sku'] ?? false) && trim((string) ($item['sku'] ?? '')) !== '') {
                $meta[] = trim((string) ($item['sku'] ?? ''));
            }
            if ((bool) ($detail['mostrar_precio_unitario'] ?? false)) {
                $meta[] = trim((string) ($item['qty_label'] ?? '1')) . ' x ' . $this->formatCompactAmount(
                    (float) ($item['unit_price_display'] ?? $item['unit_price'] ?? 0),
                    $currency
                );
            } else {
                $meta[] = 'Cant. ' . trim((string) ($item['qty_label'] ?? '1'));
            }
            if ((bool) ($detail['mostrar_descuentos'] ?? false) && abs((float) ($item['discount'] ?? 0)) > 0.009) {
                $meta[] = 'Desc. ' . $this->formatCompactAmount((float) ($item['discount'] ?? 0), $currency);
            }

            if ($meta !== []) {
                $blocks[] = [
                    'kind' => 'text',
                    'text' => implode(' | ', $meta),
                    'align' => 'left',
                    'font_size' => $context['small_size'],
                    'margin_bottom' => 2,
                ];
            }

            if ($index < count($items) - 1) {
                $blocks[] = $this->makeRasterSeparatorBlock($template);
            }
        }

        $blocks[] = $this->makeRasterSeparatorBlock($template);

        $totalRows = [];
        if ((bool) ($detail['mostrar_impuestos'] ?? false)) {
            $totalRows[] = ['left' => 'Subtotal', 'right' => $this->formatCompactAmount((float) ($sale['subtotal'] ?? 0), $currency)];
            $totalRows[] = ['left' => 'IVA', 'right' => $this->formatCompactAmount((float) ($sale['iva'] ?? 0), $currency)];
        }
        if ((bool) ($detail['mostrar_igtf'] ?? false) && abs((float) ($sale['igtf'] ?? 0)) > 0.009) {
            $totalRows[] = ['left' => 'IGTF', 'right' => $this->formatCompactAmount((float) ($sale['igtf'] ?? 0), $currency)];
        }
        $totalRows[] = [
            'left' => 'TOTAL',
            'right' => $this->formatCompactAmount((float) ($sale['total'] ?? 0), $currency),
            'left_bold' => true,
            'right_bold' => true,
            'font_size' => $context['title_size'],
        ];
        if ((bool) ($detail['mostrar_totales_alternos'] ?? false)) {
            $totalRows[] = ['left' => 'Total VES', 'right' => $this->formatCompactAmount((float) ($sale['total_ves'] ?? 0), 'VES')];
            if (($sale['total_usd'] ?? null) !== null) {
                $totalRows[] = ['left' => 'Total USD', 'right' => $this->formatCompactAmount((float) $sale['total_usd'], 'USD')];
            }
            if (($sale['usd_rate_to_ves'] ?? null) !== null) {
                $totalRows[] = ['left' => 'Tasa USD/VES', 'right' => number_format((float) $sale['usd_rate_to_ves'], 2, ',', '.')];
            }
        }
        $blocks[] = ['kind' => 'rows', 'rows' => $totalRows, 'margin_bottom' => 4];

        $credit = is_array($sale['credit'] ?? null) ? $sale['credit'] : [];
        if ($credit !== []) {
            $blocks[] = ['kind' => 'text', 'text' => 'CONDICION DE CREDITO', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 3];
            $blocks[] = [
                'kind' => 'rows',
                'rows' => [
                    ['left' => 'Total credito', 'right' => $this->formatCompactAmount((float) ($credit['total_usd'] ?? 0), 'USD')],
                    ['left' => 'Abono inicial', 'right' => $this->formatCompactAmount((float) ($credit['abono_inicial_usd'] ?? 0), 'USD')],
                    ['left' => 'Saldo pendiente', 'right' => $this->formatCompactAmount((float) ($credit['saldo_usd'] ?? 0), 'USD'), 'left_bold' => true, 'right_bold' => true],
                    ['left' => 'Estado', 'right' => trim((string) ($credit['estado_label'] ?? 'Vigente'))],
                ],
                'margin_bottom' => 4,
            ];
        }

        $payments = is_array($sale['payments'] ?? null) ? $sale['payments'] : [];
        if ((bool) ($detail['mostrar_formas_pago'] ?? false) && $payments !== []) {
            $blocks[] = ['kind' => 'text', 'text' => 'FORMAS DE PAGO', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
            foreach ($payments as $movement) {
                $blocks[] = [
                    'kind' => 'rows',
                    'rows' => [[
                        'left' => trim((string) ($movement['name'] ?? 'Metodo')),
                        'right' => $this->formatCompactAmount((float) ($movement['amount'] ?? 0), trim((string) ($movement['currency'] ?? 'VES'))),
                        'right_bold' => true,
                        'font_size' => $context['base_size'],
                    ]],
                    'margin_bottom' => 2,
                ];
                if (trim((string) ($movement['note'] ?? '')) !== '') {
                    $blocks[] = ['kind' => 'text', 'text' => trim((string) ($movement['note'] ?? '')), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 2];
                }
            }
        }

        $changes = is_array($sale['changes'] ?? null) ? $sale['changes'] : [];
        if ((bool) ($detail['mostrar_cambio'] ?? false) && $changes !== []) {
            $blocks[] = ['kind' => 'text', 'text' => 'CAMBIO', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_top' => 4, 'margin_bottom' => 4];
            foreach ($changes as $movement) {
                $blocks[] = [
                    'kind' => 'rows',
                    'rows' => [[
                        'left' => trim((string) ($movement['name'] ?? 'Metodo')),
                        'right' => $this->formatCompactAmount((float) ($movement['amount'] ?? 0), trim((string) ($movement['currency'] ?? 'VES'))),
                        'right_bold' => true,
                        'font_size' => $context['base_size'],
                    ]],
                    'margin_bottom' => 2,
                ];
                if (trim((string) ($movement['note'] ?? '')) !== '') {
                    $blocks[] = ['kind' => 'text', 'text' => trim((string) ($movement['note'] ?? '')), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 2];
                }
            }
        }

        $blocks[] = $this->makeRasterSeparatorBlock($template);

        if ((bool) ($foot['mostrar_gracias'] ?? false)) {
            $blocks[] = ['kind' => 'text', 'text' => trim((string) ($foot['mensaje_gracias'] ?? 'Gracias por su compra')), 'align' => 'center', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
        }
        if (trim((string) ($foot['nota_legal'] ?? '')) !== '') {
            $blocks[] = ['kind' => 'text', 'text' => trim((string) ($foot['nota_legal'] ?? '')), 'align' => 'center', 'font_size' => $context['small_size'], 'margin_bottom' => 4];
        }

        if ($this->shouldPrintMachineCode($template)) {
            $codeType = trim((string) ($sale['machine_code_type'] ?? $this->resolveMachineCodeType($template)));
            $codeValue = trim((string) ($sale['machine_code_value'] ?? ''));
            $codeLabel = trim((string) ($sale['machine_code_label'] ?? ''));
            if ($codeValue !== '') {
                $machineCodeBinary = $this->buildMachineCodeBlockPngBinary($codeType, $codeValue, $codeLabel, $template);
                if ($machineCodeBinary !== null) {
                    $blocks[] = ['kind' => 'image', 'binary' => $machineCodeBinary, 'align' => 'center', 'margin_bottom' => 4];
                }
            }
        }

        if ((bool) ($foot['mostrar_etiqueta_copia'] ?? false) && $copyCount > 1) {
            $blocks[] = ['kind' => 'text', 'text' => trim((string) ($print['etiqueta_copia'] ?? 'COPIA')) . ' ' . $copyIndex . '/' . $copyCount, 'align' => 'center', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
        }
        if ((bool) ($foot['mostrar_linea_corte'] ?? false) || (bool) ($print['corte_final'] ?? false)) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
        }

        return $blocks;
    }

    /**
     * @param  array<string, mixed>  $company
     * @param  array<string, mixed>  $template
     */
    private function buildRasterLogoBinary(array $company, array $template): ?string
    {
        $sourcePath = $this->resolveCompanyLogoSourcePath($company);
        if ($sourcePath === null || !is_file($sourcePath)) {
            return null;
        }

        $preparedPath = $this->prepareLogoForEscpos(
            $sourcePath,
            $this->resolveLogoMaxWidth($template),
            $this->resolveLogoCanvasWidth($template),
            $this->resolveLogoAlignment($template)
        );
        if ($preparedPath === null || !is_file($preparedPath)) {
            return null;
        }

        try {
            $contents = @file_get_contents($preparedPath);
            return is_string($contents) && $contents !== '' ? $contents : null;
        } finally {
            @unlink($preparedPath);
            if ($sourcePath !== null && str_contains($sourcePath, storage_path('app'))) {
                @unlink($sourcePath);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    private function makeRasterSeparatorBlock(array $template): array
    {
        $style = trim((string) data_get($template, 'configuracion.formato.estilo_separador', 'guiones'));
        if ($style === 'espacio') {
            return ['kind' => 'space', 'height' => 6, 'margin_top' => 2, 'margin_bottom' => 2];
        }

        $baseSize = (int) data_get($template, 'configuracion.formato.tamano_base', 11);

        return [
            'kind' => 'text',
            'text' => $this->buildSeparator($style, $template),
            'align' => 'left',
            'font_size' => max(8, min(18, $baseSize)),
            'margin_top' => 3,
            'margin_bottom' => 3,
        ];
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    private function buildCashCloseRasterBlocks(array $document, int $copyIndex, int $copyCount, array $context): array
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $company = is_array($document['company'] ?? null) ? $document['company'] : [];
        $close = is_array($document['close'] ?? null) ? $document['close'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $print = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $head = is_array($config['encabezado'] ?? null) ? $config['encabezado'] : [];
        $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];
        $alignment = $this->resolveLogoAlignment($template);
        $blocks = [];

        if ((bool) ($head['mostrar_logo'] ?? false)) {
            $logoBinary = $this->buildRasterLogoBinary($company, $template);
            if ($logoBinary !== null) {
                $blocks[] = ['kind' => 'image', 'binary' => $logoBinary, 'align' => $alignment, 'margin_bottom' => 8];
            }
        }

        foreach ($this->buildHeaderLines($company, $template) as $line) {
            $blocks[] = [
                'kind' => 'text',
                'text' => trim((string) ($line['value'] ?? '')),
                'align' => $alignment,
                'font_size' => ($line['type'] ?? 'text') === 'title' ? $context['title_size'] : $context['base_size'],
                'bold' => ($line['type'] ?? 'text') === 'title',
                'margin_bottom' => 2,
            ];
        }

        $headerMeta = array_values(array_filter([
            (bool) ($head['mostrar_sucursal'] ?? true) ? trim((string) ($close['branch'] ?? '')) : '',
            (bool) ($head['mostrar_fecha_hora'] ?? true) ? trim((string) ($close['closed_at'] ?? '')) : '',
            (bool) ($head['mostrar_numero_documento'] ?? true) ? trim((string) ($close['documento_numero'] ?? '')) : '',
        ]));
        if ($headerMeta !== []) {
            $blocks[] = ['kind' => 'text', 'text' => implode(' | ', $headerMeta), 'align' => $alignment, 'font_size' => $context['small_size'], 'bold' => true, 'margin_bottom' => 4];
        }

        $blocks[] = $this->makeRasterSeparatorBlock($template);

        $sessionLines = [];
        if ((bool) ($detail['mostrar_usuario_apertura'] ?? false)) {
            $sessionLines[] = 'Usr apertura: ' . ($this->nonEmptyText($close['opening_user'] ?? null) ?? 'N/D');
        }
        if ((bool) ($detail['mostrar_usuario_cierre'] ?? false)) {
            $sessionLines[] = 'Usr cierre: ' . ($this->nonEmptyText($close['closing_user'] ?? null) ?? 'N/D');
        }
        $sessionLines[] = 'Apertura: ' . ($this->nonEmptyText($close['opened_at'] ?? null) ?? 'N/D');
        $sessionLines[] = 'Cierre: ' . ($this->nonEmptyText($close['closed_at'] ?? null) ?? 'N/D');
        if ($sessionLines !== []) {
            $lastIndex = count($sessionLines) - 1;
            foreach ($sessionLines as $index => $line) {
                $blocks[] = [
                    'kind' => 'text',
                    'text' => $line,
                    'align' => 'left',
                    'font_size' => $context['base_size'],
                    'margin_bottom' => $index === $lastIndex ? 4 : 2,
                ];
            }
        }
        if (trim((string) ($close['equipo'] ?? '')) !== '') {
            $blocks[] = ['kind' => 'text', 'text' => 'Equipo: ' . trim((string) ($close['equipo'] ?? '')), 'align' => 'left', 'font_size' => $context['base_size'], 'margin_bottom' => 4];
        }

        $opening = is_array($close['opening'] ?? null) ? $close['opening'] : [];
        if ((bool) ($detail['mostrar_apertura'] ?? false) && !empty($opening['detalles'])) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
            $blocks[] = ['kind' => 'text', 'text' => 'MONTOS DE APERTURA', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
            $rows = [];
            foreach ((array) ($opening['detalles'] ?? []) as $row) {
                $rows[] = ['left' => trim((string) ($row['nombre'] ?? 'Metodo')), 'right' => $this->formatCompactAmount((float) ($row['monto'] ?? 0), trim((string) ($row['moneda'] ?? 'VES'))), 'right_bold' => true];
            }
            if ($rows !== []) {
                $blocks[] = ['kind' => 'rows', 'rows' => $rows, 'margin_bottom' => 4];
            }
        }

        $totals = is_array($close['totals'] ?? null) ? $close['totals'] : [];
        if ((bool) ($detail['mostrar_totales_operacion'] ?? false)) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
            $blocks[] = ['kind' => 'text', 'text' => 'RESUMEN DE OPERACION', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
            $rows = [
                ['left' => 'Facturas emitidas', 'right' => (string) ((int) ($totals['facturas_emitidas'] ?? 0))],
                ['left' => 'Cobros VES', 'right' => $this->formatCompactAmount((float) ($totals['cobros_total_ves'] ?? 0), 'VES')],
                ['left' => 'Cambio VES', 'right' => $this->formatCompactAmount((float) ($totals['cambios_total_ves'] ?? 0), 'VES')],
                ['left' => 'Neto operacion', 'right' => $this->formatCompactAmount((float) ($totals['neto_operacion_ves'] ?? 0), 'VES'), 'left_bold' => true, 'right_bold' => true],
                ['left' => 'Teorico arqueo', 'right' => $this->formatCompactAmount((float) ($totals['teorico_arqueo_total_ves'] ?? 0), 'VES')],
                ['left' => 'Declarado', 'right' => $this->formatCompactAmount((float) ($totals['declarado_total_ves'] ?? 0), 'VES')],
            ];
            if ((bool) ($detail['mostrar_diferencia'] ?? false)) {
                $rows[] = ['left' => 'Diferencia total', 'right' => $this->formatSignedCompactAmount((float) ($totals['diferencia_total_ves'] ?? 0), 'VES'), 'left_bold' => true, 'right_bold' => true];
            }
            $blocks[] = ['kind' => 'rows', 'rows' => $rows, 'margin_bottom' => 4];

            $creditIssuedCount = (int) ($totals['creditos_emitidos_count'] ?? 0);
            $creditInstallmentsCount = (int) ($totals['abonos_credito_count'] ?? 0);
            $creditIssuedUsd = (float) ($totals['creditos_emitidos_total_usd'] ?? 0);
            $creditIssuedVes = (float) ($totals['creditos_emitidos_total_ves'] ?? 0);
            $creditInstallmentsUsd = (float) ($totals['abonos_credito_total_usd'] ?? 0);
            $creditInstallmentsVes = (float) ($totals['abonos_credito_total_ves'] ?? 0);
            $creditGeneratedSaldoUsd = (float) ($totals['saldo_credito_generado_usd'] ?? 0);
            $creditPendingSaldoUsd = (float) ($totals['saldo_credito_pendiente_usd'] ?? 0);
            $hasCreditMetrics = $creditIssuedCount > 0
                || $creditInstallmentsCount > 0
                || abs($creditIssuedUsd) > 0.009
                || abs($creditIssuedVes) > 0.009
                || abs($creditInstallmentsUsd) > 0.009
                || abs($creditInstallmentsVes) > 0.009
                || abs($creditGeneratedSaldoUsd) > 0.009
                || abs($creditPendingSaldoUsd) > 0.009;
            if ($hasCreditMetrics) {
                $blocks[] = ['kind' => 'text', 'text' => 'CREDITO', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
                $blocks[] = [
                    'kind' => 'rows',
                    'rows' => [
                        ['left' => 'Creditos emitidos', 'right' => (string) $creditIssuedCount],
                        ['left' => 'Emitidos USD', 'right' => $this->formatCompactAmount($creditIssuedUsd, 'USD')],
                        ['left' => 'Emitidos VES', 'right' => $this->formatCompactAmount($creditIssuedVes, 'VES')],
                        ['left' => 'Abonos credito', 'right' => (string) $creditInstallmentsCount],
                        ['left' => 'Abonos USD', 'right' => $this->formatCompactAmount($creditInstallmentsUsd, 'USD')],
                        ['left' => 'Abonos VES', 'right' => $this->formatCompactAmount($creditInstallmentsVes, 'VES')],
                        ['left' => 'Saldo generado', 'right' => $this->formatCompactAmount($creditGeneratedSaldoUsd, 'USD')],
                        ['left' => 'Saldo pendiente', 'right' => $this->formatCompactAmount($creditPendingSaldoUsd, 'USD'), 'left_bold' => true, 'right_bold' => true],
                    ],
                    'margin_bottom' => 4,
                ];
            }
        }

        $methods = is_array($close['methods'] ?? null) ? $close['methods'] : [];
        if ((bool) ($detail['mostrar_totales_por_metodo'] ?? false) && $methods !== []) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
            $blocks[] = ['kind' => 'text', 'text' => 'TOTALES POR MEDIO', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
            foreach ($methods as $row) {
                $currency = trim((string) ($row['moneda'] ?? 'VES'));
                $netAmount = array_key_exists('neto', (array) $row) ? (float) ($row['neto'] ?? 0) : (float) ($row['neto_ves'] ?? 0);
                $paymentsAmount = array_key_exists('cobros', (array) $row) ? (float) ($row['cobros'] ?? 0) : (float) ($row['cobros_ves'] ?? 0);
                $changesAmount = array_key_exists('cambios', (array) $row) ? (float) ($row['cambios'] ?? 0) : (float) ($row['cambios_ves'] ?? 0);
                $blocks[] = ['kind' => 'rows', 'rows' => [[
                    'left' => trim((string) ($row['label'] ?? $row['nombre'] ?? 'Medio')),
                    'right' => $this->formatCompactAmount($netAmount, $currency),
                    'right_bold' => true,
                ]], 'margin_bottom' => 2];
                $paymentsSaleAmount = array_key_exists('cobros_ventas', (array) $row)
                    ? (float) ($row['cobros_ventas'] ?? 0)
                    : $paymentsAmount;
                $paymentsCreditAmount = array_key_exists('cobros_credito', (array) $row)
                    ? (float) ($row['cobros_credito'] ?? 0)
                    : 0.0;
                $blocks[] = [
                    'kind' => 'text',
                    'text' => 'Venta ' . $this->formatCompactAmount($paymentsSaleAmount, $currency)
                        . ' | Credito ' . $this->formatCompactAmount($paymentsCreditAmount, $currency)
                        . ' | Cambio ' . $this->formatCompactAmount($changesAmount, $currency),
                    'align' => 'left',
                    'font_size' => $context['small_size'],
                    'margin_bottom' => 3,
                ];
            }
        }

        $arqueo = is_array($close['arqueo'] ?? null) ? $close['arqueo'] : [];
        if ((bool) ($detail['mostrar_arqueo'] ?? false) && $arqueo !== []) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
            $blocks[] = ['kind' => 'text', 'text' => 'ARQUEO', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
            foreach ($arqueo as $row) {
                $blocks[] = ['kind' => 'rows', 'rows' => [[
                    'left' => trim((string) ($row['nombre'] ?? 'Saldo')),
                    'right' => $this->formatCompactAmount((float) ($row['monto_cierre_declarado'] ?? $row['monto_cierre_declarado_default'] ?? 0), trim((string) ($row['moneda'] ?? 'VES'))),
                    'right_bold' => true,
                ]], 'margin_bottom' => 2];
                $blocks[] = ['kind' => 'text', 'text' => 'Teorico ' . $this->formatCompactAmount((float) ($row['monto_teorico'] ?? 0), trim((string) ($row['moneda'] ?? 'VES'))) . ' | Dif. ' . $this->formatSignedCompactAmount((float) ($row['diferencia_ves'] ?? 0), 'VES'), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 3];
            }
        }

        $facturas = is_array($close['facturas'] ?? null) ? $close['facturas'] : [];
        if ((bool) ($detail['mostrar_facturas'] ?? false) && $facturas !== []) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
            $blocks[] = ['kind' => 'text', 'text' => 'FACTURAS', 'align' => 'left', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
            foreach ($facturas as $row) {
                $blocks[] = ['kind' => 'rows', 'rows' => [[
                    'left' => trim((string) ($row['documento_numero'] ?? ('#' . ($row['id'] ?? '')))),
                    'right' => $this->formatCompactAmount((float) ($row['total_ves'] ?? 0), 'VES'),
                    'right_bold' => true,
                ]], 'margin_bottom' => 2];
                if (trim((string) ($row['cliente'] ?? '')) !== '') {
                    $blocks[] = ['kind' => 'text', 'text' => trim((string) ($row['cliente'] ?? '')), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 3];
                }
                if (trim((string) ($row['condicion_cobro_label'] ?? '')) !== '') {
                    $blocks[] = ['kind' => 'text', 'text' => 'Condicion: ' . trim((string) ($row['condicion_cobro_label'] ?? '')), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 3];
                }
            }
        }

        $blocks[] = $this->makeRasterSeparatorBlock($template);

        if ((bool) ($foot['mostrar_gracias'] ?? false) && trim((string) ($foot['mensaje_gracias'] ?? '')) !== '') {
            $blocks[] = ['kind' => 'text', 'text' => trim((string) ($foot['mensaje_gracias'] ?? '')), 'align' => 'center', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
        }
        if ((bool) ($detail['mostrar_observaciones'] ?? false) && trim((string) ($close['observaciones_apertura'] ?? '')) !== '') {
            $blocks[] = ['kind' => 'text', 'text' => 'Apertura: ' . trim((string) ($close['observaciones_apertura'] ?? '')), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 3];
        }
        if ((bool) ($detail['mostrar_observaciones'] ?? false) && trim((string) ($close['observaciones_cierre'] ?? '')) !== '') {
            $blocks[] = ['kind' => 'text', 'text' => 'Cierre: ' . trim((string) ($close['observaciones_cierre'] ?? '')), 'align' => 'left', 'font_size' => $context['small_size'], 'margin_bottom' => 3];
        }
        if (trim((string) ($foot['nota_legal'] ?? '')) !== '') {
            $blocks[] = ['kind' => 'text', 'text' => trim((string) ($foot['nota_legal'] ?? '')), 'align' => 'center', 'font_size' => $context['small_size'], 'margin_bottom' => 4];
        }
        if ((bool) ($foot['mostrar_etiqueta_copia'] ?? false) && $copyCount > 1) {
            $blocks[] = ['kind' => 'text', 'text' => trim((string) ($print['etiqueta_copia'] ?? 'CIERRE')) . ' ' . $copyIndex . '/' . $copyCount, 'align' => 'center', 'font_size' => $context['base_size'], 'bold' => true, 'margin_bottom' => 4];
        }
        if ((bool) ($foot['mostrar_linea_corte'] ?? false) || (bool) ($print['corte_final'] ?? false)) {
            $blocks[] = $this->makeRasterSeparatorBlock($template);
        }

        return $blocks;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $context
     */
    private function measureRasterBlockHeight(array $block, array $context): int
    {
        $kind = trim((string) ($block['kind'] ?? ''));
        if ($kind === 'space') {
            return max(0, (int) ($block['height'] ?? 0));
        }

        if ($kind === 'image') {
            $binary = $block['binary'] ?? null;
            if (!is_string($binary) || $binary === '') {
                return 0;
            }

            $image = @imagecreatefromstring($binary);
            if ($image === false) {
                return 0;
            }

            try {
                return imagesy($image);
            } finally {
                if (is_object($image) || is_resource($image)) {
                    imagedestroy($image);
                }
            }
        }

        if ($kind === 'rows') {
            $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
            $gap = max(0, (int) ($block['row_gap'] ?? 4));
            $height = 0;
            foreach ($rows as $index => $row) {
                $layout = $this->prepareRasterRowLayout(is_array($row) ? $row : [], $context);
                $height += (int) ($layout['height'] ?? 0);
                if ($index < count($rows) - 1) {
                    $height += $gap;
                }
            }

            return $height;
        }

        $text = trim((string) ($block['text'] ?? ''));
        if ($text === '') {
            return 0;
        }
        $fontSize = max(8, (int) ($block['font_size'] ?? $context['base_size']));
        $lines = $this->wrapRasterTextToPixels($text, (int) $context['content_width'], $fontSize, $context, (bool) ($block['bold'] ?? false));

        return max(1, count($lines)) * $this->resolveRasterLineHeight($fontSize, $context);
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $context
     */
    private function drawRasterBlock($image, array $block, int $startY, array $context, int $color): int
    {
        $kind = trim((string) ($block['kind'] ?? ''));
        if ($kind === 'space') {
            return max(0, (int) ($block['height'] ?? 0));
        }

        if ($kind === 'image') {
            $binary = $block['binary'] ?? null;
            if (!is_string($binary) || $binary === '') {
                return 0;
            }

            $source = @imagecreatefromstring($binary);
            if ($source === false) {
                return 0;
            }

            try {
                $width = imagesx($source);
                $height = imagesy($source);
                $align = trim((string) ($block['align'] ?? 'center'));
                $x = match ($align) {
                    'right' => max(0, (int) $context['canvas_width'] - $width),
                    'center' => max(0, (int) floor((((int) $context['canvas_width']) - $width) / 2)),
                    default => 0,
                };
                imagecopy($image, $source, $x, $startY, 0, 0, $width, $height);

                return $height;
            } finally {
                if (is_object($source) || is_resource($source)) {
                    imagedestroy($source);
                }
            }
        }

        if ($kind === 'rows') {
            $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
            $gap = max(0, (int) ($block['row_gap'] ?? 4));
            $cursorY = $startY;
            foreach ($rows as $index => $row) {
                $layout = $this->prepareRasterRowLayout(is_array($row) ? $row : [], $context);
                $right = trim((string) ($layout['right'] ?? ''));
                if ($right !== '') {
                    $this->drawRasterTextLine($image, $right, (int) ($layout['right_x'] ?? $context['padding_x']), $cursorY, (int) ($layout['font_size'] ?? $context['base_size']), $color, $context, (bool) ($layout['right_bold'] ?? false));
                }

                $lineY = $cursorY;
                foreach ((array) ($layout['left_lines'] ?? []) as $line) {
                    $this->drawRasterTextLine($image, (string) $line, (int) $context['padding_x'], $lineY, (int) ($layout['font_size'] ?? $context['base_size']), $color, $context, (bool) ($layout['left_bold'] ?? false));
                    $lineY += (int) ($layout['line_height'] ?? 0);
                }

                $cursorY += (int) ($layout['height'] ?? 0);
                if ($index < count($rows) - 1) {
                    $cursorY += $gap;
                }
            }

            return $cursorY - $startY;
        }

        $text = trim((string) ($block['text'] ?? ''));
        if ($text === '') {
            return 0;
        }

        $fontSize = max(8, (int) ($block['font_size'] ?? $context['base_size']));
        $align = trim((string) ($block['align'] ?? 'left'));
        $bold = (bool) ($block['bold'] ?? false);
        $lineHeight = $this->resolveRasterLineHeight($fontSize, $context);
        $lines = $this->wrapRasterTextToPixels($text, (int) $context['content_width'], $fontSize, $context, $bold);
        $cursorY = $startY;
        foreach ($lines as $line) {
            $metrics = $this->measureRasterText((string) $line, $fontSize, $context, $bold);
            $x = match ($align) {
                'right' => max((int) $context['padding_x'], (int) $context['canvas_width'] - (int) $context['padding_x'] - (int) ($metrics['width'] ?? 0)),
                'center' => max((int) $context['padding_x'], (int) floor((((int) $context['canvas_width']) - (int) ($metrics['width'] ?? 0)) / 2)),
                default => (int) $context['padding_x'],
            };
            $this->drawRasterTextLine($image, (string) $line, $x, $cursorY, $fontSize, $color, $context, $bold);
            $cursorY += $lineHeight;
        }

        return max(1, count($lines)) * $lineHeight;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function prepareRasterRowLayout(array $row, array $context): array
    {
        $fontSize = max(8, (int) ($row['font_size'] ?? $context['base_size']));
        $leftBold = (bool) ($row['left_bold'] ?? false);
        $rightBold = (bool) ($row['right_bold'] ?? false);
        $left = trim((string) ($row['left'] ?? ''));
        $right = trim((string) ($row['right'] ?? ''));
        $gap = 12;
        $rightMetrics = $right !== '' ? $this->measureRasterText($right, $fontSize, $context, $rightBold) : ['width' => 0];
        $availableLeftWidth = $right !== ''
            ? max(40, (int) $context['content_width'] - (int) ($rightMetrics['width'] ?? 0) - $gap)
            : (int) $context['content_width'];
        $leftLines = $left !== '' ? $this->wrapRasterTextToPixels($left, $availableLeftWidth, $fontSize, $context, $leftBold) : [''];
        $lineHeight = $this->resolveRasterLineHeight($fontSize, $context);

        return [
            'left_lines' => $leftLines,
            'right' => $right,
            'right_x' => $right !== '' ? max((int) $context['padding_x'], (int) $context['canvas_width'] - (int) $context['padding_x'] - (int) ($rightMetrics['width'] ?? 0)) : (int) $context['padding_x'],
            'font_size' => $fontSize,
            'line_height' => $lineHeight,
            'height' => max(1, count($leftLines)) * $lineHeight,
            'left_bold' => $leftBold,
            'right_bold' => $rightBold,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<int, string>
     */
    private function wrapRasterTextToPixels(string $text, int $maxWidth, int $fontSize, array $context, bool $bold = false): array
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        if ($normalized === '') {
            return [''];
        }

        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', $normalized) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            $candidateWidth = (int) ($this->measureRasterText($candidate, $fontSize, $context, $bold)['width'] ?? 0);
            if ($candidateWidth <= $maxWidth) {
                $line = $candidate;
                continue;
            }

            if ($line !== '') {
                $lines[] = $line;
            }

            while ((int) ($this->measureRasterText($word, $fontSize, $context, $bold)['width'] ?? 0) > $maxWidth && mb_strlen($word) > 1) {
                $sliceLength = mb_strlen($word);
                while ($sliceLength > 1) {
                    $slice = mb_substr($word, 0, $sliceLength);
                    if ((int) ($this->measureRasterText($slice, $fontSize, $context, $bold)['width'] ?? 0) <= $maxWidth) {
                        $lines[] = $slice;
                        $word = mb_substr($word, $sliceLength);
                        break;
                    }
                    $sliceLength--;
                }
                if ($sliceLength <= 1) {
                    break;
                }
            }

            $line = $word;
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines === [] ? [''] : $lines;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, int>
     */
    private function measureRasterText(string $text, int $fontSize, array $context, bool $bold = false): array
    {
        $fontPath = $this->resolveRasterTextFontPath($context, $bold);
        $value = $text !== '' ? $text : ' ';
        if ($fontPath !== null && function_exists('imagettfbbox')) {
            $box = imagettfbbox($fontSize, 0, $fontPath, $value);
            if (is_array($box) && count($box) === 8) {
                $xs = [$box[0], $box[2], $box[4], $box[6]];
                $ys = [$box[1], $box[3], $box[5], $box[7]];
                $minX = (int) min($xs);
                $maxX = (int) max($xs);
                $minY = (int) min($ys);
                $maxY = (int) max($ys);

                return [
                    'width' => max(1, $maxX - $minX),
                    'height' => max(1, $maxY - $minY),
                    'min_y' => $minY,
                ];
            }
        }

        $font = $this->resolveRasterBuiltinFont($fontSize);
        return [
            'width' => imagefontwidth($font) * strlen($value),
            'height' => imagefontheight($font),
            'min_y' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function drawRasterTextLine($image, string $text, int $x, int $y, int $fontSize, int $color, array $context, bool $bold = false): void
    {
        $fontPath = $this->resolveRasterTextFontPath($context, $bold);
        $value = $text !== '' ? $text : ' ';
        if ($fontPath !== null && function_exists('imagettftext')) {
            $metrics = $this->measureRasterText($value, $fontSize, $context, $bold);
            $baselineY = $y - (int) ($metrics['min_y'] ?? 0);
            imagettftext($image, $fontSize, 0, $x, $baselineY, $color, $fontPath, $value);
            return;
        }

        $font = $this->resolveRasterBuiltinFont($fontSize);
        imagestring($image, $font, $x, $y, $value, $color);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolveRasterTextFontPath(array $context, bool $bold = false): ?string
    {
        $candidate = $bold ? ($context['font_bold'] ?? null) : ($context['font_regular'] ?? null);

        return is_string($candidate) && $candidate !== '' ? $candidate : null;
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveRasterFontPath(array $template, bool $bold = false): ?string
    {
        $family = trim((string) data_get($template, 'configuracion.formato.familia_fuente', 'mono'));
        $candidates = $family === 'clean'
            ? ($bold
                ? ['C:\\Windows\\Fonts\\segoeuib.ttf', 'C:\\Windows\\Fonts\\arialbd.ttf']
                : ['C:\\Windows\\Fonts\\segoeui.ttf', 'C:\\Windows\\Fonts\\arial.ttf'])
            : ($bold
                ? ['C:\\Windows\\Fonts\\consolab.ttf', 'C:\\Windows\\Fonts\\courbd.ttf', 'C:\\Windows\\Fonts\\lucon.ttf']
                : ['C:\\Windows\\Fonts\\consola.ttf', 'C:\\Windows\\Fonts\\cour.ttf', 'C:\\Windows\\Fonts\\lucon.ttf']);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function resolveRasterBuiltinFont(int $fontSize): int
    {
        return match (true) {
            $fontSize >= 18 => 5,
            $fontSize >= 14 => 4,
            $fontSize >= 11 => 3,
            $fontSize >= 9 => 2,
            default => 1,
        };
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolveRasterLineHeight(int $fontSize, array $context): int
    {
        return max(
            $fontSize + 4,
            (int) round(
                $fontSize * (float) ($context['line_height_factor'] ?? 1.28)
                + (int) ($context['line_height_extra'] ?? 2)
            )
        );
    }

    private function formatSignedCompactAmount(float $amount, string $currency): string
    {
        if ($amount > 0) {
            return '+' . $this->formatCompactAmount($amount, $currency);
        }
        if ($amount < 0) {
            return '-' . $this->formatCompactAmount(abs($amount), $currency);
        }

        return $this->formatCompactAmount(0, $currency);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function printDirect(array $document): void
    {
        $printerConfig = is_array($document['printer'] ?? null) ? $document['printer'] : [];
        $connector = null;
        $printer = null;

        try {
            $connector = $this->openConnector($printerConfig);
            $printer = new Printer($connector);
            $this->renderEscposDocument($printer, $document);
            $printer->close();
        } catch (Throwable $exception) {
            if ($printer instanceof Printer) {
                try {
                    $printer->close();
                } catch (Throwable) {
                    // Ignore cleanup failures.
                }
            }
            $this->safeFinalizeConnector($connector);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $printerConfig
     */
    private function printWindowsQueueDocument(array $document, array $printerConfig): void
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $sale = is_array($document['sale'] ?? null) ? $document['sale'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $printSettings = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $copies = max(1, (int) ($printSettings['copias'] ?? 1));
        $printerName = trim((string) ($printerConfig['name'] ?? ''));
        if ($printerName === '') {
            throw new RuntimeException('No se indico la cola Windows configurada para este equipo.');
        }

        for ($copyIndex = 1; $copyIndex <= $copies; $copyIndex++) {
            $binary = $this->buildPhpRasterTicketBinary($document, $copyIndex, $copies);
            if ($binary === null || $binary === '') {
                throw new RuntimeException('No se pudo generar el ticket rasterizado para la cola Windows.');
            }

            $prepared = $this->prepareDocumentPngForEscpos($binary, $template);
            if ($prepared === null || $prepared === '') {
                throw new RuntimeException('No se pudo preparar el ticket rasterizado para la cola Windows.');
            }

            $pngPath = $this->storeTempBinaryPng($prepared, 'ticket-win-gdi-');
            if ($pngPath === null || !is_file($pngPath)) {
                throw new RuntimeException('No se pudo preparar el archivo temporal del ticket para Windows.');
            }

            try {
                $this->sendImageToWindowsPrinter(
                    $pngPath,
                    $printerName,
                    max(58, (int) ($printerConfig['paper_width_mm'] ?? $template['ancho_mm'] ?? 58))
                );
            } finally {
                @unlink($pngPath);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $printerConfig
     */
    private function openConnector(array $printerConfig): WindowsPrintConnector|NetworkPrintConnector
    {
        $driver = trim((string) ($printerConfig['driver'] ?? ''));

        return match ($driver) {
            'windows_queue' => new WindowsPrintConnector(
                $this->normalizeWindowsDestination(trim((string) ($printerConfig['name'] ?? '')))
            ),
            'escpos_red' => new NetworkPrintConnector(
                trim((string) ($printerConfig['host'] ?? '')),
                (string) ((int) ($printerConfig['port'] ?? 9100)),
                6
            ),
            default => throw new RuntimeException('El driver de impresion termica no es compatible con impresion directa.'),
        };
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function renderEscposDocument(Printer $printer, array $document): void
    {
        $this->renderNativeLayoutEscposDocument($printer, $document);
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function applyEscposFont(Printer $printer, array $template): void
    {
        $this->resetEscposBaseTextMode($printer, $template);
    }

    /**
     * @param  array<string, mixed>  $company
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function renderEscposHeader(Printer $printer, array $company, array $sale, array $template): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $head = is_array($config['encabezado'] ?? null) ? $config['encabezado'] : [];
        $alignment = $this->resolvePrinterJustification(trim((string) ($head['alineacion'] ?? 'center')));
        $metaParts = array_values(array_filter([
            (bool) ($head['mostrar_sucursal'] ?? true) ? trim((string) ($sale['branch'] ?? '')) : '',
            (bool) ($head['mostrar_fecha_hora'] ?? true) ? trim((string) ($sale['fecha_label'] ?? '')) : '',
            (bool) ($head['mostrar_numero_documento'] ?? true) ? trim((string) ($sale['documento_numero'] ?? '')) : '',
        ]));

        $printer->setJustification($alignment);

        if ((bool) ($head['mostrar_logo'] ?? false)) {
            $this->printLogo($printer, $company, $template);
            $printer->setJustification($alignment);
        }

        foreach ($this->buildHeaderLines($company, $template) as $line) {
            $printer->selectPrintMode($line['type'] === 'title'
                ? $this->resolveEscposFontMode($template) | Printer::MODE_EMPHASIZED | Printer::MODE_DOUBLE_WIDTH
                : $this->resolveEscposFontMode($template));
            $printer->text($line['value'] . "\n");
        }

        $this->resetEscposBaseTextMode($printer, $template);
        if ($metaParts !== []) {
            foreach ($this->wrapText(implode(' | ', $metaParts), $this->lineWidth($template)) as $line) {
                $printer->text($line . "\n");
            }
        }

        $this->printConfiguredSeparator($printer, $template);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function renderEscposCustomerBlock(Printer $printer, array $sale, array $template): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
        $width = $this->lineWidth($template);

        if ((bool) ($detail['mostrar_cliente'] ?? false)) {
            foreach ($this->wrapText('Cliente: ' . trim((string) ($sale['customer'] ?? '')), $width) as $line) {
                $printer->text($line . "\n");
            }
        }
        if ((bool) ($detail['mostrar_cajero'] ?? false)) {
            foreach ($this->wrapText('Cajero: ' . trim((string) ($sale['cashier'] ?? '')), $width) as $line) {
                $printer->text($line . "\n");
            }
        }
        if ((bool) ($detail['mostrar_cliente'] ?? false) || (bool) ($detail['mostrar_cajero'] ?? false)) {
            $printer->feed();
        }
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function renderEscposItems(Printer $printer, array $sale, array $template): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
        $width = $this->lineWidth($template);
        $items = is_array($sale['items'] ?? null) ? $sale['items'] : [];

        $printer->setEmphasis(true);
        $printer->text("Detalle\n");
        $printer->setEmphasis(false);

        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? 'Item'));
            $total = $this->formatCompactAmount((float) ($item['total'] ?? 0), trim((string) ($sale['currency'] ?? 'VES')));
            $nameLines = $this->wrapText($name, max(8, $width - 14));
            $printer->text($this->buildColumnsRow($nameLines[0] ?? $name, $total, $width) . "\n");

            for ($index = 1; $index < count($nameLines); $index++) {
                $printer->text($nameLines[$index] . "\n");
            }

            $metaParts = [];
            if ((bool) ($detail['mostrar_sku'] ?? false) && trim((string) ($item['sku'] ?? '')) !== '') {
                $metaParts[] = trim((string) $item['sku']);
            }
            if ((bool) ($detail['mostrar_precio_unitario'] ?? false)) {
                $metaParts[] = trim((string) ($item['qty_label'] ?? '1')) . ' x ' . $this->formatCompactAmount(
                    (float) ($item['unit_price_display'] ?? $item['unit_price'] ?? 0),
                    trim((string) ($sale['currency'] ?? 'VES'))
                );
            } else {
                $metaParts[] = 'Cant. ' . trim((string) ($item['qty_label'] ?? '1'));
            }
            if ((bool) ($detail['mostrar_descuentos'] ?? false) && abs((float) ($item['discount'] ?? 0)) > 0.009) {
                $metaParts[] = 'Desc. ' . $this->formatCompactAmount((float) ($item['discount'] ?? 0), trim((string) ($sale['currency'] ?? 'VES')));
            }

            foreach ($this->wrapText(implode(' | ', array_filter($metaParts)), $width) as $line) {
                if ($line !== '') {
                    $printer->text($line . "\n");
                }
            }

            $this->printConfiguredSeparator($printer, $template);
        }
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function renderEscposTotals(Printer $printer, array $sale, array $template): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
        $width = $this->lineWidth($template);
        $currency = trim((string) ($sale['currency'] ?? 'VES'));

        if ((bool) ($detail['mostrar_impuestos'] ?? false)) {
            $printer->text($this->buildColumnsRow('Subtotal', $this->formatCompactAmount((float) ($sale['subtotal'] ?? 0), $currency), $width) . "\n");
            $printer->text($this->buildColumnsRow('IVA', $this->formatCompactAmount((float) ($sale['iva'] ?? 0), $currency), $width) . "\n");
        }
        if ((bool) ($detail['mostrar_igtf'] ?? false) && abs((float) ($sale['igtf'] ?? 0)) > 0.009) {
            $printer->text($this->buildColumnsRow('IGTF', $this->formatCompactAmount((float) ($sale['igtf'] ?? 0), $currency), $width) . "\n");
        }

        $printer->setEmphasis(true);
        $printer->text($this->buildColumnsRow('TOTAL', $this->formatCompactAmount((float) ($sale['total'] ?? 0), $currency), $width) . "\n");
        $printer->setEmphasis(false);

        if ((bool) ($detail['mostrar_totales_alternos'] ?? false)) {
            $printer->text($this->buildColumnsRow('Total VES', $this->formatCompactAmount((float) ($sale['total_ves'] ?? 0), 'VES'), $width) . "\n");
            if (($sale['total_usd'] ?? null) !== null) {
                $printer->text($this->buildColumnsRow('Total USD', $this->formatCompactAmount((float) $sale['total_usd'], 'USD'), $width) . "\n");
            }
            if (($sale['usd_rate_to_ves'] ?? null) !== null) {
                $printer->text($this->buildColumnsRow('Tasa USD/VES', number_format((float) $sale['usd_rate_to_ves'], 2, ',', '.'), $width) . "\n");
            }
        }

        $credit = is_array($sale['credit'] ?? null) ? $sale['credit'] : [];
        if ($credit !== []) {
            $printer->setEmphasis(true);
            $printer->text("Condicion de credito\n");
            $printer->setEmphasis(false);
            $printer->text($this->buildColumnsRow('Total credito', $this->formatCompactAmount((float) ($credit['total_usd'] ?? 0), 'USD'), $width) . "\n");
            $printer->text($this->buildColumnsRow('Abono inicial', $this->formatCompactAmount((float) ($credit['abono_inicial_usd'] ?? 0), 'USD'), $width) . "\n");
            $printer->setEmphasis(true);
            $printer->text($this->buildColumnsRow('Saldo pendiente', $this->formatCompactAmount((float) ($credit['saldo_usd'] ?? 0), 'USD'), $width) . "\n");
            $printer->setEmphasis(false);
            $printer->text($this->buildColumnsRow('Estado', trim((string) ($credit['estado_label'] ?? 'Vigente')), $width) . "\n");
        }

        $printer->feed();
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function renderEscposMovements(Printer $printer, array $sale, array $template, string $key): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $detail = is_array($config['detalle'] ?? null) ? $config['detalle'] : [];
        $shouldShow = $key === 'changes'
            ? (bool) ($detail['mostrar_cambio'] ?? false)
            : (bool) ($detail['mostrar_formas_pago'] ?? false);
        if (!$shouldShow) {
            return;
        }

        $rows = is_array($sale[$key] ?? null) ? $sale[$key] : [];
        if ($rows === []) {
            return;
        }

        $title = $key === 'changes' ? 'Cambio' : 'Formas de pago';
        $width = $this->lineWidth($template);
        $printer->setEmphasis(true);
        $printer->text($title . "\n");
        $printer->setEmphasis(false);

        foreach ($rows as $row) {
            $printer->text($this->buildColumnsRow(
                trim((string) ($row['name'] ?? 'Metodo')),
                $this->formatCompactAmount((float) ($row['amount'] ?? 0), trim((string) ($row['currency'] ?? 'VES'))),
                $width
            ) . "\n");

            $note = trim((string) ($row['note'] ?? ''));
            if ($note !== '') {
                foreach ($this->wrapText($note, $width) as $line) {
                    $printer->text($line . "\n");
                }
            }
        }

        $printer->feed();
    }

    /**
     * @param  array<string, mixed>  $company
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function renderEscposFooter(Printer $printer, array $company, array $sale, array $template, int $copyIndex, int $copyCount): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];
        $printSettings = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $this->printConfiguredSeparator($printer, $template);
        $printer->setJustification(Printer::JUSTIFY_CENTER);

        if ((bool) ($foot['mostrar_gracias'] ?? false)) {
            $printer->setEmphasis(true);
            $printer->text(trim((string) ($foot['mensaje_gracias'] ?? 'Gracias por su compra')) . "\n");
            $printer->setEmphasis(false);
        }

        $note = trim((string) ($foot['nota_legal'] ?? ''));
        if ($note !== '') {
            foreach ($this->wrapText($note, $this->lineWidth($template)) as $line) {
                $printer->text($line . "\n");
            }
        }

        if ($this->shouldPrintMachineCode($template)) {
            $codeType = trim((string) ($sale['machine_code_type'] ?? $this->resolveMachineCodeType($template)));
            $codeValue = trim((string) ($sale['machine_code_value'] ?? $this->resolveMachineCodeValue($sale, $codeType)));
            if ($codeValue !== '') {
                $codeLabel = trim((string) ($sale['machine_code_label'] ?? $this->resolveMachineCodeLabel($sale, $template, $codeValue)));
                $printer->feed();
                $this->printMachineCodeBlock($printer, $codeType, $codeValue, $codeLabel, $template);
                $printer->setJustification(Printer::JUSTIFY_CENTER);
                $printer->feed();
            }
        }

        if ((bool) ($foot['mostrar_etiqueta_copia'] ?? false) && $copyCount > 1) {
            $copyLabel = trim((string) ($printSettings['etiqueta_copia'] ?? 'COPIA'));
            if ($copyLabel !== '') {
                $printer->text($copyLabel . ' ' . $copyIndex . '/' . $copyCount . "\n");
            }
        }

        if (trim((string) ($company['sitio_web'] ?? '')) !== '') {
            $printer->text(trim((string) $company['sitio_web']) . "\n");
        }

        $printer->feed(2);
    }

    /**
     * @param  array<string, mixed>  $company
     */
    private function printLogo(Printer $printer, array $company, array $template = []): void
    {
        $binary = $this->buildRasterLogoBinary($company, $template);
        if ($binary === null || $binary === '') {
            return;
        }

        $printer->setJustification(Printer::JUSTIFY_LEFT);
        if (!$this->printBinaryPngInChunks($printer, $binary, 'ticket-logo-')) {
            return;
        }
        $printer->feed();
    }

    private function canRenderBrowserRasterDocument(): bool
    {
        return $this->resolveHeadlessBrowserPath() !== '';
    }

    private function resolveHeadlessBrowserPath(): string
    {
        foreach ([
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function renderBrowserRasterEscposDocument(Printer $printer, array $document): void
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $sale = is_array($document['sale'] ?? null) ? $document['sale'] : [];
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $printSettings = is_array($config['impresion'] ?? null) ? $config['impresion'] : [];
        $copies = max(1, (int) ($printSettings['copias'] ?? 1));
        $pulseDrawer = (bool) ($printSettings['abrir_gaveta'] ?? false) && (bool) ($sale['has_drawer_movement'] ?? false);

        for ($copyIndex = 1; $copyIndex <= $copies; $copyIndex++) {
            $binary = $this->buildBrowserRasterTicketBinary($document, $copyIndex, $copies);
            if ($binary === null || $binary === '') {
                throw new RuntimeException('No se pudo rasterizar el ticket desde la vista previa.');
            }

            $printer->initialize();
            if (!$this->printBinaryPngInChunks($printer, $binary, 'ticket-raster-')) {
                throw new RuntimeException('No se pudo enviar el ticket rasterizado a la impresora.');
            }

            if ((bool) ($printSettings['corte_final'] ?? true)) {
                $printer->cut();
            } else {
                $printer->feed(3);
            }

            if ($pulseDrawer && $copyIndex === $copies) {
                $printer->pulse();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function buildBrowserRasterTicketBinary(array $document, int $copyIndex, int $copyCount): ?string
    {
        $browserPath = $this->resolveHeadlessBrowserPath();
        if ($browserPath === '') {
            report(new RuntimeException('No se encontro un navegador headless compatible para rasterizar tickets.'));
            return null;
        }

        $tempRoot = storage_path('app/ticket-raster');
        if (!is_dir($tempRoot) && !@mkdir($tempRoot, 0777, true) && !is_dir($tempRoot)) {
            report(new RuntimeException('No se pudo crear el directorio temporal para rasterizar tickets: ' . $tempRoot));
            return null;
        }

        $tempDir = $tempRoot . DIRECTORY_SEPARATOR . Str::uuid()->toString();
        if (!@mkdir($tempDir, 0777, true) && !is_dir($tempDir)) {
            report(new RuntimeException('No se pudo crear la carpeta temporal de trabajo del ticket raster: ' . $tempDir));
            return null;
        }

        $htmlPath = $tempDir . DIRECTORY_SEPARATOR . 'ticket.html';
        $pngPath = $tempDir . DIRECTORY_SEPARATOR . 'ticket.png';

        try {
            $html = $this->buildEmbeddedTicketHtml($document, $copyIndex, $copyCount);
            if (@file_put_contents($htmlPath, $html) === false) {
                report(new RuntimeException('No se pudo escribir el HTML temporal del ticket para rasterizar: ' . $htmlPath));
                return null;
            }

            if (!$this->renderHeadlessTicketScreenshot($browserPath, $htmlPath, $pngPath, $document)) {
                return null;
            }

            $binary = @file_get_contents($pngPath);
            if ($binary === false || $binary === '') {
                report(new RuntimeException('El navegador no genero un PNG valido para el ticket rasterizado: ' . $pngPath));
                return null;
            }

            $trimmed = $this->trimBinaryPngWhitespace($binary);
            if ($trimmed === null || $trimmed === '') {
                report(new RuntimeException('No se pudo recortar el PNG rasterizado del ticket: ' . $pngPath));
                return null;
            }

            $prepared = $this->prepareDocumentPngForEscpos($trimmed, is_array($document['template'] ?? null) ? $document['template'] : []);
            if ($prepared === null || $prepared === '') {
                report(new RuntimeException('No se pudo preparar el PNG rasterizado para ESC/POS.'));
                return null;
            }

            return $prepared;
        } finally {
            @unlink($htmlPath);
            @unlink($pngPath);
            @rmdir($tempDir . DIRECTORY_SEPARATOR . 'browser-profile');
            @rmdir($tempDir);
        }
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function buildEmbeddedTicketHtml(array $document, int $copyIndex, int $copyCount): string
    {
        $view = trim((string) ($document['kind'] ?? '')) === 'cash_close'
            ? 'printing.thermal-cash-close'
            : 'printing.thermal-ticket';

        return view($view, [
            'document' => $document,
            'autoprint' => false,
            'embedded' => true,
            'forcedCopyIndex' => $copyIndex,
            'forcedCopyCount' => $copyCount,
            'inlineCss' => $this->resolveInlineTicketCss(),
        ])->render();
    }

    private function resolveInlineTicketCss(): string
    {
        $manifestPath = public_path('build/manifest.json');
        $css = '';

        if (is_file($manifestPath)) {
            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            $entries = [];
            if (is_array($manifest['resources/css/app.css'] ?? null)) {
                $entries[] = $manifest['resources/css/app.css']['file'] ?? null;
            }
            if (is_array($manifest['resources/js/app.js'] ?? null)) {
                foreach ((array) ($manifest['resources/js/app.js']['css'] ?? []) as $cssFile) {
                    $entries[] = $cssFile;
                }
            }

            foreach (array_unique(array_filter($entries, 'is_string')) as $assetFile) {
                $fullPath = public_path('build/' . ltrim($assetFile, '/'));
                if (is_file($fullPath)) {
                    $css .= "\n" . (string) file_get_contents($fullPath);
                }
            }
        }

        $css .= "\nbody.ticket-print-page{background:#fff!important;} .ticket-print-shell{padding:0!important;gap:0!important;} .ticket-print-stack{gap:0!important;} .ticket-print-copy{width:auto!important;} .ticket-preview-paper{box-shadow:none!important;border:0!important;border-radius:0!important;margin:0 auto!important;}";

        return $css;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function renderHeadlessTicketScreenshot(string $browserPath, string $htmlPath, string $pngPath, array $document): bool
    {
        $template = is_array($document['template'] ?? null) ? $document['template'] : [];
        $windowWidth = (int) ($template['ancho_mm'] ?? 58) <= 58 ? 520 : 720;
        $windowHeight = 4200;
        $fileUrl = $this->buildHeadlessFileUrl($htmlPath);
        $profileDir = dirname($htmlPath) . DIRECTORY_SEPARATOR . 'browser-profile';
        if (!is_dir($profileDir) && !@mkdir($profileDir, 0777, true) && !is_dir($profileDir)) {
            report(new RuntimeException('No se pudo crear el perfil temporal del navegador headless: ' . $profileDir));
            return false;
        }

        $command = '"' . $browserPath . '"'
            . ' --headless=new'
            . ' --disable-gpu'
            . ' --disable-extensions'
            . ' --hide-scrollbars'
            . ' --allow-file-access-from-files'
            . ' --no-first-run'
            . ' --no-default-browser-check'
            . ' --run-all-compositor-stages-before-draw'
            . ' --virtual-time-budget=2500'
            . ' --force-device-scale-factor=1'
            . ' --user-data-dir="' . $profileDir . '"'
            . ' --window-size=' . $windowWidth . ',' . $windowHeight
            . ' --screenshot="' . $pngPath . '" '
            . '"' . $fileUrl . '"';

        $output = [];
        $exitCode = 1;
        @exec($command, $output, $exitCode);

        if ($exitCode !== 0 || !is_file($pngPath)) {
            report(new RuntimeException(
                'Fallo el navegador headless al generar el screenshot del ticket.'
                . ' exit=' . $exitCode
                . ' html=' . $htmlPath
                . ' png=' . $pngPath
                . ' browser=' . $browserPath
                . ' output=' . trim(implode(' | ', $output))
            ));
        }

        return $exitCode === 0 && is_file($pngPath);
    }

    private function buildHeadlessFileUrl(string $path): string
    {
        $normalized = str_replace('\\', '/', realpath($path) ?: $path);
        $segments = array_map('rawurlencode', explode('/', ltrim($normalized, '/')));
        $prefix = preg_match('/^[A-Za-z]:/', $normalized) === 1 ? 'file:///' : 'file://';

        if (preg_match('/^[A-Za-z]:/', $normalized) === 1) {
            $drive = substr($normalized, 0, 2);
            $rest = substr($normalized, 2);
            $segments = array_map('rawurlencode', array_values(array_filter(explode('/', ltrim($rest, '/')), static fn ($value) => $value !== '')));

            return $prefix . $drive . '/' . implode('/', $segments);
        }

        return $prefix . implode('/', $segments);
    }

    private function trimBinaryPngWhitespace(string $binary): ?string
    {
        if (!extension_loaded('gd')) {
            return $binary;
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return null;
        }

        try {
            $width = imagesx($source);
            $height = imagesy($source);
            $top = 0;
            $bottom = $height - 1;
            $left = 0;
            $right = $width - 1;

            while ($top < $height && $this->isImageRowBlank($source, $top, 248)) {
                $top++;
            }
            while ($bottom > $top && $this->isImageRowBlank($source, $bottom, 248)) {
                $bottom--;
            }
            while ($left < $width && $this->isImageColumnBlank($source, $left, $top, $bottom, 248)) {
                $left++;
            }
            while ($right > $left && $this->isImageColumnBlank($source, $right, $top, $bottom, 248)) {
                $right--;
            }

            $cropWidth = max(1, ($right - $left) + 1);
            $cropHeight = max(1, ($bottom - $top) + 1);
            $cropped = imagecreatetruecolor($cropWidth, $cropHeight);
            if ($cropped === false) {
                return null;
            }

            try {
                $white = imagecolorallocate($cropped, 255, 255, 255);
                imagefill($cropped, 0, 0, $white);
                imagecopy($cropped, $source, 0, 0, $left, $top, $cropWidth, $cropHeight);

                ob_start();
                imagepng($cropped, null, 9);
                $png = ob_get_clean();

                return is_string($png) && $png !== '' ? $png : null;
            } finally {
                if (is_object($cropped) || is_resource($cropped)) {
                    imagedestroy($cropped);
                }
            }
        } finally {
            if (is_object($source) || is_resource($source)) {
                imagedestroy($source);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function prepareDocumentPngForEscpos(string $binary, array $template, ?int $targetWidth = null, int $threshold = 206): ?string
    {
        if (!extension_loaded('gd')) {
            return $binary;
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return null;
        }

        try {
            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $resolvedWidth = max(1, (int) ($targetWidth ?? $this->resolveLogoCanvasWidth($template)));
            $scale = $resolvedWidth / max(1, $sourceWidth);
            $targetHeight = max(1, (int) round($sourceHeight * $scale));

            $scaled = imagecreatetruecolor($resolvedWidth, $targetHeight);
            if ($scaled === false) {
                return null;
            }

            try {
                $white = imagecolorallocate($scaled, 255, 255, 255);
                imagefill($scaled, 0, 0, $white);
                if ($resolvedWidth === $sourceWidth && $targetHeight === $sourceHeight) {
                    imagecopy($scaled, $source, 0, 0, 0, 0, $sourceWidth, $sourceHeight);
                } else {
                    imagecopyresized($scaled, $source, 0, 0, 0, 0, $resolvedWidth, $targetHeight, $sourceWidth, $sourceHeight);
                }
                imagefilter($scaled, IMG_FILTER_GRAYSCALE);
                imagefilter($scaled, IMG_FILTER_CONTRAST, -35);

                $mono = imagecreate($resolvedWidth, $targetHeight);
                if ($mono === false) {
                    return null;
                }

                try {
                    $monoWhite = imagecolorallocate($mono, 255, 255, 255);
                    $monoBlack = imagecolorallocate($mono, 0, 0, 0);
                    imagefill($mono, 0, 0, $monoWhite);

                    for ($y = 0; $y < $targetHeight; $y++) {
                        for ($x = 0; $x < $resolvedWidth; $x++) {
                            $rgb = imagecolorat($scaled, $x, $y);
                            $red = ($rgb >> 16) & 0xFF;
                            $green = ($rgb >> 8) & 0xFF;
                            $blue = $rgb & 0xFF;
                            $luminance = (int) round(($red * 0.299) + ($green * 0.587) + ($blue * 0.114));
                            imagesetpixel($mono, $x, $y, $luminance >= $threshold ? $monoWhite : $monoBlack);
                        }
                    }

                    ob_start();
                    imagepng($mono, null, 9);
                    $png = ob_get_clean();

                    return is_string($png) && $png !== '' ? $png : null;
                } finally {
                    if (is_object($mono) || is_resource($mono)) {
                        imagedestroy($mono);
                    }
                }
            } finally {
                if (is_object($scaled) || is_resource($scaled)) {
                    imagedestroy($scaled);
                }
            }
        } finally {
            if (is_object($source) || is_resource($source)) {
                imagedestroy($source);
            }
        }
    }

    private function printBinaryPngInChunks(Printer $printer, string $binary, string $prefix, int $chunkHeight = 240): bool
    {
        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return $this->printBinaryPng($printer, $binary, $prefix);
        }

        try {
            $width = imagesx($source);
            $height = imagesy($source);
            if ($height <= $chunkHeight) {
                return $this->printBinaryPng($printer, $binary, $prefix);
            }

            for ($offsetY = 0; $offsetY < $height; $offsetY += $chunkHeight) {
                $sliceHeight = min($chunkHeight, $height - $offsetY);
                $slice = imagecreate($width, $sliceHeight);
                if ($slice === false) {
                    return false;
                }

                try {
                    $white = imagecolorallocate($slice, 255, 255, 255);
                    imagefill($slice, 0, 0, $white);
                    imagecopy($slice, $source, 0, 0, 0, $offsetY, $width, $sliceHeight);

                    ob_start();
                    imagepng($slice, null, 9);
                    $sliceBinary = ob_get_clean();
                } finally {
                    if (is_object($slice) || is_resource($slice)) {
                        imagedestroy($slice);
                    }
                }

                if (!is_string($sliceBinary) || $sliceBinary === '' || !$this->printBinaryPng($printer, $sliceBinary, $prefix)) {
                    return false;
                }
            }

            return true;
        } finally {
            if (is_object($source) || is_resource($source)) {
                imagedestroy($source);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     * @return array{type:string,value:string,label:string,data_uri:?string}
     */
    private function buildMachineCodePayload(array $sale, array $template): array
    {
        if (!$this->shouldPrintMachineCode($template)) {
            return [
                'type' => $this->resolveMachineCodeType($template),
                'value' => '',
                'label' => '',
                'data_uri' => null,
            ];
        }

        $type = $this->resolveMachineCodeType($template);
        $value = $this->resolveMachineCodeValue($sale, $type);
        if ($value === '') {
            return [
                'type' => $type,
                'value' => '',
                'label' => '',
                'data_uri' => null,
            ];
        }

        return [
            'type' => $type,
            'value' => $value,
            'label' => $this->resolveMachineCodeLabel($sale, $template, $value),
            'data_uri' => $type === 'barcode'
                ? $this->buildBarcodeDataUri($value, $template)
                : $this->buildQrDataUri($value, $this->resolveQrPixelSize($template)),
        ];
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function shouldPrintMachineCode(array $template): bool
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];

        return (bool) ($foot['mostrar_qr'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveMachineCodeType(array $template): string
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];

        return trim((string) ($foot['codigo_tipo'] ?? 'qr')) === 'barcode' ? 'barcode' : 'qr';
    }

    /**
     * @param  array<string, mixed>  $sale
     */
    private function resolveMachineCodeValue(array $sale, string $type): string
    {
        $documentNumber = trim((string) ($sale['documento_numero'] ?? ''));
        if ($documentNumber === '') {
            return '';
        }

        if ($type === 'barcode') {
            return $this->normalizeBarcodeValue($documentNumber);
        }

        return $documentNumber;
    }

    /**
     * @param  array<string, mixed>  $sale
     * @param  array<string, mixed>  $template
     */
    private function resolveMachineCodeLabel(array $sale, array $template, string $fallbackValue = ''): string
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];
        $label = trim((string) ($foot['texto_qr'] ?? ''));

        if ($label !== '') {
            return $label;
        }

        if ($fallbackValue !== '') {
            return $fallbackValue;
        }

        return trim((string) ($sale['documento_numero'] ?? ''));
    }

    private function normalizeBarcodeValue(string $value): string
    {
        $normalized = Str::upper(Str::ascii(trim($value)));
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/[^0-9A-Z \-\.\$\/\+\%]/', '-', $normalized) ?? $normalized;

        return trim($normalized, " -*");
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveQrPixelSize(array $template): int
    {
        $configured = $this->resolveQrConfiguredSize($template);
        $max = (int) ($template['ancho_mm'] ?? 58) <= 58 ? 260 : 360;

        return max(72, min($max, $configured));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveQrMaxWidth(array $template): int
    {
        $configured = $this->resolveQrConfiguredSize($template);
        $max = (int) ($template['ancho_mm'] ?? 58) <= 58 ? 260 : 360;

        return max(72, min($max, $configured));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveQrConfiguredSize(array $template): int
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $foot = is_array($config['pie'] ?? null) ? $config['pie'] : [];
        $widthMm = (int) ($template['ancho_mm'] ?? 58);
        $fallback = $widthMm <= 58 ? 96 : 112;

        return (int) ($foot['tamano_qr'] ?? $fallback);
    }

    private function buildQrDataUri(string $text, int $size): ?string
    {
        $png = $this->buildQrPngBinary($text, $size);
        if ($png === null || $png === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function buildBarcodeDataUri(string $text, array $template): ?string
    {
        $png = $this->buildBarcodePngBinary($text, $template);
        if ($png === null || $png === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($png);
    }

    private function buildQrPngBinary(string $text, int $size): ?string
    {
        if ($text === '') {
            return null;
        }

        try {
            $writer = new PngWriter();
            $qrCode = new QrCode(
                data: $text,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Low,
                size: $size,
                margin: 2,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                foregroundColor: new Color(0, 0, 0),
                backgroundColor: new Color(255, 255, 255),
            );
            $result = $writer->write($qrCode, options: [
                PngWriter::WRITER_OPTION_COMPRESSION_LEVEL => 9,
                PngWriter::WRITER_OPTION_NUMBER_OF_COLORS => 2,
            ]);

            return $result->getString();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function buildBarcodePngBinary(string $text, array $template): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $content = $this->normalizeBarcodeValue($text);
        if ($content === '') {
            return null;
        }

        $binary = $this->buildCode39Binary($content);
        if ($binary === '') {
            return null;
        }

        $canvasWidth = $this->resolveLogoCanvasWidth($template);
        $configured = $this->resolveQrConfiguredSize($template);
        $quietZone = max(12, min(40, (int) round($configured * 0.14)));
        $moduleCount = strlen($binary);
        $maxModuleWidth = $this->resolveBarcodeBarWidth($template);
        $availableWidth = max($moduleCount, $canvasWidth - ($quietZone * 2));
        $moduleWidth = max(1, min($maxModuleWidth, (int) floor($availableWidth / $moduleCount)));
        $barcodeWidth = $moduleCount * $moduleWidth;
        $imageHeight = $this->resolveBarcodeHeight($template);
        $topPadding = max(2, (int) round($imageHeight * 0.08));
        $bottomPadding = $topPadding;
        $barHeight = max(24, $imageHeight - $topPadding - $bottomPadding);
        $offsetX = max($quietZone, (int) floor(($canvasWidth - $barcodeWidth) / 2));

        $image = imagecreate($canvasWidth, $imageHeight);
        if ($image === false) {
            return null;
        }

        try {
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefill($image, 0, 0, $white);

            for ($index = 0; $index < $moduleCount; $index++) {
                if ($binary[$index] !== '1') {
                    continue;
                }

                $x = $offsetX + ($index * $moduleWidth);
                imagefilledrectangle(
                    $image,
                    $x,
                    $topPadding,
                    $x + $moduleWidth - 1,
                    $topPadding + $barHeight - 1,
                    $black
                );
            }

            ob_start();
            imagepng($image, null, 9);
            $png = ob_get_clean();

            return is_string($png) && $png !== '' ? $png : null;
        } finally {
            if (is_object($image) || is_resource($image)) {
                imagedestroy($image);
            }
        }
    }

    private function buildCode39Binary(string $content): string
    {
        $start = $this->resolveCode39Encoding('*');
        if ($start === null) {
            return '';
        }

        $binary = $start;
        $length = strlen($content);
        for ($index = 0; $index < $length; $index++) {
            $char = $content[$index];
            $encoding = $this->resolveCode39Encoding($char);
            if ($encoding === null) {
                return '';
            }

            $binary .= $encoding . '0';
        }

        $end = $this->resolveCode39Encoding('*');
        if ($end === null) {
            return '';
        }

        return $binary . $end;
    }

    private function resolveCode39Encoding(string $character): ?string
    {
        $index = array_search($character, self::CODE39_CHARACTERS, true);
        if ($index === false) {
            return null;
        }

        return decbin(self::CODE39_ENCODINGS[$index]);
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function printQrImage(Printer $printer, string $text, array $template): void
    {
        $binary = $this->buildQrPngBinary($text, $this->resolveQrPixelSize($template));
        if ($binary === null || $binary === '') {
            return;
        }

        $sourcePath = $this->storeTempBinaryPng($binary, 'ticket-qr-');
        if ($sourcePath === null || !is_file($sourcePath)) {
            return;
        }

        $preparedPath = null;
        try {
            $preparedPath = $this->prepareLogoForEscpos(
                $sourcePath,
                $this->resolveQrMaxWidth($template),
                $this->resolveLogoCanvasWidth($template),
                'center',
                $this->resolveQrMaxWidth($template)
            );
            if ($preparedPath === null || !is_file($preparedPath)) {
                return;
            }

            $image = EscposImage::load($preparedPath, false);
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->bitImage($image);
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            @unlink($sourcePath);
            if ($preparedPath !== null && is_file($preparedPath)) {
                @unlink($preparedPath);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function printBarcode(Printer $printer, string $value, array $template): void
    {
        $binary = $this->buildBarcodePngBinary($value, $template);
        if ($binary === null || $binary === '') {
            return;
        }

        $sourcePath = $this->storeTempBinaryPng($binary, 'ticket-barcode-');
        if ($sourcePath === null || !is_file($sourcePath)) {
            return;
        }

        try {
            $image = EscposImage::load($sourcePath, false);
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->bitImage($image);
            $printer->feed();
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            @unlink($sourcePath);
        }
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveBarcodeHeight(array $template): int
    {
        $configured = $this->resolveQrConfiguredSize($template);

        return max(44, min(124, (int) round($configured * 0.58)));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveBarcodeBarWidth(array $template): int
    {
        $configured = $this->resolveQrConfiguredSize($template);

        if ($configured >= 168) {
            return 3;
        }

        return 2;
    }

    private function storeTempBinaryPng(string $binary, string $prefix): ?string
    {
        $tempPath = tempnam(sys_get_temp_dir(), $prefix);
        if ($tempPath === false) {
            return null;
        }

        $pngPath = $tempPath . '.png';
        if (!@rename($tempPath, $pngPath)) {
            @unlink($tempPath);
            $pngPath = $tempPath;
        }

        if (@file_put_contents($pngPath, $binary) === false) {
            @unlink($pngPath);

            return null;
        }

        return $pngPath;
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveLogoMaxWidth(array $template): int
    {
        $widthMm = max(58, (int) ($template['ancho_mm'] ?? 58));
        $configured = (int) data_get($template, 'configuracion.formato.logo_ancho_px', 0);
        $max = $widthMm <= 58 ? 320 : 500;
        $default = $widthMm <= 58 ? 132 : 168;

        return max(48, min($max, $configured > 0 ? $configured : $default));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveLogoCanvasWidth(array $template): int
    {
        $widthMm = max(58, (int) ($template['ancho_mm'] ?? 58));

        return $widthMm <= 58 ? 384 : 576;
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveRasterPaperScale(array $template): float
    {
        $widthMm = max(58, (int) ($template['ancho_mm'] ?? 58));

        return $widthMm <= 58 ? (384 / 276) : (576 / 360);
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveLogoAlignment(array $template): string
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $head = is_array($config['encabezado'] ?? null) ? $config['encabezado'] : [];
        $alignment = trim((string) ($head['alineacion'] ?? 'center'));

        return match ($alignment) {
            'left', 'right' => $alignment,
            default => 'center',
        };
    }

    /**
     * @param  array<string, mixed>  $company
     */
    private function resolveCompanyLogoSourcePath(array $company): ?string
    {
        $dataUri = trim((string) ($company['logo_data_uri'] ?? ''));
        if ($dataUri !== '' && str_starts_with($dataUri, 'data:image/')) {
            return $this->storeTempDataUriImage($dataUri, 'ticket-logo-');
        }

        $logoPath = trim((string) ($company['logo_path'] ?? ''));
        if ($logoPath === '') {
            return null;
        }

        $fullPath = public_path(str_replace('\\', '/', $logoPath));

        return is_file($fullPath) ? $fullPath : null;
    }

    /**
     * @return array{base:int,title:int,line_height:float}
     */
    private function resolveFormatPresetValues(string $preset, int $width): array
    {
        return match ($preset) {
            'compacto' => ['base' => 10, 'title' => 13, 'line_height' => 1.22],
            'grande' => ['base' => 12, 'title' => 17, 'line_height' => 1.34],
            default => $width <= 58
                ? ['base' => 11, 'title' => 15, 'line_height' => 1.28]
                : ['base' => 11, 'title' => 15, 'line_height' => 1.28],
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function normalizeTemplateFormatForRuntime(array $config, int $width): array
    {
        $format = is_array($config['formato'] ?? null) ? $config['formato'] : [];
        $preset = trim((string) ($format['preset_texto'] ?? ''));
        if (!in_array($preset, ['compacto', 'normal', 'grande'], true)) {
            $base = (int) ($format['tamano_base'] ?? 0);
            $title = (int) ($format['tamano_titulo'] ?? 0);
            $lineHeight = round((float) ($format['altura_linea'] ?? 0), 2);
            foreach (['compacto', 'normal', 'grande'] as $candidate) {
                $candidateValues = $this->resolveFormatPresetValues($candidate, $width);
                if ($base === $candidateValues['base'] && $title === $candidateValues['title'] && $lineHeight === round($candidateValues['line_height'], 2)) {
                    $preset = $candidate;
                    break;
                }
            }
        }

        if (!in_array($preset, ['compacto', 'normal', 'grande'], true)) {
            $preset = $width <= 58 ? 'compacto' : 'normal';
        }

        $presetValues = $this->resolveFormatPresetValues($preset, $width);
        $baseSize = max(8, min(18, (int) ($format['tamano_base'] ?? $presetValues['base'])));
        $titleSize = max($baseSize + 1, min(24, (int) ($format['tamano_titulo'] ?? $presetValues['title'])));
        $lineHeight = max(1.00, min(2.00, (float) ($format['altura_linea'] ?? $presetValues['line_height'])));
        $fontFamily = trim((string) ($format['familia_fuente'] ?? 'clean'));
        if (!in_array($fontFamily, ['mono', 'clean'], true)) {
            $fontFamily = 'clean';
        }
        $logoDefault = $width <= 58 ? 132 : 168;
        $logoMax = $width <= 58 ? 320 : 500;
        $logoWidth = max(48, min($logoMax, (int) ($format['logo_ancho_px'] ?? $logoDefault)));
        $config['formato'] = array_replace($format, [
            'preset_texto' => $preset,
            'tamano_base' => $baseSize,
            'tamano_titulo' => $titleSize,
            'altura_linea' => $lineHeight,
            'familia_fuente' => $fontFamily,
            'logo_ancho_px' => $logoWidth,
            'escala_logo' => 1.0,
        ]);
        $qrConfig = is_array($config['pie'] ?? null) ? $config['pie'] : [];
        $qrDefault = $width <= 58 ? 96 : 112;
        $qrMax = $width <= 58 ? 260 : 360;
        $config['pie'] = array_replace($qrConfig, [
            'tamano_qr' => max(72, min($qrMax, (int) ($qrConfig['tamano_qr'] ?? $qrDefault))),
        ]);

        return $config;
    }

    private function prepareLogoForEscpos(string $fullPath, int $maxWidth, int $canvasWidth, string $alignment, ?int $maxHeight = null): ?string
    {
        if (!extension_loaded('gd') || !is_file($fullPath)) {
            return null;
        }

        $source = $this->loadGdImageFromFile($fullPath);
        if ($source === null) {
            return null;
        }

        $tempPath = null;
        $flattened = null;
        $binary = null;
        $canvas = null;

        try {
            $trimmedSource = $this->trimLogoSourceImage($source);
            if ($trimmedSource !== null && $trimmedSource !== $source) {
                if (is_object($source) || is_resource($source)) {
                    imagedestroy($source);
                }
                $source = $trimmedSource;
            }

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            if ($sourceWidth <= 0 || $sourceHeight <= 0) {
                return null;
            }

            $maxHeight = $maxHeight !== null && $maxHeight > 0
                ? $maxHeight
                : $this->resolveLogoMaxHeight($maxWidth);
            $fitScale = min(
                $maxWidth / $sourceWidth,
                $maxHeight / $sourceHeight
            );
            $targetWidth = max(1, (int) round($sourceWidth * $fitScale));
            $targetHeight = max(1, (int) round($sourceHeight * $fitScale));
            $canvasWidth = max($targetWidth, $canvasWidth);

            $flattened = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($flattened === false) {
                return null;
            }

            $whiteBackground = imagecolorallocate($flattened, 255, 255, 255);
            imagefill($flattened, 0, 0, $whiteBackground);
            imagealphablending($flattened, true);
            imagesavealpha($flattened, false);
            imagecopyresampled(
                $flattened,
                $source,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $sourceWidth,
                $sourceHeight
            );

            imagefilter($flattened, IMG_FILTER_GRAYSCALE);
            imagefilter($flattened, IMG_FILTER_CONTRAST, -20);

            $binary = imagecreate($targetWidth, $targetHeight);
            if ($binary === false) {
                return null;
            }

            $white = imagecolorallocate($binary, 255, 255, 255);
            $black = imagecolorallocate($binary, 0, 0, 0);
            imagefill($binary, 0, 0, $white);

            for ($y = 0; $y < $targetHeight; $y++) {
                for ($x = 0; $x < $targetWidth; $x++) {
                    $rgb = imagecolorat($flattened, $x, $y);
                    $red = ($rgb >> 16) & 0xFF;
                    $green = ($rgb >> 8) & 0xFF;
                    $blue = $rgb & 0xFF;
                    $luminance = (int) round(($red * 0.299) + ($green * 0.587) + ($blue * 0.114));
                    imagesetpixel($binary, $x, $y, $luminance >= 186 ? $white : $black);
                }
            }

            $canvas = imagecreate($canvasWidth, $targetHeight);
            if ($canvas === false) {
                return null;
            }

            $canvasWhite = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $canvasWhite);

            $offsetX = match ($alignment) {
                'right' => max(0, $canvasWidth - $targetWidth),
                'center' => max(0, (int) floor(($canvasWidth - $targetWidth) / 2)),
                default => 0,
            };
            imagecopy($canvas, $binary, $offsetX, 0, 0, 0, $targetWidth, $targetHeight);

            $tempPath = tempnam(sys_get_temp_dir(), 'ticket-logo-');
            if ($tempPath === false) {
                return null;
            }

            $pngPath = $tempPath . '.png';
            if (!@rename($tempPath, $pngPath)) {
                @unlink($tempPath);
                $pngPath = $tempPath;
            }

            if (!imagepng($canvas, $pngPath, 9)) {
                @unlink($pngPath);
                return null;
            }

            return $pngPath;
        } finally {
            if (is_object($source) || is_resource($source)) {
                imagedestroy($source);
            }
            if (is_object($flattened) || is_resource($flattened)) {
                imagedestroy($flattened);
            }
            if (is_object($binary) || is_resource($binary)) {
                imagedestroy($binary);
            }
            if (is_object($canvas) || is_resource($canvas)) {
                imagedestroy($canvas);
            }
        }
    }

    private function resolveLogoMaxHeight(int $maxWidth): int
    {
        return max(120, (int) round($maxWidth * 2.20));
    }

    /**
     * Recorta margenes vacios/translucidos para que el tamano configurado del logo
     * afecte el contenido real y no el espacio en blanco del archivo.
     */
    private function trimLogoSourceImage($source)
    {
        if (!(is_object($source) || is_resource($source))) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($source, $x, $y);
                $alpha = ($rgb >> 24) & 0x7F;
                $red = ($rgb >> 16) & 0xFF;
                $green = ($rgb >> 8) & 0xFF;
                $blue = $rgb & 0xFF;
                $luminance = (int) round(($red * 0.299) + ($green * 0.587) + ($blue * 0.114));

                $hasInk = $alpha < 120 && $luminance < 250;
                if (!$hasInk) {
                    continue;
                }

                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }

        if ($maxX < 0 || $maxY < 0) {
            return $source;
        }

        $padding = 2;
        $cropX = max(0, $minX - $padding);
        $cropY = max(0, $minY - $padding);
        $cropWidth = ($maxX - $minX + 1) + ($padding * 2);
        $cropHeight = ($maxY - $minY + 1) + ($padding * 2);
        $crop = [
            'x' => $cropX,
            'y' => $cropY,
            'width' => max(1, min($width - $cropX, $cropWidth)),
            'height' => max(1, min($height - $cropY, $cropHeight)),
        ];
        $cropped = @imagecrop($source, $crop);

        return ($cropped === false || $cropped === null) ? $source : $cropped;
    }

    private function loadGdImageFromFile(string $path)
    {
        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'png' => @imagecreatefrompng($path),
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'gif' => @imagecreatefromgif($path),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
            default => $this->loadGdImageFromBinary($path),
        };
    }

    private function loadGdImageFromBinary(string $path)
    {
        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            return null;
        }

        return @imagecreatefromstring($contents) ?: null;
    }

    private function buildFileDataUri(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            return null;
        }

        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    private function storeTempDataUriImage(string $dataUri, string $prefix): ?string
    {
        if (!preg_match('/^data:(image\/[a-z0-9.+-]+);base64,(.+)$/i', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            return null;
        }

        $extension = match (strtolower($matches[1])) {
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => 'png',
        };

        $directory = storage_path('app/ticket-raster');
        if (!is_dir($directory) && !@mkdir($directory, 0777, true) && !is_dir($directory)) {
            return null;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $prefix . Str::uuid()->toString() . '.' . $extension;
        if (@file_put_contents($path, $binary) === false) {
            return null;
        }

        return $path;
    }

    private function isImageRowBlank($image, int $row, int $threshold = 248): bool
    {
        $width = imagesx($image);
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($image, $x, $row);
            $red = ($rgb >> 16) & 0xFF;
            $green = ($rgb >> 8) & 0xFF;
            $blue = $rgb & 0xFF;
            if ($red < $threshold || $green < $threshold || $blue < $threshold) {
                return false;
            }
        }

        return true;
    }

    private function isImageColumnBlank($image, int $column, int $top, int $bottom, int $threshold = 248): bool
    {
        for ($y = $top; $y <= $bottom; $y++) {
            $rgb = imagecolorat($image, $column, $y);
            $red = ($rgb >> 16) & 0xFF;
            $green = ($rgb >> 8) & 0xFF;
            $blue = $rgb & 0xFF;
            if ($red < $threshold || $green < $threshold || $blue < $threshold) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     * @param  array<string, mixed>|null  $sale
     * @return array<string, mixed>
     */
    private function resolveEquipoForDocument(?array $equipo, ?array $sale): array
    {
        $defaults = [
            'id' => null,
            'codigo' => 'POS',
            'nombre' => 'Equipo POS',
            'usa_impresora_termica' => false,
            'impresora_driver' => null,
            'impresora_nombre' => null,
            'impresora_host' => null,
            'impresora_puerto' => null,
            'ticket_plantilla_codigo' => 'ticket_58mm',
            'cash_close_ticket_plantilla_codigo' => 'cash_close_58mm',
        ];

        if (is_array($equipo) && $equipo !== []) {
            return array_replace($defaults, $equipo);
        }

        $equipoId = $sale !== null ? (int) ($sale['equipo_id'] ?? 0) : 0;
        if ($equipoId > 0) {
            $resolved = $this->equipoRegistry->resolveById($equipoId);
            if (is_array($resolved)) {
                return array_replace($defaults, $resolved);
            }
        }

        return $defaults;
    }

    /**
     * @param  array<string, mixed>  $equipo
     */
    private function resolveCashCloseTemplateCode(array $equipo): string
    {
        $configured = trim((string) ($equipo['cash_close_ticket_plantilla_codigo'] ?? ''));
        if (isset(self::TEMPLATE_MAP[$configured])) {
            return $configured;
        }

        $saleTemplate = trim((string) ($equipo['ticket_plantilla_codigo'] ?? 'ticket_58mm'));

        return str_contains($saleTemplate, '80')
            ? 'cash_close_80mm'
            : 'cash_close_58mm';
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCompany(): array
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return [
                'nombre_comercial' => 'Empresa',
                'razon_social' => '',
                'documento_fiscal' => '',
                'telefono_principal' => '',
                'telefono_secundario' => '',
                'email' => '',
                'sitio_web' => '',
                'ciudad' => '',
                'estado_region' => '',
                'pais' => 'Venezuela',
                'slogan' => '',
                'direccion_fiscal' => '',
                'logo_path' => null,
                'logo_url' => null,
                'logo_data_uri' => null,
            ];
        }

        $company = EmpresaConfiguracion::query()->firstOrCreate(
            ['codigo' => self::COMPANY_CODE],
            ['pais' => 'Venezuela', 'activo' => true]
        );
        $logoPath = trim((string) ($company->logo_path ?? ''));
        $normalizedLogo = $logoPath !== '' ? str_replace('\\', '/', $logoPath) : null;
        $logoFullPath = $normalizedLogo !== null ? public_path($normalizedLogo) : null;

        return [
            'nombre_comercial' => trim((string) ($company->nombre_comercial ?? '')),
            'razon_social' => trim((string) ($company->razon_social ?? '')),
            'documento_fiscal' => trim((string) ($company->documento_fiscal ?? '')),
            'telefono_principal' => trim((string) ($company->telefono_principal ?? '')),
            'telefono_secundario' => trim((string) ($company->telefono_secundario ?? '')),
            'email' => trim((string) ($company->email ?? '')),
            'sitio_web' => trim((string) ($company->sitio_web ?? '')),
            'ciudad' => trim((string) ($company->ciudad ?? '')),
            'estado_region' => trim((string) ($company->estado_region ?? '')),
            'pais' => trim((string) ($company->pais ?? 'Venezuela')),
            'slogan' => trim((string) ($company->slogan ?? '')),
            'direccion_fiscal' => trim((string) ($company->direccion_fiscal ?? '')),
            'logo_path' => $normalizedLogo,
            'logo_url' => $normalizedLogo !== null ? asset($normalizedLogo) : null,
            'logo_data_uri' => $logoFullPath !== null && is_file($logoFullPath) ? $this->buildFileDataUri($logoFullPath) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $company
     * @return array<string, mixed>
     */
    private function normalizeResolvedCompany(array $company): array
    {
        $resolved = array_replace($this->resolveCompany(), $company);
        $resolved['logo_data_uri'] = is_string($resolved['logo_data_uri'] ?? null) && $resolved['logo_data_uri'] !== ''
            ? trim((string) $resolved['logo_data_uri'])
            : null;

        return $resolved;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveTemplate(string $code): array
    {
        $resolvedCode = array_key_exists($code, self::TEMPLATE_MAP) ? $code : 'ticket_58mm';
        $meta = self::TEMPLATE_MAP[$resolvedCode];

        if (!Schema::hasTable('ticket_termico_plantillas')) {
            return [
                'codigo' => $resolvedCode,
                'nombre' => $meta['label'],
                'ancho_mm' => $meta['width'],
                'tipo_impresion' => 'windows_queue',
                'activa' => true,
                'configuracion' => $this->defaultTemplateConfig($meta['width'], (string) ($meta['context'] ?? 'sale')),
            ];
        }

        $template = TicketTermicoPlantilla::query()->firstOrCreate(
            ['codigo' => $resolvedCode],
            [
                'nombre' => $meta['label'],
                'ancho_mm' => $meta['width'],
                'tipo_impresion' => 'windows_queue',
                'activa' => true,
                'configuracion_json' => $this->defaultTemplateConfig($meta['width'], (string) ($meta['context'] ?? 'sale')),
            ]
        );
        $width = (int) ($template->ancho_mm ?: $meta['width']);
        $config = array_replace_recursive(
            $this->defaultTemplateConfig($width, (string) ($meta['context'] ?? 'sale')),
            is_array($template->configuracion_json) ? $template->configuracion_json : []
        );
        $config = $this->normalizeTemplateFormatForRuntime($config, $width);

        return [
            'codigo' => trim((string) $template->codigo),
            'nombre' => trim((string) $template->nombre),
            'ancho_mm' => $width,
            'tipo_impresion' => trim((string) $template->tipo_impresion),
            'activa' => (bool) $template->activa,
            'configuracion' => $config,
        ];
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    private function normalizeResolvedTemplate(array $template): array
    {
        $code = trim((string) ($template['codigo'] ?? 'ticket_58mm'));
        $meta = self::TEMPLATE_MAP[$code] ?? self::TEMPLATE_MAP['ticket_58mm'];
        $width = max(58, (int) ($template['ancho_mm'] ?? $meta['width']));
        $config = array_replace_recursive(
            $this->defaultTemplateConfig($width, (string) ($meta['context'] ?? 'sale')),
            is_array($template['configuracion'] ?? null) ? $template['configuracion'] : []
        );
        $config = $this->normalizeTemplateFormatForRuntime($config, $width);

        return [
            'codigo' => $code,
            'nombre' => trim((string) ($template['nombre'] ?? $meta['label'])),
            'ancho_mm' => $width,
            'tipo_impresion' => trim((string) ($template['tipo_impresion'] ?? 'windows_queue')),
            'activa' => !array_key_exists('activa', $template) || (bool) ($template['activa'] ?? true),
            'configuracion' => $config,
        ];
    }

    /**
     * @param  array<string, mixed>  $equipo
     * @return array<string, mixed>
     */
    public function inspectPrinterTarget(array $equipo, int $templateWidth = 58): array
    {
        $enabled = (bool) ($equipo['usa_impresora_termica'] ?? false);
        $driver = trim((string) ($equipo['impresora_driver'] ?? ''));
        $printerWidth = ((int) ($equipo['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58;
        $templateWidth = $templateWidth === 80 ? 80 : 58;
        $name = trim((string) ($equipo['impresora_nombre'] ?? ''));
        $host = trim((string) ($equipo['impresora_host'] ?? ''));
        $port = isset($equipo['impresora_puerto']) ? (int) $equipo['impresora_puerto'] : null;
        $items = [];

        if (!$enabled) {
            return [
                'ready' => false,
                'driver_supported' => false,
                'target_found' => null,
                'raw' => null,
                'template_matches' => true,
                'summary' => 'Impresion termica desactivada.',
                'items' => [
                    [
                        'label' => 'Estado',
                        'value' => 'Desactivada',
                        'status' => 'warn',
                    ],
                ],
            ];
        }

        $items[] = [
            'label' => 'Driver',
            'value' => self::DRIVER_LABELS[$driver] ?? ($driver !== '' ? Str::headline($driver) : 'Sin configurar'),
            'status' => in_array($driver, ['windows_queue', 'escpos_red'], true) ? 'ok' : 'error',
        ];

        if (!in_array($driver, ['windows_queue', 'escpos_red'], true)) {
            $items[] = [
                'label' => 'Destino',
                'value' => 'Solo se permiten Cola Windows RAW o ESC/POS por red.',
                'status' => 'error',
            ];

            return [
                'ready' => false,
                'driver_supported' => false,
                'target_found' => false,
                'raw' => null,
                'template_matches' => $printerWidth === $templateWidth,
                'summary' => 'El driver configurado ya no es valido para tickets termicos.',
                'items' => $items,
            ];
        }

        $targetFound = null;
        $raw = null;

        if ($driver === 'windows_queue') {
            if ($name === '') {
                $items[] = [
                    'label' => 'Cola Windows',
                    'value' => 'No configurada',
                    'status' => 'error',
                ];
            } else {
                $probe = $this->probeWindowsQueue($name);
                $targetFound = $probe['found'];
                $raw = $probe['raw'];
                $items[] = [
                    'label' => 'Cola Windows',
                    'value' => $probe['display_name'] !== '' ? $probe['display_name'] : $name,
                    'status' => $probe['found'] ? 'ok' : 'error',
                ];
                $items[] = [
                    'label' => 'Modo datos',
                    'value' => $probe['raw'] === true
                        ? 'RAW'
                        : ($probe['raw'] === false ? ('No RAW' . ($probe['datatype'] !== '' ? ' | ' . $probe['datatype'] : '')) : 'Sin verificar'),
                    'status' => $probe['raw'] === true ? 'ok' : 'error',
                ];

                if (!$probe['found'] && $probe['error'] !== '') {
                    $items[] = [
                        'label' => 'Detalle cola',
                        'value' => $probe['error'],
                        'status' => 'error',
                    ];
                } elseif ($probe['found']) {
                    $detail = trim(implode(' | ', array_filter([
                        trim((string) ($probe['driver_name'] ?? '')),
                        trim((string) ($probe['port_name'] ?? '')),
                    ])));
                    if ($detail !== '') {
                        $items[] = [
                            'label' => 'Detalle cola',
                            'value' => $detail,
                            'status' => 'info',
                        ];
                    }
                }
            }
        }

        if ($driver === 'escpos_red') {
            $targetFound = $host !== '' && $port !== null && $port > 0;
            $items[] = [
                'label' => 'Host/IP',
                'value' => $host !== '' ? $host : 'Sin configurar',
                'status' => $host !== '' ? 'ok' : 'error',
            ];
            $items[] = [
                'label' => 'Puerto',
                'value' => $port !== null && $port > 0 ? (string) $port : 'Sin configurar',
                'status' => $port !== null && $port > 0 ? 'ok' : 'error',
            ];
        }

        $templateMatches = $printerWidth === $templateWidth;
        $items[] = [
            'label' => 'Ancho',
            'value' => sprintf('Equipo %s mm | Plantilla %s mm', $printerWidth, $templateWidth),
            'status' => $templateMatches ? 'ok' : 'error',
        ];

        $ready = true;
        $firstError = '';
        foreach ($items as $item) {
            if (($item['status'] ?? '') !== 'error') {
                continue;
            }

            $ready = false;
            if ($firstError === '') {
                $firstError = trim((string) ($item['value'] ?? ''));
            }
        }

        $summary = $ready
            ? ($driver === 'escpos_red'
                ? 'Impresora ESC/POS por red lista para impresion directa.'
                : 'Cola Windows RAW lista para impresion directa.')
            : ($firstError !== '' ? $firstError : 'La configuracion tecnica de la impresora requiere ajustes.');

        return [
            'ready' => $ready,
            'driver_supported' => true,
            'target_found' => $targetFound,
            'raw' => $raw,
            'template_matches' => $templateMatches,
            'summary' => $summary,
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $equipo
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    private function normalizePrinterConfig(array $equipo, array $template): array
    {
        $enabled = (bool) ($equipo['usa_impresora_termica'] ?? false);
        $driver = trim((string) ($equipo['impresora_driver'] ?? ''));
        $name = trim((string) ($equipo['impresora_nombre'] ?? ''));
        $host = trim((string) ($equipo['impresora_host'] ?? ''));
        $port = isset($equipo['impresora_puerto']) ? (int) $equipo['impresora_puerto'] : null;
        $templateCode = trim((string) ($equipo['ticket_plantilla_codigo'] ?? ''));
        $printerWidth = (int) ($equipo['impresora_ancho_mm'] ?? 58);
        $normalizedPrinterWidth = $printerWidth === 80 ? 80 : 58;
        $templateWidth = max(58, (int) ($template['ancho_mm'] ?? 58));
        $issues = [];
        $inspection = $this->inspectPrinterTarget($equipo, $templateWidth);

        if ($enabled && $driver === '') {
            $issues[] = 'Debes seleccionar el driver de impresion del equipo POS.';
        }
        if ($enabled && $templateCode === '') {
            $issues[] = 'Debes asignar una plantilla termica al equipo POS.';
        }
        if ($enabled && !in_array($driver, ['windows_queue', 'escpos_red'], true)) {
            $issues[] = 'El equipo POS debe usar Cola Windows RAW o ESC/POS por red para tickets termicos.';
        }
        if ($enabled && $driver === 'windows_queue' && $name === '') {
            $issues[] = 'Debes indicar el nombre de la cola de impresion o la impresora compartida.';
        }
        if ($enabled && $driver === 'escpos_red' && $host === '') {
            $issues[] = 'Debes indicar la IP o el host de la impresora ESC/POS.';
        }
        if ($enabled && $driver === 'escpos_red' && ($port === null || $port <= 0)) {
            $issues[] = 'Debes indicar el puerto TCP de la impresora ESC/POS.';
        }
        if ($enabled && $templateWidth !== $normalizedPrinterWidth) {
            $issues[] = 'La plantilla asignada no coincide con el ancho fisico configurado para la impresora del equipo.';
        }
        if ($enabled && $driver === 'windows_queue' && ($inspection['target_found'] ?? null) === false) {
            $issues[] = 'La cola Windows configurada no existe o no pudo consultarse desde el servidor.';
        }
        if ($enabled && $driver === 'windows_queue' && ($inspection['raw'] ?? null) === false) {
            $issues[] = 'La cola Windows configurada debe trabajar en modo RAW para imprimir tickets termicos.';
        }

        return [
            'enabled' => $enabled,
            'is_ready' => $enabled && $issues === [],
            'issues' => $issues,
            'driver' => $driver,
            'driver_label' => self::DRIVER_LABELS[$driver] ?? ($driver !== '' ? Str::headline($driver) : 'Sin driver'),
            'name' => $name,
            'host' => $host,
            'port' => $port,
            'paper_width_mm' => $normalizedPrinterWidth,
            'template_code' => $templateCode !== '' ? $templateCode : (string) ($template['codigo'] ?? 'ticket_58mm'),
            'inspection' => $inspection,
        ];
    }

    /**
     * @return array{found:bool,raw:?bool,datatype:string,display_name:string,driver_name:string,port_name:string,error:string}
     */
    private function probeWindowsQueue(string $destination): array
    {
        $parsed = $this->parseWindowsQueueDestination($destination);
        $printerName = trim((string) ($parsed['name'] ?? ''));
        $computerName = trim((string) ($parsed['computer'] ?? ''));
        $displayName = trim((string) ($parsed['display'] ?? $destination));

        if ($printerName === '') {
            return [
                'found' => false,
                'raw' => null,
                'datatype' => '',
                'display_name' => $displayName,
                'driver_name' => '',
                'port_name' => '',
                'error' => 'No se pudo interpretar la cola Windows configurada.',
            ];
        }

        if (!function_exists('exec')) {
            return [
                'found' => false,
                'raw' => null,
                'datatype' => '',
                'display_name' => $displayName,
                'driver_name' => '',
                'port_name' => '',
                'error' => 'PHP no tiene habilitada la ejecucion de comandos para validar la cola Windows.',
            ];
        }

        $params = '$params = @{ Name = \'' . str_replace("'", "''", $printerName) . '\' };';
        if ($computerName !== '') {
            $params .= '$params[\'ComputerName\'] = \'' . str_replace("'", "''", $computerName) . '\';';
        }

        $command = <<<'PS'
$ErrorActionPreference = 'Stop';
$ProgressPreference = 'SilentlyContinue';
PS;
        $command .= $params;
        $command .= <<<'PS'
$printer = Get-Printer @params | Select-Object -First 1 Name, DriverName, PortName, Datatype, PrinterStatus;
if ($null -eq $printer) {
    throw 'PRINTER_NOT_FOUND';
}
$printer | ConvertTo-Json -Compress
PS;

        $result = $this->runPowershellCommand($command);
        if (!$result['ok']) {
            return [
                'found' => false,
                'raw' => null,
                'datatype' => '',
                'display_name' => $displayName,
                'driver_name' => '',
                'port_name' => '',
                'error' => $result['message'] !== '' ? $result['message'] : 'No se pudo consultar la cola Windows.',
            ];
        }

        $payload = json_decode($result['output'], true);
        if (!is_array($payload)) {
            return [
                'found' => false,
                'raw' => null,
                'datatype' => '',
                'display_name' => $displayName,
                'driver_name' => '',
                'port_name' => '',
                'error' => 'La consulta de la cola Windows devolvio una respuesta invalida.',
            ];
        }

        $datatype = trim((string) ($payload['Datatype'] ?? ''));

        return [
            'found' => true,
            'raw' => Str::upper($datatype) === 'RAW',
            'datatype' => $datatype,
            'display_name' => trim((string) ($payload['Name'] ?? $displayName)),
            'driver_name' => trim((string) ($payload['DriverName'] ?? '')),
            'port_name' => trim((string) ($payload['PortName'] ?? '')),
            'error' => '',
        ];
    }

    /**
     * @return array{computer:string,name:string,display:string}
     */
    private function parseWindowsQueueDestination(string $destination): array
    {
        $normalized = trim($destination);
        if ($normalized === '') {
            return ['computer' => '', 'name' => '', 'display' => ''];
        }

        if (preg_match('#^smb://([^/]+)/(.+)$#i', $normalized, $matches) === 1) {
            return [
                'computer' => trim((string) $matches[1]),
                'name' => trim(str_replace('/', '\\', (string) $matches[2])),
                'display' => $normalized,
            ];
        }

        if (preg_match('/^\\\\\\\\([^\\\\]+)\\\\(.+)$/', $normalized, $matches) === 1) {
            return [
                'computer' => trim((string) $matches[1]),
                'name' => trim((string) $matches[2]),
                'display' => $normalized,
            ];
        }

        return [
            'computer' => '',
            'name' => $normalized,
            'display' => $normalized,
        ];
    }

    /**
     * @return array{ok:bool,output:string,message:string}
     */
    private function runPowershellCommand(string $script): array
    {
        $encoded = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
        $command = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand '
            . escapeshellarg($encoded)
            . ' 2>&1';

        $output = [];
        $exitCode = 1;
        @exec($command, $output, $exitCode);
        $stdout = $this->normalizeConsoleText(implode("\n", $output));
        $structuredOutput = '';
        foreach (array_reverse($output) as $line) {
            $trimmed = trim((string) $line);
            if ($trimmed === '') {
                continue;
            }

            if (
                (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}'))
                || (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']'))
            ) {
                $structuredOutput = $trimmed;
                break;
            }
        }

        return [
            'ok' => $exitCode === 0,
            'output' => $structuredOutput !== '' ? $structuredOutput : $stdout,
            'message' => $exitCode === 0 ? '' : ($stdout !== '' ? $stdout : 'La consulta PowerShell no pudo ejecutarse.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function resolveDirectPrintEnvironmentIssue(array $document): ?string
    {
        $printer = is_array($document['printer'] ?? null) ? $document['printer'] : [];
        $driver = trim((string) ($printer['driver'] ?? ''));
        if ($driver === '' || $driver === 'browser') {
            return null;
        }

        if ($driver === 'windows_queue') {
            if (PHP_OS_FAMILY !== 'Windows') {
                return 'La Cola Windows RAW solo puede ejecutarse desde un servidor Windows.';
            }

            if (!function_exists('exec')) {
                return 'PHP no tiene habilitada la funcion exec() para usar la Cola Windows RAW.';
            }
        }

        if (!class_exists(\IntlBreakIterator::class)) {
            return 'La impresion directa requiere la extension intl activa en el PHP del servidor web. Reinicia Apache/PHP y vuelve a probar.';
        }

        return null;
    }

    private function sendImageToWindowsPrinter(string $pngPath, string $printerName, int $paperWidthMm): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            throw new RuntimeException('La Cola Windows RAW solo puede ejecutarse desde un servidor Windows.');
        }

        if (!function_exists('exec')) {
            throw new RuntimeException('PHP no tiene habilitada la funcion exec() para usar la Cola Windows RAW.');
        }

        $scriptPath = base_path('scripts/print-thermal-image.ps1');
        if (!is_file($scriptPath)) {
            throw new RuntimeException('No existe el script de impresion Windows requerido para esta cola.');
        }

        $command = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass'
            . ' -File ' . escapeshellarg($scriptPath)
            . ' -ImagePath ' . escapeshellarg($pngPath)
            . ' -PrinterName ' . escapeshellarg($printerName)
            . ' -PaperWidthMm ' . (int) max(58, $paperWidthMm)
            . ' 2>&1';

        $output = [];
        $exitCode = 1;
        @exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            $errorOutput = $this->normalizeConsoleText(implode(' | ', $output));
            throw new RuntimeException(
                'La cola Windows rechazo la impresion del ticket. '
                . trim($errorOutput)
            );
        }

        Log::info('Impresion termica: ticket raster enviado a cola Windows.', [
            'printer' => $printerName,
            'paper_width_mm' => $paperWidthMm,
            'script' => $scriptPath,
        ]);
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function finalizeDispatchResponse(array $response): array
    {
        return $this->sanitizeForJson($response);
    }

    private function normalizeConsoleText(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        if (mb_check_encoding($text, 'UTF-8')) {
            return preg_replace('/[^\P{C}\t\r\n]+/u', '', $text) ?? $text;
        }

        $supported = array_map(static fn ($encoding) => strtolower((string) $encoding), mb_list_encodings());
        $candidates = ['UTF-8', 'Windows-1252', 'IBM850', 'IBM437', 'ISO-8859-1'];
        $fromEncodings = array_values(array_filter(
            $candidates,
            static fn (string $encoding): bool => in_array(strtolower($encoding), $supported, true)
        ));

        if ($fromEncodings !== []) {
            $converted = @mb_convert_encoding($text, 'UTF-8', $fromEncodings);
            if (is_string($converted) && $converted !== '') {
                return preg_replace('/[^\P{C}\t\r\n]+/u', '', $converted) ?? $converted;
            }
        }

        $fallback = @iconv('Windows-1252', 'UTF-8//IGNORE', $text);
        if (is_string($fallback) && $fallback !== '') {
            return preg_replace('/[^\P{C}\t\r\n]+/u', '', $fallback) ?? $fallback;
        }

        return preg_replace('/[^\x20-\x7E\r\n\t]/', '', $text) ?? '';
    }

    private function sanitizeForJson(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->normalizeConsoleText($value);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->sanitizeForJson($item);
            }
        }

        return $value;
    }

    private function safeFinalizeConnector(mixed $connector): void
    {
        if (!is_object($connector) || !method_exists($connector, 'finalize')) {
            return;
        }

        try {
            $connector->finalize();
        } catch (Throwable) {
            // Ignore cleanup failures.
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadSaleHead(int $saleId): ?array
    {
        $hasSaleRate = Schema::hasColumn('ventas', 'tasa_valor_aplicada');
        $hasEquipoId = Schema::hasColumn('ventas', 'equipo_id');
        $query = DB::table('ventas as v')
            ->leftJoin('clientes as c', 'c.id', '=', 'v.cliente_id')
            ->leftJoin('sucursales as s', 's.id', '=', 'v.sucursal_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.usuario_id')
            ->leftJoin('tasas_cambio as t', 't.id', '=', 'v.tasa_id')
            ->where('v.id', '=', $saleId)
            ->select([
                'v.id',
                'v.documento_numero',
                'v.tipo_documento',
                'v.fecha',
                'v.subtotal',
                'v.iva',
                'v.igtf',
                'v.total',
                'v.moneda',
                'v.tasa_id',
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
                'c.rif as cliente_rif',
                'c.razon_social as cliente_nombre',
                'u.username as usuario_username',
                'u.first_name as usuario_first_name',
                'u.last_name as usuario_last_name',
                't.moneda_origen as tasa_origen',
                't.moneda_destino as tasa_destino',
                't.valor as tasa_valor',
            ]);
        if ($hasEquipoId) {
            $query->addSelect('v.equipo_id');
        }
        if ($hasSaleRate) {
            $query->addSelect('v.tasa_valor_aplicada');
        }

        $row = $query->first();
        if ($row === null) {
            return null;
        }

        $currency = $this->normalizeCurrency($row->moneda ?? 'VES');
        $appliedRate = $hasSaleRate && $row->tasa_valor_aplicada !== null
            ? (float) $row->tasa_valor_aplicada
            : $this->resolveRateToVes((float) ($row->tasa_valor ?? 0), $row->tasa_origen ?? null, $row->tasa_destino ?? null, $currency);
        $usdRate = $this->resolveUsdRateToVes($row);
        $total = round((float) ($row->total ?? 0), 2);
        $totalVes = $currency === 'VES'
            ? $total
            : ($appliedRate > 0 ? round($total * $appliedRate, 2) : 0.0);
        $totalUsd = $currency === 'USD'
            ? $total
            : ($usdRate > 0 ? round($totalVes / $usdRate, 2) : null);

        $customer = trim((string) ($row->cliente_nombre ?? ''));
        $customerRif = trim((string) ($row->cliente_rif ?? ''));
        $customerLabel = trim(($customerRif !== '' ? $customerRif . ' | ' : '') . $customer);
        if ($customerLabel === '') {
            $customerLabel = 'Cliente no disponible';
        }

        $userLabel = trim((string) (($row->usuario_first_name ?? '') . ' ' . ($row->usuario_last_name ?? '')));
        if ($userLabel === '') {
            $userLabel = trim((string) ($row->usuario_username ?? ''));
        }
        if ($userLabel === '') {
            $userLabel = 'Sistema';
        }

        return [
            'id' => (int) $row->id,
            'equipo_id' => $hasEquipoId && $row->equipo_id !== null ? (int) $row->equipo_id : null,
            'documento_numero' => trim((string) ($row->documento_numero ?? '')),
            'tipo_documento' => trim((string) ($row->tipo_documento ?? 'ticket')),
            'fecha_label' => $row->fecha
                ? $this->formatTicketDateTime((string) $row->fecha, (string) config('app.display_timezone', 'America/Caracas'))
                : '',
            'subtotal' => round((float) ($row->subtotal ?? 0), 2),
            'iva' => round((float) ($row->iva ?? 0), 2),
            'igtf' => round((float) ($row->igtf ?? 0), 2),
            'total' => $total,
            'moneda' => $currency,
            'tasa_id' => $row->tasa_id !== null ? (int) $row->tasa_id : null,
            'applied_rate' => $appliedRate > 0 ? $appliedRate : null,
            'usd_rate_to_ves' => $usdRate > 0 ? $usdRate : null,
            'total_ves' => $totalVes,
            'total_usd' => $totalUsd,
            'sucursal_label' => trim((string) (($row->sucursal_codigo ?? '') . ' | ' . ($row->sucursal_nombre ?? '')), ' |'),
            'cliente_label' => $customerLabel,
            'usuario_label' => $userLabel,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadSaleItems(int $saleId): array
    {
        return DB::table('ventas_detalle')
            ->where('venta_id', '=', $saleId)
            ->orderBy('id')
            ->get([
                'sku',
                'descripcion',
                'cantidad',
                'precio_unitario',
                'descuento',
                'total',
            ])
            ->map(static function (object $row): array {
                $qty = round((float) ($row->cantidad ?? 0), 4);
                $lineTotal = round((float) ($row->total ?? 0), 2);
                $baseUnitPrice = round((float) ($row->precio_unitario ?? 0), 2);
                $displayUnitPrice = $qty > 0
                    ? round($lineTotal / $qty, 2)
                    : $baseUnitPrice;

                return [
                    'sku' => trim((string) ($row->sku ?? '')),
                    'name' => trim((string) ($row->descripcion ?? 'Item')),
                    'qty' => $qty,
                    'qty_label' => self::formatQuantity($qty),
                    'unit_price' => $baseUnitPrice,
                    'unit_price_display' => $displayUnitPrice,
                    'discount' => round((float) ($row->descuento ?? 0), 2),
                    'total' => $lineTotal,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $sale
     * @return array<string, mixed>|null
     */
    private function loadSaleCredit(int $saleId, array $sale): ?array
    {
        if (!Schema::hasTable('ventas_credito')) {
            return null;
        }

        $row = DB::table('ventas_credito')
            ->where('venta_id', '=', $saleId)
            ->first([
                'id',
                'venta_id',
                'total_usd',
                'abono_inicial_usd',
                'abonado_usd',
                'saldo_usd',
                'estado',
                'tasa_emision_usd_ves',
                'emitida_en',
                'pagada_en',
            ]);
        if ($row === null) {
            return null;
        }

        $status = trim((string) ($row->estado ?? 'vigente'));
        $totalUsd = round((float) ($row->total_usd ?? 0), 2);
        $paidUsd = round((float) ($row->abono_inicial_usd ?? $row->abonado_usd ?? 0), 2);
        $balanceUsd = round((float) ($row->saldo_usd ?? 0), 2);

        return [
            'id' => (int) $row->id,
            'venta_id' => (int) $row->venta_id,
            'estado' => $status,
            'estado_label' => match ($status) {
                'pagado' => 'Pagada',
                'anulada' => 'Anulada',
                default => 'Vigente',
            },
            'total_usd' => $totalUsd,
            'abono_inicial_usd' => $paidUsd,
            'abonado_usd' => round((float) ($row->abonado_usd ?? 0), 2),
            'saldo_usd' => $balanceUsd,
            'tasa_emision_usd_ves' => $row->tasa_emision_usd_ves !== null
                ? round((float) $row->tasa_emision_usd_ves, 2)
                : (isset($sale['usd_rate_to_ves']) ? round((float) $sale['usd_rate_to_ves'], 2) : null),
            'emitida_en_label' => $row->emitida_en ? $this->formatTicketDateTime((string) $row->emitida_en) : '',
            'pagada_en_label' => $row->pagada_en ? $this->formatTicketDateTime((string) $row->pagada_en) : '',
        ];
    }

    /**
     * @param  array<string, mixed>  $sale
     * @return array<string, mixed>
     */
    private function loadSaleMovements(int $saleId, array $sale): array
    {
        $hasMovementType = Schema::hasColumn('pagos', 'tipo_movimiento');
        $hasRateValue = Schema::hasColumn('pagos', 'tasa_valor_aplicada');
        $rows = DB::table('pagos as p')
            ->leftJoin('metodos_pago as m', 'm.id', '=', 'p.metodo_pago_id')
            ->leftJoin('tasas_cambio as t', 't.id', '=', 'p.tasa_id')
            ->where('p.venta_id', '=', $saleId)
            ->orderBy('p.id')
            ->get(
                array_values(array_unique(array_filter(array_merge(
                    [
                        'p.id',
                        'p.monto',
                        'p.moneda',
                        'p.referencia',
                        'p.tasa_id',
                        'm.nombre as metodo_nombre',
                        'm.tipo as metodo_tipo',
                        't.moneda_origen as tasa_origen',
                        't.moneda_destino as tasa_destino',
                        't.valor as tasa_valor',
                    ],
                    $hasMovementType ? ['p.tipo_movimiento'] : [],
                    $hasRateValue ? ['p.tasa_valor_aplicada'] : [],
                    Schema::hasColumn('metodos_pago', 'abre_gaveta') ? ['m.abre_gaveta'] : []
                ))))
            );

        $payments = [];
        $changes = [];
        $hasDrawerMovement = false;

        foreach ($rows as $row) {
            $currency = $this->normalizeCurrency($row->moneda ?? ($sale['moneda'] ?? 'VES'));
            $amount = round((float) ($row->monto ?? 0), 2);
            $movementType = $hasMovementType
                ? trim((string) ($row->tipo_movimiento ?? 'pago'))
                : 'pago';
            $movementRate = $hasRateValue && $row->tasa_valor_aplicada !== null
                ? (float) $row->tasa_valor_aplicada
                : $this->resolveRateToVes(
                    (float) ($row->tasa_valor ?? 0),
                    $row->tasa_origen ?? null,
                    $row->tasa_destino ?? null,
                    $currency
                );
            $amountVes = $this->resolveAmountToVes(
                $amount,
                $currency,
                $movementRate,
                isset($sale['usd_rate_to_ves']) ? (float) $sale['usd_rate_to_ves'] : null
            );
            $reference = trim((string) ($row->referencia ?? ''));
            $noteParts = [];
            if ($reference !== '') {
                $noteParts[] = 'Ref. ' . $reference;
            }
            if ($currency !== 'VES' && $amountVes !== null) {
                $noteParts[] = 'Eq. ' . $this->formatCurrencyDisplay($amountVes, 'VES');
            }
            $opensDrawer = Schema::hasColumn('metodos_pago', 'abre_gaveta')
                ? (bool) ($row->abre_gaveta ?? false)
                : trim((string) ($row->metodo_tipo ?? '')) === 'efectivo';
            $hasDrawerMovement = $hasDrawerMovement || $opensDrawer;

            $normalized = [
                'name' => trim((string) ($row->metodo_nombre ?? 'Metodo de pago')),
                'currency' => $currency,
                'amount' => $amount,
                'amount_ves' => $amountVes,
                'reference' => $reference,
                'note' => implode(' | ', $noteParts),
                'opens_drawer' => $opensDrawer,
            ];

            if ($movementType === 'cambio') {
                $changes[] = $normalized;
            } else {
                $payments[] = $normalized;
            }
        }

        return [
            'payments' => $payments,
            'changes' => $changes,
            'has_drawer_movement' => $hasDrawerMovement,
        ];
    }

    /**
     * @param  array<string, mixed>  $company
     * @param  array<string, mixed>  $template
     * @return array<int, array{type:string,value:string}>
     */
    private function buildHeaderLines(array $company, array $template): array
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $head = is_array($config['encabezado'] ?? null) ? $config['encabezado'] : [];
        $lines = [];

        if ((bool) ($head['mostrar_nombre_comercial'] ?? true) && trim((string) ($company['nombre_comercial'] ?? '')) !== '') {
            $lines[] = ['type' => 'title', 'value' => trim((string) $company['nombre_comercial'])];
        }
        if ((bool) ($head['mostrar_razon_social'] ?? false) && trim((string) ($company['razon_social'] ?? '')) !== '') {
            $lines[] = ['type' => 'text', 'value' => trim((string) $company['razon_social'])];
        }
        if ((bool) ($head['mostrar_documento_fiscal'] ?? true) && trim((string) ($company['documento_fiscal'] ?? '')) !== '') {
            $lines[] = ['type' => 'text', 'value' => trim((string) $company['documento_fiscal'])];
        }
        if ((bool) ($head['mostrar_telefonos'] ?? false)) {
            $phones = trim(implode(' | ', array_values(array_filter([
                trim((string) ($company['telefono_principal'] ?? '')),
                trim((string) ($company['telefono_secundario'] ?? '')),
            ]))));
            if ($phones !== '') {
                $lines[] = ['type' => 'text', 'value' => $phones];
            }
        }
        if ((bool) ($head['mostrar_email'] ?? false) && trim((string) ($company['email'] ?? '')) !== '') {
            $lines[] = ['type' => 'text', 'value' => trim((string) $company['email'])];
        }
        if ((bool) ($head['mostrar_sitio_web'] ?? false) && trim((string) ($company['sitio_web'] ?? '')) !== '') {
            $lines[] = ['type' => 'text', 'value' => trim((string) $company['sitio_web'])];
        }
        if ((bool) ($head['mostrar_direccion'] ?? false) && trim((string) ($company['direccion_fiscal'] ?? '')) !== '') {
            $lines[] = ['type' => 'text', 'value' => trim((string) $company['direccion_fiscal'])];
        }
        if (trim((string) ($company['slogan'] ?? '')) !== '') {
            $lines[] = ['type' => 'accent', 'value' => trim((string) $company['slogan'])];
        }
        if (trim((string) ($head['linea_personalizada'] ?? '')) !== '') {
            $lines[] = ['type' => 'accent', 'value' => trim((string) $head['linea_personalizada'])];
        }

        return $lines;
    }

    private function normalizeWindowsDestination(string $value): string
    {
        $dest = trim($value);
        if ($dest === '') {
            return '';
        }

        if (Str::startsWith(Str::lower($dest), 'smb://')) {
            return 'smb://' . ltrim(substr($dest, 6), '/');
        }

        if (preg_match('/^\\\\\\\\([^\\\\]+)\\\\(.+)$/', $dest, $matches) === 1) {
            return 'smb://' . trim((string) $matches[1]) . '/' . str_replace('\\', '/', trim((string) $matches[2]));
        }

        if (preg_match('#^//([^/]+)/(.+)$#', $dest, $matches) === 1) {
            return 'smb://' . trim((string) $matches[1]) . '/' . trim((string) $matches[2]);
        }

        return $dest;
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function lineWidth(array $template): int
    {
        $widthMm = (int) ($template['ancho_mm'] ?? 58);
        $family = trim((string) data_get($template, 'configuracion.formato.familia_fuente', 'clean'));
        if ($widthMm <= 58) {
            return $family === 'mono' ? 42 : 32;
        }

        return $family === 'mono' ? 64 : 48;
    }

    private function buildSeparator(string $style, array $template): string
    {
        $size = $this->lineWidth($template);
        return match ($style) {
            'doble' => str_repeat('=', $size),
            'puntos' => str_repeat('.', $size),
            'simbolos' => $this->buildPatternSeparator($size, '*#'),
            'bloques' => str_repeat('#', $size),
            'espacio' => str_repeat(' ', $size),
            default => str_repeat('_', $size),
        };
    }

    private function buildPatternSeparator(int $size, string $pattern): string
    {
        $pattern = $pattern !== '' ? $pattern : '_';
        $output = '';
        while (mb_strlen($output) < $size) {
            $output .= $pattern;
        }

        return mb_substr($output, 0, $size);
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, int $width): array
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        if ($normalized === '') {
            return [];
        }

        $chunks = preg_split('/\n/u', $normalized) ?: [$normalized];
        $lines = [];

        foreach ($chunks as $chunk) {
            $line = '';
            foreach (preg_split('/\s+/u', trim((string) $chunk)) ?: [] as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;
                if (mb_strlen($candidate) <= $width) {
                    $line = $candidate;
                    continue;
                }

                if ($line !== '') {
                    $lines[] = $line;
                }

                while (mb_strlen($word) > $width) {
                    $lines[] = mb_substr($word, 0, $width);
                    $word = mb_substr($word, $width);
                }

                $line = $word;
            }

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines === [] ? [''] : $lines;
    }

    private function buildColumnsRow(string $left, string $right, int $width): string
    {
        $rightWidth = min(max(8, mb_strlen($right)), (int) floor($width * 0.45));
        $leftWidth = max(4, $width - $rightWidth - 1);
        $leftText = mb_strlen($left) > $leftWidth
            ? rtrim(mb_substr($left, 0, max(1, $leftWidth - 1))) . '...'
            : $left;

        return str_pad($leftText, $leftWidth) . ' ' . str_pad($right, $rightWidth, ' ', STR_PAD_LEFT);
    }

    private function resolvePrinterJustification(string $alignment): int
    {
        return match ($alignment) {
            'left' => Printer::JUSTIFY_LEFT,
            'right' => Printer::JUSTIFY_RIGHT,
            default => Printer::JUSTIFY_CENTER,
        };
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolveEscposFontMode(array $template): int
    {
        $family = trim((string) data_get($template, 'configuracion.formato.familia_fuente', 'clean'));

        return $family === 'mono' ? Printer::MODE_FONT_B : Printer::MODE_FONT_A;
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resetEscposBaseTextMode(Printer $printer, array $template): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $style = is_array($config['formato'] ?? null) ? $config['formato'] : [];

        $printer->setFont($this->resolveEscposFontMode($template) === Printer::MODE_FONT_B ? Printer::FONT_B : Printer::FONT_A);
        $printer->selectPrintMode($this->resolveEscposFontMode($template));
        $printer->setTextSize(1, 1);
        $printer->setLineSpacing($this->resolveEscposLineSpacing(
            trim((string) ($style['densidad'] ?? 'normal')),
            isset($style['altura_linea']) ? (float) $style['altura_linea'] : null
        ));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function printConfiguredSeparator(Printer $printer, array $template): void
    {
        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $format = is_array($config['formato'] ?? null) ? $config['formato'] : [];
        $style = trim((string) ($format['estilo_separador'] ?? 'guiones'));

        if ($style === 'espacio') {
            $printer->feed();
            return;
        }

        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text($this->buildSeparator($style, $template) . "\n");
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function buildSeparatorPngBinary(array $template): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $config = is_array($template['configuracion'] ?? null) ? $template['configuracion'] : [];
        $format = is_array($config['formato'] ?? null) ? $config['formato'] : [];
        $style = trim((string) ($format['estilo_separador'] ?? 'guiones'));
        if ($style === 'espacio') {
            return null;
        }

        $width = $this->resolveLogoCanvasWidth($template);
        $height = 22;
        $image = imagecreate($width, $height);
        if ($image === false) {
            return null;
        }

        try {
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefill($image, 0, 0, $white);

            $middle = (int) floor($height / 2);
            if ($style === 'doble') {
                imagefilledrectangle($image, 0, max(2, $middle - 5), $width - 1, max(4, $middle - 3), $black);
                imagefilledrectangle($image, 0, min($height - 5, $middle + 3), $width - 1, min($height - 3, $middle + 5), $black);
            } elseif ($style === 'puntos') {
                for ($x = 4; $x < $width; $x += 10) {
                    imagefilledellipse($image, $x, $middle, 4, 4, $black);
                }
            } else {
                for ($x = 0; $x < $width; $x += 16) {
                    imagefilledrectangle($image, $x, $middle - 2, min($width - 1, $x + 11), $middle + 1, $black);
                }
            }

            ob_start();
            imagepng($image, null, 9);
            $png = ob_get_clean();

            return is_string($png) && $png !== '' ? $png : null;
        } finally {
            if (is_object($image) || is_resource($image)) {
                imagedestroy($image);
            }
        }
    }

    private function drawDashedRectangle($image, int $x, int $y, int $width, int $height, int $color): void
    {
        $dash = 7;
        $gap = 4;
        for ($offset = $x; $offset < $x + $width; $offset += $dash + $gap) {
            imageline($image, $offset, $y, min($x + $width - 1, $offset + $dash), $y, $color);
            imageline($image, $offset, $y + $height - 1, min($x + $width - 1, $offset + $dash), $y + $height - 1, $color);
        }
        for ($offset = $y; $offset < $y + $height; $offset += $dash + $gap) {
            imageline($image, $x, $offset, $x, min($y + $height - 1, $offset + $dash), $color);
            imageline($image, $x + $width - 1, $offset, $x + $width - 1, min($y + $height - 1, $offset + $dash), $color);
        }
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function buildMachineCodeBlockPngBinary(string $type, string $value, string $label, array $template): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $codeBinary = $type === 'barcode'
            ? $this->buildBarcodePngBinary($value, $template)
            : $this->buildQrPngBinary($value, $this->resolveQrPixelSize($template));
        if ($codeBinary === null || $codeBinary === '') {
            return null;
        }

        $codeImage = @imagecreatefromstring($codeBinary);
        if ($codeImage === false) {
            return null;
        }

        $font = $this->resolveEscposFontMode($template) === Printer::MODE_FONT_B ? 2 : 3;
        $fontWidth = imagefontwidth($font);
        $fontHeight = imagefontheight($font);
        $textLines = $this->wrapText($label, max(12, $this->lineWidth($template) - 4));
        $canvasWidth = $this->resolveLogoCanvasWidth($template);
        $paddingX = 14;
        $paddingY = 12;
        $innerGap = 8;
        $labelHeight = max(0, count($textLines)) * ($fontHeight + 3);
        $codeWidth = imagesx($codeImage);
        $codeHeight = imagesy($codeImage);
        $canvasHeight = ($paddingY * 2) + $codeHeight + ($labelHeight > 0 ? $innerGap + $labelHeight : 0);

        $image = imagecreate($canvasWidth, $canvasHeight);
        if ($image === false) {
            imagedestroy($codeImage);
            return null;
        }

        try {
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefill($image, 0, 0, $white);

            $this->drawDashedRectangle($image, 1, 1, $canvasWidth - 2, $canvasHeight - 2, $black);

            $codeX = max($paddingX, (int) floor(($canvasWidth - $codeWidth) / 2));
            imagecopy($image, $codeImage, $codeX, $paddingY, 0, 0, $codeWidth, $codeHeight);

            $textY = $paddingY + $codeHeight + $innerGap;
            foreach ($textLines as $line) {
                $text = trim($line);
                if ($text === '') {
                    continue;
                }
                $textWidth = strlen($text) * $fontWidth;
                $textX = max($paddingX, (int) floor(($canvasWidth - $textWidth) / 2));
                imagestring($image, $font, $textX, $textY, $text, $black);
                $textY += $fontHeight + 3;
            }

            ob_start();
            imagepng($image, null, 9);
            $png = ob_get_clean();

            return is_string($png) && $png !== '' ? $png : null;
        } finally {
            if (is_object($codeImage) || is_resource($codeImage)) {
                imagedestroy($codeImage);
            }
            if (is_object($image) || is_resource($image)) {
                imagedestroy($image);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function printMachineCodeBlock(Printer $printer, string $type, string $value, string $label, array $template): void
    {
        $binary = $this->buildMachineCodeBlockPngBinary($type, $value, $label, $template);
        if ($binary === null || $binary === '') {
            if ($type === 'barcode') {
                $this->printBarcode($printer, $value, $template);
            } else {
                $this->printQrImage($printer, $value, $template);
            }
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            foreach ($this->wrapText($label, max(12, $this->lineWidth($template) - 2)) as $line) {
                if ($line !== '') {
                    $printer->text($line . "\n");
                }
            }
            return;
        }

        $this->printBinaryPng($printer, $binary, 'ticket-code-block-');
    }

    private function printBinaryPng(Printer $printer, string $binary, string $prefix): bool
    {
        $sourcePath = $this->storeTempBinaryPng($binary, $prefix);
        if ($sourcePath === null || !is_file($sourcePath)) {
            return false;
        }

        try {
            $image = EscposImage::load($sourcePath, false);
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->bitImage($image);
            return true;
        } catch (Throwable $exception) {
            report($exception);
            return false;
        } finally {
            @unlink($sourcePath);
        }
    }

    private function resolveEscposLineSpacing(string $density, ?float $lineHeight = null): int
    {
        $base = match (trim($density)) {
            'compacta' => 24,
            'amplia' => 36,
            default => 30,
        };
        $factor = max(1.0, min(2.0, $lineHeight ?? 1.28));
        $scaled = (int) round($base * ($factor / 1.28));

        return max(20, min(72, $scaled));
    }

    /**
     * @param  array<string, mixed>  $template
     */
    private function resolvePostTicketFeedLines(array $template): int
    {
        $widthMm = (int) ($template['ancho_mm'] ?? 58);

        return $widthMm <= 58 ? 6 : 7;
    }

    private function normalizeCurrency(mixed $value): string
    {
        $currency = Str::upper(trim((string) $value));
        return $currency !== '' ? $currency : 'VES';
    }

    private function resolveRateToVes(float $value, mixed $origin, mixed $destination, string $currency): ?float
    {
        $rate = round($value, 2);
        if ($rate <= 0) {
            return null;
        }

        $from = $this->normalizeCurrency($origin);
        $to = $this->normalizeCurrency($destination);
        if ($currency === 'VES') {
            return 1.0;
        }
        if ($from === $currency && $to === 'VES') {
            return $rate;
        }
        if ($from === 'VES' && $to === $currency && $rate > 0) {
            return round(1 / $rate, 2);
        }

        return $rate;
    }

    private function resolveUsdRateToVes(object $row): ?float
    {
        $rate = round((float) ($row->tasa_valor_aplicada ?? $row->tasa_valor ?? 0), 2);
        $origin = $this->normalizeCurrency($row->tasa_origen ?? 'USD');
        $destination = $this->normalizeCurrency($row->tasa_destino ?? 'VES');

        if ($origin === 'USD' && $destination === 'VES' && $rate > 0) {
            return $rate;
        }
        if ($origin === 'VES' && $destination === 'USD' && $rate > 0) {
            return round(1 / $rate, 2);
        }

        return null;
    }

    private function resolveAmountToVes(float $amount, string $currency, ?float $movementRate, ?float $usdRate): ?float
    {
        if ($currency === 'VES') {
            return round($amount, 2);
        }
        if ($movementRate !== null && $movementRate > 0) {
            return round($amount * $movementRate, 2);
        }
        if ($currency === 'USD' && $usdRate !== null && $usdRate > 0) {
            return round($amount * $usdRate, 2);
        }

        return null;
    }

    private function nonEmptyText(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text !== '' ? $text : null;
    }

    private function formatTicketDateTime(string $value, ?string $sourceTimezoneName = null): string
    {
        $text = trim($value);
        if ($text === '') {
            return '';
        }

        $targetTimezoneName = trim((string) config('app.display_timezone', 'America/Caracas'));
        $sourceTimezoneName = trim((string) ($sourceTimezoneName ?? 'UTC'));
        try {
            $sourceTimezone = new \DateTimeZone($sourceTimezoneName !== '' ? $sourceTimezoneName : 'UTC');
        } catch (\Throwable) {
            $sourceTimezone = new \DateTimeZone('UTC');
        }
        try {
            $targetTimezone = new \DateTimeZone($targetTimezoneName !== '' ? $targetTimezoneName : 'America/Caracas');
        } catch (\Throwable) {
            $targetTimezone = new \DateTimeZone('America/Caracas');
        }

        foreach ([
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'd/m/Y h:i A',
            'd/m/Y h:i:s A',
        ] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $text, $sourceTimezone);
            if ($date instanceof \DateTimeImmutable) {
                return $date->setTimezone($targetTimezone)->format('d/m/Y h:i A');
            }
        }

        try {
            $date = new \DateTimeImmutable($text, $sourceTimezone);
            return $date->setTimezone($targetTimezone)->format('d/m/Y h:i A');
        } catch (\Throwable) {
            return $text;
        }
    }

    private function formatCompactAmount(float $amount, string $currency): string
    {
        return number_format($amount, 2, ',', '.') . ' ' . $currency;
    }

    private function formatCurrencyDisplay(float $amount, string $currency): string
    {
        return $currency . ' ' . number_format($amount, 2, ',', '.');
    }

    private static function formatQuantity(float $value): string
    {
        if (abs($value - round($value)) < 0.0001) {
            return number_format(round($value), 0, ',', '.');
        }

        return rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultTemplateConfig(int $width, string $context = 'sale'): array
    {
        if ($context === 'cash_close') {
            return $this->defaultCashCloseTemplateConfig($width);
        }

        $isSmall = $width <= 58;
        $preset = $isSmall ? 'compacto' : 'normal';
        $presetConfig = $this->resolveFormatPresetValues($preset, $width);

        return [
            'impresion' => [
                'copias' => 1,
                'auto_imprimir' => false,
                'abrir_gaveta' => false,
                'corte_final' => true,
                'etiqueta_copia' => 'COPIA',
            ],
            'encabezado' => [
                'mostrar_logo' => true,
                'alineacion' => 'center',
                'mostrar_nombre_comercial' => true,
                'mostrar_razon_social' => !$isSmall,
                'mostrar_documento_fiscal' => true,
                'mostrar_telefonos' => true,
                'mostrar_email' => false,
                'mostrar_sitio_web' => false,
                'mostrar_direccion' => true,
                'mostrar_sucursal' => true,
                'mostrar_fecha_hora' => true,
                'mostrar_numero_documento' => true,
                'linea_personalizada' => '',
            ],
            'detalle' => [
                'mostrar_cliente' => true,
                'mostrar_cajero' => true,
                'mostrar_sku' => !$isSmall,
                'mostrar_precio_unitario' => true,
                'mostrar_descuentos' => true,
                'mostrar_formas_pago' => true,
                'mostrar_cambio' => true,
                'mostrar_impuestos' => true,
                'mostrar_igtf' => true,
                'mostrar_totales_alternos' => true,
            ],
            'formato' => [
                'familia_fuente' => 'clean',
                'preset_texto' => $preset,
                'tamano_base' => $presetConfig['base'],
                'tamano_titulo' => $presetConfig['title'],
                'altura_linea' => $presetConfig['line_height'],
                'densidad' => $isSmall ? 'compacta' : 'normal',
                'estilo_separador' => 'guiones',
                'escala_logo' => 1.0,
            ],
            'pie' => [
                'mostrar_gracias' => true,
                'mensaje_gracias' => 'Gracias por su compra',
                'nota_legal' => '',
                'mostrar_qr' => false,
                'codigo_tipo' => 'qr',
                'texto_qr' => '',
                'tamano_qr' => $isSmall ? 96 : 112,
                'mostrar_linea_corte' => true,
                'mostrar_etiqueta_copia' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultCashCloseTemplateConfig(int $width): array
    {
        $isSmall = $width <= 58;

        return [
            'impresion' => [
                'copias' => 1,
                'auto_imprimir' => false,
                'abrir_gaveta' => false,
                'corte_final' => true,
                'etiqueta_copia' => 'CIERRE',
            ],
            'encabezado' => [
                'mostrar_logo' => true,
                'alineacion' => 'center',
                'mostrar_nombre_comercial' => true,
                'mostrar_razon_social' => !$isSmall,
                'mostrar_documento_fiscal' => true,
                'mostrar_telefonos' => false,
                'mostrar_email' => false,
                'mostrar_sitio_web' => false,
                'mostrar_direccion' => false,
                'mostrar_sucursal' => true,
                'mostrar_fecha_hora' => true,
                'mostrar_numero_documento' => true,
                'linea_personalizada' => 'Cierre de caja',
            ],
            'detalle' => [
                'mostrar_usuario_apertura' => true,
                'mostrar_usuario_cierre' => true,
                'mostrar_apertura' => true,
                'mostrar_totales_operacion' => true,
                'mostrar_totales_por_metodo' => true,
                'mostrar_arqueo' => true,
                'mostrar_facturas' => !$isSmall,
                'mostrar_observaciones' => true,
                'mostrar_diferencia' => true,
            ],
            'formato' => [
                'familia_fuente' => 'clean',
                'tamano_base' => $isSmall ? 10 : 11,
                'tamano_titulo' => $isSmall ? 13 : 15,
                'altura_linea' => $isSmall ? 1.22 : 1.28,
                'densidad' => $isSmall ? 'compacta' : 'normal',
                'estilo_separador' => 'guiones',
                'escala_logo' => $isSmall ? 0.72 : 0.92,
            ],
            'pie' => [
                'mostrar_gracias' => false,
                'mensaje_gracias' => '',
                'nota_legal' => 'Resumen generado al cerrar la caja.',
                'mostrar_qr' => false,
                'codigo_tipo' => 'qr',
                'texto_qr' => '',
                'tamano_qr' => $isSmall ? 96 : 112,
                'mostrar_linea_corte' => true,
                'mostrar_etiqueta_copia' => false,
            ],
        ];
    }
}
