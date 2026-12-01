<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Customer portal admin screens respect supplier scoping: an Administrator links, finds and lists only the
 * orders he supplies; a SuperAdministrator keeps full access. Every negative assertion is paired with a
 * positive control on the same actor, customer and route, so a 404 from a disabled module, a missing
 * permission or a wrong URL cannot pass for the supplier check. Author: Ald1n <https://ald1n.com>
 */
final class CustomerPortalSupplierScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $adminA;
    private User $adminB;
    private User $customer;
    private User $otherBuyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->super = $this->person('superadmin');
        $this->adminA = $this->person('admin');
        $this->adminB = $this->person('admin');
        $this->customer = $this->person('user');
        $this->otherBuyer = $this->person('user');
    }

    public function test_api_admin_links_own_order_but_not_another_suppliers_order(): void
    {
        $own = $this->order($this->otherBuyer, $this->adminA, 'PSS-A-LINK');
        $foreign = $this->order($this->otherBuyer, $this->adminB, 'PSS-B-LINK');
        $url = '/api/v1/admin/customer-portal/users/'.$this->customer->id.'/orders/link';
        Sanctum::actingAs($this->adminA, ['*']);

        // Positive control: same actor, customer, route and payload shape.
        $this->postJson($url, $this->linkPayload($own))->assertOk()->assertJsonPath('data.changed', true);
        self::assertSame((int) $this->customer->id, (int) $own->fresh()->user_id);

        $this->postJson($url, $this->linkPayload($foreign))->assertNotFound();
        self::assertSame((int) $this->otherBuyer->id, (int) $foreign->fresh()->user_id);
        $this->assertDatabaseHas('portal_order_link_history', ['order_id' => $own->id]);
        $this->assertDatabaseMissing('portal_order_link_history', ['order_id' => $foreign->id]);
    }

    public function test_web_admin_links_own_order_but_not_another_suppliers_order(): void
    {
        $own = $this->order($this->otherBuyer, $this->adminA, 'PSS-A-WEB');
        $foreign = $this->order($this->otherBuyer, $this->adminB, 'PSS-B-WEB');
        $url = route('admin.customer-portal.users.orders.link', $this->customer);

        $this->actingAs($this->adminA)->post($url, $this->linkPayload($own, '1'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame((int) $this->customer->id, (int) $own->fresh()->user_id);

        $this->post($url, $this->linkPayload($foreign, '1'))->assertNotFound();
        self::assertSame((int) $this->otherBuyer->id, (int) $foreign->fresh()->user_id);
        $this->assertDatabaseMissing('portal_order_link_history', ['order_id' => $foreign->id]);
    }

    public function test_superadmin_links_any_suppliers_order(): void
    {
        $foreign = $this->order($this->otherBuyer, $this->adminB, 'PSS-B-SUPER');
        Sanctum::actingAs($this->super, ['*']);

        $this->postJson('/api/v1/admin/customer-portal/users/'.$this->customer->id.'/orders/link', $this->linkPayload($foreign))
            ->assertOk()->assertJsonPath('data.changed', true);
        self::assertSame((int) $this->customer->id, (int) $foreign->fresh()->user_id);
    }

    public function test_api_detail_scopes_order_search_and_customer_orders_to_the_supplier(): void
    {
        $this->seedDetailOrders();
        $url = '/api/v1/admin/customer-portal/users/'.$this->customer->id.'?order_q=PSS-';

        Sanctum::actingAs($this->adminA, ['*']);
        $a = $this->getJson($url)->assertOk();
        self::assertSame(['PSS-A-OTHER', 'PSS-A-OWNED'], $this->numbers($a->json('data.order_search')));
        self::assertSame(['PSS-A-OWNED'], $this->numbers($a->json('data.orders')));

        Sanctum::actingAs($this->super, ['*']);
        $s = $this->getJson($url)->assertOk();
        self::assertSame(['PSS-A-OTHER', 'PSS-A-OWNED', 'PSS-B-OTHER', 'PSS-B-OWNED'], $this->numbers($s->json('data.order_search')));
        self::assertSame(['PSS-A-OWNED', 'PSS-B-OWNED'], $this->numbers($s->json('data.orders')));
    }

    public function test_web_detail_scopes_order_search_and_customer_orders_to_the_supplier(): void
    {
        $this->seedDetailOrders();
        $url = route('admin.customer-portal.users.show', ['user' => $this->customer, 'order_q' => 'PSS-']);

        $this->actingAs($this->adminA)->get($url)->assertOk()
            ->assertSee('PSS-A-OWNED')->assertSee('PSS-A-OTHER')
            ->assertDontSee('PSS-B-OWNED')->assertDontSee('PSS-B-OTHER');

        $this->actingAs($this->super)->get($url)->assertOk()
            ->assertSee('PSS-A-OWNED')->assertSee('PSS-A-OTHER')
            ->assertSee('PSS-B-OWNED')->assertSee('PSS-B-OTHER');
    }

    public function test_unlinked_buyers_are_scoped_to_the_supplier(): void
    {
        $this->order(null, $this->adminA, 'PSS-A-GUEST', ['shipping_full_name' => 'Gost Dobavljaca A']);
        $this->order(null, $this->adminB, 'PSS-B-GUEST', ['shipping_full_name' => 'Gost Dobavljaca B']);
        $url = '/api/v1/admin/customer-portal/unlinked-buyers?q=PSS-';

        Sanctum::actingAs($this->adminA, ['*']);
        $a = $this->getJson($url)->assertOk();
        self::assertSame(['PSS-A-GUEST'], $this->numbers($a->json('data'), 'number'));
        self::assertSame('Gost Dobavljaca A', $a->json('data.0.name'));

        Sanctum::actingAs($this->adminB, ['*']);
        self::assertSame(['PSS-B-GUEST'], $this->numbers($this->getJson($url)->assertOk()->json('data'), 'number'));

        Sanctum::actingAs($this->super, ['*']);
        self::assertSame(['PSS-A-GUEST', 'PSS-B-GUEST'], $this->numbers($this->getJson($url)->assertOk()->json('data'), 'number'));
    }

    private function seedDetailOrders(): void
    {
        $this->order($this->customer, $this->adminA, 'PSS-A-OWNED');
        $this->order($this->customer, $this->adminB, 'PSS-B-OWNED');
        $this->order($this->otherBuyer, $this->adminA, 'PSS-A-OTHER');
        $this->order($this->otherBuyer, $this->adminB, 'PSS-B-OTHER');
    }

    /** @return array<string,mixed> */
    private function linkPayload(Order $order, bool|string $confirm = true): array
    {
        // confirm_reassign is set so the request reaches the ownership rewrite instead of stopping at the 422.
        return ['order_id' => $order->id, 'reason' => 'Test povezivanja porudzbine', 'confirm_reassign' => $confirm];
    }

    /**
     * @param mixed $rows
     * @return list<string>
     */
    private function numbers(mixed $rows, string $key = 'order_number'): array
    {
        self::assertIsArray($rows);

        return collect($rows)->pluck($key)->map(static fn ($n): string => (string) $n)->sort()->values()->all();
    }

    private function person(string $role): User
    {
        static $n = 0;
        $n++;

        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => 'pss-'.$role.'-'.$n, 'email' => 'pss-'.$role.'-'.$n.'@example.test',
            'password_hash' => Hash::make('TestOnlyPSS!'), 'status' => 'active',
        ]);
    }

    /** @param array<string,mixed> $over */
    private function order(?User $buyer, User $supplier, string $number, array $over = []): Order
    {
        return Order::query()->create(array_merge([
            'source_system' => 'laravel', 'order_number' => $number, 'user_id' => $buyer?->id, 'supplier_user_id' => $supplier->id,
            'supplier_name_snapshot' => $supplier->displayName(), 'status' => 'new',
            'payment_method' => 'cash_on_delivery', 'payment_status' => 'pending',
            'shipping_full_name' => 'Synthetic Customer', 'shipping_address' => 'Test street 1',
            'shipping_city' => 'Test', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 1000, 'paid_total_rsd' => 0,
        ], $over));
    }
}
