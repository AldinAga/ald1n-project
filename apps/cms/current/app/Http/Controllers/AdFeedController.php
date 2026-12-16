<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AdFeedService;
use App\Services\AdFeedTokenService;
use App\Services\PublicStorefrontStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Token-protected product feed for classified-ad partners.
 * Fails closed: no configured token hash, or the storefront switched OFF
 * (its media would 404 then), answers 404 and reveals nothing.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdFeedController extends Controller
{
    public function trazimnudim(Request $request, AdFeedService $feed, AdFeedTokenService $tokens): JsonResponse
    {
        // Fingerprint saved on the Integrations screen first, env fingerprint as the reserve; a revoked token never falls back to env.
        $resolved = $tokens->resolve();
        abort_if($resolved['source'] === 'none', 404);
        abort_unless(app(PublicStorefrontStateService::class)->isOpen(), 404);

        $token = (string) $request->bearerToken();
        if ($resolved['hash'] === null || $token === '' || strlen($token) > 256 || !hash_equals($resolved['hash'], hash('sha256', $token))) {
            return response()->json(['error' => 'unauthorized'], 401, [
                'WWW-Authenticate' => 'Bearer',
                'Cache-Control' => 'no-store',
            ]);
        }

        $tokens->touchLastCall();

        try {
            $payload = $feed->build();
        } catch (\LengthException) {
            // Never a truncated list: the partner treats a missing SKU as "remove the ad".
            return response()->json(['error' => 'feed_too_large'], 503, ['Cache-Control' => 'no-store']);
        }

        return response()->json($payload, 200, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
