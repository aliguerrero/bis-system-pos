<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_equipos')) {
            return;
        }

        Schema::create('pos_equipos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('codigo', 32)->unique();
            $table->string('nombre', 120);
            $table->string('token_hash', 64)->unique();
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('dispositivo', 120)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamp('ultimo_acceso_at')->nullable();
            $table->timestamps();

            $table->index(['activo'], 'idx_pos_equipos_activo');
            $table->index(['sucursal_id'], 'idx_pos_equipos_sucursal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_equipos');
    }
};

