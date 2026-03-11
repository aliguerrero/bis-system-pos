<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class InventarioModuloController extends Controller
{
    /**
     * @var array<string, array<string, string>>
     */
    private const MODULES = [
        'componentes' => [
            'titulo' => 'Componentes de productos',
            'descripcion' => 'Define la estructura BOM para productos compuestos y reglas de consumo de materiales.',
            'icono' => 'bi-diagram-3',
        ],
        'stock' => [
            'titulo' => 'Stock por almacen',
            'descripcion' => 'Visualiza existencias por almacen, niveles minimos y estado operativo del inventario.',
            'icono' => 'bi-boxes',
        ],
        'movimientos' => [
            'titulo' => 'Movimientos de inventario',
            'descripcion' => 'Controla entradas, salidas y ajustes para mantener trazabilidad completa del inventario.',
            'icono' => 'bi-arrow-left-right',
        ],
        'transferencias' => [
            'titulo' => 'Transferencias internas',
            'descripcion' => 'Administra traslados entre almacenes con seguimiento de estados y validacion de stock.',
            'icono' => 'bi-truck',
        ],
    ];

    public function index(string $modulo): View
    {
        abort_unless(isset(self::MODULES[$modulo]), 404);

        return view('inventario.modulo', [
            'modulo' => $modulo,
            'meta' => self::MODULES[$modulo],
        ]);
    }
}
