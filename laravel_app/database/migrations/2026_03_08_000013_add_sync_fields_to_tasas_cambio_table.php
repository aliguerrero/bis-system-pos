<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tasas_cambio')) {
            return;
        }

        Schema::table('tasas_cambio', function (Blueprint $table): void {
            if (!Schema::hasColumn('tasas_cambio', 'actualizada_en')) {
                $table->timestamp('actualizada_en')->nullable()->after('created_at');
            }
            if (!Schema::hasColumn('tasas_cambio', 'proveedor_auto')) {
                $table->string('proveedor_auto', 40)->nullable()->after('fuente');
            }
            if (!Schema::hasColumn('tasas_cambio', 'proveedor_config_json')) {
                $table->longText('proveedor_config_json')->nullable()->after('proveedor_auto');
            }
            if (!Schema::hasColumn('tasas_cambio', 'vigencia_horas')) {
                $table->unsignedSmallInteger('vigencia_horas')->nullable()->after('fecha');
            }
        });

        $hasActualizada = Schema::hasColumn('tasas_cambio', 'actualizada_en');
        $hasProveedor = Schema::hasColumn('tasas_cambio', 'proveedor_auto');
        $hasVigencia = Schema::hasColumn('tasas_cambio', 'vigencia_horas');

        if (!$hasActualizada && !$hasProveedor && !$hasVigencia) {
            return;
        }

        $rows = DB::table('tasas_cambio')
            ->select([
                'id',
                'fuente',
                'created_at',
                ...($hasActualizada ? ['actualizada_en'] : []),
                ...($hasProveedor ? ['proveedor_auto'] : []),
                ...($hasVigencia ? ['vigencia_horas'] : []),
            ])
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $update = [];
            if ($hasActualizada) {
                $actualizada = isset($row->actualizada_en) ? $row->actualizada_en : null;
                if ($actualizada === null) {
                    $createdAt = isset($row->created_at) ? $row->created_at : null;
                    $update['actualizada_en'] = $createdAt !== null
                        ? Carbon::parse((string) $createdAt)
                        : Carbon::now();
                }
            }
            if ($hasProveedor) {
                $proveedor = isset($row->proveedor_auto) ? trim((string) $row->proveedor_auto) : '';
                if ($proveedor === '') {
                    $update['proveedor_auto'] = $this->inferProviderFromSource((string) ($row->fuente ?? ''));
                }
            }
            if ($hasVigencia) {
                $vigencia = isset($row->vigencia_horas) ? (int) $row->vigencia_horas : 0;
                if ($vigencia <= 0) {
                    $update['vigencia_horas'] = 24;
                }
            }

            if ($update !== []) {
                DB::table('tasas_cambio')->where('id', '=', (int) $row->id)->update($update);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tasas_cambio')) {
            return;
        }

        Schema::table('tasas_cambio', function (Blueprint $table): void {
            if (Schema::hasColumn('tasas_cambio', 'proveedor_config_json')) {
                $table->dropColumn('proveedor_config_json');
            }
            if (Schema::hasColumn('tasas_cambio', 'proveedor_auto')) {
                $table->dropColumn('proveedor_auto');
            }
            if (Schema::hasColumn('tasas_cambio', 'vigencia_horas')) {
                $table->dropColumn('vigencia_horas');
            }
            if (Schema::hasColumn('tasas_cambio', 'actualizada_en')) {
                $table->dropColumn('actualizada_en');
            }
        });
    }

    private function inferProviderFromSource(string $source): string
    {
        $normalized = strtolower(trim($source));
        if ($normalized === '') {
            return 'manual';
        }
        if (str_contains($normalized, 'binance')) {
            return 'binance';
        }
        if (str_contains($normalized, 'bcv')) {
            return 'bcv';
        }
        if (str_contains($normalized, 'http') || str_contains($normalized, 'api')) {
            return 'http_json';
        }

        return 'manual';
    }
};
