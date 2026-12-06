<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\SensitiveDataSanitizer;
use PHPUnit\Framework\TestCase;

final class SensitiveDataSanitizerTest extends TestCase
{
    public function test_nested_secrets_are_redacted(): void
    {
        $clean = (new SensitiveDataSanitizer())->sanitize([
            'email' => 'user@example.test',
            'database' => ['DB_PASSWORD' => 'never-store-this'],
            'payload' => ['token' => 'private-token', 'safe' => 'value'],
        ]);

        self::assertSame('user@example.test', $clean['email']);
        self::assertSame('[REDACTED]', $clean['database']['DB_PASSWORD']);
        self::assertSame('[REDACTED]', $clean['payload']['token']);
        self::assertSame('value', $clean['payload']['safe']);
    }

    public function test_turnstile_keys_stay_redacted_while_plain_settings_are_logged(): void
    {
        $clean = (new SensitiveDataSanitizer())->sanitize([
            'turnstile_enabled' => true,
            'turnstile_expected_hostname' => 'cms.example.com',
            'turnstile_credential_replaced' => true,
            'turnstile_secret_key' => 'never-store-this',
            'turnstile_site_key' => 'site-key-value',
            'cf-turnstile-response' => 'challenge-answer',
            'turnstile_response' => 'challenge-answer',
        ]);

        self::assertTrue($clean['turnstile_enabled']);
        self::assertSame('cms.example.com', $clean['turnstile_expected_hostname']);
        self::assertTrue($clean['turnstile_credential_replaced']);
        foreach (['turnstile_secret_key', 'turnstile_site_key', 'cf-turnstile-response', 'turnstile_response'] as $key) {
            self::assertSame('[REDACTED]', $clean[$key], $key);
        }
    }
}
