<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('venta_bloqueos')) {
            return;
        }

        Schema::create('venta_bloqueos', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('venta_id');
            $table->string('scope_token', 64);
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('dispositivo', 120)->nullable();
            $table->timestamp('acquired_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique('venta_id', 'uq_venta_bloqueos_venta');
            $table->index(['scope_token'], 'idx_venta_bloqueos_scope');
            $table->index(['expires_at'], 'idx_venta_bloqueos_expires');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venta_bloqueos');
    }
};

