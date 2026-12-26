<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ProductImage;
use App\Services\MetaCatalogFeed;
use App\Services\PublicStorefrontStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Public, cookieless Meta catalog feed. Both routes answer 404 while the
 * storefront is switched OFF (checked before any cache).
 *
 * @author Ald1n <https://ald1n.com>
 */
final class MetaCatalogController extends Controller
{
    private const HEADERS = [
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function __construct(
        private readonly MetaCatalogFeed $feed,
        private readonly PublicStorefrontStateService $storefront,
    ) {}

    public function csv(): Response
    {
        abort_unless($this->storefront->isOpen(), 404);
        try {
            $csv = Cache::remember('meta-catalog.csv', 300, fn (): string => $this->feed->csv());
        } catch (\LengthException|\UnexpectedValueException $e) {
            Log::error('Meta catalog feed unavailable.', ['error' => $e->getMessage()]);

            return $this->unavailable();
        }

        return new \Illuminate\Http\Response($csv, 200, self::HEADERS + [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function image(Request $request, string $image, string $v): Response
    {
        abort_unless($this->storefront->isOpen(), 404);
        $row = ProductImage::query()->find((int) $image);
        abort_unless($row instanceof ProductImage, 404);
        try {
            $bytes = $this->feed->jpeg($row, $v);
        } catch (Throwable $e) {
            Log::error('Meta catalog image failed.', ['image' => (int) $row->id, 'error' => $e->getMessage()]);

            return $this->unavailable();
        }
        abort_if($bytes === null, 404);

        $response = new \Illuminate\Http\Response($bytes, 200, self::HEADERS + [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-cache',
        ]);
        $response->setEtag(hash('xxh128', $bytes));
        $response->isNotModified($request);

        return $response;
    }

    private function unavailable(): Response
    {
        return new \Illuminate\Http\Response('Unavailable', 503, self::HEADERS + [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
