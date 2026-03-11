<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('producto_proveedores')) {
            return;
        }

        Schema::create('producto_proveedores', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->string('codigo_proveedor', 80)->nullable();
            $table->decimal('costo_referencia', 18, 6)->default(0);
            $table->string('moneda', 10)->default('USD');
            $table->unsignedInteger('plazo_entrega_dias')->nullable();
            $table->boolean('es_principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['producto_id', 'proveedor_id'], 'uq_producto_proveedor');
            $table->index(['producto_id', 'es_principal'], 'idx_producto_principal');
            $table->index('proveedor_id', 'idx_producto_proveedor_proveedor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_proveedores');
    }
};

