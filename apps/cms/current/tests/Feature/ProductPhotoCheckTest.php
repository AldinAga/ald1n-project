<?php

declare(strict_types=1);

// Author: Ald1n <https://ald1n.com>

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductImageService;
use App\Support\ProductPhotoWarnings;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ProductPhotoCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
    }

    public function test_guest_and_subagent_cannot_open_the_screen(): void
    {
        $this->get(route('admin.products.photo-check'))->assertRedirect(route('login'));
        $this->actingAs($this->user('user', 'photo-sub'))->get(route('admin.products.photo-check'))->assertForbidden();
    }

    public function test_administrator_sees_only_own_active_in_stock_products(): void
    {
        $admin = $this->user('admin', 'photo-admin');
        $other = $this->user('admin', 'photo-other');
        $this->product($admin, 'PC-OWN');
        $this->product($admin, 'PC-SOLD', ['stock_quantity' => 0]);
        $this->product($admin, 'PC-DRAFT', ['status' => 'draft']);
        $foreign = $this->product($other, 'PC-FOREIGN', [], [[800, 600], [800, 600]]);

        $this->actingAs($admin)->get(route('admin.products.photo-check'))->assertOk()
            ->assertSee('PC-OWN')->assertDontSee('PC-SOLD')->assertDontSee('PC-DRAFT')->assertDontSee('PC-FOREIGN');
        $this->actingAs($this->user('superadmin', 'photo-super'))->get(route('admin.products.photo-check'))->assertOk()
            ->assertSee('PC-OWN')->assertSee('PC-FOREIGN');

        $second = $foreign->images->last();
        $this->actingAs($admin)->patch(route('admin.products.images.primary', [$foreign, $second]))->assertNotFound();
        self::assertFalse($second->refresh()->is_primary);
    }

    public function test_screenshot_rule(): void
    {
        self::assertTrue(ProductPhotoWarnings::looksLikeScreenshot(1366, 768, 60_000));
        self::assertFalse(ProductPhotoWarnings::looksLikeScreenshot(1366, 768, 400_000), 'A large file is a photo.');
        self::assertFalse(ProductPhotoWarnings::looksLikeScreenshot(1600, 1200, 60_000), '4:3');
        self::assertFalse(ProductPhotoWarnings::looksLikeScreenshot(1200, 1600, 60_000), '3:4');
        self::assertFalse(ProductPhotoWarnings::looksLikeScreenshot(1000, 1000, 30_000), 'Square');
    }

    public function test_warning_filter_keeps_only_flagged_products(): void
    {
        $admin = $this->user('admin', 'photo-filter');
        $this->product($admin, 'PC-CLEAN', [], [[800, 600], [800, 600]]);
        $this->product($admin, 'PC-SCREEN', [], [[1366, 768], [800, 600]]);
        $this->product($admin, 'PC-SINGLE');

        $this->actingAs($admin)->get(route('admin.products.photo-check', ['warnings' => 1, 'page' => 9]))->assertOk()
            ->assertSee('PC-SCREEN')->assertSee('Liči na snimak ekrana')
            ->assertSee('PC-SINGLE')->assertSee('Samo jedna fotografija')
            ->assertDontSee('PC-CLEAN');
    }

    public function test_a_primary_photo_that_cannot_go_on_a_slide_is_flagged(): void
    {
        $product = $this->product($this->user('admin', 'photo-slide'), 'PC-BIG', [], [[800, 600], [800, 600]]);
        self::assertSame([], ProductPhotoWarnings::of($product));

        config(['ig_slides.max_source_pixels' => 1000]); // the display copy is over the limit too
        self::assertSame(['Glavna fotografija ne može na slajd'], ProductPhotoWarnings::of($product->fresh('images')));
    }

    public function test_thumbnail_action_sets_the_primary_photo_and_is_audited(): void
    {
        $admin = $this->user('admin', 'photo-set');
        $product = $this->product($admin, 'PC-SET', [], [[800, 600], [800, 600]]);
        [$first, $second] = $product->images->all();

        $this->actingAs($admin)->get(route('admin.products.photo-check'))->assertOk()
            ->assertSee('action="'.route('admin.products.images.primary', [$product, $second]).'"', false);
        $this->actingAs($admin)->from(route('admin.products.photo-check'))
            ->patch(route('admin.products.images.primary', [$product, $second]))
            ->assertRedirect(route('admin.products.photo-check'));

        self::assertTrue($second->refresh()->is_primary);
        self::assertFalse($first->refresh()->is_primary);
        self::assertDatabaseHas('audit_logs', ['action' => 'product.image.primary']);
    }

    private function user(string $role, string $name): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $name,
            'email' => $name.'@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    /**
     * @param array<string,mixed> $attributes
     * @param list<array{0:int,1:int}> $photos
     */
    private function product(User $owner, string $sku, array $attributes = [], array $photos = [[800, 600]]): Product
    {
        $product = Product::query()->create($attributes + [
            'sku' => $sku, 'name' => $sku, 'slug' => strtolower($sku), 'price_amount' => 1, 'price_currency' => 'EUR',
            'description' => 'Opis', 'stock_quantity' => 1, 'status' => 'active', 'created_by' => $owner->id,
        ]);
        $files = [];
        foreach ($photos as $index => [$width, $height]) {
            $files[] = UploadedFile::fake()->image($sku.'-'.$index.'.jpg', $width, $height);
        }
        app(ProductImageService::class)->upload($product, $files);

        return $product->load('images');
    }
}
