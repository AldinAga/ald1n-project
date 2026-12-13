<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Support\Facades\Cache;

/**
 * Zaštita za alate za pisanje (kasnije faze; faza 1 nema nijedan).
 *  - dvostepena potvrda: prvi poziv vraća pregled i jednokratni potpis, drugi poziv sa potpisom izvršava;
 *    potpis važi mcp.confirmation_ttl_seconds, vezan je za token, alat i tačne argumente;
 *  - dnevna kapa pisanja po tokenu (mcp.write_daily_cap, default 200).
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

    /** Troši jedan upis iz dnevne kape; false kad je kapa potrošena. */
    public function consume(int $tokenId): bool
    {
        $key = 'mcp:writes:'.$tokenId.':'.now()->format('Y-m-d');
        Cache::add($key, 0, now()->endOfDay()->addMinute());
        $used = (int) Cache::increment($key);

        return $used <= (int) config('mcp.write_daily_cap', 200);
    }

    /** @param array<string,mixed> $args */
    private function sign(int $tokenId, string $tool, array $args, int $expires): string
    {
        unset($args['confirmation']);
        ksort($args);

        return hash_hmac('sha256', $tokenId.'|'.$tool.'|'.json_encode($args).'|'.$expires, (string) config('app.key'));
    }
}
