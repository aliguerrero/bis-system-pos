<?php

namespace Tests\Feature;

use App\Support\CurrencyRateService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CurrencyRateServiceTest extends TestCase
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

        Schema::dropIfExists('tasas_cambio');
    }

    public function test_available_currencies_returns_only_ves_when_no_rates_table_exists(): void
    {
        $service = $this->app->make(CurrencyRateService::class);

        $this->assertSame(['VES'], $service->availableCurrencies());
    }

    public function test_available_currencies_collects_registered_codes_from_active_rates(): void
    {
        Schema::create('tasas_cambio', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('moneda_origen', 10);
            $table->string('moneda_destino', 10);
            $table->decimal('valor', 18, 6)->default(1);
            $table->boolean('aprobado')->default(true);
            $table->date('fecha')->nullable();
        });

        DB::table('tasas_cambio')->insert([
            [
                'moneda_origen' => 'usd',
                'moneda_destino' => 'ves',
                'valor' => 36.42,
                'aprobado' => 1,
                'fecha' => '2026-04-08',
            ],
            [
                'moneda_origen' => 'VEF',
                'moneda_destino' => 'eur',
                'valor' => 0.02,
                'aprobado' => 1,
                'fecha' => '2026-04-08',
            ],
            [
                'moneda_origen' => 'cop',
                'moneda_destino' => 'ves',
                'valor' => 0.01,
                'aprobado' => 0,
                'fecha' => '2026-04-08',
            ],
        ]);

        $service = $this->app->make(CurrencyRateService::class);

        $this->assertSame(['VES', 'EUR', 'USD'], $service->availableCurrencies());
    }
}
