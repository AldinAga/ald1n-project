<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class CatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_catalog_managers_can_filter_articles_by_their_own_author_id(): void
    {
        $admin = User::factory()->create(['role_id' => Role::query()->where('slug', 'admin')->valueOrFail('id')]);
        $superadmin = User::factory()->create(['role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id')]);
        $adminProduct = $this->product('admin-product', 'Artikal administratora', $admin->id);
        $superadminProduct = $this->product('superadmin-product', 'Artikal superadministratora', $superadmin->id);

        $this->actingAs($admin)->get('/catalog')
            ->assertOk()
            ->assertSee($adminProduct->name)
            ->assertSee($superadminProduct->name)
            ->assertSee('name="ownership"', false)
            ->assertSee('Moji artikli')
            ->assertDontSee('<option value="unassigned"', false);

        $this->get('/catalog?ownership=mine')
            ->assertOk()
            ->assertSee($adminProduct->name)
            ->assertDontSee($superadminProduct->name)
            ->assertSee('Ukloni filter: Vlasništvo: Moji artikli');

        $this->get('/admin/catalog/'.$superadminProduct->id.'/edit')->assertNotFound();

        $this->actingAs($superadmin)->get('/catalog')
            ->assertOk()
            ->assertSee($adminProduct->name)
            ->assertSee($superadminProduct->name)
            ->assertSee('name="ownership"', false)
            ->assertSee('<option value="unassigned"', false);

        $this->get('/catalog?ownership=mine')
            ->assertOk()
            ->assertSee($superadminProduct->name)
            ->assertDontSee($adminProduct->name);
    }

    public function test_catalog_ignores_array_ownership_filter(): void
    {
        $admin = User::factory()->create(['role_id' => Role::query()->where('slug', 'admin')->valueOrFail('id')]);
        $author = User::factory()->create(['role_id' => $admin->role_id]);
        $ownProduct = $this->product('own-product', 'Sopstveni artikal', $admin->id);
        $otherProduct = $this->product('other-product', 'Artikal drugog autora', $author->id);

        $this->actingAs($admin)->get('/catalog?ownership[]=x')
            ->assertOk()
            ->assertSee($ownProduct->name)
            ->assertSee($otherProduct->name)
            ->assertDontSee('Ukloni filter: Vlasništvo:');
    }

    public function test_catalog_viewer_without_manage_permission_cannot_filter_by_author(): void
    {
        $group = UserGroup::query()->create([
            'name' => 'Pregled kataloga', 'slug' => 'pregled-kataloga', 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true,
        ]);
        $catalogPermission = DB::table('permissions')->where('slug', 'catalog.view')->value('id');
        DB::table('user_group_permissions')->insert(['group_id' => $group->id, 'permission_id' => $catalogPermission, 'created_at' => now()]);
        $viewer = $this->user($group);
        $other = User::factory()->create();
        $ownProduct = $this->product('viewer-product', 'Artikal posmatrača', $viewer->id);
        $otherProduct = $this->product('other-product', 'Artikal drugog autora', $other->id);

        $this->actingAs($viewer)->get('/catalog?ownership=mine')
            ->assertOk()
            ->assertSee($ownProduct->name)
            ->assertSee($otherProduct->name)
            ->assertDontSee('name="ownership"', false)
            ->assertDontSee('Moji artikli');
    }

    public function test_admin_can_read_but_cannot_update_or_archive_another_authors_draft_or_inactive_product(): void
    {
        $admin = User::factory()->create(['role_id' => Role::query()->where('slug', 'admin')->valueOrFail('id')]);
        $author = User::factory()->create(['role_id' => $admin->role_id]);
        self::assertTrue($admin->can('catalog.manage_products'));
        $this->actingAs($admin);

        foreach (['draft' => 'Tuđi nacrt artikla', 'inactive' => 'Tuđi neaktivan artikal'] as $status => $name) {
            $product = $this->product('other-'.$status, $name, $author->id, $status);

            // Drafts and inactive articles are listed under "Svi artikli" only.
            $this->get('/catalog?view=all')->assertOk()->assertSee($product->name);
            $this->get('/catalog/'.$product->slug)->assertOk()->assertSee($product->name);

            $this->put(route('admin.products.update', $product), [
                'sku' => $product->sku,
                'name' => 'Pokušaj izmene tuđeg artikla',
                'price_amount' => $product->price_amount,
                'price_currency' => $product->price_currency,
                'description' => $product->description,
                'stock_quantity' => $product->stock_quantity,
                'low_stock_threshold' => 0,
                'status' => $status,
            ])->assertForbidden();
            // Kontroler za arhiviranje odbija zahtev za tuđi artikal odgovorom 404.
            $this->delete(route('admin.products.archive', $product))->assertNotFound();

            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'name' => $name,
                'status' => $status,
                'deleted_at' => null,
            ]);
        }
    }

    public function test_admin_cannot_see_another_authors_archived_product_in_catalog_or_archive(): void
    {
        $admin = User::factory()->create(['role_id' => Role::query()->where('slug', 'admin')->valueOrFail('id')]);
        $author = User::factory()->create(['role_id' => $admin->role_id]);
        $archived = $this->product('other-archived', 'Tuđi arhivirani artikal', $author->id, 'archived');
        $ownArchived = $this->product('own-archived', 'Sopstveni arhivirani artikal', $admin->id, 'archived');

        $this->actingAs($admin)->get('/catalog')
            ->assertOk()
            ->assertDontSee($archived->name)
            ->assertDontSee($ownArchived->name);
        $this->get('/catalog/'.$archived->slug)->assertNotFound();
        $this->get(route('admin.products.archived'))
            ->assertOk()
            ->assertSee($ownArchived->name)
            ->assertDontSee($archived->name);
    }

    public function test_selected_parent_category_includes_children_and_optional_uncategorized_products(): void
    {
        $group = UserGroup::query()->create([
            'name' => 'Ograničena grupa',
            'slug' => 'ogranicena-grupa',
            'status' => 'active',
            'category_access_mode' => 'selected',
            'include_uncategorized' => true,
        ]);
        $catalogPermission = DB::table('permissions')->where('slug', 'catalog.view')->value('id');
        DB::table('user_group_permissions')->insert(['group_id' => $group->id, 'permission_id' => $catalogPermission, 'created_at' => now()]);

        $parent = $this->category('Racunari', null);
        $child = $this->category('Laptopovi', $parent->id);
        $outside = $this->category('Telefoni', null);
        DB::table('user_group_categories')->insert(['group_id' => $group->id, 'category_id' => $parent->id, 'created_at' => now()]);

        $user = $this->user($group);
        $visible = $this->product('visible', 'Vidljiv laptop', $user->id);
        $visible->categories()->attach($child->id);
        $hidden = $this->product('hidden', 'Skriven telefon', $user->id);
        $hidden->categories()->attach($outside->id);
        $uncategorized = $this->product('uncategorized', 'Bez kategorije', $user->id);
        $response = $this->actingAs($user)->get('/catalog');

        $response->assertOk()->assertSee('Vidljiv laptop')->assertSee('Bez kategorije')->assertDontSee('Skriven telefon');
    }

    public function test_user_without_price_permission_does_not_receive_price_from_api(): void
    {
        $group = UserGroup::query()->create([
            'name' => 'Bez cena', 'slug' => 'bez-cena', 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true,
        ]);
        $catalogPermission = DB::table('permissions')->where('slug', 'catalog.view')->value('id');
        DB::table('user_group_permissions')->insert(['group_id' => $group->id, 'permission_id' => $catalogPermission, 'created_at' => now()]);
        $user = $this->user($group);
        $product = $this->product('api-product', 'API proizvod', $user->id);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/products/'.$product->slug);

        $response->assertOk()->assertJsonPath('data.name', 'API proizvod')->assertJsonMissingPath('data.price');
        $response->assertJsonPath('data.commission_eur', 10);
    }

    private function user(UserGroup $group): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'),
            'user_group_id' => $group->id,
            'username' => 'group-'.$group->id,
            'email' => 'group-'.$group->id.'@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function category(string $name, ?int $parentId): Category
    {
        return Category::query()->create([
            'parent_id' => $parentId,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'status' => 'active',
        ]);
    }

    private function product(string $slug, string $name, int $createdBy, string $status = 'active'): Product
    {
        return Product::query()->create([
            'sku' => strtoupper($slug),
            'name' => $name,
            'slug' => $slug,
            'price_amount' => 100,
            'price_currency' => 'EUR',
            'description' => 'Opis',
            'stock_quantity' => 2,
            'status' => $status,
            'deleted_at' => $status === 'archived' ? now() : null,
            'created_by' => $createdBy,
        ]);
    }
}
