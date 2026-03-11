<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sucursales')) {
            Schema::table('sucursales', function (Blueprint $table): void {
                if (!Schema::hasColumn('sucursales', 'tienda_online_habilitada')) {
                    $table->boolean('tienda_online_habilitada')->default(false)->after('activo');
                }
                if (!Schema::hasColumn('sucursales', 'tienda_online_slug')) {
                    $table->string('tienda_online_slug', 120)->nullable()->after('tienda_online_habilitada');
                }
            });

            if (Schema::hasColumn('sucursales', 'tienda_online_slug')) {
                $rows = DB::table('sucursales')->get(['id', 'codigo', 'nombre', 'tienda_online_slug']);
                $seen = [];
                foreach ($rows as $row) {
                    $slug = trim((string) ($row->tienda_online_slug ?? ''));
                    if ($slug === '') {
                        $base = Str::slug((string) ($row->codigo ?: $row->nombre ?: 'sucursal-' . (int) $row->id), '-');
                        if ($base === '') {
                            $base = 'sucursal-' . (int) $row->id;
                        }
                        $slug = $base;
                    }
                    $slug = Str::lower($slug);
                    $attempt = $slug;
                    $n = 1;
                    while (in_array($attempt, $seen, true)) {
                        $n++;
                        $attempt = $slug . '-' . $n;
                    }
                    $seen[] = $attempt;
                    DB::table('sucursales')
                        ->where('id', '=', (int) $row->id)
                        ->update([
                            'tienda_online_slug' => Str::limit($attempt, 120, ''),
                        ]);
                }

                Schema::table('sucursales', function (Blueprint $table): void {
                    $table->unique('tienda_online_slug', 'uq_sucursales_tienda_online_slug');
                });
            }
        }

        if (!Schema::hasTable('tienda_online_configuraciones')) {
            Schema::create('tienda_online_configuraciones', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->boolean('activa')->default(true);
                $table->unsignedSmallInteger('carrito_ttl_minutos')->default(25);
                $table->string('mensaje_caja', 255)->nullable();
                $table->json('qr_template_json')->nullable();
                $table->timestamps();
            });
        }

        DB::table('tienda_online_configuraciones')->updateOrInsert(
            ['codigo' => 'principal'],
            [
                'activa' => 1,
                'carrito_ttl_minutos' => 25,
                'mensaje_caja' => 'Pase por caja con su nombre o cedula para cancelar.',
                'qr_template_json' => json_encode([
                    'titulo' => 'Escanea y compra',
                    'subtitulo' => 'Arma tu carrito desde tu movil',
                    'mostrar_logo_empresa' => true,
                    'logo_empresa_ancho_px' => 140,
                    'qr_size_px' => 280,
                    'mostrar_redes_sociales' => true,
                    'qr_social_size_px' => 92,
                    'accent_color' => '#1f6feb',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        if (!Schema::hasTable('tienda_carritos')) {
            Schema::create('tienda_carritos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('scope_token', 64)->unique();
                $table->string('estado', 24)->default('en_edicion');
                $table->unsignedBigInteger('sucursal_origen_id');
                $table->unsignedBigInteger('equipo_origen_id')->nullable();
                $table->unsignedBigInteger('cliente_id')->nullable();
                $table->string('cliente_documento', 40)->nullable();
                $table->string('cliente_nombre', 180)->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->unsignedBigInteger('lock_equipo_id')->nullable();
                $table->timestamp('lock_expires_at')->nullable();
                $table->unsignedBigInteger('venta_id')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['estado', 'sucursal_origen_id'], 'idx_tienda_carritos_estado_sucursal');
                $table->index(['expires_at'], 'idx_tienda_carritos_expires');
                $table->index(['lock_equipo_id', 'lock_expires_at'], 'idx_tienda_carritos_lock');
                $table->index(['venta_id'], 'idx_tienda_carritos_venta');
            });
        }

        if (!Schema::hasTable('tienda_carrito_items')) {
            Schema::create('tienda_carrito_items', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('carrito_id');
                $table->unsignedBigInteger('producto_id');
                $table->string('descripcion', 255);
                $table->string('sku', 80)->nullable();
                $table->decimal('precio_unitario', 18, 4)->default(0);
                $table->decimal('impuesto_pct', 8, 4)->default(0);
                $table->decimal('cantidad', 18, 4)->default(0);
                $table->decimal('total', 18, 2)->default(0);
                $table->timestamps();

                $table->index(['carrito_id'], 'idx_tienda_carrito_items_carrito');
                $table->index(['producto_id'], 'idx_tienda_carrito_items_producto');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tienda_carrito_items');
        Schema::dropIfExists('tienda_carritos');
        Schema::dropIfExists('tienda_online_configuraciones');

        if (Schema::hasTable('sucursales')) {
            Schema::table('sucursales', function (Blueprint $table): void {
                if (Schema::hasColumn('sucursales', 'tienda_online_slug')) {
                    $table->dropUnique('uq_sucursales_tienda_online_slug');
                    $table->dropColumn('tienda_online_slug');
                }
                if (Schema::hasColumn('sucursales', 'tienda_online_habilitada')) {
                    $table->dropColumn('tienda_online_habilitada');
                }
            });
        }
    }
};
