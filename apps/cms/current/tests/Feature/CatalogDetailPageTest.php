<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class CatalogDetailPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    public function test_superadmin_can_open_product_detail_by_slug(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'dell-latitude-5440');

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        $response->assertOk()
            ->assertSee('Dell Latitude 5440')
            ->assertSee('SKU: DETAIL-1')
            ->assertSee('data-build16-product-detail-redesign="1"', false)
            ->assertSee('a1-cat-shell', false)
            ->assertDontSee('Poruči artikal');
    }

    public function test_detail_page_renders_legacy_image_url_without_reading_the_file(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'asus-tuf-gaming-a15-fa506iu');
        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'file_path' => 'uploads/products/asus.jpg',
            'storage_disk' => 'legacy',
            'original_filename' => 'asus.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'sort_order' => 10,
            'is_primary' => true,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        // The legacy file is shown through the signed, login-free route, so the
        // mobile app and e-mail can load the same address.
        $url = (string) ProductImage::query()->findOrFail($image->id)->url; // reloaded: DB defaults (rotation) are part of the version
        self::assertMatchesRegularExpression('~/media/p/'.$image->id.'/original\?v=[a-f0-9]{16}&s=[a-f0-9]{32}$~D', $url);
        $response->assertOk()->assertSee(e($url), false);
    }

    public function test_invalid_image_record_does_not_turn_product_detail_into_server_error(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'ram-memorija-ddr4-8gb-samsung-skhynix-micron');
        ProductImage::query()->create([
            'product_id' => $product->id,
            'file_path' => '../outside.jpg',
            'storage_disk' => 'public',
            'original_filename' => 'outside.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'sort_order' => 10,
            'is_primary' => true,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        $response->assertOk()->assertSee('Bez slike');
    }

    public function test_product_detail_renders_accessible_gallery_lightbox_zoom_and_swipe_controls(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'gallery-product');

        foreach (['front.jpg', 'side.jpg', 'detail.jpg'] as $index => $filename) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'file_path' => 'uploads/products/'.$filename,
                'storage_disk' => 'legacy',
                'original_filename' => $filename,
                'mime_type' => 'image/jpeg',
                'file_size' => 1024,
                'sort_order' => $index + 1,
                'is_primary' => $index === 0,
                'created_at' => now(),
            ]);
        }

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        $response->assertOk()
            ->assertSee('data-product-gallery', false)
            ->assertSee('data-product-lightbox', false)
            ->assertSee('data-gallery-thumbnail', false)
            ->assertSee('data-zoom-in', false)
            ->assertSee('data-zoom-out', false)
            ->assertSee('Prevuci prstom ili koristi strelice')
            ->assertSee('ArrowRight', false)
            ->assertSee('pointerup', false);
    }

    public function test_single_product_image_still_has_fullscreen_gallery(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'single-gallery-product');
        ProductImage::query()->create([
            'product_id' => $product->id,
            'file_path' => 'uploads/products/single.jpg',
            'storage_disk' => 'legacy',
            'original_filename' => 'single.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'sort_order' => 1,
            'is_primary' => true,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        $response->assertOk()
            ->assertSee('data-gallery-open', false)
            ->assertSee('data-product-lightbox', false)
            ->assertSee('1 / 1')
            ->assertDontSee('a1-cat-gal__arrow--next', false);
    }

    public function test_product_detail_is_product_only_after_variant_decommission(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'product-only-detail-product');

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        $response->assertOk()
            ->assertSee('SKU: DETAIL-1')
            ->assertDontSee('data-product-variant-picker', false)
            ->assertDontSee('product_variant_id', false)
            ->assertDontSee('variantMap', false);
    }

    public function test_superadmin_detail_renders_deferred_direct_sale_installment_builder(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'deferred-direct-sale-product');

        $response = $this->actingAs($user)->get('/catalog/'.$product->slug);

        $response->assertOk()
            ->assertSee('Odloženo plaćanje')
            ->assertSee('data-direct-sale-deferred-panel', false)
            ->assertSee('data-direct-sale-installment-count', false)
            ->assertSee('first_payment_method', false)
            ->assertSee('installments[0][amount_rsd]', false)
            ->assertSee('installments[0][due_at]', false)
            ->assertSee('data-ux-allow-multiple-submit', false);
    }
    public function test_unknown_slug_returns_not_found_instead_of_server_error(): void
    {
        $response = $this->actingAs($this->superadmin())->get('/catalog/nepostojeci-artikal');

        $response->assertNotFound();
    }

    public function test_back_links_keep_catalog_filters_sort_and_page(): void
    {
        $user = $this->superadmin();
        $product = $this->product($user, 'back-link-product');

        $this->actingAs($user)->get('/catalog?q=dell&sort=name&page=2&evil[]=x')->assertOk();

        $expected = e(route('catalog.index', ['q' => 'dell', 'sort' => 'name', 'page' => '2', 'evil' => ['x']]));
        $this->get('/catalog/'.$product->slug)->assertOk()->assertSee('href="'.$expected.'"', false);
        // The cart page is not available to every role, so its link is checked in the template.
        self::assertStringContainsString('lastQuerySessionKey', (string) file_get_contents(resource_path('views/cart/index.blade.php')));
    }

    public function test_back_query_keeps_only_plain_strings_and_never_builds_a_url(): void
    {
        $clean = \App\Http\Controllers\CatalogController::sanitizeBackQuery([
            'q' => 'dell',
            'next' => 'https://evil.example/',
            'obj' => [['nested' => 'x']],
            'long' => str_repeat('a', 201),
            5 => 'numeric-key',
        ]);

        // Values are plain strings that can only become query parameters of the internal route.
        self::assertSame(['q' => 'dell', 'next' => 'https://evil.example/'], $clean);
        $url = route('catalog.index', $clean);
        self::assertStringStartsWith(url('/catalog'), $url);
        self::assertSame(parse_url(url('/'), PHP_URL_HOST), parse_url($url, PHP_URL_HOST));
    }
    private function superadmin(): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'username' => 'detail-admin',
            'email' => 'detail-admin@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function product(User $user, string $slug): Product
    {
        return Product::query()->create([
            'sku' => 'DETAIL-1',
            'name' => match ($slug) {
                'dell-latitude-5440' => 'Dell Latitude 5440',
                'asus-tuf-gaming-a15-fa506iu' => 'ASUS TUF Gaming A15 FA506IU',
                default => 'RAM memorija DDR4 8GB',
            },
            'slug' => $slug,
            'price_amount' => 100,
            'price_currency' => 'EUR',
            'description' => 'Opis artikla',
            'stock_quantity' => 2,
            'status' => 'active',
            'created_by' => $user->id,
        ]);
    }
}
