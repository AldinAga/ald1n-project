<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Mcp\McpTokenService;
use App\Support\ApiErrorResponse;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registrovan globalno na API grupu (bez izuzetka): MCP token radi samo na /mcp, a ta ruta nije u API grupi.
 * Mora sam potražiti token jer se grupni middleware izvršava prije auth:sanctum na ruti.
 */
final class RejectMcpTokenOutsideMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = is_string($plain) && $plain !== '' ? PersonalAccessToken::findToken($plain) : null;

        if ($token !== null && McpTokenService::isMcpToken($token)) {
            return ApiErrorResponse::make($request, 'Nemate potrebnu dozvolu.', 'forbidden', 403);
        }

        return $next($request);
    }
}
