<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Order, Role, User};
use App\Services\OrderPaymentService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Hash, Mail, Notification, Storage};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PaymentProofExtensionFromContentTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private Order $order;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Notification::fake();
        Mail::fake();
        Storage::fake('local');
        $this->buyer = User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'),
            'user_group_id' => 1,
            'username' => 'ext-buyer', 'email' => 'ext-buyer@example.test',
            'password_hash' => Hash::make('DisposableOnlyExt!'), 'status' => 'active',
        ]);
        $this->order = Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'APC-EXT-PROOF',
            'user_id' => $this->buyer->id, 'status' => 'new', 'inventory_state' => 'reserved',
            'shipping_full_name' => 'Synthetic Buyer', 'shipping_address' => 'Synthetic Street 1',
            'shipping_city' => 'Beograd', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 12000, 'payment_method' => 'bank_transfer',
            'payment_status' => 'pending', 'payment_state' => 'unpaid', 'paid_total_rsd' => 0,
        ]);
    }

    public function test_stored_extension_follows_detected_content_not_the_client_name(): void
    {
        $png = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true);
        $file = $this->realUpload('evil.php.jpg', $png);

        $payment = app(OrderPaymentService::class)->submitProof($this->order, $file, $this->data(), $this->buyer);

        self::assertMatchesRegularExpression('#^payment-proofs/order-\d+/\d{14}-[0-9a-f]{16}\.png$#', (string) $payment->proof_path);
        self::assertSame('evil.php.jpg', $payment->proof_original_name);
        Storage::disk('local')->assertExists((string) $payment->proof_path);
    }

    public function test_php_content_disguised_as_an_image_is_rejected_and_nothing_is_stored(): void
    {
        $file = $this->realUpload('evil.php.jpg', "<?php echo 'pwned';\n");

        try {
            app(OrderPaymentService::class)->submitProof($this->order, $file, $this->data(), $this->buyer);
            self::fail('A non-allowlisted content type must be rejected.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('proof', $e->errors());
        }

        self::assertSame([], Storage::disk('local')->allFiles());
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $tmp) {
            @unlink($tmp);
        }
        parent::tearDown();
    }

    // UploadedFile::fake() reports a MIME from the file name; a real temp file makes detection read the bytes.
    private function realUpload(string $name, string $content): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'proof');
        file_put_contents($tmp, $content);
        $this->tempFiles[] = $tmp;
        return new UploadedFile($tmp, $name, 'image/jpeg', null, true);
    }

    private function data(): array
    {
        return ['amount_rsd' => 1000, 'paid_at' => now()->toDateTimeString(), 'reference' => 'ext proof'];
    }
}
