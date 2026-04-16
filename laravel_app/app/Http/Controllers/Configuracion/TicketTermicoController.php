<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use App\Models\TicketTermicoPlantilla;
use App\Support\PosEquipoRegistry;
use App\Support\ThermalTicketPrintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketTermicoController extends Controller
{
    public function __construct(
        private readonly ThermalTicketPrintService $thermalTicketPrintService,
        private readonly PosEquipoRegistry $equipoRegistry,
    ) {
    }

    private const COMPANY_CODE = 'principal';
    private const COMPANY_LOGO_DIRECTORY = 'assets/images/company';

    /**
     * @var array<string, array<string, int|string>>
     */
    private const TEMPLATE_MAP = [
        'ticket_58mm' => ['width' => 58, 'label' => 'Ticket 58 mm'],
        'ticket_80mm' => ['width' => 80, 'label' => 'Ticket 80 mm'],
    ];

    /**
     * @var string[]
     */
    private const PRINT_DRIVERS = ['windows_queue', 'escpos_red', 'browser', 'escpos', 'puente_windows'];

    /**
     * @var string[]
     */
    private const HEADER_ALIGNMENTS = ['left', 'center', 'right'];

    /**
     * @var string[]
     */
    private const FONT_FAMILIES = ['mono', 'clean'];

    /**
     * @var string[]
     */
    private const DENSITY_MODES = ['compacta', 'normal', 'amplia'];

    /**
     * @var string[]
     */
    private const SEPARATOR_STYLES = ['guiones', 'doble', 'puntos', 'simbolos', 'bloques', 'espacio'];

    /**
     * @var string[]
     */
    private const CODE_TYPES = ['qr', 'barcode'];

    /**
     * @var array<string, array{base:int,title:int,line_height:float}>
     */
    private const TEXT_PRESETS = [
        'compacto' => ['base' => 10, 'title' => 13, 'line_height' => 1.22],
        'normal' => ['base' => 11, 'title' => 15, 'line_height' => 1.28],
        'grande' => ['base' => 12, 'title' => 17, 'line_height' => 1.34],
    ];

    /**
     * @var array<int, array{min:int,max:int,default:int}>
     */
    private const LOGO_WIDTH_LIMITS = [
        58 => ['min' => 48, 'max' => 320, 'default' => 132],
        80 => ['min' => 48, 'max' => 500, 'default' => 168],
    ];

    /**
     * @var array<int, array{min:int,max:int,default:int}>
     */
    private const QR_SIZE_LIMITS = [
        58 => ['min' => 72, 'max' => 260, 'default' => 96],
        80 => ['min' => 72, 'max' => 360, 'default' => 112],
    ];

    public function index(): View
    {
        $company = $this->ensureCompany();
        $templates = [];

        foreach (self::TEMPLATE_MAP as $code => $meta) {
            $templates[$code] = $this->normalizeTemplate(
                $this->ensureTemplate($code, (int) $meta['width'], (string) $meta['label'])
            );
        }

        return view('configuracion.tickets-termicos', [
            'company' => $this->normalizeCompany($company),
            'templates' => $templates,
            'testTargets' => $this->loadTemplateTestTargets(),
            'uiOptions' => [
                'drivers' => self::PRINT_DRIVERS,
                'alignments' => self::HEADER_ALIGNMENTS,
                'fontFamilies' => self::FONT_FAMILIES,
                'textPresets' => array_keys(self::TEXT_PRESETS),
                'densities' => self::DENSITY_MODES,
                'separatorStyles' => self::SEPARATOR_STYLES,
                'codeTypes' => self::CODE_TYPES,
            ],
        ]);
    }

    public function testTemplate(Request $request, string $codigo): JsonResponse
    {
        if (!array_key_exists($codigo, self::TEMPLATE_MAP)) {
            abort(404);
        }

        $target = trim((string) $request->input('target', ''));
        $equipo = $this->resolveTemplateTestEquipo($target);
        if ($equipo === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Selecciona un equipo termico valido para la prueba de impresion.',
            ], 422);
        }

        $document = $this->buildTemplateTestDocument($codigo, $equipo);
        $printing = $this->thermalTicketPrintService->dispatchDocument(
            $document,
            route('config.tickets.template.test.browser', [
                'codigo' => $codigo,
                'target' => $target,
            ]),
            true
        );
        $status = ($printing['ok'] ?? false) ? 200 : 422;

        return response()->json([
            'ok' => (bool) ($printing['ok'] ?? false),
            'message' => $printing['message'] ?? 'No se pudo procesar la impresion de prueba.',
            'data' => [
                'printing' => $printing,
                'target' => $target,
                'equipo' => $equipo,
            ],
        ], $status);
    }

    public function previewRaster(Request $request, string $codigo): JsonResponse
    {
        if (!array_key_exists($codigo, self::TEMPLATE_MAP)) {
            abort(404);
        }

        $payload = $request->validate([
            'company' => ['nullable', 'array'],
            'template' => ['nullable', 'array'],
        ]);

        $document = $this->thermalTicketPrintService->buildTestDocument(
            null,
            $this->buildPreviewCompanyPayload((array) ($payload['company'] ?? [])),
            $this->buildPreviewTemplatePayload($codigo, (array) ($payload['template'] ?? []))
        );
        $preview = $this->thermalTicketPrintService->buildRasterPreviewPayload($document);

        return response()->json([
            'ok' => true,
            'message' => 'Vista previa raster generada.',
            'data' => $preview,
        ]);
    }

    public function previewNative(Request $request, string $codigo): JsonResponse
    {
        if (!array_key_exists($codigo, self::TEMPLATE_MAP)) {
            abort(404);
        }

        $payload = $request->validate([
            'company' => ['nullable', 'array'],
            'template' => ['nullable', 'array'],
        ]);

        $document = $this->thermalTicketPrintService->buildTestDocument(
            null,
            $this->buildPreviewCompanyPayload((array) ($payload['company'] ?? [])),
            $this->buildPreviewTemplatePayload($codigo, (array) ($payload['template'] ?? []))
        );
        $preview = $this->thermalTicketPrintService->buildNativePreviewPayload($document);

        return response()->json([
            'ok' => true,
            'message' => 'Vista previa termica generada.',
            'data' => $preview,
        ]);
    }

    public function testTemplateBrowser(Request $request, string $codigo): View|JsonResponse
    {
        if (!array_key_exists($codigo, self::TEMPLATE_MAP)) {
            abort(404);
        }

        $target = trim((string) $request->query('target', 'browser'));
        $equipo = $this->resolveTemplateTestEquipo($target);
        if ($target !== 'browser' && $equipo === null) {
            return response()->json([
                'ok' => false,
                'message' => 'El equipo seleccionado para la prueba no existe o no esta disponible.',
            ], 404);
        }

        return view('printing.thermal-ticket', [
            'document' => $this->buildTemplateTestDocument($codigo, $equipo),
            'autoprint' => $request->boolean('autoprint'),
            'embedded' => $request->boolean('embedded'),
        ]);
    }

    public function saveCompany(Request $request): JsonResponse
    {
        $request->merge([
            'nombre_comercial' => trim((string) $request->input('nombre_comercial', '')),
            'razon_social' => $this->nullableString($request->input('razon_social')),
            'documento_fiscal' => $this->nullableString($request->input('documento_fiscal')),
            'telefono_principal' => $this->nullableString($request->input('telefono_principal')),
            'telefono_secundario' => $this->nullableString($request->input('telefono_secundario')),
            'email' => $this->nullableString($request->input('email')),
            'sitio_web' => $this->normalizeOptionalUrl($request->input('sitio_web')),
            'instagram_url' => $this->normalizeSocialUrl($request->input('instagram_url')),
            'facebook_url' => $this->normalizeSocialUrl($request->input('facebook_url')),
            'tiktok_url' => $this->normalizeSocialUrl($request->input('tiktok_url')),
            'whatsapp_url' => $this->normalizeWhatsappInput($request->input('whatsapp_url')),
            'ciudad' => $this->nullableString($request->input('ciudad')),
            'estado_region' => $this->nullableString($request->input('estado_region')),
            'pais' => $this->nullableString($request->input('pais')),
            'slogan' => $this->nullableString($request->input('slogan')),
            'direccion_fiscal' => $this->nullableString($request->input('direccion_fiscal')),
        ]);

        $payload = $request->validate([
            'nombre_comercial' => ['required', 'string', 'max:150'],
            'razon_social' => ['nullable', 'string', 'max:180'],
            'documento_fiscal' => ['nullable', 'string', 'max:40'],
            'telefono_principal' => ['nullable', 'string', 'max:60'],
            'telefono_secundario' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'sitio_web' => ['nullable', 'url', 'max:180'],
            'instagram_url' => ['nullable', 'url', 'max:220'],
            'facebook_url' => ['nullable', 'url', 'max:220'],
            'tiktok_url' => ['nullable', 'url', 'max:220'],
            'whatsapp_url' => ['nullable', 'url', 'max:220'],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'estado_region' => ['nullable', 'string', 'max:80'],
            'pais' => ['nullable', 'string', 'max:80'],
            'slogan' => ['nullable', 'string', 'max:160'],
            'direccion_fiscal' => ['nullable', 'string', 'max:500'],
            'activo' => ['nullable', 'boolean'],
            'limpiar_logo' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'file', 'max:2048', 'mimetypes:image/png,image/jpeg,image/webp,image/svg+xml,image/gif'],
        ], [
            'nombre_comercial.required' => 'Debes indicar el nombre comercial de la empresa.',
            'email.email' => 'El correo de la empresa no tiene un formato valido.',
            'sitio_web.url' => 'El sitio web debe iniciar con http:// o https://.',
            'instagram_url.url' => 'Instagram debe iniciar con http:// o https://.',
            'facebook_url.url' => 'Facebook debe iniciar con http:// o https://.',
            'tiktok_url.url' => 'TikTok debe iniciar con http:// o https://.',
            'whatsapp_url.url' => 'WhatsApp debe iniciar con http:// o https:// o indicar un numero valido.',
            'logo.max' => 'El logo no debe superar 2 MB.',
            'logo.mimetypes' => 'El logo debe ser PNG, JPG, WEBP, SVG o GIF.',
        ]);

        $company = $this->ensureCompany();
        $before = $this->normalizeCompany($company);
        $currentLogo = $this->resolveCompanyLogoPath($company->logo_path);
        $logoPath = $currentLogo;

        $clearLogo = (bool) ($payload['limpiar_logo'] ?? false);
        if ($request->hasFile('logo')) {
            /** @var UploadedFile $logo */
            $logo = $request->file('logo');
            $logoPath = $this->storeCompanyLogo($logo);
            $this->deleteCompanyLogoIfCustom($currentLogo);
        } elseif ($clearLogo) {
            $logoPath = null;
            $this->deleteCompanyLogoIfCustom($currentLogo);
        }

        $company->fill([
            'nombre_comercial' => trim((string) $payload['nombre_comercial']),
            'razon_social' => $this->nullableString($payload['razon_social'] ?? null),
            'documento_fiscal' => $this->nullableString($payload['documento_fiscal'] ?? null),
            'telefono_principal' => $this->nullableString($payload['telefono_principal'] ?? null),
            'telefono_secundario' => $this->nullableString($payload['telefono_secundario'] ?? null),
            'email' => $this->nullableString($payload['email'] ?? null),
            'sitio_web' => $this->nullableString($payload['sitio_web'] ?? null),
            'instagram_url' => $this->nullableString($payload['instagram_url'] ?? null),
            'facebook_url' => $this->nullableString($payload['facebook_url'] ?? null),
            'tiktok_url' => $this->nullableString($payload['tiktok_url'] ?? null),
            'whatsapp_url' => $this->nullableString($payload['whatsapp_url'] ?? null),
            'ciudad' => $this->nullableString($payload['ciudad'] ?? null),
            'estado_region' => $this->nullableString($payload['estado_region'] ?? null),
            'pais' => $this->nullableString($payload['pais'] ?? null) ?? 'Venezuela',
            'slogan' => $this->nullableString($payload['slogan'] ?? null),
            'direccion_fiscal' => $this->nullableString($payload['direccion_fiscal'] ?? null),
            'logo_path' => $logoPath,
            'activo' => (bool) ($payload['activo'] ?? true),
        ])->save();

        $after = $this->normalizeCompany($company->fresh());
        $this->writeAudit($request, 'empresa_configuraciones', (int) $company->id, 'update', $before, $after, 'Actualizacion de perfil de empresa para tickets termicos.');

        return response()->json([
            'ok' => true,
            'message' => 'Perfil de empresa actualizado correctamente.',
            'data' => $after,
        ]);
    }

    public function saveTemplate(Request $request, string $codigo): JsonResponse
    {
        if (!array_key_exists($codigo, self::TEMPLATE_MAP)) {
            abort(404);
        }

        $meta = self::TEMPLATE_MAP[$codigo];
        $logoBounds = $this->resolveLogoWidthBounds((int) $meta['width']);
        $qrBounds = $this->resolveQrSizeBounds((int) $meta['width']);
        $logoMax = $logoBounds['max'];
        $qrMax = $qrBounds['max'];
        $template = $this->ensureTemplate($codigo, (int) $meta['width'], (string) $meta['label']);
        $current = $this->normalizeTemplate($template);

        $booleanFields = [
            'activa' => $current['activa'] ?? true,
            'auto_imprimir' => data_get($current, 'configuracion.impresion.auto_imprimir', false),
            'abrir_gaveta' => data_get($current, 'configuracion.impresion.abrir_gaveta', false),
            'corte_final' => data_get($current, 'configuracion.impresion.corte_final', true),
            'mostrar_logo' => data_get($current, 'configuracion.encabezado.mostrar_logo', true),
            'mostrar_nombre_comercial' => data_get($current, 'configuracion.encabezado.mostrar_nombre_comercial', true),
            'mostrar_razon_social' => data_get($current, 'configuracion.encabezado.mostrar_razon_social', false),
            'mostrar_documento_fiscal' => data_get($current, 'configuracion.encabezado.mostrar_documento_fiscal', true),
            'mostrar_telefonos' => data_get($current, 'configuracion.encabezado.mostrar_telefonos', true),
            'mostrar_email' => data_get($current, 'configuracion.encabezado.mostrar_email', false),
            'mostrar_sitio_web' => data_get($current, 'configuracion.encabezado.mostrar_sitio_web', false),
            'mostrar_direccion' => data_get($current, 'configuracion.encabezado.mostrar_direccion', true),
            'mostrar_sucursal' => data_get($current, 'configuracion.encabezado.mostrar_sucursal', true),
            'mostrar_fecha_hora' => data_get($current, 'configuracion.encabezado.mostrar_fecha_hora', true),
            'mostrar_numero_documento' => data_get($current, 'configuracion.encabezado.mostrar_numero_documento', true),
            'mostrar_cliente' => data_get($current, 'configuracion.detalle.mostrar_cliente', true),
            'mostrar_cajero' => data_get($current, 'configuracion.detalle.mostrar_cajero', true),
            'mostrar_sku' => data_get($current, 'configuracion.detalle.mostrar_sku', false),
            'mostrar_precio_unitario' => data_get($current, 'configuracion.detalle.mostrar_precio_unitario', true),
            'mostrar_descuentos' => data_get($current, 'configuracion.detalle.mostrar_descuentos', true),
            'mostrar_formas_pago' => data_get($current, 'configuracion.detalle.mostrar_formas_pago', true),
            'mostrar_cambio' => data_get($current, 'configuracion.detalle.mostrar_cambio', true),
            'mostrar_impuestos' => data_get($current, 'configuracion.detalle.mostrar_impuestos', true),
            'mostrar_igtf' => data_get($current, 'configuracion.detalle.mostrar_igtf', true),
            'mostrar_totales_alternos' => data_get($current, 'configuracion.detalle.mostrar_totales_alternos', true),
            'mostrar_gracias' => data_get($current, 'configuracion.pie.mostrar_gracias', true),
            'mostrar_qr' => data_get($current, 'configuracion.pie.mostrar_qr', false),
            'mostrar_linea_corte' => data_get($current, 'configuracion.pie.mostrar_linea_corte', true),
            'mostrar_etiqueta_copia' => data_get($current, 'configuracion.pie.mostrar_etiqueta_copia', false),
        ];

        $normalizedBooleans = [];
        foreach ($booleanFields as $field => $fallback) {
            $normalizedBooleans[$field] = $this->normalizeBooleanLikeInput($request, $field, $fallback);
        }

        $request->merge(array_merge([
            'nombre' => trim((string) $request->input('nombre', $current['nombre'] ?? '')),
            'etiqueta_copia' => $this->nullableString($request->input('etiqueta_copia')),
            'linea_personalizada' => $this->nullableString($request->input('linea_personalizada')),
            'mensaje_gracias' => $this->nullableString($request->input('mensaje_gracias')),
            'nota_legal' => $this->nullableString($request->input('nota_legal')),
            'texto_qr' => $this->nullableString($request->input('texto_qr')),
            'tipo_impresion' => trim((string) $this->filledInput($request, 'tipo_impresion', 'windows_queue')),
            'codigo_tipo' => trim((string) $this->filledInput($request, 'codigo_tipo', data_get($current, 'configuracion.pie.codigo_tipo', 'qr'))),
            'copias' => $this->normalizeIntegerInput($this->filledInput($request, 'copias', data_get($current, 'configuracion.impresion.copias', 1))),
            'tamano_qr' => $this->normalizeIntegerInput($this->filledInput($request, 'tamano_qr', data_get($current, 'configuracion.pie.tamano_qr', 96))),
            'logo_ancho_px' => $this->normalizeIntegerInput($this->filledInput($request, 'logo_ancho_px', data_get($current, 'configuracion.formato.logo_ancho_px', $this->resolveLogoWidthByPaper((int) $meta['width'])))),
            'tamano_base' => $this->normalizeIntegerInput($this->filledInput($request, 'tamano_base', data_get($current, 'configuracion.formato.tamano_base', ((int) $meta['width'] <= 58 ? 10 : 11)))),
            'tamano_titulo' => $this->normalizeIntegerInput($this->filledInput($request, 'tamano_titulo', data_get($current, 'configuracion.formato.tamano_titulo', ((int) $meta['width'] <= 58 ? 13 : 15)))),
            'altura_linea' => $this->normalizeDecimalInput($this->filledInput($request, 'altura_linea', data_get($current, 'configuracion.formato.altura_linea', ((int) $meta['width'] <= 58 ? 1.22 : 1.28)))),
            'preset_texto' => trim((string) $this->filledInput($request, 'preset_texto', data_get($current, 'configuracion.formato.preset_texto', ((int) $meta['width'] <= 58 ? 'compacto' : 'normal')))),
            'alineacion_encabezado' => trim((string) $this->filledInput($request, 'alineacion_encabezado', data_get($current, 'configuracion.encabezado.alineacion', 'center'))),
            'familia_fuente' => trim((string) $this->filledInput($request, 'familia_fuente', data_get($current, 'configuracion.formato.familia_fuente', 'mono'))),
            'densidad' => trim((string) $this->filledInput($request, 'densidad', data_get($current, 'configuracion.formato.densidad', ((int) $meta['width'] <= 58 ? 'compacta' : 'normal')))),
            'estilo_separador' => trim((string) $this->filledInput($request, 'estilo_separador', data_get($current, 'configuracion.formato.estilo_separador', 'guiones'))),
        ], $normalizedBooleans));

        $validator = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'max:120'],
            'activa' => ['nullable', 'boolean'],
            'tipo_impresion' => ['required', Rule::in(self::PRINT_DRIVERS)],
            'copias' => ['required', 'integer', 'min:1', 'max:5'],
            'auto_imprimir' => ['nullable', 'boolean'],
            'abrir_gaveta' => ['nullable', 'boolean'],
            'corte_final' => ['nullable', 'boolean'],
            'etiqueta_copia' => ['nullable', 'string', 'max:80'],
            'mostrar_logo' => ['nullable', 'boolean'],
            'alineacion_encabezado' => ['required', Rule::in(self::HEADER_ALIGNMENTS)],
            'mostrar_nombre_comercial' => ['nullable', 'boolean'],
            'mostrar_razon_social' => ['nullable', 'boolean'],
            'mostrar_documento_fiscal' => ['nullable', 'boolean'],
            'mostrar_telefonos' => ['nullable', 'boolean'],
            'mostrar_email' => ['nullable', 'boolean'],
            'mostrar_sitio_web' => ['nullable', 'boolean'],
            'mostrar_direccion' => ['nullable', 'boolean'],
            'mostrar_sucursal' => ['nullable', 'boolean'],
            'mostrar_fecha_hora' => ['nullable', 'boolean'],
            'mostrar_numero_documento' => ['nullable', 'boolean'],
            'linea_personalizada' => ['nullable', 'string', 'max:120'],
            'mostrar_cliente' => ['nullable', 'boolean'],
            'mostrar_cajero' => ['nullable', 'boolean'],
            'mostrar_sku' => ['nullable', 'boolean'],
            'mostrar_precio_unitario' => ['nullable', 'boolean'],
            'mostrar_descuentos' => ['nullable', 'boolean'],
            'mostrar_formas_pago' => ['nullable', 'boolean'],
            'mostrar_cambio' => ['nullable', 'boolean'],
            'mostrar_impuestos' => ['nullable', 'boolean'],
            'mostrar_igtf' => ['nullable', 'boolean'],
            'mostrar_totales_alternos' => ['nullable', 'boolean'],
            'familia_fuente' => ['required', Rule::in(self::FONT_FAMILIES)],
            'preset_texto' => ['required', Rule::in(array_keys(self::TEXT_PRESETS))],
            'tamano_qr' => ['required', 'integer', 'min:' . $qrBounds['min'], 'max:' . $qrMax],
            'logo_ancho_px' => ['required', 'integer', 'min:48', 'max:' . $logoMax],
            'tamano_base' => ['required', 'integer', 'min:8', 'max:18'],
            'tamano_titulo' => ['required', 'integer', 'min:10', 'max:24'],
            'altura_linea' => ['required', 'numeric', 'min:1.00', 'max:2.00'],
            'densidad' => ['required', Rule::in(self::DENSITY_MODES)],
            'estilo_separador' => ['required', Rule::in(self::SEPARATOR_STYLES)],
            'mostrar_gracias' => ['nullable', 'boolean'],
            'mensaje_gracias' => ['nullable', 'string', 'max:120'],
            'nota_legal' => ['nullable', 'string', 'max:250'],
            'mostrar_qr' => ['nullable', 'boolean'],
            'codigo_tipo' => ['required', Rule::in(self::CODE_TYPES)],
            'texto_qr' => ['nullable', 'string', 'max:180'],
            'mostrar_linea_corte' => ['nullable', 'boolean'],
            'mostrar_etiqueta_copia' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'La plantilla debe tener un nombre visible.',
            'tipo_impresion.in' => 'El modo de impresion seleccionado no es valido.',
            'copias.min' => 'La cantidad de copias debe ser al menos 1.',
            'copias.max' => 'La cantidad de copias no puede exceder 5.',
            'tamano_qr.min' => 'El tamano del codigo escaneable no puede ser menor al minimo permitido.',
            'tamano_qr.max' => 'El tamano del codigo escaneable excede el limite para este ancho de papel.',
            'logo_ancho_px.min' => 'El tamano del logo no puede ser menor a 48 px.',
            'logo_ancho_px.max' => 'El tamano del logo excede el limite permitido para este ancho de papel.',
            'preset_texto.in' => 'Debes seleccionar un preset de texto valido.',
            'tamano_base.min' => 'El tamano de letra base es demasiado pequeno.',
            'tamano_base.max' => 'El tamano de letra base es demasiado grande.',
            'tamano_titulo.min' => 'El tamano de titulo es demasiado pequeno.',
            'tamano_titulo.max' => 'El tamano de titulo es demasiado grande.',
            'altura_linea.min' => 'El interlineado no puede ser menor a 1.00.',
            'altura_linea.max' => 'El interlineado no puede ser mayor a 2.00.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $base = (int) $request->input('tamano_base', 11);
            $title = (int) $request->input('tamano_titulo', 15);
            if ($title < ($base + 1)) {
                $validator->errors()->add('tamano_titulo', 'El tamano de titulo debe ser al menos 1 punto mayor que la letra base.');
            }
        });

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            logger()->warning('Tickets termicos: validacion rechazada al guardar plantilla.', [
                'codigo' => $codigo,
                'user_id' => optional($request->user())->id,
                'input' => $request->except(['_token']),
                'errors' => $errors,
            ]);

            $firstError = collect($errors)->flatten()->first() ?: 'No se pudo validar la plantilla.';

            return response()->json([
                'ok' => false,
                'message' => (string) $firstError,
                'errors' => $errors,
            ], 422);
        }

        $payload = $validator->validated();

        $before = $this->normalizeTemplate($template);
        $payload['ancho_mm'] = (int) $meta['width'];
        $template->fill([
            'nombre' => trim((string) $payload['nombre']),
            'tipo_impresion' => trim((string) $payload['tipo_impresion']),
            'activa' => (bool) ($payload['activa'] ?? true),
            'configuracion_json' => $this->buildTemplateConfig($payload),
        ])->save();

        $after = $this->normalizeTemplate($template->fresh());
        $this->writeAudit($request, 'ticket_termico_plantillas', (int) $template->id, 'update', $before, $after, 'Actualizacion de plantilla de ticket termico.');

        return response()->json([
            'ok' => true,
            'message' => sprintf('Plantilla %s actualizada correctamente.', $after['ancho_mm'] . ' mm'),
            'data' => $after,
        ]);
    }

    private function ensureCompany(): EmpresaConfiguracion
    {
        return EmpresaConfiguracion::query()->firstOrCreate(
            ['codigo' => self::COMPANY_CODE],
            [
                'nombre_comercial' => null,
                'razon_social' => null,
                'documento_fiscal' => null,
                'telefono_principal' => null,
                'telefono_secundario' => null,
                'email' => null,
                'sitio_web' => null,
                'instagram_url' => null,
                'facebook_url' => null,
                'tiktok_url' => null,
                'whatsapp_url' => null,
                'ciudad' => null,
                'estado_region' => null,
                'pais' => 'Venezuela',
                'slogan' => null,
                'logo_path' => null,
                'direccion_fiscal' => null,
                'activo' => true,
            ]
        );
    }

    private function ensureTemplate(string $code, int $width, string $label): TicketTermicoPlantilla
    {
        return TicketTermicoPlantilla::query()->firstOrCreate(
            ['codigo' => $code],
            [
                'nombre' => $label,
                'ancho_mm' => $width,
                'tipo_impresion' => 'browser',
                'activa' => true,
                'configuracion_json' => $this->defaultTemplateConfig($width),
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeCompany(EmpresaConfiguracion $company): array
    {
        $logoPath = $this->resolveCompanyLogoPath($company->logo_path);

        return [
            'id' => (int) $company->id,
            'codigo' => (string) $company->codigo,
            'nombre_comercial' => trim((string) ($company->nombre_comercial ?? '')),
            'razon_social' => trim((string) ($company->razon_social ?? '')),
            'documento_fiscal' => trim((string) ($company->documento_fiscal ?? '')),
            'telefono_principal' => trim((string) ($company->telefono_principal ?? '')),
            'telefono_secundario' => trim((string) ($company->telefono_secundario ?? '')),
            'email' => trim((string) ($company->email ?? '')),
            'sitio_web' => trim((string) ($company->sitio_web ?? '')),
            'instagram_url' => trim((string) ($company->instagram_url ?? '')),
            'facebook_url' => trim((string) ($company->facebook_url ?? '')),
            'tiktok_url' => trim((string) ($company->tiktok_url ?? '')),
            'whatsapp_url' => trim((string) ($company->whatsapp_url ?? '')),
            'ciudad' => trim((string) ($company->ciudad ?? '')),
            'estado_region' => trim((string) ($company->estado_region ?? '')),
            'pais' => trim((string) ($company->pais ?? '')),
            'slogan' => trim((string) ($company->slogan ?? '')),
            'direccion_fiscal' => trim((string) ($company->direccion_fiscal ?? '')),
            'activo' => (bool) $company->activo,
            'logo_path' => $logoPath,
            'logo_url' => $logoPath ? asset($logoPath) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeTemplate(TicketTermicoPlantilla $template): array
    {
        $width = (int) $template->ancho_mm;
        $config = array_replace_recursive(
            $this->defaultTemplateConfig($width),
            is_array($template->configuracion_json) ? $template->configuracion_json : []
        );
        $preset = $this->resolveTextPresetName(
            trim((string) data_get($config, 'formato.preset_texto', '')),
            $width,
            is_array(data_get($config, 'formato')) ? data_get($config, 'formato') : []
        );
        $presetConfig = self::TEXT_PRESETS[$preset];
        $baseSize = $this->clampInt((int) data_get($config, 'formato.tamano_base', $presetConfig['base']), 8, 18);
        $titleSize = $this->clampInt((int) data_get($config, 'formato.tamano_titulo', $presetConfig['title']), 10, 24);
        if ($titleSize < ($baseSize + 1)) {
            $titleSize = $baseSize + 1;
        }
        $lineHeight = $this->clampFloat((float) data_get($config, 'formato.altura_linea', $presetConfig['line_height']), 1.00, 2.00);
        $fontFamily = $this->normalizeChoice(trim((string) data_get($config, 'formato.familia_fuente', 'clean')), self::FONT_FAMILIES, 'clean');
        $qrBounds = $this->resolveQrSizeBounds($width);

        $config['formato']['preset_texto'] = $preset;
        $config['formato']['tamano_base'] = $baseSize;
        $config['formato']['tamano_titulo'] = $titleSize;
        $config['formato']['altura_linea'] = $lineHeight;
        $config['formato']['familia_fuente'] = $fontFamily;
        $config['formato']['logo_ancho_px'] = $this->resolveLogoWidthByPaper($width, data_get($config, 'formato.logo_ancho_px'));
        $config['formato']['escala_logo'] = 1.0;
        $config['pie']['tamano_qr'] = $this->clampInt(
            (int) data_get($config, 'pie.tamano_qr', $qrBounds['default']),
            $qrBounds['min'],
            $qrBounds['max']
        );

        return [
            'id' => (int) $template->id,
            'codigo' => trim((string) $template->codigo),
            'nombre' => trim((string) $template->nombre),
            'ancho_mm' => $width,
            'tipo_impresion' => trim((string) $template->tipo_impresion),
            'activa' => (bool) $template->activa,
            'configuracion' => $config,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function buildTemplateConfig(array $payload): array
    {
        $width = (int) ($payload['ancho_mm'] ?? 58);
        $preset = $this->resolveTextPresetName(
            trim((string) ($payload['preset_texto'] ?? '')),
            $width
        );
        $presetConfig = self::TEXT_PRESETS[$preset];
        $baseSize = $this->clampInt((int) ($payload['tamano_base'] ?? $presetConfig['base']), 8, 18);
        $titleSize = $this->clampInt((int) ($payload['tamano_titulo'] ?? $presetConfig['title']), 10, 24);
        if ($titleSize < ($baseSize + 1)) {
            $titleSize = $baseSize + 1;
        }
        $lineHeight = $this->clampFloat((float) ($payload['altura_linea'] ?? $presetConfig['line_height']), 1.00, 2.00);
        $qrBounds = $this->resolveQrSizeBounds($width);

        return [
            'impresion' => [
                'copias' => max(1, (int) ($payload['copias'] ?? 1)),
                'auto_imprimir' => (bool) ($payload['auto_imprimir'] ?? false),
                'abrir_gaveta' => (bool) ($payload['abrir_gaveta'] ?? false),
                'corte_final' => (bool) ($payload['corte_final'] ?? false),
                'etiqueta_copia' => $this->nullableString($payload['etiqueta_copia'] ?? null),
            ],
            'encabezado' => [
                'mostrar_logo' => (bool) ($payload['mostrar_logo'] ?? false),
                'alineacion' => trim((string) ($payload['alineacion_encabezado'] ?? 'center')),
                'mostrar_nombre_comercial' => (bool) ($payload['mostrar_nombre_comercial'] ?? false),
                'mostrar_razon_social' => (bool) ($payload['mostrar_razon_social'] ?? false),
                'mostrar_documento_fiscal' => (bool) ($payload['mostrar_documento_fiscal'] ?? false),
                'mostrar_telefonos' => (bool) ($payload['mostrar_telefonos'] ?? false),
                'mostrar_email' => (bool) ($payload['mostrar_email'] ?? false),
                'mostrar_sitio_web' => (bool) ($payload['mostrar_sitio_web'] ?? false),
                'mostrar_direccion' => (bool) ($payload['mostrar_direccion'] ?? false),
                'mostrar_sucursal' => (bool) ($payload['mostrar_sucursal'] ?? false),
                'mostrar_fecha_hora' => (bool) ($payload['mostrar_fecha_hora'] ?? false),
                'mostrar_numero_documento' => (bool) ($payload['mostrar_numero_documento'] ?? false),
                'linea_personalizada' => $this->nullableString($payload['linea_personalizada'] ?? null),
            ],
            'detalle' => [
                'mostrar_cliente' => (bool) ($payload['mostrar_cliente'] ?? false),
                'mostrar_cajero' => (bool) ($payload['mostrar_cajero'] ?? false),
                'mostrar_sku' => (bool) ($payload['mostrar_sku'] ?? false),
                'mostrar_precio_unitario' => (bool) ($payload['mostrar_precio_unitario'] ?? false),
                'mostrar_descuentos' => (bool) ($payload['mostrar_descuentos'] ?? false),
                'mostrar_formas_pago' => (bool) ($payload['mostrar_formas_pago'] ?? false),
                'mostrar_cambio' => (bool) ($payload['mostrar_cambio'] ?? false),
                'mostrar_impuestos' => (bool) ($payload['mostrar_impuestos'] ?? false),
                'mostrar_igtf' => (bool) ($payload['mostrar_igtf'] ?? false),
                'mostrar_totales_alternos' => (bool) ($payload['mostrar_totales_alternos'] ?? false),
            ],
            'formato' => [
                'familia_fuente' => $this->normalizeChoice(trim((string) ($payload['familia_fuente'] ?? 'clean')), self::FONT_FAMILIES, 'clean'),
                'preset_texto' => $preset,
                'tamano_base' => $baseSize,
                'tamano_titulo' => $titleSize,
                'altura_linea' => $lineHeight,
                'densidad' => trim((string) ($payload['densidad'] ?? 'normal')),
                'estilo_separador' => trim((string) ($payload['estilo_separador'] ?? 'guiones')),
                'logo_ancho_px' => $this->resolveLogoWidthByPaper($width, $payload['logo_ancho_px'] ?? null),
                'escala_logo' => 1.0,
            ],
            'pie' => [
                'mostrar_gracias' => (bool) ($payload['mostrar_gracias'] ?? false),
                'mensaje_gracias' => $this->nullableString($payload['mensaje_gracias'] ?? null),
                'nota_legal' => $this->nullableString($payload['nota_legal'] ?? null),
                'mostrar_qr' => (bool) ($payload['mostrar_qr'] ?? false),
                'codigo_tipo' => trim((string) ($payload['codigo_tipo'] ?? 'qr')),
                'texto_qr' => $this->nullableString($payload['texto_qr'] ?? null),
                'tamano_qr' => $this->clampInt((int) ($payload['tamano_qr'] ?? $qrBounds['default']), $qrBounds['min'], $qrBounds['max']),
                'mostrar_linea_corte' => (bool) ($payload['mostrar_linea_corte'] ?? false),
                'mostrar_etiqueta_copia' => (bool) ($payload['mostrar_etiqueta_copia'] ?? false),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultTemplateConfig(int $width): array
    {
        $isSmall = $width <= 58;
        $preset = $isSmall ? 'compacto' : 'normal';
        $presetConfig = self::TEXT_PRESETS[$preset];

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
                'logo_ancho_px' => $this->resolveLogoWidthByPaper($width),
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
     * @return array<int, array<string, mixed>>
     */
    private function loadTemplateTestTargets(): array
    {
        $targets = [];

        if (!Schema::hasTable('pos_equipos')) {
            return $targets;
        }

        foreach ($this->equipoRegistry->listActive() as $equipo) {
            if (!is_array($equipo) || empty($equipo['usa_impresora_termica'])) {
                continue;
            }

            $driver = trim((string) ($equipo['impresora_driver'] ?? ''));
            $driverLabel = match ($driver) {
                'windows_queue' => 'Cola Windows',
                'escpos_red' => 'ESC/POS red',
                default => 'Impresora',
            };

            if (!in_array($driver, ['windows_queue', 'escpos_red'], true)) {
                continue;
            }

            $targets[] = [
                'value' => (string) ((int) ($equipo['id'] ?? 0)),
                'label' => trim((string) ($equipo['nombre'] ?? $equipo['codigo'] ?? 'Equipo POS')),
                'description' => trim((string) ($equipo['codigo'] ?? 'POS')) . ' | ' . $driverLabel,
            ];
        }

        return $targets;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveTemplateTestEquipo(string $target): ?array
    {
        $normalized = trim($target);
        if ($normalized === '' || $normalized === 'browser') {
            return null;
        }

        $equipoId = (int) $normalized;
        if ($equipoId <= 0) {
            return null;
        }

        return $this->equipoRegistry->resolveById($equipoId);
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    private function buildTemplateTestDocument(
        string $codigo,
        ?array $equipo = null,
        ?array $companyOverride = null,
        ?array $templateOverride = null
    ): array
    {
        $context = $equipo ?? [
            'id' => null,
            'codigo' => 'CFG',
            'nombre' => 'Vista previa local',
            'usa_impresora_termica' => true,
            'impresora_driver' => 'windows_queue',
            'impresora_nombre' => null,
            'impresora_host' => null,
            'impresora_puerto' => null,
        ];

        $context['ticket_plantilla_codigo'] = $codigo;

        return $this->thermalTicketPrintService->buildTestDocument($context, $companyOverride, $templateOverride);
    }

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) $value);
        return $text === '' ? null : $text;
    }

    private function normalizeOptionalUrl(mixed $value): ?string
    {
        $text = $this->nullableString($value);
        if ($text === null) {
            return null;
        }

        if (!Str::startsWith(Str::lower($text), ['http://', 'https://'])) {
            return 'https://' . ltrim($text, '/');
        }

        return $text;
    }

    private function normalizeSocialUrl(mixed $value): ?string
    {
        return $this->normalizeOptionalUrl($value);
    }

    private function normalizeWhatsappInput(mixed $value): ?string
    {
        $text = $this->nullableString($value);
        if ($text === null) {
            return null;
        }

        if (Str::startsWith(Str::lower($text), ['http://', 'https://'])) {
            return $text;
        }

        $digits = preg_replace('/[^0-9]/', '', $text);
        if (!is_string($digits) || $digits === '') {
            return $text;
        }

        return 'https://wa.me/' . $digits;
    }

    private function normalizeIntegerInput(mixed $value): ?int
    {
        $text = $this->nullableString($value);
        if ($text === null) {
            return null;
        }

        return (int) $text;
    }

    private function normalizeDecimalInput(mixed $value): ?float
    {
        $text = $this->nullableString($value);
        if ($text === null) {
            return null;
        }

        return (float) str_replace(',', '.', $text);
    }

    private function filledInput(Request $request, string $key, mixed $fallback): mixed
    {
        $value = $request->input($key);
        if (is_string($value)) {
            return trim($value) !== '' ? $value : $fallback;
        }

        return $value !== null ? $value : $fallback;
    }

    private function normalizeBooleanLikeInput(Request $request, string $key, mixed $fallback = false): string
    {
        $value = $request->has($key) ? $request->input($key) : $fallback;

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return ((float) $value) > 0 ? '1' : '0';
        }

        if (is_string($value)) {
            $normalized = Str::of($value)->trim()->lower()->value();

            if (in_array($normalized, ['1', 'true', 'on', 'yes', 'si'], true)) {
                return '1';
            }

            if (in_array($normalized, ['0', 'false', 'off', 'no', ''], true)) {
                return '0';
            }
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function buildPreviewCompanyPayload(array $payload): array
    {
        $company = $this->normalizeCompany($this->ensureCompany());

        return [
            'id' => $company['id'],
            'codigo' => $company['codigo'],
            'nombre_comercial' => trim((string) ($payload['nombre_comercial'] ?? $company['nombre_comercial'] ?? '')),
            'razon_social' => trim((string) ($payload['razon_social'] ?? $company['razon_social'] ?? '')),
            'documento_fiscal' => trim((string) ($payload['documento_fiscal'] ?? $company['documento_fiscal'] ?? '')),
            'telefono_principal' => trim((string) ($payload['telefono_principal'] ?? $company['telefono_principal'] ?? '')),
            'telefono_secundario' => trim((string) ($payload['telefono_secundario'] ?? $company['telefono_secundario'] ?? '')),
            'email' => trim((string) ($payload['email'] ?? $company['email'] ?? '')),
            'sitio_web' => trim((string) ($payload['sitio_web'] ?? $company['sitio_web'] ?? '')),
            'instagram_url' => trim((string) ($payload['instagram_url'] ?? $company['instagram_url'] ?? '')),
            'facebook_url' => trim((string) ($payload['facebook_url'] ?? $company['facebook_url'] ?? '')),
            'tiktok_url' => trim((string) ($payload['tiktok_url'] ?? $company['tiktok_url'] ?? '')),
            'whatsapp_url' => trim((string) ($payload['whatsapp_url'] ?? $company['whatsapp_url'] ?? '')),
            'ciudad' => trim((string) ($payload['ciudad'] ?? $company['ciudad'] ?? '')),
            'estado_region' => trim((string) ($payload['estado_region'] ?? $company['estado_region'] ?? '')),
            'pais' => trim((string) ($payload['pais'] ?? $company['pais'] ?? 'Venezuela')),
            'slogan' => trim((string) ($payload['slogan'] ?? $company['slogan'] ?? '')),
            'direccion_fiscal' => trim((string) ($payload['direccion_fiscal'] ?? $company['direccion_fiscal'] ?? '')),
            'activo' => true,
            'logo_path' => !empty($payload['logo_cleared']) ? null : trim((string) ($company['logo_path'] ?? '')),
            'logo_url' => !empty($payload['logo_cleared']) ? null : trim((string) ($company['logo_url'] ?? '')),
            'logo_data_uri' => $this->normalizeImageDataUri($payload['logo_data_uri'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function buildPreviewTemplatePayload(string $codigo, array $payload): array
    {
        $meta = self::TEMPLATE_MAP[$codigo];
        $width = (int) $meta['width'];
        $default = $this->defaultTemplateConfig($width);
        $config = array_replace_recursive($default, is_array($payload['configuracion'] ?? null) ? $payload['configuracion'] : []);
        $format = is_array($config['formato'] ?? null) ? $config['formato'] : [];
        $preset = $this->resolveTextPresetName(
            trim((string) ($format['preset_texto'] ?? '')),
            $width,
            $format
        );
        $presetConfig = self::TEXT_PRESETS[$preset];
        $baseSize = $this->clampInt((int) ($format['tamano_base'] ?? $presetConfig['base']), 8, 18);
        $titleSize = $this->clampInt((int) ($format['tamano_titulo'] ?? $presetConfig['title']), 10, 24);
        if ($titleSize < ($baseSize + 1)) {
            $titleSize = $baseSize + 1;
        }
        $lineHeight = $this->clampFloat((float) ($format['altura_linea'] ?? $presetConfig['line_height']), 1.00, 2.00);
        $qrBounds = $this->resolveQrSizeBounds($width);

        return [
            'codigo' => $codigo,
            'nombre' => trim((string) ($payload['nombre'] ?? $meta['label'])),
            'ancho_mm' => $width,
            'tipo_impresion' => trim((string) ($payload['tipo_impresion'] ?? 'windows_queue')),
            'activa' => true,
            'configuracion' => [
                'impresion' => [
                    'copias' => max(1, min(5, (int) data_get($config, 'impresion.copias', 1))),
                    'auto_imprimir' => (bool) data_get($config, 'impresion.auto_imprimir', false),
                    'abrir_gaveta' => (bool) data_get($config, 'impresion.abrir_gaveta', false),
                    'corte_final' => (bool) data_get($config, 'impresion.corte_final', true),
                    'etiqueta_copia' => $this->nullableString(data_get($config, 'impresion.etiqueta_copia')),
                ],
                'encabezado' => [
                    'mostrar_logo' => (bool) data_get($config, 'encabezado.mostrar_logo', true),
                    'alineacion' => $this->normalizeChoice(trim((string) data_get($config, 'encabezado.alineacion', 'center')), self::HEADER_ALIGNMENTS, 'center'),
                    'mostrar_nombre_comercial' => (bool) data_get($config, 'encabezado.mostrar_nombre_comercial', true),
                    'mostrar_razon_social' => (bool) data_get($config, 'encabezado.mostrar_razon_social', false),
                    'mostrar_documento_fiscal' => (bool) data_get($config, 'encabezado.mostrar_documento_fiscal', true),
                    'mostrar_telefonos' => (bool) data_get($config, 'encabezado.mostrar_telefonos', true),
                    'mostrar_email' => (bool) data_get($config, 'encabezado.mostrar_email', false),
                    'mostrar_sitio_web' => (bool) data_get($config, 'encabezado.mostrar_sitio_web', false),
                    'mostrar_direccion' => (bool) data_get($config, 'encabezado.mostrar_direccion', true),
                    'mostrar_sucursal' => (bool) data_get($config, 'encabezado.mostrar_sucursal', true),
                    'mostrar_fecha_hora' => (bool) data_get($config, 'encabezado.mostrar_fecha_hora', true),
                    'mostrar_numero_documento' => (bool) data_get($config, 'encabezado.mostrar_numero_documento', true),
                    'linea_personalizada' => $this->nullableString(data_get($config, 'encabezado.linea_personalizada')),
                ],
                'detalle' => [
                    'mostrar_cliente' => (bool) data_get($config, 'detalle.mostrar_cliente', true),
                    'mostrar_cajero' => (bool) data_get($config, 'detalle.mostrar_cajero', true),
                    'mostrar_sku' => (bool) data_get($config, 'detalle.mostrar_sku', false),
                    'mostrar_precio_unitario' => (bool) data_get($config, 'detalle.mostrar_precio_unitario', true),
                    'mostrar_descuentos' => (bool) data_get($config, 'detalle.mostrar_descuentos', true),
                    'mostrar_formas_pago' => (bool) data_get($config, 'detalle.mostrar_formas_pago', true),
                    'mostrar_cambio' => (bool) data_get($config, 'detalle.mostrar_cambio', true),
                    'mostrar_impuestos' => (bool) data_get($config, 'detalle.mostrar_impuestos', true),
                    'mostrar_igtf' => (bool) data_get($config, 'detalle.mostrar_igtf', true),
                    'mostrar_totales_alternos' => (bool) data_get($config, 'detalle.mostrar_totales_alternos', true),
                ],
                'formato' => [
                    'familia_fuente' => $this->normalizeChoice(trim((string) data_get($config, 'formato.familia_fuente', 'clean')), self::FONT_FAMILIES, 'clean'),
                    'preset_texto' => $preset,
                    'tamano_base' => $baseSize,
                    'tamano_titulo' => $titleSize,
                    'altura_linea' => $lineHeight,
                    'densidad' => $this->normalizeChoice(trim((string) data_get($config, 'formato.densidad', 'normal')), self::DENSITY_MODES, 'normal'),
                    'estilo_separador' => $this->normalizeChoice(trim((string) data_get($config, 'formato.estilo_separador', 'guiones')), self::SEPARATOR_STYLES, 'guiones'),
                    'logo_ancho_px' => $this->resolveLogoWidthByPaper($width, data_get($config, 'formato.logo_ancho_px')),
                    'escala_logo' => 1.0,
                ],
                'pie' => [
                    'mostrar_gracias' => (bool) data_get($config, 'pie.mostrar_gracias', true),
                    'mensaje_gracias' => $this->nullableString(data_get($config, 'pie.mensaje_gracias')),
                    'nota_legal' => $this->nullableString(data_get($config, 'pie.nota_legal')),
                    'mostrar_qr' => (bool) data_get($config, 'pie.mostrar_qr', false),
                    'codigo_tipo' => $this->normalizeChoice(trim((string) data_get($config, 'pie.codigo_tipo', 'qr')), self::CODE_TYPES, 'qr'),
                    'texto_qr' => $this->nullableString(data_get($config, 'pie.texto_qr')),
                    'tamano_qr' => $this->clampInt(
                        (int) data_get($config, 'pie.tamano_qr', $qrBounds['default']),
                        $qrBounds['min'],
                        $qrBounds['max']
                    ),
                    'mostrar_linea_corte' => (bool) data_get($config, 'pie.mostrar_linea_corte', true),
                    'mostrar_etiqueta_copia' => (bool) data_get($config, 'pie.mostrar_etiqueta_copia', false),
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $format
     */
    private function resolveTextPresetName(string $preset, int $width, array $format = []): string
    {
        if (array_key_exists($preset, self::TEXT_PRESETS)) {
            return $preset;
        }

        $base = (int) ($format['tamano_base'] ?? 0);
        $title = (int) ($format['tamano_titulo'] ?? 0);
        $lineHeight = isset($format['altura_linea']) ? round((float) $format['altura_linea'], 2) : null;

        foreach (self::TEXT_PRESETS as $name => $definition) {
            if ($base === $definition['base'] && $title === $definition['title'] && $lineHeight === round($definition['line_height'], 2)) {
                return $name;
            }
        }

        return $width <= 58 ? 'compacto' : 'normal';
    }

    /**
     * @param  string[]  $allowed
     */
    private function normalizeChoice(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function resolveLogoWidthByPaper(int $width, mixed $configured = null): int
    {
        $bounds = $this->resolveLogoWidthBounds($width);
        $numeric = (int) ($configured ?? 0);

        return $this->clampInt(
            $numeric > 0 ? $numeric : $bounds['default'],
            $bounds['min'],
            $bounds['max']
        );
    }

    /**
     * @return array{min:int,max:int,default:int}
     */
    private function resolveLogoWidthBounds(int $width): array
    {
        return $width <= 58 ? self::LOGO_WIDTH_LIMITS[58] : self::LOGO_WIDTH_LIMITS[80];
    }

    /**
     * @return array{min:int,max:int,default:int}
     */
    private function resolveQrSizeBounds(int $width): array
    {
        return $width <= 58 ? self::QR_SIZE_LIMITS[58] : self::QR_SIZE_LIMITS[80];
    }

    private function clampInt(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }

    private function clampFloat(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }

    private function normalizeImageDataUri(mixed $value): ?string
    {
        $text = trim((string) $value);
        if ($text === '' || !Str::startsWith($text, 'data:image/')) {
            return null;
        }

        return Str::limit($text, 2_000_000, '');
    }

    private function resolveCompanyLogoPath(?string $path): ?string
    {
        $value = trim((string) $path);
        if ($value === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $value);
        if (!str_starts_with($normalized, self::COMPANY_LOGO_DIRECTORY . '/')) {
            return null;
        }

        return $normalized;
    }

    private function storeCompanyLogo(UploadedFile $logo): string
    {
        $directory = public_path(self::COMPANY_LOGO_DIRECTORY);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $mime = strtolower((string) $logo->getMimeType());
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            'image/gif' => 'gif',
            default => strtolower((string) $logo->extension()),
        };

        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if ($extension === '') {
            $extension = 'png';
        }

        $fileName = 'company-logo-' . Str::lower(Str::ulid()->toBase32()) . '.' . $extension;
        $logo->move($directory, $fileName);

        return self::COMPANY_LOGO_DIRECTORY . '/' . $fileName;
    }

    private function deleteCompanyLogoIfCustom(?string $path): void
    {
        $logoPath = $this->resolveCompanyLogoPath($path);
        if ($logoPath === null) {
            return;
        }

        $fullPath = public_path($logoPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(Request $request, string $table, int $recordId, string $action, ?array $before, ?array $after, string $detail): void
    {
        if (!Schema::hasTable('audit_log')) {
            return;
        }

        $user = $request->user();
        $payload = [
            'tabla' => $table,
            'registro_id' => $recordId,
            'accion' => Str::lower(trim($action)),
            'usuario_id' => $user ? (int) $user->id : null,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'payload_json' => json_encode([
                'module' => 'configuracion.tickets-termicos',
                'route' => $request->path(),
                'method' => $request->method(),
                'before' => $before,
                'after' => $after,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'detalles' => $detail,
            'created_at' => now(),
        ];

        $columns = array_flip(Schema::getColumnListing('audit_log'));
        $filtered = array_intersect_key($payload, $columns);
        if ($filtered === []) {
            return;
        }

        DB::table('audit_log')->insert($filtered);
    }
}
