<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lector_remoto_sesiones')) {
            Schema::create('lector_remoto_sesiones', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('equipo_id');
                $table->unsignedBigInteger('creado_por_usuario_id')->nullable();
                $table->unsignedBigInteger('lector_usuario_id')->nullable();
                $table->string('estado', 24)->default('pendiente');
                $table->string('enlace_token_hash', 64)->unique();
                $table->string('enlace_codigo', 12)->index();
                $table->timestamp('enlace_expira_en')->nullable();
                $table->string('lector_token_hash', 64)->nullable();
                $table->string('lector_dispositivo', 190)->nullable();
                $table->unsignedTinyInteger('auto_apagado_minutos')->default(2);
                $table->timestamp('conectado_en')->nullable();
                $table->timestamp('ultimo_heartbeat_en')->nullable();
                $table->timestamp('desconectado_en')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['equipo_id', 'estado'], 'idx_lector_remoto_equipo_estado');
                $table->index(['enlace_expira_en'], 'idx_lector_remoto_enlace_expira');
                $table->index(['ultimo_heartbeat_en'], 'idx_lector_remoto_heartbeat');
            });
        }

        if (!Schema::hasTable('lector_remoto_eventos')) {
            Schema::create('lector_remoto_eventos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('sesion_id');
                $table->unsignedBigInteger('equipo_id');
                $table->unsignedBigInteger('lector_usuario_id')->nullable();
                $table->string('escaneo_uuid', 64);
                $table->string('codigo', 255);
                $table->string('simbologia', 40)->nullable();
                $table->timestamp('recibido_en')->nullable();
                $table->timestamp('entregado_en')->nullable();
                $table->timestamps();

                $table->unique(['sesion_id', 'escaneo_uuid'], 'uniq_lector_evento_uuid');
                $table->index(['equipo_id', 'id'], 'idx_lector_evento_equipo_id');
                $table->index(['sesion_id', 'id'], 'idx_lector_evento_sesion_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lector_remoto_eventos');
        Schema::dropIfExists('lector_remoto_sesiones');
    }
};

