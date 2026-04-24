<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ReporteInventarioControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'session.driver' => 'array',
            'app.url' => 'http://localhost',
        ]);
        URL::forceRootUrl('http://localhost');
        Carbon::setTestNow('2026-04-21 11:30:00');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach ([
            'inventario_movimientos',
            'producto_componentes',
            'stock',
            'almacenes',
            'productos',
            'producto_categorias',
            'empresa_configuraciones',
            'user_roles',
            'roles',
            'sucursales',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 100)->unique();
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until')->nullable();
            $table->dateTime('last_login')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sucursales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->string('codigo', 40)->nullable();
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->smallIncrements('id');
            $table->string('nombre', 60)->unique();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('role_id');
            $table->dateTime('assigned_at')->nullable();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('empresa_configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('nombre_comercial', 150)->nullable();
            $table->string('razon_social', 150)->nullable();
            $table->string('documento_fiscal', 60)->nullable();
            $table->string('telefono_principal', 60)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('sitio_web', 150)->nullable();
            $table->string('pais', 120)->nullable();
            $table->string('slogan', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->text('direccion_fiscal')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('producto_categorias', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 80)->nullable();
            $table->string('nombre', 150);
            $table->string('unidad', 20)->nullable();
            $table->unsignedBigInteger('categoria_id')->nullable();
            $table->string('tipo_producto', 30)->default('simple');
            $table->string('modo_composicion', 40)->default('stock_propio');
            $table->string('moneda', 12)->default('VES');
            $table->decimal('costo_base', 14, 2)->default(0);
            $table->decimal('stock_min', 14, 4)->default(0);
            $table->decimal('stock_max', 14, 4)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('producto_componentes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('producto_padre_id');
            $table->unsignedBigInteger('producto_componente_id');
            $table->decimal('cantidad', 14, 4)->default(0);
            $table->decimal('merma_pct', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('almacenes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id');
            $table->string('codigo', 40);
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('stock', function (Blueprint $table): void {
            $table->unsignedBigInteger('almacen_id');
            $table->unsignedBigInteger('producto_id');
            $table->decimal('cantidad', 14, 4)->default(0);
            $table->decimal('costo_promedio', 14, 2)->default(0);
            $table->dateTime('actualizado_en')->nullable();
            $table->primary(['almacen_id', 'producto_id']);
        });

        Schema::create('inventario_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('almacen_id');
            $table->unsignedBigInteger('producto_id');
            $table->string('tipo', 30);
            $table->string('motivo', 120)->nullable();
            $table->string('referencia_documento', 120)->nullable();
            $table->decimal('cantidad', 14, 4)->default(0);
            $table->decimal('costo_unitario', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->dateTime('created_at')->nullable();
        });

        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'codigo' => 'IN', 'nombre' => 'Inactiva', 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'cajero', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('empresa_configuraciones')->insert([
            'codigo' => 'principal',
            'nombre_comercial' => 'Comercial BIS',
            'razon_social' => 'Comercial BIS C.A.',
            'documento_fiscal' => 'J-12345678-9',
            'telefono_principal' => '+58 424 5550000',
            'email' => 'inventario@comercialbis.test',
            'sitio_web' => 'www.comercialbis.test',
            'pais' => 'Venezuela',
            'slogan' => 'Inventario con criterio.',
            'direccion_fiscal' => 'Av. Principal, Torre BIS.',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('producto_categorias')->insert([
            ['id' => 1, 'nombre' => 'Bebidas', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'Repuestos', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('almacenes')->insert([
            ['id' => 1, 'sucursal_id' => 1, 'codigo' => 'A-PR', 'nombre' => 'Almacen Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'sucursal_id' => 2, 'codigo' => 'A-SD', 'nombre' => 'Almacen Secundario', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('productos')->insert([
            ['id' => 1, 'sku' => 'SKU-CAFE', 'nombre' => 'Cafe Premium', 'unidad' => 'und', 'categoria_id' => 1, 'tipo_producto' => 'simple', 'modo_composicion' => 'stock_propio', 'moneda' => 'USD', 'costo_base' => 4, 'stock_min' => 5, 'stock_max' => 80, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'sku' => 'SKU-TE', 'nombre' => 'Te Verde', 'unidad' => 'und', 'categoria_id' => 1, 'tipo_producto' => 'simple', 'modo_composicion' => 'stock_propio', 'moneda' => 'VES', 'costo_base' => 50, 'stock_min' => 10, 'stock_max' => 100, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'sku' => 'SKU-FILTRO', 'nombre' => 'Filtro Equipo', 'unidad' => 'und', 'categoria_id' => 2, 'tipo_producto' => 'simple', 'modo_composicion' => 'stock_propio', 'moneda' => 'USD', 'costo_base' => 20, 'stock_min' => 2, 'stock_max' => 20, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'sku' => 'SKU-COMBO', 'nombre' => 'Combo Premium', 'unidad' => 'und', 'categoria_id' => 1, 'tipo_producto' => 'compuesto', 'modo_composicion' => 'descontar_componentes', 'moneda' => 'USD', 'costo_base' => 12, 'stock_min' => 1, 'stock_max' => 30, 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('producto_componentes')->insert([
            ['producto_padre_id' => 4, 'producto_componente_id' => 1, 'cantidad' => 1, 'merma_pct' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('stock')->insert([
            ['almacen_id' => 1, 'producto_id' => 1, 'cantidad' => 3, 'costo_promedio' => 4, 'actualizado_en' => '2026-04-20 10:00:00'],
            ['almacen_id' => 1, 'producto_id' => 2, 'cantidad' => 25, 'costo_promedio' => 50, 'actualizado_en' => '2026-04-20 10:00:00'],
            ['almacen_id' => 2, 'producto_id' => 3, 'cantidad' => 0, 'costo_promedio' => 20, 'actualizado_en' => '2026-04-20 10:00:00'],
        ]);
        DB::table('inventario_movimientos')->insert([
            ['id' => 1, 'almacen_id' => 1, 'producto_id' => 1, 'tipo' => 'entrada', 'motivo' => 'Compra', 'referencia_documento' => 'OC-1', 'cantidad' => 10, 'costo_unitario' => 4, 'total' => 40, 'usuario_id' => null, 'created_at' => '2026-04-05 09:00:00'],
            ['id' => 2, 'almacen_id' => 1, 'producto_id' => 1, 'tipo' => 'salida', 'motivo' => 'Venta', 'referencia_documento' => 'FAC-1', 'cantidad' => 7, 'costo_unitario' => 4, 'total' => 28, 'usuario_id' => null, 'created_at' => '2026-04-06 10:00:00'],
            ['id' => 3, 'almacen_id' => 2, 'producto_id' => 3, 'tipo' => 'salida', 'motivo' => 'Venta', 'referencia_documento' => 'FAC-2', 'cantidad' => 2, 'costo_unitario' => 20, 'total' => 40, 'usuario_id' => null, 'created_at' => '2026-04-07 10:00:00'],
        ]);

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    public function test_index_renders_normal_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 1);

        $response = $this->actingAs($admin)->get(route('reportes.inventario.index'));

        $response->assertOk();
        $response->assertViewIs('reportes.inventario.index');
        $response->assertSee('Inventario 360', false);
        $response->assertSee('<section class="page-hero">', false);
        $response->assertSee('reportes-inventario-app', false);
    }

    public function test_index_renders_embed_view_without_page_hero(): void
    {
        $admin = $this->createUserWithRole('admin02', 'admin02@example.test', 1, 1);

        $response = $this->actingAs($admin)->get(route('reportes.inventario.index', ['embed' => 1]));

        $response->assertOk();
        $response->assertViewIs('reportes.inventario.index');
        $response->assertDontSee('<section class="page-hero">', false);
        $response->assertSee('reportes-inventario-embed-content', false);
        $response->assertSee('data-is-embed="1"', false);
    }

    public function test_options_returns_inventory_filters_and_defaults(): void
    {
        $admin = $this->createUserWithRole('admin03', 'admin03@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson(route('reportes.inventario.options'));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'data.sucursales')
            ->assertJsonPath('data.allow_all_branches', true)
            ->assertJsonPath('data.defaults.sucursal_id', 'all')
            ->assertJsonPath('data.almacenes.0.label', 'A-PR | Almacen Principal (PR | Principal)')
            ->assertJsonPath('data.estados.1.value', 'bajo_minimo');
    }

    public function test_dashboard_returns_summary_charts_rankings_and_native_currency_values(): void
    {
        $admin = $this->createUserWithRole('admin04', 'admin04@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson(route('reportes.inventario.dashboard', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.summary.stock_items', 4)
            ->assertJsonPath('data.summary.low_stock', 1)
            ->assertJsonPath('data.summary.out_stock', 1)
            ->assertJsonPath('data.summary.inventory_value.0.moneda', 'USD')
            ->assertJsonPath('data.summary.inventory_value.1.moneda', 'VES');

        $this->assertNotEmpty($response->json('data.charts.daily.points'));
        $this->assertNotEmpty($response->json('data.rankings.critical'));
    }

    public function test_list_respects_branch_scope_for_non_manager_and_includes_missing_branch_stock(): void
    {
        $cashier = $this->createUserWithRole('cash01', 'cash01@example.test', 2, 1);

        $response = $this->actingAs($cashier)->getJson(route('reportes.inventario.list', [
            'sucursal_id' => 2,
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
            'page' => 1,
            'per_page' => 25,
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('meta.total', 4);

        $names = collect($response->json('rows'))->pluck('producto_nombre')->all();
        $this->assertContains('Cafe Premium', $names);
        $this->assertContains('Filtro Equipo', $names);
        $this->assertContains('Combo Premium', $names);
        $missingRow = collect($response->json('rows'))->firstWhere('producto_nombre', 'Filtro Equipo');
        $this->assertSame('Agotado', $missingRow['estado_label'] ?? null);
        $this->assertSame('missing', $missingRow['stock_source'] ?? null);
    }

    public function test_dashboard_includes_products_without_stock_rows_as_critical_for_selected_branch(): void
    {
        $admin = $this->createUserWithRole('admin-missing', 'admin-missing@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson(route('reportes.inventario.dashboard', [
            'sucursal_id' => 1,
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.summary.out_stock', 1)
            ->assertJsonPath('data.summary.missing_stock_rows', 1);

        $critical = collect($response->json('data.rankings.critical'));
        $this->assertTrue($critical->pluck('label')->contains('Filtro Equipo'));
    }

    public function test_component_driven_products_are_reported_from_components_instead_of_missing_stock(): void
    {
        $admin = $this->createUserWithRole('admin-components', 'admin-components@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson(route('reportes.inventario.list', [
            'sucursal_id' => 1,
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
            'page' => 1,
            'per_page' => 25,
        ]));

        $response->assertOk()->assertJsonPath('ok', true);

        $combo = collect($response->json('rows'))->firstWhere('producto_nombre', 'Combo Premium');
        $this->assertNotNull($combo);
        $this->assertSame('componentes', $combo['stock_source'] ?? null);
        $this->assertSame('Disponible', $combo['estado_label'] ?? null);
        $this->assertSame('3', preg_replace('/[^0-9]/', '', (string) ($combo['cantidad_label'] ?? '')));
    }

    public function test_preview_renders_professional_a4_template_with_company_data(): void
    {
        $admin = $this->createUserWithRole('admin05', 'admin05@example.test', 1, 1);

        $response = $this->actingAs($admin)->get(route('reportes.inventario.preview', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response->assertOk();
        $response->assertViewIs('reportes.inventario.preview');
        $response->assertSee('Comercial BIS', false);
        $response->assertSee('Reporte de inventario 360', false);
        $response->assertSee('Cafe Premium', false);
    }

    public function test_pdf_endpoint_returns_application_pdf(): void
    {
        $admin = $this->createUserWithRole('admin06', 'admin06@example.test', 1, 1);

        $response = $this->actingAs($admin)->postJson(route('reportes.inventario.pdf'), [
            'filename' => 'reporte-inventario-prueba.pdf',
            'pages' => ['data:image/jpeg;base64,' . base64_encode('fake-jpeg')],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $response->getContent());
    }

    private function createUserWithRole(string $username, string $email, int $roleId, int $branchId): User
    {
        $user = User::query()->create([
            'username' => $username,
            'email' => $email,
            'password_hash' => 'secret',
            'first_name' => 'Test',
            'last_name' => 'User',
            'sucursal_id' => $branchId,
            'status' => 'active',
            'failed_attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'assigned_at' => now(),
        ]);

        return $user;
    }
}
