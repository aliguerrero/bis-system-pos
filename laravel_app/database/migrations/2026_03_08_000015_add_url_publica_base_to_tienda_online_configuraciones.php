<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tienda_online_configuraciones')) {
            return;
        }

        Schema::table('tienda_online_configuraciones', function (Blueprint $table): void {
            if (!Schema::hasColumn('tienda_online_configuraciones', 'url_publica_base')) {
                $table->string('url_publica_base', 255)->nullable()->after('mensaje_caja');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tienda_online_configuraciones')) {
            return;
        }

        Schema::table('tienda_online_configuraciones', function (Blueprint $table): void {
            if (Schema::hasColumn('tienda_online_configuraciones', 'url_publica_base')) {
                $table->dropColumn('url_publica_base');
            }
        });
    }
};

