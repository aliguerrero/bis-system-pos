<?php

use App\Support\PosSaleInventoryMovementService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('inventory:repair-pos-sale-movements {saleId?}', function ($saleId = null) {
    $service = app(PosSaleInventoryMovementService::class);
    $stats = $service->repairEmittedPosSaleMovements(
        $saleId !== null ? (int) $saleId : null,
        function (string $message): void {
            $this->line($message);
        }
    );

    $this->newLine();
    $this->info('Reparacion POS completada.');
    $this->table(
        ['Metric', 'Value'],
        [
            ['Ventas revisadas', (string) $stats['sales_scanned']],
            ['Ventas con movimientos insertados', (string) $stats['sales_inserted']],
            ['Ventas con movimientos actualizados', (string) $stats['sales_updated']],
            ['Movimientos insertados', (string) $stats['movements_inserted']],
            ['Movimientos actualizados', (string) $stats['movements_updated']],
            ['Ventas omitidas', (string) $stats['sales_skipped']],
        ]
    );
})->purpose('Reconstruye y corrige movimientos de salida del POS en inventario.');
