<?php

namespace App\Http\Controllers\Clientes;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ClienteModuloController extends Controller
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const MODULES = [
        'maestro' => [
            'kicker' => 'Clientes',
            'titulo' => 'Panel de clientes',
            'descripcion' => 'Base de datos de clientes y trazabilidad comercial para facturacion, cobros y documentos fiscales.',
            'icono' => 'bi-people',
            'tabla_principal' => 'clientes',
            'tablas' => ['clientes', 'ventas', 'pagos', 'documentos_fiscales', 'notas_credito_debito'],
            'relaciones' => [
                'clientes.id -> ventas.cliente_id',
                'ventas.id -> pagos.venta_id',
                'ventas.id -> documentos_fiscales.venta_id',
                'documentos_fiscales.id -> notas_credito_debito.documento_fiscal_id',
            ],
        ],
        'ventas' => [
            'kicker' => 'Clientes',
            'titulo' => 'Ventas por cliente',
            'descripcion' => 'Seguimiento de ventas asociadas a clientes para historial, estatus y analitica comercial.',
            'icono' => 'bi-receipt-cutoff',
            'tabla_principal' => 'ventas',
            'tablas' => ['ventas', 'clientes'],
            'relaciones' => [
                'ventas.cliente_id -> clientes.id',
            ],
        ],
        'pagos' => [
            'kicker' => 'Clientes',
            'titulo' => 'Pagos de clientes',
            'descripcion' => 'Control de pagos y conciliacion de documentos comerciales por cliente.',
            'icono' => 'bi-cash-stack',
            'tabla_principal' => 'pagos',
            'tablas' => ['pagos', 'ventas', 'clientes'],
            'relaciones' => [
                'pagos.venta_id -> ventas.id',
                'ventas.cliente_id -> clientes.id',
            ],
        ],
        'documentos' => [
            'kicker' => 'Clientes',
            'titulo' => 'Documentos fiscales',
            'descripcion' => 'Facturas y soportes fiscales emitidos a clientes con trazabilidad de estado y hash.',
            'icono' => 'bi-file-earmark-text',
            'tabla_principal' => 'documentos_fiscales',
            'tablas' => ['documentos_fiscales', 'ventas', 'clientes'],
            'relaciones' => [
                'documentos_fiscales.venta_id -> ventas.id',
                'ventas.cliente_id -> clientes.id',
            ],
        ],
        'notas' => [
            'kicker' => 'Clientes',
            'titulo' => 'Notas de credito/debito',
            'descripcion' => 'Ajustes sobre documentos fiscales y su impacto en la relacion comercial del cliente.',
            'icono' => 'bi-journal-check',
            'tabla_principal' => 'notas_credito_debito',
            'tablas' => ['notas_credito_debito', 'documentos_fiscales', 'ventas', 'clientes'],
            'relaciones' => [
                'notas_credito_debito.documento_fiscal_id -> documentos_fiscales.id',
                'documentos_fiscales.venta_id -> ventas.id',
                'ventas.cliente_id -> clientes.id',
            ],
        ],
    ];

    public function index(string $modulo): View
    {
        abort_unless(isset(self::MODULES[$modulo]), 404);

        $meta = self::MODULES[$modulo];
        $stats = $this->collectStats($meta['tablas']);

        return view('clientes.modulo', [
            'modulo' => $modulo,
            'meta' => $meta,
            'stats' => $stats,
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

