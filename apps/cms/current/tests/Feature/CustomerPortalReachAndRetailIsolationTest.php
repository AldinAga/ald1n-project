<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Permission;
use App\Models\PortalConversation;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\OrderVersionService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Customer portal: CRM notes and the customer detail follow the same reach as an invitation, conversations tied to an
 * order outside the actor's scope stay hidden, and a public retail order is never moved to a portal account.
 * Every refusal is paired with a positive control on the same route and actor. Author: Ald1n <https://ald1n.com>
 */
final class CustomerPortalReachAndRetailIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $adminA;
    private User $adminB;
    private User $plain;
    private User $reserved;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->super = $this->person('superadmin', 'ra-super');
        $this->adminA = $this->person('admin', 'ra-admin-a');
        $this->adminB = $this->person('admin', 'ra-admin-b');
        $this->plain = $this->member('ra-plain', $this->group('ra-plain-group', ['catalog.view']));
        $this->reserved = $this->member('ra-reserved', $this->group('ra-reserved-group', ['system.manage_users']));
    }

    /** @return array<string,array{string}> */
    public static function transports(): array
    {
        return ['web' => ['web'], 'api' => ['api']];
    }

    public function test_crm_note_is_refused_for_a_customer_above_the_actors_reach(): void
    {
        $url = '/api/v1/admin/customer-portal/users/%d/crm-notes';
        Sanctum::actingAs($this->adminA, ['*']);

        $this->postJson(sprintf($url, $this->plain->id), ['body' => 'Dozvoljena napomena'])->assertCreated();
        $this->postJson(sprintf($url, $this->reserved->id), ['body' => 'Napomena iznad dosega'])->assertForbidden();
        $this->assertDatabaseMissing('customer_crm_notes', ['user_id' => $this->reserved->id]);
        $this->assertDatabaseHas('customer_crm_notes', ['user_id' => $this->plain->id]);

        Sanctum::actingAs($this->super, ['*']);
        $this->postJson(sprintf($url, $this->reserved->id), ['body' => 'Napomena SuperAdministratora'])->assertCreated();
    }

    #[DataProvider('transports')]
    public function test_customer_detail_is_refused_for_a_customer_above_the_actors_reach(string $transport): void
    {
        $this->detail($transport, $this->adminA, $this->plain)->assertOk();
        $this->detail($transport, $this->adminA, $this->reserved)->assertForbidden();
        $this->detail($transport, $this->super, $this->reserved)->assertOk();
    }

    public function test_api_detail_hides_conversations_tied_to_orders_outside_the_actors_scope(): void
    {
        $this->conversations();
        $own = $this->detail('api', $this->adminA, $this->plain)->assertOk();

        self::assertSame(['Opsta', 'Porudzbina A'], $this->subjects($own->json('data.conversations')));
        self::assertSame(2, $own->json('data.customer_360.summary.open_conversations_count'));
        $timeline = collect($own->json('data.customer_360.timeline'))->where('type', 'conversation')->pluck('title')->sort()->values()->all();
        self::assertSame(['Opsta', 'Porudzbina A'], $timeline);

        $all = $this->detail('api', $this->super, $this->plain)->assertOk();
        self::assertSame(['Opsta', 'Porudzbina A', 'Porudzbina B'], $this->subjects($all->json('data.conversations')));
        self::assertSame(3, $all->json('data.customer_360.summary.open_conversations_count'));
    }

    public function test_web_detail_hides_conversations_tied_to_orders_outside_the_actors_scope(): void
    {
        $this->conversations();

        $this->detail('web', $this->adminA, $this->plain)->assertOk()
            ->assertSee('Porudzbina A')->assertSee('Opsta')->assertDontSee('Porudzbina B');
        $this->detail('web', $this->super, $this->plain)->assertOk()->assertSee('Porudzbina B');
    }

    #[DataProvider('transports')]
    public function test_portal_index_hides_conversations_tied_to_orders_outside_the_actors_scope(string $transport): void
    {
        $this->conversations();
        $path = $transport === 'api' ? '/api/v1/admin/customer-portal' : '/admin/customer-portal';

        $own = $this->open($transport, $this->adminA, $path)->assertOk();
        $all = $this->open($transport, $this->super, $path)->assertOk();
        if ($transport === 'api') {
            self::assertSame(['Opsta', 'Porudzbina A'], $this->subjects($own->json('data.conversations')));
            self::assertSame(['Opsta', 'Porudzbina A', 'Porudzbina B'], $this->subjects($all->json('data.conversations')));

            return;
        }
        $own->assertSee('Porudzbina A')->assertDontSee('Porudzbina B');
        $all->assertSee('Porudzbina B');
    }

    #[DataProvider('transports')]
    public function test_a_public_retail_order_is_not_linked_to_a_portal_account(string $transport): void
    {
        $buyer = $this->member('ra-buyer', $this->group('ra-buyer-group', ['catalog.view']));
        $retail = $this->order($buyer, $this->adminA, 'RA-RETAIL', ['sales_channel' => 'public_retail']);
        $normal = $this->order($buyer, $this->adminA, 'RA-NORMAL');

        // Positive control: same actor, customer and payload shape, an ordinary order.
        $linked = $this->link($transport, $this->adminA, $normal);
        $transport === 'api' ? $linked->assertOk() : $linked->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame((int) $this->plain->id, (int) $normal->fresh()->user_id);

        // The SuperAdministrator is refused too: the isolation does not depend on the actor.
        foreach ([$this->adminA, $this->super] as $actor) {
            $refused = $this->link($transport, $actor, $retail);
            $transport === 'api' ? $refused->assertStatus(422)->assertJsonValidationErrors('order_id') : $refused->assertSessionHasErrors('order_id');
            self::assertSame((int) $buyer->id, (int) $retail->fresh()->user_id);
            $this->assertDatabaseMissing('portal_order_link_history', ['order_id' => $retail->id]);
        }
    }

    public function test_a_public_retail_order_cannot_be_amended_by_its_account(): void
    {
        $versions = app(OrderVersionService::class);
        $ordinary = $this->order($this->plain, $this->adminA, 'RA-AMEND-OK');
        $retail = $this->order($this->plain, $this->adminA, 'RA-AMEND-RETAIL', ['sales_channel' => 'public_retail']);
        $direct = $this->order($this->plain, $this->adminA, 'RA-AMEND-DIRECT', ['sales_channel' => 'direct_sale']);

        self::assertTrue($versions->canCustomerAmend($ordinary, $this->plain), 'positive control');
        self::assertFalse($versions->canCustomerAmend($retail, $this->plain));
        self::assertFalse($versions->canCustomerAmend($direct, $this->plain));
    }

    private function conversations(): void
    {
        $a = $this->order($this->plain, $this->adminA, 'RA-CONV-A');
        $b = $this->order($this->plain, $this->adminB, 'RA-CONV-B');
        foreach ([['Porudzbina A', $a->id], ['Porudzbina B', $b->id], ['Opsta', null]] as [$subject, $orderId]) {
            PortalConversation::query()->create([
                'user_id' => $this->plain->id, 'order_id' => $orderId, 'assigned_to' => null,
                'created_by' => $this->plain->id, 'subject' => $subject, 'status' => 'waiting_staff',
                'priority' => 'normal', 'last_message_at' => now(),
            ]);
        }
    }

    /** @return list<string> */
    private function subjects(mixed $rows): array
    {
        self::assertIsArray($rows);

        return collect($rows)->pluck('subject')->map(static fn ($s): string => (string) $s)->sort()->values()->all();
    }

    private function detail(string $transport, User $actor, User $customer): TestResponse
    {
        return $this->open($transport, $actor, ($transport === 'api' ? '/api/v1' : '').'/admin/customer-portal/users/'.$customer->id);
    }

    private function open(string $transport, User $actor, string $path): TestResponse
    {
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $this->getJson($path);
        }

        return $this->actingAs($actor)->get($path);
    }

    private function link(string $transport, User $actor, Order $order): TestResponse
    {
        $payload = ['order_id' => $order->id, 'reason' => 'Test povezivanja porudzbine', 'confirm_reassign' => true];
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $this->postJson('/api/v1/admin/customer-portal/users/'.$this->plain->id.'/orders/link', $payload);
        }

        return $this->actingAs($actor)->post('/admin/customer-portal/users/'.$this->plain->id.'/orders/link', $payload);
    }

    /** @param list<string> $slugs */
    private function group(string $name, array $slugs): UserGroup
    {
        $group = UserGroup::query()->create([
            'name' => $name, 'slug' => $name, 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true, 'sort_order' => 50,
        ]);
        $ids = Permission::query()->whereIn('slug', $slugs)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        self::assertCount(count($slugs), $ids, 'every permission in the fixture must exist');
        $group->permissions()->sync($ids);

        return $group;
    }

    private function member(string $username, UserGroup $group): User
    {
        $user = $this->person('user', $username);
        $user->forceFill(['user_group_id' => $group->id])->save();

        return $user->fresh();
    }

    private function person(string $role, string $username): User
    {
        return User::query()->create([
            'role_id' => (int) Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username, 'email' => $username.'@example.test', 'first_name' => ucfirst($username),
            'password_hash' => Hash::make('TestOnlyRA!'), 'status' => 'active',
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
