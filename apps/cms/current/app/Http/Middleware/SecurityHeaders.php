<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('_csp_nonce', $nonce);
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Content-Security-Policy', "base-uri 'none'; frame-ancestors 'self'; form-action 'self'; object-src 'none'; frame-src 'self' https://challenges.cloudflare.com https://www.youtube-nocookie.com https://www.youtube.com; script-src 'nonce-{$nonce}'; script-src-attr 'none'");

        // Successful public shop pages get their own stricter CSP from
        // PublicNoScriptCsp (one nonce'd theme script, B1149); registration
        // has its own Turnstile policy. Their cache headers are set below.
        $publicPolicy = $request->isMethod('GET') && $response->getStatusCode() === 200
            && $request->routeIs('public-shop.catalog', 'public-shop.show', 'public-shop.cart',
                'public-shop.checkout', 'public-shop.order.show', 'public-shop.register');
        if (str_starts_with(strtolower((string) $headers->get('Content-Type')), 'text/html')
            && !$response->isRedirection() && !$publicPolicy) {
            $headers->set('Cache-Control', 'private, no-store, max-age=0');
            $headers->set('Pragma', 'no-cache');
        }

        // Session-specific carts and checkout forms contain CSRF tokens,
        // purchase nonces and sometimes redisplayed buyer data. Revalidation
        // alone (no-cache) still permits storage, so prohibit storage explicitly.
        // B877: public dynamic images are still gated by emergency OFF.
        // Only a served image (200/304) keeps the controller's private,
        // revalidate-always policy; their 404/error responses are not stored.
        if ($request->routeIs('public-shop.media',
            'public-shop.cart', 'public-shop.cart.*',
            'public-shop.checkout', 'public-shop.checkout.*')) {
            if (!($request->routeIs('public-shop.media') && in_array($response->getStatusCode(), [200, 304], true))) {
                $headers->set('Cache-Control', 'private, no-store, max-age=0');
                $headers->set('Pragma', 'no-cache');
            }
            $headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        // B1149: catalog and product pages carry this response's CSP nonce
        // (and a CSRF token in the add-to-cart forms). No cache may store and
        // replay them, so they are never stored, like cart and checkout.
        // Robots headers stay as they are (noindex is set by .htaccess).
        if ($request->routeIs('public-shop.catalog', 'public-shop.show')
            && str_starts_with(strtolower((string) $headers->get('Content-Type')), 'text/html')) {
            $headers->set('Cache-Control', 'private, no-store, max-age=0');
            $headers->set('Pragma', 'no-cache');
        }

        // Guest order pages contain a bearer credential in the path.
        // Prevent any referrer exposure even to other same-origin routes.
        if ($request->routeIs('public-shop.order.*')) {
            $headers->set('Referrer-Policy', 'no-referrer');
            $headers->set('Cache-Control', 'private, no-store, max-age=0');
            $headers->set('Pragma', 'no-cache');
            $headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        if ($request->isSecure() && app()->environment('production')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Activation and password reset GET URLs contain one-time bearer
        // secrets. Never send them as a Referrer, allow browser storage or
        // expose the pages to search indexing. The same protection covers
        // OAuth state/code callbacks and prospective buyer registration forms.
        if ($request->routeIs('login', 'login.store', 'logout', 'password.*',
            'customer-activation.*', 'public-shop.register',
            'public-shop.register.submit', 'auth.google.*')) {
            $headers->set('Cache-Control', 'private, no-store, max-age=0');
            $headers->set('Pragma', 'no-cache');
            $headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
            $headers->set('Referrer-Policy', 'no-referrer');
        }

        // Keep the pre-existing settings-page cache protection unchanged.
        if ($request->routeIs('admin.settings.system-health.*', 'admin.settings.turnstile.*')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        // Site assets (logos, favicon, sanitized SVG) keep their own
        // sandboxed policy (no script, no external fetch) over the baseline.
        if ($request->routeIs('site-assets.show')) {
            \App\Http\Controllers\SiteAssetController::applySecurityHeaders($headers);
        }

        return $response;
    }
}
