<?php

namespace Tests\Unit;

use App\Http\Controllers\Ventas\VentaPanelController;
use App\Support\AdminCredentialResolver;
use App\Support\BiopagoGateway;
use App\Support\PosEquipoRegistry;
use App\Support\PosAdminApprovalService;
use App\Support\ThermalTicketPrintService;
use App\Support\TiendaOnlineCartService;
use App\Support\UserAccessService;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class VentaPanelRoundingTest extends TestCase
{
    public function test_reconcile_minor_foreign_currency_gap_completes_sale_total(): void
    {
        $result = $this->invokeReconciliation(
            payments: [
                [
                    'moneda' => 'VES',
                    'monto_convertido' => 60.00,
                ],
                [
                    'moneda' => 'USDT',
                    'monto_convertido' => 39.99,
                ],
            ],
            saleTotal: 100.00,
            totalPaid: 99.99,
            saleCurrency: 'VES'
        );

        $this->assertSame(100.00, $result['total_paid']);
        $this->assertSame(40.00, $result['payments'][1]['monto_convertido']);
    }

    public function test_reconcile_minor_foreign_currency_gap_absorbs_small_overpayment(): void
    {
        $result = $this->invokeReconciliation(
            payments: [
                [
                    'moneda' => 'USDT',
                    'monto_convertido' => 100.01,
                ],
            ],
            saleTotal: 100.00,
            totalPaid: 100.01,
            saleCurrency: 'VES'
        );

        $this->assertSame(100.00, $result['total_paid']);
        $this->assertSame(100.00, $result['payments'][0]['monto_convertido']);
    }

    public function test_reconcile_minor_foreign_currency_gap_keeps_local_payments_untouched(): void
    {
        $result = $this->invokeReconciliation(
            payments: [
                [
                    'moneda' => 'VES',
                    'monto_convertido' => 99.99,
                ],
            ],
            saleTotal: 100.00,
            totalPaid: 99.99,
            saleCurrency: 'VES'
        );

        $this->assertSame(99.99, $result['total_paid']);
        $this->assertSame(99.99, $result['payments'][0]['monto_convertido']);
    }

    public function test_compute_totals_includes_delivery_charge_without_adding_iva(): void
    {
        $controller = $this->makeController();
        $method = new ReflectionMethod(VentaPanelController::class, 'computeTotals');
        $method->setAccessible(true);

        /** @var array{subtotal: float, base_imponible: float, exento: float, iva: float, igtf: float, total: float} $result */
        $result = $method->invoke($controller, [
            [
                'linea_base' => 100.00,
                'linea_iva' => 16.00,
                'impuesto_pct' => 16.00,
            ],
            [
                'linea_base' => 25.00,
                'linea_iva' => 0.00,
                'impuesto_pct' => 0.00,
            ],
        ], 0.00);

        $this->assertSame(125.00, $result['subtotal']);
        $this->assertSame(100.00, $result['base_imponible']);
        $this->assertSame(25.00, $result['exento']);
        $this->assertSame(16.00, $result['iva']);
        $this->assertSame(141.00, $result['total']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $payments
     * @return array{payments: array<int, array<string, mixed>>, total_paid: float}
     */
    private function invokeReconciliation(array $payments, float $saleTotal, float $totalPaid, string $saleCurrency): array
    {
        $controller = $this->makeController();
        $method = new ReflectionMethod(VentaPanelController::class, 'reconcileMinorForeignCurrencyGap');
        $method->setAccessible(true);

        /** @var array{payments: array<int, array<string, mixed>>, total_paid: float} $result */
        $result = $method->invoke($controller, $payments, $saleTotal, $totalPaid, $saleCurrency);

        return $result;
    }

    private function makeController(): VentaPanelController
    {
        return new VentaPanelController(
            $this->createMock(PosEquipoRegistry::class),
            $this->createMock(BiopagoGateway::class),
            $this->createMock(ThermalTicketPrintService::class),
            $this->createMock(TiendaOnlineCartService::class),
            $this->createMock(UserAccessService::class),
            $this->createMock(AdminCredentialResolver::class),
            $this->createMock(PosAdminApprovalService::class)
        );
    }
}
