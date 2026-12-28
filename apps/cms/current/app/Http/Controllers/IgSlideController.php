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
 * GET /ig/{sku}/kvadrat.jpg is the cover as a 1080x1080 JPEG (WhatsApp catalog).
 *
 * The SKU from the URL is only a lookup value: the product is read from the
 * database and no path is built from the request (the cache directory comes
 * from the stored SKU, see IgSlideCache). Anything that cannot be served
 * (unknown or different-case SKU, no stock, no usable photo, inactive or
 * deleted, slide out of range) answers the same 404. No session, no cookies,
 * and no dependence on the public storefront switch. The ETag is the content
 * fingerprint and every response is revalidated (max-age=0), so a changed price
 * or photo is picked up by the next request while an unchanged slide costs a 304.
 * The exception is a URL whose ?v= equals that fingerprint: cached for a day.
 *
 * Slides keep working when the storefront is switched off: that is the owner's
 * decision (Instagram posts must not break), so the "emergency shutdown" of the
 * public shop does not apply to them. A product that must not be shown has to be
 * set to draft, out of stock or deleted.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideController extends Controller
{
    public function __invoke(Request $request, IgSlideRenderer $renderer, IgSlideCache $cache, string $sku, string $n): Response
    {
        $slide = (int) $n; // "kvadrat" is 0 = IgSlideRenderer::SQUARE; the route lets no other non-number in
        if (!mb_check_encoding($sku, 'UTF-8') || str_contains($sku, "\0")) {
            return $this->notFound();
        }
        try {
            $product = Product::query()->where('sku', $sku)->first();
            // The database comparison ignores case; the URL must be the exact stored SKU.
            if (!$product instanceof Product || !hash_equals((string) $product->sku, $sku)) {
                return $this->notFound($sku, 'unknown_sku');
            }
            $reason = $renderer->ineligibleReason($product);
            if ($reason !== null) {
                return $this->notFound($sku, $reason, $reason === 'no_usable_photo' ? $renderer->photoRejections($product) : null);
            }
            if (!$renderer->hasSlide($product, $slide)) {
                return $this->notFound($sku, 'slide_out_of_range');
            }
            $fingerprint = $renderer->fingerprint($product);

            $response = new Response('', 200, [
                'Content-Type' => 'image/jpeg',
                'Content-Disposition' => 'inline',
                // Cover links carry ?v=<fingerprint> and change with the picture, so a day in the cache is safe.
                'Cache-Control' => $request->query('v') === $fingerprint ? 'public, max-age=86400' : 'public, max-age=0, must-revalidate',
                'ETag' => '"'.$fingerprint.'-'.$slide.'"',
            ]);
            self::applySecurityHeaders($response);
            if ($response->isNotModified($request)) {
                return $response;
            }
            $response->setContent($cache->get($product, $slide, $fingerprint));

            return $response;
        } catch (IgSlideUnavailable) {
            return $this->notFound($sku, 'unavailable');
        } catch (Throwable $e) {
            // The server could not draw it (no FreeType, undecodable photo, memory): 503, never cached.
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

    /**
     * Same 404 for every cause; the cause (and, for photos, the per-photo reason) goes only to the log.
     * No path, URL or customer data is logged, and the SKU is cut to the route's 100 characters.
     *
     * @param array<int, string>|null $photos ProductImage id => no_file|type|dimensions
     */
    private function notFound(?string $sku = null, ?string $reason = null, ?array $photos = null): Response
    {
        if ($sku !== null && $reason !== null) {
            Log::info('IG slide 404', ['sku' => mb_substr($sku, 0, 100), 'reason' => $reason] + ($photos === null ? [] : ['photos' => $photos]));
        }
        $response = new Response('Not found', 404, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store, max-age=0']);
        self::applySecurityHeaders($response);

        return $response;
    }
}
