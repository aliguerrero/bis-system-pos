<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\EmpresaConfiguracion;
use App\Support\TiendaOnlineCartService;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TiendaOnlineController extends Controller
{
    private const COMPANY_CODE = 'principal';

    public function __construct(
        private readonly TiendaOnlineCartService $cartService
    ) {
    }

    public function index(Request $request): View
    {
        $activeTab = $this->resolveActiveTab($request);
        $companySocialProfiles = $this->resolveCompanySocialProfiles();

        return view('configuracion.tienda-online', [
            'config' => $this->cartService->getConfig(),
            'branches' => $this->cartService->listConfigBranches(),
            'mascotDataUri' => $this->resolveMascotDataUri(),
            'companyLogoUrl' => $this->resolveCompanyLogoUrl(),
            'companySocialProfiles' => $companySocialProfiles,
            'activeTab' => $activeTab,
            'saveConfigUrl' => route('config.tienda-online.update'),
            'saveTemplateUrl' => route('config.tienda-online.template.update'),
            'posterUrlTemplate' => route('config.tienda-online.template.pdf', ['sucursal' => '__id__']),
        ]);
    }

    public function config(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => [
                'config' => $this->cartService->getConfig(),
                'branches' => $this->cartService->listConfigBranches(),
                'company_social_profiles' => $this->resolveCompanySocialProfiles(),
                'active_tab' => $this->resolveActiveTab($request),
            ],
        ]);
    }

    public function template(Request $request): JsonResponse
    {
        $config = $this->cartService->getConfig();

        return response()->json([
            'ok' => true,
            'data' => [
                'qr_template' => is_array($config['qr_template'] ?? null) ? $config['qr_template'] : [],
                'company_social_profiles' => $this->resolveCompanySocialProfiles(),
                'active_tab' => $this->resolveActiveTab($request),
            ],
        ]);
    }

    public function updateConfig(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'activa' => ['nullable', 'boolean'],
            'carrito_ttl_minutos' => ['nullable', 'integer', 'min:5', 'max:240'],
            'mensaje_caja' => ['nullable', 'string', 'max:255'],
            'url_publica_base' => ['nullable', 'string', 'max:255', 'url'],
            'sucursales' => ['nullable', 'array'],
            'sucursales.*.id' => ['required', 'integer', 'min:1'],
            'sucursales.*.tienda_online_habilitada' => ['nullable', 'boolean'],
            'sucursales.*.tienda_online_slug' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($payload): void {
            $this->cartService->saveConfig([
                'activa' => (bool) ($payload['activa'] ?? true),
                'carrito_ttl_minutos' => (int) ($payload['carrito_ttl_minutos'] ?? 25),
                'mensaje_caja' => trim((string) ($payload['mensaje_caja'] ?? '')),
                'url_publica_base' => trim((string) ($payload['url_publica_base'] ?? '')),
            ]);
            if (is_array($payload['sucursales'] ?? null)) {
                $this->cartService->saveBranchStoreSettings($payload['sucursales']);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => 'Configuracion de tienda online actualizada.',
            'data' => [
                'config' => $this->cartService->getConfig(),
                'branches' => $this->cartService->listConfigBranches(),
            ],
        ]);
    }

    public function updateTemplate(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'titulo' => ['nullable', 'string', 'max:120'],
            'subtitulo' => ['nullable', 'string', 'max:180'],
            'mostrar_logo_empresa' => ['nullable', 'boolean'],
            'logo_empresa_ancho_px' => ['nullable', 'integer', 'min:64', 'max:420'],
            'qr_size_px' => ['nullable', 'integer', 'min:140', 'max:520'],
            'mostrar_redes_sociales' => ['nullable', 'boolean'],
            'qr_social_size_px' => ['nullable', 'integer', 'min:64', 'max:220'],
            'accent_color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'editor_layout' => ['nullable', 'array'],
        ]);

        $template = $this->cartService->saveQrTemplate($payload);

        return response()->json([
            'ok' => true,
            'message' => 'Plantilla QR actualizada.',
            'data' => [
                'qr_template' => $template,
            ],
        ]);
    }

    public function templatePosterPdf(Request $request, int $sucursal): Response|JsonResponse
    {
        $branches = collect($this->cartService->listConfigBranches());
        $branch = $branches->first(fn (array $row): bool => (int) ($row['id'] ?? 0) === $sucursal);
        if ($branch === null) {
            return response()->json([
                'ok' => false,
                'message' => 'La sucursal seleccionada no existe.',
            ], 404);
        }
        if (!($branch['tienda_online_habilitada'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'La sucursal no tiene la tienda online habilitada.',
            ], 422);
        }

        $config = $this->cartService->getConfig();
        $template = is_array($config['qr_template'] ?? null) ? $config['qr_template'] : [];
        $slug = trim((string) ($branch['tienda_online_slug'] ?? ''));
        $publicUrl = $this->cartService->buildPublicStoreUrl($slug, (string) ($config['url_publica_base'] ?? ''));
        $qrDataUri = $this->buildQrDataUri($publicUrl, max(140, min(520, (int) ($template['qr_size_px'] ?? 280))));
        $mascotDataUri = $this->resolveMascotDataUri();
        $companyLogoDataUri = $this->resolveCompanyLogoDataUri();
        $socialQrSize = max(64, min(220, (int) ($template['qr_social_size_px'] ?? 92)));
        $socialProfiles = collect($this->resolveCompanySocialProfiles())
            ->map(function (array $profile) use ($socialQrSize): array {
                $url = trim((string) ($profile['url'] ?? ''));
                if ($url === '') {
                    return $profile;
                }

                $profile['qr_data_uri'] = $this->buildQrDataUri($url, $socialQrSize);

                return $profile;
            })
            ->values()
            ->all();

        $html = view('printing.tienda-qr-poster', [
            'branch' => $branch,
            'template' => $template,
            'publicUrl' => $publicUrl,
            'qrDataUri' => $qrDataUri,
            'mascotDataUri' => $mascotDataUri,
            'companyLogoDataUri' => $companyLogoDataUri,
            'companySocialProfiles' => $socialProfiles,
        ])->render();

        $filename = 'poster-qr-sucursal-' . Str::slug((string) ($branch['codigo'] ?? $sucursal), '-') . '.html';
        $response = response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
        $response->headers->set(
            'Content-Disposition',
            $request->boolean('download') ? 'attachment; filename="' . $filename . '"' : 'inline; filename="' . $filename . '"'
        );

        return $response;
    }

    public function posterAsset(string $asset): Response
    {
        $fullPath = $this->cartService->resolveEditorAssetFilePath($asset);
        abort_if($fullPath === null, 404);

        $mime = mime_content_type($fullPath);
        return response()->file($fullPath, [
            'Cache-Control' => 'public, max-age=604800',
            'Content-Type' => is_string($mime) && $mime !== '' ? $mime : 'application/octet-stream',
        ]);
    }

    private function buildQrDataUri(string $value, int $sizePx): string
    {
        try {
            $writer = new PngWriter();
            $qrCode = new QrCode(
                data: $value,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: max(96, min(1024, $sizePx)),
                margin: 8,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                foregroundColor: new Color(0, 0, 0),
                backgroundColor: new Color(255, 255, 255),
            );

            return $writer->write($qrCode)->getDataUri();
        } catch (\Throwable $exception) {
            report($exception);

            return 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
        }
    }

    private function resolveCompanyLogoUrl(): ?string
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return null;
        }
        $path = DB::table('empresa_configuraciones')
            ->where('codigo', '=', self::COMPANY_CODE)
            ->value('logo_path');
        $logoPath = trim((string) $path);
        if ($logoPath === '') {
            return null;
        }

        return asset(ltrim(str_replace('\\', '/', $logoPath), '/'));
    }

    private function resolveCompanyLogoDataUri(): ?string
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return null;
        }
        $company = EmpresaConfiguracion::query()
            ->where('codigo', '=', self::COMPANY_CODE)
            ->first();
        if ($company === null) {
            return null;
        }
        $path = trim((string) ($company->logo_path ?? ''));
        if ($path === '') {
            return null;
        }

        $fullPath = public_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path));
        if (!is_file($fullPath)) {
            return null;
        }

        $binary = @file_get_contents($fullPath);
        if (!is_string($binary) || $binary === '') {
            return null;
        }

        $mime = @mime_content_type($fullPath);
        if (!is_string($mime) || trim($mime) === '') {
            $mime = 'image/png';
        }

        return 'data:' . $mime . ';base64,' . base64_encode($binary);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function resolveCompanySocialProfiles(): array
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return [];
        }

        $company = EmpresaConfiguracion::query()
            ->where('codigo', '=', self::COMPANY_CODE)
            ->first();
        if ($company === null) {
            return [];
        }

        $profiles = [
            $this->buildSocialProfile(
                'instagram',
                'Instagram',
                'bi-instagram',
                '#E1306C',
                $this->normalizeSocialUrl((string) ($company->instagram_url ?? ''))
            ),
            $this->buildSocialProfile(
                'facebook',
                'Facebook',
                'bi-facebook',
                '#1877F2',
                $this->normalizeSocialUrl((string) ($company->facebook_url ?? ''))
            ),
            $this->buildSocialProfile(
                'tiktok',
                'TikTok',
                'bi-tiktok',
                '#111111',
                $this->normalizeSocialUrl((string) ($company->tiktok_url ?? ''))
            ),
            $this->buildSocialProfile(
                'whatsapp',
                'WhatsApp',
                'bi-whatsapp',
                '#25D366',
                $this->normalizeWhatsappUrl((string) ($company->whatsapp_url ?? ''))
            ),
        ];

        return collect($profiles)
            ->filter(static fn (array $profile): bool => trim((string) ($profile['url'] ?? '')) !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function buildSocialProfile(string $key, string $label, string $icon, string $color, ?string $url): array
    {
        $cleanUrl = trim((string) $url);
        if ($cleanUrl === '') {
            return [
                'key' => $key,
                'label' => $label,
                'icon' => $icon,
                'color' => $color,
                'url' => '',
                'handle' => '',
            ];
        }

        $handle = $this->resolveSocialHandle($key, $cleanUrl);

        return [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'color' => $color,
            'url' => $cleanUrl,
            'handle' => $handle,
        ];
    }

    private function normalizeSocialUrl(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '') {
            return null;
        }
        if (!Str::startsWith(Str::lower($clean), ['http://', 'https://'])) {
            $clean = 'https://' . ltrim($clean, '/');
        }

        return $clean;
    }

    private function normalizeWhatsappUrl(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '') {
            return null;
        }
        if (Str::startsWith(Str::lower($clean), ['http://', 'https://'])) {
            return $clean;
        }

        $digits = preg_replace('/[^0-9]/', '', $clean);
        if (!is_string($digits) || $digits === '') {
            return null;
        }

        return 'https://wa.me/' . $digits;
    }

    private function resolveSocialHandle(string $key, string $url): string
    {
        if ($key === 'whatsapp') {
            $digits = preg_replace('/[^0-9]/', '', $url);
            if (is_string($digits) && $digits !== '') {
                return '+' . $digits;
            }

            return 'WhatsApp';
        }

        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '') {
            return $url;
        }

        $segments = explode('/', $path);
        $last = trim((string) end($segments));
        if ($last === '') {
            return $url;
        }

        if ($key === 'tiktok' && !Str::startsWith($last, '@')) {
            return '@' . $last;
        }
        if (in_array($key, ['instagram', 'facebook'], true) && !Str::startsWith($last, '@')) {
            return '@' . $last;
        }

        return $last;
    }

    private function resolveMascotDataUri(): ?string
    {
        $candidates = [
            public_path('assets/images/plantilla.png'),
            public_path('assets/images/plantilla.jpg'),
            public_path('assets/images/plantilla.jpeg'),
            public_path('assets/images/plantilla.webp'),
            public_path('assets/images/plantilla.avif'),
            'D:\\Users\\Ali Guerrero\\Downloads\\plantilla.png',
            'D:\\Users\\Ali Guerrero\\Downloads\\plantilla.jpg',
            'D:\\Users\\Ali Guerrero\\Downloads\\plantilla.jpeg',
            'D:\\Users\\Ali Guerrero\\Downloads\\plantilla.webp',
            'D:\\Users\\Ali Guerrero\\Downloads\\plantilla.avif',
            'C:\\Users\\Ali Guerrero\\Downloads\\plantilla.png',
            'C:\\Users\\Ali Guerrero\\Downloads\\plantilla.jpg',
            'C:\\Users\\Ali Guerrero\\Downloads\\plantilla.jpeg',
            'C:\\Users\\Ali Guerrero\\Downloads\\plantilla.webp',
            'C:\\Users\\Ali Guerrero\\Downloads\\plantilla.avif',
            public_path('assets/images/mascota.png'),
            storage_path('app/public/mascota.png'),
            'D:\\Users\\Ali Guerrero\\Downloads\\mascota.png',
            'C:\\Users\\Ali Guerrero\\Downloads\\mascota.png',
        ];

        foreach ($candidates as $candidate) {
            if (!is_string($candidate) || !is_file($candidate)) {
                continue;
            }
            $binary = @file_get_contents($candidate);
            if (!is_string($binary) || $binary === '') {
                continue;
            }
            $mime = @mime_content_type($candidate);
            if (!is_string($mime) || trim($mime) === '') {
                $mime = 'image/png';
            }

            return 'data:' . $mime . ';base64,' . base64_encode($binary);
        }

        return null;
    }

    private function resolveActiveTab(Request $request): string
    {
        $candidate = Str::lower(trim((string) $request->query('tab', 'tienda')));

        return in_array($candidate, ['tienda', 'qr'], true) ? $candidate : 'tienda';
    }
}
