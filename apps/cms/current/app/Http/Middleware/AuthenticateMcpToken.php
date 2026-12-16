<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Mcp\McpTokenService;
use App\Models\User;
use App\Services\SecurityEventLogger;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikacija za /mcp: samo namjenski token (naziv "mcp:*", sposobnost "mcp:read") SuperAdministratora.
 * Običan API token (mobilna aplikacija) se ovdje ne prihvata, a MCP token ne radi na /api/v1.
 */
final class AuthenticateMcpToken
{
    public function __construct(private readonly SecurityEventLogger $security)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!config('mcp.enabled')) {
            return $this->fail(404, 'Nije pronađeno.');
        }
        if (config('mcp.require_https') && !$request->isSecure() && strtolower((string) $request->header('X-Forwarded-Proto')) !== 'https') {
            return $this->denied($request, 403, 'https_required', 'HTTPS je obavezan.');
        }
        $origin = $request->headers->get('Origin');
        if ($origin !== null && !in_array($origin, (array) config('mcp.allowed_origins', []), true)) {
            return $this->denied($request, 403, 'origin_not_allowed', 'Origin nije dozvoljen.');
        }

        $failKey = 'mcp-auth-fail:'.$request->ip();
        $plain = $request->bearerToken();
        $token = is_string($plain) && $plain !== '' ? PersonalAccessToken::findToken($plain) : null;
        $user = $token?->tokenable;

        if ($token === null || !$user instanceof User || $this->expired($token) || !$this->eligible($user)) {
            if (RateLimiter::tooManyAttempts($failKey, (int) config('mcp.auth_failures_per_minute', 20))) {
                // Jedan zapis po IP-u i minuti: napadač ne može napuniti tabelu preko ograničenja.
                if (Cache::add('mcp-auth-429-logged:'.$request->ip(), 1, 60)) {
                    $this->logFailure($request, 429, 'too_many_failures');
                }

                return $this->fail(429, 'Previše pokušaja.', ['Retry-After' => (string) RateLimiter::availableIn($failKey)]);
            }
            RateLimiter::hit($failKey, 60);
            $reason = match (true) {
                $token === null => $plain === null || $plain === '' ? 'no_token' : 'unknown_token',
                $this->expired($token) => 'expired_token',
                default => 'owner_not_eligible',
            };
            $this->logFailure($request, 401, $reason, $token?->id);

            return $this->fail(401, 'Prijava je obavezna.', ['WWW-Authenticate' => 'Bearer realm="mcp"']);
        }

        if (!str_starts_with((string) $token->name, McpTokenService::NAME_PREFIX)
            || !in_array(McpTokenService::ABILITY_READ, (array) $token->abilities, true)) {
            return $this->denied($request, 403, 'missing_ability', 'Token nema sposobnost mcp:read.', $token->id);
        }

        $limitKey = 'mcp-token:'.$token->id;
        $max = (int) config('mcp.rate_limit_per_minute', 60);
        if (RateLimiter::tooManyAttempts($limitKey, $max)) {
            if (Cache::add('mcp-rate-429-logged:'.$token->id, 1, 60)) {
                $this->logFailure($request, 429, 'rate_limited', $token->id);
            }

            return $this->fail(429, 'Previše zahtjeva.', ['Retry-After' => (string) RateLimiter::availableIn($limitKey)]);
        }
        RateLimiter::hit($limitKey, 60);

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        $request->setUserResolver(static fn (): User => $user);
        $request->attributes->set('mcp_token', $token);

        return $next($request);
    }

    private function expired(PersonalAccessToken $token): bool
    {
        // MCP token uvijek nosi sopstveni rok (mcp.token_ttl_days); token bez roka se ne prihvata.
        return $token->expires_at === null || $token->expires_at->isPast();
    }

    private function eligible(User $user): bool
    {
        return $user->status === 'active' && $user->retired_at === null && $user->hasRole('superadmin');
    }

    private function denied(Request $request, int $status, string $reason, string $message, ?int $keyId = null): JsonResponse
    {
        $this->logFailure($request, $status, $reason, $keyId);

        return $this->fail($status, $message);
    }

    /** Bez tokena i bez teksta zaglavlja: samo razlog, status i interni ID zapisa tokena. */
    private function logFailure(Request $request, int $status, string $reason, ?int $keyId = null): void
    {
        $this->security->log('mcp.auth_failed', 'warning', $request, ['status' => $status, 'reason' => $reason, 'key_id' => $keyId]);
    }

    /** @param array<string,string> $headers */
    private function fail(int $status, string $message, array $headers = []): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => null,
            'error' => ['code' => -32001, 'message' => $message],
        ], $status, $headers);
    }
}
