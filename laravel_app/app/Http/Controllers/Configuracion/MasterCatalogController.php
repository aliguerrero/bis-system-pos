<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MasterCatalogController extends Controller
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const TABLES = [
        'sucursales' => [
            'table' => 'sucursales',
            'label' => 'Sucursales',
            'icon' => 'bi-building',
            'group' => 'Estructura',
            'description' => 'Sedes operativas del sistema.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['codigo', 'nombre', 'direccion'],
        ],
        'almacenes' => [
            'table' => 'almacenes',
            'label' => 'Almacenes',
            'icon' => 'bi-boxes',
            'group' => 'Estructura',
            'description' => 'Ubicaciones de inventario por sucursal.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['codigo', 'nombre', 'direccion'],
        ],
        'roles' => [
            'table' => 'roles',
            'label' => 'Roles',
            'icon' => 'bi-person-badge',
            'group' => 'Seguridad',
            'description' => 'Perfiles base de acceso.',
            'order_by' => 'id',
            'search_columns' => ['nombre', 'descripcion'],
        ],
        'impuestos' => [
            'table' => 'impuestos',
            'label' => 'Impuestos',
            'icon' => 'bi-percent',
            'group' => 'Fiscal',
            'description' => 'Catalogo de impuestos y tasas.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'tipo'],
        ],
        'igtf_reglas' => [
            'table' => 'igtf_reglas',
            'label' => 'Reglas IGTF',
            'icon' => 'bi-shield-check',
            'group' => 'Fiscal',
            'description' => 'Parametros vigentes para IGTF.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'descripcion', 'moneda'],
        ],
        'series_correlativos' => [
            'table' => 'series_correlativos',
            'label' => 'Series y Correlativos',
            'icon' => 'bi-123',
            'group' => 'Fiscal',
            'description' => 'Correlativos por sucursal y tipo de documento.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['terminal', 'tipo_documento', 'prefijo'],
        ],
        'metodos_pago' => [
            'table' => 'metodos_pago',
            'label' => 'Metodos de Pago',
            'icon' => 'bi-credit-card-2-front',
            'group' => 'Comercial',
            'description' => 'Canales de pago habilitados.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'tipo', 'moneda'],
        ],
        'cuentas_financieras' => [
            'table' => 'cuentas_financieras',
            'label' => 'Cuentas Financieras',
            'icon' => 'bi-bank',
            'group' => 'Tesoreria',
            'description' => 'Cuentas operativas y saldos por metodo de pago, banco, caja o billetera.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'institucion', 'titular', 'numero_cuenta', 'moneda'],
        ],
        'pos_equipos_comercial' => [
            'table' => 'pos_equipos',
            'label' => 'Equipos POS',
            'icon' => 'bi-pc-display',
            'group' => 'Comercial',
            'description' => 'Bandera de caja, apertura automatica y driver por equipo.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['codigo', 'nombre', 'nombre_visible'],
        ],
        'biopago_configuraciones' => [
            'table' => 'biopago_configuraciones',
            'label' => 'BioPago BDV',
            'icon' => 'bi-fingerprint',
            'group' => 'Comercial',
            'description' => 'Perfiles de integracion BioPago por alcance (global/sucursal/equipo).',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'ambito', 'proveedor', 'modo', 'afiliacion_codigo', 'terminal_codigo', 'merchant_codigo'],
        ],
        'producto_categorias' => [
            'table' => 'producto_categorias',
            'label' => 'Categorias de Productos',
            'icon' => 'bi-tags',
            'group' => 'Comercial',
            'description' => 'Clasificaciones base de productos.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'descripcion'],
        ],
        'listas_precios' => [
            'table' => 'listas_precios',
            'label' => 'Listas de Precios',
            'icon' => 'bi-cash-stack',
            'group' => 'Comercial',
            'description' => 'Listas de precios por moneda y segmento.',
            'order_by' => 'id',
            'active_column' => 'activo',
            'search_columns' => ['nombre', 'moneda', 'descripcion'],
        ],
        'tasas_cambio' => [
            'table' => 'tasas_cambio',
            'label' => 'Tasas de Cambio',
            'icon' => 'bi-currency-exchange',
            'group' => 'Fiscal',
            'description' => 'Tasas de conversion entre monedas.',
            'order_by' => 'id',
            'search_columns' => ['moneda_origen', 'moneda_destino', 'fuente'],
        ],
    ];

    public function index(Request $request): View
    {
        $catalog = [];
        /** @var array<string, array<int, array<string, mixed>>> $grouped */
        $grouped = [];

        foreach (self::TABLES as $key => $definition) {
            $tableName = (string) $definition['table'];
            $activeColumn = $definition['active_column'] ?? null;
            $tableExists = Schema::hasTable($tableName);
            $hasActiveColumn = $tableExists && is_string($activeColumn) && Schema::hasColumn($tableName, $activeColumn);

            $total = $tableExists ? DB::table($tableName)->count() : 0;
            $active = $hasActiveColumn ? DB::table($tableName)->where((string) $activeColumn, 1)->count() : null;

            $item = array_merge($definition, [
                'key' => $key,
                'total' => $total,
                'active' => $active,
            ]);

            $catalog[$key] = $item;
            $grouped[(string) $definition['group']][] = $item;
        }

        $requestedKey = trim((string) $request->query('table', ''));
        $defaultKey = array_key_exists($requestedKey, $catalog)
            ? $requestedKey
            : array_key_first($catalog);

        return view('configuracion.maestras', [
            'catalog' => $catalog,
            'groupedCatalog' => $grouped,
            'defaultKey' => $defaultKey,
        ]);
    }

    public function data(Request $request, string $key): JsonResponse
    {
        if (! array_key_exists($key, self::TABLES)) {
            abort(404);
        }

        $definition = self::TABLES[$key];
        $tableName = (string) $definition['table'];
        if (!Schema::hasTable($tableName)) {
            return response()->json([
                'table' => [
                    'key' => $key,
                    'label' => $definition['label'],
                    'group' => $definition['group'],
                    'description' => $definition['description'],
                ],
                'columns' => [],
                'rows' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 12,
                    'total' => 0,
                    'from' => null,
                    'to' => null,
                ],
                'filters' => [
                    'q' => trim((string) $request->query('q', '')),
                ],
            ]);
        }

        $columns = Schema::getColumnListing($tableName);

        $perPage = max(5, min(50, (int) $request->integer('per_page', 12)));
        $search = trim((string) $request->query('q', ''));
        $orderBy = (string) ($definition['order_by'] ?? 'id');
        $searchColumns = array_values(array_filter(
            $definition['search_columns'] ?? [],
            static fn ($column): bool => is_string($column) && in_array($column, $columns, true)
        ));

        $query = DB::table($tableName);

        if ($search !== '' && $searchColumns !== []) {
            $query->where(function ($builder) use ($searchColumns, $search): void {
                foreach ($searchColumns as $index => $column) {
                    if ($index === 0) {
                        $builder->where($column, 'like', "%{$search}%");
                        continue;
                    }

                    $builder->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        if (in_array($orderBy, $columns, true)) {
            $query->orderByDesc($orderBy);
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'table' => [
                'key' => $key,
                'label' => $definition['label'],
                'group' => $definition['group'],
                'description' => $definition['description'],
            ],
            'columns' => $columns,
            'rows' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'q' => $search,
            ],
        ]);
    }
}
