<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Models\User;
use InvalidArgumentException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Izdavanje i opoziv MCP tokena. Token je Sanctum personal access token (u bazi samo SHA-256 hash),
 * naziv počinje sa "mcp:", sposobnosti su izričite ("mcp:read"), nikad "*".
 */
final class McpTokenService
{
    public const NAME_PREFIX = 'mcp:';
    public const ABILITY_READ = 'mcp:read';
    public const ABILITY_WRITE = 'mcp:write';

    public function issue(User $user, string $label = 'claude', ?int $ttlDays = null, bool $write = false): NewAccessToken
    {
        if (!$user->hasRole('superadmin') || $user->status !== 'active' || $user->retired_at !== null) {
            throw new InvalidArgumentException('MCP token se izdaje samo aktivnom SuperAdministratoru.');
        }
        $label = preg_replace('/[^a-z0-9._-]+/i', '-', $label) ?: 'claude';
        $maxDays = max(1, (int) config('mcp.token_max_days', 90));
        if ($ttlDays !== null && $ttlDays > $maxDays) {
            throw new InvalidArgumentException('Rok MCP tokena ne može biti duži od '.$maxDays.' dana.');
        }
        $days = min($maxDays, max(1, $ttlDays ?? (int) config('mcp.token_ttl_days', 30)));

        // Podrazumijevano samo čitanje; mcp:write se dodaje izričito (mcp:token --write) i radi tek uz MCP_WRITE_ENABLED=true.
        $abilities = $write ? [self::ABILITY_READ, self::ABILITY_WRITE] : [self::ABILITY_READ];

        return $user->createToken(self::NAME_PREFIX.mb_substr($label, 0, 40).'-'.now()->format('Ymd'), $abilities, now()->addDays($days));
    }

    /** MCP token: naziv "mcp:*" ili izričita sposobnost mcp:read/mcp:write (sposobnost "*" običnog tokena se ne računa). */
    public static function isMcpToken(PersonalAccessToken $token): bool
    {
        $abilities = (array) $token->abilities;

        return str_starts_with((string) $token->name, self::NAME_PREFIX)
            || in_array(self::ABILITY_READ, $abilities, true)
            || in_array(self::ABILITY_WRITE, $abilities, true);
    }

    /** @return int broj opozvanih tokena */
    public function revoke(?User $user = null, ?int $tokenId = null): int
    {
        $query = PersonalAccessToken::query()->where('name', 'like', self::NAME_PREFIX.'%');
        if ($user !== null) {
            $query->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->getKey());
        }
        if ($tokenId !== null) {
            $query->where('id', $tokenId);
        }

        return (int) $query->delete();
    }
}
