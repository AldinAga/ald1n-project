<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CatalogAccessService;
use App\Services\CatalogQueryService;
use App\Services\CatalogReferenceCache;
use App\Services\CommissionCalculator;
use App\Services\IgSlides\IgSlideRenderer;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class CatalogController extends Controller
{
    public function index(
        Request $request,
        CatalogQueryService $catalog,
        CatalogReferenceCache $referenceCache,
        SettingsService $settings,
        CommissionCalculator $commission,
        CatalogAccessService $access,
    ): View|\Illuminate\Http\RedirectResponse {
        $user = $request->user();

        // ALD1N B8F V4: archived status bridges to Archive Center; archived rows stay outside the normal catalog.
        if ($access->canCreateProducts($user) && strtolower(trim((string) $request->query('status', ''))) === 'archived') {
            $archiveQuery = [];
            $archiveSearch = trim((string) $request->query('q', ''));
            if ($archiveSearch !== '') {
                $archiveQuery['q'] = $archiveSearch;
            }

            return redirect()->route('admin.products.archived', $archiveQuery);
        }
        $perPageSessionKey = 'catalog.per_page.'.(int) $user->getAuthIdentifier();
        $allowedPerPage = ['20', '50', '100', 'all'];
        $requestedPerPage = strtolower(trim((string) $request->query('per_page', '')));

        if (in_array($requestedPerPage, $allowedPerPage, true)) {
            $perPageOption = $requestedPerPage;
            $request->session()->put($perPageSessionKey, $perPageOption);
        } else {
            $perPageOption = strtolower(trim((string) $request->session()->get($perPageSessionKey, '20')));
            if (!in_array($perPageOption, $allowedPerPage, true)) {
                $perPageOption = '20';
            }
        }

        // UX F1 (SUB-05): remember filters, sort and page so the back links return to the same view.
        $request->session()->put(self::lastQuerySessionKey($user), self::sanitizeBackQuery($request->query()));

        $products = $catalog->paginate(
            $user,
            $request->query(),
            $perPageOption === 'all' ? 20 : (int) $perPageOption,
            $perPageOption === 'all',
            100,
        );
        $rate = $settings->eurRsdRate();
        $products->getCollection()->transform(function (Product $product) use ($commission, $rate, $access, $user): Product {
            $product->setAttribute('commission_eur', $commission->unitEur(
                (float) $product->price_amount,
                $product->price_currency,
                $product->manual_commission_eur !== null ? (float) $product->manual_commission_eur : null,
                $rate,
            ));
            $product->setAttribute('can_manage', $access->canManage($product, $user));
            $product->setAttribute('can_manage_images', $access->canManageImages($product, $user));

            return $product;
        });

        $referenceOptions = $referenceCache->options();

        return view('catalog.index', [
            'products' => $products,
            'brands' => $referenceOptions['brands'],
            'types' => $referenceOptions['types'],
            'lines' => $referenceOptions['lines'],
            'categories' => $referenceOptions['categories'],
            'filterFields' => $referenceOptions['filterFields'],
            'catalogPerPage' => $perPageOption,
            'canViewPrices' => $user->can('catalog.view_prices'),
            'canViewNotes' => $user->can('catalog.view_notes'),
            'canManageCatalog' => $access->canCreateProducts($user),
            'isSuperAdministrator' => $user->hasRole('superadmin'),
        ]);
    }

    public static function lastQuerySessionKey(?object $user): string
    {
        return 'catalog.last_query.'.(int) $user?->getAuthIdentifier();
    }

    /**
     * Keeps only plain string values (one nesting level) so the stored query can only ever
     * become query parameters of the internal catalog route, never a URL.
     *
     * @param  array<array-key, mixed>  $query
     * @return array<string, string|array<array-key, string>>
     */
    public static function sanitizeBackQuery(array $query): array
    {
        $clean = [];
        foreach ($query as $key => $value) {
            if (!is_string($key) || strlen($key) > 40) {
                continue;
            }
            if (is_string($value) && strlen($value) <= 200) {
                $clean[$key] = $value;
            } elseif (is_array($value) && count($value) <= 50) {
                $items = array_filter($value, static fn ($v): bool => is_string($v) && strlen($v) <= 200);
                if ($items !== []) {
                    $clean[$key] = $items;
                }
            }
        }

        return $clean;
    }
    public function quickSearch(Request $request, CatalogQueryService $catalog): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $query = trim((string) $data['q']);
        $products = $catalog->quickSearch($request->user(), $query, 8);

        return response()->json([
            'query' => $query,
            'results' => $products->map(static function (Product $product): array {
                $status = (string) $product->status;

                return [
                    'id' => (int) $product->id,
                    'name' => (string) $product->name,
                    'sku' => (string) $product->sku,
                    'brand' => $product->brand?->name,
                    'stock_quantity' => (int) $product->stock_quantity,
                    'status' => $status,
                    'status_label' => match ($status) {
                        'active' => 'Aktivan',
                        'draft' => 'Nacrt',
                        'inactive' => 'Neaktivan',
                        default => $status,
                    },
                    'url' => route('catalog.show', ['slug' => $product->slug]),
                ];
            })->values()->all(),
        ]);
    }

    public function show(
        Request $request,
        string $slug,
        CatalogQueryService $catalog,
        SettingsService $settings,
        CommissionCalculator $commission,
        CatalogAccessService $access,
        IgSlideRenderer $slides,
    ): View {
        $user = $request->user();
        $product = $catalog->findVisibleBySlug($user, $slug);
        $canManageProduct = $access->canManage($product, $user);
        $rate = $settings->eurRsdRate();
        $commissionEur = $commission->unitEur(
            (float) $product->price_amount,
            (string) $product->price_currency,
            $product->manual_commission_eur !== null ? (float) $product->manual_commission_eur : null,
            $rate,
        );

        $canRecordDirectSale = $user->hasRole('superadmin')
            && in_array((string) $product->status, ['active', 'inactive'], true)
            && $product->deleted_at === null;        return view('catalog.show', [
            'product' => $product,
            'commissionEur' => $commissionEur,
            'canViewPrices' => $user->can('catalog.view_prices'),
            'canManageProduct' => $canManageProduct,
            // fresh(): the same plain model the /ig route reads, not this page's eager loads.
            'igSlides' => $canManageProduct ? $this->igSlides($product->fresh(), $slides) : null,
            'canViewNotes' => $user->can('catalog.view_notes'),
            'canManageImages' => $access->canManageImages($product, $user),
            'canRecordDirectSale' => $canRecordDirectSale,
            'directSaleIdempotencyKey' => $canRecordDirectSale ? (string) Str::uuid() : null,
        ]);
    }

    /** @return array{reason: ?string, urls: list<string>} */
    private function igSlides(Product $product, IgSlideRenderer $slides): array
    {
        $sku = (string) $product->sku;
        $reason = match (IgSlideRenderer::routeCarries($sku) ? $slides->ineligibleReason($product) : 'sku') {
            null => null,
            'sku' => 'Šifra sadrži kosu crtu ili je duža od 100 znakova, pa slajdovi nemaju adresu.',
            'status' => 'Artikal nije aktivan.',
            'deleted' => 'Artikal je obrisan.',
            'stock' => 'Artikla nema na lageru.',
            'price' => 'Artikal nema cenu.',
            'no_usable_photo' => 'Artikal nema upotrebljivu fotografiju (JPEG, PNG ili WebP, ne prevelika).',
        };
        $urls = [];
        for ($n = 1, $count = $reason === null ? $slides->slideCount($product) : 0; $n <= $count; $n++) {
            $urls[] = route('ig-slides.show', ['sku' => $sku, 'n' => $n], false);
        }

        return ['reason' => $reason, 'urls' => $urls];
    }
}
