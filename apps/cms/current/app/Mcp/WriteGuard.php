<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Support\Facades\Cache;

/**
 * Zaštita za alate za pisanje:
 *  - dvostepena potvrda: prvi poziv vraća pregled i potpisan confirm_token, drugi poziv sa tokenom izvršava;
 *    token važi mcp.confirmation_ttl_seconds, vezan je za MCP token, alat i tačne argumente, a jednokratan je;
 *  - dnevna kapa pisanja po korisniku (mcp.write_daily_cap, default 200), svaka pojedinačna izmjena je jedan upis.
 */
final class WriteGuard
{
    /** @param array<string,mixed> $args */
    public function issueConfirmation(int $tokenId, string $tool, array $args): string
    {
        $expires = now()->timestamp + (int) config('mcp.confirmation_ttl_seconds', 300);

        return $expires.'.'.$this->sign($tokenId, $tool, $args, $expires);
    }

    /** @param array<string,mixed> $args */
    public function verifyConfirmation(string $confirmation, int $tokenId, string $tool, array $args): bool
    {
        [$expires, $signature] = array_pad(explode('.', $confirmation, 2), 2, '');
        if (!ctype_digit($expires) || (int) $expires < now()->timestamp) {
            return false;
        }

        return hash_equals($this->sign($tokenId, $tool, $args, (int) $expires), $signature);
    }

    /** Označava potvrdu iskorištenom (atomično); false ako je već iskorištena. */
    public function redeem(string $confirmation): bool
    {
        return Cache::add('mcp:confirm-used:'.hash('sha256', $confirmation), 1, now()->addSeconds((int) config('mcp.confirmation_ttl_seconds', 300) + 60));
    }

    /** Troši jedan upis iz dnevne kape korisnika; false kad je kapa potrošena. */
    public function consume(int $userId): bool
    {
        $key = 'mcp:writes:'.$userId.':'.now()->format('Y-m-d');
        Cache::add($key, 0, now()->endOfDay()->addMinute());
        $used = (int) Cache::increment($key);

        return $used <= (int) config('mcp.write_daily_cap', 200);
    }

    /** @param array<string,mixed> $args */
    private function sign(int $tokenId, string $tool, array $args, int $expires): string
    {
        unset($args['confirm_token']);
        ksort($args);

        return hash_hmac('sha256', $tokenId.'|'.$tool.'|'.json_encode($args).'|'.$expires, (string) config('app.key'));
    }
}
