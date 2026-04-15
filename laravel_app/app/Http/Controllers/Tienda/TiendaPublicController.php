<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Support\TiendaOnlineCartService;
use App\Support\TiendaOnlineOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TiendaPublicController extends Controller
{
    public function __construct(
        private readonly TiendaOnlineCartService $cartService,
        private readonly TiendaOnlineOrderService $orderService
    ) {
    }

    public function storefront(Request $request, string $slug): View|JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if ($branch === null) {
            abort(404);
        }

        $config = $this->cartService->getConfig();
        if (! $this->storefrontIsAvailable($branch, $config)) {
            return view('tienda.no-disponible', $this->buildUnavailableStorefrontContext($branch, $config));
        }

        $basePath = rtrim($request->getBaseUrl(), '/');
        $slugPath = rawurlencode(trim((string) ($branch['tienda_online_slug'] ?? '')));
        $prefix = $basePath !== '' ? $basePath : '';

        return view('tienda.publica', [
            'branch' => $branch,
            'config' => $config,
            'checkout' => $this->orderService->publicCheckoutContext((int) $branch['id']),
            'apiUrls' => [
                'catalog' => $prefix . '/tienda/api/s/' . $slugPath . '/catalogo',
                'sync' => $prefix . '/tienda/api/s/' . $slugPath . '/carrito/sync',
                'save' => $prefix . '/tienda/api/s/' . $slugPath . '/carrito/guardar',
                'status' => $prefix . '/tienda/api/s/' . $slugPath . '/carrito/estado',
                'customer_lookup' => $prefix . '/tienda/api/s/' . $slugPath . '/clientes/consulta',
                'quote' => $prefix . '/tienda/api/s/' . $slugPath . '/checkout/cotizar',
                'confirm' => $prefix . '/tienda/api/s/' . $slugPath . '/checkout/confirmar',
                'order_lookup' => $prefix . '/tienda/api/s/' . $slugPath . '/pedidos/consulta',
                'order_status_template' => $prefix . '/tienda/api/s/' . $slugPath . '/pedidos/__token__',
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
                'checkout' => $this->orderService->publicCheckoutContext((int) $branch['id']),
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
            'cliente_documento.required' => 'Debes indicar el documento del cliente.',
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

    public function customerLookup(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }

        $payload = $request->validate([
            'cliente_documento' => ['required', 'string', 'max:40'],
        ], [
            'cliente_documento.required' => 'Debes indicar el documento del cliente para consultar sus datos.',
        ]);

        $result = $this->orderService->lookupCustomerByDocument(
            (int) $branch['id'],
            trim((string) $payload['cliente_documento'])
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo consultar el cliente solicitado.',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function quoteCheckout(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }

        $payload = $request->validate([
            'scope_token' => ['required', 'string', 'max:64'],
            'cliente_documento' => ['required', 'string', 'max:40'],
            'cliente_nombre' => ['required', 'string', 'max:180'],
            'cliente_telefono' => ['nullable', 'string', 'max:40'],
            'cliente_direccion' => ['nullable', 'string', 'max:255'],
            'tipo_entrega' => ['nullable', 'string', 'max:24'],
            'delivery_latitud' => ['nullable', 'numeric'],
            'delivery_longitud' => ['nullable', 'numeric'],
            'delivery_referencia' => ['nullable', 'string', 'max:255'],
            'payment_status' => ['nullable', 'string', 'max:32'],
            'delivery_payment_mode' => ['nullable', 'string', 'max:32'],
        ]);

        $result = $this->orderService->quote(
            (int) $branch['id'],
            trim((string) $payload['scope_token']),
            $payload
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo calcular el checkout.',
            'data' => $result['data'] ?? null,
            'reset_required' => (bool) ($result['reset_required'] ?? false),
        ], (int) ($result['status'] ?? 422));
    }

    public function confirmCheckout(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }

        $payload = $request->validate([
            'scope_token' => ['required', 'string', 'max:64'],
            'cliente_documento' => ['required', 'string', 'max:40'],
            'cliente_nombre' => ['required', 'string', 'max:180'],
            'cliente_telefono' => ['nullable', 'string', 'max:40'],
            'cliente_direccion' => ['nullable', 'string', 'max:255'],
            'tipo_entrega' => ['nullable', 'string', 'max:24'],
            'delivery_latitud' => ['nullable', 'numeric'],
            'delivery_longitud' => ['nullable', 'numeric'],
            'delivery_referencia' => ['nullable', 'string', 'max:255'],
            'payment_status' => ['nullable', 'string', 'max:32'],
            'delivery_payment_mode' => ['nullable', 'string', 'max:32'],
            'tienda_cuenta_cobro_id' => ['nullable', 'integer', 'min:1'],
            'tipo_operacion' => ['nullable', 'string', 'max:40'],
            'referencia_last6' => ['nullable', 'string', 'max:40'],
        ]);

        $result = $this->orderService->confirm(
            (int) $branch['id'],
            trim((string) $payload['scope_token']),
            $payload
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo confirmar el pedido online.',
            'data' => $result['data'] ?? null,
            'reset_required' => (bool) ($result['reset_required'] ?? false),
        ], (int) ($result['status'] ?? 422));
    }

    public function orderStatus(Request $request, string $slug, string $token): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }

        $result = $this->orderService->status((int) $branch['id'], $token);

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo consultar el pedido.',
            'data' => $result['data'] ?? null,
        ], (int) ($result['status'] ?? 422));
    }

    public function orderLookup(Request $request, string $slug): JsonResponse
    {
        $branch = $this->cartService->resolvePublicBranchBySlug($slug);
        if (($invalid = $this->invalidBranchResponse($branch)) !== null) {
            return $invalid;
        }

        $payload = $request->validate([
            'cliente_documento' => ['required', 'string', 'max:40'],
        ], [
            'cliente_documento.required' => 'Debes indicar la cedula del cliente para consultar el pedido.',
        ]);

        $result = $this->orderService->lookupActiveOrdersByCustomerDocument(
            (int) $branch['id'],
            trim((string) $payload['cliente_documento'])
        );

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'No se pudo consultar el pedido solicitado.',
            'data' => $result['data'] ?? null,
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

    /**
     * @param  array<string, mixed>  $branch
     * @param  array<string, mixed>  $config
     */
    private function storefrontIsAvailable(array $branch, array $config): bool
    {
        return (bool) ($config['activa'] ?? true)
            && (bool) ($branch['activo'] ?? true)
            && (bool) ($branch['tienda_online_habilitada'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $branch
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function buildUnavailableStorefrontContext(array $branch, array $config): array
    {
        $branchName = trim((string) ($branch['nombre'] ?? 'esta sucursal'));
        $branchAddress = trim((string) ($branch['direccion'] ?? ''));
        $whatsappUrl = trim((string) ($branch['tienda_whatsapp_url'] ?? ''));

        $isGlobalInactive = ! (bool) ($config['activa'] ?? true);
        $isBranchInactive = ! (bool) ($branch['activo'] ?? true);
        $isStoreDisabled = ! (bool) ($branch['tienda_online_habilitada'] ?? false);

        $badge = 'Temporalmente inhabilitada';
        $title = 'Estamos afinando esta tienda para ti';
        $message = 'La vitrina online de ' . $branchName . ' no esta disponible en este momento. Estamos organizando detalles para que cuando regreses encuentres todo claro, actualizado y listo para comprar.';

        if ($isGlobalInactive) {
            $badge = 'Mantenimiento general';
            $title = 'Nuestra tienda online esta tomando una pausa breve';
            $message = 'Estamos haciendo ajustes generales para brindarte una experiencia mas rapida, clara y confiable. Vuelve a intentarlo un poco mas tarde.';
        } elseif ($isBranchInactive) {
            $badge = 'Sucursal no disponible';
            $title = 'Esta sucursal no esta atendiendo pedidos online ahora mismo';
            $message = 'Queremos evitarte confusiones: por los momentos ' . $branchName . ' no esta recibiendo pedidos desde la tienda web. Gracias por tu paciencia.';
        } elseif ($isStoreDisabled) {
            $badge = 'Pedidos pausados';
            $title = 'La tienda online de esta sucursal esta descansando un momento';
            $message = 'Estamos acomodando disponibilidad, stock o tiempos de entrega para que tu proxima visita sea mucho mejor. Gracias por esperarnos un rato.';
        }

        return [
            'branch' => $branch,
            'config' => $config,
            'badge' => $badge,
            'title' => $title,
            'message' => $message,
            'support_message' => $whatsappUrl !== ''
                ? 'Si necesitas ayuda inmediata, puedes escribirnos por WhatsApp y con gusto te orientamos.'
                : 'Gracias por tu visita. Vuelve a intentarlo mas tarde y con gusto te atenderemos.',
            'branch_name' => $branchName,
            'branch_address' => $branchAddress,
            'whatsapp_url' => $whatsappUrl,
            'mascot_image' => $this->resolveStoreMascotImage(),
        ];
    }

    private function resolveStoreMascotImage(): ?string
    {
        $publicAsset = public_path('assets/images/mascota.png');
        if (is_file($publicAsset)) {
            return asset('assets/images/mascota.png');
        }

        return $this->imageDataUriFromCandidates([
            storage_path('app/public/mascota.png'),
            'D:\\Users\\Ali Guerrero\\Downloads\\mascota.png',
            'C:\\Users\\Ali Guerrero\\Downloads\\mascota.png',
        ]);
    }

    /**
     * @param  array<int, string>  $candidates
     */
    private function imageDataUriFromCandidates(array $candidates): ?string
    {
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
