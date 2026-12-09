<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\ExchangeRateHistory;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Notifications\OperationalNotification;
use App\Services\ExchangeRateService;
use App\Services\OrderPaymentService;
use App\Services\OperationalNotificationService;
use App\Services\PublicMerchantPolicyService;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Odluka vlasnika (01.12.2026): globalna podešavanja koja utiču na novac menja samo SuperAdministrator.
 * Žiro računi, EUR/RSD kurs, primaoci e-mail obaveštenja, Cloudflare Turnstile i podaci na dokumentima.
 */
final class SuperadminOnlyFinancialSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT_A = '160123456789012312';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        config()->set('services.turnstile.secret_key', '');
    }

    private function person(string $role, string $name, string $status = 'active'): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $name, 'email' => $name.'@example.test', 'first_name' => ucfirst($name),
            'password_hash' => Hash::make('Secret123!'), 'status' => $status,
        ]);
    }

    /** Valjan broj računa (MOD 97) za zadatih prvih 16 cifara. */
    private static function accountNumber(string $first16): string
    {
        $remainder = 0;
        foreach (str_split($first16.'00') as $digit) $remainder = ($remainder * 10 + (int) $digit) % 97;

        return $first16.str_pad((string) (98 - $remainder), 2, '0', STR_PAD_LEFT);
    }

    private function account(): BankAccount
    {
        return BankAccount::query()->create([
            'label' => 'Glavni račun', 'recipient_name' => 'Ald1n', 'recipient_address' => 'Novi Pazar',
            'account_number' => self::ACCOUNT_A, 'account_number_display' => '160-1234567890123-12',
            'payment_code' => '221', 'is_active' => true,
        ]);
    }

    private function fakeRateSource(float $rate = 117.3): void
    {
        Http::fake([
            'webappcenter.nbs.rs/*' => Http::response('', 500),
            'api.frankfurter.dev/*' => Http::response(['base' => 'EUR', 'quote' => 'RSD', 'rate' => $rate, 'date' => '2026-12-01']),
        ]);
    }

    /** @return array<string,mixed> */
    private static function payload(string $kind): array
    {
        return match ($kind) {
            'bank' => [
                'label' => 'Drugi račun', 'recipient_name' => 'Ald1n', 'recipient_address' => 'Novi Pazar',
                'account_number' => self::accountNumber('2650000000000001'), 'payment_code' => '221', 'is_active' => '1',
            ],
            'manual' => ['rate' => '117.25'],
            'automatic' => ['enabled' => '1', 'stale_after_hours' => '24'],
            'emails' => [
                'order_email_custom_recipients' => 'extra@example.test',
                'order_email_custom_recipients_for_updates' => '1',
                'order_email_creation_interval_minutes' => 0, 'order_email_update_interval_minutes' => 15,
                'order_email_document_interval_minutes' => 0, 'product_email_new_items_interval_minutes' => 60,
            ],
            'turnstile' => [
                'turnstile_enabled' => '1', 'turnstile_site_key' => 'site-key-value',
                'turnstile_secret_key' => 'secret-key-value', 'turnstile_expected_hostname' => 'cms.example.com',
            ],
            'documents' => [
                'documents_company_name' => 'Druga firma d.o.o.', 'documents_company_address' => 'Druga adresa 9',
                'documents_company_city' => 'Beograd', 'documents_vat_rate' => '20', 'documents_payment_due_days' => '7',
                'documents_footer_note' => 'Druga napomena',
            ],
            default => [],
        };
    }

    /** @return array<string,array{0:string,1:string,2:string,3:bool}> verb, ruta, payload, ruta traži račun */
    public static function writeRoutes(): array
    {
        return [
            'račun dodavanje' => ['post', 'admin.settings.bank-accounts.store', 'bank', false],
            'račun izmena' => ['put', 'admin.settings.bank-accounts.update', 'bank', true],
            'račun brisanje' => ['delete', 'admin.settings.bank-accounts.destroy', 'none', true],
            'kurs ručno' => ['post', 'admin.settings.exchange.manual', 'manual', false],
            'kurs režim' => ['post', 'admin.settings.exchange.automatic', 'automatic', false],
            'kurs preuzimanje' => ['post', 'admin.settings.exchange.refresh', 'none', false],
            'e-mail primaoci' => ['put', 'admin.settings.order-emails.update', 'emails', false],
            'turnstile' => ['put', 'admin.settings.turnstile.update', 'turnstile', false],
            'dokumenti' => ['put', 'admin.settings.documents.update', 'documents', false],
            'dokumenti logo' => ['delete', 'admin.settings.documents.logo.destroy', 'none', false],
            'api račun dodavanje' => ['postJson', 'api.v1.admin.system-settings.bank-accounts.store', 'bank', false],
            'api račun izmena' => ['patchJson', 'api.v1.admin.system-settings.bank-accounts.update', 'bank', true],
            'api račun brisanje' => ['deleteJson', 'api.v1.admin.system-settings.bank-accounts.destroy', 'none', true],
            'api kurs ručno' => ['putJson', 'api.v1.admin.exchange-rate.manual', 'manual', false],
            'api kurs režim' => ['putJson', 'api.v1.admin.exchange-rate.automatic', 'automatic', false],
            'api kurs preuzimanje' => ['postJson', 'api.v1.admin.exchange-rate.refresh', 'none', false],
            'api e-mail primaoci' => ['putJson', 'api.v1.admin.system-settings.order-emails.update', 'emails', false],
            'api turnstile' => ['putJson', 'api.v1.admin.system-settings.turnstile.update', 'turnstile', false],
            'api dokumenti' => ['postJson', 'api.v1.admin.system-settings.documents.update', 'documents', false],
            'api dokumenti logo' => ['deleteJson', 'api.v1.admin.system-settings.documents.logo.remove', 'none', false],
        ];
    }

    private function writableState(): string
    {
        return json_encode([
            DB::table('settings')->orderBy('setting_key')->get(['setting_key', 'setting_value'])->all(),
            DB::table('bank_accounts')->orderBy('id')->get()->all(),
            DB::table('exchange_rate_history')->count(),
            DB::table('audit_logs')->count(),
            DB::table('notifications')->count(),
        ], JSON_THROW_ON_ERROR);
    }

    private function send(string $verb, string $route, string $payload, bool $needsAccount, BankAccount $account): \Illuminate\Testing\TestResponse
    {
        return $this->{$verb}(route($route, $needsAccount ? ['bankAccount' => $account->id] : []), self::payload($payload));
    }

    #[DataProvider('writeRoutes')]
    public function test_admin_is_forbidden_and_nothing_changes(string $verb, string $route, string $payload, bool $needsAccount): void
    {
        $account = $this->account();
        app(SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000', 'documents_logo_path' => 'document-assets/pdf-logo-x.jpg'], null);
        $this->fakeRateSource();
        $admin = $this->person('admin', 'adm-fin');
        str_ends_with($verb, 'Json') ? Sanctum::actingAs($admin, ['*']) : $this->actingAs($admin);
        $before = $this->writableState();

        $this->send($verb, $route, $payload, $needsAccount, $account)->assertForbidden();

        self::assertSame($before, $this->writableState());
        Http::assertNothingSent();
    }

    public function test_admin_is_forbidden_before_the_payload_is_validated(): void
    {
        $account = $this->account();
        $admin = $this->person('admin', 'adm-empty');

        foreach (self::writeRoutes() as $name => [$verb, $route, , $needsAccount]) {
            str_ends_with($verb, 'Json') ? Sanctum::actingAs($admin, ['*']) : $this->actingAs($admin);
            $response = $this->send($verb, $route, 'none', $needsAccount, $account);
            self::assertSame(403, $response->getStatusCode(), $name.': prazan zahtev mora da dobije 403, ne grešku validacije');
        }
    }

    public function test_group_member_holding_the_settings_permission_is_still_forbidden(): void
    {
        $account = $this->account();
        $sub = $this->person('user', 'sub-fin');
        DB::table('user_group_permissions')->insert(['group_id' => 1, 'permission_id' => DB::table('permissions')->where('slug', 'system.manage_settings')->value('id')]);
        self::assertTrue($sub->can('system.manage_settings'), 'kontrola: dozvola je zaista dodeljena');
        $before = $this->writableState();

        foreach (self::writeRoutes() as [$verb, $route, $payload, $needsAccount]) {
            str_ends_with($verb, 'Json') ? Sanctum::actingAs($sub, ['*']) : $this->actingAs($sub);
            $this->send($verb, $route, $payload, $needsAccount, $account)->assertForbidden();
        }
        self::assertSame($before, $this->writableState());
    }

    public function test_superadmin_changes_every_setting_on_web(): void
    {
        $this->fakeRateSource(117.3);
        $account = $this->account();
        $owner = $this->person('superadmin', 'owner-fin');
        $this->actingAs($owner);
        $settings = app(SettingsService::class);

        $this->post(route('admin.settings.bank-accounts.store'), self::payload('bank'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertTrue(BankAccount::query()->where('account_number', self::accountNumber('2650000000000001'))->exists());
        $this->put(route('admin.settings.bank-accounts.update', $account), ['label' => 'Novi naziv', 'account_number' => self::ACCOUNT_A] + self::payload('bank'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('Novi naziv', $account->fresh()->label);
        $this->delete(route('admin.settings.bank-accounts.destroy', $account))->assertRedirect();
        self::assertNull($account->fresh());

        $this->post(route('admin.settings.exchange.manual'), self::payload('manual'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('117.250000', $settings->get('eur_rsd_rate'));
        $this->post(route('admin.settings.exchange.automatic'), self::payload('automatic'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('auto', $settings->get('eur_rsd_mode'));
        self::assertSame('117.300000', $settings->get('eur_rsd_rate'));
        $this->fakeRateSource(117.4);
        $this->post(route('admin.settings.exchange.refresh'))->assertRedirect()->assertSessionHasNoErrors();

        $this->put(route('admin.settings.order-emails.update'), self::payload('emails'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('extra@example.test', $settings->get('order_email_custom_recipients'));
        self::assertSame('1', $settings->get('order_email_custom_recipients_for_updates'));

        $this->put(route('admin.settings.turnstile.update'), self::payload('turnstile'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('1', $settings->get('turnstile_enabled'));

        $this->put(route('admin.settings.documents.update'), self::payload('documents'))->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame('Druga firma d.o.o.', $settings->get('documents_company_name'));
        self::assertSame('Druga napomena', $settings->get('documents_footer_note'));
        $this->delete(route('admin.settings.documents.logo.destroy'))->assertRedirect();
    }

    public function test_superadmin_changes_every_setting_on_api(): void
    {
        $this->fakeRateSource(117.3);
        $account = $this->account();
        Sanctum::actingAs($this->person('superadmin', 'owner-api'), ['*']);
        $settings = app(SettingsService::class);

        $this->postJson(route('api.v1.admin.system-settings.bank-accounts.store'), self::payload('bank'))->assertOk();
        self::assertSame(2, BankAccount::query()->count());
        $this->patchJson(route('api.v1.admin.system-settings.bank-accounts.update', $account), ['label' => 'Novi naziv', 'account_number' => self::ACCOUNT_A] + self::payload('bank'))->assertOk();
        self::assertSame('Novi naziv', $account->fresh()->label);
        $this->deleteJson(route('api.v1.admin.system-settings.bank-accounts.destroy', $account))->assertOk();
        self::assertNull($account->fresh());

        $this->putJson(route('api.v1.admin.exchange-rate.manual'), self::payload('manual'))->assertOk()
            ->assertJsonPath('data.capabilities.manage', true);
        self::assertSame('117.250000', $settings->get('eur_rsd_rate'));
        $this->putJson(route('api.v1.admin.exchange-rate.automatic'), ['enabled' => true, 'stale_after_hours' => 24])->assertOk();
        self::assertSame('117.300000', $settings->get('eur_rsd_rate'));
        $this->postJson(route('api.v1.admin.exchange-rate.refresh'))->assertOk();

        $this->putJson(route('api.v1.admin.system-settings.order-emails.update'), self::payload('emails'))->assertOk();
        self::assertSame('extra@example.test', $settings->get('order_email_custom_recipients'));
        $this->putJson(route('api.v1.admin.system-settings.turnstile.update'), self::payload('turnstile'))->assertOk();
        self::assertSame('1', $settings->get('turnstile_enabled'));
        $this->postJson(route('api.v1.admin.system-settings.documents.update'), self::payload('documents'))->assertOk();
        self::assertSame('Druga firma d.o.o.', $settings->get('documents_company_name'));
        $this->deleteJson(route('api.v1.admin.system-settings.documents.logo.remove'))->assertOk();
    }

    public function test_admin_keeps_read_access_and_sees_no_write_capability(): void
    {
        $this->account();
        $admin = $this->person('admin', 'adm-read');
        Sanctum::actingAs($admin, ['*']);

        $this->getJson(route('api.v1.admin.exchange-rate.index'))->assertOk()
            ->assertJsonPath('data.capabilities.manage', false)
            ->assertJsonPath('data.capabilities.manual', false)
            ->assertJsonPath('data.capabilities.automatic', false)
            ->assertJsonPath('data.capabilities.refresh', false);
        $this->getJson(route('api.v1.admin.system-settings.bank-accounts.index'))->assertOk()->assertJsonCount(1, 'data.accounts');
    }

    public function test_every_active_superadmin_is_notified_about_bank_account_changes(): void
    {
        Notification::fake();
        $owner = $this->person('superadmin', 'owner-a');
        $second = $this->person('superadmin', 'owner-b');
        $inactive = $this->person('superadmin', 'owner-off', 'blocked');
        $retired = $this->person('superadmin', 'owner-retired');
        $retired->forceFill(['retired_at' => now()])->save();
        $admin = $this->person('admin', 'adm-notify');
        $this->actingAs($owner);
        $newNumber = self::accountNumber('2650000000000001');

        $this->post(route('admin.settings.bank-accounts.store'), self::payload('bank'))->assertRedirect()->assertSessionHasNoErrors();
        $account = BankAccount::query()->where('account_number', $newNumber)->firstOrFail();
        $this->put(route('admin.settings.bank-accounts.update', $account), ['account_number' => self::ACCOUNT_A] + self::payload('bank'))->assertRedirect()->assertSessionHasNoErrors();
        $this->delete(route('admin.settings.bank-accounts.destroy', $account))->assertRedirect();

        foreach ([$owner, $second] as $recipient) {
            foreach (['payment.bank_account_created', 'payment.bank_account_updated', 'payment.bank_account_deleted'] as $event) {
                Notification::assertSentToTimes($recipient, OperationalNotification::class, 3);
                Notification::assertSentTo($recipient, OperationalNotification::class, static function (OperationalNotification $notification) use ($event, $recipient, $newNumber): bool {
                    $data = $notification->toArray($recipient);
                    if ($data['event'] !== $event) return false;
                    self::assertStringNotContainsString($newNumber, json_encode($data, JSON_THROW_ON_ERROR), 'broj računa je maskiran');
                    self::assertStringNotContainsString(self::ACCOUNT_A, json_encode($data, JSON_THROW_ON_ERROR));
                    self::assertStringContainsString($event === 'payment.bank_account_created' ? substr($newNumber, -4) : '2312', (string) $data['message']);

                    return true;
                });
            }
        }
        foreach ([$inactive, $retired, $admin] as $other) {
            Notification::assertNotSentTo($other, OperationalNotification::class);
        }
    }

    /** Poruka o žiro računu je obavezna: isključena kategorija obaveštenja je ne zaustavlja. */
    public function test_bank_account_notice_ignores_the_notification_category_preference(): void
    {
        Notification::fake();
        $owner = $this->person('superadmin', 'owner-pref');
        $owner->notificationPreference()->create([
            'in_app_enabled' => false, 'email_enabled' => false, 'push_enabled' => false,
            'order_updates' => false, 'payment_alerts' => false, 'document_updates' => true, 'after_sales_updates' => true,
            'warranty_updates' => true, 'warranty_expiry_alerts' => false, 'service_updates' => true, 'receivable_updates' => true,
            'commission_updates' => true, 'stock_alerts' => true, 'daily_digest' => true,
        ]);
        app(OperationalNotificationService::class)->send($owner, ['event' => 'payment.recorded', 'title' => 'Uplata', 'message' => 'Uplata']);
        Notification::assertNothingSent();

        $this->actingAs($owner)->post(route('admin.settings.bank-accounts.store'), self::payload('bank'))->assertRedirect()->assertSessionHasNoErrors();

        Notification::assertSentToTimes($owner, OperationalNotification::class, 1);
        Notification::assertSentTo($owner, OperationalNotification::class, static function (OperationalNotification $notification) use ($owner): bool {
            self::assertContains('database', $notification->via($owner));
            self::assertArrayNotHasKey('_mandatory', $notification->toArray($owner));

            return $notification->toArray($owner)['event'] === 'payment.bank_account_created';
        });
    }

    public function test_failed_notice_delivery_does_not_undo_the_bank_account_change(): void
    {
        $first = $this->person('superadmin', 'owner-fail');
        $second = $this->person('superadmin', 'owner-after');
        $dispatcher = new class($first->id) implements NotificationDispatcher {
            /** @var list<array{0:int,1:string}> */
            public array $delivered = [];

            public function __construct(private readonly int $failingId) {}

            public function send($notifiables, $notification): void
            {
                foreach (is_iterable($notifiables) ? $notifiables : [$notifiables] as $notifiable) {
                    if ($notifiable->getKey() === $this->failingId) throw new \RuntimeException('isporuka nije uspela');
                    $this->delivered[] = [$notifiable->getKey(), $notification->toArray($notifiable)['event']];
                }
            }

            public function sendNow($notifiables, $notification, ?array $channels = null): void
            {
                $this->send($notifiables, $notification);
            }
        };
        $this->app->instance(NotificationDispatcher::class, $dispatcher);
        $this->actingAs($first);

        $this->post(route('admin.settings.bank-accounts.store'), self::payload('bank'))->assertRedirect()->assertSessionHasNoErrors();

        self::assertTrue(BankAccount::query()->where('account_number', self::accountNumber('2650000000000001'))->exists());
        self::assertTrue(AuditLog::query()->where('action', 'bank_account.created')->exists());
        self::assertSame([[$second->id, 'payment.bank_account_created']], $dispatcher->delivered, 'prvi primalac je pao, drugi je ipak dobio obaveštenje');
    }

    public function test_admin_api_gets_403_for_recipients_before_the_addresses_are_checked(): void
    {
        Sanctum::actingAs($this->person('admin', 'adm-mail'), ['*']);

        $this->putJson(route('api.v1.admin.system-settings.order-emails.update'), ['order_email_custom_recipients' => 'nije-adresa'] + self::payload('emails'))
            ->assertForbidden();
    }

    public function test_api_settings_payloads_say_who_can_manage(): void
    {
        $this->account();
        $routes = ['bank-accounts', 'documents', 'turnstile'];

        Sanctum::actingAs($this->person('admin', 'adm-cap'), ['*']);
        foreach ($routes as $name) {
            $this->getJson(route('api.v1.admin.system-settings.'.$name.'.index'))->assertOk()->assertJsonPath('data.can_manage', false);
        }
        // E-mail outbox (primaoci, adrese, greške slanja) admin ne vidi uopšte.
        $this->getJson(route('api.v1.admin.system-settings.order-emails.index'))->assertForbidden();
        $routes[] = 'order-emails';
        Sanctum::actingAs($this->person('superadmin', 'owner-cap'), ['*']);
        foreach ($routes as $name) {
            $this->getJson(route('api.v1.admin.system-settings.'.$name.'.index'))->assertOk()->assertJsonPath('data.can_manage', true);
        }
    }

    /** @return array<string,array{0:float,1:bool}> novi kurs iz izvora (prethodni je 100), očekuje se upozorenje */
    public static function automaticRates(): array
    {
        return ['9 % naviše' => [109.0, false], 'tačno 10 %' => [110.0, false], 'preko 10 % naviše' => [110.5, true], 'preko 10 % naniže' => [89.0, true]];
    }

    #[DataProvider('automaticRates')]
    public function test_automatic_update_over_ten_percent_is_saved_and_reported_to_superadmins(float $rate, bool $warns): void
    {
        Notification::fake();
        $this->fakeRateSource($rate);
        $owner = $this->person('superadmin', 'owner-auto');
        $admin = $this->person('admin', 'adm-auto');
        app(SettingsService::class)->putMany(['eur_rsd_rate' => '100.000000', 'eur_rsd_mode' => 'auto'], null);

        app(ExchangeRateService::class)->updateAutomatically('cron', null, false);

        self::assertSame(number_format($rate, 6, '.', ''), app(SettingsService::class)->get('eur_rsd_rate'), 'kurs se čuva i kada odstupa');
        self::assertSame($warns, AuditLog::query()->where('action', 'exchange_rate.auto_large_change')->exists());
        Notification::assertNotSentTo($admin, OperationalNotification::class);
        if (!$warns) {
            Notification::assertNothingSent();

            return;
        }
        Notification::assertSentTo($owner, OperationalNotification::class, static fn (OperationalNotification $notification): bool => $notification->toArray($owner)['event'] === 'exchange_rate.auto_large_change');
    }

    public function test_audit_failure_does_not_stop_the_automatic_rate_update(): void
    {
        $this->fakeRateSource(118.5);
        $sub = $this->person('user', 'sub-held');
        $admin = $this->person('admin', 'adm-held');
        $product = Product::query()->create([
            'sku' => 'HELD-1', 'name' => 'Held 1', 'slug' => 'held-1', 'price_amount' => 12000, 'price_currency' => 'RSD',
            'manual_commission_eur' => 20, 'description' => 'Test artikal.', 'stock_quantity' => 20, 'status' => 'active', 'created_by' => $admin->id,
        ]);
        // Bez kursa ručna EUR provizija ostaje zadržana i posle pune uplate.
        $this->actingAs($sub)->post('/orders', [
            'idempotency_key' => 'held-1', 'supplier_user_id' => $admin->id,
            'shipping_full_name' => 'Test Kupac', 'shipping_address' => 'Test adresa 1', 'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000', 'shipping_phone' => '060123456', 'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        app(OrderPaymentService::class)->record($order->fresh(), ['amount_rsd' => (float) $order->fresh()->subtotal_rsd, 'payment_method' => 'bank_transfer', 'paid_at' => now()], $admin);
        $commission = OrderCommission::query()->where('order_id', $order->id)->firstOrFail();
        self::assertSame('pending', $commission->status, 'kontrola: provizija je zadržana dok kursa nema');
        app(SettingsService::class)->putMany(['eur_rsd_rate' => '100.000000', 'eur_rsd_mode' => 'auto'], null);
        $key = 'eloquent.creating: '.AuditLog::class;
        // Padaju samo zapisi kursa; odobravanje provizije piše svoj audit u istoj transakciji i ne sme biti pogođeno.
        Event::listen($key, static function (AuditLog $log): void {
            if (str_starts_with((string) $log->action, 'exchange_rate.')) throw new \RuntimeException('audit nije dostupan');
        });
        try {
            $result = app(ExchangeRateService::class)->updateAutomatically('cron', null, false);
        } finally {
            Event::forget($key);
        }

        self::assertEqualsWithDelta(118.5, $result['rate'], 0.000001);
        self::assertSame('118.500000', app(SettingsService::class)->get('eur_rsd_rate'));
        self::assertSame('', (string) app(SettingsService::class)->get('eur_rsd_last_error'), 'oslobađanje provizija je prošlo do kraja');
        self::assertSame('approved', $commission->fresh()->status, 'zadržana provizija je oslobođena uprkos grešci audita');
    }

    public function test_changing_the_selected_account_number_changes_the_storefront_approval_fingerprint(): void
    {
        $account = $this->account();
        $settings = app(SettingsService::class);
        $settings->putMany(['public_checkout_bank_account_id' => (string) $account->id], null);
        $policy = app(PublicMerchantPolicyService::class);
        $signed = $policy->fingerprint();
        $settings->putMany(['public_checkout_approval_digest' => $signed], null);
        self::assertTrue($policy->review()['signature']['matches'], 'kontrola: potvrda važi pre izmene');
        $this->actingAs($this->person('superadmin', 'owner-fp'));
        $form = ['recipient_name' => 'Ald1n', 'payment_code' => '221', 'is_active' => '1'];

        $this->put(route('admin.settings.bank-accounts.update', $account), $form + ['label' => 'Samo naziv', 'account_number' => self::ACCOUNT_A])->assertSessionHasNoErrors();
        self::assertSame($signed, $policy->fingerprint(), 'izmena naziva ne dira potvrdu');
        self::assertTrue($policy->review()['signature']['matches']);

        $this->put(route('admin.settings.bank-accounts.update', $account), $form + ['label' => 'Samo naziv', 'account_number' => self::accountNumber('2650000000000001')])->assertSessionHasNoErrors();
        self::assertNotSame($signed, $policy->fingerprint(), 'novi broj računa povlači potvrdu uslova');
        self::assertFalse($policy->review()['signature']['matches']);
    }

    /** @return array<string,array{0:?string,1:string,2:bool,3:bool}> prethodni kurs, novi kurs, potvrda, prolazi */
    public static function rateChanges(): array
    {
        return [
            'bez prethodnog kursa' => [null, '180', false, true],
            'tačno 5% naviše' => ['100.000000', '105', false, true],
            'tačno 5% naniže' => ['100.000000', '95', false, true],
            'preko 5% naviše' => ['100.000000', '105.01', false, false],
            'preko 5% naniže' => ['100.000000', '94.99', false, false],
            'preko 5% uz potvrdu' => ['100.000000', '110', true, true],
        ];
    }

    #[DataProvider('rateChanges')]
    public function test_manual_rate_change_over_five_percent_needs_confirmation(?string $previous, string $rate, bool $confirm, bool $passes): void
    {
        $settings = app(SettingsService::class);
        if ($previous !== null) $settings->putMany(['eur_rsd_rate' => $previous], null);
        $owner = $this->person('superadmin', 'owner-rate');
        $payload = ['rate' => $rate] + ($confirm ? ['confirm_large_change' => '1'] : []);
        $expected = $passes ? number_format((float) $rate, 6, '.', '') : (string) $previous;

        foreach (['web', 'api'] as $channel) {
            if ($previous !== null) $settings->putMany(['eur_rsd_rate' => $previous], null);
            $before = [ExchangeRateHistory::query()->count(), AuditLog::query()->count()];
            if ($channel === 'web') {
                $response = $this->actingAs($owner)->post(route('admin.settings.exchange.manual'), $payload)->assertRedirect();
                $passes ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('rate');
            } else {
                Sanctum::actingAs($owner, ['*']);
                $response = $this->putJson(route('api.v1.admin.exchange-rate.manual'), $payload);
                $passes ? $response->assertOk() : $response->assertStatus(422)->assertJsonPath('code', 'exchange_rate_change_requires_confirmation');
            }
            self::assertSame($expected, (string) $settings->get('eur_rsd_rate'), $channel);
            self::assertSame($passes ? [$before[0] + 1, $before[1] + 1] : $before, [ExchangeRateHistory::query()->count(), AuditLog::query()->count()], $channel);
        }
    }

    public function test_automatic_rate_update_is_written_to_the_audit_log(): void
    {
        $this->fakeRateSource(118.5);
        app(SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000', 'eur_rsd_mode' => 'auto'], null);

        app(ExchangeRateService::class)->updateAutomatically('cron', null, false);

        $log = AuditLog::query()->where('action', 'exchange_rate.auto_updated')->sole();
        self::assertNull($log->user_id);
        self::assertEqualsWithDelta(117.0, (float) $log->before_json['rate'], 0.000001);
        self::assertEqualsWithDelta(118.5, (float) $log->after_json['rate'], 0.000001);
        self::assertSame('cron', $log->metadata_json['triggered_by']);
    }

    public function test_rate_setters_refuse_a_non_superadmin_actor(): void
    {
        $this->fakeRateSource();
        $admin = $this->person('admin', 'adm-svc');
        $service = app(ExchangeRateService::class);
        $before = $this->writableState();

        foreach ([
            static fn () => $service->saveManual(117.0, $admin->id, true),
            static fn () => $service->setAutomatic(true, 24, $admin->id),
            static fn () => $service->updateAutomatically('panel', $admin->id, true),
        ] as $setter) {
            try {
                $setter();
                self::fail('Postavljanje kursa mora da odbije nalog koji nije SuperAdministrator.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                self::assertSame(403, $exception->getStatusCode());
            }
        }
        self::assertSame($before, $this->writableState());
    }

    public function test_turnstile_audit_shows_what_changed_and_hides_keys(): void
    {
        $this->actingAs($this->person('superadmin', 'owner-ts'));

        $this->put(route('admin.settings.turnstile.update'), self::payload('turnstile'))->assertRedirect()->assertSessionHasNoErrors();

        $log = AuditLog::query()->where('action', 'settings.turnstile_updated')->sole();
        self::assertFalse($log->before_json['turnstile_enabled']);
        self::assertTrue($log->after_json['turnstile_enabled']);
        self::assertSame('cms.example.com', $log->after_json['turnstile_expected_hostname']);
        self::assertTrue($log->after_json['turnstile_credential_replaced']);
        $raw = json_encode([$log->before_json, $log->after_json, $log->metadata_json], JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('secret-key-value', $raw);
        self::assertStringNotContainsString('site-key-value', $raw);
    }

    public function test_forms_are_locked_for_admin_and_open_for_superadmin(): void
    {
        $this->account();
        $pages = [
            'admin.settings.bank-accounts.index' => 'Dodaj račun</button>',
            'admin.settings.exchange.index' => 'Sačuvaj ručni kurs</button>',
            'admin.settings.turnstile.index' => 'Sačuvaj Turnstile</button>',
            'admin.settings.documents.index' => 'Sačuvaj podešavanja</button>',
        ];
        $superadminOnlyPage = ['admin.settings.order-emails.index' => 'Sačuvaj podešavanja</button>'];
        $sync = 'data-exchange-rate-sync-url';

        $this->actingAs($this->person('admin', 'adm-ui'));
        foreach ($pages as $route => $submit) {
            $html = (string) $this->get(route($route))->assertOk()->getContent();
            self::assertStringNotContainsString($submit, $html, $route);
            self::assertStringContainsString('<fieldset disabled', $html, $route);
            self::assertStringContainsString('samo SuperAdministrator', $html, $route);
            self::assertStringNotContainsString($sync, $html, $route);
        }

        $this->get(route('admin.settings.order-emails.index'))->assertForbidden();

        $this->actingAs($this->person('superadmin', 'owner-ui'));
        foreach ($pages + $superadminOnlyPage as $route => $submit) {
            $html = (string) $this->get(route($route))->assertOk()->getContent();
            self::assertStringContainsString($submit, $html, $route);
            self::assertStringNotContainsString('<fieldset disabled', $html, $route);
            self::assertStringContainsString($sync, $html, $route);
        }
    }
}
