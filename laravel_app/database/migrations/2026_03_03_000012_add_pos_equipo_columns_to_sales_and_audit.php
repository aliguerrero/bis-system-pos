<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ventas') && !Schema::hasColumn('ventas', 'equipo_id')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->unsignedBigInteger('equipo_id')->nullable()->after('usuario_id');
                $table->index(['equipo_id'], 'idx_ventas_equipo_id');
            });
        }

        if (Schema::hasTable('stock_reservas') && !Schema::hasColumn('stock_reservas', 'equipo_id')) {
            Schema::table('stock_reservas', function (Blueprint $table): void {
                $table->unsignedBigInteger('equipo_id')->nullable()->after('usuario_id');
                $table->index(['equipo_id'], 'idx_stock_reservas_equipo_id');
            });
        }

        if (Schema::hasTable('venta_bloqueos') && !Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
            Schema::table('venta_bloqueos', function (Blueprint $table): void {
                $table->unsignedBigInteger('equipo_id')->nullable()->after('usuario_id');
                $table->index(['equipo_id'], 'idx_venta_bloqueos_equipo_id');
            });
        }

        if (Schema::hasTable('audit_log') && !Schema::hasColumn('audit_log', 'equipo_id')) {
            Schema::table('audit_log', function (Blueprint $table): void {
                $table->unsignedBigInteger('equipo_id')->nullable()->after('usuario_id');
                $table->index(['equipo_id'], 'idx_audit_log_equipo_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_log') && Schema::hasColumn('audit_log', 'equipo_id')) {
            Schema::table('audit_log', function (Blueprint $table): void {
                $table->dropColumn('equipo_id');
            });
        }

        if (Schema::hasTable('venta_bloqueos') && Schema::hasColumn('venta_bloqueos', 'equipo_id')) {
            Schema::table('venta_bloqueos', function (Blueprint $table): void {
                $table->dropColumn('equipo_id');
            });
        }

        if (Schema::hasTable('stock_reservas') && Schema::hasColumn('stock_reservas', 'equipo_id')) {
            Schema::table('stock_reservas', function (Blueprint $table): void {
                $table->dropColumn('equipo_id');
            });
        }

        if (Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'equipo_id')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->dropColumn('equipo_id');
            });
        }
    }
};

