<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ventas')) {
            return;
        }

        if (!Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->decimal('tasa_valor_aplicada', 18, 6)->nullable()->after('tasa_id');
            });
        }

        if (!Schema::hasTable('tasas_cambio')) {
            return;
        }

        DB::table('ventas')
            ->whereNotNull('tasa_id')
            ->where(function ($query): void {
                $query
                    ->whereNull('tasa_valor_aplicada')
                    ->orWhere('tasa_valor_aplicada', '<=', 0);
            })
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $rate = DB::table('tasas_cambio')
                        ->where('id', '=', (int) $row->tasa_id)
                        ->first(['moneda_origen', 'moneda_destino', 'valor']);
                    if ($rate === null) {
                        continue;
                    }

                    $origin = strtoupper(trim((string) ($rate->moneda_origen ?? '')));
                    $target = strtoupper(trim((string) ($rate->moneda_destino ?? '')));
                    $value = round((float) ($rate->valor ?? 0), 6);
                    if ($value <= 0) {
                        continue;
                    }

                    $usdToVes = null;
                    if ($origin === 'USD' && $target === 'VES') {
                        $usdToVes = $value;
                    } elseif ($origin === 'VES' && $target === 'USD') {
                        $usdToVes = round(1 / $value, 6);
                    }

                    if ($usdToVes === null || $usdToVes <= 0) {
                        continue;
                    }

                    DB::table('ventas')
                        ->where('id', '=', (int) $row->id)
                        ->update([
                            'tasa_valor_aplicada' => number_format($usdToVes, 6, '.', ''),
                        ]);
                }
            });
    }

    public function down(): void
    {
        if (!Schema::hasTable('ventas') || !Schema::hasColumn('ventas', 'tasa_valor_aplicada')) {
            return;
        }

        Schema::table('ventas', function (Blueprint $table): void {
            $table->dropColumn('tasa_valor_aplicada');
        });
    }
};
