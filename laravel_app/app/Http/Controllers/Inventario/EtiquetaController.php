<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Support\PosEquipoRegistry;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Mike42\Escpos\EscposImage;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Throwable;

class EtiquetaController extends Controller
{
    private const CONFIG_CODE = 'global';
    private const COMPANY_CODE = 'principal';
    private const COMPANY_LOGO_DIRECTORY = 'assets/images/company';

    /**
     * @var array<int, string>
     */
    private const FORMAT_OPTIONS = ['a4', 'thermal_58', 'thermal_80'];

    /**
     * @var array<int, string>
     */
    private const CODE_TYPE_OPTIONS = ['qr', 'barcode'];

    /**
     * @var array<int, string>
     */
    private const THERMAL_ORIENTATION_OPTIONS = ['horizontal', 'vertical'];

    public function __construct(
        private readonly PosEquipoRegistry $equipoRegistry
    ) {
    }

    public function getConfig(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => 'Configuracion de etiquetas cargada.',
            'data' => $this->loadConfig(),
        ]);
    }

    public function saveConfig(Request $request): JsonResponse
    {
        if (!Schema::hasTable('inventario_etiqueta_configuraciones')) {
            return response()->json([
                'ok' => false,
                'message' => 'No existe la tabla de configuracion de etiquetas. Ejecuta migraciones.',
            ], 503);
        }

        $payload = $request->validate([
            'formato' => ['nullable', Rule::in(self::FORMAT_OPTIONS)],
            'layout' => ['nullable', 'array'],
            'contenido' => ['nullable', 'array'],
            'version' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $config = $this->normalizeConfig($payload);
        $userId = $request->user() ? (int) $request->user()->id : null;
        $now = now();
        $before = $this->loadConfig();

        DB::table('inventario_etiqueta_configuraciones')->updateOrInsert(
            ['codigo' => self::CONFIG_CODE],
            [
                'version' => (int) ($config['version'] ?? 1),
                'configuracion_json' => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now,
                'updated_at' => $now,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]
        );

        $this->writeAudit(
            $request,
            'inventario_etiqueta_configuraciones',
            0,
            'update',
            $before,
            $config,
            'Actualizacion de plantilla global de etiquetas de inventario.'
        );

        return response()->json([
            'ok' => true,
            'message' => 'Plantilla global de etiquetas guardada.',
            'data' => $config,
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'producto_id' => ['nullable', 'integer', 'min:1'],
            'config' => ['nullable', 'array'],
        ]);

        $stored = $this->loadConfig();
        $incoming = is_array($payload['config'] ?? null) ? $payload['config'] : [];
        $config = $this->normalizeConfig(array_replace_recursive($stored, $incoming));
        $product = $this->resolvePreviewProduct((int) ($payload['producto_id'] ?? 0));
        $labels = $this->buildLabelsFromItems(collect([[
            'producto_id' => (int) ($product['id'] ?? 0),
            'cantidad' => 1,
        ]]), $config);

        return response()->json([
            'ok' => true,
            'message' => 'Vista previa generada.',
            'data' => [
                'config' => $config,
                'product' => $product,
                'html' => view('inventario.etiquetas.partials.preview', [
                    'labels' => $labels,
                    'config' => $config,
                    'mode' => 'preview',
                ])->render(),
            ],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $all = $request->boolean('all');
        $perPage = $all
            ? max(1, min(5000, (int) $request->integer('per_page', 5000)))
            : max(8, min(50, (int) $request->integer('per_page', 16)));
        $page = max(1, (int) $request->integer('page', 1));

        $query = DB::table('productos as p')
            ->select(['p.id', 'p.sku', 'p.nombre', 'p.moneda', 'p.precio_base'])
            ->where('p.activo', '=', 1);

        if ($q !== '') {
            $query->where(function ($builder) use ($q): void {
                $builder
                    ->where('p.sku', 'like', '%' . $q . '%')
                    ->orWhere('p.nombre', 'like', '%' . $q . '%');
            });
        }

        $paginator = $query->orderBy('p.nombre')->paginate($perPage, ['*'], 'page', $page);
        $items = collect($paginator->items());
        $rates = $this->resolveRatesForCurrencies(
            $items->map(static fn (object $row): string => strtoupper(trim((string) ($row->moneda ?? 'VES'))))->all()
        );

        $rows = $items->map(function (object $row) use ($rates): array {
            $currency = $this->normalizeCurrency((string) ($row->moneda ?? 'VES'));
            $price = round((float) ($row->precio_base ?? 0), 2);
            $rate = $rates[$currency] ?? null;
            $priceVes = $currency === 'VES'
                ? $price
                : (($rate !== null && $rate > 0) ? round($price * $rate, 2) : null);

            return [
                'id' => (int) ($row->id ?? 0),
                'sku' => trim((string) ($row->sku ?? '')),
                'nombre' => trim((string) ($row->nombre ?? '')),
                'moneda' => $currency,
                'precio' => number_format($price, 2, '.', ''),
                'precio_label' => number_format($price, 2, ',', '.'),
                'precio_ves' => $priceVes !== null ? number_format($priceVes, 2, '.', '') : null,
                'precio_ves_label' => $priceVes !== null ? number_format($priceVes, 2, ',', '.') : 'N/D',
            ];
        })->values()->all();

        if ($all) {
            return response()->json([
                'ok' => true,
                'message' => 'Productos disponibles para etiquetas.',
                'rows' => $rows,
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => count($rows),
                    'total' => count($rows),
                    'all_results' => true,
                ],
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Productos disponibles para etiquetas.',
            'rows' => $rows,
            'meta' => [
                'current_page' => (int) $paginator->currentPage(),
                'last_page' => (int) $paginator->lastPage(),
                'per_page' => (int) $paginator->perPage(),
                'total' => (int) $paginator->total(),
            ],
        ]);
    }

    public function printerStatus(Request $request): JsonResponse
    {
        $config = $this->loadConfig();
        $format = trim((string) ($config['formato'] ?? 'a4'));
        $requiresThermal = $format !== 'a4';
        $equipo = $this->resolveLabelPrinterEquipo($request);
        $status = [
            'can_print' => !$requiresThermal,
            'requires_thermal' => $requiresThermal,
            'requires_client' => !$requiresThermal,
            'print_mode' => $requiresThermal ? 'unavailable' : 'browser_local',
            'format' => $format,
            'config' => $config,
            'equipo' => null,
            'message' => $requiresThermal
                ? 'La impresion termica directa se validara segun la impresora configurada en este equipo.'
                : 'La plantilla actual se imprimira desde el navegador.',
        ];

        if (is_array($equipo)) {
            $status['equipo'] = [
                'id' => (int) ($equipo['id'] ?? 0),
                'nombre' => trim((string) ($equipo['nombre_visible'] ?? $equipo['nombre'] ?? 'Equipo POS')),
                'usa_impresora_termica' => (bool) ($equipo['usa_impresora_termica'] ?? false),
                'impresora_driver' => trim((string) ($equipo['impresora_driver'] ?? '')),
                'impresora_ancho_mm' => ((int) ($equipo['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58,
            ];
        }

        if (!$requiresThermal) {
            return response()->json([
                'ok' => true,
                'message' => $status['message'],
                'data' => $status,
            ]);
        }

        $requiredWidth = $format === 'thermal_80' ? 80 : 58;
        $status = array_merge(
            $status,
            $this->resolveThermalPrinterAvailability(is_array($equipo) ? $equipo : null, $requiredWidth)
        );

        return response()->json([
            'ok' => true,
            'message' => $status['message'],
            'data' => $status,
        ]);
    }

    public function print(Request $request): JsonResponse|Response
    {
        $payload = $request->validate([
            'formato' => ['required', Rule::in(self::FORMAT_OPTIONS)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:500'],
            'config' => ['nullable', 'array'],
            'browser_print' => ['nullable', 'boolean'],
            'autoprint' => ['nullable', 'boolean'],
            'embedded' => ['nullable', 'boolean'],
        ]);

        $config = $this->resolveRuntimeConfig($payload);
        $items = collect($payload['items'] ?? [])->map(static fn (array $row): array => [
            'producto_id' => (int) ($row['producto_id'] ?? 0),
            'cantidad' => (int) ($row['cantidad'] ?? 1),
        ]);
        $labels = $this->buildLabelsFromItems($items, $config);
        if ($labels->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontraron productos validos para imprimir etiquetas.',
            ], 422);
        }

        $format = trim((string) ($payload['formato'] ?? 'a4'));
        $browserPrint = (bool) ($payload['browser_print'] ?? false);
        if ($format === 'a4') {
            return response(view('inventario.etiquetas.print', [
                'labels' => $labels,
                'config' => $config,
                'autoprint' => (bool) ($payload['autoprint'] ?? false),
                'embedded' => (bool) ($payload['embedded'] ?? false),
            ])->render(), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        $thermalWidth = $format === 'thermal_80' ? 80 : 58;
        if ($browserPrint) {
            $images = $this->buildThermalBrowserLabelImages($labels, $config, $thermalWidth);
            if ($images === []) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No se pudieron preparar las etiquetas termicas para impresion en navegador.',
                ], 422);
            }

            return response(view('printing.thermal-labels', [
                'images' => $images,
                'config' => $config,
                'paperWidthMm' => $this->resolveThermalLabelPaperWidthMm($config, $thermalWidth),
                'autoprint' => (bool) ($payload['autoprint'] ?? false),
                'embedded' => (bool) ($payload['embedded'] ?? false),
                'title' => 'Etiquetas termicas de inventario',
            ])->render(), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        $result = $this->printThermalLabels($request, $labels, $config, $thermalWidth);
        if (($result['ok'] ?? false) === true) {
            $this->writeAudit(
                $request,
                'inventario_etiquetas',
                0,
                'print',
                null,
                [
                    'formato' => $format,
                    'cantidad_etiquetas' => $labels->count(),
                ],
                'Impresion termica de etiquetas de inventario.'
            );
        }

        return response()->json($result, ($result['ok'] ?? false) ? 200 : (int) ($result['status'] ?? 422));
    }

    public function pdf(Request $request): Response|JsonResponse
    {
        $payload = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:500'],
            'config' => ['nullable', 'array'],
        ]);

        $config = $this->resolveRuntimeConfig($payload);
        $items = collect($payload['items'] ?? [])->map(static fn (array $row): array => [
            'producto_id' => (int) ($row['producto_id'] ?? 0),
            'cantidad' => (int) ($row['cantidad'] ?? 1),
        ]);
        $labels = $this->buildLabelsFromItems($items, $config);
        if ($labels->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No hay etiquetas validas para exportar.',
            ], 422);
        }

        $lines = ['Etiquetas de inventario', 'Generado: ' . now()->format('d/m/Y h:i A'), ''];
        foreach ($labels as $label) {
            $lines[] = (string) ($label['nombre'] ?? '');
            $lines[] = 'SKU: ' . (string) ($label['sku'] ?? '--');
            $displayCurrency = trim((string) ($label['precio_mostrar_moneda'] ?? 'VES'));
            $displayPrice = trim((string) ($label['precio_mostrar_label'] ?? '0,00'));
            $lines[] = 'Precio: ' . $displayCurrency . ' ' . $displayPrice;
            if (trim((string) ($label['precio_ves_label'] ?? '')) !== '' && trim((string) ($label['precio_mostrar_modo'] ?? '')) !== 'ves') {
                $lines[] = 'Equivalente Bs: ' . (string) ($label['precio_ves_label'] ?? '');
            }
            $lines[] = 'Codigo: ' . (string) ($label['codigo_valor'] ?? '--');
            $lines[] = str_repeat('-', 38);
        }

        $filename = 'inventario-etiquetas-' . now()->format('Ymd-His') . '.pdf';
        $this->writeAudit(
            $request,
            'inventario_etiquetas',
            0,
            'export',
            null,
            ['formato' => 'pdf', 'cantidad_etiquetas' => $labels->count()],
            'Exportacion PDF de etiquetas de inventario.'
        );

        return response($this->buildSimplePdfBinary($lines), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function resolveRuntimeConfig(array $payload): array
    {
        $stored = $this->loadConfig();
        $incoming = is_array($payload['config'] ?? null) ? $payload['config'] : [];
        if (isset($payload['formato'])) {
            $incoming['formato'] = (string) $payload['formato'];
        }

        return $this->normalizeConfig(array_replace_recursive($stored, $incoming));
    }

    /**
     * @return array<string, mixed>
     */
    private function loadConfig(): array
    {
        if (!Schema::hasTable('inventario_etiqueta_configuraciones')) {
            return $this->defaultConfig();
        }

        $row = DB::table('inventario_etiqueta_configuraciones')
            ->where('codigo', '=', self::CONFIG_CODE)
            ->first(['configuracion_json', 'version']);

        if ($row === null) {
            return $this->defaultConfig();
        }

        $decoded = [];
        if (is_string($row->configuracion_json) && trim($row->configuracion_json) !== '') {
            $parsed = json_decode($row->configuracion_json, true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }
        if (!isset($decoded['version']) && isset($row->version)) {
            $decoded['version'] = (int) $row->version;
        }

        return $this->normalizeConfig($decoded);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function normalizeConfig(array $config): array
    {
        $defaults = $this->defaultConfig();
        $merged = array_replace_recursive($defaults, $config);
        $format = trim((string) ($merged['formato'] ?? 'a4'));
        if (!in_array($format, self::FORMAT_OPTIONS, true)) {
            $format = 'a4';
        }

        $layout = is_array($merged['layout'] ?? null) ? $merged['layout'] : [];
        $content = is_array($merged['contenido'] ?? null) ? $merged['contenido'] : [];
        $codeType = trim((string) ($content['codigo_tipo'] ?? 'qr'));
        $priceMode = trim((string) ($content['precio_modo'] ?? 'moneda_registrada'));
        $thermalOrientation = strtolower(trim((string) ($layout['thermal_orientation'] ?? 'horizontal')));
        if (!in_array($codeType, self::CODE_TYPE_OPTIONS, true)) {
            $codeType = 'qr';
        }
        if (!in_array($priceMode, ['moneda_registrada', 'ves'], true)) {
            $priceMode = 'moneda_registrada';
        }
        if (!in_array($thermalOrientation, self::THERMAL_ORIENTATION_OPTIONS, true)) {
            $thermalOrientation = 'horizontal';
        }
        $fontFamily = $this->normalizeLabelFontFamily((string) ($layout['font_family'] ?? 'Arial'));

        return [
            'version' => max(1, min(99, (int) ($merged['version'] ?? 1))),
            'formato' => $format,
            'layout' => [
                'label_width_mm' => max(20, min(220, (float) ($layout['label_width_mm'] ?? 50))),
                'label_height_mm' => max(15, min(100, (float) ($layout['label_height_mm'] ?? 30))),
                'margin_top_mm' => max(0, min(30, (float) ($layout['margin_top_mm'] ?? 8))),
                'margin_right_mm' => max(0, min(30, (float) ($layout['margin_right_mm'] ?? 8))),
                'margin_bottom_mm' => max(0, min(30, (float) ($layout['margin_bottom_mm'] ?? 8))),
                'margin_left_mm' => max(0, min(30, (float) ($layout['margin_left_mm'] ?? 8))),
                'gap_h_mm' => max(0, min(20, (float) ($layout['gap_h_mm'] ?? 3))),
                'gap_v_mm' => max(0, min(20, (float) ($layout['gap_v_mm'] ?? 3))),
                'columns' => max(1, min(6, (int) ($layout['columns'] ?? 4))),
                'thermal_orientation' => $thermalOrientation,
                'align' => in_array(($layout['align'] ?? 'left'), ['left', 'center', 'right'], true) ? $layout['align'] : 'left',
                'font_family' => $fontFamily,
                'font_size_pt' => max(7, min(22, (float) ($layout['font_size_pt'] ?? 10))),
                'title_size_pt' => max(8, min(28, (float) ($layout['title_size_pt'] ?? 11))),
                'price_size_pt' => max(8, min(96, (float) ($layout['price_size_pt'] ?? 12))),
                'logo_width_mm' => max(8, min(80, (float) ($layout['logo_width_mm'] ?? 14))),
                'code_size_px' => max(72, min(460, (int) ($layout['code_size_px'] ?? 120))),
            ],
            'contenido' => [
                'mostrar_logo' => (bool) ($content['mostrar_logo'] ?? true),
                'mostrar_empresa' => (bool) ($content['mostrar_empresa'] ?? true),
                'mostrar_producto' => (bool) ($content['mostrar_producto'] ?? true),
                'mostrar_sku' => (bool) ($content['mostrar_sku'] ?? true),
                'mostrar_precio' => (bool) ($content['mostrar_precio'] ?? true),
                'mostrar_moneda' => (bool) ($content['mostrar_moneda'] ?? true),
                'precio_modo' => $priceMode,
                'mostrar_codigo' => (bool) ($content['mostrar_codigo'] ?? true),
                'codigo_tipo' => $codeType,
                'texto_adicional' => Str::limit(trim((string) ($content['texto_adicional'] ?? '')), 180, ''),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultConfig(): array
    {
        return [
            'version' => 1,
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
                'mostrar_logo' => true,
                'mostrar_empresa' => true,
                'mostrar_producto' => true,
                'mostrar_sku' => true,
                'mostrar_precio' => true,
                'mostrar_moneda' => true,
                'precio_modo' => 'moneda_registrada',
                'mostrar_codigo' => true,
                'codigo_tipo' => 'qr',
                'texto_adicional' => '',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePreviewProduct(int $productId): array
    {
        $query = DB::table('productos')
            ->select(['id', 'sku', 'nombre', 'moneda', 'precio_base'])
            ->where('activo', '=', 1);

        if ($productId > 0) {
            $query->where('id', '=', $productId);
        }

        $row = $query->orderBy('nombre')->first();
        if ($row === null) {
            return [
                'id' => 0,
                'sku' => 'SKU-DEMO',
                'nombre' => 'Producto de muestra',
                'moneda' => 'VES',
                'precio_base' => '0.00',
                'precio_label' => '0,00',
                'precio_ves_label' => '0,00',
            ];
        }

        $currency = $this->normalizeCurrency((string) ($row->moneda ?? 'VES'));
        $price = round((float) ($row->precio_base ?? 0), 2);
        $rates = $this->resolveRatesForCurrencies([$currency]);
        $priceVes = $currency === 'VES' ? $price : (($rates[$currency] ?? 0) > 0 ? round($price * (float) $rates[$currency], 2) : null);

        return [
            'id' => (int) ($row->id ?? 0),
            'sku' => trim((string) ($row->sku ?? '')),
            'nombre' => trim((string) ($row->nombre ?? '')),
            'moneda' => $currency,
            'precio_base' => number_format($price, 2, '.', ''),
            'precio_label' => number_format($price, 2, ',', '.'),
            'precio_ves_label' => $priceVes !== null ? number_format($priceVes, 2, ',', '.') : 'N/D',
        ];
    }

    /**
     * @param  Collection<int, array<string, int>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    private function buildLabelsFromItems(Collection $items, array $config): Collection
    {
        $normalizedItems = $items
            ->map(static function (array $row): array {
                return [
                    'producto_id' => max(0, (int) ($row['producto_id'] ?? 0)),
                    'cantidad' => max(1, min(500, (int) ($row['cantidad'] ?? 1))),
                ];
            })
            ->filter(static fn (array $row): bool => $row['producto_id'] > 0)
            ->values();

        if ($normalizedItems->isEmpty()) {
            return collect();
        }

        $productIds = $normalizedItems->pluck('producto_id')->unique()->values()->all();
        $products = DB::table('productos')
            ->select(['id', 'sku', 'nombre', 'moneda', 'precio_base'])
            ->whereIn('id', $productIds)
            ->where('activo', '=', 1)
            ->get()
            ->keyBy(static fn (object $row): int => (int) ($row->id ?? 0));

        if ($products->isEmpty()) {
            return collect();
        }

        $currencyRates = $this->resolveRatesForCurrencies(
            $products->map(static fn (object $row): string => strtoupper(trim((string) ($row->moneda ?? 'VES'))))->values()->all()
        );
        $company = $this->resolveCompany();
        $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
        $content = is_array($config['contenido'] ?? null) ? $config['contenido'] : [];
        $codeType = trim((string) ($content['codigo_tipo'] ?? 'qr'));
        $priceMode = trim((string) ($content['precio_modo'] ?? 'moneda_registrada'));
        if (!in_array($priceMode, ['moneda_registrada', 'ves'], true)) {
            $priceMode = 'moneda_registrada';
        }
        $codeSizePx = max(72, min(460, (int) ($layout['code_size_px'] ?? 120)));

        $labels = collect();
        foreach ($normalizedItems as $item) {
            $product = $products->get((int) $item['producto_id']);
            if ($product === null) {
                continue;
            }

            $currency = $this->normalizeCurrency((string) ($product->moneda ?? 'VES'));
            $price = round((float) ($product->precio_base ?? 0), 2);
            $rate = (float) ($currencyRates[$currency] ?? 0);
            $priceVes = $currency === 'VES' ? $price : ($rate > 0 ? round($price * $rate, 2) : null);
            $displayCurrency = $currency;
            $displayPrice = $price;
            if ($priceMode === 'ves' && $priceVes !== null) {
                $displayCurrency = 'VES';
                $displayPrice = $priceVes;
            }
            $sku = trim((string) ($product->sku ?? ''));
            $name = trim((string) ($product->nombre ?? 'Producto'));
            $codeValue = $this->sanitizePrintableCode($sku !== '' ? $sku : ('PRD' . (int) ($product->id ?? 0)));
            $codeDataUri = $this->buildCodeDataUri($codeType, $codeValue, $codeSizePx);

            for ($index = 1; $index <= (int) $item['cantidad']; $index++) {
                $labels->push([
                    'producto_id' => (int) ($product->id ?? 0),
                    'sku' => $sku,
                    'nombre' => $name,
                    'moneda' => $currency,
                    'precio' => $price,
                    'precio_label' => number_format($price, 2, ',', '.'),
                    'precio_ves' => $priceVes,
                    'precio_ves_label' => $priceVes !== null ? number_format($priceVes, 2, ',', '.') : '',
                    'precio_mostrar_modo' => $priceMode,
                    'precio_mostrar_moneda' => $displayCurrency,
                    'precio_mostrar' => $displayPrice,
                    'precio_mostrar_label' => number_format($displayPrice, 2, ',', '.'),
                    'codigo_valor' => $codeValue,
                    'codigo_tipo' => $codeType,
                    'codigo_data_uri' => $codeDataUri,
                    'empresa_nombre' => (string) ($company['nombre'] ?? ''),
                    'empresa_logo_url' => (string) ($company['logo_url'] ?? ''),
                    'empresa_logo_data_uri' => (string) ($company['logo_data_uri'] ?? ''),
                    'empresa_logo_binary' => $company['logo_binary'] ?? null,
                    'texto_adicional' => trim((string) ($content['texto_adicional'] ?? '')),
                    'indice' => $index,
                ]);
            }
        }

        return $labels->values();
    }

    /**
     * @param  array<int, string>  $currencyCodes
     * @return array<string, float>
     */
    private function resolveRatesForCurrencies(array $currencyCodes): array
    {
        $codes = collect($currencyCodes)
            ->map(fn (mixed $code): string => $this->normalizeCurrency((string) $code))
            ->filter(static fn (string $code): bool => $code !== '')
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            return ['VES' => 1.0];
        }

        $rates = ['VES' => 1.0];
        if (!Schema::hasTable('tasas_cambio')) {
            return $rates;
        }

        $pairsNeeded = $codes->filter(static fn (string $code): bool => $code !== 'VES')->values();
        if ($pairsNeeded->isEmpty()) {
            return $rates;
        }

        $hasActualizadaEn = Schema::hasColumn('tasas_cambio', 'actualizada_en');
        $hasUpdatedAt = Schema::hasColumn('tasas_cambio', 'updated_at');
        $hasId = Schema::hasColumn('tasas_cambio', 'id');

        $columns = ['moneda_origen', 'moneda_destino', 'valor'];
        if ($hasActualizadaEn) {
            $columns[] = 'actualizada_en';
        }
        if ($hasUpdatedAt) {
            $columns[] = 'updated_at';
        }

        $query = DB::table('tasas_cambio')
            ->select($columns)
            ->where(function ($innerQuery) use ($pairsNeeded): void {
                $innerQuery
                    ->whereIn('moneda_origen', $pairsNeeded->all())
                    ->where('moneda_destino', '=', 'VES')
                    ->orWhere(function ($inverse) use ($pairsNeeded): void {
                        $inverse
                            ->where('moneda_origen', '=', 'VES')
                            ->whereIn('moneda_destino', $pairsNeeded->all());
                    });
            });

        if ($hasActualizadaEn) {
            $query->orderByDesc('actualizada_en');
        }
        if ($hasUpdatedAt) {
            $query->orderByDesc('updated_at');
        } elseif ($hasId) {
            $query->orderByDesc('id');
        }

        $rows = $query->get();

        foreach ($pairsNeeded as $currency) {
            $direct = $rows->first(function (object $row) use ($currency): bool {
                return $this->normalizeCurrency((string) ($row->moneda_origen ?? '')) === $currency
                    && $this->normalizeCurrency((string) ($row->moneda_destino ?? '')) === 'VES'
                    && (float) ($row->valor ?? 0) > 0;
            });

            if ($direct !== null) {
                $rates[$currency] = round((float) ($direct->valor ?? 0), 2);
                continue;
            }

            $inverse = $rows->first(function (object $row) use ($currency): bool {
                return $this->normalizeCurrency((string) ($row->moneda_origen ?? '')) === 'VES'
                    && $this->normalizeCurrency((string) ($row->moneda_destino ?? '')) === $currency
                    && (float) ($row->valor ?? 0) > 0;
            });

            if ($inverse !== null) {
                $inverseValue = (float) ($inverse->valor ?? 0);
                if ($inverseValue > 0) {
                    $rates[$currency] = round(1 / $inverseValue, 2);
                }
            }
        }

        return $rates;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCompany(): array
    {
        $default = [
            'nombre' => config('app.name', 'BIS System'),
            'logo_path' => null,
            'logo_url' => '',
            'logo_data_uri' => '',
            'logo_binary' => null,
        ];

        if (!Schema::hasTable('empresa_configuraciones')) {
            return $default;
        }

        $row = DB::table('empresa_configuraciones')
            ->where('codigo', '=', self::COMPANY_CODE)
            ->first(['nombre_comercial', 'razon_social', 'logo_path']);

        if ($row === null) {
            return $default;
        }

        $name = trim((string) ($row->nombre_comercial ?? ''));
        if ($name === '') {
            $name = trim((string) ($row->razon_social ?? ''));
        }
        if ($name === '') {
            $name = $default['nombre'];
        }

        $logoPath = $this->normalizeCompanyLogoPath((string) ($row->logo_path ?? ''));
        if ($logoPath === null) {
            return array_merge($default, ['nombre' => $name]);
        }

        $base = [
            'nombre' => $name,
            'logo_path' => $logoPath,
            'logo_url' => asset($logoPath),
            'logo_data_uri' => '',
            'logo_binary' => null,
        ];

        $full = public_path($logoPath);
        if (!is_file($full)) {
            return $base;
        }

        $binary = @file_get_contents($full);
        if (!is_string($binary) || $binary === '') {
            return $base;
        }

        $mime = 'image/png';
        $imageInfo = @getimagesizefromstring($binary);
        if (is_array($imageInfo) && isset($imageInfo['mime']) && is_string($imageInfo['mime'])) {
            $mime = $imageInfo['mime'];
        }

        return array_merge($base, [
            'logo_data_uri' => 'data:' . $mime . ';base64,' . base64_encode($binary),
            'logo_binary' => $binary,
        ]);
    }

    private function normalizeCompanyLogoPath(string $path): ?string
    {
        $value = trim($path);
        if ($value === '') {
            return null;
        }
        $normalized = str_replace('\\', '/', $value);
        if (!str_starts_with($normalized, self::COMPANY_LOGO_DIRECTORY . '/')) {
            return null;
        }

        return $normalized;
    }

    private function normalizeCurrency(string $currency): string
    {
        $code = strtoupper(trim($currency));
        if ($code === '' || $code === 'VEF') {
            return 'VES';
        }
        return $code;
    }

    private function normalizeLabelFontFamily(string $fontFamily): string
    {
        $value = trim($fontFamily);
        $options = [
            'Arial',
            'Segoe UI',
            'Tahoma',
            'Verdana',
            'Calibri',
            'Courier New',
            'Times New Roman',
        ];

        foreach ($options as $option) {
            if (strcasecmp($value, $option) === 0) {
                return $option;
            }
        }

        return 'Arial';
    }

    private function sanitizePrintableCode(string $value): string
    {
        $clean = strtoupper(trim(preg_replace('/\s+/', '', $value)));
        if ($clean === '') {
            return 'LABEL-' . strtoupper(Str::random(6));
        }
        return Str::limit($clean, 80, '');
    }

    private function buildCodeDataUri(string $type, string $value, int $size): ?string
    {
        if ($value === '') {
            return null;
        }

        if ($type === 'barcode') {
            return $this->buildBarcodeDataUri($value, max(120, $size), max(48, (int) round($size * 0.42)));
        }

        try {
            $qrCode = new QrCode(
                data: $value,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Low,
                size: max(120, min(480, $size)),
                margin: 1,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                foregroundColor: new Color(0, 0, 0),
                backgroundColor: new Color(255, 255, 255),
            );
            $writer = new PngWriter();
            $result = $writer->write($qrCode);
            $png = $result->getString();
            return 'data:image/png;base64,' . base64_encode($png);
        } catch (Throwable) {
            return null;
        }
    }

    private function buildBarcodeDataUri(string $value, int $width, int $height): string
    {
        $clean = preg_replace('/[^0-9A-Z\-\. \$\/\+\%]/', '', strtoupper($value));
        if ($clean === '') {
            $clean = 'CODE39';
        }

        if (function_exists('imagecreatetruecolor')) {
            $canvas = imagecreatetruecolor($width, $height);
            if ($canvas !== false) {
                $white = imagecolorallocate($canvas, 255, 255, 255);
                $black = imagecolorallocate($canvas, 17, 24, 39);
                imagefill($canvas, 0, 0, $white);

                $this->drawCode39Barcode($canvas, $clean, 4, 2, max(12, $width - 8), max(18, $height - 18), $black);

                imagestring($canvas, 2, max(4, (int) round(($width - (strlen($clean) * 6)) / 2)), $height - 13, $clean, $black);
                ob_start();
                imagepng($canvas);
                $png = ob_get_clean();
                imagedestroy($canvas);
                if (is_string($png) && $png !== '') {
                    return 'data:image/png;base64,' . base64_encode($png);
                }
            }
        }

        $rects = [];
        $this->appendCode39SvgRects($rects, $clean, 4, 2, max(12, $width - 8), max(18, $height - 18));

        $safe = htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">'
            . '<rect width="' . $width . '" height="' . $height . '" fill="#ffffff" />'
            . implode('', $rects)
            . '<text x="' . ((int) floor($width / 2)) . '" y="' . ($height - 2) . '" font-size="11" text-anchor="middle" fill="#111827">' . $safe . '</text>'
            . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * @return array<string, string>
     */
    private function code39Patterns(): array
    {
        return [
            '0' => 'nnnwwnwnn',
            '1' => 'wnnwnnnnw',
            '2' => 'nnwwnnnnw',
            '3' => 'wnwwnnnnn',
            '4' => 'nnnwwnnnw',
            '5' => 'wnnwwnnnn',
            '6' => 'nnwwwnnnn',
            '7' => 'nnnwnnwnw',
            '8' => 'wnnwnnwnn',
            '9' => 'nnwwnnwnn',
            'A' => 'wnnnnwnnw',
            'B' => 'nnwnnwnnw',
            'C' => 'wnwnnwnnn',
            'D' => 'nnnnwwnnw',
            'E' => 'wnnnwwnnn',
            'F' => 'nnwnwwnnn',
            'G' => 'nnnnnwwnw',
            'H' => 'wnnnnwwnn',
            'I' => 'nnwnnwwnn',
            'J' => 'nnnnwwwnn',
            'K' => 'wnnnnnnww',
            'L' => 'nnwnnnnww',
            'M' => 'wnwnnnnwn',
            'N' => 'nnnnwnnww',
            'O' => 'wnnnwnnwn',
            'P' => 'nnwnwnnwn',
            'Q' => 'nnnnnnwww',
            'R' => 'wnnnnnwwn',
            'S' => 'nnwnnnwwn',
            'T' => 'nnnnwnwwn',
            'U' => 'wwnnnnnnw',
            'V' => 'nwwnnnnnw',
            'W' => 'wwwnnnnnn',
            'X' => 'nwnnwnnnw',
            'Y' => 'wwnnwnnnn',
            'Z' => 'nwwnwnnnn',
            '-' => 'nwnnnnwnw',
            '.' => 'wwnnnnwnn',
            ' ' => 'nwwnnnwnn',
            '$' => 'nwnwnwnnn',
            '/' => 'nwnwnnnwn',
            '+' => 'nwnnnwnwn',
            '%' => 'nnnwnwnwn',
            '*' => 'nwnnwnwnn',
        ];
    }

    private function code39UnitWidth(string $value, int $availableWidth): int
    {
        $patterns = $this->code39Patterns();
        $encoded = '*' . $value . '*';
        $units = 0;
        foreach (str_split($encoded) as $char) {
            $pattern = $patterns[$char] ?? $patterns['0'];
            foreach (str_split($pattern) as $module) {
                $units += $module === 'w' ? 3 : 1;
            }
            $units += 1;
        }

        return max(1, (int) floor(max(1, $availableWidth) / max(1, $units)));
    }

    private function drawCode39Barcode($canvas, string $value, int $x, int $y, int $width, int $height, int $color): void
    {
        $patterns = $this->code39Patterns();
        $encoded = '*' . $value . '*';
        $unit = $this->code39UnitWidth($value, $width);
        $wide = $unit * 3;
        $cursor = $x;

        foreach (str_split($encoded) as $char) {
            $pattern = $patterns[$char] ?? $patterns['0'];
            foreach (str_split($pattern) as $index => $module) {
                $moduleWidth = $module === 'w' ? $wide : $unit;
                if ($index % 2 === 0) {
                    imagefilledrectangle($canvas, $cursor, $y, $cursor + $moduleWidth - 1, $y + $height, $color);
                }
                $cursor += $moduleWidth;
            }
            $cursor += $unit;
        }
    }

    /**
     * @param  array<int, string>  $rects
     */
    private function appendCode39SvgRects(array &$rects, string $value, int $x, int $y, int $width, int $height): void
    {
        $patterns = $this->code39Patterns();
        $encoded = '*' . $value . '*';
        $unit = $this->code39UnitWidth($value, $width);
        $wide = $unit * 3;
        $cursor = $x;

        foreach (str_split($encoded) as $char) {
            $pattern = $patterns[$char] ?? $patterns['0'];
            foreach (str_split($pattern) as $index => $module) {
                $moduleWidth = $module === 'w' ? $wide : $unit;
                if ($index % 2 === 0) {
                    $rects[] = '<rect x="' . $cursor . '" y="' . $y . '" width="' . $moduleWidth . '" height="' . $height . '" fill="#111827" />';
                }
                $cursor += $moduleWidth;
            }
            $cursor += $unit;
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $labels
     * @return array<string, mixed>
     */
    private function printThermalLabels(Request $request, Collection $labels, array $config, int $thermalWidth): array
    {
        $equipo = $this->resolveLabelPrinterEquipo($request);
        if (!is_array($equipo)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'No se detecto un equipo POS registrado para esta sesion.',
            ];
        }

        $enabled = (bool) ($equipo['usa_impresora_termica'] ?? false);
        if (!$enabled) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'La impresora termica esta desactivada en este equipo.',
            ];
        }

        $equipoWidth = ((int) ($equipo['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58;
        if ($equipoWidth !== $thermalWidth) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'La plantilla ' . $thermalWidth . ' mm no coincide con el ancho de la impresora configurada (' . $equipoWidth . ' mm).',
            ];
        }

        $driver = trim((string) ($equipo['impresora_driver'] ?? ''));
        if (!in_array($driver, ['windows_queue', 'escpos_red'], true)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Driver de impresion termica no valido para etiquetas. Usa Cola Windows RAW o ESC/POS por red.',
            ];
        }

        try {
            if ($driver === 'windows_queue') {
                $runtimeIssue = $this->resolveWindowsQueueRuntimeIssue();
                if ($runtimeIssue !== null) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => $runtimeIssue,
                    ];
                }

                $queueName = trim((string) ($equipo['impresora_nombre'] ?? ''));
                if ($queueName === '') {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => 'No hay cola de impresion configurada en este equipo.',
                    ];
                }

                return $this->printWindowsThermalLabels($labels, $config, $thermalWidth, $queueName);
            } else {
                $host = trim((string) ($equipo['impresora_host'] ?? ''));
                $port = (int) ($equipo['impresora_puerto'] ?? 9100);
                if ($host === '' || $port <= 0) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => 'La impresora de red no tiene host/puerto validos.',
                    ];
                }
                $connector = new NetworkPrintConnector($host, $port, 6);
            }

            $printer = new Printer($connector);
            foreach ($labels as $label) {
                if (!is_array($label)) {
                    continue;
                }
                $this->renderThermalLabel($printer, $label, $config, $thermalWidth);
            }
            $printer->feed(3);
            $printer->cut();
            $printer->close();

            return [
                'ok' => true,
                'status' => 200,
                'message' => 'Etiquetas enviadas a la impresora termica.',
                'data' => [
                    'labels' => $labels->count(),
                    'driver' => $driver,
                    'width_mm' => $thermalWidth,
                ],
            ];
        } catch (Throwable $exception) {
            report($exception);
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'No se pudo imprimir las etiquetas: ' . trim((string) $exception->getMessage()),
            ];
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $labels
     * @return array<string, mixed>
     */
    private function printWindowsThermalLabels(Collection $labels, array $config, int $thermalWidth, string $queueName): array
    {
        $printed = 0;
        $paperWidthMm = $this->resolveThermalLabelPaperWidthMm($config, $thermalWidth);

        try {
            foreach ($labels as $label) {
                if (!is_array($label)) {
                    continue;
                }

                $binary = $this->buildThermalLabelPngBinary($label, $config, $thermalWidth);
                if ($binary === null || $binary === '') {
                    throw new \RuntimeException('No se pudo generar la etiqueta como imagen para la cola Windows.');
                }

                $pngPath = $this->storeTempBinaryPng($binary, 'label-win-gdi-');
                if ($pngPath === null || !is_file($pngPath)) {
                    throw new \RuntimeException('No se pudo preparar el archivo temporal de la etiqueta.');
                }

                try {
                    $this->sendImageToWindowsPrinter($pngPath, $queueName, $paperWidthMm);
                    $printed++;
                } finally {
                    @unlink($pngPath);
                }
            }

            return [
                'ok' => true,
                'status' => 200,
                'message' => 'Etiquetas enviadas a la cola Windows como imagen.',
                'data' => [
                    'labels' => $printed,
                    'driver' => 'windows_queue',
                    'width_mm' => $thermalWidth,
                ],
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'status' => 422,
                'message' => 'No se pudo imprimir las etiquetas: ' . trim((string) $exception->getMessage()),
            ];
        }
    }

    private function resolveThermalLabelPaperWidthMm(array $config, int $thermalWidth): int
    {
        $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
        $orientation = $this->resolveThermalOrientation($config);
        $paperWidth = $orientation === 'horizontal'
            ? (float) ($layout['label_height_mm'] ?? $thermalWidth)
            : (float) ($layout['label_width_mm'] ?? $thermalWidth);
        $paperWidth = max(20.0, min((float) $thermalWidth, $paperWidth));

        return max(20, (int) round($paperWidth));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveLabelPrinterEquipo(Request $request): ?array
    {
        $equipo = $this->equipoRegistry->resolve($request);
        if (is_array($equipo)) {
            return $equipo;
        }

        $user = $request->user();
        $userId = $user && isset($user->id) ? (int) $user->id : 0;
        if ($userId <= 0) {
            return null;
        }

        $recovered = $this->equipoRegistry->recoverPermanentDeviceForRequest($request, $userId, true);
        if (
            !is_array($recovered)
            || !isset($recovered['equipo'])
            || !is_array($recovered['equipo'])
        ) {
            return null;
        }

        $token = trim((string) ($recovered['token'] ?? ''));
        if ($token !== '') {
            $request->headers->set(PosEquipoRegistry::HEADER_NAME, $token);
            $request->session()->put('pos_equipo_token', $token);
            $request->session()->put(
                'pos_equipo_modo',
                (string) (($recovered['equipo']['tipo_registro'] ?? PosEquipoRegistry::MODE_PERMANENTE))
            );
            $request->session()->put(
                'pos_equipo_nombre',
                (string) (($recovered['equipo']['nombre'] ?? $recovered['equipo']['nombre_visible'] ?? ''))
            );
        }

        return $recovered['equipo'];
    }

    /**
     * @param  array<string, mixed>|null  $equipo
     * @return array<string, mixed>
     */
    private function resolveThermalPrinterAvailability(
        ?array $equipo,
        int $requiredWidth,
        ?string $windowsRuntimeIssue = null
    ): array {
        $driver = '';
        $notes = [];
        $canPrintDirectly = false;

        if (!is_array($equipo)) {
            $notes[] = 'No se detecto un equipo POS registrado para esta sesion.';
        } else {
            $enabled = (bool) ($equipo['usa_impresora_termica'] ?? false);
            $driver = trim((string) ($equipo['impresora_driver'] ?? ''));
            $equipoWidth = ((int) ($equipo['impresora_ancho_mm'] ?? 58)) === 80 ? 80 : 58;

            if (!$enabled) {
                $notes[] = 'La impresora termica esta desactivada para este equipo.';
            }

            if ($driver === '') {
                $notes[] = 'No hay un driver termico configurado en este equipo.';
            } elseif (!in_array($driver, ['windows_queue', 'escpos_red'], true)) {
                $notes[] = 'El equipo no tiene un driver termico directo compatible.';
            }

            if ($requiredWidth !== $equipoWidth) {
                $notes[] = 'La plantilla actual requiere ' . $requiredWidth . ' mm y el equipo tiene ' . $equipoWidth . ' mm configurados.';
            }

            $canPrintDirectly = $enabled
                && in_array($driver, ['windows_queue', 'escpos_red'], true)
                && $requiredWidth === $equipoWidth;

            if ($driver === 'windows_queue') {
                $queueName = trim((string) ($equipo['impresora_nombre'] ?? ''));
                if ($queueName === '') {
                    $notes[] = 'No hay cola de impresion configurada en este equipo.';
                    $canPrintDirectly = false;
                }

                $runtimeIssue = $windowsRuntimeIssue ?? $this->resolveWindowsQueueRuntimeIssue();
                if ($runtimeIssue !== null) {
                    $notes[] = $runtimeIssue;
                    $canPrintDirectly = false;
                }
            }

            if ($driver === 'escpos_red') {
                $host = trim((string) ($equipo['impresora_host'] ?? ''));
                $port = (int) ($equipo['impresora_puerto'] ?? 9100);
                if ($host === '' || $port <= 0) {
                    $notes[] = 'La impresora de red no tiene host/puerto validos.';
                    $canPrintDirectly = false;
                }
            }
        }

        if ($canPrintDirectly) {
            $message = $driver === 'windows_queue'
                ? 'La impresora termica esta lista para imprimir etiquetas directamente por la cola Windows RAW.'
                : 'La impresora termica esta lista para imprimir etiquetas directamente por ESC/POS en red.';

            return [
                'can_print' => true,
                'requires_client' => false,
                'print_mode' => $driver,
                'message' => $message,
            ];
        }

        $message = 'La impresion termica directa no esta disponible para este equipo.';
        if ($notes !== []) {
            $message .= ' ' . implode(' ', $notes);
        }

        return [
            'can_print' => false,
            'requires_client' => false,
            'print_mode' => $driver !== '' ? $driver : 'unavailable',
            'message' => $message,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $labels
     * @return array<int, array<string, string>>
     */
    private function buildThermalBrowserLabelImages(Collection $labels, array $config, int $thermalWidth): array
    {
        $images = [];

        foreach ($labels as $label) {
            if (!is_array($label)) {
                continue;
            }

            $binary = $this->buildThermalLabelPngBinary($label, $config, $thermalWidth);
            if (!is_string($binary) || $binary === '') {
                continue;
            }

            $images[] = [
                'src' => 'data:image/png;base64,' . base64_encode($binary),
                'alt' => trim((string) ($label['nombre'] ?? 'Etiqueta de inventario')),
            ];
        }

        return $images;
    }

    private function storeTempBinaryPng(string $binary, string $prefix): ?string
    {
        $directory = storage_path('app/ticket-raster');
        if (!is_dir($directory) && !@mkdir($directory, 0777, true) && !is_dir($directory)) {
            return null;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $prefix . Str::uuid()->toString() . '.png';
        if (@file_put_contents($path, $binary) === false) {
            return null;
        }

        return $path;
    }

    private function sendImageToWindowsPrinter(string $pngPath, string $printerName, int $paperWidthMm): void
    {
        $runtimeIssue = $this->resolveWindowsQueueRuntimeIssue();
        if ($runtimeIssue !== null) {
            throw new \RuntimeException($runtimeIssue);
        }

        $scriptPath = base_path('scripts/print-thermal-image.ps1');
        if (!is_file($scriptPath)) {
            throw new \RuntimeException('No existe el script de impresion Windows requerido para esta cola.');
        }

        $command = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass'
            . ' -File ' . escapeshellarg($scriptPath)
            . ' -ImagePath ' . escapeshellarg($pngPath)
            . ' -PrinterName ' . escapeshellarg($printerName)
            . ' -PaperWidthMm ' . (int) max(20, $paperWidthMm)
            . ' 2>&1';

        $output = [];
        $exitCode = 1;
        @exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            $errorOutput = $this->normalizeConsoleText(implode(' | ', $output));
            throw new \RuntimeException(
                'La cola Windows rechazo la impresion de etiquetas. '
                . trim($errorOutput)
            );
        }
    }

    private function resolveWindowsQueueRuntimeIssue(?string $osFamily = null, ?bool $execAvailable = null): ?string
    {
        $resolvedOsFamily = trim((string) ($osFamily ?? PHP_OS_FAMILY));
        $resolvedOsFamily = $resolvedOsFamily !== '' ? $resolvedOsFamily : 'desconocido';
        $hasExec = $execAvailable ?? function_exists('exec');
        $issues = [];

        if (strcasecmp($resolvedOsFamily, 'Windows') !== 0) {
            $issues[] = 'el servidor actual usa ' . $resolvedOsFamily;
        }
        if (!$hasExec) {
            $issues[] = 'PHP tiene la funcion exec() deshabilitada';
        }

        if ($issues === []) {
            return null;
        }

        return 'La Cola Windows RAW no esta disponible en este entorno porque '
            . implode(' y ', $issues)
            . '. Usa ESC/POS por red o imprime desde un equipo Windows local con la cola compartida.';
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

        $converted = @mb_convert_encoding($text, 'UTF-8', ['UTF-8', 'Windows-1252', 'IBM850', 'IBM437', 'ISO-8859-1']);
        if (is_string($converted) && $converted !== '') {
            return preg_replace('/[^\P{C}\t\r\n]+/u', '', $converted) ?? $converted;
        }

        return preg_replace('/[^\x20-\x7E\r\n\t]/', '', $text) ?? '';
    }

    /**
     * @param  array<string, mixed>  $label
     * @param  array<string, mixed>  $config
     */
    private function renderThermalLabel(Printer $printer, array $label, array $config, int $thermalWidth): void
    {
        $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
        $content = is_array($config['contenido'] ?? null) ? $config['contenido'] : [];
        $alignment = $this->resolveEscposAlignment((string) ($layout['align'] ?? 'left'));
        $orientation = $this->resolveThermalOrientation($config);
        $fontSize = (float) ($layout['font_size_pt'] ?? 10);
        $titleSize = (float) ($layout['title_size_pt'] ?? 11);
        $priceSize = (float) ($layout['price_size_pt'] ?? 12);
        $logoWidthMm = (float) ($layout['logo_width_mm'] ?? 14);
        $rasterLabel = $this->buildThermalLabelPngBinary($label, $config, $thermalWidth);
        if ($rasterLabel !== null && $rasterLabel !== '') {
            $printer->initialize();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            if ($this->printEscposImageBinary($printer, $rasterLabel)) {
                $printer->feed(1);
                return;
            }
        }

        $printer->initialize();
        $printer->setJustification($alignment);
        $printer->setLineSpacing(30);
        $printer->setEmphasis(false);
        $printer->setTextSize(1, 1);

        if ((bool) ($content['mostrar_logo'] ?? true)) {
            $logoBinary = isset($label['empresa_logo_binary']) && is_string($label['empresa_logo_binary'])
                ? $label['empresa_logo_binary']
                : null;
            if (($logoBinary === null || $logoBinary === '') && is_string($label['empresa_logo_data_uri'] ?? null)) {
                $logoBinary = $this->decodeDataUriBinary((string) $label['empresa_logo_data_uri']);
            }
            if ($logoBinary !== null && $logoBinary !== '') {
                $targetWidth = max(
                    48,
                    min($thermalWidth === 80 ? 360 : 260, (int) round(max(8, $logoWidthMm) * 8.2))
                );
                $preparedLogo = $this->prepareMonochromePng($logoBinary, $targetWidth);
                if ($this->printEscposImageBinary($printer, $preparedLogo ?? $logoBinary)) {
                    $printer->feed(1);
                }
            }
        }

        $companyName = trim((string) ($label['empresa_nombre'] ?? ''));
        $productName = trim((string) ($label['nombre'] ?? 'Producto'));
        $sku = trim((string) ($label['sku'] ?? ''));
        $currency = trim((string) ($label['precio_mostrar_moneda'] ?? ($label['moneda'] ?? 'VES')));
        $priceLabel = trim((string) ($label['precio_mostrar_label'] ?? ($label['precio_label'] ?? '0,00')));
        $priceText = ((bool) ($content['mostrar_moneda'] ?? true) ? $currency . ' ' : '') . $priceLabel;

        $printTextLine = function (string $text, string $variant = 'body', bool $emphasis = false) use ($printer, $thermalWidth, $orientation, $fontSize, $titleSize, $priceSize): void {
            $clean = trim($text);
            if ($clean === '') {
                return;
            }

            [$widthMultiplier, $heightMultiplier] = $this->resolveThermalTextMultipliers(
                $variant === 'price' ? $priceSize : ($variant === 'title' ? $titleSize : $fontSize),
                $thermalWidth,
                $orientation,
                $variant
            );

            $printer->setEmphasis($emphasis);
            $printer->setTextSize($widthMultiplier, $heightMultiplier);
            $printer->text($clean . "\n");
            $printer->setTextSize(1, 1);
            $printer->setEmphasis(false);
        };

        $printCodeBlock = function () use ($printer, $label, $layout, $alignment): void {
            $printer->feed(1);
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $codeType = trim((string) ($label['codigo_tipo'] ?? 'qr'));
            $codeValue = $this->sanitizePrintableCode((string) ($label['codigo_valor'] ?? ''));
            $codeSize = max(72, min(460, (int) ($layout['code_size_px'] ?? 120)));
            $printedNativeCode = false;

            if ($codeType === 'barcode') {
                $barcode = $this->sanitizeCode39Value($codeValue);
                if ($barcode !== '') {
                    try {
                        $printer->setBarcodeTextPosition(Printer::BARCODE_TEXT_BELOW);
                        $printer->setBarcodeHeight(max(36, min(120, (int) round($codeSize * 0.40))));
                        $printer->setBarcodeWidth(max(2, min(6, (int) round($codeSize / 70))));
                        $printer->barcode($barcode, Printer::BARCODE_CODE39);
                        $printer->feed(1);
                        $printedNativeCode = true;
                    } catch (Throwable) {
                        $printedNativeCode = false;
                    }
                }
            } else {
                try {
                    $qrSize = max(4, min(12, (int) round($codeSize / 28)));
                    $printer->qrCode($codeValue, Printer::QR_ECLEVEL_L, $qrSize, Printer::QR_MODEL_2);
                    $printer->feed(1);
                    $printedNativeCode = true;
                } catch (Throwable) {
                    $printedNativeCode = false;
                }
            }

            if (!$printedNativeCode) {
                $codeBinary = null;
                if (is_string($label['codigo_data_uri'] ?? null)) {
                    $codeBinary = $this->decodeDataUriBinary((string) $label['codigo_data_uri']);
                }
                if (($codeBinary === null || $codeBinary === '') && $codeValue !== '') {
                    $fallbackUri = $this->buildCodeDataUri($codeType, $codeValue, $codeSize);
                    $codeBinary = is_string($fallbackUri) ? $this->decodeDataUriBinary($fallbackUri) : null;
                }
                if ($this->printEscposImageBinary($printer, $codeBinary)) {
                    $printer->feed(1);
                }
            }

            if ($codeValue !== '') {
                $printer->text($codeValue . "\n");
            }
            $printer->setJustification($alignment);
        };

        if ($orientation === 'vertical') {
            if ((bool) ($content['mostrar_producto'] ?? true)) {
                $printTextLine($productName, 'title', true);
            }
            if ((bool) ($content['mostrar_codigo'] ?? true)) {
                $printCodeBlock();
            }
            if ((bool) ($content['mostrar_precio'] ?? true)) {
                $printTextLine('Precio: ' . $priceText, 'price', true);
            }
            if ((bool) ($content['mostrar_empresa'] ?? true) && $companyName !== '') {
                $printTextLine($companyName, 'body', true);
            }
            if ((bool) ($content['mostrar_sku'] ?? true) && $sku !== '') {
                $printTextLine('SKU: ' . $sku, 'body');
            }
        } else {
            if ((bool) ($content['mostrar_empresa'] ?? true) && $companyName !== '') {
                $printTextLine($companyName, 'body', true);
            }
            if ((bool) ($content['mostrar_producto'] ?? true)) {
                $printTextLine($productName, 'title', true);
            }
            if ((bool) ($content['mostrar_precio'] ?? true)) {
                $printTextLine('Precio: ' . $priceText, 'price', true);
            }
            if ((bool) ($content['mostrar_codigo'] ?? true)) {
                $printCodeBlock();
            }
            if ((bool) ($content['mostrar_sku'] ?? true) && $sku !== '') {
                $printTextLine('SKU: ' . $sku, 'body');
            }
        }

        $extraText = trim((string) ($label['texto_adicional'] ?? ''));
        if ($extraText !== '') {
            $printer->feed(1);
            $printer->text($extraText . "\n");
        }

        $printer->text(str_repeat('-', $thermalWidth === 80 ? 48 : 32) . "\n");
        $printer->feed(1);
    }

    private function resolveEscposAlignment(string $align): int
    {
        $normalized = strtolower(trim($align));
        return match ($normalized) {
            'center' => Printer::JUSTIFY_CENTER,
            'right' => Printer::JUSTIFY_RIGHT,
            default => Printer::JUSTIFY_LEFT,
        };
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function resolveThermalOrientation(array $config): string
    {
        $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
        $orientation = strtolower(trim((string) ($layout['thermal_orientation'] ?? 'horizontal')));

        return in_array($orientation, self::THERMAL_ORIENTATION_OPTIONS, true) ? $orientation : 'horizontal';
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolveThermalTextMultipliers(float $sizePt, int $thermalWidth, string $orientation, string $variant): array
    {
        $normalizedVariant = strtolower(trim($variant));

        if ($normalizedVariant === 'price') {
            if ($thermalWidth === 80) {
                if ($orientation === 'horizontal') {
                    return match (true) {
                        $sizePt >= 34 => [3, 3],
                        $sizePt >= 26 => [2, 2],
                        $sizePt >= 18 => [2, 1],
                        default => [1, 1],
                    };
                }

                return match (true) {
                    $sizePt >= 28 => [2, 2],
                    $sizePt >= 20 => [2, 1],
                    default => [1, 1],
                };
            }

            if ($orientation === 'horizontal') {
                return match (true) {
                    $sizePt >= 26 => [2, 2],
                    $sizePt >= 18 => [2, 1],
                    default => [1, 1],
                };
            }

            return match (true) {
                $sizePt >= 20 => [2, 1],
                default => [1, 1],
            };
        }

        if ($normalizedVariant === 'title') {
            return match (true) {
                $sizePt >= 18 => [2, 1],
                $sizePt >= 13 => [1, 2],
                default => [1, 1],
            };
        }

        return match (true) {
            $sizePt >= 14 => [1, 2],
            default => [1, 1],
        };
    }

    private function sanitizeCode39Value(string $value): string
    {
        $allowed = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ-. $/+%';
        $upper = strtoupper(trim($value));
        $sanitized = '';
        foreach (str_split($upper) as $char) {
            if (str_contains($allowed, $char)) {
                $sanitized .= $char;
            }
        }
        $sanitized = trim($sanitized);
        return Str::limit($sanitized === '' ? 'LABEL' : $sanitized, 64, '');
    }

    private function loadEscposImageFromBinary(string $binary): ?EscposImage
    {
        $tmp = tempnam(sys_get_temp_dir(), 'lbl-');
        if ($tmp === false) {
            return null;
        }
        $tmpFile = $tmp . '.png';
        @rename($tmp, $tmpFile);

        try {
            file_put_contents($tmpFile, $binary);
            return EscposImage::load($tmpFile, false);
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($tmpFile);
        }
    }

    private function decodeDataUriBinary(string $value): ?string
    {
        $raw = trim($value);
        if ($raw === '') {
            return null;
        }
        if (!str_starts_with($raw, 'data:')) {
            return $raw;
        }
        $parts = explode(',', $raw, 2);
        if (count($parts) !== 2) {
            return null;
        }
        [$header, $payload] = $parts;
        if (!str_contains($header, ';base64')) {
            return null;
        }
        $binary = base64_decode($payload, true);
        return is_string($binary) && $binary !== '' ? $binary : null;
    }

    private function printEscposImageBinary(Printer $printer, ?string $binary): bool
    {
        if (!is_string($binary) || $binary === '') {
            return false;
        }

        $image = $this->loadEscposImageFromBinary($binary);
        if ($image === null) {
            return false;
        }

        try {
            $printer->graphics($image);
            return true;
        } catch (Throwable) {
            try {
                $printer->bitImage($image);
                return true;
            } catch (Throwable) {
                return false;
            }
        }
    }

    private function prepareMonochromePng(string $binary, int $targetWidth): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return $binary;
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width <= 0 || $height <= 0) {
            imagedestroy($source);
            return null;
        }

        $newWidth = max(32, min($targetWidth, $width));
        $newHeight = max(16, (int) round(($height * $newWidth) / $width));
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagefilter($canvas, IMG_FILTER_GRAYSCALE);
        imagefilter($canvas, IMG_FILTER_CONTRAST, -20);
        imagefilter($canvas, IMG_FILTER_BRIGHTNESS, 8);

        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        return is_string($png) && $png !== '' ? $png : null;
    }

    /**
     * @param  array<string, mixed>  $label
     * @param  array<string, mixed>  $config
     */
    private function buildThermalLabelPngBinary(array $label, array $config, int $thermalWidth): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return null;
        }

        $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
        $content = is_array($config['contenido'] ?? null) ? $config['contenido'] : [];
        $orientation = $this->resolveThermalOrientation($config);
        if ($orientation === 'horizontal') {
            return $this->buildHorizontalThermalLabelPngBinary($label, $config, $thermalWidth);
        }

        $dotsPerMm = $this->thermalDotsPerMm($thermalWidth);
        $paperDots = $thermalWidth === 80 ? 576 : 384;
        $labelWidthMm = max(20.0, min((float) $thermalWidth, (float) ($layout['label_width_mm'] ?? ($thermalWidth === 80 ? 76 : 54))));
        $labelHeightMm = max(15.0, min(100.0, (float) ($layout['label_height_mm'] ?? 30)));
        $width = max(160, min($paperDots, (int) round($labelWidthMm * $dotsPerMm)));
        $height = max(96, min(1100, (int) round($labelHeightMm * $dotsPerMm)));
        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        $muted = imagecolorallocate($canvas, 70, 70, 70);
        imagefill($canvas, 0, 0, $white);

        $padding = max(8, (int) round(2.2 * $dotsPerMm));
        $lineGap = max(2, (int) round(0.48 * $dotsPerMm));
        $cursorY = $padding;
        $contentWidth = max(40, $width - ($padding * 2));
        $align = in_array(($layout['align'] ?? 'left'), ['left', 'center', 'right'], true) ? (string) $layout['align'] : 'left';
        $codeType = trim((string) ($label['codigo_tipo'] ?? 'qr')) === 'barcode' ? 'barcode' : 'qr';
        $codeValue = $this->sanitizePrintableCode((string) ($label['codigo_valor'] ?? ''));
        $codeSize = max(72, min(460, (int) ($layout['code_size_px'] ?? 120)));
        $logoWidthMm = max(8.0, min(80.0, (float) ($layout['logo_width_mm'] ?? 14)));
        $fontFamily = $this->normalizeLabelFontFamily((string) ($layout['font_family'] ?? 'Arial'));
        $fontSize = (float) ($layout['font_size_pt'] ?? 10);
        $titleSize = (float) ($layout['title_size_pt'] ?? 11);
        $priceSize = (float) ($layout['price_size_pt'] ?? 12);
        $companyName = trim((string) ($label['empresa_nombre'] ?? ''));
        $productName = trim((string) ($label['nombre'] ?? 'Producto'));
        $sku = trim((string) ($label['sku'] ?? ''));
        $currency = trim((string) ($label['precio_mostrar_moneda'] ?? ($label['moneda'] ?? 'VES')));
        $priceLabel = trim((string) ($label['precio_mostrar_label'] ?? ($label['precio_label'] ?? '0,00')));
        $priceText = ((bool) ($content['mostrar_moneda'] ?? true) && $currency !== '' ? $currency . ' ' : '') . $priceLabel;
        $extraText = trim((string) ($label['texto_adicional'] ?? ''));

        $drawText = function (string $text, float $sizePt, bool $bold = false, ?int $color = null, ?string $segmentAlign = null, int $maxLines = 3) use (
            $canvas,
            $black,
            $contentWidth,
            $padding,
            $height,
            $lineGap,
            &$cursorY,
            $align,
            $fontFamily
        ): void {
            $text = trim($text);
            if ($text === '') {
                return;
            }

            $textColor = $color ?? $black;
            $finalAlign = $segmentAlign ?? $align;
            $fontPath = $this->resolveGdFontPath($fontFamily, $bold);
            $fontSize = $this->resolveGdFontSize($sizePt);
            $lines = array_slice($this->wrapGdText($text, $fontPath, $fontSize, $contentWidth), 0, max(1, $maxLines));
            foreach ($lines as $line) {
                $metrics = $this->measureGdText($line, $fontPath, $fontSize);
                if ($cursorY + $metrics['height'] > $height - $padding) {
                    return;
                }

                $x = match ($finalAlign) {
                    'right' => $padding + max(0, $contentWidth - $metrics['width']),
                    'center' => $padding + max(0, (int) floor(($contentWidth - $metrics['width']) / 2)),
                    default => $padding,
                };

                if ($fontPath !== null && function_exists('imagettftext')) {
                    imagettftext($canvas, $fontSize, 0, $x, $cursorY + $metrics['baseline'], $textColor, $fontPath, $line);
                } else {
                    imagestring($canvas, $this->resolveBitmapFont($fontSize), $x, $cursorY, $line, $textColor);
                }
                $cursorY += $metrics['height'] + $lineGap;
            }
        };

        $drawImage = function (?string $binary, int $targetWidth, int $maxHeight, string $segmentAlign = 'center') use (
            $canvas,
            $white,
            $contentWidth,
            $padding,
            $height,
            $lineGap,
            &$cursorY
        ): void {
            if (!is_string($binary) || $binary === '') {
                return;
            }

            $source = @imagecreatefromstring($binary);
            if ($source === false) {
                return;
            }

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            if ($sourceWidth <= 0 || $sourceHeight <= 0) {
                imagedestroy($source);
                return;
            }

            $targetWidth = max(24, min($contentWidth, $targetWidth));
            $targetHeight = max(12, (int) round(($sourceHeight * $targetWidth) / $sourceWidth));
            if ($targetHeight > $maxHeight) {
                $targetHeight = max(12, $maxHeight);
                $targetWidth = max(24, (int) round(($sourceWidth * $targetHeight) / $sourceHeight));
                $targetWidth = min($contentWidth, $targetWidth);
            }
            $remainingHeight = $height - $padding - $cursorY;
            if ($remainingHeight < 8) {
                imagedestroy($source);
                return;
            }
            if ($targetHeight > $remainingHeight) {
                $targetHeight = max(8, $remainingHeight);
                $targetWidth = max(24, (int) round(($sourceWidth * $targetHeight) / $sourceHeight));
                $targetWidth = min($contentWidth, $targetWidth);
            }
            if ($targetHeight <= 0 || $targetWidth <= 0) {
                imagedestroy($source);
                return;
            }

            $x = match ($segmentAlign) {
                'left' => $padding,
                'right' => $padding + max(0, $contentWidth - $targetWidth),
                default => $padding + max(0, (int) floor(($contentWidth - $targetWidth) / 2)),
            };

            $flattened = imagecreatetruecolor($sourceWidth, $sourceHeight);
            if ($flattened !== false) {
                imagefill($flattened, 0, 0, $white);
                imagecopy($flattened, $source, 0, 0, 0, 0, $sourceWidth, $sourceHeight);
                imagecopyresampled($canvas, $flattened, $x, $cursorY, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
                imagedestroy($flattened);
            } else {
                imagecopyresampled($canvas, $source, $x, $cursorY, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
            }
            imagedestroy($source);
            $cursorY += $targetHeight + $lineGap;
        };

        $logoBinary = isset($label['empresa_logo_binary']) && is_string($label['empresa_logo_binary'])
            ? $label['empresa_logo_binary']
            : null;
        if (($logoBinary === null || $logoBinary === '') && is_string($label['empresa_logo_data_uri'] ?? null)) {
            $logoBinary = $this->decodeDataUriBinary((string) $label['empresa_logo_data_uri']);
        }

        $codeBinary = null;
        if (is_string($label['codigo_data_uri'] ?? null)) {
            $codeBinary = $this->decodeDataUriBinary((string) $label['codigo_data_uri']);
        }
        if (($codeBinary === null || $codeBinary === '') && $codeValue !== '') {
            $fallbackUri = $this->buildCodeDataUri($codeType, $codeValue, $codeSize);
            $codeBinary = is_string($fallbackUri) ? $this->decodeDataUriBinary($fallbackUri) : null;
        }

        $drawLogo = function () use ($content, $logoBinary, $logoWidthMm, $dotsPerMm, $height, $drawImage, $align, $orientation): void {
            if (!((bool) ($content['mostrar_logo'] ?? true))) {
                return;
            }
            $drawImage($logoBinary, (int) round($logoWidthMm * $dotsPerMm), (int) round($height * 0.42), $orientation === 'vertical' ? 'center' : $align);
        };
        $drawCode = function () use ($content, $codeBinary, $codeType, $codeSize, $contentWidth, $dotsPerMm, $drawImage): void {
            if (!((bool) ($content['mostrar_codigo'] ?? true))) {
                return;
            }
            if ($codeType === 'barcode') {
                $drawImage($codeBinary, $contentWidth, (int) round(16 * $dotsPerMm), 'center');
                return;
            }
            $target = min($contentWidth, max((int) round(10 * $dotsPerMm), min((int) round(20 * $dotsPerMm), $codeSize)));
            $drawImage($codeBinary, $target, $target, 'center');
        };

        if ($orientation === 'vertical') {
            $drawLogo();
            if ((bool) ($content['mostrar_producto'] ?? true)) {
                $drawText($productName, $titleSize, true, $black, 'center', 3);
            }
            $drawCode();
            if ((bool) ($content['mostrar_precio'] ?? true)) {
                $drawText($priceText, $priceSize, true, $black, 'center', 1);
            }
            if ((bool) ($content['mostrar_empresa'] ?? true) && $companyName !== '') {
                $drawText($companyName, $fontSize, false, $muted, $align, 2);
            }
            if ((bool) ($content['mostrar_sku'] ?? true) && $sku !== '') {
                $drawText('SKU: ' . $sku, $fontSize, false, $muted, $align, 1);
            }
        } else {
            $drawLogo();
            if ((bool) ($content['mostrar_empresa'] ?? true) && $companyName !== '') {
                $drawText($companyName, $fontSize, false, $muted, $align, 2);
            }
            if ((bool) ($content['mostrar_producto'] ?? true)) {
                $drawText($productName, $titleSize, true, $black, $align, 3);
            }
            if ((bool) ($content['mostrar_precio'] ?? true)) {
                $drawText($priceText, $priceSize, true, $black, $align, 1);
            }
            $drawCode();
            if ((bool) ($content['mostrar_sku'] ?? true) && $sku !== '') {
                $drawText('SKU: ' . $sku, $fontSize, false, $muted, $align, 1);
            }
        }

        if ($extraText !== '') {
            $drawText($extraText, $fontSize, false, $black, $align, 2);
        }

        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();
        imagedestroy($canvas);

        return is_string($png) && $png !== '' ? $png : null;
    }

    /**
     * @param  array<string, mixed>  $label
     * @param  array<string, mixed>  $config
     */
    private function buildHorizontalThermalLabelPngBinary(array $label, array $config, int $thermalWidth): ?string
    {
        if (
            !function_exists('imagecreatetruecolor')
            || !function_exists('imagepng')
            || !function_exists('imagerotate')
        ) {
            return null;
        }

        $layout = is_array($config['layout'] ?? null) ? $config['layout'] : [];
        $content = is_array($config['contenido'] ?? null) ? $config['contenido'] : [];
        $dotsPerMm = $this->thermalDotsPerMm($thermalWidth);
        $paperDots = $thermalWidth === 80 ? 576 : 384;
        $labelWidthMm = max(35.0, min(220.0, (float) ($layout['label_width_mm'] ?? ($thermalWidth === 80 ? 112 : 86))));
        $labelHeightMm = max(20.0, min((float) $thermalWidth, (float) ($layout['label_height_mm'] ?? ($thermalWidth === 80 ? 76 : 54))));
        $width = max(220, min(2200, (int) round($labelWidthMm * $dotsPerMm)));
        $height = max(120, min($paperDots, (int) round($labelHeightMm * $dotsPerMm)));

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        $muted = imagecolorallocate($canvas, 66, 66, 66);
        imagefill($canvas, 0, 0, $white);

        $padding = max(8, (int) round(2.0 * $dotsPerMm));
        $gap = max(8, (int) round(1.7 * $dotsPerMm));
        $contentX = $padding;
        $contentY = $padding;
        $contentWidth = max(80, $width - ($padding * 2));
        $contentHeight = max(40, $height - ($padding * 2));
        $align = in_array(($layout['align'] ?? 'left'), ['left', 'center', 'right'], true) ? (string) $layout['align'] : 'left';
        $codeType = trim((string) ($label['codigo_tipo'] ?? 'qr')) === 'barcode' ? 'barcode' : 'qr';
        $codeValue = $this->sanitizePrintableCode((string) ($label['codigo_valor'] ?? ''));
        $codeSize = max(72, min(460, (int) ($layout['code_size_px'] ?? 120)));
        $logoWidthMm = max(8.0, min(80.0, (float) ($layout['logo_width_mm'] ?? 14)));
        $fontFamily = $this->normalizeLabelFontFamily((string) ($layout['font_family'] ?? 'Arial'));
        $fontSize = (float) ($layout['font_size_pt'] ?? 10);
        $titleSize = (float) ($layout['title_size_pt'] ?? 11);
        $priceSize = (float) ($layout['price_size_pt'] ?? 12);
        $companyName = trim((string) ($label['empresa_nombre'] ?? ''));
        $productName = trim((string) ($label['nombre'] ?? 'Producto'));
        $sku = trim((string) ($label['sku'] ?? ''));
        $currency = trim((string) ($label['precio_mostrar_moneda'] ?? ($label['moneda'] ?? 'VES')));
        $priceLabel = trim((string) ($label['precio_mostrar_label'] ?? ($label['precio_label'] ?? '0,00')));
        $priceText = ((bool) ($content['mostrar_moneda'] ?? true) && $currency !== '' ? $currency . ' ' : '') . $priceLabel;
        $extraText = trim((string) ($label['texto_adicional'] ?? ''));

        $logoBinary = isset($label['empresa_logo_binary']) && is_string($label['empresa_logo_binary'])
            ? $label['empresa_logo_binary']
            : null;
        if (($logoBinary === null || $logoBinary === '') && is_string($label['empresa_logo_data_uri'] ?? null)) {
            $logoBinary = $this->decodeDataUriBinary((string) $label['empresa_logo_data_uri']);
        }

        $codeBinary = null;
        if (is_string($label['codigo_data_uri'] ?? null)) {
            $codeBinary = $this->decodeDataUriBinary((string) $label['codigo_data_uri']);
        }
        if (($codeBinary === null || $codeBinary === '') && $codeValue !== '') {
            $fallbackUri = $this->buildCodeDataUri($codeType, $codeValue, $codeSize);
            $codeBinary = is_string($fallbackUri) ? $this->decodeDataUriBinary($fallbackUri) : null;
        }

        $drawImageInBox = function (
            ?string $binary,
            int $targetWidth,
            int $maxHeight,
            int $boxX,
            int $boxY,
            int $boxWidth,
            int $boxHeight,
            string $boxAlign = 'center'
        ) use ($canvas, $white): array {
            if (!is_string($binary) || $binary === '' || $boxWidth <= 0 || $boxHeight <= 0) {
                return ['width' => 0, 'height' => 0];
            }

            $source = @imagecreatefromstring($binary);
            if ($source === false) {
                return ['width' => 0, 'height' => 0];
            }

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            if ($sourceWidth <= 0 || $sourceHeight <= 0) {
                imagedestroy($source);
                return ['width' => 0, 'height' => 0];
            }

            $targetWidth = max(16, min($boxWidth, $targetWidth));
            $targetHeight = max(8, (int) round(($sourceHeight * $targetWidth) / $sourceWidth));
            $heightLimit = max(8, min($boxHeight, $maxHeight));
            if ($targetHeight > $heightLimit) {
                $targetHeight = $heightLimit;
                $targetWidth = max(16, min($boxWidth, (int) round(($sourceWidth * $targetHeight) / $sourceHeight)));
            }

            $targetHeight = min($boxHeight, $targetHeight);
            $targetWidth = min($boxWidth, $targetWidth);
            if ($targetWidth <= 0 || $targetHeight <= 0) {
                imagedestroy($source);
                return ['width' => 0, 'height' => 0];
            }

            $x = match ($boxAlign) {
                'left' => $boxX,
                'right' => $boxX + max(0, $boxWidth - $targetWidth),
                default => $boxX + max(0, (int) floor(($boxWidth - $targetWidth) / 2)),
            };
            $y = $boxY + max(0, (int) floor(($boxHeight - $targetHeight) / 2));

            $flattened = imagecreatetruecolor($sourceWidth, $sourceHeight);
            if ($flattened !== false) {
                imagefill($flattened, 0, 0, $white);
                imagecopy($flattened, $source, 0, 0, 0, 0, $sourceWidth, $sourceHeight);
                imagecopyresampled($canvas, $flattened, $x, $y, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
                imagedestroy($flattened);
            } else {
                imagecopyresampled($canvas, $source, $x, $y, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
            }

            imagedestroy($source);

            return ['width' => $targetWidth, 'height' => $targetHeight];
        };

        $drawTextBox = function (
            string $text,
            float $sizePt,
            bool $bold,
            int $color,
            int $boxX,
            int $boxY,
            int $boxWidth,
            int $boxHeight,
            string $boxAlign,
            int $maxLines,
            float $minSizePt = 7.0
        ) use ($canvas, $fontFamily): int {
            $text = trim($text);
            if ($text === '' || $boxWidth <= 0 || $boxHeight <= 0) {
                return 0;
            }

            $fontPath = $this->resolveGdFontPath($fontFamily, $bold);
            $fontSize = $this->resolveGdFontSize($sizePt);
            $minFontSize = $this->resolveGdFontSize($minSizePt);
            $lines = [''];
            $lineGap = 2;
            $totalHeight = 0;

            while ($fontSize >= $minFontSize) {
                $wrapped = $this->wrapGdText($text, $fontPath, $fontSize, $boxWidth);
                $candidateLines = array_slice($wrapped, 0, max(1, $maxLines));
                $candidateGap = max(1, (int) round($fontSize * 0.12));
                $candidateHeight = 0;
                foreach ($candidateLines as $line) {
                    $candidateHeight += $this->measureGdText($line, $fontPath, $fontSize)['height'];
                }
                if (count($candidateLines) > 1) {
                    $candidateHeight += $candidateGap * (count($candidateLines) - 1);
                }

                if (count($wrapped) <= $maxLines && $candidateHeight <= $boxHeight) {
                    $lines = $candidateLines;
                    $lineGap = $candidateGap;
                    $totalHeight = $candidateHeight;
                    break;
                }

                $fontSize--;
            }

            if ($totalHeight <= 0) {
                $lines = array_slice($this->wrapGdText($text, $fontPath, $fontSize, $boxWidth), 0, max(1, $maxLines));
                $lineGap = max(1, (int) round($fontSize * 0.12));
                foreach ($lines as $line) {
                    $totalHeight += $this->measureGdText($line, $fontPath, $fontSize)['height'];
                }
                if (count($lines) > 1) {
                    $totalHeight += $lineGap * (count($lines) - 1);
                }
            }

            $cursorY = $boxY;
            $maxY = $boxY + $boxHeight;
            foreach ($lines as $line) {
                $metrics = $this->measureGdText($line, $fontPath, $fontSize);
                if ($cursorY + $metrics['height'] > $maxY) {
                    break;
                }

                $x = match ($boxAlign) {
                    'right' => $boxX + max(0, $boxWidth - $metrics['width']),
                    'center' => $boxX + max(0, (int) floor(($boxWidth - $metrics['width']) / 2)),
                    default => $boxX,
                };

                if ($fontPath !== null && function_exists('imagettftext')) {
                    imagettftext($canvas, $fontSize, 0, $x, $cursorY + $metrics['baseline'], $color, $fontPath, $line);
                } else {
                    imagestring($canvas, $this->resolveBitmapFont($fontSize), $x, $cursorY, $line, $color);
                }

                $cursorY += $metrics['height'] + $lineGap;
            }

            return min($boxHeight, max(0, $cursorY - $boxY - $lineGap));
        };

        $logoTargetWidth = 0;
        if ((bool) ($content['mostrar_logo'] ?? true) && is_string($logoBinary) && $logoBinary !== '') {
            $logoTargetWidth = (int) round($logoWidthMm * $dotsPerMm);
        }

        $codeTargetWidth = 0;
        $codeTargetHeight = 0;
        if ((bool) ($content['mostrar_codigo'] ?? true) && is_string($codeBinary) && $codeBinary !== '') {
            if ($codeType === 'barcode') {
                $codeTargetWidth = max(96, min($codeSize, (int) round($contentWidth * 0.36)));
                $codeTargetHeight = max(32, min((int) round($contentHeight * 0.56), (int) round($codeTargetWidth * 0.42)));
            } else {
                $codeTargetWidth = max(64, min($codeSize, $contentHeight, (int) round($contentWidth * 0.28)));
                $codeTargetHeight = $codeTargetWidth;
            }
        }

        $minimumTextWidth = max(92, (int) round(22 * $dotsPerMm));
        $reservedCodeWidth = $codeTargetWidth > 0 ? $codeTargetWidth + $gap : 0;
        if ($logoTargetWidth > 0) {
            $logoTargetWidth = min(
                $logoTargetWidth,
                max(0, $contentWidth - $reservedCodeWidth - $minimumTextWidth - $gap),
                (int) round($contentWidth * 0.45)
            );
        }

        $measureTextWidth = function (string $text, float $sizePt, bool $bold = false) use ($fontFamily): int {
            $text = trim($text);
            if ($text === '') {
                return 0;
            }

            $fontPath = $this->resolveGdFontPath($fontFamily, $bold);
            $fontSize = $this->resolveGdFontSize($sizePt);

            return $this->measureGdText($text, $fontPath, $fontSize)['width'];
        };
        $measureTextBoxHeight = function (
            string $text,
            float $sizePt,
            bool $bold,
            int $boxWidth,
            int $boxHeight,
            int $maxLines,
            float $minSizePt = 7.0
        ) use ($fontFamily): int {
            $text = trim($text);
            if ($text === '' || $boxWidth <= 0 || $boxHeight <= 0) {
                return 0;
            }

            $fontPath = $this->resolveGdFontPath($fontFamily, $bold);
            $fontSize = $this->resolveGdFontSize($sizePt);
            $minFontSize = $this->resolveGdFontSize($minSizePt);

            while ($fontSize >= $minFontSize) {
                $wrapped = $this->wrapGdText($text, $fontPath, $fontSize, $boxWidth);
                $lines = array_slice($wrapped, 0, max(1, $maxLines));
                $lineGap = max(1, (int) round($fontSize * 0.12));
                $height = 0;
                foreach ($lines as $line) {
                    $height += $this->measureGdText($line, $fontPath, $fontSize)['height'];
                }
                if (count($lines) > 1) {
                    $height += $lineGap * (count($lines) - 1);
                }

                if (count($wrapped) <= $maxLines && $height <= $boxHeight) {
                    return min($boxHeight, $height);
                }

                $fontSize--;
            }

            return min($boxHeight, max(0, $this->measureGdText($text, $fontPath, $fontSize)['height']));
        };

        $textNeededWidth = $minimumTextWidth;
        if ((bool) ($content['mostrar_empresa'] ?? true) && $companyName !== '') {
            $textNeededWidth = max($textNeededWidth, $measureTextWidth($companyName, $fontSize));
        }
        if ((bool) ($content['mostrar_producto'] ?? true)) {
            $textNeededWidth = max($textNeededWidth, $measureTextWidth($productName, $titleSize, true));
        }
        if ((bool) ($content['mostrar_precio'] ?? true)) {
            $textNeededWidth = max($textNeededWidth, $measureTextWidth($priceText, $priceSize, true));
        }
        if ((bool) ($content['mostrar_sku'] ?? true) && $sku !== '') {
            $textNeededWidth = max($textNeededWidth, $measureTextWidth('SKU: ' . $sku, $fontSize));
        }
        if ($extraText !== '') {
            $textNeededWidth = max($textNeededWidth, $measureTextWidth($extraText, $fontSize));
        }

        $availableTextWidth = max(
            $minimumTextWidth,
            $contentWidth
                - ($logoTargetWidth > 0 ? $logoTargetWidth + $gap : 0)
                - ($codeTargetWidth > 0 ? $codeTargetWidth + $gap : 0)
        );
        $textNeededWidth = min($availableTextWidth, max($minimumTextWidth, $textNeededWidth + $gap));
        $compactContentWidth = $textNeededWidth
            + ($logoTargetWidth > 0 ? $logoTargetWidth + $gap : 0)
            + ($codeTargetWidth > 0 ? $codeTargetWidth + $gap : 0);
        $compactContentWidth = min($contentWidth, max($minimumTextWidth, $compactContentWidth));
        $contentX += max(0, (int) floor(($contentWidth - $compactContentWidth) / 2));
        $contentWidth = $compactContentWidth;
        $cropLeft = $contentX;
        $cropRight = $contentX + $contentWidth;

        $x = $contentX;
        if ($logoTargetWidth > 0) {
            $drawImageInBox($logoBinary, $logoTargetWidth, $contentHeight, $x, $contentY, $logoTargetWidth, $contentHeight, 'center');
            $x += $logoTargetWidth + $gap;
        }

        $codeX = $contentX + $contentWidth;
        if ($codeTargetWidth > 0) {
            $codeX -= $codeTargetWidth;
            $drawImageInBox($codeBinary, $codeTargetWidth, $codeTargetHeight, $codeX, $contentY, $codeTargetWidth, $contentHeight, 'center');
        }

        $textRight = $codeTargetWidth > 0 ? $codeX - $gap : $contentX + $contentWidth;
        $textWidth = max(40, $textRight - $x);
        $textAlign = 'center';
        $textGap = max(2, (int) round(0.45 * $dotsPerMm));
        $textSegments = [];
        if ((bool) ($content['mostrar_empresa'] ?? true) && $companyName !== '') {
            $textSegments[] = [$companyName, $fontSize, false, $muted, 1, 7.0];
        }
        if ((bool) ($content['mostrar_producto'] ?? true)) {
            $textSegments[] = [$productName, $titleSize, true, $black, 2, 7.5];
        }
        if ((bool) ($content['mostrar_precio'] ?? true)) {
            $textSegments[] = [$priceText, $priceSize, true, $black, 1, 12.0];
        }
        if ((bool) ($content['mostrar_sku'] ?? true) && $sku !== '') {
            $textSegments[] = ['SKU: ' . $sku, $fontSize, false, $muted, 1, 7.0];
        }
        if ($extraText !== '') {
            $textSegments[] = [$extraText, $fontSize, false, $black, 1, 7.0];
        }

        $measuredSegments = [];
        $textBlockHeight = 0;
        foreach ($textSegments as $segment) {
            [$text, $sizePt, $bold, $color, $maxLines, $minSizePt] = $segment;
            $segmentHeight = $measureTextBoxHeight($text, $sizePt, $bold, $textWidth, $contentHeight, $maxLines, $minSizePt);
            if ($segmentHeight <= 0) {
                continue;
            }
            $measuredSegments[] = [$text, $sizePt, $bold, $color, $maxLines, $minSizePt, $segmentHeight];
            $textBlockHeight += $segmentHeight;
        }
        if (count($measuredSegments) > 1) {
            $textBlockHeight += $textGap * (count($measuredSegments) - 1);
        }

        $textY = $contentY + max(0, (int) floor(($contentHeight - $textBlockHeight) / 2));
        $textBottom = $contentY + $contentHeight;
        foreach ($measuredSegments as $segment) {
            [$text, $sizePt, $bold, $color, $maxLines, $minSizePt] = $segment;
            $used = $drawTextBox($text, $sizePt, $bold, $color, $x, $textY, $textWidth, max(12, $textBottom - $textY), $textAlign, $maxLines, $minSizePt);
            $textY += $used > 0 ? $used + $textGap : 0;
        }

        if (function_exists('imagecrop')) {
            $cropPadding = max($padding, (int) round(1.2 * $dotsPerMm));
            $cropX = max(0, min($contentX, $cropLeft) - $cropPadding);
            $cropWidth = min($width - $cropX, max(120, (int) round(($cropRight - $cropLeft) + ($cropPadding * 2))));
            $cropped = imagecrop($canvas, [
                'x' => $cropX,
                'y' => 0,
                'width' => $cropWidth,
                'height' => $height,
            ]);
            if ($cropped !== false) {
                imagedestroy($canvas);
                $canvas = $cropped;
            }
        }

        $rotated = imagerotate($canvas, 90, $white);
        imagedestroy($canvas);
        if ($rotated === false) {
            return null;
        }

        ob_start();
        imagepng($rotated);
        $png = ob_get_clean();
        imagedestroy($rotated);

        return is_string($png) && $png !== '' ? $png : null;
    }

    private function thermalDotsPerMm(int $thermalWidth): float
    {
        return $thermalWidth === 80 ? 576 / 80 : 384 / 58;
    }

    private function resolveGdFontPath(string $fontFamily = 'Arial', bool $bold = false): ?string
    {
        $family = $this->normalizeLabelFontFamily($fontFamily);
        $windowsFonts = [
            'Arial' => ['regular' => 'C:\\Windows\\Fonts\\arial.ttf', 'bold' => 'C:\\Windows\\Fonts\\arialbd.ttf'],
            'Segoe UI' => ['regular' => 'C:\\Windows\\Fonts\\segoeui.ttf', 'bold' => 'C:\\Windows\\Fonts\\segoeuib.ttf'],
            'Tahoma' => ['regular' => 'C:\\Windows\\Fonts\\tahoma.ttf', 'bold' => 'C:\\Windows\\Fonts\\tahomabd.ttf'],
            'Verdana' => ['regular' => 'C:\\Windows\\Fonts\\verdana.ttf', 'bold' => 'C:\\Windows\\Fonts\\verdanab.ttf'],
            'Calibri' => ['regular' => 'C:\\Windows\\Fonts\\calibri.ttf', 'bold' => 'C:\\Windows\\Fonts\\calibrib.ttf'],
            'Courier New' => ['regular' => 'C:\\Windows\\Fonts\\cour.ttf', 'bold' => 'C:\\Windows\\Fonts\\courbd.ttf'],
            'Times New Roman' => ['regular' => 'C:\\Windows\\Fonts\\times.ttf', 'bold' => 'C:\\Windows\\Fonts\\timesbd.ttf'],
        ];
        $projectFontDirectories = [
            resource_path('fonts'),
            public_path('fonts'),
            public_path('assets/fonts'),
            storage_path('app/fonts'),
        ];

        $style = $bold ? 'bold' : 'regular';
        $fallbackStyle = $bold ? 'regular' : 'bold';
        $candidates = [
            $windowsFonts[$family][$style] ?? null,
            $windowsFonts[$family][$fallbackStyle] ?? null,
            $windowsFonts['Arial'][$style],
            $windowsFonts['Arial'][$fallbackStyle],
        ];

        foreach ($projectFontDirectories as $directory) {
            $candidates[] = $directory . DIRECTORY_SEPARATOR . ($bold ? 'DejaVuSans-Bold.ttf' : 'DejaVuSans.ttf');
            $candidates[] = $directory . DIRECTORY_SEPARATOR . 'DejaVuSans.ttf';
        }

        $candidates[] = $bold ? '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf' : '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
        $candidates[] = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

        foreach ($candidates as $path) {
            if ($this->canUseGdFontPath($path)) {
                return $path;
            }
        }

        return null;
    }

    private function canUseGdFontPath(mixed $path): bool
    {
        if (!is_string($path) || trim($path) === '') {
            return false;
        }

        $path = trim($path);
        if (!$this->isPathAllowedByOpenBaseDir($path)) {
            return false;
        }

        return @is_file($path) && @is_readable($path);
    }

    private function isPathAllowedByOpenBaseDir(string $path): bool
    {
        $openBaseDir = trim((string) ini_get('open_basedir'));
        if ($openBaseDir === '') {
            return true;
        }

        $normalizedPath = $this->normalizePathForOpenBaseDirComparison($path);
        if ($normalizedPath === '') {
            return false;
        }

        $allowedDirectories = explode(PATH_SEPARATOR, $openBaseDir);
        foreach ($allowedDirectories as $allowedDirectory) {
            $normalizedAllowedDirectory = $this->normalizePathForOpenBaseDirComparison((string) $allowedDirectory);
            if ($normalizedAllowedDirectory === '') {
                continue;
            }

            if ($this->isPathInsideAllowedDirectory($normalizedPath, $normalizedAllowedDirectory)) {
                return true;
            }
        }

        return false;
    }

    private function normalizePathForOpenBaseDirComparison(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        if (!$this->isAbsoluteFilesystemPath($path)) {
            $cwd = getcwd();
            if (is_string($cwd) && trim($cwd) !== '') {
                $path = rtrim($cwd, '\\/') . DIRECTORY_SEPARATOR . ltrim($path, '\\/');
            }
        }

        $path = str_replace('\\', '/', $path);
        $prefix = '';
        if (preg_match('/^[A-Za-z]:/', $path) === 1) {
            $prefix = strtoupper(substr($path, 0, 2));
            $path = substr($path, 2);
        }

        $absolute = str_starts_with($path, '/');
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($segments !== []) {
                    array_pop($segments);
                }
                continue;
            }

            $segments[] = $segment;
        }

        $normalized = implode('/', $segments);
        if ($prefix !== '') {
            return $prefix . ($normalized !== '' ? '/' . $normalized : '');
        }

        if ($absolute) {
            return '/' . $normalized;
        }

        return $normalized;
    }

    private function isAbsoluteFilesystemPath(string $path): bool
    {
        $path = trim($path);

        return $path !== ''
            && (
                str_starts_with($path, '/')
                || str_starts_with($path, '\\\\')
                || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1
            );
    }

    private function isPathInsideAllowedDirectory(string $path, string $allowedDirectory): bool
    {
        $path = $this->normalizePathComparisonCase($path);
        $allowedDirectory = $this->normalizePathComparisonCase($allowedDirectory);

        if ($allowedDirectory === '/') {
            return str_starts_with($path, '/');
        }

        $allowedDirectory = rtrim($allowedDirectory, '/');
        if ($allowedDirectory === '') {
            return false;
        }

        return $path === $allowedDirectory || str_starts_with($path, $allowedDirectory . '/');
    }

    private function normalizePathComparisonCase(string $path): string
    {
        return preg_match('/^[A-Za-z]:/', $path) === 1 ? strtolower($path) : $path;
    }

    private function resolveGdFontSize(float $sizePt): int
    {
        return max(8, min(72, (int) round($sizePt * 1.45)));
    }

    /**
     * @return array{width:int,height:int,baseline:int}
     */
    private function measureGdText(string $text, ?string $fontPath, int $fontSize): array
    {
        if ($fontPath !== null && function_exists('imagettfbbox')) {
            $box = imagettfbbox($fontSize, 0, $fontPath, $text);
            if (is_array($box)) {
                $xs = [$box[0], $box[2], $box[4], $box[6]];
                $ys = [$box[1], $box[3], $box[5], $box[7]];
                $height = (int) (max($ys) - min($ys));

                return [
                    'width' => (int) (max($xs) - min($xs)),
                    'height' => max(10, $height),
                    'baseline' => max(8, abs((int) min($ys))),
                ];
            }
        }

        $bitmap = $this->resolveBitmapFont($fontSize);

        return [
            'width' => imagefontwidth($bitmap) * strlen($text),
            'height' => imagefontheight($bitmap),
            'baseline' => 0,
        ];
    }

    private function resolveBitmapFont(int $fontSize): int
    {
        return match (true) {
            $fontSize >= 20 => 5,
            $fontSize >= 16 => 4,
            $fontSize >= 12 => 3,
            default => 2,
        };
    }

    /**
     * @return array<int, string>
     */
    private function wrapGdText(string $text, ?string $fontPath, int $fontSize, int $maxWidth): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if ($this->measureGdText($candidate, $fontPath, $fontSize)['width'] <= $maxWidth) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
            }

            if ($this->measureGdText($word, $fontPath, $fontSize)['width'] <= $maxWidth) {
                $current = $word;
                continue;
            }

            $chunks = $this->splitGdLongWord($word, $fontPath, $fontSize, $maxWidth);
            foreach (array_slice($chunks, 0, -1) as $chunk) {
                $lines[] = $chunk;
            }
            $current = end($chunks) ?: '';
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines !== [] ? $lines : [''];
    }

    /**
     * @return array<int, string>
     */
    private function splitGdLongWord(string $word, ?string $fontPath, int $fontSize, int $maxWidth): array
    {
        $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: str_split($word);
        $chunks = [];
        $current = '';

        foreach ($chars as $char) {
            $candidate = $current . $char;
            if ($current === '' || $this->measureGdText($candidate, $fontPath, $fontSize)['width'] <= $maxWidth) {
                $current = $candidate;
                continue;
            }

            $chunks[] = $current;
            $current = $char;
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks !== [] ? $chunks : [$word];
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildSimplePdfBinary(array $lines): string
    {
        $safeLines = [];
        foreach ($lines as $line) {
            $text = Str::limit(trim((string) $line), 120, '');
            $latin = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if (!is_string($latin) || $latin === '') {
                $latin = $text;
            }
            $latin = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $latin);
            $safeLines[] = $latin;
        }

        $y = 805;
        $content = "BT\n/F1 10 Tf\n";
        foreach ($safeLines as $line) {
            if ($y < 40) {
                break;
            }
            $content .= "1 0 0 1 40 {$y} Tm ({$line}) Tj\n";
            $y -= 13;
        }
        $content .= "ET";

        $objects = [];
        $objects[] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';
        $objects[] = '2 0 obj << /Type /Pages /Count 1 /Kids [3 0 R] >> endobj';
        $objects[] = '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj';
        $objects[] = '4 0 obj << /Length ' . strlen($content) . " >> stream\n" . $content . "\nendstream endobj";
        $objects[] = '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $xrefStart = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= '0 ' . (count($offsets)) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < count($offsets); $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= 'trailer << /Size ' . count($offsets) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefStart}\n%%EOF";

        return $pdf;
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
        $normalizedAction = Str::lower(trim($action));
        $allowedActions = ['insert', 'update', 'delete', 'login', 'logout', 'anulacion', 'otros'];
        if (!in_array($normalizedAction, $allowedActions, true)) {
            $normalizedAction = 'otros';
        }

        $payload = [
            'tabla' => $table,
            'registro_id' => $recordId,
            'accion' => $normalizedAction,
            'usuario_id' => $user ? (int) $user->id : null,
            'sucursal_id' => $user && isset($user->sucursal_id) ? $user->sucursal_id : null,
            'payload_json' => json_encode([
                'module' => 'inventario.etiquetas',
                'action' => Str::lower(trim($action)),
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

        try {
            DB::table('audit_log')->insert($filtered);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
