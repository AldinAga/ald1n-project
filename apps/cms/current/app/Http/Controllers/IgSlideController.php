<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\IgSlides\IgSlideCache;
use App\Services\IgSlides\IgSlideRenderer;
use App\Services\IgSlides\IgSlideUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * GET /ig/{sku}/{n}.jpg: slide n (1..10) of a product as a 1080x1350 JPEG, so
 * Instagram can fetch carousel images straight from the CMS.
 *
 * The SKU from the URL is only a lookup value: the product is read from the
 * database and no path is built from the request (the cache directory comes
 * from the stored SKU, see IgSlideCache). Anything that cannot be served
 * (unknown or different-case SKU, no stock, no usable photo, inactive or
 * deleted, slide out of range) answers the same 404. No session, no cookies,
 * and no dependence on the public storefront switch. The ETag is the content
 * fingerprint, so a changed price or photo revalidates to a new picture.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideController extends Controller
{
    public function __invoke(Request $request, IgSlideRenderer $renderer, IgSlideCache $cache, string $sku, string $n): Response
    {
        $slide = (int) $n;
        if (!mb_check_encoding($sku, 'UTF-8') || str_contains($sku, "\0")) {
            return $this->notFound();
        }
        try {
            $product = Product::query()->where('sku', $sku)->first();
            // The database comparison ignores case; the URL must be the exact stored SKU.
            if (!$product instanceof Product || !hash_equals((string) $product->sku, $sku)
                || !$renderer->isEligible($product) || $slide < 1 || $slide > $renderer->slideCount($product)) {
                return $this->notFound();
            }
            $fingerprint = $renderer->fingerprint($product);

            $response = new Response('', 200, [
                'Content-Type' => 'image/jpeg',
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'public, max-age='.max(0, (int) config('ig_slides.http_max_age')),
                'ETag' => '"'.$fingerprint.'-'.$slide.'"',
            ]);
            self::applySecurityHeaders($response);
            if ($response->isNotModified($request)) {
                return $response;
            }
            $response->setContent($cache->get($product, $slide, $fingerprint));

            return $response;
        } catch (IgSlideUnavailable) {
            return $this->notFound();
        } catch (Throwable $e) {
            Log::error('IG slide failed.', ['sku' => $sku, 'n' => $slide, 'error' => $e->getMessage()]);

            return new Response('Unavailable', 503, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store, max-age=0', 'Retry-After' => '30']);
        }
    }

    private static function applySecurityHeaders(Response $response): void
    {
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        // Instagram and other consumers load the slide cross-site.
        $response->headers->set('Cross-Origin-Resource-Policy', 'cross-origin');
    }

    private function notFound(): Response
    {
        $response = new Response('Not found', 404, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store, max-age=0']);
        self::applySecurityHeaders($response);

        return $response;
    }
}
