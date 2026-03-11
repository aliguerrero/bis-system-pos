<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Support\TiendaOnlineCartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TiendaPublicController extends Controller
{
    public function __construct(
        private readonly TiendaOnlineCartService $cartService
    ) {
    }

    public function storefront(Request $request, string $slug): View|JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if ($branch === null) {
            abort(404);
        }
        $config = $this->cartService->getConfig();
        if (!($config['activa'] ?? true) || !($branch['activo'] ?? true) || !($branch['tienda_online_habilitada'] ?? false)) {
            abort(404);
        }
        $basePath = rtrim($request->getBaseUrl(), '/');
        $slugPath = rawurlencode(trim((string) ($branch['tienda_online_slug'] ?? '')));
        $prefix = $basePath !== '' ? $basePath : '';

        return view('tienda.publica', [
            'branch' => $branch,
            'config' => $config,
            'apiUrls' => [
                'catalog' => $prefix . '/tienda/api/s/' . $slugPath . '/catalogo',
                'sync' => $prefix . '/tienda/api/s/' . $slugPath . '/carrito/sync',
                'save' => $prefix . '/tienda/api/s/' . $slugPath . '/carrito/guardar',
                'status' => $prefix . '/tienda/api/s/' . $slugPath . '/carrito/estado',
            ],
        ]);
    }

    public function catalog(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }
        $config = $this->cartService->getConfig();
        if (!($config['activa'] ?? true) || !($branch['tienda_online_habilitada'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'La tienda online no esta disponible para esta sucursal.',
            ], 404);
        }

        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('categoria_id') ? (int) $request->query('categoria_id') : null;
        $catalog = $this->cartService->publicCatalog((int) $branch['id'], $search, $categoryId);

        return response()->json([
            'ok' => true,
            'data' => [
                'branch' => $branch,
                'config' => [
                    'mensaje_caja' => $config['mensaje_caja'] ?? '',
                ],
                'catalog' => $catalog,
            ],
        ]);
    }

    public function status(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }
        $config = $this->cartService->getConfig();
        if (!($config['activa'] ?? true) || !($branch['tienda_online_habilitada'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'La tienda online no esta disponible para esta sucursal.',
            ], 404);
        }

        $scopeToken = $this->resolveScopeToken($request, false);
        if ($scopeToken === null) {
            return response()->json([
                'ok' => true,
                'data' => [
                    'scope_token' => null,
                    'exists' => false,
                    'cart' => null,
                ],
            ]);
        }

        $result = $this->cartService->getPublicCartStatus((int) $branch['id'], $scopeToken);

        return response()->json([
            'ok' => true,
            'data' => $result['data'] ?? [
                'scope_token' => $scopeToken,
                'exists' => false,
                'cart' => null,
            ],
        ]);
    }

    public function sync(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }
        $config = $this->cartService->getConfig();
        if (!($config['activa'] ?? true) || !($branch['tienda_online_habilitada'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'La tienda online no esta disponible para esta sucursal.',
            ], 404);
        }

        $payload = $request->validate([
            'scope_token' => ['nullable', 'string', 'max:64'],
            'items' => ['nullable', 'array'],
            'items.*.producto_id' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $scopeToken = trim((string) ($payload['scope_token'] ?? ''));
        if ($scopeToken === '') {
            $scopeToken = $this->generateScopeToken();
        }
        $result = $this->cartService->syncPublicCart(
            (int) $branch['id'],
            $scopeToken,
            is_array($payload['items'] ?? null) ? $payload['items'] : []
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo sincronizar el carrito.',
            'data' => array_merge(
                ['scope_token' => $scopeToken],
                is_array($result['data'] ?? null) ? $result['data'] : []
            ),
            'reset_required' => (bool) ($result['reset_required'] ?? false),
        ], (int) ($result['status'] ?? 422));
    }

    public function save(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }
        $config = $this->cartService->getConfig();
        if (!($config['activa'] ?? true) || !($branch['tienda_online_habilitada'] ?? false)) {
            return response()->json([
                'ok' => false,
                'message' => 'La tienda online no esta disponible para esta sucursal.',
            ], 404);
        }

        $payload = $request->validate([
            'scope_token' => ['required', 'string', 'max:64'],
            'cliente_documento' => ['required', 'string', 'max:40'],
            'cliente_nombre' => ['required', 'string', 'max:180'],
        ], [
            'scope_token.required' => 'Debes indicar el token del carrito.',
            'cliente_documento.required' => 'Debes indicar la cedula del cliente.',
            'cliente_nombre.required' => 'Debes indicar el nombre del cliente.',
        ]);

        $result = $this->cartService->savePublicCartCustomer(
            (int) $branch['id'],
            trim((string) $payload['scope_token']),
            trim((string) $payload['cliente_documento']),
            trim((string) $payload['cliente_nombre'])
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo guardar el carrito.',
            'data' => $result['data'] ?? null,
            'reset_required' => (bool) ($result['reset_required'] ?? false),
        ], (int) ($result['status'] ?? 422));
    }

    /**
     * @param  array<string, mixed>|null  $branch
     */
    private function invalidBranchResponse(?array $branch): ?JsonResponse
    {
        if ($branch === null || !($branch['activo'] ?? true)) {
            return response()->json([
                'ok' => false,
                'message' => 'La sucursal solicitada no existe o esta inactiva.',
            ], 404);
        }

        return null;
    }

    private function resolveScopeToken(Request $request, bool $allowGenerate = false): ?string
    {
        $candidates = [
            $request->query('scope_token'),
            $request->input('scope_token'),
            $request->header('X-TIENDA-CART'),
        ];

        foreach ($candidates as $candidate) {
            $token = trim((string) $candidate);
            if ($token === '') {
                continue;
            }
            if (preg_match('/^[A-Za-z0-9._:-]{16,64}$/', $token)) {
                return $token;
            }
        }

        return $allowGenerate ? $this->generateScopeToken() : null;
    }

    private function generateScopeToken(): string
    {
        return Str::lower(bin2hex(random_bytes(24)));
    }
}
