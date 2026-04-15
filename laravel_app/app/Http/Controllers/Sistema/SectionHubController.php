<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SectionHubController extends Controller
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const SECTIONS = [
        'clientes' => [
            'kicker' => 'Clientes',
            'title' => 'Centro de clientes',
            'description' => 'Gestiona todas las vistas de clientes desde un solo panel con pestanas persistentes.',
            'route' => 'clientes.hub.index',
            'default_tab' => 'panel-clientes',
            'tabs' => [
                'panel-clientes' => [
                    'label' => 'Panel clientes',
                    'icon' => 'bi-person-vcard',
                    'route' => 'clientes.maestro.index',
                ],
                'ventas-cliente' => [
                    'label' => 'Ventas por cliente',
                    'icon' => 'bi-receipt-cutoff',
                    'route' => 'clientes.ventas.index',
                ],
                'pagos' => [
                    'label' => 'Pagos',
                    'icon' => 'bi-cash-stack',
                    'route' => 'clientes.pagos.index',
                ],
                'documentos' => [
                    'label' => 'Documentos por cliente',
                    'icon' => 'bi-file-earmark-text',
                    'route' => 'clientes.documentos.index',
                ],
                'notas' => [
                    'label' => 'Notas por cliente',
                    'icon' => 'bi-journal-check',
                    'route' => 'clientes.notas.index',
                ],
            ],
        ],
        'seguridad' => [
            'kicker' => 'Seguridad',
            'title' => 'Centro de seguridad',
            'description' => 'Agrupa usuarios, roles, auditoria y monitoreo en pestanas sin recargar la vista principal.',
            'route' => 'seguridad.hub.index',
            'default_tab' => 'usuarios',
            'tabs' => [
                'usuarios' => [
                    'label' => 'Usuarios',
                    'icon' => 'bi-person-gear',
                    'route' => 'seguridad.usuarios.index',
                ],
                'roles' => [
                    'label' => 'Roles',
                    'icon' => 'bi-person-badge',
                    'route' => 'seguridad.roles.index',
                ],
                'auditoria' => [
                    'label' => 'Auditoria',
                    'icon' => 'bi-journal-text',
                    'route' => 'seguridad.auditoria.index',
                ],
                'monitoreo-equipos' => [
                    'label' => 'Monitoreo equipos',
                    'icon' => 'bi-display',
                    'route' => 'inventario.equipos-monitor.index',
                ],
                'intentos-acceso' => [
                    'label' => 'Intentos de acceso',
                    'icon' => 'bi-shield-exclamation',
                    'route' => 'seguridad.throttle.index',
                ],
            ],
        ],
        'reportes' => [
            'kicker' => 'Reportes',
            'title' => 'Centro de reportes',
            'description' => 'Consulta reportes comerciales, de inventario y finanzas con navegacion por pestanas.',
            'route' => 'reportes.hub.index',
            'default_tab' => 'ventas',
            'tabs' => [
                'ventas' => [
                    'label' => 'Reporte ventas',
                    'icon' => 'bi-graph-up-arrow',
                    'route' => 'reportes.ventas.index',
                ],
                'inventario' => [
                    'label' => 'Reporte inventario',
                    'icon' => 'bi-boxes',
                    'route' => 'reportes.inventario.index',
                ],
                'finanzas' => [
                    'label' => 'Reporte finanzas',
                    'icon' => 'bi-currency-exchange',
                    'route' => 'reportes.finanzas.index',
                ],
            ],
        ],
        'tienda' => [
            'kicker' => 'Tienda',
            'title' => 'Centro de tienda',
            'description' => 'Administra tienda online, operaciones y delivery desde una vista unificada con pestanas.',
            'route' => 'tienda.hub.index',
            'default_tab' => 'tienda-online',
            'tabs' => [
                'tienda-online' => [
                    'label' => 'Tienda online',
                    'icon' => 'bi-shop',
                    'route' => 'config.tienda-online.index',
                    'route_params' => ['tab' => 'tienda'],
                ],
                'plantilla-qr' => [
                    'label' => 'Plantilla QR',
                    'icon' => 'bi-qr-code',
                    'route' => 'config.tienda-online.index',
                    'route_params' => ['tab' => 'qr'],
                ],
                'checkout-delivery' => [
                    'label' => 'Checkout y delivery',
                    'icon' => 'bi-truck',
                    'route' => 'config.tienda-online.operations.index',
                ],
                'panel-delivery' => [
                    'label' => 'Panel delivery',
                    'icon' => 'bi-sign-turn-right',
                    'route' => 'tienda.delivery.index',
                ],
            ],
        ],
        'configuracion' => [
            'kicker' => 'Configuracion',
            'title' => 'Centro de configuracion',
            'description' => 'Reune configuraciones operativas en pestanas para trabajar sin recargas completas.',
            'route' => 'config.hub.index',
            'default_tab' => 'tablas-maestras',
            'tabs' => [
                'tablas-maestras' => [
                    'label' => 'Tablas maestras',
                    'icon' => 'bi-table',
                    'route' => 'config.maestras.index',
                ],
                'tickets-termicos' => [
                    'label' => 'Tickets termicos',
                    'icon' => 'bi-printer',
                    'route' => 'config.tickets.index',
                ],
                'tickets-cierre-caja' => [
                    'label' => 'Tickets cierre caja',
                    'icon' => 'bi-safe2',
                    'route' => 'config.cash-close-tickets.index',
                ],
                'impresoras-equipos' => [
                    'label' => 'Impresoras equipos',
                    'icon' => 'bi-usb-plug',
                    'route' => 'config.printers.index',
                ],
            ],
        ],
    ];

    public function clientes(Request $request): View
    {
        return $this->renderSection($request, 'clientes');
    }

    public function seguridad(Request $request): View
    {
        return $this->renderSection($request, 'seguridad');
    }

    public function reportes(Request $request): View
    {
        return $this->renderSection($request, 'reportes');
    }

    public function tienda(Request $request): View
    {
        return $this->renderSection($request, 'tienda');
    }

    public function configuracion(Request $request): View
    {
        return $this->renderSection($request, 'configuracion');
    }

    private function renderSection(Request $request, string $sectionKey): View
    {
        abort_unless(isset(self::SECTIONS[$sectionKey]), 404);

        /** @var array<string, mixed> $section */
        $section = self::SECTIONS[$sectionKey];
        $defaultTab = isset($section['default_tab']) ? (string) $section['default_tab'] : '';
        $tabs = isset($section['tabs']) && is_array($section['tabs']) ? $section['tabs'] : [];

        $requestedTab = Str::lower(trim((string) $request->query('tab', $defaultTab)));
        if (!array_key_exists($requestedTab, $tabs)) {
            $requestedTab = $defaultTab;
        }

        return view('hubs.index', [
            'sectionKey' => $sectionKey,
            'section' => $section,
            'tabs' => $tabs,
            'activeTab' => $requestedTab,
        ]);
    }
}

