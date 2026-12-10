<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Login, buyer registration and password reset (request and confirmation) are limited twice:
 * 10 attempts per minute per IP and 5 per minute per identifier, as two separate buckets.
 */
final class AuthAttemptThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Synthetic-Login-Password123';

    private static ?int $sequence = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config()->set('services.turnstile.enabled', false);
    }

    /** @return array<string,array{0:string,1:string}> path and identifier field */
    public static function endpoints(): array
    {
        return [
            'login' => ['/login', 'login'],
            'registration' => ['/registracija', 'email'],
            'reset request' => ['/forgot-password', 'email'],
            'reset confirmation' => ['/reset-password', 'token'],
        ];
    }

    #[DataProvider('endpoints')]
    public function test_eleventh_attempt_from_one_ip_is_429_even_with_a_new_identifier_each_time(string $path, string $field): void
    {
        $ip = $this->ip();
        for ($i = 1; $i <= 10; $i++) {
            self::assertNotSame(429, $this->attempt($path, $field, $this->identifier($field), $ip)->getStatusCode(), "attempt $i");
        }

        $this->attempt($path, $field, $this->identifier($field), $ip)->assertStatus(429);
        // Another address is untouched.
        self::assertNotSame(429, $this->attempt($path, $field, $this->identifier($field), $this->ip())->getStatusCode());
    }

    #[DataProvider('endpoints')]
    public function test_sixth_attempt_for_one_identifier_is_429_from_another_ip_and_other_identifiers_are_untouched(string $path, string $field): void
    {
        $identifier = $this->identifier($field);
        for ($i = 1; $i <= 5; $i++) {
            self::assertNotSame(429, $this->attempt($path, $field, $identifier, $this->ip())->getStatusCode(), "attempt $i");
        }

        $sixthIp = $this->ip();
        $this->attempt($path, $field, $identifier, $sixthIp)->assertStatus(429);
        // The same address with a different identifier still gets through: the buckets are separate.
        self::assertNotSame(429, $this->attempt($path, $field, $this->identifier($field), $sixthIp)->getStatusCode());
    }

    public function test_identifier_is_trimmed_and_lowercased_before_it_is_counted(): void
    {
        $email = 'Mixed.Case.'.Str::lower(Str::random(8)).'@Example.test';
        foreach ([$email, strtolower($email), '  '.$email.'  ', strtoupper($email), $email] as $variant) {
            self::assertNotSame(429, $this->attempt('/login', 'login', $variant, $this->ip())->getStatusCode());
        }

        $this->attempt('/login', 'login', ' '.strtolower($email), $this->ip())->assertStatus(429);
    }

    public function test_existing_and_unknown_accounts_get_the_same_429(): void
    {
        $this->freezeTime();
        $known = User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'),
            'username' => 'throttle-known-'.Str::lower(Str::random(6)),
            'email' => 'throttle-known-'.Str::lower(Str::random(6)).'@example.test',
            'first_name' => 'Throttle Synthetic',
            'password_hash' => Hash::make(self::PASSWORD),
            'status' => 'active',
        ]);
        $unknown = 'nobody-'.Str::lower(Str::random(8)).'@example.test';

        $blocked = [];
        foreach ([$known->email, $unknown] as $identifier) {
            for ($i = 1; $i <= 5; $i++) {
                $this->attempt('/login', 'login', $identifier, $this->ip(), 'Wrong-Password-123');
            }
            $blocked[] = $this->attempt('/login', 'login', $identifier, $this->ip(), self::PASSWORD);
        }

        $blocked[0]->assertStatus(429);
        $blocked[1]->assertStatus(429);
        // The CSP nonce differs per response; everything else must be identical.
        $strip = static fn (TestResponse $r): string => (string) preg_replace('/nonce="[^"]*"/', 'nonce=""', (string) $r->getContent());
        self::assertSame($strip($blocked[0]), $strip($blocked[1]));
        self::assertSame($blocked[0]->headers->get('Retry-After'), $blocked[1]->headers->get('Retry-After'));
        self::assertGuest();
    }

    public function test_reset_request_gets_the_same_429_for_known_and_unknown_emails(): void
    {
        $this->freezeTime();
        $known = User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'),
            'username' => 'throttle-reset-'.Str::lower(Str::random(6)),
            'email' => 'throttle-reset-'.Str::lower(Str::random(6)).'@example.test',
            'first_name' => 'Throttle Synthetic',
            'password_hash' => Hash::make(self::PASSWORD),
            'status' => 'active',
        ]);

        $blocked = [];
        foreach ([$known->email, 'nobody-'.Str::lower(Str::random(8)).'@example.test'] as $email) {
            for ($i = 1; $i <= 5; $i++) {
                $this->attempt('/forgot-password', 'email', $email, $this->ip());
            }
            $blocked[] = $this->attempt('/forgot-password', 'email', $email, $this->ip())->assertStatus(429);
        }

        $strip = static fn (TestResponse $r): string => (string) preg_replace('/nonce="[^"]*"/', 'nonce=""', (string) $r->getContent());
        self::assertSame($strip($blocked[0]), $strip($blocked[1]));
    }

    public function test_reset_request_keeps_its_hourly_cap_per_email(): void
    {
        $this->freezeTime();
        $email = $this->identifier('email');
        for ($minute = 0; $minute < 2; $minute++) {
            for ($i = 1; $i <= 5; $i++) {
                self::assertNotSame(429, $this->attempt('/forgot-password', 'email', $email, $this->ip())->getStatusCode());
            }
            $this->travel(61)->seconds();
        }

        // The per-minute buckets have reset, but ten requests already went out this hour.
        $this->attempt('/forgot-password', 'email', $email, $this->ip())->assertStatus(429);
    }

    public function test_a_forged_forwarded_for_header_does_not_open_a_new_ip_bucket(): void
    {
        // Ten attempts from one address, each claiming a different client in the forwarding headers.
        $ip = $this->ip();
        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->withHeaders(['X-Forwarded-For' => '198.51.100.'.$i, 'CF-Connecting-IP' => '198.51.100.'.($i + 50)])
                ->post('/login', ['login' => $this->identifier('login'), 'password' => 'x']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(['X-Forwarded-For' => '198.51.100.200', 'CF-Connecting-IP' => '198.51.100.201'])
            ->post('/login', ['login' => $this->identifier('login'), 'password' => 'x'])
            ->assertStatus(429);
    }

    public function test_api_login_answers_429_json_after_five_attempts_for_one_identifier(): void
    {
        $identifier = $this->identifier('login');
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $this->ip()])
                ->postJson('/api/v1/auth/token', ['login' => $identifier, 'password' => 'x', 'device_name' => 'phpunit']);
            self::assertNotSame(429, $response->getStatusCode());
        }

        $this->withServerVariables(['REMOTE_ADDR' => $this->ip()])
            ->postJson('/api/v1/auth/token', ['login' => $identifier, 'password' => 'x', 'device_name' => 'phpunit'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'rate_limited');
    }

    private function attempt(string $path, string $field, string $identifier, string $ip, string $password = 'Wrong-Password-123'): TestResponse
    {
        $body = [$field => $identifier];
        if ($field === 'login') {
            $body['password'] = $password;
        }
        if ($field === 'token') {
            $body['password'] = 'New-Synthetic-Pass123';
            $body['password_confirmation'] = 'New-Synthetic-Pass123';
        }

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post($path, $body);
    }

    /** Limiter counters can outlive a test, so every identifier and address is fresh. */
    private function identifier(string $field): string
    {
        return $field === 'token' ? Str::random(80) : 'synthetic-'.Str::lower(Str::random(10)).'@example.test';
    }

    private function ip(): string
    {
        self::$sequence ??= random_int(0, 20000);
        self::$sequence++;

        return sprintf('198.18.%d.%d', intdiv(self::$sequence, 250) % 250, self::$sequence % 250 + 1);
    }
}
