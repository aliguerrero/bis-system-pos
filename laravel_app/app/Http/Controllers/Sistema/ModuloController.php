<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ModuloController extends Controller
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const MODULES = [
        'ventas-panel' => [
            'kicker' => 'Ventas',
            'titulo' => 'Panel de ventas',
            'descripcion' => 'Gestion comercial para pedidos, facturacion y detalle de venta por producto o servicio.',
            'icono' => 'bi-receipt-cutoff',
            'tabla_principal' => 'ventas',
            'tablas' => ['ventas', 'ventas_detalle', 'clientes', 'users', 'sucursales'],
            'relaciones' => [
                'ventas.cliente_id -> clientes.id',
                'ventas.usuario_id -> users.id',
                'ventas.sucursal_id -> sucursales.id',
                'ventas_detalle.venta_id -> ventas.id',
            ],
        ],
        'ventas-documentos' => [
            'kicker' => 'Ventas',
            'titulo' => 'Documentos fiscales',
            'descripcion' => 'Emision y control de documentos fiscales, series y estatus de comprobantes por venta.',
            'icono' => 'bi-file-earmark-text',
            'tabla_principal' => 'documentos_fiscales',
            'tablas' => ['documentos_fiscales', 'series_correlativos', 'ventas'],
            'relaciones' => [
                'documentos_fiscales.venta_id -> ventas.id',
                'documentos_fiscales.serie_correlativo_id -> series_correlativos.id',
            ],
        ],
        'ventas-pagos' => [
            'kicker' => 'Ventas',
            'titulo' => 'Cobros y pagos',
            'descripcion' => 'Registro de pagos por venta con soporte multimoneda, metodo de pago y tasa aplicada.',
            'icono' => 'bi-cash-stack',
            'tabla_principal' => 'pagos',
            'tablas' => ['pagos', 'ventas', 'metodos_pago', 'tasas_cambio', 'users'],
            'relaciones' => [
                'pagos.venta_id -> ventas.id',
                'pagos.metodo_pago_id -> metodos_pago.id',
                'pagos.tasa_id -> tasas_cambio.id',
            ],
        ],
        'ventas-notas' => [
            'kicker' => 'Ventas',
            'titulo' => 'Notas de credito y debito',
            'descripcion' => 'Ajustes fiscales y comerciales sin editar facturas emitidas, manteniendo trazabilidad completa.',
            'icono' => 'bi-journal-check',
            'tabla_principal' => 'notas_credito_debito',
            'tablas' => ['notas_credito_debito', 'documentos_fiscales', 'ventas'],
            'relaciones' => [
                'notas_credito_debito.documento_fiscal_id -> documentos_fiscales.id',
                'notas_credito_debito.original_documento_id -> documentos_fiscales.id',
            ],
        ],
        'ventas-igtf' => [
            'kicker' => 'Ventas',
            'titulo' => 'Movimientos IGTF',
            'descripcion' => 'Control de aplicacion IGTF por documento y venta usando reglas parametrizables.',
            'icono' => 'bi-percent',
            'tabla_principal' => 'igtf_movimientos',
            'tablas' => ['igtf_movimientos', 'igtf_reglas', 'ventas', 'documentos_fiscales'],
            'relaciones' => [
                'igtf_movimientos.regla_id -> igtf_reglas.id',
                'igtf_movimientos.venta_id -> ventas.id',
                'igtf_movimientos.documento_id -> documentos_fiscales.id',
            ],
        ],
        'proveedores-panel' => [
            'kicker' => 'Compras',
            'titulo' => 'Panel de proveedores',
            'descripcion' => 'Base de proveedores vinculada a productos para compras, costos referenciales y abastecimiento.',
            'icono' => 'bi-truck',
            'tabla_principal' => 'proveedores',
            'tablas' => ['proveedores', 'producto_proveedores', 'productos'],
            'relaciones' => [
                'producto_proveedores.proveedor_id -> proveedores.id',
                'producto_proveedores.producto_id -> productos.id',
            ],
        ],
        'servicios-panel' => [
            'kicker' => 'Comercial',
            'titulo' => 'Catalogo de servicios',
            'descripcion' => 'Servicios facturables asociados a impuestos para ventas mixtas (producto + servicio).',
            'icono' => 'bi-briefcase',
            'tabla_principal' => 'servicios',
            'tablas' => ['servicios', 'impuestos'],
            'relaciones' => [
                'servicios.impuesto_id -> impuestos.id',
            ],
        ],
        'seguridad-usuarios' => [
            'kicker' => 'Seguridad',
            'titulo' => 'Usuarios y acceso',
            'descripcion' => 'Gestion de usuarios por sucursal para controlar acceso y trazabilidad operativa.',
            'icono' => 'bi-person-gear',
            'tabla_principal' => 'users',
            'tablas' => ['users', 'user_roles', 'roles', 'sucursales'],
            'relaciones' => [
                'users.sucursal_id -> sucursales.id',
                'user_roles.user_id -> users.id',
                'user_roles.role_id -> roles.id',
            ],
        ],
        'seguridad-roles' => [
            'kicker' => 'Seguridad',
            'titulo' => 'Roles y permisos',
            'descripcion' => 'Definicion de perfiles funcionales y asignacion de privilegios por tipo de usuario.',
            'icono' => 'bi-shield-lock',
            'tabla_principal' => 'roles',
            'tablas' => ['roles', 'user_roles', 'users'],
            'relaciones' => [
                'user_roles.role_id -> roles.id',
                'user_roles.user_id -> users.id',
            ],
        ],
        'seguridad-auditoria' => [
            'kicker' => 'Seguridad',
            'titulo' => 'Auditoria del sistema',
            'descripcion' => 'Bitacora de eventos criticos para cumplir trazabilidad y controles internos.',
            'icono' => 'bi-journal-text',
            'tabla_principal' => 'audit_log',
            'tablas' => ['audit_log', 'users', 'roles', 'sucursales'],
            'relaciones' => [
                'audit_log.usuario_id -> users.id',
                'audit_log.rol_id -> roles.id',
                'audit_log.sucursal_id -> sucursales.id',
            ],
        ],
        'seguridad-throttle' => [
            'kicker' => 'Seguridad',
            'titulo' => 'Control de intentos de acceso',
            'descripcion' => 'Monitoreo de bloqueos y rate limit para proteger el login ante intentos fallidos.',
            'icono' => 'bi-shield-exclamation',
            'tabla_principal' => 'login_throttle',
            'tablas' => ['login_throttle', 'users'],
            'relaciones' => [
                'login_throttle.user_id -> users.id',
            ],
        ],
        'reportes-ventas' => [
            'kicker' => 'Reportes',
            'titulo' => 'Reportes comerciales',
            'descripcion' => 'Indicadores de ventas, ticket promedio, comportamiento por cliente y por sucursal.',
            'icono' => 'bi-graph-up-arrow',
            'tabla_principal' => 'ventas',
            'tablas' => ['ventas', 'ventas_detalle', 'clientes', 'sucursales'],
            'relaciones' => [
                'ventas_detalle.venta_id -> ventas.id',
                'ventas.cliente_id -> clientes.id',
            ],
        ],
        'reportes-inventario' => [
            'kicker' => 'Reportes',
            'titulo' => 'Reportes de inventario',
            'descripcion' => 'Rotacion, costo promedio, valor de inventario y movimientos por almacen.',
            'icono' => 'bi-boxes',
            'tabla_principal' => 'stock',
            'tablas' => ['stock', 'inventario_movimientos', 'transferencias', 'almacenes', 'productos'],
            'relaciones' => [
                'stock.producto_id -> productos.id',
                'stock.almacen_id -> almacenes.id',
                'inventario_movimientos.producto_id -> productos.id',
            ],
        ],
        'reportes-finanzas' => [
            'kicker' => 'Reportes',
            'titulo' => 'Reportes financieros',
            'descripcion' => 'Consolidado de cobros, metodos de pago, tasas y tributos asociados a operaciones.',
            'icono' => 'bi-currency-exchange',
            'tabla_principal' => 'pagos',
            'tablas' => ['pagos', 'metodos_pago', 'tasas_cambio', 'igtf_movimientos'],
            'relaciones' => [
                'pagos.metodo_pago_id -> metodos_pago.id',
                'pagos.tasa_id -> tasas_cambio.id',
                'igtf_movimientos.venta_id -> pagos.venta_id',
            ],
        ],
    ];

    public function index(string $modulo): View
    {
        abort_unless(isset(self::MODULES[$modulo]), 404);

        $meta = self::MODULES[$modulo];

        return view('modulos.panel', [
            'meta' => $meta,
            'stats' => $this->collectStats($meta['tablas']),
        ]);
    }

    /**
     * @param  array<int, string>  $tables
     * @return array<int, array<string, mixed>>
     */
    private function collectStats(array $tables): array
    {
        $result = [];
        foreach ($tables as $table) {
            if (! is_string($table) || $table === '') {
                continue;
            }

            $exists = Schema::hasTable($table);
            $count = null;
            if ($exists) {
                $count = (int) DB::table($table)->count();
            }

            $result[] = [
                'table' => $table,
                'exists' => $exists,
                'count' => $count,
            ];
        }

        return $result;
    }
}
