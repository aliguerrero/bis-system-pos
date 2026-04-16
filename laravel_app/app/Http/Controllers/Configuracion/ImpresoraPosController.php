<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\TicketTermicoPlantilla;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImpresoraPosController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const DRIVER_LABELS = [
        'windows_queue' => 'Cola Windows RAW',
        'escpos_red' => 'ESC/POS por red',
    ];

    /**
     * @var array<string, string>
     */
    private const REPORT_MODE_LABELS = [
        'none' => 'No generar reporte',
        'pdf_view' => 'Abrir reporte PDF',
        'pdf_download' => 'Descargar reporte PDF',
        'excel_download' => 'Descargar reporte Excel (CSV)',
    ];

    /**
     * @var array<string, string>
     */
    private const REPORT_MODE_LEGACY_MAP = [
        'view' => 'pdf_view',
        'download' => 'pdf_download',
        'view_and_download' => 'pdf_download',
        'pdf' => 'pdf_view',
    ];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry,
        private readonly ThermalTicketPrintService $thermalTicketPrintService
    ) {
    }

    public function index(): View
    {
        return view('configuracion.impresoras-pos', [
            'equipos' => $this->loadEquipos(),
            'templates' => $this->loadTemplates(),
            'cashCloseTemplates' => $this->loadTemplates('cash_close_'),
            'driverOptions' => self::DRIVER_LABELS,
            'cashCloseReportModes' => self::REPORT_MODE_LABELS,
        ]);
    }

    public function update(Request $request, int $equipo): JsonResponse
    {
        if (!Schema::hasTable('pos_equipos')) {
            return response()->json([
                'ok' => false,
                'message' => 'La tabla de equipos POS no existe.',
            ], 409);
        }

        $templateRule = Schema::hasTable('ticket_termico_plantillas')
            ? Rule::exists('ticket_termico_plantillas', 'codigo')
            : 'nullable';

        $payload = $request->validate([
            'usa_impresora_termica' => ['nullable', 'boolean'],
            'impresora_driver' => ['nullable', Rule::in(array_keys(self::DRIVER_LABELS))],
            'impresora_ancho_mm' => ['nullable', Rule::in([58, 80, '58', '80'])],
            'ticket_plantilla_codigo' => ['nullable', 'string', 'max:60', $templateRule],
            'cash_close_ticket_plantilla_codigo' => ['nullable', 'string', 'max:60', $templateRule],
            'cash_close_auto_print' => ['nullable', 'boolean'],
            'cash_close_report_mode' => ['nullable', Rule::in(array_merge(
                array_keys(self::REPORT_MODE_LABELS),
                array_keys(self::REPORT_MODE_LEGACY_MAP)
            ))],
            'impresora_nombre' => ['nullable', 'string', 'max:120'],
            'impresora_host' => ['nullable', 'string', 'max:120'],
            'impresora_puerto' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ], [
            'impresora_driver.in' => 'El driver de impresora seleccionado no es valido.',
            'ticket_plantilla_codigo.exists' => 'La plantilla de ticket seleccionada no existe.',
            'cash_close_ticket_plantilla_codigo.exists' => 'La plantilla de cierre seleccionada no existe.',
            'impresora_puerto.min' => 'El puerto de impresora debe ser mayor a cero.',
            'impresora_puerto.max' => 'El puerto de impresora no puede exceder 65535.',
        ]);

        $enabled = (bool) ($payload['usa_impresora_termica'] ?? false);
        $driver = trim((string) ($payload['impresora_driver'] ?? ''));
        $printerWidth = ((int) ($payload['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58;
        $template = trim((string) ($payload['ticket_plantilla_codigo'] ?? ''));
        $cashCloseTemplate = trim((string) ($payload['cash_close_ticket_plantilla_codigo'] ?? ''));
        $cashCloseAutoPrint = (bool) ($payload['cash_close_auto_print'] ?? false);
        $cashCloseReportMode = $this->normalizeCashCloseReportMode($payload['cash_close_report_mode'] ?? '');
        $printerName = trim((string) ($payload['impresora_nombre'] ?? ''));
        $host = trim((string) ($payload['impresora_host'] ?? ''));
        $port = isset($payload['impresora_puerto']) ? (int) $payload['impresora_puerto'] : null;

        if ($enabled) {
            $errors = [];
            if ($driver === '') {
                $errors['impresora_driver'] = 'Debes seleccionar el tipo de impresora o conexion.';
            }
            if ($template === '') {
                $errors['ticket_plantilla_codigo'] = 'Debes indicar la plantilla de ticket que usara el equipo.';
            }
            if ($template !== '' && !$this->templateMatchesWidth($template, $printerWidth)) {
                $errors['ticket_plantilla_codigo'] = sprintf(
                    'La plantilla de venta seleccionada no corresponde a una impresora de %s mm.',
                    $printerWidth
                );
            }
            if ($cashCloseTemplate !== '' && !$this->templateMatchesWidth($cashCloseTemplate, $printerWidth)) {
                $errors['cash_close_ticket_plantilla_codigo'] = sprintf(
                    'La plantilla de cierre seleccionada no corresponde a una impresora de %s mm.',
                    $printerWidth
                );
            }
            if ($driver === 'windows_queue' && $printerName === '') {
                $errors['impresora_nombre'] = 'Indica el nombre de la cola o impresora instalada en Windows.';
            }
            if ($driver === 'escpos_red' && $host === '') {
                $errors['impresora_host'] = 'Indica la IP o host de la impresora ESC/POS.';
            }
            if ($driver === 'escpos_red' && ($port === null || $port <= 0)) {
                $errors['impresora_puerto'] = 'Indica el puerto TCP de la impresora ESC/POS.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        } else {
            $driver = '';
            $printerWidth = 58;
            $template = '';
            $cashCloseTemplate = '';
            $cashCloseAutoPrint = false;
            $cashCloseReportMode = 'none';
            $printerName = '';
            $host = '';
            $port = null;
        }

        $updated = $this->equipoRegistry->updatePrinterSettings(
            $equipo,
            [
                'usa_impresora_termica' => $enabled,
                'impresora_driver' => $driver,
                'impresora_ancho_mm' => $printerWidth,
                'ticket_plantilla_codigo' => $template,
                'cash_close_ticket_plantilla_codigo' => $cashCloseTemplate,
                'cash_close_auto_print' => $cashCloseAutoPrint,
                'cash_close_report_mode' => $cashCloseReportMode,
                'impresora_nombre' => $printerName,
                'impresora_host' => $host,
                'impresora_puerto' => $port,
            ],
            $request->user() ? (int) $request->user()->id : null
        );

        if ($updated === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo POS no existe o no pudo actualizarse.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion de impresora actualizada.',
            'data' => $this->normalizeEquipo($updated),
        ]);
    }

    public function test(Request $request, int $equipo): JsonResponse
    {
        $resolvedEquipo = $this->equipoRegistry->resolveById($equipo);
        if ($resolvedEquipo === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo POS solicitado no existe.',
            ], 404);
        }

        $document = $this->thermalTicketPrintService->buildTestDocument($resolvedEquipo);
        $printing = $this->thermalTicketPrintService->dispatchDocument(
            $document,
            route('config.printers.test.browser', ['equipo' => $equipo]),
            true
        );
        $status = ($printing['ok'] ?? false) ? 200 : 422;

        return response()->json([
            'ok' => (bool) ($printing['ok'] ?? false),
            'message' => $printing['message'] ?? 'No se pudo procesar la impresion de prueba.',
            'data' => [
                'printing' => $printing,
                'equipo' => $this->normalizeEquipo($resolvedEquipo),
            ],
        ], $status);
    }

    public function testBrowser(Request $request, int $equipo): View|JsonResponse
    {
        $resolvedEquipo = $this->equipoRegistry->resolveById($equipo);
        if ($resolvedEquipo === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo POS solicitado no existe.',
            ], 404);
        }

        return view('printing.thermal-ticket', [
            'document' => $this->thermalTicketPrintService->buildTestDocument($resolvedEquipo),
            'autoprint' => $request->boolean('autoprint'),
            'embedded' => $request->boolean('embedded'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadEquipos(): array
    {
        if (!Schema::hasTable('pos_equipos')) {
            return [];
        }

        $columns = array_flip(Schema::getColumnListing('pos_equipos'));
        $query = DB::table('pos_equipos as e')
            ->select([
                'e.id',
                'e.codigo',
                'e.nombre',
                'e.sucursal_id',
                'e.activo',
            ]);

        foreach ([
            'nombre_visible',
            'usa_impresora_termica',
            'impresora_driver',
            'impresora_ancho_mm',
            'impresora_nombre',
            'impresora_host',
            'impresora_puerto',
            'ticket_plantilla_codigo',
            'cash_close_ticket_plantilla_codigo',
            'cash_close_auto_print',
            'cash_close_report_mode',
        ] as $column) {
            if (isset($columns[$column])) {
                $query->addSelect('e.' . $column);
            }
        }

        if (Schema::hasTable('sucursales')) {
            $query->leftJoin('sucursales as s', 's.id', '=', 'e.sucursal_id');
            $query->addSelect([
                's.codigo as sucursal_codigo',
                's.nombre as sucursal_nombre',
            ]);
        }

        return $query
            ->orderByDesc('e.activo')
            ->orderBy('e.nombre')
            ->get()
            ->map(function (object $row): array {
                return $this->normalizeEquipo([
                    'id' => (int) $row->id,
                    'codigo' => trim((string) ($row->codigo ?? '')),
                    'nombre' => trim((string) ($row->nombre_visible ?? $row->nombre ?? '')),
                    'nombre_base' => trim((string) ($row->nombre ?? '')),
                    'sucursal_id' => $row->sucursal_id !== null ? (int) $row->sucursal_id : null,
                    'activo' => (bool) ($row->activo ?? true),
                    'usa_impresora_termica' => (bool) ($row->usa_impresora_termica ?? false),
                    'impresora_driver' => trim((string) ($row->impresora_driver ?? '')),
                    'impresora_ancho_mm' => ((int) ($row->impresora_ancho_mm ?? 58)) === 80 ? 80 : 58,
                    'impresora_nombre' => trim((string) ($row->impresora_nombre ?? '')),
                    'impresora_host' => trim((string) ($row->impresora_host ?? '')),
                    'impresora_puerto' => $row->impresora_puerto !== null ? (int) $row->impresora_puerto : null,
                    'ticket_plantilla_codigo' => trim((string) ($row->ticket_plantilla_codigo ?? '')),
                    'cash_close_ticket_plantilla_codigo' => trim((string) ($row->cash_close_ticket_plantilla_codigo ?? '')),
                    'cash_close_auto_print' => (bool) ($row->cash_close_auto_print ?? false),
                    'cash_close_report_mode' => trim((string) ($row->cash_close_report_mode ?? '')),
                    'sucursal_label' => trim((string) (($row->sucursal_codigo ?? '') . ' | ' . ($row->sucursal_nombre ?? '')), ' |'),
                ]);
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadTemplates(?string $codePrefix = null): array
    {
        if (!Schema::hasTable('ticket_termico_plantillas')) {
            $defaults = [
                ['codigo' => 'ticket_58mm', 'nombre' => 'Ticket 58 mm', 'ancho_mm' => 58, 'activa' => true],
                ['codigo' => 'ticket_80mm', 'nombre' => 'Ticket 80 mm', 'ancho_mm' => 80, 'activa' => true],
            ];
            if ($codePrefix === 'cash_close_') {
                return [
                    ['codigo' => 'cash_close_58mm', 'nombre' => 'Cierre de caja 58 mm', 'ancho_mm' => 58, 'activa' => true],
                    ['codigo' => 'cash_close_80mm', 'nombre' => 'Cierre de caja 80 mm', 'ancho_mm' => 80, 'activa' => true],
                ];
            }
            return $defaults;
        }

        return TicketTermicoPlantilla::query()
            ->when($codePrefix !== null && $codePrefix !== '', static function ($query) use ($codePrefix): void {
                $query->where('codigo', 'like', $codePrefix . '%');
            })
            ->orderByDesc('activa')
            ->orderBy('ancho_mm')
            ->orderBy('nombre')
            ->get(['codigo', 'nombre', 'ancho_mm', 'activa'])
            ->map(fn (TicketTermicoPlantilla $template): array => [
                'codigo' => trim((string) $template->codigo),
                'nombre' => trim((string) $template->nombre),
                'ancho_mm' => (int) $template->ancho_mm,
                'activa' => (bool) $template->activa,
                'label' => sprintf('%s | %s mm', trim((string) $template->nombre), (int) $template->ancho_mm),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $equipo
     * @return array<string, mixed>
     */
    private function normalizeEquipo(array $equipo): array
    {
        $enabled = !empty($equipo['usa_impresora_termica']);
        $driver = trim((string) ($equipo['impresora_driver'] ?? ''));
        $printerWidth = ((int) ($equipo['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58;
        $template = trim((string) ($equipo['ticket_plantilla_codigo'] ?? ''));
        $driverKey = $driver;
        $driverLabel = $driverKey !== ''
            ? (self::DRIVER_LABELS[$driverKey] ?? Str::headline($driverKey))
            : 'Sin driver';
        $printerName = trim((string) ($equipo['impresora_nombre'] ?? ''));
        $templateWidth = $this->templateWidthFromCode($template, $printerWidth);
        $diagnostico = $this->thermalTicketPrintService->inspectPrinterTarget([
            'usa_impresora_termica' => $enabled,
            'impresora_driver' => $driverKey,
            'impresora_ancho_mm' => $printerWidth,
            'impresora_nombre' => $printerName,
            'impresora_host' => trim((string) ($equipo['impresora_host'] ?? '')),
            'impresora_puerto' => isset($equipo['impresora_puerto']) && $equipo['impresora_puerto'] !== null ? (int) $equipo['impresora_puerto'] : null,
        ], $templateWidth);
        $printerSummary = 'Sin impresora configurada';

        if ($enabled) {
            $printerSummary = trim((string) ($diagnostico['summary'] ?? '')) !== ''
                ? trim((string) $diagnostico['summary'])
                : ($printerName !== '' ? $printerName : $driverLabel);
        }

        return [
            'id' => (int) ($equipo['id'] ?? 0),
            'codigo' => trim((string) ($equipo['codigo'] ?? '')),
            'nombre' => trim((string) ($equipo['nombre'] ?? $equipo['nombre_base'] ?? '')),
            'nombre_base' => trim((string) ($equipo['nombre_base'] ?? $equipo['nombre'] ?? '')),
            'sucursal_id' => isset($equipo['sucursal_id']) && $equipo['sucursal_id'] !== null ? (int) $equipo['sucursal_id'] : null,
            'sucursal_label' => trim((string) ($equipo['sucursal_label'] ?? '')) !== '' ? trim((string) $equipo['sucursal_label']) : 'Sin sucursal',
            'activo' => !array_key_exists('activo', $equipo) || (bool) $equipo['activo'],
            'usa_impresora_termica' => $enabled,
            'impresora_driver' => $driverKey,
            'impresora_driver_label' => $driverLabel,
            'impresora_ancho_mm' => $printerWidth,
            'impresora_nombre' => $printerName,
            'impresora_host' => trim((string) ($equipo['impresora_host'] ?? '')),
            'impresora_puerto' => isset($equipo['impresora_puerto']) && $equipo['impresora_puerto'] !== null ? (int) $equipo['impresora_puerto'] : null,
            'ticket_plantilla_codigo' => $template,
            'cash_close_ticket_plantilla_codigo' => trim((string) ($equipo['cash_close_ticket_plantilla_codigo'] ?? '')),
            'cash_close_auto_print' => !empty($equipo['cash_close_auto_print']),
            'cash_close_report_mode' => $this->normalizeCashCloseReportMode($equipo['cash_close_report_mode'] ?? 'none'),
            'cash_close_report_mode_label' => self::REPORT_MODE_LABELS[$this->normalizeCashCloseReportMode($equipo['cash_close_report_mode'] ?? 'none')] ?? self::REPORT_MODE_LABELS['none'],
            'resumen_impresora' => $printerSummary,
            'diagnostico' => $diagnostico,
        ];
    }

    private function normalizeCashCloseReportMode(mixed $value): string
    {
        $mode = trim(Str::lower((string) $value));
        if ($mode === '') {
            return 'none';
        }
        if (isset(self::REPORT_MODE_LABELS[$mode])) {
            return $mode;
        }
        if (isset(self::REPORT_MODE_LEGACY_MAP[$mode])) {
            return self::REPORT_MODE_LEGACY_MAP[$mode];
        }

        return 'none';
    }

    private function templateMatchesWidth(string $templateCode, int $printerWidth): bool
    {
        $templateCode = trim($templateCode);
        if ($templateCode === '') {
            return true;
        }

        return Str::endsWith($templateCode, '_80mm')
            ? $printerWidth === 80
            : $printerWidth === 58;
    }

    private function templateWidthFromCode(string $templateCode, int $fallbackWidth): int
    {
        $templateCode = trim($templateCode);
        if ($templateCode === '') {
            return $fallbackWidth === 80 ? 80 : 58;
        }

        return Str::endsWith($templateCode, '_80mm') ? 80 : 58;
    }
}
