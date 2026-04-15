<?php

namespace App\Support;

use App\Models\TiendaOnlineConfiguracion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TiendaOnlineCartService
{
    public const CONFIG_CODE = 'principal';
    public const ORIGIN_WEB_CART = 'web_cart';
    public const STATE_EDITING = 'en_edicion';
    public const STATE_SAVED = 'guardado';
    public const STATE_LOCKED_POS = 'bloqueado_pos';
    public const STATE_CONSUMED = 'consumido';
    public const STATE_EXPIRED = 'expirado';
    public const STATE_CANCELED = 'cancelado';
    private const POS_LOCK_MINUTES = 12;
    private const EDITOR_POSTER_ASSET_DIR = 'uploads/tienda-online/poster-assets';

    /**
     * @var array<string, float>
     */
    private array $rateToVesCache = [];

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $this->ensureConfigRow();
        $row = TiendaOnlineConfiguracion::query()
            ->where('codigo', '=', self::CONFIG_CODE)
            ->first();

        $template = is_array($row?->qr_template_json) ? $row->qr_template_json : [];
        $publicBase = Schema::hasColumn('tienda_online_configuraciones', 'url_publica_base')
            ? $this->normalizePublicBaseUrl((string) ($row?->url_publica_base ?? ''))
            : '';

        return [
            'activa' => (bool) ($row?->activa ?? true),
            'carrito_ttl_minutos' => max(5, min(240, (int) ($row?->carrito_ttl_minutos ?? 25))),
            'mensaje_caja' => trim((string) ($row?->mensaje_caja ?? 'Pase por caja con su nombre o cedula para cancelar.')),
            'url_publica_base' => $publicBase,
            'qr_template' => $this->normalizeQrTemplateConfig($template),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveConfig(array $payload): array
    {
        $this->ensureConfigRow();
        $config = $this->getConfig();
        $activa = array_key_exists('activa', $payload) ? (bool) $payload['activa'] : (bool) $config['activa'];
        $ttl = array_key_exists('carrito_ttl_minutos', $payload)
            ? (int) $payload['carrito_ttl_minutos']
            : (int) $config['carrito_ttl_minutos'];
        $ttl = max(5, min(240, $ttl));
        $message = trim((string) ($payload['mensaje_caja'] ?? $config['mensaje_caja']));
        if ($message === '') {
            $message = 'Pase por caja con su nombre o cedula para cancelar.';
        }
        $publicBase = array_key_exists('url_publica_base', $payload)
            ? $this->normalizePublicBaseUrl((string) $payload['url_publica_base'])
            : $this->normalizePublicBaseUrl((string) ($config['url_publica_base'] ?? ''));

        $updateData = [
            'activa' => $activa ? 1 : 0,
            'carrito_ttl_minutos' => $ttl,
            'mensaje_caja' => Str::limit($message, 255, ''),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('tienda_online_configuraciones', 'url_publica_base')) {
            $updateData['url_publica_base'] = $publicBase !== '' ? Str::limit($publicBase, 255, '') : null;
        }

        TiendaOnlineConfiguracion::query()
            ->where('codigo', '=', self::CONFIG_CODE)
            ->update($updateData);

        return $this->getConfig();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveQrTemplate(array $payload): array
    {
        $this->ensureConfigRow();
        $current = $this->getConfig();
        $input = is_array($payload['qr_template'] ?? null) ? $payload['qr_template'] : $payload;
        $base = is_array($current['qr_template'] ?? null) ? $current['qr_template'] : [];
        $merged = array_replace($base, $input);
        if (array_key_exists('editor_layout', $input)) {
            $merged['editor_layout'] = $input['editor_layout'];
        }
        $template = $this->normalizeQrTemplateConfig($merged);

        TiendaOnlineConfiguracion::query()
            ->where('codigo', '=', self::CONFIG_CODE)
            ->update([
                'qr_template_json' => $template,
                'updated_at' => now(),
            ]);

        return $template;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listConfigBranches(): array
    {
        if (!Schema::hasTable('sucursales')) {
            return [];
        }
        $publicBase = $this->normalizePublicBaseUrl((string) ($this->getConfig()['url_publica_base'] ?? ''));
        $columns = Schema::getColumnListing('sucursales');
        $hasActiveColumn = in_array('activo', $columns, true);
        $selects = ['id', 'codigo', 'nombre'];
        foreach ([
            'direccion',
            'activo',
            'tienda_online_habilitada',
            'tienda_online_slug',
            'tienda_latitud',
            'tienda_longitud',
            'tienda_whatsapp_url',
            'delivery_activo',
            'delivery_tarifa_km_publica',
            'delivery_dispatch_mode',
        ] as $column) {
            if (in_array($column, $columns, true)) {
                $selects[] = $column;
            }
        }

        $query = DB::table('sucursales');
        if ($hasActiveColumn) {
            $query->orderByDesc('activo');
        }

        return $query
            ->orderBy('nombre')
            ->get($selects)
            ->map(function (object $row) use ($publicBase): array {
                $slug = trim((string) ($row->tienda_online_slug ?? ''));
                $url = $slug !== '' ? $this->buildPublicStoreUrl($slug, $publicBase) : null;

                return [
                    'id' => (int) $row->id,
                    'codigo' => trim((string) ($row->codigo ?? '')),
                    'nombre' => trim((string) ($row->nombre ?? '')),
                    'direccion' => trim((string) ($row->direccion ?? '')),
                    'activo' => (bool) ($row->activo ?? true),
                    'tienda_online_habilitada' => (bool) ($row->tienda_online_habilitada ?? false),
                    'tienda_online_slug' => $slug,
                    'url_publica' => $url,
                    'tienda_latitud' => $row->tienda_latitud !== null ? round((float) $row->tienda_latitud, 8) : null,
                    'tienda_longitud' => $row->tienda_longitud !== null ? round((float) $row->tienda_longitud, 8) : null,
                    'tienda_whatsapp_url' => trim((string) ($row->tienda_whatsapp_url ?? '')),
                    'delivery_activo' => (bool) ($row->delivery_activo ?? false),
                    'delivery_tarifa_km_publica' => number_format((float) ($row->delivery_tarifa_km_publica ?? 0), 2, '.', ''),
                    'delivery_dispatch_mode' => trim((string) ($row->delivery_dispatch_mode ?? 'manual')) ?: 'manual',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveBranchStoreSettings(array $rows): void
    {
        if (!Schema::hasTable('sucursales')) {
            return;
        }
        $columns = Schema::getColumnListing('sucursales');
        $hasEnabledColumn = in_array('tienda_online_habilitada', $columns, true);
        $hasSlugColumn = in_array('tienda_online_slug', $columns, true);
        $hasLatColumn = in_array('tienda_latitud', $columns, true);
        $hasLngColumn = in_array('tienda_longitud', $columns, true);
        $hasWhatsappColumn = in_array('tienda_whatsapp_url', $columns, true);
        $hasDeliveryActiveColumn = in_array('delivery_activo', $columns, true);
        $hasDeliveryRateColumn = in_array('delivery_tarifa_km_publica', $columns, true);
        $hasDeliveryModeColumn = in_array('delivery_dispatch_mode', $columns, true);

        $usedSlugs = $hasSlugColumn
            ? DB::table('sucursales')
                ->pluck('tienda_online_slug', 'id')
                ->mapWithKeys(static fn ($slug, $id): array => [(int) $id => Str::lower(trim((string) $slug))])
                ->all()
            : [];

        foreach ($rows as $row) {
            $branchId = (int) ($row['id'] ?? 0);
            if ($branchId <= 0) {
                continue;
            }

            $enabled = !empty($row['tienda_online_habilitada']);
            $branchUpdate = [];

            if ($hasSlugColumn) {
                $rawSlug = trim((string) ($row['tienda_online_slug'] ?? ''));
                $slug = $this->normalizeBranchSlug($rawSlug, $branchId);
                if ($slug === '') {
                    $slug = $this->defaultBranchSlug($branchId);
                }
                $slug = $this->dedupeSlug($slug, $branchId, $usedSlugs);
                $usedSlugs[$branchId] = $slug;
                $branchUpdate['tienda_online_slug'] = Str::limit($slug, 120, '');
            }
            if ($hasEnabledColumn) {
                $branchUpdate['tienda_online_habilitada'] = $enabled ? 1 : 0;
            }
            if ($hasLatColumn && array_key_exists('tienda_latitud', $row)) {
                $branchUpdate['tienda_latitud'] = trim((string) ($row['tienda_latitud'] ?? '')) !== ''
                    ? number_format((float) str_replace(',', '.', (string) $row['tienda_latitud']), 8, '.', '')
                    : null;
            }
            if ($hasLngColumn && array_key_exists('tienda_longitud', $row)) {
                $branchUpdate['tienda_longitud'] = trim((string) ($row['tienda_longitud'] ?? '')) !== ''
                    ? number_format((float) str_replace(',', '.', (string) $row['tienda_longitud']), 8, '.', '')
                    : null;
            }
            if ($hasWhatsappColumn && array_key_exists('tienda_whatsapp_url', $row)) {
                $branchUpdate['tienda_whatsapp_url'] = trim((string) ($row['tienda_whatsapp_url'] ?? '')) !== ''
                    ? Str::limit(trim((string) $row['tienda_whatsapp_url']), 220, '')
                    : null;
            }
            if ($hasDeliveryActiveColumn && array_key_exists('delivery_activo', $row)) {
                $branchUpdate['delivery_activo'] = !empty($row['delivery_activo']) ? 1 : 0;
            }
            if ($hasDeliveryRateColumn && array_key_exists('delivery_tarifa_km_publica', $row)) {
                $branchUpdate['delivery_tarifa_km_publica'] = number_format((float) str_replace(',', '.', (string) ($row['delivery_tarifa_km_publica'] ?? 0)), 2, '.', '');
            }
            if ($hasDeliveryModeColumn && array_key_exists('delivery_dispatch_mode', $row)) {
                $branchUpdate['delivery_dispatch_mode'] = Str::limit(
                    in_array(Str::lower(trim((string) ($row['delivery_dispatch_mode'] ?? 'manual'))), ['manual', 'cola_abierta', 'automatica'], true)
                        ? Str::lower(trim((string) $row['delivery_dispatch_mode']))
                        : 'manual',
                    24,
                    ''
                );
            }
            if ($branchUpdate === []) {
                continue;
            }

            DB::table('sucursales')
                ->where('id', '=', $branchId)
                ->update($branchUpdate);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function resolvePublicBranchBySlug(string $slug): ?array
    {
        if (!Schema::hasTable('sucursales')) {
            return null;
        }
        if (!Schema::hasColumn('sucursales', 'tienda_online_slug')) {
            return null;
        }

        $cleanSlug = Str::lower(trim($slug));
        if ($cleanSlug === '') {
            return null;
        }

        $columns = Schema::getColumnListing('sucursales');
        $selects = ['id', 'codigo', 'nombre'];
        foreach ([
            'direccion',
            'activo',
            'tienda_online_habilitada',
            'tienda_online_slug',
            'tienda_latitud',
            'tienda_longitud',
            'tienda_whatsapp_url',
            'delivery_activo',
            'delivery_tarifa_km_publica',
            'delivery_dispatch_mode',
        ] as $column) {
            if (in_array($column, $columns, true)) {
                $selects[] = $column;
            }
        }

        $row = DB::table('sucursales')
            ->where('tienda_online_slug', '=', $cleanSlug)
            ->first($selects);
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'codigo' => trim((string) ($row->codigo ?? '')),
            'nombre' => trim((string) ($row->nombre ?? '')),
            'direccion' => trim((string) ($row->direccion ?? '')),
            'activo' => (bool) ($row->activo ?? true),
            'tienda_online_habilitada' => (bool) ($row->tienda_online_habilitada ?? false),
            'tienda_online_slug' => trim((string) ($row->tienda_online_slug ?? '')),
            'tienda_latitud' => $row->tienda_latitud !== null ? round((float) $row->tienda_latitud, 8) : null,
            'tienda_longitud' => $row->tienda_longitud !== null ? round((float) $row->tienda_longitud, 8) : null,
            'tienda_whatsapp_url' => trim((string) ($row->tienda_whatsapp_url ?? '')),
            'delivery_activo' => (bool) ($row->delivery_activo ?? false),
            'delivery_tarifa_km_publica' => number_format((float) ($row->delivery_tarifa_km_publica ?? 0), 2, '.', ''),
            'delivery_dispatch_mode' => trim((string) ($row->delivery_dispatch_mode ?? 'manual')) ?: 'manual',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function publicCatalog(int $branchId, string $search = '', ?int $categoryId = null): array
    {
        $this->cleanupExpiredCarts();

        $vesToUsdRate = $this->resolveVesToUsdRate();
        $hasBarcodeColumn = Schema::hasColumn('productos', 'codigo_barras');

        $query = DB::table('productos as p')
            ->leftJoin('producto_categorias as pc', 'pc.id', '=', 'p.categoria_id')
            ->where('p.activo', '=', 1)
            ->select(array_values(array_filter([
                'p.id',
                'p.sku',
                $hasBarcodeColumn ? 'p.codigo_barras' : null,
                'p.nombre',
                'p.descripcion',
                'p.precio_base',
                'p.moneda',
                'p.impuesto_id',
                'p.categoria_id',
                'p.imagen',
                'pc.nombre as categoria_nombre',
            ])));

        $needle = trim($search);
        if ($needle !== '') {
            $query->where(function ($builder) use ($needle, $hasBarcodeColumn): void {
                $builder
                    ->where('p.nombre', 'like', '%' . $needle . '%')
                    ->orWhere('p.sku', 'like', '%' . $needle . '%')
                    ->orWhere('p.descripcion', 'like', '%' . $needle . '%');
                if ($hasBarcodeColumn) {
                    $builder->orWhere('p.codigo_barras', 'like', '%' . $needle . '%');
                }
            });
        }
        if ($categoryId !== null && $categoryId > 0) {
            $query->where('p.categoria_id', '=', $categoryId);
        }

        $rows = $query
            ->orderBy('p.nombre')
            ->limit(250)
            ->get();
        $availableByProduct = $this->resolveCatalogAvailableByProduct(
            $rows->pluck('id')->map(static fn ($id): int => (int) $id)->all()
        );

        $products = $rows->map(function (object $row) use ($availableByProduct, $vesToUsdRate, $hasBarcodeColumn): ?array {
            $productId = (int) $row->id;
            $available = round((float) ($availableByProduct[$productId] ?? 0), 4);
            if ($available <= 0) {
                return null;
            }
            $currency = Str::upper(trim((string) ($row->moneda ?? 'VES')));
            $basePrice = round((float) ($row->precio_base ?? 0), 2);
            $priceVes = $currency === 'VES'
                ? $basePrice
                : round($basePrice * $this->resolveCurrencyToVesRate($currency), 2);
            // precio_base se maneja como precio final con IVA incluido.
            $priceIncl = round($priceVes, 2);
            $priceUsd = $vesToUsdRate > 0 ? round($priceIncl * $vesToUsdRate, 2) : 0.0;

            return [
                'id' => $productId,
                'sku' => trim((string) ($row->sku ?? '')),
                'codigo_barras' => $hasBarcodeColumn ? trim((string) ($row->codigo_barras ?? '')) : '',
                'nombre' => trim((string) ($row->nombre ?? '')),
                'descripcion' => trim((string) ($row->descripcion ?? '')),
                'categoria_id' => $row->categoria_id !== null ? (int) $row->categoria_id : null,
                'categoria_nombre' => trim((string) ($row->categoria_nombre ?? '')),
                'imagen_url' => $this->resolveProductImageUrl((string) ($row->imagen ?? '')),
                'precio_ves' => number_format($priceIncl, 2, '.', ''),
                'precio_ves_label' => number_format($priceIncl, 2, ',', '.'),
                'precio_usd' => number_format($priceUsd, 2, '.', ''),
                'precio_usd_label' => number_format($priceUsd, 2, ',', '.'),
                'stock_disponible' => number_format($available, 4, '.', ''),
            ];
        })->filter()->values()->all();
        $activeCategoryIds = collect($products)
            ->map(static fn (array $row) => $row['categoria_id'] ?? null)
            ->filter(static fn ($id): bool => $id !== null && (int) $id > 0)
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $categoriesQuery = DB::table('producto_categorias')
            ->where('activo', '=', 1);
        if ($activeCategoryIds !== []) {
            $categoriesQuery->whereIn('id', $activeCategoryIds);
        }
        $categories = $categoriesQuery
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'nombre' => trim((string) $row->nombre),
            ])
            ->values()
            ->all();

        return [
            'branch_id' => $branchId,
            'ves_to_usd_rate' => number_format($vesToUsdRate, 6, '.', ''),
            'ves_to_usd_rate_label' => number_format($vesToUsdRate, 6, ',', '.'),
            'products' => $products,
            'categories' => $categories,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<string, mixed>
     */
    public function syncPublicCart(int $branchId, string $scopeToken, array $rawItems): array
    {
        return $this->syncCartInternal($branchId, $scopeToken, $rawItems, null, false);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<string, mixed>
     */
    public function syncPosCartItems(int $cartId, int $branchId, int $equipoId, array $rawItems): array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return ['ok' => false, 'status' => 404, 'message' => 'El carrito solicitado no existe para esta sucursal.'];
        }

        $guard = $this->ensureCartLockedByEquipo($cart, $equipoId);
        if (!$guard['ok']) {
            return $guard;
        }

        return $this->syncCartInternal(
            $branchId,
            trim((string) $cart->scope_token),
            $rawItems,
            $equipoId,
            true
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublicCartStatus(int $branchId, string $scopeToken): array
    {
        $this->cleanupExpiredCarts();
        $token = trim($scopeToken);
        if (!$this->isValidScopeToken($token)) {
            return [
                'ok' => true,
                'status' => 200,
                'data' => [
                    'scope_token' => null,
                    'exists' => false,
                    'cart' => null,
                ],
            ];
        }

        $cart = $this->findCartByScope($branchId, $token);
        if ($cart === null) {
            return [
                'ok' => true,
                'status' => 200,
                'data' => [
                    'scope_token' => $token,
                    'exists' => false,
                    'cart' => null,
                ],
            ];
        }

        $order = $this->resolveOrderService()->buildOrderPayloadByCartId((int) $cart->id);

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'scope_token' => $token,
                'exists' => true,
                'cart' => $this->buildCartPayload($cart),
                'order' => $order,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function savePublicCartCustomer(
        int $branchId,
        string $scopeToken,
        string $documento,
        string $nombre
    ): array {
        $this->cleanupExpiredCarts();
        $token = trim($scopeToken);
        if (!$this->isValidScopeToken($token)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Token de carrito invalido.',
            ];
        }

        $cart = $this->findCartByScope($branchId, $token);
        if ($cart === null) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El carrito no existe o ya vencio.',
            ];
        }
        if (in_array(trim((string) $cart->estado), [self::STATE_LOCKED_POS], true)) {
            return [
                'ok' => false,
                'status' => 423,
                'message' => 'Este carrito ya fue abierto en caja y quedo bloqueado para edicion.',
            ];
        }
        if (in_array(trim((string) $cart->estado), [self::STATE_CONSUMED, self::STATE_EXPIRED, self::STATE_CANCELED], true)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El carrito no esta disponible. Genera uno nuevo.',
                'reset_required' => true,
            ];
        }
        if ($this->resolveOrderService()->cartHasFrozenOrder((int) $cart->id)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Este carrito ya fue confirmado como pedido online y no admite nuevos cambios.',
                'data' => [
                    'order' => $this->resolveOrderService()->buildOrderPayloadByCartId((int) $cart->id),
                ],
            ];
        }

        $itemsCount = (int) DB::table('tienda_carrito_items')
            ->where('carrito_id', '=', (int) $cart->id)
            ->count();
        if ($itemsCount <= 0) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Agrega productos antes de guardar el carrito.',
            ];
        }

        $rif = $this->normalizeCustomerDocument($documento);
        $displayName = trim($nombre);
        if ($rif === '' || $displayName === '') {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Debes indicar cedula y nombre para guardar el carrito.',
            ];
        }
        if (mb_strlen($rif) > 40 || mb_strlen($displayName) > 180) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Los datos del cliente exceden el tamano permitido.',
            ];
        }

        $customer = $this->upsertCartCustomer($branchId, $rif, $displayName);
        $customerId = (int) ($customer['id'] ?? 0);
        $customerRif = trim((string) ($customer['rif'] ?? $rif));
        $customerName = trim((string) ($customer['razon_social'] ?? $displayName));

        $ttlMinutes = (int) ($this->getConfig()['carrito_ttl_minutos'] ?? 25);
        DB::table('tienda_carritos')
            ->where('id', '=', (int) $cart->id)
            ->update([
                'estado' => self::STATE_SAVED,
                'cliente_id' => $customerId > 0 ? $customerId : null,
                'expires_at' => now()->addMinutes($ttlMinutes),
                'updated_at' => now(),
            ]);

        $fresh = $this->findCartById((int) $cart->id);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Carrito guardado. Pase por caja con su nombre o cedula para cancelar.',
            'data' => [
                'cart' => $fresh !== null ? $this->buildCartPayload($fresh) : null,
                'cliente' => [
                    'id' => $customerId,
                    'rif' => $customerRif,
                    'razon_social' => $customerName,
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPosCarts(int $branchId, string $search = '', ?int $equipoId = null): array
    {
        $this->cleanupExpiredCarts();
        if (!Schema::hasTable('tienda_carritos')) {
            return [];
        }
        if (
            !Schema::hasColumn('tienda_carritos', 'id')
            || !Schema::hasColumn('tienda_carritos', 'sucursal_origen_id')
            || !Schema::hasColumn('tienda_carritos', 'estado')
        ) {
            return [];
        }

        $hasScopeToken = Schema::hasColumn('tienda_carritos', 'scope_token');
        $hasClienteId = Schema::hasColumn('tienda_carritos', 'cliente_id');
        $hasClienteDocumento = Schema::hasColumn('tienda_carritos', 'cliente_documento');
        $hasClienteNombre = Schema::hasColumn('tienda_carritos', 'cliente_nombre');
        $hasLockEquipoId = Schema::hasColumn('tienda_carritos', 'lock_equipo_id');
        $hasLockExpiresAt = Schema::hasColumn('tienda_carritos', 'lock_expires_at');
        $hasExpiresAt = Schema::hasColumn('tienda_carritos', 'expires_at');
        $hasCreatedAt = Schema::hasColumn('tienda_carritos', 'created_at');
        $hasUpdatedAt = Schema::hasColumn('tienda_carritos', 'updated_at');
        $hasCartItemsTable = Schema::hasTable('tienda_carrito_items');
        $hasClientesTable = Schema::hasTable('clientes');
        $hasOrdersTable = Schema::hasTable('tienda_pedidos');
        $hasPosEquiposTable = Schema::hasTable('pos_equipos');
        $hasPosCodigo = $hasPosEquiposTable && Schema::hasColumn('pos_equipos', 'codigo');
        $hasPosNombre = $hasPosEquiposTable && Schema::hasColumn('pos_equipos', 'nombre');
        $hasOrderCartId = $hasOrdersTable && Schema::hasColumn('tienda_pedidos', 'carrito_id');
        $hasOrderCustomerDocument = $hasOrdersTable && Schema::hasColumn('tienda_pedidos', 'cliente_documento');
        $hasOrderCustomerName = $hasOrdersTable && Schema::hasColumn('tienda_pedidos', 'cliente_nombre');

        try {
            $query = DB::table('tienda_carritos as c')
                ->where('c.sucursal_origen_id', '=', $branchId)
                ->whereIn('c.estado', [self::STATE_SAVED, self::STATE_LOCKED_POS])
                ->select([
                    'c.id',
                    $hasScopeToken ? 'c.scope_token' : DB::raw('NULL as scope_token'),
                    'c.estado',
                    'c.sucursal_origen_id',
                    $hasClienteId ? 'c.cliente_id' : DB::raw('NULL as cliente_id'),
                    $hasClienteDocumento ? 'c.cliente_documento' : DB::raw('NULL as cliente_documento'),
                    $hasClienteNombre ? 'c.cliente_nombre' : DB::raw('NULL as cliente_nombre'),
                    $hasLockEquipoId ? 'c.lock_equipo_id' : DB::raw('NULL as lock_equipo_id'),
                    $hasLockExpiresAt ? 'c.lock_expires_at' : DB::raw('NULL as lock_expires_at'),
                    $hasExpiresAt ? 'c.expires_at' : DB::raw('NULL as expires_at'),
                    $hasCreatedAt ? 'c.created_at' : DB::raw('NULL as created_at'),
                    $hasUpdatedAt ? 'c.updated_at' : DB::raw('NULL as updated_at'),
                ]);

            if ($hasClientesTable && $hasClienteId) {
                $query->leftJoin('clientes as cli', 'cli.id', '=', 'c.cliente_id');
                $query->addSelect([
                    'cli.rif as cliente_rif',
                    'cli.razon_social as cliente_db_nombre',
                ]);
            } else {
                $query->addSelect([
                    DB::raw('NULL as cliente_rif'),
                    DB::raw('NULL as cliente_db_nombre'),
                ]);
            }

            if ($hasOrderCartId) {
                $query->leftJoin('tienda_pedidos as tp', 'tp.carrito_id', '=', 'c.id');
                $query->addSelect([
                    $hasOrderCustomerDocument ? 'tp.cliente_documento as pedido_cliente_documento' : DB::raw('NULL as pedido_cliente_documento'),
                    $hasOrderCustomerName ? 'tp.cliente_nombre as pedido_cliente_nombre' : DB::raw('NULL as pedido_cliente_nombre'),
                ]);
            } else {
                $query->addSelect([
                    DB::raw('NULL as pedido_cliente_documento'),
                    DB::raw('NULL as pedido_cliente_nombre'),
                ]);
            }

            if ($hasPosEquiposTable && $hasLockEquipoId) {
                $query->leftJoin('pos_equipos as pe', 'pe.id', '=', 'c.lock_equipo_id');
                $query->addSelect([
                    $hasPosCodigo ? 'pe.codigo as lock_equipo_codigo' : DB::raw('NULL as lock_equipo_codigo'),
                    $hasPosNombre ? 'pe.nombre as lock_equipo_nombre' : DB::raw('NULL as lock_equipo_nombre'),
                ]);
            } else {
                $query->addSelect([
                    DB::raw('NULL as lock_equipo_codigo'),
                    DB::raw('NULL as lock_equipo_nombre'),
                ]);
            }

            if ($hasCartItemsTable) {
                $query
                    ->selectRaw('(SELECT COUNT(*) FROM tienda_carrito_items ci WHERE ci.carrito_id = c.id) as items_total')
                    ->selectRaw('(SELECT COALESCE(SUM(ci.total), 0) FROM tienda_carrito_items ci WHERE ci.carrito_id = c.id) as monto_total');
            } else {
                $query
                    ->selectRaw('0 as items_total')
                    ->selectRaw('0 as monto_total');
            }

            $needle = trim($search);
            $normalizedNeedle = $this->normalizeLookupNeedle($needle);
            $cartDocumentExpression = $hasClienteDocumento ? $this->buildSqlCompactLookupExpression('c.cliente_documento') : null;
            $dbDocumentExpression = $hasClientesTable ? $this->buildSqlCompactLookupExpression('cli.rif') : null;
            $orderDocumentExpression = $hasOrderCustomerDocument ? $this->buildSqlCompactLookupExpression('tp.cliente_documento') : null;
            if ($needle !== '') {
                $query->where(function ($builder) use (
                    $needle,
                    $normalizedNeedle,
                    $hasClienteDocumento,
                    $hasClienteNombre,
                    $hasClientesTable,
                    $hasScopeToken,
                    $hasOrderCustomerDocument,
                    $hasOrderCustomerName,
                    $cartDocumentExpression,
                    $dbDocumentExpression,
                    $orderDocumentExpression
                ): void {
                    $builder->whereRaw('1 = 0');
                    if ($hasClienteDocumento) {
                        $builder->orWhere('c.cliente_documento', 'like', '%' . $needle . '%');
                    }
                    if ($hasClienteNombre) {
                        $builder->orWhere('c.cliente_nombre', 'like', '%' . $needle . '%');
                    }
                    if ($hasClientesTable) {
                        $builder
                            ->orWhere('cli.rif', 'like', '%' . $needle . '%')
                            ->orWhere('cli.razon_social', 'like', '%' . $needle . '%');
                    }
                    if ($hasOrderCustomerDocument) {
                        $builder->orWhere('tp.cliente_documento', 'like', '%' . $needle . '%');
                    }
                    if ($hasOrderCustomerName) {
                        $builder->orWhere('tp.cliente_nombre', 'like', '%' . $needle . '%');
                    }
                    if ($hasScopeToken) {
                        $builder->orWhere('c.scope_token', 'like', '%' . $needle . '%');
                    }
                    if ($normalizedNeedle !== '') {
                        if ($cartDocumentExpression !== null) {
                            $builder->orWhereRaw($cartDocumentExpression . ' like ?', ['%' . $normalizedNeedle . '%']);
                        }
                        if ($dbDocumentExpression !== null) {
                            $builder->orWhereRaw($dbDocumentExpression . ' like ?', ['%' . $normalizedNeedle . '%']);
                        }
                        if ($orderDocumentExpression !== null) {
                            $builder->orWhereRaw($orderDocumentExpression . ' like ?', ['%' . $normalizedNeedle . '%']);
                        }
                    }
                });
            }

            if ($hasUpdatedAt) {
                $query->orderByDesc('c.updated_at');
            } elseif ($hasCreatedAt) {
                $query->orderByDesc('c.created_at');
            } else {
                $query->orderByDesc('c.id');
            }

            $rows = $query
                ->limit(120)
                ->get()
                ->map(function (object $row) use ($equipoId): array {
                    $customerName = trim((string) ($row->cliente_db_nombre ?: $row->cliente_nombre ?: $row->pedido_cliente_nombre ?: 'Cliente web'));
                    $customerDoc = trim((string) ($row->cliente_rif ?: $row->cliente_documento ?: $row->pedido_cliente_documento ?: ''));
                    $state = trim((string) ($row->estado ?? self::STATE_SAVED));
                    $lockEquipoId = $row->lock_equipo_id !== null ? (int) $row->lock_equipo_id : null;
                    $lockExpiresAt = $row->lock_expires_at !== null
                        ? Carbon::parse((string) $row->lock_expires_at)
                        : null;
                    $lockVigente = $state === self::STATE_LOCKED_POS
                        && $lockEquipoId !== null
                        && $lockEquipoId > 0
                        && ($lockExpiresAt === null || !$lockExpiresAt->isPast());
                    $lockCode = trim((string) ($row->lock_equipo_codigo ?? ''));
                    $lockName = trim((string) ($row->lock_equipo_nombre ?? ''));
                    $lockLabel = trim(implode(' | ', array_values(array_filter([$lockCode, $lockName], static fn ($value): bool => $value !== ''))));
                    $blockedElsewhere = $lockVigente
                        && $equipoId !== null
                        && $equipoId > 0
                        && $lockEquipoId !== $equipoId;

                    return [
                        'id' => (int) $row->id,
                        'scope_token' => trim((string) ($row->scope_token ?? '')),
                        'estado' => $state,
                        'estado_label' => $this->cartStateLabel($state),
                        'sucursal_origen_id' => (int) ($row->sucursal_origen_id ?? 0),
                        'cliente_nombre' => $customerName,
                        'cliente_documento' => $customerDoc,
                        'lock_equipo_id' => $lockEquipoId,
                        'lock_equipo_codigo' => $lockCode !== '' ? $lockCode : null,
                        'lock_equipo_nombre' => $lockName !== '' ? $lockName : null,
                        'lock_equipo_label' => $lockLabel !== '' ? $lockLabel : null,
                        'lock_vigente' => $lockVigente,
                        'bloqueado_en_otra_caja' => $blockedElsewhere,
                        'items_total' => (int) ($row->items_total ?? 0),
                        'monto_total' => number_format((float) ($row->monto_total ?? 0), 2, '.', ''),
                        'monto_total_label' => number_format((float) ($row->monto_total ?? 0), 2, ',', '.'),
                        'updated_at' => $this->formatDisplayDateTime($row->updated_at, 'Y-m-d H:i:s'),
                        'updated_at_label' => $this->formatDisplayDateTime($row->updated_at, 'd/m/Y h:i A'),
                        'expires_at' => $this->formatDisplayDateTime($row->expires_at, 'Y-m-d H:i:s'),
                        'expires_at_label' => $this->formatDisplayDateTime($row->expires_at, 'd/m/Y h:i A'),
                        'lock_expires_at' => $this->formatDisplayDateTime($row->lock_expires_at, 'Y-m-d H:i:s'),
                        'lock_expires_at_label' => $this->formatDisplayDateTime($row->lock_expires_at, 'd/m/Y h:i A'),
                    ];
                })
                ->values()
                ->all();

            $orderSummary = $this->resolveOrderService()->buildOrderSummaryByCartIds(
                collect($rows)->pluck('id')->map(static fn ($id): int => (int) $id)->all()
            );

            return collect($rows)->map(function (array $row) use ($orderSummary): ?array {
                $summary = is_array($orderSummary[(int) ($row['id'] ?? 0)] ?? null)
                    ? $orderSummary[(int) $row['id']]
                    : null;
                if ($summary === null) {
                    return array_merge($row, $this->buildCartTodayTotals(
                        $this->buildCartPricingSnapshot((int) ($row['id'] ?? 0)),
                        null
                    ));
                }
                if (in_array(trim((string) ($summary['estado'] ?? '')), [
                    TiendaOnlineOrderService::ORDER_STATE_FINISHED,
                    TiendaOnlineOrderService::ORDER_STATE_CANCELED,
                ], true)) {
                    return null;
                }

                $row['pedido_online'] = $summary;
                $row = array_merge($row, $this->buildCartTodayTotals(
                    $this->buildCartPricingSnapshot((int) ($row['id'] ?? 0)),
                    $summary
                ));

                return $row;
            })->filter()->values()->all();
        } catch (\Throwable $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function showPosCart(int $cartId, int $branchId, ?int $equipoId = null): array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'El carrito solicitado no existe para esta sucursal.',
            ];
        }

        $state = trim((string) ($cart->estado ?? self::STATE_SAVED));
        $lockEquipoId = $cart->lock_equipo_id !== null ? (int) $cart->lock_equipo_id : null;
        $lockExpiresAt = $cart->lock_expires_at ? Carbon::parse((string) $cart->lock_expires_at) : null;
        $lockVigente = $state === self::STATE_LOCKED_POS
            && $lockEquipoId !== null
            && $lockEquipoId > 0
            && ($lockExpiresAt === null || !$lockExpiresAt->isPast());
        $blockedElsewhere = $lockVigente
            && $equipoId !== null
            && $equipoId > 0
            && $lockEquipoId !== $equipoId;

        $lockCode = '';
        $lockName = '';
        if ($lockEquipoId !== null && $lockEquipoId > 0 && Schema::hasTable('pos_equipos')) {
            $lockRow = DB::table('pos_equipos')
                ->where('id', '=', $lockEquipoId)
                ->first(['codigo', 'nombre']);
            if ($lockRow !== null) {
                $lockCode = trim((string) ($lockRow->codigo ?? ''));
                $lockName = trim((string) ($lockRow->nombre ?? ''));
            }
        }
        $lockLabel = trim(implode(' | ', array_values(array_filter([$lockCode, $lockName], static fn ($value): bool => $value !== ''))));

        $payload = $this->buildCartPayload($cart, true);
        $payload['lock_vigente'] = $lockVigente;
        $payload['lock_equipo_id'] = $lockVigente ? $lockEquipoId : null;
        $payload['lock_equipo_codigo'] = $lockVigente && $lockCode !== '' ? $lockCode : null;
        $payload['lock_equipo_nombre'] = $lockVigente && $lockName !== '' ? $lockName : null;
        $payload['lock_equipo_label'] = $lockVigente && $lockLabel !== '' ? $lockLabel : null;
        $payload['lock_expires_at'] = $lockVigente && $lockExpiresAt !== null
            ? $lockExpiresAt->copy()->setTimezone($this->displayTimezone())->format('Y-m-d H:i:s')
            : null;
        $payload['lock_expires_at_label'] = $lockVigente && $lockExpiresAt !== null
            ? $lockExpiresAt->copy()->setTimezone($this->displayTimezone())->format('d/m/Y h:i A')
            : null;
        $payload['bloqueado_en_otra_caja'] = $blockedElsewhere;
        $payload['pedido_online'] = $this->resolveOrderService()->buildOrderPayloadByCartId($cartId);

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'cart' => $payload,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lockCartForPos(int $cartId, int $branchId, int $equipoId): array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return ['ok' => false, 'status' => 404, 'message' => 'El carrito solicitado no existe para esta sucursal.'];
        }
        if (trim((string) $cart->estado) === self::STATE_CONSUMED) {
            return ['ok' => false, 'status' => 409, 'message' => 'El carrito ya fue cobrado en caja.'];
        }
        if (in_array(trim((string) $cart->estado), [self::STATE_EXPIRED, self::STATE_CANCELED], true)) {
            return ['ok' => false, 'status' => 409, 'message' => 'El carrito ya no esta disponible.'];
        }

        $checkLock = $this->ensureCartLockForPos($cart, $equipoId);
        if (!$checkLock['ok']) {
            return $checkLock;
        }

        $this->releaseOtherPosLocksByEquipo($equipoId, $cartId);

        DB::table('tienda_carritos')
            ->where('id', '=', $cartId)
            ->update([
                'estado' => self::STATE_LOCKED_POS,
                'lock_equipo_id' => $equipoId,
                'lock_expires_at' => now()->addMinutes(self::POS_LOCK_MINUTES),
                'updated_at' => now(),
            ]);

        $fresh = $this->findCartById($cartId);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Carrito cargado en caja.',
            'data' => [
                'cart' => $fresh !== null ? $this->buildCartPayload($fresh, true) : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function releaseCartFromPos(int $cartId, int $branchId, int $equipoId): array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return ['ok' => false, 'status' => 404, 'message' => 'El carrito solicitado no existe para esta sucursal.'];
        }

        $state = trim((string) ($cart->estado ?? self::STATE_SAVED));
        if ($state === self::STATE_CONSUMED) {
            return ['ok' => true, 'status' => 200, 'message' => 'El carrito ya esta consumido.', 'data' => ['cart' => $this->buildCartPayload($cart)]];
        }
        if ($state !== self::STATE_LOCKED_POS) {
            return ['ok' => true, 'status' => 200, 'message' => 'El carrito no estaba bloqueado.', 'data' => ['cart' => $this->buildCartPayload($cart)]];
        }

        $lockExpires = $cart->lock_expires_at ? Carbon::parse((string) $cart->lock_expires_at) : null;
        if ($lockExpires !== null && $lockExpires->isPast()) {
            DB::table('tienda_carritos')
                ->where('id', '=', $cartId)
                ->update([
                    'estado' => self::STATE_SAVED,
                    'lock_equipo_id' => null,
                    'lock_expires_at' => null,
                    'updated_at' => now(),
                ]);

            $freshExpired = $this->findCartById($cartId);

            return [
                'ok' => true,
                'status' => 200,
                'message' => 'El bloqueo estaba vencido y fue liberado.',
                'data' => [
                    'cart' => $freshExpired !== null ? $this->buildCartPayload($freshExpired) : null,
                ],
            ];
        }

        $guard = $this->ensureCartLockedByEquipo($cart, $equipoId);
        if (!$guard['ok']) {
            return $guard;
        }

        DB::table('tienda_carritos')
            ->where('id', '=', $cartId)
            ->update([
                'estado' => self::STATE_SAVED,
                'lock_equipo_id' => null,
                'lock_expires_at' => null,
                'updated_at' => now(),
            ]);

        $fresh = $this->findCartById($cartId);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Carrito liberado para continuar desde movil.',
            'data' => [
                'cart' => $fresh !== null ? $this->buildCartPayload($fresh) : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteCartFromPos(int $cartId, int $branchId, bool $allowReportedPaymentDeletion = false): array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return ['ok' => false, 'status' => 404, 'message' => 'El carrito solicitado no existe para esta sucursal.'];
        }

        $state = trim((string) ($cart->estado ?? self::STATE_SAVED));
        if ($state === self::STATE_CONSUMED) {
            return ['ok' => false, 'status' => 409, 'message' => 'No puedes eliminar un carrito ya consumido.'];
        }
        if ($state === self::STATE_LOCKED_POS) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'No puedes eliminar un carrito cargado en caja. Primero debes liberarlo.',
            ];
        }
        $order = $this->resolveOrderService()->buildOrderPayloadByCartId($cartId);
        if (
            is_array($order)
            && trim((string) ($order['payment_status'] ?? '')) === TiendaOnlineOrderService::PAYMENT_STATUS_REPORTED
            && !$allowReportedPaymentDeletion
        ) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'No puedes eliminar un carrito con pago reportado. Caja debe procesarlo primero.',
            ];
        }

        $scopeToken = trim((string) ($cart->scope_token ?? ''));

        try {
            DB::beginTransaction();

            if (Schema::hasTable('tienda_pedidos')) {
                $orderRow = DB::table('tienda_pedidos')
                    ->where('carrito_id', '=', $cartId)
                    ->first();

                if ($orderRow !== null) {
                    if (Schema::hasTable('tienda_pedido_items')) {
                        DB::table('tienda_pedido_items')
                            ->where('pedido_id', '=', (int) $orderRow->id)
                            ->delete();
                    }

                    DB::table('tienda_pedidos')
                        ->where('id', '=', (int) $orderRow->id)
                        ->delete();
                }
            }

            DB::table('tienda_carrito_items')
                ->where('carrito_id', '=', $cartId)
                ->delete();

            if ($scopeToken !== '' && Schema::hasTable('stock_reservas')) {
                DB::table('stock_reservas')
                    ->where('estado', '=', 'activa')
                    ->whereNull('venta_id')
                    ->where('scope_token', '=', $scopeToken)
                    ->update([
                        'estado' => 'liberada',
                        'expires_at' => null,
                        'updated_at' => now(),
                    ]);
            }

            DB::table('tienda_carritos')
                ->where('id', '=', $cartId)
                ->delete();

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            return [
                'ok' => false,
                'status' => 409,
                'message' => trim($exception->getMessage()) !== ''
                    ? $exception->getMessage()
                    : 'No se pudo eliminar el carrito web.',
            ];
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Carrito web eliminado correctamente.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function consumeCartForSale(int $cartId, int $branchId, int $equipoId, int $saleId): array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return ['ok' => false, 'status' => 404, 'message' => 'El carrito web no existe para esta sucursal.'];
        }

        $guard = $this->ensureCartLockedByEquipo($cart, $equipoId);
        if (!$guard['ok']) {
            return $guard;
        }

        DB::table('tienda_carritos')
            ->where('id', '=', $cartId)
            ->update([
                'estado' => self::STATE_CONSUMED,
                'venta_id' => $saleId,
                'lock_equipo_id' => null,
                'lock_expires_at' => null,
                'expires_at' => null,
                'updated_at' => now(),
            ]);

        $this->consumeReservationsByScope(trim((string) $cart->scope_token));
        $this->resolveOrderService()->syncOrderAfterCartConsumed($cartId, $saleId);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Carrito web consumido correctamente.',
        ];
    }

    public function resolveCartIdForFinalize(int $branchId, int $equipoId, ?string $scopeToken = null): ?int
    {
        $this->cleanupExpiredCarts();
        if (
            $branchId <= 0
            || $equipoId <= 0
            || !Schema::hasTable('tienda_carritos')
            || !Schema::hasColumn('tienda_carritos', 'sucursal_origen_id')
            || !Schema::hasColumn('tienda_carritos', 'estado')
        ) {
            return null;
        }

        $normalizedScopeToken = trim((string) $scopeToken);
        $hasScopeToken = Schema::hasColumn('tienda_carritos', 'scope_token');
        $hasLockEquipoId = Schema::hasColumn('tienda_carritos', 'lock_equipo_id');
        $hasLockExpiresAt = Schema::hasColumn('tienda_carritos', 'lock_expires_at');

        if ($hasScopeToken && $this->isValidScopeToken($normalizedScopeToken)) {
            $byScope = DB::table('tienda_carritos')
                ->where('sucursal_origen_id', '=', $branchId)
                ->where('scope_token', '=', $normalizedScopeToken)
                ->first();

            if ($byScope !== null) {
                $state = trim((string) ($byScope->estado ?? ''));
                $lockEquipoId = $hasLockEquipoId && $byScope->lock_equipo_id !== null ? (int) $byScope->lock_equipo_id : null;
                $lockExpired = false;
                if ($hasLockExpiresAt && $byScope->lock_expires_at !== null) {
                    try {
                        $lockExpired = Carbon::parse((string) $byScope->lock_expires_at)->isPast();
                    } catch (\Throwable) {
                        $lockExpired = false;
                    }
                }

                if (
                    $state === self::STATE_LOCKED_POS
                    && !$lockExpired
                    && ($lockEquipoId === null || $lockEquipoId === $equipoId)
                ) {
                    return (int) ($byScope->id ?? 0) > 0 ? (int) $byScope->id : null;
                }

                if (
                    in_array($state, [self::STATE_SAVED, self::STATE_EDITING], true)
                    && ($lockEquipoId === null || $lockExpired)
                ) {
                    return (int) ($byScope->id ?? 0) > 0 ? (int) $byScope->id : null;
                }
            }
        }

        if (!$hasLockEquipoId) {
            return null;
        }

        $lockedRows = DB::table('tienda_carritos')
            ->where('sucursal_origen_id', '=', $branchId)
            ->where('estado', '=', self::STATE_LOCKED_POS)
            ->where('lock_equipo_id', '=', $equipoId)
            ->orderByDesc('id')
            ->get(['id', $hasLockExpiresAt ? 'lock_expires_at' : DB::raw('NULL as lock_expires_at')]);

        $validIds = $lockedRows
            ->filter(function (object $row) use ($hasLockExpiresAt): bool {
                if (!$hasLockExpiresAt || $row->lock_expires_at === null) {
                    return true;
                }

                try {
                    return !Carbon::parse((string) $row->lock_expires_at)->isPast();
                } catch (\Throwable) {
                    return true;
                }
            })
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values();

        if ($validIds->count() !== 1) {
            return null;
        }

        return $validIds->first();
    }

    public function touchPosCartLock(int $cartId, int $branchId, int $equipoId): void
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null || (int) ($cart->sucursal_origen_id ?? 0) !== $branchId) {
            return;
        }

        $guard = $this->ensureCartLockedByEquipo($cart, $equipoId);
        if (!$guard['ok']) {
            return;
        }

        DB::table('tienda_carritos')
            ->where('id', '=', $cartId)
            ->update([
                'lock_expires_at' => now()->addMinutes(self::POS_LOCK_MINUTES),
                'updated_at' => now(),
            ]);
    }

    public function cleanupExpiredCarts(): void
    {
        if (!Schema::hasTable('tienda_carritos')) {
            return;
        }

        $now = now();
        $expired = DB::table('tienda_carritos')
            ->whereIn('estado', [self::STATE_EDITING, self::STATE_SAVED, self::STATE_LOCKED_POS])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->get(['id', 'scope_token']);

        if ($expired->isNotEmpty()) {
            $orderSummary = $this->resolveOrderService()->buildOrderSummaryByCartIds(
                $expired->pluck('id')->map(static fn ($id): int => (int) $id)->all()
            );
            $eligible = $expired->filter(function (object $row) use ($orderSummary): bool {
                $summary = is_array($orderSummary[(int) ($row->id ?? 0)] ?? null)
                    ? $orderSummary[(int) $row->id]
                    : null;

                return !is_array($summary)
                    || in_array(trim((string) ($summary['estado'] ?? '')), [
                        TiendaOnlineOrderService::ORDER_STATE_FINISHED,
                        TiendaOnlineOrderService::ORDER_STATE_CANCELED,
                    ], true);
            })->values();
            $ids = $eligible->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $scopes = $eligible
                ->pluck('scope_token')
                ->map(static fn ($token): string => trim((string) $token))
                ->filter(static fn (string $token): bool => $token !== '')
                ->values()
                ->all();

            if ($ids !== []) {
                DB::table('tienda_carritos')
                    ->whereIn('id', $ids)
                    ->update([
                        'estado' => self::STATE_EXPIRED,
                        'lock_equipo_id' => null,
                        'lock_expires_at' => null,
                        'updated_at' => $now,
                    ]);
            }

            if ($scopes !== [] && Schema::hasTable('stock_reservas')) {
                DB::table('stock_reservas')
                    ->where('estado', '=', 'activa')
                    ->whereNull('venta_id')
                    ->whereIn('scope_token', $scopes)
                    ->update([
                        'estado' => 'liberada',
                        'expires_at' => null,
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCartPayloadById(int $cartId): ?array
    {
        $this->cleanupExpiredCarts();
        $cart = $this->findCartById($cartId);
        if ($cart === null) {
            return null;
        }

        return $this->buildCartPayload($cart, true);
    }

    private function ensureConfigRow(): void
    {
        if (!Schema::hasTable('tienda_online_configuraciones')) {
            return;
        }

        $exists = TiendaOnlineConfiguracion::query()
            ->where('codigo', '=', self::CONFIG_CODE)
            ->exists();
        if ($exists) {
            return;
        }

        $createPayload = [
            'codigo' => self::CONFIG_CODE,
            'activa' => true,
            'carrito_ttl_minutos' => 25,
            'mensaje_caja' => 'Pase por caja con su nombre o cedula para cancelar.',
            'qr_template_json' => $this->normalizeQrTemplateConfig([]),
        ];
        if (Schema::hasColumn('tienda_online_configuraciones', 'url_publica_base')) {
            $createPayload['url_publica_base'] = null;
        }

        TiendaOnlineConfiguracion::query()->create($createPayload);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeQrTemplateConfig(array $raw): array
    {
        $title = trim((string) ($raw['titulo'] ?? 'Escanea y compra'));
        if ($title === '') {
            $title = 'Escanea y compra';
        }
        $subtitle = trim((string) ($raw['subtitulo'] ?? 'Arma tu carrito desde tu movil'));
        $showLogo = !array_key_exists('mostrar_logo_empresa', $raw) || (bool) $raw['mostrar_logo_empresa'];
        $logoWidth = max(64, min(420, (int) ($raw['logo_empresa_ancho_px'] ?? 140)));
        $qrSize = max(140, min(520, (int) ($raw['qr_size_px'] ?? 280)));
        $showSocialQr = !array_key_exists('mostrar_redes_sociales', $raw) || (bool) $raw['mostrar_redes_sociales'];
        $socialQrSize = max(64, min(220, (int) ($raw['qr_social_size_px'] ?? 92)));
        $accent = trim((string) ($raw['accent_color'] ?? '#1f6feb'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $accent)) {
            $accent = '#1f6feb';
        }
        $editorLayout = $this->normalizeEditorLayout(
            is_array($raw['editor_layout'] ?? null) ? $raw['editor_layout'] : null,
            $showLogo,
            $showSocialQr,
            $accent
        );

        return [
            'titulo' => Str::limit($title, 120, ''),
            'subtitulo' => Str::limit($subtitle, 180, ''),
            'mostrar_logo_empresa' => $showLogo,
            'logo_empresa_ancho_px' => $logoWidth,
            'qr_size_px' => $qrSize,
            'mostrar_redes_sociales' => $showSocialQr,
            'qr_social_size_px' => $socialQrSize,
            'accent_color' => $accent,
            'editor_layout' => $editorLayout,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $raw
     * @return array<string, mixed>
     */
    private function normalizeEditorLayout(?array $raw, bool $showLogo, bool $showSocialQr, string $accent): array
    {
        $default = $this->defaultEditorLayout($showLogo, $showSocialQr, $accent);
        if (!is_array($raw)) {
            return $default;
        }

        $canvasRaw = is_array($raw['canvas'] ?? null) ? $raw['canvas'] : [];
        $canvas = [
            'width' => max(600, min(2000, (int) ($canvasRaw['width'] ?? $default['canvas']['width']))),
            'height' => max(900, min(2600, (int) ($canvasRaw['height'] ?? $default['canvas']['height']))),
            'background' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($canvasRaw['background'] ?? ''))
                ? (string) $canvasRaw['background']
                : $default['canvas']['background'],
        ];

        $rows = is_array($raw['elements'] ?? null) ? $raw['elements'] : [];
        $elements = [];
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            $type = trim((string) ($row['type'] ?? ''));
            $source = trim((string) ($row['source'] ?? ''));
            if (!in_array($type, ['image', 'text', 'qr'], true) || $source === '') {
                continue;
            }

            $w = round(max(1.5, min(100, (float) ($row['w'] ?? 12))), 1);
            $h = round(max(1.5, min(100, (float) ($row['h'] ?? 12))), 1);
            $x = round(max(0, min(max(0, 100 - $w), (float) ($row['x'] ?? 0))), 1);
            $y = round(max(0, min(max(0, 100 - $h), (float) ($row['y'] ?? 0))), 1);
            $color = trim((string) ($row['color'] ?? '#1f3e67'));
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
                $color = '#1f3e67';
            }
            $align = trim((string) ($row['align'] ?? 'left'));
            if (!in_array($align, ['left', 'center', 'right'], true)) {
                $align = 'left';
            }
            $textValue = Str::limit(trim((string) ($row['text_value'] ?? '')), 600, '');
            $fontFamily = $this->normalizeEditorFontFamily((string) ($row['font_family'] ?? ''));
            $assetSrc = $this->normalizeEditorAssetSource(
                (string) ($row['asset_src'] ?? ''),
                $type,
                $source
            );

            $elements[] = [
                'id' => Str::limit(trim((string) ($row['id'] ?? ('layer_' . ((int) $index + 1)))), 64, ''),
                'type' => $type,
                'source' => $source,
                'x' => $x,
                'y' => $y,
                'w' => $w,
                'h' => $h,
                'z' => max(1, min(999, (int) ($row['z'] ?? ((int) $index + 1)))),
                'hidden' => (bool) ($row['hidden'] ?? false),
                'opacity' => round(max(0.2, min(1, (float) ($row['opacity'] ?? 1))), 1),
                'font_size' => max(10, min(120, (int) ($row['font_size'] ?? 24))),
                'font_weight' => max(400, min(900, (int) ($row['font_weight'] ?? 600))),
                'font_family' => $fontFamily,
                'color' => $color,
                'align' => $align,
                'text_value' => $textValue,
                'asset_src' => $assetSrc,
            ];
        }

        usort($elements, static fn (array $a, array $b): int => ((int) $a['z']) <=> ((int) $b['z']));
        $uniqueSources = [
            'mascota',
            'logo',
            'tienda',
            'titulo',
            'subtitulo',
            'social_instagram',
            'social_facebook',
            'social_tiktok',
            'social_whatsapp',
        ];
        $seenSources = [];
        $deduped = [];
        foreach ($elements as $entry) {
            $source = trim((string) ($entry['source'] ?? ''));
            if (in_array($source, $uniqueSources, true)) {
                if (array_key_exists($source, $seenSources)) {
                    continue;
                }
                $seenSources[$source] = true;
            }
            $deduped[] = $entry;
        }
        $elements = $deduped;

        if ($elements === []) {
            $elements = $default['elements'];
        }

        $elements = array_values(array_map(static function (array $item, int $index): array {
            $item['z'] = $index + 1;
            return $item;
        }, $elements, array_keys($elements)));

        return [
            'canvas' => $canvas,
            'elements' => $elements,
        ];
    }

    private function normalizeEditorFontFamily(string $raw): string
    {
        $token = Str::lower(trim($raw));
        $allowed = [
            'calibri',
            'arial',
            'times_new_roman',
            'cambria',
            'georgia',
            'verdana',
            'tahoma',
            'trebuchet_ms',
            'courier_new',
            'consolas',
            'garamond',
        ];

        return in_array($token, $allowed, true) ? $token : 'calibri';
    }

    private function normalizeEditorAssetSource(string $assetSrc, string $type, string $source): string
    {
        $value = trim($assetSrc);
        if ($value === '' || $type !== 'image' || $source !== 'custom_image') {
            return '';
        }

        $legacyPrefix = '/' . self::EDITOR_POSTER_ASSET_DIR . '/';
        $publicPrefix = '/tienda-online/poster-assets/';
        if (Str::startsWith($value, [$legacyPrefix, self::EDITOR_POSTER_ASSET_DIR . '/'])) {
            $filename = basename($value);
            return $this->buildEditorAssetPublicPath($filename);
        }
        if (Str::startsWith($value, $publicPrefix)) {
            $filename = basename($value);
            return $this->buildEditorAssetPublicPath($filename);
        }
        if (Str::startsWith($value, '/')) {
            return Str::limit($value, 255, '');
        }
        if (preg_match('/^https?:\/\//i', $value)) {
            return Str::limit($value, 1024, '');
        }
        if (!preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,[A-Za-z0-9+\/=\r\n]+$/', $value)) {
            return '';
        }

        return $this->persistEditorImageDataUri($value);
    }

    private function persistEditorImageDataUri(string $dataUri): string
    {
        $value = trim($dataUri);
        if (
            !preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,([A-Za-z0-9+\/=\r\n]+)$/', $value, $matches)
        ) {
            return '';
        }

        $subtype = Str::lower(trim((string) ($matches[1] ?? 'png')));
        $base64 = preg_replace('/\s+/', '', (string) ($matches[2] ?? ''));
        if (!is_string($base64) || $base64 === '') {
            return '';
        }

        $binary = base64_decode($base64, true);
        if (!is_string($binary) || $binary === '') {
            return '';
        }
        if (strlen($binary) > 8_000_000) {
            return '';
        }

        $extension = match ($subtype) {
            'jpeg', 'jpg', 'pjpeg' => 'jpg',
            'png', 'x-png' => 'png',
            'gif' => 'gif',
            'webp' => 'webp',
            'bmp' => 'bmp',
            'svg+xml', 'svg' => 'svg',
            'avif' => 'avif',
            default => 'png',
        };

        $dir = public_path(str_replace('/', DIRECTORY_SEPARATOR, self::EDITOR_POSTER_ASSET_DIR));
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return '';
        }

        $filename = sha1($binary) . '.' . $extension;
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($fullPath)) {
            if (@file_put_contents($fullPath, $binary) === false) {
                return '';
            }
        }

        return $this->buildEditorAssetPublicPath($filename);
    }

    public function resolveEditorAssetFilePath(string $filename): ?string
    {
        $safeFilename = $this->sanitizeEditorAssetFilename($filename);
        if ($safeFilename === '') {
            return null;
        }

        $fullPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, self::EDITOR_POSTER_ASSET_DIR . '/' . $safeFilename));
        if (!is_file($fullPath)) {
            return null;
        }

        return $fullPath;
    }

    private function buildEditorAssetPublicPath(string $filename): string
    {
        $safeFilename = $this->sanitizeEditorAssetFilename($filename);
        if ($safeFilename === '') {
            return '';
        }

        return '/tienda-online/poster-assets/' . $safeFilename;
    }

    private function sanitizeEditorAssetFilename(string $filename): string
    {
        $safeFilename = basename(trim($filename));
        if ($safeFilename === '' || !preg_match('/\A[a-f0-9]{40}\.[a-z0-9]{2,10}\z/i', $safeFilename)) {
            return '';
        }

        return Str::lower($safeFilename);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultEditorLayout(bool $showLogo, bool $showSocialQr, string $accent): array
    {
        return [
            'canvas' => [
                'width' => 1100,
                'height' => 1700,
                'background' => '#f7fbff',
            ],
            'elements' => [
                [
                    'id' => 'titulo',
                    'type' => 'text',
                    'source' => 'titulo',
                    'x' => 6.0,
                    'y' => 4.0,
                    'w' => 84.0,
                    'h' => 8.0,
                    'z' => 1,
                    'hidden' => false,
                    'opacity' => 1.0,
                    'font_size' => 56,
                    'font_weight' => 800,
                    'font_family' => 'cambria',
                    'color' => $accent,
                    'align' => 'left',
                ],
                [
                    'id' => 'subtitulo',
                    'type' => 'text',
                    'source' => 'subtitulo',
                    'x' => 6.0,
                    'y' => 11.0,
                    'w' => 84.0,
                    'h' => 6.0,
                    'z' => 2,
                    'hidden' => false,
                    'opacity' => 1.0,
                    'font_size' => 28,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#3d5f86',
                    'align' => 'left',
                ],
                [
                    'id' => 'mascota',
                    'type' => 'image',
                    'source' => 'mascota',
                    'x' => 4.0,
                    'y' => 17.0,
                    'w' => 68.0,
                    'h' => 77.0,
                    'z' => 3,
                    'hidden' => false,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
                [
                    'id' => 'logo_empresa',
                    'type' => 'image',
                    'source' => 'logo',
                    'x' => 67.0,
                    'y' => 38.0,
                    'w' => 24.0,
                    'h' => 8.0,
                    'z' => 4,
                    'hidden' => !$showLogo,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
                [
                    'id' => 'qr_tienda',
                    'type' => 'qr',
                    'source' => 'tienda',
                    'x' => 67.0,
                    'y' => 47.0,
                    'w' => 25.0,
                    'h' => 25.0,
                    'z' => 5,
                    'hidden' => false,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
                [
                    'id' => 'social_instagram',
                    'type' => 'qr',
                    'source' => 'social_instagram',
                    'x' => 75.0,
                    'y' => 72.0,
                    'w' => 11.0,
                    'h' => 11.0,
                    'z' => 6,
                    'hidden' => !$showSocialQr,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
                [
                    'id' => 'social_facebook',
                    'type' => 'qr',
                    'source' => 'social_facebook',
                    'x' => 75.0,
                    'y' => 78.2,
                    'w' => 11.0,
                    'h' => 11.0,
                    'z' => 7,
                    'hidden' => !$showSocialQr,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
                [
                    'id' => 'social_tiktok',
                    'type' => 'qr',
                    'source' => 'social_tiktok',
                    'x' => 75.0,
                    'y' => 84.4,
                    'w' => 11.0,
                    'h' => 11.0,
                    'z' => 8,
                    'hidden' => !$showSocialQr,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
                [
                    'id' => 'social_whatsapp',
                    'type' => 'qr',
                    'source' => 'social_whatsapp',
                    'x' => 75.0,
                    'y' => 90.6,
                    'w' => 11.0,
                    'h' => 11.0,
                    'z' => 9,
                    'hidden' => !$showSocialQr,
                    'opacity' => 1.0,
                    'font_size' => 20,
                    'font_weight' => 600,
                    'font_family' => 'calibri',
                    'color' => '#1f3e67',
                    'align' => 'left',
                ],
            ],
        ];
    }

    public function buildPublicStoreUrl(string $slug, string $publicBase = ''): string
    {
        $cleanSlug = Str::lower(trim($slug));
        if ($cleanSlug === '') {
            return '';
        }
        $base = $this->normalizePublicBaseUrl($publicBase);
        if ($base !== '') {
            return rtrim($base, '/') . '/tienda/s/' . rawurlencode($cleanSlug);
        }

        return route('tienda.public.storefront', ['slug' => $cleanSlug]);
    }

    private function normalizePublicBaseUrl(string $value): string
    {
        $raw = trim($value);
        if ($raw === '') {
            return '';
        }
        if (!preg_match('/^https?:\/\//i', $raw)) {
            return '';
        }

        $parts = parse_url($raw);
        if (!is_array($parts)) {
            return '';
        }

        $scheme = strtolower(trim((string) ($parts['scheme'] ?? '')));
        $host = trim((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return '';
        }
        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        $path = trim((string) ($parts['path'] ?? ''));
        $path = $path === '' ? '' : '/' . trim($path, '/');

        $base = $scheme . '://' . $host;
        if ($port !== null && $port > 0) {
            $base .= ':' . $port;
        }
        if ($path !== '') {
            $base .= $path;
        }

        return rtrim($base, '/');
    }

    private function normalizeBranchSlug(string $slug, int $branchId): string
    {
        $clean = Str::lower(Str::slug($slug, '-'));
        if ($clean !== '') {
            return Str::limit($clean, 120, '');
        }

        return $this->defaultBranchSlug($branchId);
    }

    private function defaultBranchSlug(int $branchId): string
    {
        $row = DB::table('sucursales')
            ->where('id', '=', $branchId)
            ->first(['codigo', 'nombre']);
        $base = $row !== null
            ? Str::slug((string) ($row->codigo ?: $row->nombre ?: ''), '-')
            : '';
        if ($base === '') {
            $base = 'sucursal-' . max(1, $branchId);
        }

        return Str::limit(Str::lower($base), 120, '');
    }

    /**
     * @param  array<int, string>  $used
     */
    private function dedupeSlug(string $slug, int $branchId, array $used): string
    {
        $attempt = Str::lower(trim($slug));
        $n = 1;
        while ($attempt !== '') {
            $conflict = false;
            foreach ($used as $id => $taken) {
                if ((int) $id === $branchId) {
                    continue;
                }
                if (trim((string) $taken) === $attempt) {
                    $conflict = true;
                    break;
                }
            }
            if (!$conflict) {
                return Str::limit($attempt, 120, '');
            }
            $n++;
            $attempt = Str::limit($slug . '-' . $n, 120, '');
        }

        return 'sucursal-' . $branchId;
    }

    private function resolveProductImageUrl(string $rawPath): string
    {
        $path = trim($rawPath);
        if ($path === '') {
            return asset('assets/images/products/default.svg');
        }
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        return asset(ltrim(str_replace('\\', '/', $path), '/'));
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, float>
     */
    private function resolveCatalogAvailableByProduct(array $productIds): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($safeIds === []) {
            return [];
        }
        if (!Schema::hasTable('stock')) {
            return collect($safeIds)
                ->mapWithKeys(static fn (int $id): array => [$id => 1.0])
                ->all();
        }

        $composition = $this->resolveProductCompositionMap($safeIds);
        $stockTargetIds = [];
        foreach ($safeIds as $productId) {
            $meta = $composition[$productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );
            if (!$isComponentDriven) {
                $stockTargetIds[] = $productId;
                continue;
            }

            $components = is_array($meta['componentes'] ?? null) ? $meta['componentes'] : [];
            foreach (array_keys($components) as $componentId) {
                $safeComponentId = (int) $componentId;
                if ($safeComponentId > 0) {
                    $stockTargetIds[] = $safeComponentId;
                }
            }
        }
        $stockTargetIds = array_values(array_unique($stockTargetIds));
        if ($stockTargetIds === []) {
            return collect($safeIds)
                ->mapWithKeys(static fn (int $id): array => [$id => 0.0])
                ->all();
        }

        $stockTotals = DB::table('stock')
            ->whereIn('producto_id', $stockTargetIds)
            ->selectRaw('producto_id, SUM(cantidad) as stock_total')
            ->groupBy('producto_id')
            ->pluck('stock_total', 'producto_id')
            ->map(static fn ($qty): float => round((float) $qty, 4))
            ->all();
        $reservedTotals = $this->resolveReservedTotalsByProduct($stockTargetIds);

        $availableByTarget = [];
        foreach ($stockTargetIds as $targetId) {
            $stockQty = round((float) ($stockTotals[$targetId] ?? 0), 4);
            $reservedQty = round((float) ($reservedTotals[$targetId] ?? 0), 4);
            $availableByTarget[$targetId] = round(max(0, $stockQty - $reservedQty), 4);
        }

        $availableByProduct = [];
        foreach ($safeIds as $productId) {
            $meta = $composition[$productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );
            if (!$isComponentDriven) {
                $availableByProduct[$productId] = round((float) ($availableByTarget[$productId] ?? 0), 4);
                continue;
            }

            $components = is_array($meta['componentes'] ?? null) ? $meta['componentes'] : [];
            if ($components === []) {
                $availableByProduct[$productId] = 0.0;
                continue;
            }

            $maxUnits = null;
            foreach ($components as $componentId => $requiredQtyPerUnit) {
                $componentId = (int) $componentId;
                $requiredQty = round((float) $requiredQtyPerUnit, 4);
                if ($componentId <= 0 || $requiredQty <= 0) {
                    continue;
                }
                $componentAvailable = round((float) ($availableByTarget[$componentId] ?? 0), 4);
                $possibleUnits = floor(($componentAvailable / $requiredQty) * 10000) / 10000;
                $maxUnits = $maxUnits === null ? $possibleUnits : min($maxUnits, $possibleUnits);
            }
            $availableByProduct[$productId] = round(max(0, (float) ($maxUnits ?? 0)), 4);
        }

        return $availableByProduct;
    }

    private function resolveCurrencyToVesRate(string $currency): float
    {
        $currency = Str::upper(trim($currency));
        if ($currency === '' || $currency === 'VES') {
            return 1.0;
        }
        if (array_key_exists($currency, $this->rateToVesCache)) {
            return $this->rateToVesCache[$currency];
        }

        $direct = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', $currency)
            ->where('moneda_destino', '=', 'VES')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($direct !== null && (float) $direct > 0) {
            return $this->rateToVesCache[$currency] = round((float) $direct, 6);
        }

        $reverse = DB::table('tasas_cambio')
            ->where('moneda_origen', '=', 'VES')
            ->where('moneda_destino', '=', $currency)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->value('valor');
        if ($reverse !== null && (float) $reverse > 0) {
            return $this->rateToVesCache[$currency] = round(1 / (float) $reverse, 6);
        }

        return $this->rateToVesCache[$currency] = 1.0;
    }

    private function resolveVesToUsdRate(): float
    {
        $usdToVes = $this->resolveCurrencyToVesRate('USD');
        if ($usdToVes <= 0) {
            return 0.0;
        }

        return round(1 / $usdToVes, 6);
    }

    private function convertAmountBetweenCurrencies(float $amount, string $fromCurrency, string $toCurrency): ?float
    {
        $from = $this->normalizeCurrencyCode($fromCurrency);
        $to = $this->normalizeCurrencyCode($toCurrency);
        if ($from === $to) {
            return round($amount, 6);
        }

        $fromToVes = $this->resolveCurrencyToVesRate($from);
        $toToVes = $this->resolveCurrencyToVesRate($to);
        if ($fromToVes <= 0 || $toToVes <= 0) {
            return null;
        }

        return round(($amount * $fromToVes) / $toToVes, 6);
    }

    private function isValidScopeToken(string $token): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9._:-]{16,64}$/', trim($token));
    }

    /**
     * @return array<string, mixed>
     */
    private function syncCartInternal(
        int $branchId,
        string $scopeToken,
        array $rawItems,
        ?int $equipoId,
        bool $requirePosLock
    ): array {
        $this->cleanupExpiredCarts();
        $token = trim($scopeToken);
        if (!$this->isValidScopeToken($token)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Token de carrito invalido.',
            ];
        }

        $cart = $this->findCartByScope($branchId, $token);
        if ($cart === null) {
            if ($requirePosLock) {
                return [
                    'ok' => false,
                    'status' => 404,
                    'message' => 'El carrito no existe para esta sucursal.',
                ];
            }
            $cartId = (int) DB::table('tienda_carritos')->insertGetId([
                'scope_token' => $token,
                'estado' => self::STATE_EDITING,
                'sucursal_origen_id' => $branchId,
                'equipo_origen_id' => null,
                'cliente_id' => null,
                'expires_at' => now()->addMinutes((int) ($this->getConfig()['carrito_ttl_minutos'] ?? 25)),
                'lock_equipo_id' => null,
                'lock_expires_at' => null,
                'venta_id' => null,
                'meta_json' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $cart = $this->findCartById($cartId);
        }

        if ($cart === null) {
            return [
                'ok' => false,
                'status' => 500,
                'message' => 'No se pudo inicializar el carrito.',
            ];
        }

        $state = trim((string) ($cart->estado ?? self::STATE_EDITING));
        if (in_array($state, [self::STATE_CONSUMED, self::STATE_EXPIRED, self::STATE_CANCELED], true)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El carrito ya no esta disponible. Genera uno nuevo.',
                'reset_required' => true,
            ];
        }
        if ($this->resolveOrderService()->cartHasFrozenOrder((int) $cart->id)) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'Este carrito ya fue convertido en un pedido online y no admite nuevos cambios.',
                'data' => [
                    'order' => $this->resolveOrderService()->buildOrderPayloadByCartId((int) $cart->id),
                ],
            ];
        }

        if ($requirePosLock) {
            $guard = $this->ensureCartLockedByEquipo($cart, (int) $equipoId);
            if (!$guard['ok']) {
                return $guard;
            }
        } else {
            if ($state === self::STATE_LOCKED_POS) {
                return [
                    'ok' => false,
                    'status' => 423,
                    'message' => 'Este carrito fue abierto en caja y esta bloqueado para edicion.',
                ];
            }
        }

        $qtyByProduct = [];
        foreach ($rawItems as $row) {
            $productId = (int) ($row['producto_id'] ?? 0);
            $qty = round((float) ($row['cantidad'] ?? 0), 4);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $qtyByProduct[$productId] = round((float) ($qtyByProduct[$productId] ?? 0) + $qty, 4);
        }

        $reservationMap = $this->expandReservationDemandByProduct($qtyByProduct);
        $ttlMinutes = (int) ($this->getConfig()['carrito_ttl_minutos'] ?? 25);

        try {
            DB::beginTransaction();

            $this->syncStockReservationsRows(
                $token,
                $reservationMap,
                null,
                null,
                $branchId,
                self::ORIGIN_WEB_CART,
                $equipoId,
                $ttlMinutes
            );

            DB::table('tienda_carrito_items')
                ->where('carrito_id', '=', (int) $cart->id)
                ->delete();

            if ($qtyByProduct !== []) {
                $taxById = DB::table('impuestos')
                    ->pluck('porcentaje', 'id')
                    ->map(static fn ($value): float => round((float) $value, 4))
                    ->all();

                $products = DB::table('productos')
                    ->whereIn('id', array_keys($qtyByProduct))
                    ->get(['id', 'sku', 'nombre', 'precio_base', 'moneda', 'impuesto_id']);

                $rows = [];
                foreach ($products as $product) {
                    $productId = (int) $product->id;
                    $qty = round((float) ($qtyByProduct[$productId] ?? 0), 4);
                    if ($qty <= 0) {
                        continue;
                    }
                    $currency = Str::upper(trim((string) ($product->moneda ?? 'VES')));
                    $basePrice = round((float) ($product->precio_base ?? 0), 4);
                    $priceVes = $currency === 'VES'
                        ? $basePrice
                        : round($basePrice * $this->resolveCurrencyToVesRate($currency), 2);
                    $priceUsd = $this->convertAmountBetweenCurrencies($basePrice, $currency, 'USD');
                    $priceUsd = round((float) ($priceUsd ?? 0), 4);
                    $taxPct = round((float) ($taxById[(int) ($product->impuesto_id ?? 0)] ?? 0), 2);
                    // precio_base se maneja como precio final con IVA incluido.
                    $priceIncl = round($priceVes, 2);
                    $lineTotal = round($priceIncl * $qty, 2);
                    $lineTotalUsd = round($priceUsd * $qty, 2);

                    $rowData = [
                        'carrito_id' => (int) $cart->id,
                        'producto_id' => $productId,
                        'descripcion' => Str::limit(trim((string) ($product->nombre ?? 'Producto')), 255, ''),
                        'sku' => trim((string) ($product->sku ?? '')) !== '' ? Str::limit(trim((string) $product->sku), 80, '') : null,
                        'precio_unitario' => number_format($priceIncl, 2, '.', ''),
                        'impuesto_pct' => number_format($taxPct, 2, '.', ''),
                        'cantidad' => number_format($qty, 4, '.', ''),
                        'total' => number_format($lineTotal, 2, '.', ''),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('tienda_carrito_items', 'precio_unitario_base')) {
                        $rowData['precio_unitario_base'] = number_format($basePrice, 4, '.', '');
                    }
                    if (Schema::hasColumn('tienda_carrito_items', 'moneda_base')) {
                        $rowData['moneda_base'] = $this->normalizeCurrencyCode($currency);
                    }
                    if (Schema::hasColumn('tienda_carrito_items', 'precio_unitario_usd')) {
                        $rowData['precio_unitario_usd'] = number_format($priceUsd, 4, '.', '');
                    }
                    if (Schema::hasColumn('tienda_carrito_items', 'total_usd')) {
                        $rowData['total_usd'] = number_format($lineTotalUsd, 2, '.', '');
                    }

                    $rows[] = $rowData;
                }

                if ($rows !== []) {
                    DB::table('tienda_carrito_items')->insert($rows);
                }
            }

            DB::table('tienda_carritos')
                ->where('id', '=', (int) $cart->id)
                ->update([
                    'estado' => $requirePosLock ? self::STATE_LOCKED_POS : self::STATE_EDITING,
                    'lock_equipo_id' => $requirePosLock ? $equipoId : null,
                    'lock_expires_at' => $requirePosLock ? now()->addMinutes(self::POS_LOCK_MINUTES) : null,
                    'expires_at' => now()->addMinutes($ttlMinutes),
                    'updated_at' => now(),
                ]);

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();

            return [
                'ok' => false,
                'status' => 409,
                'message' => trim($exception->getMessage()) !== ''
                    ? $exception->getMessage()
                    : 'No se pudo actualizar el carrito.',
            ];
        }

        $fresh = $this->findCartById((int) $cart->id);

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Carrito actualizado.',
            'data' => [
                'cart' => $fresh !== null ? $this->buildCartPayload($fresh, true) : null,
            ],
        ];
    }

    /**
     * @return object|null
     */
    private function findCartByScope(int $branchId, string $scopeToken): ?object
    {
        if (!Schema::hasTable('tienda_carritos')) {
            return null;
        }

        return DB::table('tienda_carritos')
            ->where('sucursal_origen_id', '=', $branchId)
            ->where('scope_token', '=', trim($scopeToken))
            ->first();
    }

    /**
     * @return object|null
     */
    private function findCartById(int $cartId): ?object
    {
        if ($cartId <= 0 || !Schema::hasTable('tienda_carritos')) {
            return null;
        }

        return DB::table('tienda_carritos')
            ->where('id', '=', $cartId)
            ->first();
    }

    private function resolveOrderService(): TiendaOnlineOrderService
    {
        /** @var TiendaOnlineOrderService $service */
        $service = app(TiendaOnlineOrderService::class);

        return $service;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCartPricingSnapshot(int $cartId, bool $withPosShape = false): array
    {
        $usdToVesRate = $this->resolveCurrencyToVesRate('USD');
        $vesToUsdRate = $usdToVesRate > 0 ? round(1 / $usdToVesRate, 6) : 0.0;
        $items = DB::table('tienda_carrito_items as i')
            ->leftJoin('productos as p', 'p.id', '=', 'i.producto_id')
            ->where('i.carrito_id', '=', $cartId)
            ->get([
                'i.id',
                'i.producto_id',
                'i.descripcion',
                'i.sku',
                'i.precio_unitario',
                Schema::hasColumn('tienda_carrito_items', 'precio_unitario_base') ? 'i.precio_unitario_base' : DB::raw('NULL as precio_unitario_base'),
                Schema::hasColumn('tienda_carrito_items', 'moneda_base') ? 'i.moneda_base' : DB::raw('NULL as moneda_base'),
                Schema::hasColumn('tienda_carrito_items', 'precio_unitario_usd') ? 'i.precio_unitario_usd' : DB::raw('NULL as precio_unitario_usd'),
                'i.impuesto_pct',
                'i.cantidad',
                'i.total',
                Schema::hasColumn('tienda_carrito_items', 'total_usd') ? 'i.total_usd' : DB::raw('NULL as total_usd'),
                'p.impuesto_id',
                'p.precio_base as producto_precio_base',
                'p.moneda as producto_moneda',
            ]);

        $storedTotal = 0.0;
        $storedTotalUsd = 0.0;
        $currentProductsTotalVes = 0.0;
        $currentProductsTotalUsd = 0.0;

        $rows = $items->map(function (object $row) use (
            $withPosShape,
            $vesToUsdRate,
            &$storedTotal,
            &$storedTotalUsd,
            &$currentProductsTotalVes,
            &$currentProductsTotalUsd
        ): array {
            $storedUnit = round((float) ($row->precio_unitario ?? 0), 2);
            $storedTotalRow = round((float) ($row->total ?? 0), 2);
            $storedUnitUsd = $row->precio_unitario_usd !== null
                ? round((float) ($row->precio_unitario_usd ?? 0), 4)
                : ($vesToUsdRate > 0 ? round($storedUnit * $vesToUsdRate, 4) : 0.0);
            $storedTotalUsdRow = $row->total_usd !== null
                ? round((float) ($row->total_usd ?? 0), 2)
                : ($vesToUsdRate > 0 ? round($storedTotalRow * $vesToUsdRate, 2) : 0.0);
            $quantity = round((float) ($row->cantidad ?? 0), 4);

            $hasStoredBase = $row->precio_unitario_base !== null && trim((string) ($row->moneda_base ?? '')) !== '';
            $hasCurrentProduct = $row->producto_id !== null && $row->producto_precio_base !== null;
            $baseCurrency = $hasStoredBase
                ? $this->normalizeCurrencyCode((string) ($row->moneda_base ?? 'VES'))
                : ($hasCurrentProduct
                    ? $this->normalizeCurrencyCode((string) ($row->producto_moneda ?? 'VES'))
                    : 'VES');
            $basePrice = $hasStoredBase
                ? round((float) ($row->precio_unitario_base ?? 0), 4)
                : ($hasCurrentProduct ? round((float) ($row->producto_precio_base ?? 0), 4) : $storedUnit);
            $currentUnitVes = $baseCurrency === 'VES'
                ? $basePrice
                : round($basePrice * $this->resolveCurrencyToVesRate($baseCurrency), 2);
            $currentTotalVes = round($currentUnitVes * $quantity, 2);
            $currentUnitUsd = $storedUnitUsd > 0
                ? round($storedUnitUsd, 4)
                : round((float) ($this->convertAmountBetweenCurrencies($basePrice, $baseCurrency, 'USD') ?? 0), 4);
            $currentTotalUsd = $storedTotalUsdRow > 0
                ? round($storedTotalUsdRow, 2)
                : round($currentUnitUsd * $quantity, 2);

            $storedTotal = round($storedTotal + $storedTotalRow, 2);
            $storedTotalUsd = round($storedTotalUsd + $storedTotalUsdRow, 2);
            $currentProductsTotalVes = round($currentProductsTotalVes + $currentTotalVes, 2);
            $currentProductsTotalUsd = round($currentProductsTotalUsd + $currentTotalUsd, 2);

            $base = [
                'id' => (int) $row->id,
                'producto_id' => (int) ($row->producto_id ?? 0),
                'descripcion' => trim((string) ($row->descripcion ?? '')),
                'sku' => trim((string) ($row->sku ?? '')),
                'precio_unitario' => number_format($storedUnit, 2, '.', ''),
                'precio_unitario_usd' => number_format($storedUnitUsd, 4, '.', ''),
                'precio_unitario_usd_label' => number_format($storedUnitUsd, 4, ',', '.'),
                'precio_unitario_hoy_ves' => number_format($currentUnitVes, 2, '.', ''),
                'precio_unitario_hoy_ves_label' => number_format($currentUnitVes, 2, ',', '.'),
                'precio_unitario_hoy_usd' => number_format($currentUnitUsd, 2, '.', ''),
                'precio_unitario_hoy_usd_label' => number_format($currentUnitUsd, 2, ',', '.'),
                'impuesto_pct' => number_format((float) ($row->impuesto_pct ?? 0), 2, '.', ''),
                'cantidad' => number_format($quantity, 4, '.', ''),
                'total' => number_format($storedTotalRow, 2, '.', ''),
                'total_label' => number_format($storedTotalRow, 2, ',', '.'),
                'total_usd' => number_format($storedTotalUsdRow, 2, '.', ''),
                'total_usd_label' => number_format($storedTotalUsdRow, 2, ',', '.'),
                'total_hoy_ves' => number_format($currentTotalVes, 2, '.', ''),
                'total_hoy_ves_label' => number_format($currentTotalVes, 2, ',', '.'),
                'total_hoy_usd' => number_format($currentTotalUsd, 2, '.', ''),
                'total_hoy_usd_label' => number_format($currentTotalUsd, 2, ',', '.'),
                'base_price' => number_format($basePrice, 2, '.', ''),
                'base_currency' => $baseCurrency,
            ];
            if (!$withPosShape) {
                return $base;
            }

            return array_merge($base, [
                'tipo_linea' => 'producto',
                'item_id' => (int) ($row->producto_id ?? 0),
                'descuento' => '0.00',
                'impuesto_id' => $row->impuesto_id !== null ? (int) $row->impuesto_id : null,
            ]);
        })->values()->all();

        return [
            'rows' => $rows,
            'total' => $storedTotal,
            'total_usd' => $storedTotalUsd,
            'productos_hoy_ves' => $currentProductsTotalVes,
            'productos_hoy_usd' => $currentProductsTotalUsd,
            'tasa_hoy_usd_ves' => round($usdToVesRate, 6),
            'tasa_hoy_usd_ves_label' => number_format($usdToVesRate, 2, ',', '.'),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $order
     * @return array<string, mixed>
     */
    private function buildCartTodayTotals(array $pricing, ?array $order = null): array
    {
        $usdToVesRate = round((float) ($pricing['tasa_hoy_usd_ves'] ?? $this->resolveCurrencyToVesRate('USD')), 6);
        $vesToUsdRate = $usdToVesRate > 0 ? round(1 / $usdToVesRate, 6) : 0.0;
        $productsTodayVes = round((float) ($pricing['productos_hoy_ves'] ?? 0), 2);
        $productsTodayUsd = round((float) ($pricing['productos_hoy_usd'] ?? 0), 2);
        $hasDelivery = is_array($order)
            && trim((string) ($order['tipo_entrega'] ?? '')) === 'delivery';

        $deliveryTodayUsd = 0.0;
        $deliveryTodayVes = 0.0;
        if ($hasDelivery) {
            $storedDeliveryUsd = round((float) ($order['delivery_costo_usd'] ?? 0), 2);
            $storedDeliveryVes = round((float) ($order['delivery_costo_ves'] ?? 0), 2);
            if ($storedDeliveryUsd > 0) {
                $deliveryTodayUsd = $storedDeliveryUsd;
                $deliveryTodayVes = round($storedDeliveryUsd * $usdToVesRate, 2);
            } else {
                $deliveryTodayVes = $storedDeliveryVes;
                $deliveryTodayUsd = $vesToUsdRate > 0 ? round($storedDeliveryVes * $vesToUsdRate, 2) : 0.0;
            }
        }

        $totalTodayVes = round($productsTodayVes + $deliveryTodayVes, 2);
        $totalTodayUsd = round($productsTodayUsd + $deliveryTodayUsd, 2);

        return [
            'productos_hoy_ves' => number_format($productsTodayVes, 2, '.', ''),
            'productos_hoy_ves_label' => number_format($productsTodayVes, 2, ',', '.'),
            'productos_hoy_usd' => number_format($productsTodayUsd, 2, '.', ''),
            'productos_hoy_usd_label' => number_format($productsTodayUsd, 2, ',', '.'),
            'delivery_hoy_ves' => number_format($deliveryTodayVes, 2, '.', ''),
            'delivery_hoy_ves_label' => number_format($deliveryTodayVes, 2, ',', '.'),
            'delivery_hoy_usd' => number_format($deliveryTodayUsd, 2, '.', ''),
            'delivery_hoy_usd_label' => number_format($deliveryTodayUsd, 2, ',', '.'),
            'total_hoy_ves' => number_format($totalTodayVes, 2, '.', ''),
            'total_hoy_ves_label' => number_format($totalTodayVes, 2, ',', '.'),
            'total_hoy_usd' => number_format($totalTodayUsd, 2, '.', ''),
            'total_hoy_usd_label' => number_format($totalTodayUsd, 2, ',', '.'),
            'tasa_hoy_usd_ves' => number_format($usdToVesRate, 6, '.', ''),
            'tasa_hoy_usd_ves_label' => number_format($usdToVesRate, 2, ',', '.'),
        ];
    }

    private function normalizeCurrencyCode(?string $value): string
    {
        $currency = Str::upper(trim((string) $value));
        if ($currency === '' || $currency === 'VEF') {
            return 'VES';
        }

        return $currency;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCartPayload(object $cart, bool $withPosShape = false): array
    {
        $pricing = $this->buildCartPricingSnapshot((int) $cart->id, $withPosShape);
        $state = trim((string) ($cart->estado ?? self::STATE_EDITING));
        $customer = $this->resolveCartCustomerSnapshot($cart);
        $order = $this->resolveOrderService()->buildOrderPayloadByCartId((int) $cart->id);
        $todayTotals = $this->buildCartTodayTotals($pricing, is_array($order) ? $order : null);

        return [
            'id' => (int) $cart->id,
            'scope_token' => trim((string) ($cart->scope_token ?? '')),
            'estado' => $state,
            'estado_label' => $this->cartStateLabel($state),
            'sucursal_origen_id' => (int) ($cart->sucursal_origen_id ?? 0),
            'cliente_id' => $customer['id'],
            'cliente_documento' => $customer['documento'],
            'cliente_nombre' => $customer['nombre'],
            'cliente_telefono' => $customer['telefono'],
            'lock_equipo_id' => $cart->lock_equipo_id !== null ? (int) $cart->lock_equipo_id : null,
            'lock_expires_at' => $this->formatDisplayDateTime($cart->lock_expires_at, 'Y-m-d H:i:s'),
            'expires_at' => $this->formatDisplayDateTime($cart->expires_at, 'Y-m-d H:i:s'),
            'expires_at_label' => $this->formatDisplayDateTime($cart->expires_at, 'd/m/Y h:i A'),
            'updated_at' => $this->formatDisplayDateTime($cart->updated_at, 'Y-m-d H:i:s'),
            'updated_at_label' => $this->formatDisplayDateTime($cart->updated_at, 'd/m/Y h:i A'),
            'items_total' => count($pricing['rows']),
            'total' => number_format((float) ($pricing['total'] ?? 0), 2, '.', ''),
            'total_label' => number_format((float) ($pricing['total'] ?? 0), 2, ',', '.'),
            'total_usd' => number_format((float) ($pricing['total_usd'] ?? 0), 2, '.', ''),
            'total_usd_label' => number_format((float) ($pricing['total_usd'] ?? 0), 2, ',', '.'),
            'items' => $pricing['rows'],
            'productos_hoy_ves' => $todayTotals['productos_hoy_ves'],
            'productos_hoy_ves_label' => $todayTotals['productos_hoy_ves_label'],
            'productos_hoy_usd' => $todayTotals['productos_hoy_usd'],
            'productos_hoy_usd_label' => $todayTotals['productos_hoy_usd_label'],
            'delivery_hoy_ves' => $todayTotals['delivery_hoy_ves'],
            'delivery_hoy_ves_label' => $todayTotals['delivery_hoy_ves_label'],
            'delivery_hoy_usd' => $todayTotals['delivery_hoy_usd'],
            'delivery_hoy_usd_label' => $todayTotals['delivery_hoy_usd_label'],
            'total_hoy_ves' => $todayTotals['total_hoy_ves'],
            'total_hoy_ves_label' => $todayTotals['total_hoy_ves_label'],
            'total_hoy_usd' => $todayTotals['total_hoy_usd'],
            'total_hoy_usd_label' => $todayTotals['total_hoy_usd_label'],
            'tasa_hoy_usd_ves' => $todayTotals['tasa_hoy_usd_ves'],
            'tasa_hoy_usd_ves_label' => $todayTotals['tasa_hoy_usd_ves_label'],
            'pedido_online' => $order,
        ];
    }

    private function cartStateLabel(string $state): string
    {
        return match (trim($state)) {
            self::STATE_EDITING => 'En edicion',
            self::STATE_SAVED => 'Guardado',
            self::STATE_LOCKED_POS => 'En caja',
            self::STATE_CONSUMED => 'Consumido',
            self::STATE_EXPIRED => 'Expirado',
            self::STATE_CANCELED => 'Cancelado',
            default => 'N/D',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function ensureCartLockForPos(object $cart, int $equipoId): array
    {
        $state = trim((string) ($cart->estado ?? self::STATE_SAVED));
        if ($state !== self::STATE_LOCKED_POS) {
            return ['ok' => true];
        }

        $lockEquipo = $cart->lock_equipo_id !== null ? (int) $cart->lock_equipo_id : null;
        $lockExpires = $cart->lock_expires_at ? Carbon::parse((string) $cart->lock_expires_at) : null;
        if ($lockExpires !== null && $lockExpires->isPast()) {
            DB::table('tienda_carritos')
                ->where('id', '=', (int) $cart->id)
                ->update([
                    'estado' => self::STATE_SAVED,
                    'lock_equipo_id' => null,
                    'lock_expires_at' => null,
                    'updated_at' => now(),
                ]);

            return ['ok' => true];
        }

        if ($lockEquipo !== null && $lockEquipo > 0 && $lockEquipo !== $equipoId) {
            return [
                'ok' => false,
                'status' => 423,
                'message' => 'Este carrito ya esta cargado en otra caja. Debes liberarlo desde esa caja o esperar que venza el bloqueo.',
            ];
        }

        return ['ok' => true];
    }

    private function releaseOtherPosLocksByEquipo(int $equipoId, int $exceptCartId): void
    {
        if ($equipoId <= 0 || !Schema::hasTable('tienda_carritos')) {
            return;
        }

        DB::table('tienda_carritos')
            ->where('estado', '=', self::STATE_LOCKED_POS)
            ->where('lock_equipo_id', '=', $equipoId)
            ->where('id', '<>', max(0, $exceptCartId))
            ->update([
                'estado' => self::STATE_SAVED,
                'lock_equipo_id' => null,
                'lock_expires_at' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function ensureCartLockedByEquipo(object $cart, int $equipoId): array
    {
        $state = trim((string) ($cart->estado ?? self::STATE_SAVED));
        if ($state !== self::STATE_LOCKED_POS) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El carrito no esta bloqueado en esta caja.',
            ];
        }
        $lockEquipo = $cart->lock_equipo_id !== null ? (int) $cart->lock_equipo_id : null;
        if ($lockEquipo !== null && $lockEquipo > 0 && $lockEquipo !== $equipoId) {
            return [
                'ok' => false,
                'status' => 423,
                'message' => 'El carrito esta bloqueado en otra caja. Solo esa caja puede liberarlo.',
            ];
        }
        $lockExpires = $cart->lock_expires_at ? Carbon::parse((string) $cart->lock_expires_at) : null;
        if ($lockExpires !== null && $lockExpires->isPast()) {
            return [
                'ok' => false,
                'status' => 409,
                'message' => 'El bloqueo del carrito vencio. Vuelve a cargarlo.',
            ];
        }

        return ['ok' => true];
    }

    private function consumeReservationsByScope(string $scopeToken): void
    {
        if (!Schema::hasTable('stock_reservas')) {
            return;
        }
        $token = trim($scopeToken);
        if ($token === '') {
            return;
        }

        DB::table('stock_reservas')
            ->where('estado', '=', 'activa')
            ->whereNull('venta_id')
            ->where('scope_token', '=', $token)
            ->update([
                'estado' => 'consumida',
                'expires_at' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  array<int, float>  $requestedByProduct
     * @return array<int, float>
     */
    private function expandReservationDemandByProduct(array $requestedByProduct): array
    {
        $normalizedRequested = collect($requestedByProduct)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
        if ($normalizedRequested === []) {
            return [];
        }

        $composition = $this->resolveProductCompositionMap(array_keys($normalizedRequested));
        $expanded = [];

        foreach ($normalizedRequested as $productId => $qty) {
            $meta = $composition[(int) $productId] ?? null;
            $isComponentDriven = $this->isComponentDrivenProduct(
                $meta['tipo_producto'] ?? null,
                $meta['modo_composicion'] ?? null
            );
            if (!$isComponentDriven) {
                $expanded[(int) $productId] = round((float) ($expanded[(int) $productId] ?? 0) + $qty, 4);
                continue;
            }

            $components = is_array($meta['componentes'] ?? null) ? $meta['componentes'] : [];
            if ($components === []) {
                $label = trim((string) ($meta['nombre'] ?? ('ID ' . (int) $productId)));
                throw new \RuntimeException("El producto compuesto {$label} no tiene componentes definidos.");
            }

            foreach ($components as $componentProductId => $requiredQtyPerUnit) {
                $componentId = (int) $componentProductId;
                $requiredPerUnit = round((float) $requiredQtyPerUnit, 4);
                if ($componentId <= 0 || $requiredPerUnit <= 0) {
                    continue;
                }
                $requiredTotal = round($qty * $requiredPerUnit, 4);
                if ($requiredTotal <= 0) {
                    continue;
                }
                $expanded[$componentId] = round((float) ($expanded[$componentId] ?? 0) + $requiredTotal, 4);
            }
        }

        return collect($expanded)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
    }

    private function isComponentDrivenProduct($tipoProducto, $modoComposicion): bool
    {
        $tipo = Str::lower(trim((string) $tipoProducto));
        $modo = Str::lower(trim((string) $modoComposicion));
        if ($tipo !== 'compuesto') {
            return false;
        }

        return $modo === 'descontar_componentes' || $modo === 'stock_propio' || $modo === '';
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, array<string, mixed>>
     */
    private function resolveProductCompositionMap(array $productIds): array
    {
        $safeIds = collect($productIds)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
        if ($safeIds === []) {
            return [];
        }

        $products = DB::table('productos')
            ->whereIn('id', $safeIds)
            ->get(['id', 'nombre', 'tipo_producto', 'modo_composicion']);

        $composition = [];
        $componentDrivenIds = [];

        foreach ($products as $row) {
            $productId = (int) $row->id;
            $tipo = trim((string) ($row->tipo_producto ?? 'simple'));
            $modo = trim((string) ($row->modo_composicion ?? 'stock_propio'));
            $composition[$productId] = [
                'id' => $productId,
                'nombre' => trim((string) ($row->nombre ?? '')),
                'tipo_producto' => $tipo,
                'modo_composicion' => $modo,
                'componentes' => [],
            ];
            if ($this->isComponentDrivenProduct($tipo, $modo)) {
                $componentDrivenIds[] = $productId;
            }
        }

        if ($componentDrivenIds === []) {
            return $composition;
        }

        $componentRows = DB::table('producto_componentes')
            ->whereIn('producto_padre_id', $componentDrivenIds)
            ->get(['producto_padre_id', 'producto_componente_id', 'cantidad', 'merma_pct']);

        foreach ($componentRows as $row) {
            $parentId = (int) $row->producto_padre_id;
            $componentId = (int) $row->producto_componente_id;
            if ($parentId <= 0 || $componentId <= 0 || !isset($composition[$parentId])) {
                continue;
            }

            $baseQty = round((float) ($row->cantidad ?? 0), 4);
            $mermaPct = round((float) ($row->merma_pct ?? 0), 2);
            $requiredPerUnit = round($baseQty * (1 + ($mermaPct / 100)), 4);
            if ($requiredPerUnit <= 0) {
                continue;
            }

            $current = round((float) ($composition[$parentId]['componentes'][$componentId] ?? 0), 4);
            $composition[$parentId]['componentes'][$componentId] = round($current + $requiredPerUnit, 4);
        }

        return $composition;
    }

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, float>
     */
    private function resolveReservedTotalsByProduct(
        array $productIds,
        ?string $excludeScopeToken = null,
        ?int $excludeSaleId = null
    ): array {
        if ($productIds === [] || !Schema::hasTable('stock_reservas')) {
            return [];
        }

        $query = $this->buildActiveReservationQuery()
            ->whereIn('sr.producto_id', $productIds);

        if ($excludeScopeToken !== null && trim($excludeScopeToken) !== '') {
            $safeScopeToken = trim($excludeScopeToken);
            $query->where(function ($builder) use ($safeScopeToken): void {
                $builder
                    ->whereNotNull('sr.venta_id')
                    ->orWhere(function ($subBuilder) use ($safeScopeToken): void {
                        $subBuilder
                            ->whereNull('sr.venta_id')
                            ->where('sr.scope_token', '<>', $safeScopeToken);
                    });
            });
        }

        if ($excludeSaleId !== null && $excludeSaleId > 0) {
            $query->where(function ($builder) use ($excludeSaleId): void {
                $builder
                    ->whereNull('sr.venta_id')
                    ->orWhere('sr.venta_id', '<>', $excludeSaleId);
            });
        }

        return $query
            ->selectRaw('sr.producto_id, SUM(sr.cantidad) as cantidad_reservada')
            ->groupBy('sr.producto_id')
            ->pluck('cantidad_reservada', 'sr.producto_id')
            ->map(static fn ($qty): float => round((float) $qty, 4))
            ->all();
    }

    private function buildActiveReservationQuery()
    {
        $query = DB::table('stock_reservas as sr')
            ->where('sr.estado', '=', 'activa');

        if (Schema::hasColumn('stock_reservas', 'expires_at')) {
            $query->where(function ($builder): void {
                $builder
                    ->whereNotNull('sr.venta_id')
                    ->orWhereNull('sr.expires_at')
                    ->orWhere('sr.expires_at', '>', now());
            });
        }

        return $query;
    }

    /**
     * @param  array<int, float>  $desiredByProduct
     */
    private function syncStockReservationsRows(
        string $scopeToken,
        array $desiredByProduct,
        ?int $saleId,
        ?int $userId,
        ?int $branchId,
        string $origin,
        ?int $equipoId = null,
        int $ttlMinutes = 25
    ): void {
        if (!Schema::hasTable('stock_reservas')) {
            return;
        }

        $scopeToken = trim($scopeToken);
        if ($scopeToken === '') {
            return;
        }

        $ttlMinutes = max(5, min(240, $ttlMinutes));

        $normalizedDesired = collect($desiredByProduct)
            ->mapWithKeys(static function ($qty, $productId): array {
                $id = (int) $productId;
                $safeQty = round((float) $qty, 4);
                if ($id <= 0 || $safeQty <= 0) {
                    return [];
                }

                return [$id => $safeQty];
            })
            ->all();
        $desiredProductIds = array_keys($normalizedDesired);

        if ($saleId !== null && $saleId > 0) {
            DB::table('stock_reservas')
                ->where('estado', '=', 'activa')
                ->where('venta_id', '=', $saleId)
                ->update([
                    'scope_token' => $scopeToken,
                    'expires_at' => null,
                    'updated_at' => now(),
                ]);
        }

        $existingRows = DB::table('stock_reservas')
            ->where('estado', '=', 'activa')
            ->where(function ($builder) use ($scopeToken, $saleId): void {
                if ($saleId !== null && $saleId > 0) {
                    $builder
                        ->where('venta_id', '=', $saleId)
                        ->orWhere(function ($subBuilder) use ($scopeToken): void {
                            $subBuilder
                                ->whereNull('venta_id')
                                ->where('scope_token', '=', $scopeToken);
                        });
                    return;
                }
                $builder
                    ->whereNull('venta_id')
                    ->where('scope_token', '=', $scopeToken);
            })
            ->lockForUpdate()
            ->get([
                'id',
                'scope_token',
                'venta_id',
                'producto_id',
                'cantidad',
            ]);

        if ($desiredProductIds !== []) {
            $stockRows = DB::table('stock')
                ->whereIn('producto_id', $desiredProductIds)
                ->selectRaw('producto_id, SUM(cantidad) as stock_total')
                ->groupBy('producto_id')
                ->lockForUpdate()
                ->get()
                ->pluck('stock_total', 'producto_id');

            $activeRows = $this->buildActiveReservationQuery()
                ->whereIn('sr.producto_id', $desiredProductIds)
                ->lockForUpdate()
                ->get([
                    'sr.id',
                    'sr.scope_token',
                    'sr.venta_id',
                    'sr.producto_id',
                    'sr.cantidad',
                ]);

            $reservedOthers = [];
            foreach ($activeRows as $row) {
                $productId = (int) $row->producto_id;
                $rowSaleId = $row->venta_id !== null ? (int) $row->venta_id : null;
                $rowScopeToken = trim((string) $row->scope_token);
                $isSameContext = false;
                if ($saleId !== null && $saleId > 0) {
                    $isSameContext = $rowSaleId === $saleId
                        || ($rowSaleId === null && $rowScopeToken === $scopeToken);
                } else {
                    $isSameContext = $rowSaleId === null && $rowScopeToken === $scopeToken;
                }
                if ($isSameContext) {
                    continue;
                }
                $reservedOthers[$productId] = round(
                    (float) ($reservedOthers[$productId] ?? 0) + (float) $row->cantidad,
                    4
                );
            }

            foreach ($normalizedDesired as $productId => $desiredQty) {
                $stockTotal = round((float) ($stockRows[$productId] ?? 0), 4);
                $otherQty = round((float) ($reservedOthers[$productId] ?? 0), 4);
                $available = round(max(0, $stockTotal - $otherQty), 4);
                if ($desiredQty > ($available + 0.0001)) {
                    $productName = DB::table('productos')
                        ->where('id', '=', $productId)
                        ->value('nombre');
                    $label = trim((string) $productName) !== '' ? trim((string) $productName) : ('ID ' . $productId);
                    throw new \RuntimeException("Stock insuficiente para {$label}. Disponible: " . number_format($available, 4, ',', '.'));
                }
            }
        }

        $rowsByProduct = [];
        foreach ($existingRows as $row) {
            $productId = (int) $row->producto_id;
            if (!isset($rowsByProduct[$productId])) {
                $rowsByProduct[$productId] = [];
            }
            $rowsByProduct[$productId][] = $row;
        }

        $releaseIds = [];
        foreach ($rowsByProduct as $productId => $rows) {
            $desiredQty = $normalizedDesired[(int) $productId] ?? null;
            if ($desiredQty === null) {
                foreach ($rows as $row) {
                    $releaseIds[] = (int) $row->id;
                }
                continue;
            }

            $primary = $rows[0];
            $updateData = [
                'scope_token' => $scopeToken,
                'venta_id' => $saleId,
                'usuario_id' => $userId,
                'sucursal_id' => $branchId,
                'cantidad' => number_format($desiredQty, 4, '.', ''),
                'origen' => $origin,
                'expires_at' => $saleId !== null ? null : now()->addMinutes($ttlMinutes),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('stock_reservas', 'equipo_id')) {
                $updateData['equipo_id'] = $equipoId;
            }
            DB::table('stock_reservas')
                ->where('id', '=', (int) $primary->id)
                ->update($updateData);

            if (count($rows) > 1) {
                foreach (array_slice($rows, 1) as $duplicate) {
                    $releaseIds[] = (int) $duplicate->id;
                }
            }

            unset($normalizedDesired[(int) $productId]);
        }

        foreach ($normalizedDesired as $productId => $desiredQty) {
            $insertData = [
                'scope_token' => $scopeToken,
                'venta_id' => $saleId,
                'usuario_id' => $userId,
                'sucursal_id' => $branchId,
                'producto_id' => (int) $productId,
                'cantidad' => number_format($desiredQty, 4, '.', ''),
                'estado' => 'activa',
                'origen' => $origin,
                'expires_at' => $saleId !== null ? null : now()->addMinutes($ttlMinutes),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('stock_reservas', 'equipo_id')) {
                $insertData['equipo_id'] = $equipoId;
            }
            DB::table('stock_reservas')->insert($insertData);
        }

        if ($releaseIds !== []) {
            DB::table('stock_reservas')
                ->whereIn('id', array_values(array_unique($releaseIds)))
                ->where('estado', '=', 'activa')
                ->update([
                    'estado' => 'liberada',
                    'expires_at' => null,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * @return array{id:int, rif:string, razon_social:string}
     */
    private function upsertCartCustomer(int $branchId, string $document, string $displayName): array
    {
        $customerName = trim($displayName);
        if (!Schema::hasTable('clientes')) {
            return [
                'id' => 0,
                'rif' => Str::limit($document, 40, ''),
                'razon_social' => Str::limit($customerName, 150, ''),
            ];
        }

        $normalizedDocument = $this->normalizeCustomerDocument($document);
        $candidates = $this->buildCustomerDocumentCandidates($normalizedDocument);

        $query = DB::table('clientes');
        if ($candidates !== []) {
            $query->whereIn('rif', $candidates);
        } else {
            $query->where('rif', '=', $normalizedDocument);
        }

        $customerRow = $query
            ->orderByRaw('CASE WHEN rif = ? THEN 0 ELSE 1 END', [$normalizedDocument])
            ->orderByDesc('id')
            ->first(['id', 'rif', 'razon_social']);

        if ($customerRow !== null) {
            return [
                'id' => (int) $customerRow->id,
                'rif' => trim((string) ($customerRow->rif ?? $normalizedDocument)),
                'razon_social' => trim((string) ($customerRow->razon_social ?? $customerName)),
            ];
        }

        $payload = [
            'rif' => Str::limit($normalizedDocument, 40, ''),
            'razon_social' => Str::limit($customerName, 150, ''),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('clientes', 'tipo')) {
            $payload['tipo'] = 'final';
        }
        if (Schema::hasColumn('clientes', 'limite_credito')) {
            $payload['limite_credito'] = number_format(0, 2, '.', '');
        }
        if (Schema::hasColumn('clientes', 'sucursal_id')) {
            $payload['sucursal_id'] = $branchId > 0 ? $branchId : null;
        }
        if (Schema::hasColumn('clientes', 'activo')) {
            $payload['activo'] = 1;
        }
        if (Schema::hasColumn('clientes', 'created_at')) {
            $payload['created_at'] = now();
        }

        $customerId = (int) DB::table('clientes')->insertGetId($payload);

        return [
            'id' => $customerId,
            'rif' => Str::limit($normalizedDocument, 40, ''),
            'razon_social' => Str::limit($customerName, 150, ''),
        ];
    }

    /**
     * @return array{id:int|null, documento:string, nombre:string, telefono:string}
     */
    private function resolveCartCustomerSnapshot(object $cart): array
    {
        $fallbackDocument = $this->normalizeCustomerDocument((string) ($cart->cliente_documento ?? ''));
        $fallbackName = trim((string) ($cart->cliente_nombre ?? ''));
        $fallbackPhone = trim((string) ($cart->cliente_telefono ?? ''));
        $customerId = $cart->cliente_id !== null ? (int) $cart->cliente_id : 0;
        $customerSelect = ['id', 'rif', 'razon_social'];
        if (Schema::hasTable('clientes') && Schema::hasColumn('clientes', 'telefono')) {
            $customerSelect[] = 'telefono';
        } else {
            $customerSelect[] = DB::raw("'' as telefono");
        }

        if (Schema::hasTable('clientes')) {
            if ($customerId > 0) {
                $customer = DB::table('clientes')
                    ->where('id', '=', $customerId)
                    ->first($customerSelect);
                if ($customer !== null) {
                    return [
                        'id' => (int) $customer->id,
                        'documento' => trim((string) ($customer->rif ?? '')),
                        'nombre' => trim((string) ($customer->razon_social ?? '')),
                        'telefono' => trim((string) ($customer->telefono ?? $fallbackPhone)),
                    ];
                }
            }

            if ($fallbackDocument !== '') {
                $candidates = $this->buildCustomerDocumentCandidates($fallbackDocument);
                $query = DB::table('clientes');
                if ($candidates !== []) {
                    $query->whereIn('rif', $candidates);
                } else {
                    $query->where('rif', '=', $fallbackDocument);
                }

                $customer = $query
                    ->orderByRaw('CASE WHEN rif = ? THEN 0 ELSE 1 END', [$fallbackDocument])
                    ->orderByDesc('id')
                    ->first($customerSelect);
                if ($customer !== null) {
                    return [
                        'id' => (int) $customer->id,
                        'documento' => trim((string) ($customer->rif ?? $fallbackDocument)),
                        'nombre' => trim((string) ($customer->razon_social ?? $fallbackName)),
                        'telefono' => trim((string) ($customer->telefono ?? $fallbackPhone)),
                    ];
                }
            }
        }

        return [
            'id' => $customerId > 0 ? $customerId : null,
            'documento' => $fallbackDocument,
            'nombre' => $fallbackName,
            'telefono' => $fallbackPhone,
        ];
    }

    private function normalizeCustomerDocument(string $document): string
    {
        $raw = Str::upper(trim($document));
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^([JGEPV])\s*-\s*(\d+)\s*-\s*(\d)$/', $raw, $matches) === 1) {
            return Str::limit(((string) $matches[1]) . '-' . ((string) $matches[2]) . '-' . ((string) $matches[3]), 40, '');
        }

        $compact = preg_replace('/[^A-Z0-9]/', '', $raw);
        if (!is_string($compact) || $compact === '') {
            return '';
        }

        if (preg_match('/^([JGEPV])(\d{2,})(\d)$/', $compact, $matches) === 1) {
            $prefix = (string) $matches[1];
            $body = (string) $matches[2];
            $checkDigit = (string) $matches[3];
            if (in_array($prefix, ['J', 'G', 'P'], true)) {
                return Str::limit($prefix . '-' . $body . '-' . $checkDigit, 40, '');
            }
        }

        if (preg_match('/^([VE])(\d{4,10})$/', $compact, $matches) === 1) {
            return Str::limit(((string) $matches[1]) . '-' . ((string) $matches[2]), 40, '');
        }

        if (preg_match('/^\d{4,10}$/', $compact) === 1) {
            return Str::limit('V-' . $compact, 40, '');
        }

        return Str::limit($raw, 40, '');
    }

    /**
     * @return array<int, string>
     */
    private function buildCustomerDocumentCandidates(string $document): array
    {
        $normalized = $this->normalizeCustomerDocument($document);
        if ($normalized === '') {
            return [];
        }

        $candidates = [$normalized];
        if (preg_match('/^([VE])-(\d{4,10})$/', $normalized, $matches) === 1) {
            $prefix = (string) $matches[1];
            $digits = (string) $matches[2];
            $candidates[] = $digits;
            $candidates[] = $prefix . $digits;
        }
        if (preg_match('/^([JGEPV])-(\d{2,})-(\d)$/', $normalized, $matches) === 1) {
            $candidates[] = ((string) $matches[1]) . ((string) $matches[2]) . ((string) $matches[3]);
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($value): string => Str::limit(Str::upper(trim((string) $value)), 40, ''),
            $candidates
        ), static fn (string $value): bool => $value !== '')));
    }

    private function normalizeLookupNeedle(string $value): string
    {
        $compact = preg_replace('/[^A-Z0-9]/', '', Str::upper(trim($value)));
        if (!is_string($compact)) {
            return '';
        }

        return $compact;
    }

    private function buildSqlCompactLookupExpression(string $column): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(UPPER(COALESCE({$column}, '')), '-', ''), '.', ''), ' ', ''), '/', ''), '_', '')";
    }

    private function displayTimezone(): string
    {
        return (string) config('app.display_timezone', 'America/Caracas');
    }

    private function formatDisplayDateTime(mixed $value, string $format): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            $date = $value instanceof Carbon
                ? $value->copy()
                : Carbon::parse((string) $value, (string) config('app.timezone', 'UTC'));

            return $date->setTimezone($this->displayTimezone())->format($format);
        } catch (\Throwable) {
            return null;
        }
    }
}
