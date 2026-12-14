<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ProductInlineUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_admin_updates_price_and_stock_with_audit_and_stock_movement(): void
    {
        $admin = $this->user('admin', 'inline-admin');
        $product = $this->product($admin);

        $response = $this->actingAs($admin)->patchJson($this->url($product), [
            'price_amount' => '149,50', 'price_currency' => 'RSD', 'stock_quantity' => 7, 'version' => $this->version($product),
        ]);

        $response->assertOk()->assertJsonPath('price_amount', '149.50')->assertJsonPath('price_currency', 'RSD')
            ->assertJsonPath('stock_quantity', 7)->assertJsonPath('product_id', $product->id);
        $fresh = $product->fresh();
        self::assertSame('149.50', (string) $fresh->price_amount);
        self::assertSame('RSD', $fresh->price_currency);
        self::assertSame(7, $fresh->stock_quantity);
        self::assertSame(1, StockMovement::query()->where('product_id', $product->id)->where('source', 'product_edit')->where('quantity_change', 5)->count());
        self::assertDatabaseHas('audit_logs', ['action' => 'product.updated']);
    }

    public function test_price_only_update_leaves_stock_and_writes_no_movement(): void
    {
        $admin = $this->user('admin', 'inline-price');
        $product = $this->product($admin);

        $this->actingAs($admin)->patchJson($this->url($product), ['price_amount' => 20, 'version' => $this->version($product)])
            ->assertOk()->assertJsonPath('stock_quantity', 2)->assertJsonPath('price_currency', 'EUR');

        self::assertSame(0, StockMovement::query()->where('product_id', $product->id)->count());
    }

    public function test_validation_rejects_bad_values(): void
    {
        $admin = $this->user('admin', 'inline-invalid');
        $product = $this->product($admin);
        $version = $this->version($product);

        foreach ([
            ['price_amount' => -1, 'version' => $version],
            ['price_amount' => 0, 'version' => $version],
            ['price_amount' => 10, 'price_currency' => 'USD', 'version' => $version],
            ['stock_quantity' => -1, 'version' => $version],
            ['version' => $version],
        ] as $payload) {
            $this->actingAs($admin)->patchJson($this->url($product), $payload)->assertStatus(422);
        }

        self::assertSame('100.00', (string) $product->fresh()->price_amount);
        self::assertSame(2, $product->fresh()->stock_quantity);
    }

    public function test_stale_version_is_rejected(): void
    {
        $admin = $this->user('admin', 'inline-stale');
        $product = $this->product($admin);

        $this->actingAs($admin)->patchJson($this->url($product), ['price_amount' => 30, 'version' => $this->version($product) - 60])
            ->assertStatus(409);

        self::assertSame('100.00', (string) $product->fresh()->price_amount);
    }

    public function test_subagent_is_forbidden(): void
    {
        $owner = $this->user('admin', 'inline-owner');
        $product = $this->product($owner);
        $subagent = $this->user('user', 'inline-subagent');

        $this->actingAs($subagent)->patchJson($this->url($product), ['price_amount' => 1, 'version' => $this->version($product)])
            ->assertForbidden();

        self::assertSame('100.00', (string) $product->fresh()->price_amount);
    }

    public function test_admin_cannot_update_product_of_another_admin(): void
    {
        $owner = $this->user('admin', 'inline-owner-2');
        $other = $this->user('admin', 'inline-other');
        $product = $this->product($owner);

        $this->actingAs($other)->patchJson($this->url($product), ['price_amount' => 1, 'version' => $this->version($product)])
            ->assertForbidden();
    }

    private function url(Product $product): string
    {
        return '/admin/catalog/'.$product->id.'/inline';
    }

    private function version(Product $product): int
    {
        return (int) $product->fresh()->updated_at->getTimestamp();
    }

    private function user(string $role, string $username): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => $username,
            'email' => $username.'@test.local',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function product(User $creator): Product
    {
        return Product::query()->create([
            'sku' => 'INLINE-'.$creator->id,
            'name' => 'Inline artikal',
            'slug' => 'inline-'.$creator->id,
            'price_amount' => 100,
            'price_currency' => 'EUR',
            'description' => 'Opis artikla',
            'stock_quantity' => 2,
            'low_stock_threshold' => 1,
            'status' => 'active',
            'created_by' => $creator->id,
            'updated_by' => $creator->id,
        ]);
    }
}
