<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MobilePushOutbox;
use App\Models\Order;
use App\Models\OrderDelivery;
use App\Models\OrderShipment;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MobilePushDispatcher;
use App\Services\OperationalNotificationService;
use App\Services\PushEventCategory;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** @author Ald1n <https://ald1n.com> */
final class ShipmentOverdueReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private User $admin;

    private User $buyer;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 08:30:00');
        $this->seed(CoreAccessSeeder::class);
        Http::preventStrayRequests();
        $this->super = $this->user('sr-super', 'superadmin');
        $this->admin = $this->user('sr-admin', 'admin');
        $this->buyer = $this->user('sr-buyer', 'user');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_summary_counts_follow_scope_and_the_two_day_boundary(): void
    {
        $this->order('confirmed');
        $this->shipped(now()->subDay());
        $this->shipped(now()->subDays(2)); // tačno 2 dana još ne kasni
        $this->shipped(now()->subDays(2)->subSecond());
        $this->shipped(now()->subDays(5), ['completed_at' => now()]);
        $this->order('new');
        // Ponovo otvorene poslije isporuke: nisu ni za slanje ni u transportu.
        $this->delivered($this->shipped(now()->subDays(9)));
        $this->delivered($this->order('confirmed'));
        $this->shipped(now()->subDays(9), ['supplier_user_id' => $this->super->id]);
        $url = '/api/v1/admin/orders/shipping-summary';

        $this->getJson($url)->assertUnauthorized();
        Sanctum::actingAs($this->buyer, ['*']);
        $this->getJson($url)->assertForbidden();
        Sanctum::actingAs($this->admin, ['*']);
        $this->getJson($url)->assertOk()->assertExactJson(['data' => ['to_ship' => 1, 'in_transit' => 3, 'overdue' => 1]]);
        Sanctum::actingAs($this->super, ['*']);
        $this->getJson($url)->assertOk()->assertExactJson(['data' => ['to_ship' => 1, 'in_transit' => 4, 'overdue' => 2]]);
    }

    public function test_admin_list_exposes_shipped_at_and_the_delivery_recipient(): void
    {
        $shippedAt = now()->subDay();
        $shipped = $this->shipped($shippedAt);
        $returned = $this->shipped($shippedAt, ['status' => 'confirmed']);
        $returned->shipment()->update(['returned_at' => now()]);
        Sanctum::actingAs($this->admin, ['*']);

        $rows = collect($this->getJson('/api/v1/admin/orders')->assertOk()->json('data'))->keyBy('id');

        self::assertSame($shippedAt->format(DATE_ATOM), $rows[$shipped->id]['shipped_at']);
        self::assertNull($rows[$returned->id]['shipped_at']);
        self::assertSame('Primalac Isporuke', $rows[$shipped->id]['shipping_recipient_name']);
    }

    public function test_reminder_is_sent_once_per_shipment_to_administrators_with_the_order_route(): void
    {
        $inactive = $this->user('sr-inactive', 'admin');
        $inactive->forceFill(['status' => 'blocked'])->save();
        $otherAdmin = $this->user('sr-other-admin', 'admin');
        $this->shipped(now()->subDay());
        $late = $this->shipped(now()->subDays(3));
        $this->delivered($this->shipped(now()->subDays(9)));

        $this->artisan('app:shipment-overdue-reminders')->assertSuccessful();
        $this->artisan('app:shipment-overdue-reminders')->assertSuccessful();

        foreach ([$this->super, $this->admin] as $recipient) {
            $data = $recipient->notifications()->sole()->data;
            self::assertSame(
                [PushEventCategory::SHIPMENT_OVERDUE, $late->id, '/admin/orders/'.$late->id],
                [$data['event'], $data['order_id'], $data['route']],
            );
            self::assertArrayNotHasKey('_mandatory', $data);
        }
        self::assertSame(0, $otherAdmin->notifications()->count(), 'admin without access to the order gets nothing');
        self::assertSame(0, $this->buyer->notifications()->count());
        self::assertSame(0, $inactive->notifications()->count());
        self::assertSame('order_updates', PushEventCategory::fromEvent(PushEventCategory::SHIPMENT_OVERDUE));

        // Ponovno slanje poslije povrata je nova pošiljka (isti red, nova evidencija slanja).
        app(AuditLogger::class)->log('order.shipment_recorded', 'Ponovno slanje', $late->shipment()->sole());
        $this->artisan('app:shipment-overdue-reminders')->assertSuccessful();
        self::assertSame(2, $this->super->notifications()->count());
    }

    public function test_muted_preferences_do_not_silence_the_reminder_on_any_channel(): void
    {
        config()->set('mobile.push.enabled', true);
        config()->set('mobile.push.provider', 'expo');
        config()->set('mobile.push.expo.send_url', 'https://exp.host/--/api/v2/push/send');
        config()->set('services.operational_notifications.mail_enabled', true);
        config()->set('mail.default', 'array');
        $this->admin->notificationPreference()->create([
            'in_app_enabled' => false, 'email_enabled' => false, 'push_enabled' => false,
            'order_updates' => false, 'shipment_tracking_channel' => 'email',
        ]);
        $token = 'ExponentPushToken[shipment-overdue]';
        $this->admin->mobileDevices()->create([
            'personal_access_token_id' => $this->admin->createToken('push', ['*'], now()->addDays(30))->accessToken->id,
            'installation_id' => (string) Str::uuid(), 'platform' => 'android', 'device_name' => 'Test',
            'push_provider' => 'expo', 'push_token' => $token, 'push_token_hash' => hash('sha256', $token),
            'notifications_enabled' => true, 'last_seen_at' => now(),
        ]);
        $order = $this->shipped(now()->subDays(3));
        Http::fake(['https://exp.host/--/api/v2/push/send' => Http::response(['data' => ['status' => 'ok', 'id' => 'ticket-1']])]);

        $this->artisan('app:shipment-overdue-reminders')->assertSuccessful();

        self::assertSame(1, $this->admin->notifications()->count());
        $recipients = collect(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages())
            ->map(static fn ($message): string => $message->getEnvelope()->getRecipients()[0]->getAddress());
        self::assertContains($this->admin->email, $recipients->all());
        $row = MobilePushOutbox::query()->sole();
        self::assertSame(['/admin/orders/'.$order->id, $order->id], [$row->data_json['route'], $row->data_json['order_id']]);
        self::assertSame(1, app(MobilePushDispatcher::class)->dispatch(5)['sent']);
    }

    public function test_queued_reminder_is_dropped_when_the_recipient_loses_access_to_the_order(): void
    {
        config()->set('mobile.push.enabled', true);
        $order = $this->shipped(now()->subDays(3), ['supplier_user_id' => $this->super->id]);
        $row = MobilePushOutbox::query()->create([
            'user_id' => $this->admin->id, 'provider' => 'expo', 'event' => PushEventCategory::SHIPMENT_OVERDUE,
            'title' => 'T', 'message' => 'M', 'data_json' => ['order_id' => $order->id],
            'status' => 'pending', 'scheduled_for' => now()->subSecond(),
        ]);

        self::assertSame(1, app(MobilePushDispatcher::class)->dispatch(5)['failed']);
        self::assertSame('failed', $row->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_shipment_tracking_notification_opens_the_order(): void
    {
        $order = $this->shipped(now());

        app(OperationalNotificationService::class)->shipmentTracking($this->buyer, $order, 'T-1', null, null, null);

        $data = $this->buyer->notifications()->sole()->data;
        self::assertSame([$order->id, '/orders/'.$order->id], [$data['order_id'], $data['route']]);
    }

    public function test_order_notifications_link_to_the_admin_page_only_for_whoever_manages_the_order(): void
    {
        $otherAdmin = $this->user('sr-buying-admin', 'admin');
        $order = $this->shipped(now(), ['user_id' => $otherAdmin->id]);
        $service = app(OperationalNotificationService::class);

        foreach ([[$otherAdmin, '/orders/'], [$this->admin, '/admin/orders/'], [$this->super, '/admin/orders/']] as [$recipient, $prefix]) {
            $service->shipmentTracking($recipient, $order, 'T-2', null, null, null);
            $service->order($recipient, 'order.status_changed', 'T', 'M', $order);

            $notifications = $recipient->notifications()->get();
            self::assertCount(2, $notifications);
            foreach ($notifications as $notification) {
                self::assertSame($prefix.$order->id, $notification->data['route']);
                self::assertStringEndsWith($prefix.$order->id, $notification->data['url']);
            }
        }
    }

    private function delivered(Order $order): void
    {
        OrderDelivery::query()->create([
            'order_id' => $order->id, 'delivery_method' => 'own_transport', 'delivered_at' => now(),
            'recipient_name' => 'Primalac Isporuke', 'confirmed_by' => $this->admin->id,
        ]);
    }

    /** @param array<string,mixed> $attrs */
    private function order(string $status, array $attrs = []): Order
    {
        $order = Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'SR-'.++$this->seq,
            'user_id' => $this->buyer->id, 'supplier_user_id' => $this->admin->id,
            'status' => $status, 'inventory_state' => 'reserved',
            'shipping_full_name' => 'Primalac Isporuke', 'shipping_address' => 'Adresa 1',
            'shipping_city' => 'Beograd', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 1000, 'payment_method' => 'bank_transfer', 'payment_status' => 'pending',
            'payment_state' => 'unpaid', 'paid_total_rsd' => 0,
        ]);
        if ($attrs !== []) {
            $order->forceFill($attrs)->save();
        }

        return $order;
    }

    /** @param array<string,mixed> $attrs */
    private function shipped(Carbon $at, array $attrs = []): Order
    {
        $order = $this->order('shipped', $attrs);
        OrderShipment::query()->create([
            'order_id' => $order->id, 'shipment_method' => 'own_transport', 'shipped_at' => $at,
            'recipient_name' => 'Primalac Isporuke', 'recorded_by' => $this->admin->id,
        ]);

        return $order;
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username, 'email' => $username.'@example.test', 'first_name' => 'S', 'last_name' => 'R',
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }
}
