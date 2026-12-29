<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\PublicCartService;
use App\Services\PublicRetailCatalogService;
use App\Support\PublicProductImageFiles;
use App\Support\PublicLegalTemplates;
use App\Support\PublicProductImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PublicShopController extends Controller
{
    private function guarded(): void
    {
        abort_unless(app(\App\Services\PublicStorefrontStateService::class)->isOpen(), 404);
    }

    public function catalog(Request $request, PublicRetailCatalogService $catalog): View
    {
        $this->guarded();
        $filters = $request->validate([
            'q' => ['nullable','string','max:80'],
            'brand_id'=>['nullable','integer','min:1'], 'category_id'=>['nullable','integer','min:1'],
            'stock'=>['nullable','in:available,out'], 'sort'=>['nullable','in:name,newest,price_asc,price_desc'],
        ]);
        // Not validated with rules (a bad value falls back instead of failing):
        // both are reduced to whitelist members before anything uses them.
        $filters['per_page'] = \App\Support\PublicCatalogPresentation::perPage($request->query('per_page'));
        $filters['view'] = \App\Support\PublicCatalogPresentation::viewMode($request->query('view'));
        $page = $catalog->search($filters);
        // A page past the last one is not an empty listing: answer 404 so it
        // is never indexed as a soft-404 copy of the catalog.
        abort_if($page->currentPage() > max(1, $page->lastPage()), 404);
        \App\Support\ProductCover::warm($page->getCollection());
        $page->getCollection()->transform(static function (Product $p) use ($catalog): array {
            $photo = PublicProductImages::card($p);

            // No servable photo, no slide either.
            return $catalog->present($p) + ['photo' => $photo === null ? null : (\App\Support\ProductCover::photo($p) ?? $photo)];
        });
        $out = ($filters['stock'] ?? null) === 'out';
        $lists = $catalog->filters($out);
        return view('public-shop.catalog', [
            'page'=>$page,
            'filters'=>$lists,
            'seo'=>\App\Support\PublicCatalogPresentation::build($page, $filters, $lists, $catalog->available()->where('stock_quantity', $out ? '<=' : '>', 0)->count()),
        ]);
    }

    /**
     * Only what a guest can open: catalog, legal pages and the products of
     * PublicRetailCatalogService::available(). Origin comes from APP_URL.
     */
    public function sitemap(PublicRetailCatalogService $catalog): Response
    {
        $this->guarded();
        // shortcut: one file holds at most 50000 URLs; split into a sitemap index before the catalog gets there.
        $products = $catalog->available()->select(['slug', 'updated_at'])->orderBy('id')->get();
        $entries = [[route('public-shop.catalog', [], false), $products->max('updated_at')]];
        $entries[] = [route('legal.index', [], false), null];
        foreach (array_keys(PublicLegalTemplates::PAGES) as $page) {
            $entries[] = [route('legal.'.$page, [], false), null];
        }
        foreach ($products as $product) {
            $entries[] = [route('public-shop.show', ['slug' => $product->slug], false), $product->updated_at];
        }

        $base = rtrim(trim((string) config('app.url')), '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($entries as [$path, $modified]) {
            $xml .= '<url><loc>'.htmlspecialchars($base.$path, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>'
                .($modified === null ? '' : '<lastmod>'.$modified->toAtomString().'</lastmod>')
                ."</url>\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function show(string $slug, PublicRetailCatalogService $catalog): View
    {
        $this->guarded();
        $product = $catalog->bySlug($slug);
        $presented = $catalog->present($product);
        $gallery = PublicProductImages::gallery($product);
        // The cover slide goes first; the original photos follow.
        if ($gallery !== [] && ($cover = \App\Support\ProductCover::photo($product)) !== null) {
            array_unshift($gallery, $cover);
        }
        // Absolute URLs only from a valid https APP_URL, never from the request Host.
        $base = \App\Support\PublicCatalogPresentation::baseUrl();
        return view('public-shop.show', [
            'share'=>[
                'site_name'=>\App\Support\PublicStorefrontAppearance::brandName(),
                'description'=>\Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(
                    'Cena: '.$presented['price_original'].' '.$presented['currency'].'. '.$presented['description']), 200),
                'url'=>$base === null ? null : $base.route('public-shop.show', ['slug'=>$presented['slug']], false),
                'image'=>$base === null || $gallery === [] ? null : $base.$gallery[0]['large'],
            ],
            // Already published on the legal pages; only read here.
            'contact'=>\App\Support\PublicContactPhone::links(
                (string) app(\App\Services\SettingsService::class)->get('documents_company_phone', '')),
            'product'=>$presented,
            'gallery'=>$gallery,
            'schemaJson'=>PublicProductImages::productSchemaJson($presented, $gallery),
            'specifications'=>$product->specificationValues
                ->filter(static fn ($v) => $v->field !== null && (string) ($v->value_text ?? '') !== '')
                ->map(static fn ($v) => [
                    'label' => (string) $v->field->name,
                    'value' => (string) $v->value_text,
                ])->values(),
        ]);
    }

    public function media(Request $request, ProductImage $image): BinaryFileResponse
    {
        $this->guarded();
        $product = $image->product()->firstOrFail();
        abort_unless(Product::query()->publiclyVisible()->where('price_amount','>',0)
            ->whereKey($product->id)->exists(), 404);

        // Optional WebP rendition (?r=thumbnail|display). Any other value,
        // or an array, is a 404; a rendition that does not exist (yet)
        // falls back to the gated original below.
        if ($request->query->has('r')) {
            $rendition = $request->query->all()['r'] ?? null;
            abort_unless(is_string($rendition) && in_array($rendition, PublicProductImageFiles::RENDITIONS, true), 404);
            $derived = PublicProductImageFiles::derivative($image, (int) $product->id, $rendition);
            if ($derived !== null && (mime_content_type($derived) ?: '') === 'image/webp') {
                return $this->imageFile($request, $derived, 'image/webp');
            }
        }

        // B893 path boundary (legacy root, own products/{id} directory, no
        // symlink escape), unchanged, now in PublicProductImageFiles.
        $full = PublicProductImageFiles::original($image, (int) $product->id);
        abort_unless(is_string($full), 404);
        $mime=mime_content_type($full) ?: '';
        abort_unless(in_array($mime,['image/jpeg','image/png','image/webp'],true),404);

        return $this->imageFile($request, $full, $mime);
    }

    private function imageFile(Request $request, string $full, string $mime): BinaryFileResponse
    {
        $response = response()->file($full, [
            'Content-Type'=>$mime,
            'X-Robots-Tag'=>'noindex, nofollow, noarchive',
            'X-Content-Type-Options'=>'nosniff',
        ]);
        // B877: the browser may keep a copy but must revalidate every use, so
        // the visibility gates above still revoke it. Set after construction,
        // because a file response forces "public" on itself.
        $response->headers->set('Cache-Control', 'private, no-cache');
        // ETag only: a date validator would miss a swap to an older file.
        $response->headers->remove('Last-Modified');
        $response->setEtag(hash_file('xxh128', $full));
        $response->isNotModified($request);

        return $response;
    }

    public function cart(Request $request, PublicCartService $cart): View
    {
        $this->guarded();
        return view('public-shop.cart',['quote'=>$cart->quote($request)]);
    }

    public function add(Request $request, Product $product, PublicCartService $cart): RedirectResponse
    {
        $this->guarded();
        $quantity = (int) $request->validate(['quantity'=>['required','integer','min:1','max:20']])['quantity'];
        $current = $cart->get($request);
        $cart->change($request, (int)$product->id, ($current[(int)$product->id] ?? 0)+$quantity);
        // A cart POST must never produce an absolute Location from an
        // untrusted Host / X-Forwarded-Host header.
        return (new RedirectResponse(route('public-shop.cart',[],false)))
            ->setSession($request->session())
            ->with('status','Artikal je dodat u korpu.');
    }

    public function update(Request $request, Product $product, PublicCartService $cart): RedirectResponse
    {
        $this->guarded();
        $quantity=(int)$request->validate(['quantity'=>['required','integer','min:0','max:20']])['quantity'];
        $cart->change($request,(int)$product->id,$quantity);
        return new RedirectResponse(route('public-shop.cart',[],false));
    }

    public function remove(Request $request, Product $product, PublicCartService $cart): RedirectResponse
    {
        $this->guarded();
        $cart->change($request,(int)$product->id,0);
        return new RedirectResponse(route('public-shop.cart',[],false));
    }
}
