<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Token of the trazimnudim partner feed. Only the SHA-256 fingerprint is stored (settings table, no migration).
 * Order of authority: a fingerprint saved on the Integrations screen, then the env fingerprint (a reserve that
 * holds until the screen generates or revokes a token). A revoked or unreadable stored value never falls back to env.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdFeedTokenService
{
    public const KEY_HASH = 'ad_feed_trazimnudim_token_sha256';
    public const KEY_SET_AT = 'ad_feed_trazimnudim_token_set_at';
    public const REVOKED = 'revoked';
    private const LAST_CALL_CACHE = 'ad-feed.trazimnudim.last-ok';

    public function __construct(private readonly SettingsService $settings)
    {
    }

    /** @return array{source:'settings'|'env'|'revoked'|'none', hash:?string} */
    public function resolve(): array
    {
        $stored = strtolower(trim((string) $this->settings->get(self::KEY_HASH, '')));
        if ($stored !== '') {
            // Anything stored that is not a SHA-256 hex (including "revoked") answers 401 for every caller.
            return preg_match('/^[a-f0-9]{64}$/', $stored) === 1
                ? ['source' => 'settings', 'hash' => $stored]
                : ['source' => 'revoked', 'hash' => null];
        }

        $env = strtolower(trim((string) config('services.ad_feed.trazimnudim_token_sha256', '')));

        return preg_match('/^[a-f0-9]{64}$/', $env) === 1
            ? ['source' => 'env', 'hash' => $env]
            : ['source' => 'none', 'hash' => null];
    }

    /** Creates a new token, stores its fingerprint and returns the raw value (the caller shows it once). */
    public function generate(?int $userId): string
    {
        $raw = 'tnd_'.bin2hex(random_bytes(32));
        $this->settings->putMany([
            self::KEY_HASH => hash('sha256', $raw),
            self::KEY_SET_AT => now()->toIso8601String(),
        ], $userId);
        Cache::forget(self::LAST_CALL_CACHE);

        return $raw;
    }

    public function revoke(?int $userId): void
    {
        $this->settings->putMany([self::KEY_HASH => self::REVOKED, self::KEY_SET_AT => now()->toIso8601String()], $userId);
    }

    public function touchLastCall(): void
    {
        Cache::put(self::LAST_CALL_CACHE, now()->toIso8601String(), now()->addDays(90));
    }

    public function lastCallAt(): ?string
    {
        $value = Cache::get(self::LAST_CALL_CACHE);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function changedAt(): ?string
    {
        $value = trim((string) $this->settings->get(self::KEY_SET_AT, ''));

        return $value !== '' ? $value : null;
    }
}
