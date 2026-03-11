<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            if (!Schema::hasColumn('pos_equipos', 'nombre_visible')) {
                $table->string('nombre_visible', 120)->nullable()->after('nombre');
            }
            if (!Schema::hasColumn('pos_equipos', 'tipo_registro')) {
                $table->string('tipo_registro', 16)->default('permanente')->after('token_hash');
            }
            if (!Schema::hasColumn('pos_equipos', 'owner_user_id')) {
                $table->unsignedBigInteger('owner_user_id')->nullable()->after('created_by');
            }
            if (!Schema::hasColumn('pos_equipos', 'session_scope_id')) {
                $table->string('session_scope_id', 128)->nullable()->after('owner_user_id');
            }
            if (!Schema::hasColumn('pos_equipos', 'device_fingerprint')) {
                $table->string('device_fingerprint', 64)->nullable()->after('token_hash');
            }
            if (!Schema::hasColumn('pos_equipos', 'plataforma')) {
                $table->string('plataforma', 60)->nullable()->after('dispositivo');
            }
            if (!Schema::hasColumn('pos_equipos', 'navegador')) {
                $table->string('navegador', 80)->nullable()->after('plataforma');
            }
            if (!Schema::hasColumn('pos_equipos', 'host_hint')) {
                $table->string('host_hint', 120)->nullable()->after('navegador');
            }
            if (!Schema::hasColumn('pos_equipos', 'ip_ultima')) {
                $table->string('ip_ultima', 45)->nullable()->after('host_hint');
            }
            if (!Schema::hasColumn('pos_equipos', 'estado')) {
                $table->string('estado', 24)->default('activo')->after('activo');
            }
            if (!Schema::hasColumn('pos_equipos', 'registrado_en')) {
                $table->timestamp('registrado_en')->nullable()->after('estado');
            }
            if (!Schema::hasColumn('pos_equipos', 'ultimo_heartbeat_at')) {
                $table->timestamp('ultimo_heartbeat_at')->nullable()->after('ultimo_acceso_at');
            }
            if (!Schema::hasColumn('pos_equipos', 'eliminado_en')) {
                $table->timestamp('eliminado_en')->nullable()->after('ultimo_heartbeat_at');
            }
            if (!Schema::hasColumn('pos_equipos', 'meta_json')) {
                $table->json('meta_json')->nullable()->after('eliminado_en');
            }
        });

        Schema::table('pos_equipos', function (Blueprint $table): void {
            $table->index(['tipo_registro', 'estado'], 'idx_pos_equipos_tipo_estado');
            $table->index(['owner_user_id', 'estado'], 'idx_pos_equipos_owner_estado');
            $table->index(['session_scope_id'], 'idx_pos_equipos_session_scope');
            $table->index(['device_fingerprint'], 'idx_pos_equipos_device_fingerprint');
            $table->index(['ultimo_heartbeat_at'], 'idx_pos_equipos_heartbeat');
            $table->index(['eliminado_en'], 'idx_pos_equipos_eliminado');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::table('pos_equipos', function (Blueprint $table): void {
            $table->dropIndex('idx_pos_equipos_tipo_estado');
            $table->dropIndex('idx_pos_equipos_owner_estado');
            $table->dropIndex('idx_pos_equipos_session_scope');
            $table->dropIndex('idx_pos_equipos_device_fingerprint');
            $table->dropIndex('idx_pos_equipos_heartbeat');
            $table->dropIndex('idx_pos_equipos_eliminado');
        });

        $dropColumns = [];
        foreach ([
            'nombre_visible',
            'tipo_registro',
            'owner_user_id',
            'session_scope_id',
            'device_fingerprint',
            'plataforma',
            'navegador',
            'host_hint',
            'ip_ultima',
            'estado',
            'registrado_en',
            'ultimo_heartbeat_at',
            'eliminado_en',
            'meta_json',
        ] as $column) {
            if (Schema::hasColumn('pos_equipos', $column)) {
                $dropColumns[] = $column;
            }
        }

        if ($dropColumns !== []) {
            Schema::table('pos_equipos', function (Blueprint $table) use ($dropColumns): void {
                $table->dropColumn($dropColumns);
            });
        }
    }
};

