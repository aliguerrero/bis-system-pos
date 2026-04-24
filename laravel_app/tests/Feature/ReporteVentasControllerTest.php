<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDeviceIsRegistered;
use App\Http\Middleware\EnsureUserHasAllowedRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ReporteVentasControllerTest extends TestCase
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
            'ventas_detalle',
            'ventas',
            'clientes',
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
            $table->string('telefono_secundario', 60)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('sitio_web', 150)->nullable();
            $table->string('instagram_url', 255)->nullable();
            $table->string('facebook_url', 255)->nullable();
            $table->string('tiktok_url', 255)->nullable();
            $table->string('whatsapp_url', 255)->nullable();
            $table->string('ciudad', 120)->nullable();
            $table->string('estado_region', 120)->nullable();
            $table->string('pais', 120)->nullable();
            $table->string('slogan', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->text('direccion_fiscal')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->string('rif', 40)->nullable();
            $table->string('razon_social', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->string('documento_numero', 80)->nullable();
            $table->string('tipo_documento', 60)->nullable();
            $table->dateTime('fecha')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('iva', 14, 2)->default(0);
            $table->decimal('igtf', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('total_usd', 14, 2)->nullable();
            $table->string('moneda', 12)->default('VES');
            $table->string('estado', 30)->default('emitida');
            $table->timestamps();
        });

        Schema::create('ventas_detalle', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id');
            $table->string('descripcion', 150)->nullable();
            $table->decimal('cantidad', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('total_usd', 14, 2)->nullable();
            $table->timestamps();
        });

        DB::table('sucursales')->insert([
            ['id' => 1, 'codigo' => 'PR', 'nombre' => 'Principal', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'codigo' => 'SD', 'nombre' => 'Secundaria', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'codigo' => 'IN', 'nombre' => 'Inactiva', 'activo' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nombre' => 'cajero', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nombre' => 'supervisor', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('empresa_configuraciones')->insert([
            'codigo' => 'principal',
            'nombre_comercial' => 'Comercial BIS',
            'razon_social' => 'Comercial BIS C.A.',
            'documento_fiscal' => 'J-12345678-9',
            'telefono_principal' => '+58 424 5550000',
            'email' => 'ventas@comercialbis.test',
            'sitio_web' => 'www.comercialbis.test',
            'ciudad' => 'Caracas',
            'estado_region' => 'Distrito Capital',
            'pais' => 'Venezuela',
            'slogan' => 'Control comercial con criterio.',
            'direccion_fiscal' => 'Av. Principal, Torre BIS, Piso 2.',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('clientes')->insert([
            ['id' => 1, 'rif' => 'J-11111111-1', 'razon_social' => 'Cliente Uno C.A.', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'rif' => 'V-22222222', 'razon_social' => 'Cliente Dos', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('ventas')->insert([
            [
                'id' => 1,
                'sucursal_id' => 1,
                'cliente_id' => 1,
                'documento_numero' => 'FAC-0001',
                'tipo_documento' => 'factura',
                'fecha' => '2026-04-05 10:15:00',
                'subtotal' => 90,
                'iva' => 10,
                'igtf' => 0,
                'total' => 100,
                'total_usd' => 2,
                'moneda' => 'VES',
                'estado' => 'emitida',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'sucursal_id' => 1,
                'cliente_id' => 2,
                'documento_numero' => 'FAC-0002',
                'tipo_documento' => 'factura',
                'fecha' => '2026-04-07 12:00:00',
                'subtotal' => 180,
                'iva' => 20,
                'igtf' => 0,
                'total' => 200,
                'total_usd' => 4,
                'moneda' => 'VES',
                'estado' => 'anulada',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'sucursal_id' => 2,
                'cliente_id' => 2,
                'documento_numero' => 'TCK-0003',
                'tipo_documento' => 'ticket',
                'fecha' => '2026-04-06 11:45:00',
                'subtotal' => 280,
                'iva' => 20,
                'igtf' => 0,
                'total' => 300,
                'total_usd' => 6,
                'moneda' => 'USD',
                'estado' => 'emitida',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'sucursal_id' => 1,
                'cliente_id' => 1,
                'documento_numero' => 'TCK-0004',
                'tipo_documento' => 'ticket',
                'fecha' => '2026-03-29 08:10:00',
                'subtotal' => 45,
                'iva' => 5,
                'igtf' => 0,
                'total' => 50,
                'total_usd' => 1,
                'moneda' => 'VES',
                'estado' => 'emitida',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('ventas_detalle')->insert([
            ['venta_id' => 1, 'descripcion' => 'Producto A', 'cantidad' => 3, 'total' => 100, 'total_usd' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['venta_id' => 2, 'descripcion' => 'Producto B', 'cantidad' => 1, 'total' => 200, 'total_usd' => 4, 'created_at' => now(), 'updated_at' => now()],
            ['venta_id' => 3, 'descripcion' => 'Servicio Premium', 'cantidad' => 5, 'total' => 300, 'total_usd' => 6, 'created_at' => now(), 'updated_at' => now()],
            ['venta_id' => 4, 'descripcion' => 'Producto C', 'cantidad' => 2, 'total' => 50, 'total_usd' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware([
            EnsureDeviceIsRegistered::class,
            EnsureUserHasAllowedRole::class,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_index_renders_normal_view(): void
    {
        $admin = $this->createUserWithRole('admin01', 'admin01@example.test', 1, 1);

        $response = $this->actingAs($admin)->get($this->uri('reportes.ventas.index'));

        $response->assertOk();
        $response->assertViewIs('reportes.ventas.index');
        $response->assertSee('Ventas 360', false);
        $response->assertSee('<section class="page-hero">', false);
        $response->assertSee('reportes-ventas-app', false);
    }

    public function test_index_renders_embed_view_without_page_hero(): void
    {
        $admin = $this->createUserWithRole('admin02', 'admin02@example.test', 1, 1);

        $response = $this->actingAs($admin)->get($this->uri('reportes.ventas.index', ['embed' => 1]));

        $response->assertOk();
        $response->assertViewIs('reportes.ventas.index');
        $response->assertDontSee('<section class="page-hero">', false);
        $response->assertSee('reportes-ventas-embed-content', false);
        $response->assertSee('data-is-embed="1"', false);
    }

    public function test_options_returns_active_branches_defaults_documents_and_currencies(): void
    {
        $admin = $this->createUserWithRole('admin03', 'admin03@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson($this->uri('reportes.ventas.options'));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'data.sucursales')
            ->assertJsonPath('data.allow_all_branches', true)
            ->assertJsonPath('data.defaults.sucursal_id', 'all')
            ->assertJsonPath('data.tipos_documento.0.value', 'factura')
            ->assertJsonPath('data.monedas.0.value', 'USD');
    }

    public function test_dashboard_returns_emitted_only_summary_charts_and_rankings(): void
    {
        $admin = $this->createUserWithRole('admin04', 'admin04@example.test', 1, 1);

        $response = $this->actingAs($admin)->getJson($this->uri('reportes.ventas.dashboard', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.summary.sales_count', 2)
            ->assertJsonPath('data.summary.mode', 'usd')
            ->assertJsonPath('data.summary.comparable_total_label', '8,00')
            ->assertJsonPath('data.summary.average_ticket_label', '4,00')
            ->assertJsonPath('data.summary.customers_count', 2)
            ->assertJsonPath('data.summary.units_sold_label', '8,00')
            ->assertJsonPath('data.rankings.products.items.0.label', 'Servicio Premium')
            ->assertJsonPath('data.rankings.clients.items.0.label', 'V-22222222 | Cliente Dos');
    }

    public function test_dashboard_falls_back_to_native_amounts_when_total_usd_is_zeroed(): void
    {
        $admin = $this->createUserWithRole('admin04b', 'admin04b@example.test', 1, 1);

        DB::table('ventas')
            ->where('estado', 'emitida')
            ->update([
                'total_usd' => 0,
                'updated_at' => now(),
            ]);

        DB::table('ventas_detalle')->update([
            'total_usd' => 0,
        ]);

        $response = $this->actingAs($admin)->getJson($this->uri('reportes.ventas.dashboard', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.mode', 'native_mixed')
            ->assertJsonPath('data.summary.comparable_total_label', '400,00')
            ->assertJsonPath('data.summary.average_ticket_label', '200,00')
            ->assertJsonPath('data.rankings.products.items.0.metric_label', '300,00');
    }

    public function test_list_respects_branch_scope_for_non_manager_and_maps_rows(): void
    {
        $cashier = $this->createUserWithRole('cash01', 'cash01@example.test', 2, 1, 'Caja', 'Uno');

        $response = $this->actingAs($cashier)->getJson($this->uri('reportes.ventas.list', [
            'sucursal_id' => 2,
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
            'page' => 1,
            'per_page' => 25,
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.filters.sucursal_id', 1)
            ->assertJsonPath('rows.0.documento_numero', 'FAC-0001')
            ->assertJsonPath('rows.0.sucursal_label', 'PR | Principal')
            ->assertJsonPath('rows.0.total_comparable_label', '2,00');

        $this->assertStringContainsString('format=a4', (string) data_get($response->json(), 'rows.0.print_a4_url'));
    }

    public function test_preview_renders_professional_a4_template_with_company_data(): void
    {
        $admin = $this->createUserWithRole('admin05', 'admin05@example.test', 1, 1);

        $response = $this->actingAs($admin)->get($this->uri('reportes.ventas.preview', [
            'sucursal_id' => 'all',
            'fecha_desde' => '2026-04-01',
            'fecha_hasta' => '2026-04-30',
        ]));

        $response->assertOk();
        $response->assertViewIs('reportes.ventas.preview');
        $response->assertSee('Comercial BIS', false);
        $response->assertSee('Reporte de ventas 360', false);
        $response->assertSee('Reporte A4 profesional', false);
        $response->assertSee('Ventas emitidas registradas', false);
    }

    public function test_pdf_endpoint_returns_application_pdf(): void
    {
        $admin = $this->createUserWithRole('admin06', 'admin06@example.test', 1, 1);
        $jpegDataUrl = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsLEBYQERMUFRUVDA8XGBYUGBIUFRT/2wBDAQMEBAUEBQkFBQkUDQsNFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBT/wAARCAABAAEDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD9U6KKKAP/2Q==';

        $response = $this->actingAs($admin)->postJson($this->uri('reportes.ventas.pdf'), [
            'filename' => 'reporte-prueba.pdf',
            'pages' => [$jpegDataUrl],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $response->getContent());
    }

    private function createUserWithRole(
        string $username,
        string $email,
        int $roleId,
        int $branchId,
        string $firstName = 'Usuario',
        string $lastName = 'Prueba'
    ): User {
        $userId = DB::table('users')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => Hash::make('ClaveBase123'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'sucursal_id' => $branchId,
            'status' => 'active',
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login' => null,
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'assigned_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }

    private function uri(string $name, array $parameters = []): string
    {
        return route($name, $parameters, false);
    }
}
