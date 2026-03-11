<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return;
        }

        Schema::table('empresa_configuraciones', function (Blueprint $table): void {
            if (!Schema::hasColumn('empresa_configuraciones', 'instagram_url')) {
                $table->string('instagram_url', 220)->nullable()->after('sitio_web');
            }
            if (!Schema::hasColumn('empresa_configuraciones', 'facebook_url')) {
                $table->string('facebook_url', 220)->nullable()->after('instagram_url');
            }
            if (!Schema::hasColumn('empresa_configuraciones', 'tiktok_url')) {
                $table->string('tiktok_url', 220)->nullable()->after('facebook_url');
            }
            if (!Schema::hasColumn('empresa_configuraciones', 'whatsapp_url')) {
                $table->string('whatsapp_url', 220)->nullable()->after('tiktok_url');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('empresa_configuraciones')) {
            return;
        }

        Schema::table('empresa_configuraciones', function (Blueprint $table): void {
            if (Schema::hasColumn('empresa_configuraciones', 'whatsapp_url')) {
                $table->dropColumn('whatsapp_url');
            }
            if (Schema::hasColumn('empresa_configuraciones', 'tiktok_url')) {
                $table->dropColumn('tiktok_url');
            }
            if (Schema::hasColumn('empresa_configuraciones', 'facebook_url')) {
                $table->dropColumn('facebook_url');
            }
            if (Schema::hasColumn('empresa_configuraciones', 'instagram_url')) {
                $table->dropColumn('instagram_url');
            }
        });
    }
};

