<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CourierService;
use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\OrderShipment;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderShipmentService;
use App\Services\OrderVersionService;
use App\Services\OrderWorkflowService;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Dokaz slanja i dokaz isporuke: ekstenzija sačuvanog fajla potiče iz sadržaja, nikad iz imena koje šalje klijent. */
final class ShipmentDeliveryProofExtensionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $buyer;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        app(\App\Services\SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000'], null); // provizija bez definisanog iznosa/kursa se odbija (2026-12-10)
        Storage::fake('local');
        $this->admin = $this->user('ext-admin', 'admin');
        $this->buyer = $this->user('ext-buyer', 'user');
        app(SettingsService::class)->putMany([
            'site_name' => 'Ald1n Test', 'documents_company_name' => 'Ald1n Test',
            'documents_company_address' => 'Test adresa 1', 'documents_company_city' => 'Beograd',
        ], $this->admin->id);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $tmp) {
            @unlink($tmp);
        }
        parent::tearDown();
    }

    public function test_shipment_proof_extension_follows_content_not_the_client_name(): void
    {
        $order = $this->confirmedOrder();

        $shipment = $this->ship($order, $this->realUpload('evil.php.jpg', $this->png()));

        self::assertMatchesRegularExpression('#^shipment-proofs/\d+/\d{4}/\d{2}/[0-9a-f-]{36}\.png$#', (string) $shipment->proof_path);
        self::assertSame('image/png', $shipment->proof_mime_type);
        Storage::disk('local')->assertExists((string) $shipment->proof_path);
    }

    public function test_shipment_proof_with_php_content_is_rejected_and_nothing_is_left(): void
    {
        $order = $this->confirmedOrder();

        try {
            $this->ship($order, $this->realUpload('evil.php.jpg', "<?php echo 'x';\n"));
            self::fail('A non-allowlisted content type must be rejected.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('shipment_proof', $e->errors());
        }

        self::assertSame([], Storage::disk('local')->allFiles());
        self::assertSame(0, OrderShipment::query()->count());
        self::assertSame('confirmed', $order->fresh()->status);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('legitimateFiles')]
    public function test_shipment_proof_accepts_pdf_jpg_png_and_webp(string $kind, string $extension): void
    {
        $order = $this->confirmedOrder();

        $shipment = $this->ship($order, $this->realUpload('dokaz.'.$kind, $this->content($kind)));

        self::assertStringEndsWith('.'.$extension, (string) $shipment->proof_path);
        Storage::disk('local')->assertExists((string) $shipment->proof_path);
    }

    public function test_delivery_proof_extension_follows_content_not_the_client_name(): void
    {
        $order = $this->confirmedOrder();

        app(OrderWorkflowService::class)->complete($order->fresh(), $this->admin, ['delivery_method' => 'own_transport', 'recipient_name' => 'Kupac'], $this->realUpload('evil.php.jpg', $this->png()));

        $delivery = OrderDelivery::query()->sole();
        self::assertMatchesRegularExpression('#^delivery-proofs/\d+/\d{4}/\d{2}/[0-9a-f-]{36}\.png$#', (string) $delivery->proof_path);
        self::assertSame('image/png', $delivery->proof_mime_type);
        Storage::disk('local')->assertExists((string) $delivery->proof_path);
    }

    public function test_delivery_proof_with_php_content_is_rejected_and_nothing_is_left(): void
    {
        $order = $this->confirmedOrder();

        try {
            app(OrderWorkflowService::class)->complete($order->fresh(), $this->admin, ['delivery_method' => 'own_transport', 'recipient_name' => 'Kupac'], $this->realUpload('evil.php.jpg', "<?php echo 'x';\n"));
            self::fail('A non-allowlisted content type must be rejected.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('delivery_proof', $e->errors());
        }

        self::assertSame([], Storage::disk('local')->allFiles());
        self::assertSame(0, OrderDelivery::query()->count());
        self::assertNull($order->fresh()->completed_at);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('legitimateFiles')]
    public function test_delivery_proof_accepts_pdf_jpg_png_and_webp(string $kind, string $extension): void
    {
        $order = $this->confirmedOrder();

        app(OrderWorkflowService::class)->complete($order->fresh(), $this->admin, ['delivery_method' => 'own_transport', 'recipient_name' => 'Kupac'], $this->realUpload('dokaz.'.$kind, $this->content($kind)));

        $path = (string) OrderDelivery::query()->sole()->proof_path;
        self::assertStringEndsWith('.'.$extension, $path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_undetectable_content_is_rejected_even_when_the_client_claims_an_allowed_type(): void
    {
        $order = $this->confirmedOrder();
        $tmp = tempnam(sys_get_temp_dir(), 'proof');
        file_put_contents($tmp, 'opaque');
        $this->tempFiles[] = $tmp;
        $undetected = new class($tmp, 'dokaz.jpg', 'image/jpeg', null, true) extends UploadedFile {
            public function getMimeType(): ?string
            {
                return null;
            }
        };

        try {
            $this->ship($order, $undetected);
            self::fail('Client-claimed type without detected content must be rejected.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('shipment_proof', $e->errors());
        }
        try {
            app(OrderWorkflowService::class)->complete($order->fresh(), $this->admin, ['delivery_method' => 'own_transport', 'recipient_name' => 'Kupac'], $undetected);
            self::fail('Client-claimed type without detected content must be rejected.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('delivery_proof', $e->errors());
        }

        self::assertSame([], Storage::disk('local')->allFiles());
    }

    /** @return array<string,array{string,string}> */
    public static function legitimateFiles(): array
    {
        return ['pdf' => ['pdf', 'pdf'], 'jpg' => ['jpg', 'jpg'], 'png' => ['png', 'png'], 'webp' => ['webp', 'webp']];
    }

    private function ship(Order $order, UploadedFile $proof): OrderShipment
    {
        $courier = CourierService::query()->create([
            'name' => 'Ext Kurir', 'slug' => 'ext-kurir', 'tracking_url' => 'https://tracking.example.test/p',
            'is_active' => true, 'is_default' => false, 'sort_order' => 9,
        ]);

        return app(OrderShipmentService::class)->record(
            $order->fresh(),
            $this->admin,
            ['shipment_method' => 'courier', 'courier_service_id' => $courier->id, 'tracking_number' => 'T-1', 'recipient_name' => 'Kupac'],
            $proof,
            app(OrderVersionService::class)->token($order->fresh()),
        );
    }

    private function confirmedOrder(): Order
    {
        $product = Product::query()->create([
            'sku' => 'EXT-1', 'name' => 'Ext artikal', 'slug' => 'ext-1', 'price_amount' => 1000, 'price_currency' => 'RSD',
            'description' => 'Test artikal.', 'stock_quantity' => 50, 'status' => 'active', 'created_by' => $this->admin->id,
        ]);
        $order = app(OrderService::class)->create($this->buyer, [
            'supplier_user_id' => $this->admin->id,
            'shipping_full_name' => 'Kupac Test', 'shipping_address' => 'Adresa 1', 'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000', 'shipping_phone' => '060123456', 'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ], 'ext-order');
        app(OrderWorkflowService::class)->confirm($order->fresh(), $this->admin, null, app(OrderVersionService::class)->token($order->fresh()));

        return $order->fresh();
    }

    // UploadedFile::fake() reports a MIME from the file name; a real temp file makes detection read the bytes.
    private function realUpload(string $name, string $content): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'proof');
        file_put_contents($tmp, $content);
        $this->tempFiles[] = $tmp;

        return new UploadedFile($tmp, $name, 'image/jpeg', null, true);
    }

    private function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true);
    }

    private function content(string $kind): string
    {
        return match ($kind) {
            'png' => $this->png(),
            'jpg' => (string) file_get_contents(base_path('tests/Fixtures/pdf-logo.jpg')),
            'pdf' => "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n",
            'webp' => "RIFF\x1a\x00\x00\x00WEBPVP8 \x0e\x00\x00\x00".str_repeat("\x00", 14),
        };
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username, 'email' => $username.'@example.test', 'first_name' => 'E', 'last_name' => ucfirst($username),
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }
}
