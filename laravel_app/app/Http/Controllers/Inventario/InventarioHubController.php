<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InventarioHubController extends Controller
{
    /**
     * @var array<string, array<string, string>>
     */
    private const TABS = [
        'productos' => [
            'label' => 'Productos',
            'icon' => 'bi-upc-scan',
            'view' => 'productos.index',
        ],
        'proveedores' => [
            'label' => 'Proveedores',
            'icon' => 'bi-truck',
            'view' => 'inventario.proveedores.index',
        ],
        'lector-remoto' => [
            'label' => 'Lector movil remoto',
            'icon' => 'bi-phone',
            'view' => 'inventario.lector-remoto.index',
        ],
        'componentes' => [
            'label' => 'Componentes',
            'icon' => 'bi-diagram-3',
            'view' => 'inventario.componentes.index',
        ],
        'stock' => [
            'label' => 'Stock por almacen',
            'icon' => 'bi-boxes',
            'view' => 'inventario.stock.index',
        ],
        'movimientos' => [
            'label' => 'Movimientos',
            'icon' => 'bi-arrow-left-right',
            'view' => 'inventario.movimientos.index',
        ],
        'transferencias' => [
            'label' => 'Transferencias',
            'icon' => 'bi-truck-flatbed',
            'view' => 'inventario.transferencias.index',
        ],
        'etiquetas-designer' => [
            'label' => 'Etiquetas: Disenador',
            'icon' => 'bi-grid-1x2',
            'partial' => 'inventario.hub.tabs.etiquetas-designer',
        ],
    ];

    public function index(Request $request): View
    {
        $requestedTab = Str::lower(trim((string) $request->query('tab', 'productos')));
        if (!array_key_exists($requestedTab, self::TABS)) {
            $requestedTab = 'productos';
        }

        return view('inventario.hub.index', [
            'tabs' => self::TABS,
            'activeTab' => $requestedTab,
        ]);
    }

    /**
     * @param  array<string, string>  $tab
     */
    public function tabContent(Request $request, string $tabCode): View
    {
        $tabKey = Str::lower(trim($tabCode));
        if (!array_key_exists($tabKey, self::TABS)) {
            abort(404);
        }

        return view('inventario.hub.frame', [
            'tabCode' => $tabKey,
            'tabContent' => $this->renderTabContent($tabKey, self::TABS[$tabKey], $request),
        ]);
    }

    /**
     * @param  array<string, string>  $tab
     */
    private function renderTabContent(string $tabCode, array $tab, Request $request): string
    {
        if (isset($tab['view']) && $tab['view'] !== '') {
            $view = view($tab['view'], [
                'hub_mode' => true,
                'hub_tab' => $tabCode,
            ]);
            $sections = $view->renderSections();
            if (isset($sections['content']) && trim((string) $sections['content']) !== '') {
                return (string) $sections['content'];
            }

            return $view->render();
        }

        if (isset($tab['partial']) && $tab['partial'] !== '') {
            return view($tab['partial'], [
                'labelsConfigUrl' => route('inventario.etiquetas.config.get'),
                'labelsConfigSaveUrl' => route('inventario.etiquetas.config.save'),
                'labelsPreviewUrl' => route('inventario.etiquetas.preview'),
                'labelsProductsUrl' => route('inventario.etiquetas.products'),
                'labelsPrintUrl' => route('inventario.etiquetas.print'),
                'labelsPdfUrl' => route('inventario.etiquetas.pdf'),
                'selectedTab' => trim((string) $request->query('tab', '')),
            ])->render();
        }

        return '<div class="alert alert-warning mb-0">No se encontro contenido para esta pestana.</div>';
    }
}
