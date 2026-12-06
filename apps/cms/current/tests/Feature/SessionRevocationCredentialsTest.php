<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MobileDevice;
use App\Models\MobilePushOutbox;
use App\Models\RestoreCredential;
use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Models\UserLoginSession;
use App\Services\MobilePushDispatcher;
use App\Services\MobilePushOutboxService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkey;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Tests\TestCase;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * Ending a sign-in ends everything that hangs on it:
 * - push goes only to a device whose access token exists and has not expired;
 * - a revoked web session cannot be continued by its "remember me" cookie;
 * - changing the password, revoking sessions or signing out removes the account's restore credentials
 *   and unlinks its phones.
 */
final class SessionRevocationCredentialsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Synthetic-Old-Password123';
    private const NEW_PASSWORD = 'Synthetic-New-Password456';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config()->set('services.turnstile.enabled', false);
        config()->set('mobile.push.enabled', true);
        config()->set('mobile.push.provider', 'expo');
        config()->set('mobile.push.expo.send_url', 'https://exp.host/--/api/v2/push/send');
        Http::preventStrayRequests();
    }

    // ---- push follows a live access token ---------------------------------

    public function test_push_is_queued_only_for_a_device_with_a_live_access_token(): void
    {
        $user = $this->person('push-queue');
        $live = $this->device($user, 'live', $this->token($user));
        $this->device($user, 'unlinked', null);
        $this->device($user, 'expired', $this->token($user, expiresAt: now()->subMinute()));
        $old = $this->token($user, expiresAt: null);
        DB::table('personal_access_tokens')->where('id', $old)
            ->update(['created_at' => now()->subMinutes((int) config('sanctum.expiration') + 1)]);
        $this->device($user, 'aged-out', $old);

        self::assertSame(4, $user->mobileDevices()->whereNotNull('push_token_hash')->count());
        self::assertSame(1, $this->enqueue($user));
        self::assertSame($live->id, (int) MobilePushOutbox::query()->sole()->mobile_device_id);
    }

    public function test_queued_push_is_not_sent_once_the_device_access_token_is_gone_or_expired(): void
    {
        $user = $this->person('push-send');
        $live = $this->device($user, 'live', $this->token($user));
        $deleted = $this->device($user, 'deleted', $deletedToken = $this->token($user));
        $expired = $this->device($user, 'expired', $expiredToken = $this->token($user));
        $aged = $this->device($user, 'aged-out', $agedToken = $this->token($user, expiresAt: null));
        self::assertSame(4, $this->enqueue($user));

        DB::table('personal_access_tokens')->where('id', $deletedToken)->delete();
        DB::table('personal_access_tokens')->where('id', $expiredToken)->update(['expires_at' => now()->subMinute()]);
        DB::table('personal_access_tokens')->where('id', $agedToken)
            ->update(['created_at' => now()->subMinutes((int) config('sanctum.expiration') + 1)]);
        Http::fake(['https://exp.host/--/api/v2/push/send' => Http::response([
            'data' => ['status' => 'ok', 'id' => 'ticket-synthetic'],
        ])]);

        $outcome = app(MobilePushDispatcher::class)->dispatch(10);

        self::assertSame(1, $outcome['sent']);
        self::assertSame(3, $outcome['failed']);
        Http::assertSentCount(1);
        self::assertSame('sent', MobilePushOutbox::query()->where('mobile_device_id', $live->id)->sole()->status);
        foreach ([$deleted, $expired, $aged] as $device) {
            $row = MobilePushOutbox::query()->where('mobile_device_id', $device->id)->sole();
            self::assertSame('failed', $row->status);
            self::assertStringContainsString('prijava uređaja', (string) $row->last_error);
            // An ended sign-in is not a dead push token: the next sign-in on the phone must not find push switched off.
            self::assertTrue((bool) $device->fresh()->notifications_enabled);
            self::assertNotNull($device->fresh()->push_token_hash);
        }
    }

    // ---- web: password change and session revocation ----------------------

    public function test_web_password_change_unlinks_phones_and_removes_restore_credentials(): void
    {
        $user = $this->login($this->person('web-password'));
        $other = $this->person('web-password-other');
        $device = $this->device($user, 'phone', $this->token($user));
        $otherDevice = $this->device($other, 'phone', $this->token($other));
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->put('/account/password', [
            'current_password' => self::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasNoErrors();

        $this->assertPhoneAccessEnded($user, $device);
        $this->assertPhoneAccessKept($other, $otherDevice);
    }

    public function test_web_revoke_other_sessions_unlinks_phones_removes_restore_credentials_and_replaces_remember_token(): void
    {
        $user = $this->person('web-others');
        $user->forceFill(['remember_token' => 'synthetic-before'])->save();
        $this->login($user);
        $other = $this->person('web-others-other');
        $device = $this->device($user, 'phone', $this->token($user));
        $otherDevice = $this->device($other, 'phone', $this->token($other));
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->delete('/account/sessions')->assertSessionHasNoErrors();

        $this->assertPhoneAccessEnded($user, $device);
        $this->assertPhoneAccessKept($other, $otherDevice);
        self::assertNotSame('synthetic-before', (string) $user->fresh()->remember_token);
        self::assertSame(60, strlen((string) $user->fresh()->remember_token));
    }

    public function test_remember_cookie_alone_signs_in_while_its_session_is_not_revoked(): void
    {
        $user = $this->person('remember-control');
        $cookie = $this->loginRemembered($user);
        $before = $this->activeSessions($user);

        $this->freshBrowser();
        $this->withUnencryptedCookie($this->recallerName(), $cookie)->get('/account')->assertOk();

        self::assertSame($before + 1, $this->activeSessions($user));
    }

    public function test_remember_cookie_stops_working_when_its_session_is_revoked_on_the_web(): void
    {
        $user = $this->person('remember-web');
        $cookie = $this->loginRemembered($user);
        $row = UserLoginSession::query()->where('user_id', $user->id)->where('remembered', true)->sole();

        $this->delete('/account/sessions/'.$row->id)->assertSessionHasNoErrors();
        self::assertNotNull($row->fresh()->revoked_at);
        $before = $this->activeSessions($user);

        $this->freshBrowser();
        $this->withUnencryptedCookie($this->recallerName(), $cookie)->get('/account')->assertRedirect(route('login'));

        self::assertSame($before, $this->activeSessions($user));
    }

    public function test_remember_cookie_stops_working_when_its_session_is_revoked_through_the_api(): void
    {
        $user = $this->person('remember-api');
        $cookie = $this->loginRemembered($user);
        $row = UserLoginSession::query()->where('user_id', $user->id)->where('remembered', true)->sole();
        $token = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;

        $this->freshBrowser();
        $this->withToken($token)->deleteJson('/api/v1/me/sessions/web/'.$row->id)->assertOk();
        self::assertNotNull($row->fresh()->revoked_at);

        $this->freshBrowser();
        $this->withUnencryptedCookie($this->recallerName(), $cookie)->get('/account')->assertRedirect(route('login'));

        self::assertSame(0, $this->activeSessions($user));
    }

    public function test_revoking_a_session_that_was_not_remembered_keeps_the_remember_token(): void
    {
        $user = $this->person('remember-kept');
        $user->forceFill(['remember_token' => 'synthetic-before'])->save();
        $this->login($user);
        $row = UserLoginSession::query()->where('user_id', $user->id)->where('remembered', false)->sole();

        $this->delete('/account/sessions/'.$row->id)->assertSessionHasNoErrors();

        self::assertNotNull($row->fresh()->revoked_at);
        self::assertSame('synthetic-before', (string) $user->fresh()->remember_token);
    }

    // ---- API: password, sessions, sign-out --------------------------------

    public function test_api_password_change_unlinks_phones_and_removes_restore_credentials(): void
    {
        $user = $this->person('api-password');
        $other = $this->person('api-password-other');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30));
        $device = $this->device($user, 'phone', (int) $plain->accessToken->id);
        $otherDevice = $this->device($other, 'phone', $this->token($other));
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->withToken($plain->plainTextToken)->putJson('/api/v1/me/password', [
            'current_password' => self::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();

        $this->assertPhoneAccessEnded($user, $device);
        $this->assertPhoneAccessKept($other, $otherDevice);
    }

    public function test_api_revoke_other_sessions_removes_restore_credentials_and_replaces_remember_token(): void
    {
        $user = $this->person('api-others');
        $user->forceFill(['remember_token' => 'synthetic-before'])->save();
        $other = $this->person('api-others-other');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->withToken($plain)->deleteJson('/api/v1/me/sessions/others')->assertOk();

        self::assertSame(0, RestoreCredential::query()->where('user_id', $user->id)->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $other->id)->count());
        self::assertNotSame('synthetic-before', (string) $user->fresh()->remember_token);
    }

    public function test_api_revoke_one_session_removes_restore_credentials(): void
    {
        $user = $this->person('api-one');
        $other = $this->person('api-one-other');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;
        $second = $this->token($user);
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->withToken($plain)->deleteJson('/api/v1/me/sessions/api/'.$second)->assertOk();

        self::assertSame(0, RestoreCredential::query()->where('user_id', $user->id)->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $other->id)->count());
    }

    public function test_api_sign_out_removes_restore_credentials(): void
    {
        $user = $this->person('api-signout');
        $other = $this->person('api-signout-other');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->withToken($plain)->deleteJson('/api/v1/auth/token')->assertNoContent();

        self::assertSame(0, RestoreCredential::query()->where('user_id', $user->id)->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $other->id)->count());
    }

    public function test_account_deletion_request_removes_restore_credentials_at_once(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = $this->person('api-deletion');
        $other = $this->person('api-deletion-other');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->withToken($plain)->postJson('/api/v1/account/deletion', ['password' => self::PASSWORD])->assertStatus(202);

        self::assertSame(0, RestoreCredential::query()->where('user_id', $user->id)->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $other->id)->count());
    }

    // ---- restore sign-in leaves a security event --------------------------

    public function test_restore_sign_in_writes_a_security_event_for_the_account(): void
    {
        config()->set('restore_credentials.enabled', true);
        config()->set('passkeys.relying_party_id', 'cms.example.test');
        config()->set('passkeys.allowed_origins', ['android:apk-key-hash:synthetic-test-apk-hash']);
        $user = $this->person('restore-event');
        $passkey = RestoreCredential::query()->findOrFail($this->restoreCredential($user));
        // The WebAuthn ceremony itself is covered by RestoreCredentialWebAuthnCeremonyTest; here it is accepted as valid.
        $this->app->bind(VerifyPasskey::class, static fn () => new class($passkey) extends VerifyPasskey {
            public function __construct(private readonly Passkey $passkey)
            {
            }

            public function __invoke(
                PublicKeyCredential $credential,
                PublicKeyCredentialRequestOptions $options,
                ?PasskeyUser $user = null,
            ): Passkey {
                return $this->passkey;
            }
        });

        $ceremony = $this->getJson('/api/v1/auth/restore/options')->assertOk()->json('data');
        $rawId = Base64UrlSafe::encodeUnpadded(random_bytes(32));
        $this->postJson('/api/v1/auth/restore/verify', [
            'ceremony_id' => $ceremony['ceremony_id'],
            'device_name' => 'Synthetic phone',
            'credential' => [
                'id' => $rawId,
                'rawId' => $rawId,
                'type' => 'public-key',
                'response' => [
                    'clientDataJSON' => Base64UrlSafe::encodeUnpadded((string) json_encode([
                        'type' => 'webauthn.get',
                        'challenge' => $ceremony['options']['challenge'],
                        'origin' => 'android:apk-key-hash:synthetic-test-apk-hash',
                    ])),
                    'authenticatorData' => Base64UrlSafe::encodeUnpadded(hash('sha256', 'cms.example.test', true).chr(0x01).pack('N', 1)),
                    'signature' => Base64UrlSafe::encodeUnpadded(random_bytes(64)),
                    'userHandle' => null,
                ],
            ],
        ])->assertStatus(201);

        $event = SecurityEvent::query()->where('event_type', 'auth.restore_credential_login')->sole();
        self::assertSame($user->id, (int) $event->user_id);
        self::assertSame('info', $event->severity);
        // The event must name the API session it created, readable in the stored context.
        self::assertSame((int) $user->tokens()->sole()->id, $event->context_json['api_session_id'] ?? null);
    }

    // ---- remaining places where a phone sign-in ends ----------------------

    public function test_api_revoke_of_a_web_session_keeps_restore_credentials(): void
    {
        $user = $this->person('api-web-kind');
        $this->login($user);
        $row = UserLoginSession::query()->where('user_id', $user->id)->sole();
        $plain = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;
        $this->restoreCredential($user);

        $this->freshBrowser();
        $this->withToken($plain)->deleteJson('/api/v1/me/sessions/web/'.$row->id)->assertOk();

        self::assertNotNull($row->fresh()->revoked_at);
        self::assertSame(1, RestoreCredential::query()->where('user_id', $user->id)->count());
    }

    public function test_api_session_revoke_that_fails_changes_neither_the_token_nor_the_restore_credentials(): void
    {
        $user = $this->person('api-atomic');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30))->plainTextToken;
        $second = $this->token($user);
        $this->restoreCredential($user);
        \Laravel\Sanctum\PersonalAccessToken::deleting(static function (): void {
            throw new \RuntimeException('Synthetic storage failure.');
        });

        try {
            $this->withToken($plain)->deleteJson('/api/v1/me/sessions/api/'.$second)->assertStatus(500);
        } finally {
            \Laravel\Sanctum\PersonalAccessToken::flushEventListeners();
        }

        self::assertSame(2, $user->tokens()->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $user->id)->count());
    }

    public function test_removing_a_device_through_the_api_removes_restore_credentials(): void
    {
        $user = $this->person('api-device');
        $other = $this->person('api-device-other');
        $plain = $user->createToken('phone', ['*'], now()->addDays(30));
        $device = $this->device($user, 'phone', (int) $plain->accessToken->id);
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->withToken($plain->plainTextToken)->deleteJson('/api/v1/devices/'.$device->id)->assertNoContent();

        self::assertSame(0, RestoreCredential::query()->where('user_id', $user->id)->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $other->id)->count());
    }

    public function test_admin_revoke_of_customer_sessions_unlinks_every_phone_and_removes_restore_credentials(): void
    {
        $customer = $this->person('admin-revoke-customer');
        $other = $this->person('admin-revoke-other');
        $linked = $this->device($customer, 'linked', $this->token($customer));
        // A phone whose token link is already gone still holds a push destination.
        $unlinked = $this->device($customer, 'unlinked', null);
        $otherDevice = $this->device($other, 'phone', $this->token($other));
        $this->restoreCredential($customer);
        $this->restoreCredential($other);
        $admin = User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'username' => 'admin-revoke-actor', 'email' => 'admin-revoke-actor@example.test',
            'first_name' => 'Synthetic', 'password_hash' => Hash::make(self::PASSWORD), 'status' => 'active',
        ]);

        \Laravel\Sanctum\Sanctum::actingAs($admin, ['*']);
        $this->deleteJson('/api/v1/admin/customer-portal/users/'.$customer->id.'/sessions')
            ->assertOk()->assertJsonPath('data.revoked_mobile_devices', 1);

        $this->assertPhoneAccessEnded($customer, $linked);
        self::assertNull($unlinked->fresh()->push_token_hash);
        self::assertNotNull($unlinked->fresh()->revoked_at);
        $this->assertPhoneAccessKept($other, $otherDevice);
    }

    public function test_terminal_password_reset_unlinks_phones_and_removes_restore_credentials(): void
    {
        $user = $this->person('cli-reset');
        $other = $this->person('cli-reset-other');
        $device = $this->device($user, 'phone', $this->token($user));
        $otherDevice = $this->device($other, 'phone', $this->token($other));
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->artisan('app:reset-user-password', ['login' => $user->username])
            ->expectsQuestion('Unesite novu lozinku (najmanje 12 karaktera)', self::NEW_PASSWORD)
            ->expectsQuestion('Ponovite novu lozinku', self::NEW_PASSWORD)
            ->assertExitCode(0);

        $this->assertPhoneAccessEnded($user, $device);
        $this->assertPhoneAccessKept($other, $otherDevice);
    }

    public function test_terminal_superadmin_setup_unlinks_phones_and_removes_restore_credentials_of_that_account(): void
    {
        $user = $this->person('cli-superadmin');
        $other = $this->person('cli-superadmin-other');
        $device = $this->device($user, 'phone', $this->token($user));
        $otherDevice = $this->device($other, 'phone', $this->token($other));
        $this->restoreCredential($user);
        $this->restoreCredential($other);

        $this->artisan('app:create-superadmin', [
            'username' => $user->username, 'email' => $user->email, '--password' => self::NEW_PASSWORD,
        ])->assertExitCode(0);

        $this->assertPhoneAccessEnded($user, $device);
        $this->assertPhoneAccessKept($other, $otherDevice);
    }

    // ---- helpers ----------------------------------------------------------

    private function person(string $username): User
    {
        $user = User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'),
            'username' => $username,
            'email' => $username.'@example.test',
            'first_name' => 'Synthetic',
            'password_hash' => Hash::make(self::PASSWORD),
            'status' => 'active',
        ]);
        \Illuminate\Support\Facades\RateLimiter::clear('account-password|'.$user->id);
        $user->notificationPreference()->create([
            'in_app_enabled' => false, 'email_enabled' => false, 'push_enabled' => true,
            'order_updates' => true, 'payment_alerts' => true,
            'warranty_updates' => true, 'warranty_expiry_alerts' => false,
        ]);

        return $user;
    }

    private function login(User $user): User
    {
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        return $user;
    }

    /** Signs in with "remember me" and returns the remember cookie exactly as the browser received it. */
    private function loginRemembered(User $user): string
    {
        $response = $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD, 'remember' => '1'])
            ->assertRedirect('/');
        $cookie = $response->getCookie($this->recallerName(), false);
        self::assertNotNull($cookie, 'The sign-in must issue a remember cookie.');

        return (string) $cookie->getValue();
    }

    private function recallerName(): string
    {
        return Auth::guard('web')->getRecallerName();
    }

    /** The test client keeps the guard user and session between requests; a different browser has neither. */
    private function freshBrowser(): void
    {
        Auth::forgetGuards();
        $this->app['session']->flush();
        $this->flushHeaders();
        Auth::shouldUse('web');
    }

    private function activeSessions(User $user): int
    {
        return UserLoginSession::query()->where('user_id', $user->id)
            ->whereNull('revoked_at')->whereNull('logged_out_at')->count();
    }

    private function token(User $user, mixed $expiresAt = 'default'): int
    {
        return (int) $user->createToken('Synthetic phone', ['*'], $expiresAt === 'default' ? now()->addDays(30) : $expiresAt)
            ->accessToken->id;
    }

    private function device(User $user, string $suffix, ?int $tokenId): MobileDevice
    {
        $pushToken = 'ExponentPushToken[synthetic-'.$user->id.'-'.$suffix.']';

        return $user->mobileDevices()->create([
            'personal_access_token_id' => $tokenId,
            'installation_id' => (string) Str::uuid(),
            'platform' => 'android', 'device_name' => 'Synthetic '.$suffix,
            'push_provider' => 'expo', 'push_token' => $pushToken,
            'push_token_hash' => hash('sha256', $pushToken),
            'notifications_enabled' => true, 'last_seen_at' => now(),
        ]);
    }

    private function restoreCredential(User $user): int
    {
        return (int) DB::table('restore_credentials')->insertGetId([
            'user_id' => $user->id,
            'name' => 'Android Restore Credential',
            'credential_id' => Base64UrlSafe::encodeUnpadded(random_bytes(32)),
            'credential' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function enqueue(User $user): int
    {
        return app(MobilePushOutboxService::class)->enqueue($user, [
            'event' => 'order.status_changed',
            'title' => 'Synthetic', 'message' => 'Disposable proof',
            'order_id' => 37,
        ]);
    }

    private function assertPhoneAccessEnded(User $user, MobileDevice $device): void
    {
        self::assertSame(0, $user->tokens()->count());
        self::assertSame(0, RestoreCredential::query()->where('user_id', $user->id)->count());
        $device = $device->fresh();
        self::assertNull($device->personal_access_token_id);
        self::assertNull($device->push_token_hash);
        self::assertNull($device->getRawOriginal('push_token'));
        self::assertFalse((bool) $device->notifications_enabled);
        self::assertNotNull($device->revoked_at);
    }

    private function assertPhoneAccessKept(User $user, MobileDevice $device): void
    {
        self::assertSame(1, $user->tokens()->count());
        self::assertSame(1, RestoreCredential::query()->where('user_id', $user->id)->count());
        $device = $device->fresh();
        self::assertNotNull($device->personal_access_token_id);
        self::assertNotNull($device->push_token_hash);
        self::assertNull($device->revoked_at);
    }
}
