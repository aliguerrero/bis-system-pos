<?php

namespace Tests\Feature;

use App\Models\CuentaFinanciera;
use App\Models\MetodoPago;
use App\Models\NotaCreditoDebito;
use App\Support\CuentaFinancieraLedgerService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CuentaFinancieraLedgerServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        foreach ([
            'cuentas_financieras_movimientos',
            'cuenta_financiera_metodo_pago',
            'notas_credito_debito',
            'cuentas_financieras',
            'metodos_pago',
            'tasas_cambio',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->id();
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6);
            $table->date('fecha')->nullable();
            $table->boolean('aprobado')->default(true);
        });

        Schema::create('metodos_pago', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 80);
            $table->string('tipo', 20);
            $table->string('moneda', 10)->default('VES');
            $table->string('icono_path', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('permite_cambio')->default(false);
            $table->boolean('usa_en_caja')->default(true);
            $table->boolean('usa_en_apertura_caja')->default(false);
            $table->boolean('requiere_declaracion_cierre')->default(false);
            $table->boolean('participa_arqueo_caja')->default(false);
            $table->boolean('abre_gaveta')->default(false);
            $table->unsignedInteger('orden_caja')->default(0);
            $table->timestamps();
        });

        Schema::create('cuentas_financieras', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('institucion', 120)->nullable();
            $table->string('tipo_cuenta', 30)->default('corriente');
            $table->string('moneda', 10)->default('VES');
            $table->string('titular', 160)->nullable();
            $table->string('documento_titular', 40)->nullable();
            $table->string('numero_cuenta', 80)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('email', 180)->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('saldo_inicial', 18, 2)->default(0);
            $table->decimal('saldo_actual', 18, 2)->default(0);
            $table->boolean('permite_saldo_negativo')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cuenta_financiera_metodo_pago', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cuenta_financiera_id');
            $table->unsignedBigInteger('metodo_pago_id');
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('es_predeterminada')->default(false);
            $table->timestamps();
        });

        Schema::create('notas_credito_debito', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 60)->nullable();
            $table->unsignedBigInteger('documento_fiscal_id')->nullable();
            $table->unsignedBigInteger('original_documento_id')->nullable();
            $table->unsignedSmallInteger('sucursal_id')->nullable();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->unsignedBigInteger('cuenta_financiera_id')->nullable();
            $table->unsignedBigInteger('metodo_pago_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo', 20);
            $table->string('estado', 20)->default('registrada');
            $table->string('categoria', 40)->nullable();
            $table->string('tercero', 160)->nullable();
            $table->string('referencia', 80)->nullable();
            $table->text('motivo')->nullable();
            $table->text('descripcion')->nullable();
            $table->decimal('monto', 18, 2)->default(0);
            $table->string('moneda', 10)->default('VES');
            $table->decimal('monto_usd', 18, 2)->default(0);
            $table->decimal('monto_ves', 18, 2)->default(0);
            $table->decimal('tasa_ves', 18, 6)->nullable();
            $table->dateTime('fecha_operacion')->nullable();
            $table->dateTime('creado_en')->nullable();
            $table->dateTime('anulada_en')->nullable();
            $table->timestamps();
        });

        Schema::create('cuentas_financieras_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cuenta_financiera_id');
            $table->unsignedBigInteger('nota_credito_debito_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo_registro', 40)->default('ajuste_manual');
            $table->string('naturaleza', 20);
            $table->string('moneda', 10)->default('VES');
            $table->decimal('monto', 18, 2)->default(0);
            $table->decimal('monto_usd', 18, 2)->default(0);
            $table->decimal('monto_ves', 18, 2)->default(0);
            $table->decimal('tasa_ves', 18, 6)->nullable();
            $table->decimal('saldo_anterior', 18, 2)->default(0);
            $table->decimal('saldo_resultante', 18, 2)->default(0);
            $table->string('referencia', 80)->nullable();
            $table->string('descripcion', 190)->nullable();
            $table->dateTime('fecha_operacion')->nullable();
            $table->timestamps();
        });

        DB::table('tasas_cambio')->insert([
            [
                'id' => 1,
                'moneda_origen' => 'USD',
                'moneda_destino' => 'VES',
                'valor' => 800,
                'fecha' => '2026-04-07',
                'aprobado' => 1,
            ],
            [
                'id' => 2,
                'moneda_origen' => 'USDT',
                'moneda_destino' => 'VES',
                'valor' => 638.72,
                'fecha' => '2026-04-07',
                'aprobado' => 1,
            ],
        ]);
    }

    public function test_account_initial_balance_note_and_cancel_keep_balance_consistent(): void
    {
        $method = MetodoPago::query()->create([
            'nombre' => 'Transferencia bancaria',
            'tipo' => 'transferencia',
            'moneda' => 'VES',
            'activo' => true,
        ]);

        $service = $this->app->make(CuentaFinancieraLedgerService::class);

        $account = $service->createAccount([
            'nombre' => 'Banco principal',
            'institucion' => 'Banco Demo',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'VES',
            'saldo_inicial' => 150.00,
            'permite_saldo_negativo' => false,
            'activo' => true,
            'metodos_pago' => [$method->id],
        ]);

        $account->refresh();

        $this->assertSame('150.00', $account->saldo_actual);
        $this->assertSame(1, $account->movimientos()->count());

        $note = $service->createNote([
            'sucursal_id' => 1,
            'cuenta_financiera_id' => $account->id,
            'tipo' => NotaCreditoDebito::TIPO_DEBITO,
            'categoria' => 'proveedores',
            'motivo' => 'Pago de proveedor',
            'monto' => 40.00,
            'fecha_operacion' => '2026-04-07 10:00:00',
        ]);

        $account->refresh();
        $note->refresh();

        $this->assertSame(NotaCreditoDebito::ESTADO_REGISTRADA, $note->estado);
        $this->assertNull($note->metodo_pago_id);
        $this->assertSame('110.00', $account->saldo_actual);
        $this->assertSame(2, $account->movimientos()->count());

        $service->cancelNote($note);

        $account->refresh();
        $note->refresh();

        $this->assertSame(NotaCreditoDebito::ESTADO_ANULADA, $note->estado);
        $this->assertSame('150.00', $account->saldo_actual);
        $this->assertSame(3, $account->movimientos()->count());
    }

    public function test_account_creation_rejects_linked_method_with_different_currency(): void
    {
        $usdMethod = MetodoPago::query()->create([
            'nombre' => 'Zelle',
            'tipo' => 'transferencia',
            'moneda' => 'USD',
            'activo' => true,
        ]);

        $service = $this->app->make(CuentaFinancieraLedgerService::class);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $service->createAccount([
            'nombre' => 'Caja bolivares',
            'moneda' => 'VES',
            'saldo_inicial' => 0,
            'metodos_pago' => [$usdMethod->id],
        ]);
    }

    public function test_usd_note_registers_with_account_only_and_keeps_usd_currency(): void
    {
        $usdMethod = MetodoPago::query()->create([
            'nombre' => 'Zelle',
            'tipo' => 'transferencia',
            'moneda' => 'USD',
            'activo' => true,
        ]);

        $service = $this->app->make(CuentaFinancieraLedgerService::class);

        $account = $service->createAccount([
            'nombre' => 'Cuenta USD',
            'institucion' => 'Banco Demo',
            'tipo_cuenta' => 'corriente',
            'moneda' => 'USD',
            'saldo_inicial' => 10.00,
            'permite_saldo_negativo' => false,
            'activo' => true,
            'metodos_pago' => [$usdMethod->id],
        ]);

        $note = $service->createNote([
            'cuenta_financiera_id' => $account->id,
            'tipo' => NotaCreditoDebito::TIPO_DEBITO,
            'categoria' => 'ajuste',
            'motivo' => 'Ajuste USD',
            'monto' => 2.50,
            'fecha_operacion' => '2026-04-07 11:00:00',
        ]);

        $account->refresh();
        $note->refresh();

        $this->assertSame('USD', $note->moneda);
        $this->assertNull($note->metodo_pago_id);
        $this->assertSame('2.50', $note->monto_usd);
        $this->assertSame('2000.00', $note->monto_ves);
        $this->assertSame('7.50', $account->saldo_actual);
    }
}
