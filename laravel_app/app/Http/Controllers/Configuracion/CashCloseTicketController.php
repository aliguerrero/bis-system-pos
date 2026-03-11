<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use App\Models\TicketTermicoPlantilla;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashCloseTicketController extends Controller
{
    private const COMPANY_CODE = 'principal';

    /**
     * @var array<string, array<string, int|string>>
     */
    private const TEMPLATE_MAP = [
        'cash_close_58mm' => ['width' => 58, 'label' => 'Cierre de caja 58 mm'],
        'cash_close_80mm' => ['width' => 80, 'label' => 'Cierre de caja 80 mm'],
    ];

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
     * @var array<int, array{min:int,max:int,default:int}>
     */
    private const LOGO_WIDTH_LIMITS = [
        58 => ['min' => 48, 'max' => 320, 'default' => 132],
        80 => ['min' => 48, 'max' => 500, 'default' => 168],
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

        return view('configuracion.tickets-cierre-caja', [
            'company' => $this->normalizeCompany($company),
            'templates' => $templates,
            'uiOptions' => [
                'alignments' => self::HEADER_ALIGNMENTS,
                'fontFamilies' => self::FONT_FAMILIES,
                'densities' => self::DENSITY_MODES,
                'separatorStyles' => self::SEPARATOR_STYLES,
            ],
        ]);
    }

    public function saveTemplate(Request $request, string $codigo): JsonResponse
    {
        if (!array_key_exists($codigo, self::TEMPLATE_MAP)) {
            abort(404);
        }

        $meta = self::TEMPLATE_MAP[$codigo];
        $width = (int) $meta['width'];
        $logoBounds = $this->resolveLogoWidthBounds($width);

        $request->merge([
            'nombre' => trim((string) $request->input('nombre', '')),
            'etiqueta_copia' => $this->nullableString($request->input('etiqueta_copia')),
            'linea_personalizada' => $this->nullableString($request->input('linea_personalizada')),
            'mensaje_gracias' => $this->nullableString($request->input('mensaje_gracias')),
            'nota_legal' => $this->nullableString($request->input('nota_legal')),
            'copias' => $this->normalizeIntegerInput($request->input('copias')),
            'tamano_base' => $this->normalizeIntegerInput($request->input('tamano_base')),
            'tamano_titulo' => $this->normalizeIntegerInput($request->input('tamano_titulo')),
            'altura_linea' => $this->normalizeDecimalInput($request->input('altura_linea')),
            'logo_ancho_px' => $this->normalizeIntegerInput($request->input('logo_ancho_px')),
        ]);

        $validator = validator($request->all(), [
            'nombre' => ['required', 'string', 'max:120'],
            'activa' => ['nullable', 'boolean'],
            'copias' => ['required', 'integer', 'min:1', 'max:3'],
            'corte_final' => ['nullable', 'boolean'],
            'etiqueta_copia' => ['nullable', 'string', 'max:80'],
            'mostrar_logo' => ['nullable', 'boolean'],
            'alineacion_encabezado' => ['required', Rule::in(self::HEADER_ALIGNMENTS)],
            'mostrar_nombre_comercial' => ['nullable', 'boolean'],
            'mostrar_razon_social' => ['nullable', 'boolean'],
            'mostrar_documento_fiscal' => ['nullable', 'boolean'],
            'mostrar_sucursal' => ['nullable', 'boolean'],
            'mostrar_fecha_hora' => ['nullable', 'boolean'],
            'mostrar_numero_documento' => ['nullable', 'boolean'],
            'linea_personalizada' => ['nullable', 'string', 'max:120'],
            'mostrar_usuario_apertura' => ['nullable', 'boolean'],
            'mostrar_usuario_cierre' => ['nullable', 'boolean'],
            'mostrar_apertura' => ['nullable', 'boolean'],
            'mostrar_totales_operacion' => ['nullable', 'boolean'],
            'mostrar_totales_por_metodo' => ['nullable', 'boolean'],
            'mostrar_arqueo' => ['nullable', 'boolean'],
            'mostrar_facturas' => ['nullable', 'boolean'],
            'mostrar_observaciones' => ['nullable', 'boolean'],
            'mostrar_diferencia' => ['nullable', 'boolean'],
            'familia_fuente' => ['required', Rule::in(self::FONT_FAMILIES)],
            'tamano_base' => ['required', 'integer', 'min:8', 'max:18'],
            'tamano_titulo' => ['required', 'integer', 'min:10', 'max:24'],
            'altura_linea' => ['required', 'numeric', 'min:1', 'max:2'],
            'densidad' => ['required', Rule::in(self::DENSITY_MODES)],
            'estilo_separador' => ['required', Rule::in(self::SEPARATOR_STYLES)],
            'logo_ancho_px' => ['required', 'integer', 'min:' . $logoBounds['min'], 'max:' . $logoBounds['max']],
            'mostrar_gracias' => ['nullable', 'boolean'],
            'mensaje_gracias' => ['nullable', 'string', 'max:120'],
            'nota_legal' => ['nullable', 'string', 'max:250'],
            'mostrar_linea_corte' => ['nullable', 'boolean'],
            'mostrar_etiqueta_copia' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'La plantilla debe tener un nombre visible.',
            'copias.min' => 'La cantidad de copias debe ser al menos 1.',
            'copias.max' => 'La cantidad de copias no puede exceder 3.',
            'tamano_base.min' => 'El tamano base no puede ser menor a 8.',
            'tamano_titulo.max' => 'El tamano del titulo no puede exceder 24.',
            'altura_linea.max' => 'El interlineado no puede ser mayor a 2.00.',
            'logo_ancho_px.min' => 'El ancho del logo no puede ser menor a 48 px.',
            'logo_ancho_px.max' => 'El ancho del logo excede el limite permitido para este ancho de papel.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $base = (int) $request->input('tamano_base', 11);
            $title = (int) $request->input('tamano_titulo', 15);
            if ($title < ($base + 1)) {
                $validator->errors()->add('tamano_titulo', 'El tamano de titulo debe ser al menos 1 punto mayor que la letra base.');
            }
        });

        $payload = $validator->validate();
        $payload['ancho_mm'] = $width;

        $template = $this->ensureTemplate($codigo, (int) $meta['width'], (string) $meta['label']);
        $before = $this->normalizeTemplate($template);
        $template->fill([
            'nombre' => trim((string) $payload['nombre']),
            'tipo_impresion' => 'browser',
            'activa' => (bool) ($payload['activa'] ?? true),
            'configuracion_json' => $this->buildTemplateConfig($payload),
        ])->save();

        $after = $this->normalizeTemplate($template->fresh());
        $this->writeAudit(
            $request,
            'ticket_termico_plantillas',
            (int) $template->id,
            'update',
            $before,
            $after,
            'Actualizacion de plantilla de ticket de cierre de caja.',
            'configuracion.tickets-cierre-caja'
        );

        return response()->json([
            'ok' => true,
            'message' => sprintf('Plantilla de cierre %s actualizada correctamente.', $after['ancho_mm'] . ' mm'),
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
        $format = is_array($config['formato'] ?? null) ? $config['formato'] : [];
        $baseSize = $this->clampInt((int) ($format['tamano_base'] ?? ($width <= 58 ? 10 : 11)), 8, 18);
        $titleSize = $this->clampInt((int) ($format['tamano_titulo'] ?? ($width <= 58 ? 13 : 15)), 10, 24);
        if ($titleSize < ($baseSize + 1)) {
            $titleSize = $baseSize + 1;
        }
        $lineHeight = $this->clampFloat((float) ($format['altura_linea'] ?? ($width <= 58 ? 1.22 : 1.28)), 1.00, 2.00);
        $fontFamily = trim((string) ($format['familia_fuente'] ?? 'clean'));
        if (!in_array($fontFamily, self::FONT_FAMILIES, true)) {
            $fontFamily = 'clean';
        }
        $config['formato']['familia_fuente'] = $fontFamily;
        $config['formato']['tamano_base'] = $baseSize;
        $config['formato']['tamano_titulo'] = $titleSize;
        $config['formato']['altura_linea'] = $lineHeight;
        $config['formato']['logo_ancho_px'] = $this->resolveLogoWidthByPaper($width, $format['logo_ancho_px'] ?? null);
        $config['formato']['escala_logo'] = 1.0;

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
        $width = ((int) ($payload['ancho_mm'] ?? 58)) <= 58 ? 58 : 80;
        $baseSize = $this->clampInt((int) ($payload['tamano_base'] ?? ($width <= 58 ? 10 : 11)), 8, 18);
        $titleSize = $this->clampInt((int) ($payload['tamano_titulo'] ?? ($width <= 58 ? 13 : 15)), 10, 24);
        if ($titleSize < ($baseSize + 1)) {
            $titleSize = $baseSize + 1;
        }
        $lineHeight = $this->clampFloat((float) ($payload['altura_linea'] ?? ($width <= 58 ? 1.22 : 1.28)), 1.00, 2.00);

        return [
            'impresion' => [
                'copias' => max(1, min(3, (int) ($payload['copias'] ?? 1))),
                'auto_imprimir' => false,
                'abrir_gaveta' => false,
                'corte_final' => (bool) ($payload['corte_final'] ?? true),
                'etiqueta_copia' => $this->nullableString($payload['etiqueta_copia'] ?? null) ?? 'CIERRE',
            ],
            'encabezado' => [
                'mostrar_logo' => (bool) ($payload['mostrar_logo'] ?? false),
                'alineacion' => trim((string) ($payload['alineacion_encabezado'] ?? 'center')),
                'mostrar_nombre_comercial' => (bool) ($payload['mostrar_nombre_comercial'] ?? false),
                'mostrar_razon_social' => (bool) ($payload['mostrar_razon_social'] ?? false),
                'mostrar_documento_fiscal' => (bool) ($payload['mostrar_documento_fiscal'] ?? false),
                'mostrar_telefonos' => false,
                'mostrar_email' => false,
                'mostrar_sitio_web' => false,
                'mostrar_direccion' => false,
                'mostrar_sucursal' => (bool) ($payload['mostrar_sucursal'] ?? false),
                'mostrar_fecha_hora' => (bool) ($payload['mostrar_fecha_hora'] ?? false),
                'mostrar_numero_documento' => (bool) ($payload['mostrar_numero_documento'] ?? false),
                'linea_personalizada' => $this->nullableString($payload['linea_personalizada'] ?? null),
            ],
            'detalle' => [
                'mostrar_usuario_apertura' => (bool) ($payload['mostrar_usuario_apertura'] ?? false),
                'mostrar_usuario_cierre' => (bool) ($payload['mostrar_usuario_cierre'] ?? false),
                'mostrar_apertura' => (bool) ($payload['mostrar_apertura'] ?? false),
                'mostrar_totales_operacion' => (bool) ($payload['mostrar_totales_operacion'] ?? false),
                'mostrar_totales_por_metodo' => (bool) ($payload['mostrar_totales_por_metodo'] ?? false),
                'mostrar_arqueo' => (bool) ($payload['mostrar_arqueo'] ?? false),
                'mostrar_facturas' => (bool) ($payload['mostrar_facturas'] ?? false),
                'mostrar_observaciones' => (bool) ($payload['mostrar_observaciones'] ?? false),
                'mostrar_diferencia' => (bool) ($payload['mostrar_diferencia'] ?? false),
            ],
            'formato' => [
                'familia_fuente' => in_array(trim((string) ($payload['familia_fuente'] ?? 'clean')), self::FONT_FAMILIES, true)
                    ? trim((string) ($payload['familia_fuente'] ?? 'clean'))
                    : 'clean',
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
                'mostrar_qr' => false,
                'codigo_tipo' => 'qr',
                'texto_qr' => '',
                'tamano_qr' => 96,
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
                'logo_ancho_px' => $this->resolveLogoWidthByPaper($width),
                'escala_logo' => 1.0,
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

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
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

    private function resolveCompanyLogoPath(?string $path): ?string
    {
        $value = trim((string) $path);
        if ($value === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $value);
        if (!str_starts_with($normalized, 'assets/images/company/')) {
            return null;
        }

        return $normalized;
    }

    /**
     * @return array{min:int,max:int,default:int}
     */
    private function resolveLogoWidthBounds(int $width): array
    {
        return $width <= 58 ? self::LOGO_WIDTH_LIMITS[58] : self::LOGO_WIDTH_LIMITS[80];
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

    private function clampInt(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }

    private function clampFloat(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function writeAudit(
        Request $request,
        string $table,
        int $recordId,
        string $action,
        ?array $before,
        ?array $after,
        string $detail,
        string $module
    ): void {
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
                'module' => $module,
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
