<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Role,User};
use App\Services\{PublicMerchantPolicyService,PublicRegistrationMailSenderService,SettingsService};
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash,Mail,Notification};
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Public e-mail fields stop at the length check: an over-long value gets exactly one
 * error (the length one) and never reaches the e-mail validator or any side effect.
 */
final class PublicEmailRuleOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Notification::fake();
        Mail::fake();
        config()->set('app.url','https://cms.ald1n.com');
        config()->set('services.turnstile.enabled',false);
        config()->set('mail.default','array');
        foreach([
            'enabled'=>true,'checkout_enabled'=>true,
            'terms_url'=>'https://cms.ald1n.com/uslovi','privacy_url'=>'https://cms.ald1n.com/privatnost',
            'shipping_fee_rsd'=>'0','shipping_description'=>'Synthetic shipping.',
            'payment_methods'=>['cash_on_delivery'],
            'delivery_methods'=>['courier','own_transport','customer_pickup'],
            'support_email'=>'support@example.test',
        ] as $key=>$value) {
            config()->set('public_storefront.'.$key,$value);
        }

        $owner=$this->person('mailrule-owner','superadmin');
        $this->buyer=$this->person('mailrule-buyer','customer');
        $settings=app(SettingsService::class);
        $settings->putMany([
            'public_storefront_open'=>'1',
            'documents_company_name'=>'Synthetic Seller','documents_company_address'=>'Test 10',
            'documents_company_city'=>'Beograd','documents_company_tax_id'=>'100200300',
        ],$owner->id);
        $review=app(PublicMerchantPolicyService::class)->review();
        self::assertTrue($review['complete'],implode('; ',$review['issues']));
        $address='registration@synthetic.example.test';
        $name='Synthetic Activation';
        $settings->putMany([
            'public_checkout_approval_digest'=>$review['fingerprint'],
            'public_checkout_approved_by'=>(string)$owner->id,
            'public_checkout_approved_at'=>now()->toISOString(),
            'public_registration_sender_address'=>$address,
            'public_registration_sender_name'=>$name,
            'public_registration_sender_digest'=>PublicRegistrationMailSenderService::fingerprint($address,$name),
            'public_registration_sender_approved_by'=>(string)$owner->id,
            'public_registration_sender_approved_at'=>now()->toISOString(),
        ],$owner->id);
    }

    /** Invalid as an address AND over the limit: before the fix both rules reported. */
    private function overlong(): string
    {
        return str_repeat('a',300);
    }

    private function onlyLengthError(TestResponse $response,string $max): void
    {
        $errors=$response->headers->get('Content-Type')!==null && str_contains((string)$response->headers->get('Content-Type'),'json')
            ? ($response->json('errors.email') ?? [])
            : (session('errors')?->get('email') ?? []);
        self::assertCount(1,$errors,'Over-long e-mail must yield exactly one error.');
        self::assertStringContainsString($max,$errors[0]);
    }

    private function usersAndTokens(): array
    {
        return [DB::table('users')->count(),DB::table('user_activation_tokens')->count(),DB::table('orders')->count()];
    }

    public function test_forgot_password_form_rejects_overlong_email_without_mail(): void
    {
        $before=$this->usersAndTokens();
        $r=$this->postJson('/forgot-password',['email'=>$this->overlong()])->assertUnprocessable();
        $this->onlyLengthError($r,'190');
        Notification::assertNothingSent();
        self::assertSame($before,$this->usersAndTokens());
        self::assertSame(0,DB::table('password_reset_tokens')->count());
        $this->post('/forgot-password',['email'=>$this->buyer->email])->assertRedirect()->assertSessionDoesntHaveErrors();
    }

    public function test_mobile_api_forgot_rejects_overlong_email_without_mail(): void
    {
        $r=$this->postJson('/api/v1/auth/password/forgot',['email'=>$this->overlong()])->assertUnprocessable();
        $this->onlyLengthError($r,'190');
        Notification::assertNothingSent();
        self::assertSame(0,DB::table('password_reset_tokens')->count());
        $this->postJson('/api/v1/auth/password/forgot',['email'=>$this->buyer->email])->assertStatus(202);
    }

    public function test_account_deletion_request_rejects_overlong_email_without_side_effect(): void
    {
        $before=$this->usersAndTokens();
        $r=$this->post('/brisanje-naloga',['email'=>$this->overlong()])->assertSessionHasErrors('email');
        $this->onlyLengthError($r,'190');
        Notification::assertNothingSent();
        Mail::assertNothingSent();
        self::assertSame($before,$this->usersAndTokens());
        $this->post('/brisanje-naloga',['email'=>$this->buyer->email])->assertSessionDoesntHaveErrors();
    }

    public function test_public_registration_rejects_overlong_email_without_account_or_mail(): void
    {
        $payload=[
            'first_name'=>'Test','last_name'=>'Kupac','address'=>'Ulica Test 12','city'=>'Beograd',
            'phone'=>'0601234567','accepted_privacy'=>'1',
        ];
        $before=$this->usersAndTokens();
        $r=$this->postJson('/registracija',$payload+['email'=>$this->overlong()])->assertUnprocessable();
        $this->onlyLengthError($r,'190');
        self::assertSame($before,$this->usersAndTokens());
        Notification::assertNothingSent();
        Mail::assertNothingSent();
        $this->post('/registracija',$payload+['email'=>'novi-kupac@example.test'])->assertRedirect('/registracija')->assertSessionDoesntHaveErrors();
        self::assertSame($before[0]+1,DB::table('users')->count());
    }

    public function test_public_checkout_rejects_overlong_email_without_order(): void
    {
        $this->post('/login',['login'=>$this->buyer->email,'password'=>'Synthetic-Only123!'])->assertRedirect();
        $orders=DB::table('orders')->count();
        $attempts=DB::table('public_checkout_attempts')->count();
        $r=$this->postJson('/porucivanje',['email'=>$this->overlong()])->assertUnprocessable();
        $this->onlyLengthError($r,'254');
        self::assertSame($orders,DB::table('orders')->count());
        self::assertSame($attempts,DB::table('public_checkout_attempts')->count());
        // A normal address passes the e-mail rule; other required fields still fail here.
        $ok=$this->postJson('/porucivanje',['email'=>$this->buyer->email])->assertUnprocessable();
        self::assertArrayNotHasKey('email',$ok->json('errors'));
    }

    private function person(string $username,string $role): User
    {
        return User::query()->create([
            'role_id'=>Role::query()->where('slug',$role)->valueOrFail('id'),
            'username'=>$username,'email'=>$username.'@example.test','first_name'=>'Synthetic',
            'password_hash'=>Hash::make('Synthetic-Only123!'),'status'=>'active',
            'email_verified_at'=>now(),'portal_activated_at'=>now(),
        ]);
    }
}
