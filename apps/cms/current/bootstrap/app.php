<?php

declare(strict_types=1);

use App\Http\Middleware\AttachRequestId;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureRuntimeDirectories;
use App\Http\Middleware\EnsureTrackedPortalSession;
use App\Http\Middleware\PinAppUrlOrigin;
use App\Http\Middleware\RejectMcpTokenOutsideMcp;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\PublicNoScriptCsp;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ApiErrorResponse;
use App\Support\AppUrlOrigin;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: static function (): void {
            // MCP server (/mcp): bez web i api grupa (bez sesije, cookie-ja i CSRF-a); autentikacija je Bearer MCP token.
            Route::group([], __DIR__.'/../routes/mcp.php');
        },
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        // Client IP behind Cloudflare. The trusted ranges come from
        // config/trustedproxy.php, read by the framework at request time (the
        // environment is not loaded yet when this closure runs). X-Forwarded-Host
        // is deliberately not trusted, so a forged host cannot reach the app.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->prepend(EnsureRuntimeDirectories::class);
        $middleware->prepend(AttachRequestId::class);
        // Absolute URLs take their origin from APP_URL, not the Host header.
        $middleware->prepend(PinAppUrlOrigin::class);
        // On response unwind, the global baseline applies first; the
        // audited storefront-only no-script policy narrows it afterwards.
        $middleware->append(PublicNoScriptCsp::class);
        $middleware->append(SecurityHeaders::class);

        // MCP tokens are accepted on /mcp only, never on the API group.
        $middleware->api(prepend: [RejectMcpTokenOutsideMcp::class]);

        // Leading or trailing spaces can be part of an SMTP password.
        $middleware->trimStrings(except: ['smtp_password']);

        $middleware->alias([
            'active' => EnsureActiveUser::class,
            'tracked-session' => EnsureTrackedPortalSession::class,
            'permission' => RequirePermission::class,
        ]);

        // B1149: the storefront theme cookie is written by the shop's theme
        // script as well as by POST /tema, so it is stored as plain text.
        // It only ever holds light|dark|system and is read through a strict
        // allowlist; anything else renders the system theme.
        $middleware->encryptCookies(except: [
            'shop_theme',
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/*',
            // Storefront theme switch (POST /tema). A forged cross-site
            // request can only set a light/dark/system display cookie and
            // redirect to a same-origin catalog page: no account, cart, order
            // or setting changes. Without a token the switch keeps working
            // when the session has expired or cookies are blocked, instead of
            // showing a 419 page. The route stays POST-only and throttled,
            // with a strict theme allowlist and a safe relative return path.
            'tema',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request, \Throwable $exception): bool => $request->is('api/*') || $request->expectsJson(),
        );

        // The SMTP password is never flashed back as old input.
        $exceptions->dontFlash(['smtp_password']);

        // PHP drops the whole body when post_max_size is exceeded, before the
        // session starts. Only the appearance upload page gets a friendly,
        // allowlisted message through a fixed query flag; nothing is echoed.
        $exceptions->render(static function (PostTooLargeException $exception, Request $request) {
            if ($request->expectsJson() || !$request->is('admin/settings/appearance')) {
                return null;
            }

            return new RedirectResponse('/admin/settings/appearance?upload=too-large', 303);
        });

        $exceptions->render(static function (ValidationException $exception, Request $request) {
            // Laravel's routing pipeline turns exceptions into responses before
            // an outer route middleware can catch them. Scope to only two POSTs.
            if ($request->isMethod('POST') && !$request->expectsJson()) {
                $name=$request->route()?->getName();
                $target=match ($name) {
                    'public-shop.register.submit' => '/registracija',
                    'public-shop.checkout.submit' => '/porucivanje',
                    default => null,
                };
                if ($target!==null) {
                    $safeInput=$name==='public-shop.register.submit'
                        ? ['first_name','last_name','email','phone']
                        : ['shipping_full_name','email','shipping_phone',
                           'shipping_address','shipping_city','shipping_postal_code',
                           'payment_method','delivery_method','customer_note'];
                    return (new RedirectResponse($target))
                        ->setSession($request->session())
                        ->setRequest($request)
                        ->withErrors($exception->errors())
                        ->withInput($request->only($safeInput));
                }
            }
            // B883: any other failed validation on a guest public-shop route
            // (catalog filters, cart add and update) would use the Referer.
            // Send it to a fixed local page on the APP_URL origin instead:
            // the cart for cart actions, the catalog without its query string
            // for everything else.
            $routeName = $request->route()?->getName();
            if (!$request->expectsJson() && !$request->is('api/*') && $request->hasSession()
                && is_string($routeName) && str_starts_with($routeName, 'public-shop.')) {
                return AppUrlOrigin::redirect(
                    $request,
                    str_starts_with($routeName, 'public-shop.cart.') ? 'public-shop.cart' : 'public-shop.catalog',
                )->withErrors($exception->errors());
            }
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiErrorResponse::make(
                $request,
                'Podaci nisu ispravni.',
                'validation_failed',
                422,
                $exception->errors(),
            );
        });

        $exceptions->render(static function (AuthenticationException $exception, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiErrorResponse::make($request, 'Prijava je obavezna.', 'unauthenticated', 401);
        });

        $exceptions->render(static function (AuthorizationException $exception, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiErrorResponse::make($request, 'Nemate potrebnu dozvolu.', 'forbidden', 403);
        });

        $exceptions->render(static function (ModelNotFoundException $exception, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiErrorResponse::make($request, 'Traženi resurs nije pronađen.', 'not_found', 404);
        });

        $exceptions->render(static function (ThrottleRequestsException $exception, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiErrorResponse::make(
                $request,
                'Previše zahteva. Pokušajte ponovo kasnije.',
                'rate_limited',
                429,
                headers: $exception->getHeaders(),
            );
        });

        $exceptions->render(static function (HttpExceptionInterface $exception, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            $status = $exception->getStatusCode();
            $code = match ($status) {
                400 => 'bad_request',
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                405 => 'method_not_allowed',
                409 => 'conflict',
                419 => 'session_expired',
                422 => 'unprocessable_entity',
                429 => 'rate_limited',
                503 => 'service_unavailable',
                default => 'http_error',
            };
            $message = $status >= 500 ? '' : trim($exception->getMessage());
            if ($message === '') {
                $message = match ($status) {
                    403 => 'Nemate potrebnu dozvolu.',
                    404 => 'Traženi resurs nije pronađen.',
                    405 => 'HTTP metoda nije podržana.',
                    429 => 'Previše zahteva. Pokušajte ponovo kasnije.',
                    500 => 'Došlo je do interne greške.',
                    503 => 'Usluga trenutno nije dostupna.',
                    default => $status >= 500 ? 'Došlo je do interne greške.' : 'Zahtev nije moguće obraditi.',
                };
            }

            return ApiErrorResponse::make($request, $message, $code, $status, headers: $exception->getHeaders());
        });

        $exceptions->render(static function (\Throwable $exception, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiErrorResponse::make(
                $request,
                'Došlo je do interne greške.',
                'server_error',
                500,
            );
        });
    })
    ->create();
