<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * View model for the public catalog page: titles, active-filter chips,
 * canonical/OG URLs and schema.org data built only from real catalog rows.
 *
 * Absolute URLs come exclusively from config('app.url'), never from the
 * request Host or forwarded headers. Navigation links stay relative.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PublicCatalogPresentation
{
    /** Fallback shop name; the live one is PublicStorefrontAppearance::brandName(). */
    public const SITE_NAME = 'AP.Computers';

    public const SORT_LABELS = [
        'newest' => 'Najnovije',
        'name' => 'Naziv (A–Ž)',
        'price_asc' => 'Cena: od najniže',
        'price_desc' => 'Cena: od najviše',
    ];

    /** Items per page the visitor may choose (query "per_page"); anything else means the default. */
    public const PER_PAGE_OPTIONS = [20, 40, 80];

    public const DEFAULT_PER_PAGE = 40;

    /** Result layouts (query "view"); anything else means the default. */
    public const VIEW_MODES = ['grid', 'list'];

    public const DEFAULT_VIEW = 'grid';

    /**
     * Whitelist check on the raw query value (string) or an already checked
     * value (int); arrays, "040", "1000" and junk fall back.
     */
    public static function perPage(mixed $raw): int
    {
        if (is_string($raw)) {
            $raw = in_array($raw, array_map('strval', self::PER_PAGE_OPTIONS), true) ? (int) $raw : null;
        }

        return is_int($raw) && in_array($raw, self::PER_PAGE_OPTIONS, true) ? $raw : self::DEFAULT_PER_PAGE;
    }

    public static function viewMode(mixed $raw): string
    {
        return is_string($raw) && in_array($raw, self::VIEW_MODES, true) ? $raw : self::DEFAULT_VIEW;
    }

    /**
     * @param array<string,mixed> $filters validated request filters
     * @param array{brands:iterable<object>,categories:iterable<object>} $lists
     * @return array<string,mixed>
     */
    public static function build(LengthAwarePaginator $page, array $filters, array $lists, int $catalogTotal): array
    {
        $catalogPath = route('public-shop.catalog', [], false);
        $base = self::baseUrl();
        $active = self::activeFilters($filters);
        $perPage = self::perPage($filters['per_page'] ?? null);
        $view = self::viewMode($filters['view'] ?? null);
        // Only non-default layout choices are written to URLs.
        $layout = [];
        if ($perPage !== self::DEFAULT_PER_PAGE) {
            $layout['per_page'] = $perPage;
        }
        if ($view !== self::DEFAULT_VIEW) {
            $layout['view'] = $view;
        }
        $withQuery = static fn (array $query): string => $query === [] ? $catalogPath : $catalogPath.'?'.http_build_query($query);
        $brandName = self::nameFor($lists['brands'], $active['brand_id'] ?? null);
        $categoryName = self::nameFor($lists['categories'], $active['category_id'] ?? null);
        $current = $page->currentPage();

        $chips = [];
        $remove = static function (string $key) use ($active, $layout, $withQuery): string {
            $rest = $active;
            unset($rest[$key]);

            return $withQuery($rest + $layout);
        };
        // Switching the layout keeps filters, page size and the current page.
        $viewUrls = [];
        foreach (self::VIEW_MODES as $mode) {
            $query = $active;
            if ($perPage !== self::DEFAULT_PER_PAGE) {
                $query['per_page'] = $perPage;
            }
            if ($mode !== self::DEFAULT_VIEW) {
                $query['view'] = $mode;
            }
            if ($current > 1) {
                $query['page'] = $current;
            }
            $viewUrls[$mode] = $withQuery($query);
        }
        if (isset($active['q'])) {
            $chips[] = ['label' => 'Pretraga: „'.$active['q'].'“', 'url' => $remove('q')];
        }
        if ($brandName !== null) {
            $chips[] = ['label' => 'Brend: '.$brandName, 'url' => $remove('brand_id')];
        }
        if ($categoryName !== null) {
            $chips[] = ['label' => 'Kategorija: '.$categoryName, 'url' => $remove('category_id')];
        }
        // Brand and category lists differ per tab: a carried value could filter invisibly.
        $carried = array_diff_key($active, ['stock' => true, 'brand_id' => true, 'category_id' => true]);
        $tabUrls = ['in' => $withQuery($carried + $layout), 'out' => $withQuery($carried + ['stock' => 'out'] + $layout)];
        // The tab itself is not an applied filter.
        $tab = array_intersect_key($active, ['stock' => true]);
        if (isset($active['sort']) && $active['sort'] !== 'newest') {
            $chips[] = ['label' => 'Sortiranje: '.(self::SORT_LABELS[$active['sort']] ?? $active['sort']), 'url' => $remove('sort')];
        }

        if (isset($active['q'])) {
            $title = 'Pretraga „'.$active['q'].'“ · Katalog';
        } elseif ($categoryName !== null && $brandName !== null) {
            $title = $categoryName.' · '.$brandName.' · Katalog';
        } elseif ($categoryName !== null) {
            $title = $categoryName.' · Katalog';
        } elseif ($brandName !== null) {
            $title = $brandName.' · Katalog';
        } else {
            $title = 'Katalog artikala';
        }
        if (isset($active['stock'])) {
            $title = 'Nema na lageru · '.$title;
        }
        if ($current > 1) {
            $title .= ' · strana '.$current;
        }

        $categoryNames = [];
        foreach ($lists['categories'] as $category) {
            $categoryNames[] = (string) $category->name;
            if (count($categoryNames) === 3) {
                break;
            }
        }
        $description = 'Katalog '.PublicStorefrontAppearance::brandName().': '.SerbianPlural::articles($catalogTotal)
            .' sa punim prodajnim cenama i trenutnim stanjem lagera.';
        if ($categoryNames !== []) {
            $description .= ' Kategorije: '.implode(', ', $categoryNames).'.';
        }

        $canonical = null;
        // A noindex search page gets no canonical: the two would send
        // conflicting signals. Every other view keeps one.
        if ($base !== null && !isset($active['q'])) {
            // Filtered and sorted views consolidate on the unfiltered catalog;
            // plain pagination keeps its own page URL.
            // The page size changes which products a page holds, so it stays in the
            // canonical of page 2+; "view" only changes presentation and never does.
            $canonical = $base.$catalogPath.($active === [] && $current > 1
                ? '?'.http_build_query(array_intersect_key($layout, ['per_page' => 1]) + ['page' => $current]) : '');
        }

        $schema = $base === null ? null
            : self::schema($page, $base, $catalogPath, $canonical, $title, $description, $categoryName ?? $brandName, $active !== []);

        return [
            'title' => $title,
            // One brand source with the header, footer and <title>.
            'site_name' => PublicStorefrontAppearance::brandName(),
            'description' => $description,
            'canonical' => $canonical,
            // Free-text search results are thin, unbounded URL variants:
            // keep them out of the index but let crawlers follow the links.
            'robots' => isset($active['q']) ? 'noindex,follow' : null,
            'prev' => $page->previousPageUrl(),
            'next' => $page->nextPageUrl(),
            'chips' => $chips,
            'has_filters' => $active !== $tab,
            'catalog_path' => $catalogPath,
            'active' => $active,
            'layout' => $layout,
            'reset_url' => $withQuery($tab + $layout),
            'per_page' => $perPage,
            'per_page_options' => self::PER_PAGE_OPTIONS,
            'view' => $view,
            'view_urls' => $viewUrls,
            'out_of_stock' => isset($active['stock']),
            'tab_urls' => $tabUrls,
            'catalog_total' => $catalogTotal,
            'brand_count' => self::countOf($lists['brands']),
            'category_count' => self::countOf($lists['categories']),
            'schema' => $schema,
            'schema_json' => $schema === null ? null : self::jsonLd($schema),
        ];
    }

    public static function imageAlt(string $name, string $brand): string
    {
        $name = trim($name);
        $brand = trim($brand);
        if ($brand === '' || mb_stripos($name, $brand) !== false) {
            return $name;
        }

        return $name.' – '.$brand;
    }

    /**
     * JSON for a non-executable application/ld+json data block. Invalid
     * UTF-8 in catalog text is replaced with U+FFFD; any other encoding
     * failure returns null so the page renders without structured data.
     */
    public static function jsonLd(array $schema): ?string
    {
        try {
            return json_encode($schema,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * The configured public origin: https and a host, with no port, path,
     * credentials, query or fragment. Any other APP_URL yields null and absolute URLs are omitted.
     */
    public static function baseUrl(): ?string
    {
        $url = trim((string) config('app.url'));
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return null;
        }
        $host = strtolower($parts['host'] ?? '');
        if ($host === '' || !preg_match('~^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$~', $host)
            || isset($parts['port']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true) || str_contains($url, '?') || str_contains($url, '#')) {
            return null;
        }

        return 'https://'.$host;
    }

    /** @param array<string,mixed> $filters @return array<string,string|int> */
    private static function activeFilters(array $filters): array
    {
        $active = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $active['q'] = mb_substr($q, 0, 80);
        }
        foreach (['brand_id', 'category_id'] as $key) {
            if ((int) ($filters[$key] ?? 0) > 0) {
                $active[$key] = (int) $filters[$key];
            }
        }
        if (($filters['stock'] ?? null) === 'out') {
            $active['stock'] = 'out';
        }
        $sort = (string) ($filters['sort'] ?? '');
        if ($sort !== '' && $sort !== 'newest' && isset(self::SORT_LABELS[$sort])) {
            $active['sort'] = $sort;
        }

        return $active;
    }

    /** @param iterable<object> $rows */
    private static function nameFor(iterable $rows, mixed $id): ?string
    {
        if ($id === null) {
            return null;
        }
        foreach ($rows as $row) {
            if ((int) $row->id === (int) $id) {
                return (string) $row->name;
            }
        }

        return null;
    }

    /** @param iterable<mixed> $rows */
    private static function countOf(iterable $rows): int
    {
        return is_countable($rows) ? count($rows) : 0;
    }

    /** @return array<string,mixed> */
    private static function schema(LengthAwarePaginator $page, string $base, string $catalogPath, ?string $canonical, string $title, string $description, ?string $crumb, bool $filtered): array
    {
        $catalogUrl = $base.$catalogPath;
        $pageUrl = $canonical ?? $catalogUrl;
        $items = [];
        $position = max(1, (int) ($page->firstItem() ?? 1));
        foreach ($page->items() as $item) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'url' => $base.route('public-shop.show', ['slug' => $item['slug']], false),
                'name' => (string) $item['name'],
            ];
        }
        // Nodes are nested, so no cross-reference ids are needed. Only the
        // unfiltered catalog (its own canonical URL) carries @id and url;
        // filtered variants share the plain canonical and must not claim it.
        $collection = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
        ];
        if (!$filtered) {
            $collection['@id'] = $pageUrl.'#stranica';
            $collection['url'] = $pageUrl;
        }
        $collection += [
            'name' => $title,
            'description' => $description,
            'inLanguage' => 'sr',
            'isPartOf' => ['@type' => 'WebSite', 'name' => PublicStorefrontAppearance::brandName(), 'url' => $base.'/'],
        ];
        if ($crumb !== null) {
            // A trail needs two levels: Katalog > brand or category. The last
            // crumb omits "item", which keeps filter query URLs out.
            $collection['breadcrumb'] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog', 'item' => $catalogUrl],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $crumb],
                ],
            ];
        }
        $collection['mainEntity'] = [
            '@type' => 'ItemList',
            'numberOfItems' => $page->total(),
            'itemListElement' => $items,
        ];

        return $collection;
    }
}
