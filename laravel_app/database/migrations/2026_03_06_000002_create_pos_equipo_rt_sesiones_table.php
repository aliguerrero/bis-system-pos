<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_equipo_rt_sesiones')) {
            return;
        }

        Schema::create('pos_equipo_rt_sesiones', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('equipo_id');
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('modo', 16)->default('view');
            $table->string('estado', 24)->default('pendiente');
            $table->boolean('permite_interaccion')->default(false);
            $table->string('canal', 120)->nullable();
            $table->timestamp('iniciada_en')->nullable();
            $table->timestamp('finalizada_en')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['equipo_id', 'estado'], 'idx_pos_rt_equipo_estado');
            $table->index(['owner_user_id', 'estado'], 'idx_pos_rt_owner_estado');
            $table->index(['modo', 'estado'], 'idx_pos_rt_modo_estado');
            $table->index(['canal'], 'idx_pos_rt_canal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_equipo_rt_sesiones');
    }
};

