<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Order;
use App\Services\IpsPaymentPayloadService;
use App\Services\NbsIpsQrService;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

/** Port of bin/ips-payment-state-smoke.php (audit CMS-01). */
final class IpsPaymentStatePolicyTest extends TestCase
{
    private IpsPaymentPayloadService $payloads;
    private NbsIpsQrService $nbs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payloads = new IpsPaymentPayloadService();
        $this->nbs = new NbsIpsQrService($this->payloads);
    }

    private function order(array $attributes): Order
    {
        return (new Order())->forceFill($attributes);
    }

    private function bankTransfer(string $number, string $state, float $paid): Order
    {
        return $this->order([
            'order_number' => $number,
            'payment_method' => 'bank_transfer',
            'payment_state' => $state,
            'subtotal_rsd' => 12000.00,
            'paid_total_rsd' => $paid,
        ]);
    }

    private function partial(): Order
    {
        return $this->order([
            'id' => 999,
            'order_number' => 'ALD-TEST-PARTIAL',
            'payment_method' => 'bank_transfer',
            'payment_state' => 'partial',
            'subtotal_rsd' => 10000.00,
            'paid_total_rsd' => 2500.00,
            'bank_account_number_snapshot' => '160000000000000001',
            'payment_recipient_name_snapshot' => 'Ald1n Test',
            'payment_recipient_address_snapshot' => 'Test address 1',
            'payment_code_snapshot' => '221',
            'payment_purpose_snapshot' => 'Payment order ALD-TEST-PARTIAL',
            'payment_reference_snapshot' => '999',
            'shipping_full_name' => 'Test Buyer',
            'shipping_address' => 'Buyer address 1',
            'shipping_postal_code' => '11000',
            'shipping_city' => 'Beograd',
        ]);
    }

    /** @return array<string,array{string}> */
    public static function paidOrRefundedDocuments(): array
    {
        return [
            'paid_invoice_skips_qr' => ['paid', 'invoice'],
            'paid_proforma_skips_qr' => ['paid', 'proforma'],
            'refunded_invoice_skips_qr' => ['refunded', 'invoice'],
        ];
    }

    #[DataProvider('paidOrRefundedDocuments')]
    public function test_paid_or_refunded_bank_transfer_skips_qr(string $state, string $document): void
    {
        $order = $state === 'paid'
            ? $this->bankTransfer('APC-TEST-PAID', 'paid', 12000.00)
            : $this->bankTransfer('APC-TEST-REFUNDED', 'refunded', 0.00);

        self::assertFalse($this->nbs->applies($order, $document));
    }

    public function test_partial_invoice_and_proforma_require_qr(): void
    {
        $partial = $this->partial();

        self::assertTrue($this->nbs->applies($partial, 'invoice'));
        self::assertTrue($this->nbs->applies($partial, 'proforma'));
    }

    public function test_delivery_note_never_requires_qr(): void
    {
        self::assertFalse($this->nbs->applies($this->partial(), 'delivery_note'));
    }

    public function test_cash_never_requires_qr(): void
    {
        $cash = $this->order([
            'payment_method' => 'cash',
            'payment_state' => 'paid',
            'subtotal_rsd' => 10000.00,
            'paid_total_rsd' => 10000.00,
        ]);

        self::assertFalse($this->nbs->applies($cash, 'invoice'));
    }

    public function test_partial_payload_uses_outstanding_amount_only(): void
    {
        $payload = $this->payloads->payload($this->partial());

        self::assertIsString($payload);
        self::assertStringContainsString('I:RSD7500,00', $payload);
    }

    public function test_generate_amount_parameter_is_optional_nullable(): void
    {
        $amount = (new ReflectionMethod(NbsIpsQrService::class, 'generate'))->getParameters()[1] ?? null;

        self::assertNotNull($amount);
        self::assertTrue($amount->allowsNull());
        self::assertTrue($amount->isDefaultValueAvailable());
        self::assertNull($amount->getDefaultValue());
    }
}
