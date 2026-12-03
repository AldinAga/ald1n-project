<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductImageDerivativeService;
use App\Services\ProductImageService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\Support\ImageFixtures;
use Tests\TestCase;

final class ProductImageLimitsAndMetadataTest extends TestCase
{
    use RefreshDatabase;
    use ImageFixtures;

    private User $admin;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        $this->admin = User::query()->create([
            'role_id' => Role::query()->where('slug', 'admin')->valueOrFail('id'),
            'username' => 'limits-admin',
            'email' => 'limits@test.local',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
        $this->product = Product::query()->create([
            'sku' => 'LIMITS-1', 'name' => 'Limits', 'slug' => 'limits-1', 'price_amount' => 1, 'price_currency' => 'EUR',
            'description' => 'Opis', 'stock_quantity' => 1, 'status' => 'active', 'created_by' => $this->admin->id,
        ]);
    }

    private function storedImage(string $bytes, string $name = 'photo.jpg'): ProductImage
    {
        $path = 'products/'.$this->product->id.'/'.$name;
        Storage::disk('public')->put($path, $bytes);

        return ProductImage::query()->create([
            'product_id' => $this->product->id, 'file_path' => $path, 'storage_disk' => 'public',
            'original_filename' => $name, 'mime_type' => 'image/jpeg', 'file_size' => strlen($bytes),
            'file_hash' => hash('sha256', $bytes), 'rotation_degrees' => 0, 'sort_order' => 10,
            'is_primary' => true, 'created_at' => now(),
        ]);
    }

    private function webUpload(UploadedFile $file)
    {
        return $this->actingAs($this->admin)->from('/admin/catalog/'.$this->product->id.'/images')
            ->post('/admin/catalog/'.$this->product->id.'/images', ['images' => [$file]]);
    }

    public function test_web_upload_rejects_oversize_dimensions_and_keeps_nothing(): void
    {
        $this->webUpload(UploadedFile::fake()->image('wide.jpg', 8001, 10))->assertSessionHasErrors('images.0');

        self::assertSame(0, $this->product->images()->count());
        self::assertSame([], Storage::disk('public')->allFiles('products/'.$this->product->id));
    }

    public function test_api_upload_rejects_oversize_dimensions(): void
    {
        Sanctum::actingAs($this->admin, ['*']);
        $this->postJson('/api/v1/admin/catalog/products/'.$this->product->id.'/images', [
            'images' => [UploadedFile::fake()->image('tall.png', 10, 8001)],
        ])->assertStatus(422)->assertJsonValidationErrors('images.0');

        self::assertSame(0, $this->product->images()->count());
    }

    public function test_normal_photo_is_still_accepted_on_web_and_api(): void
    {
        $this->webUpload(UploadedFile::fake()->image('ok.jpg', 4000, 3000))->assertSessionHasNoErrors();
        self::assertSame(1, $this->product->images()->count());

        Sanctum::actingAs($this->admin, ['*']);
        $this->postJson('/api/v1/admin/catalog/products/'.$this->product->id.'/images', [
            'images' => [UploadedFile::fake()->image('edge.jpg', 8000, 100)],
        ])->assertStatus(201);
        self::assertSame(2, $this->product->images()->count());
    }

    public function test_service_upload_refuses_oversize_without_leaving_file_or_row(): void
    {
        $service = app(ProductImageService::class);
        try {
            $service->upload($this->product, [UploadedFile::fake()->image('huge.jpg', 8001, 8001)]);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('images', $e->errors());
        }
        self::assertSame(0, $this->product->images()->count());
        self::assertSame([], Storage::disk('public')->allFiles('products/'.$this->product->id));
    }

    public function test_derivative_ensure_and_rotate_refuse_oversize_originals(): void
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(8001, 8), null, 80);
        $image = $this->storedImage((string) ob_get_clean(), 'old-big.jpg');

        try {
            app(ProductImageDerivativeService::class)->ensure($image, true);
            self::fail('ensure() must refuse oversize input');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('prevelika', $e->getMessage());
        }
        try {
            app(ProductImageService::class)->rotate($this->product, $image, 90);
            self::fail('rotate() must refuse oversize input');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('prevelika', $e->getMessage());
        }
    }

    public function test_upload_keeps_pixels_colour_profile_and_orientation_but_drops_the_rest(): void
    {
        $bytes = $this->withColourSegments($this->jpegWithExif(40, 20, 6));
        self::assertSame(6, $this->orientationOf($bytes));

        $this->webUpload(UploadedFile::fake()->createWithContent('camera.jpg', $bytes))->assertSessionHasNoErrors();

        $image = $this->product->images()->firstOrFail();
        $stored = Storage::disk('public')->get($image->file_path);
        self::assertStringNotContainsString('SECRETCAM', $stored);
        self::assertSame(6, $this->orientationOf($stored), 'the display direction is still carried by the tag');
        self::assertStringContainsString('ICC_PROFILE', $stored);
        self::assertStringContainsString('Adobe', $stored);
        self::assertSame($this->scanData($bytes), $this->scanData($stored), 'no re-encode');
        self::assertSame([40, 20], array_slice(getimagesizefromstring($stored), 0, 2));
        self::assertSame(strlen($stored), (int) $image->file_size);
        self::assertSame(hash('sha256', $bytes), $image->file_hash, 'hash stays that of the received bytes');
    }

    public function test_upload_strips_png_text_and_exif_chunks_and_webp_exif(): void
    {
        $this->webUpload(UploadedFile::fake()->createWithContent('note.png', $this->pngWithMeta(1)))->assertSessionHasNoErrors();
        $stored = Storage::disk('public')->get($this->product->images()->firstOrFail()->file_path);
        self::assertStringNotContainsString('SECRETCAM', $stored);
        self::assertStringContainsString('iCCP', $stored);

        $this->webUpload(UploadedFile::fake()->createWithContent('exif.webp', $this->webpWithMeta(1)))->assertSessionHasNoErrors();
        $storedWebp = Storage::disk('public')->get($this->product->images()->reorder('id', 'desc')->firstOrFail()->file_path);
        self::assertStringNotContainsString('SECRETCAM', $storedWebp);
        self::assertStringContainsString('ICCPROFILE', $storedWebp);
    }

    public function test_batch_is_all_or_nothing_when_one_file_is_refused(): void
    {
        $service = app(ProductImageService::class);
        try {
            $service->upload($this->product, [
                UploadedFile::fake()->createWithContent('first.jpg', $this->jpegWithExif(20, 20, 1)),
                UploadedFile::fake()->image('huge.jpg', 8001, 10),
            ]);
            self::fail('Expected ValidationException');
        } catch (ValidationException) {
        }
        self::assertSame(0, $this->product->images()->count());
        self::assertSame([], Storage::disk('public')->allFiles('products/'.$this->product->id));
    }

    public function test_several_files_in_one_batch_are_all_stored_and_stripped(): void
    {
        $count = app(ProductImageService::class)->upload($this->product, [
            UploadedFile::fake()->createWithContent('a.jpg', $this->jpegWithExif(20, 20, 1)),
            UploadedFile::fake()->createWithContent('b.jpg', $this->jpegWithExif(30, 20, 3, true)),
            UploadedFile::fake()->createWithContent('c.png', $this->pngWithMeta(1)),
        ]);

        self::assertSame(3, $count);
        foreach ($this->product->images()->get() as $image) {
            self::assertStringNotContainsString('SECRETCAM', Storage::disk('public')->get($image->file_path));
        }
    }

    public function test_strip_command_dry_run_lists_and_apply_strips_idempotently_with_backup(): void
    {
        $original = $this->jpegWithExif(40, 20, 6);
        $dirty = $this->storedImage($original, 'dirty.jpg');
        $clean = $this->storedImage($this->plainJpeg(10, 10), 'other.jpg');
        $backupDir = sys_get_temp_dir().'/strip-backup-'.bin2hex(random_bytes(4));

        Artisan::call('app:product-image-strip-metadata');
        $dry = Artisan::output();
        self::assertStringContainsString('PRODUCT_IMAGE_STRIP_MODE=DRY_RUN', $dry);
        self::assertStringContainsString('IMAGE_ID='.$dirty->id.' HAS_METADATA', $dry);
        self::assertStringNotContainsString('IMAGE_ID='.$clean->id.' HAS_METADATA', $dry);
        self::assertStringContainsString('PRODUCT_IMAGE_STRIP_PENDING=1', $dry);
        self::assertSame($original, Storage::disk('public')->get($dirty->file_path));

        Artisan::call('app:product-image-strip-metadata', ['--apply' => true, '--backup-dir' => $backupDir]);
        $applied = Artisan::output();
        self::assertStringContainsString('PRODUCT_IMAGE_STRIP_MODE=APPLY', $applied);
        self::assertStringContainsString('PRODUCT_IMAGE_STRIP_STRIPPED=1', $applied);
        $after = Storage::disk('public')->get($dirty->file_path);
        self::assertStringNotContainsString('SECRETCAM', $after);
        self::assertSame(6, $this->orientationOf($after));
        self::assertSame($this->scanData($original), $this->scanData($after));
        self::assertSame($original, file_get_contents($backupDir.'/'.$dirty->file_path), 'backup is the untouched original');
        $row = $dirty->fresh();
        self::assertSame(hash('sha256', $original), $row->file_hash, 'file_hash is not changed by the command');
        self::assertSame(strlen($after), (int) $row->file_size);

        Artisan::call('app:product-image-strip-metadata', ['--apply' => true, '--backup-dir' => $backupDir]);
        self::assertStringContainsString('PRODUCT_IMAGE_STRIP_STRIPPED=0', Artisan::output());
        self::assertSame($after, Storage::disk('public')->get($dirty->file_path));
    }

    public function test_duplicate_upload_is_still_detected_after_the_command_really_stripped_the_file(): void
    {
        $bytes = $this->jpegWithExif(40, 20, 1);
        Sanctum::actingAs($this->admin, ['*']);
        $url = '/api/v1/admin/catalog/products/'.$this->product->id.'/images';
        $this->postJson($url, ['images' => [UploadedFile::fake()->createWithContent('same.jpg', $bytes)]])->assertStatus(201);

        // Put the metadata-carrying bytes back (as an older original would be), so the command has work to do.
        $image = $this->product->images()->firstOrFail();
        Storage::disk('public')->put($image->file_path, $bytes);
        Artisan::call('app:product-image-strip-metadata', ['--apply' => true, '--backup-dir' => sys_get_temp_dir().'/strip-b-'.bin2hex(random_bytes(4))]);
        self::assertStringContainsString('PRODUCT_IMAGE_STRIP_STRIPPED=1', Artisan::output());
        self::assertStringNotContainsString('SECRETCAM', Storage::disk('public')->get($image->file_path));

        $this->postJson($url, ['images' => [UploadedFile::fake()->createWithContent('same.jpg', $bytes)]])
            ->assertJsonPath('skipped_duplicate_count', 1);
        self::assertSame(1, $this->product->images()->count());
    }

    public function test_command_reports_oversize_and_missing_originals_as_skipped_not_failed(): void
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(8001, 8), null, 80);
        $this->storedImage((string) ob_get_clean(), 'too-big.jpg');
        $gone = $this->storedImage($this->jpegWithExif(10, 10, 1), 'gone.jpg');
        Storage::disk('public')->delete($gone->file_path);

        foreach ([[], ['--apply' => true, '--backup-dir' => sys_get_temp_dir().'/strip-c-'.bin2hex(random_bytes(4))]] as $options) {
            self::assertSame(0, Artisan::call('app:product-image-strip-metadata', $options));
            $output = Artisan::output();
            self::assertStringContainsString('PRODUCT_IMAGE_STRIP_SKIPPED_UNAVAILABLE=2', $output);
            self::assertStringContainsString('PRODUCT_IMAGE_STRIP_FAILED=0', $output);
        }
    }
}