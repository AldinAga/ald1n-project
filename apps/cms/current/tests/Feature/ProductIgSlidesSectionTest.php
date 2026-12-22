<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Product, ProductImage, Role, User, UserGroup};
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Storage};
use Tests\TestCase;

/**
 * UI contract of the "Instagram slajdovi" section on the product screen.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class ProductIgSlidesSectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
    }

    public function test_editor_gets_a_closed_section_with_lazy_slides_downloads_and_copy(): void
    {
        $owner = $this->user('ig-super', 'superadmin');
        $product = $this->product($owner, 'ok');

        $html = (string) $this->actingAs($owner)->get(route('catalog.show', ['slug' => $product->slug]))->assertOk()->getContent();

        self::assertStringContainsString('<details class="a1-card a1-cat-ig" data-ig-slides>', $html);
        self::assertStringContainsString('src="/ig/IG-OK/1.jpg" width="216" height="270" loading="lazy"', $html);
        self::assertStringContainsString('download="IG-OK-1.jpg"', $html);
        self::assertStringContainsString('data-ig-slides-copy', $html);
        self::assertStringNotContainsString('data-ig-slides-reason', $html);
        $view = (string) file_get_contents(resource_path('views/partials/product-ig-slides.blade.php'));
        self::assertSame(substr_count($view, '<script'), substr_count($view, '<script nonce="{{ request()->attributes->get(\'_csp_nonce\') }}">'));
    }

    public function test_ineligible_product_shows_the_reason_instead_of_slides(): void
    {
        $owner = $this->user('ig-super', 'superadmin');
        $product = $this->product($owner, 'draft', 'draft');

        $this->actingAs($owner)->get(route('catalog.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('Artikal nije aktivan.')
            ->assertDontSee('/ig/IG-DRAFT/', false)
            ->assertDontSee('data-ig-slides-copy', false);
    }

    public function test_subagent_and_guest_do_not_get_the_section(): void
    {
        UserGroup::query()->whereKey(1)->update(['category_access_mode' => 'all', 'status' => 'active']);
        $product = $this->product($this->user('ig-super', 'superadmin'), 'ok');
        $url = route('catalog.show', ['slug' => $product->slug]);

        $this->get($url)->assertRedirect();
        $this->actingAs($this->user('ig-agent', 'user'))->get($url)
            ->assertOk()
            ->assertDontSee('data-ig-slides', false)
            ->assertDontSee('/ig/IG-OK/', false);
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username,
            'email' => $username.'@example.test',
            'password_hash' => Hash::make('Ig-Fake-Only-Not-Production!'),
            'status' => 'active',
        ]);
    }

    private function product(User $owner, string $suffix, string $status = 'active'): Product
    {
        $product = Product::query()->create([
            'created_by' => $owner->id, 'sku' => 'IG-'.strtoupper($suffix), 'slug' => 'ig-'.$suffix,
            'name' => 'Dell Latitude '.$suffix, 'description' => 'Synthetic', 'price_amount' => 199,
            'price_currency' => 'EUR', 'stock_quantity' => 2, 'status' => $status,
        ]);
        $path = 'products/'.$product->id.'/p1.jpg';
        ob_start();
        imagejpeg(imagecreatetruecolor(320, 240), null, 80);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        ProductImage::query()->create([
            'product_id' => $product->id, 'storage_disk' => 'public', 'file_path' => $path, 'original_filename' => 'p1.jpg',
            'mime_type' => 'image/jpeg', 'file_size' => 1000, 'file_hash' => hash('sha256', $path), 'sort_order' => 1,
            'is_primary' => true, 'created_at' => now(),
        ]);

        return $product;
    }
}
