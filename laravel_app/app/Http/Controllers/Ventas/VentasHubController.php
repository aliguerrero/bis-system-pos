<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VentasHubController extends Controller
{
    /**
     * @var array<string, array<string, string>>
     */
    private const TABS = [
        'administracion-pos' => [
            'label' => 'Administracion POS',
            'icon' => 'bi-kanban',
            'route' => 'ventas.admin.index',
        ],
        'cobros-pagos' => [
            'label' => 'Cobros y pagos',
            'icon' => 'bi-cash-stack',
            'route' => 'ventas.pagos.index',
        ],
        'historial-cierre-z' => [
            'label' => 'Historial cierre Z',
            'icon' => 'bi-safe2',
            'route' => 'ventas.cierre-z.index',
        ],
        'notas-cd' => [
            'label' => 'Notas C/D',
            'icon' => 'bi-journal-check',
            'route' => 'ventas.notas.index',
        ],
        'movimientos-igtf' => [
            'label' => 'Movimientos IGTF',
            'icon' => 'bi-percent',
            'route' => 'ventas.igtf.index',
        ],
    ];

    public function index(Request $request): View
    {
        $defaultTab = 'administracion-pos';
        $requestedTab = Str::lower(trim((string) $request->query('tab', $defaultTab)));
        if (!array_key_exists($requestedTab, self::TABS)) {
            $requestedTab = $defaultTab;
        }

        return view('ventas.hub.index', [
            'tabs' => self::TABS,
            'activeTab' => $requestedTab,
        ]);
    }
}
