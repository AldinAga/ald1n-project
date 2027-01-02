<?php

declare(strict_types=1);

/**
 * Instagram carousel slides drawn by App\Services\IgSlides\IgSlideRenderer.
 * Slides do not depend on the public storefront switch.
 *
 * @author Ald1n <https://ald1n.com>
 */
return [
    'width' => 1080,
    'height' => 1350,
    'jpeg_quality' => 88,
    'max_slides' => 10,
    // Part of the cache fingerprint: bump it whenever the layout or tokens change.
    'design_version' => '5',
    // 'auto' = Imagick when the extension is loaded, otherwise GD; 'gd' / 'imagick' force one.
    'driver' => env('IG_SLIDES_DRIVER', 'auto'),
    // Disk cache of drawn slides: {cache_dir}/{sku}/{n}-{fingerprint}.jpg (never under public/).
    'cache_dir' => storage_path('app/ig-slides'),
    // Slide 1 is the cover picture in the catalogues, admin lists, mobile API and Meta feed
    // (App\Support\ProductCover). false = original photos everywhere.
    'cover' => env('IG_SLIDES_COVER', true),
    // Products whose first photo is a ready-made poster keep that photo as the cover, and /ig slide 1
    // and the square show it whole: the cover text would be printed over the poster text.
    // Remove a SKU once it has a clean primary photo.
    'cover_skip_skus' => [
        'HP-630-G10', 'HP-000049', 'HP-000084', 'DELL-000036', 'DELL-000040', 'DELL-000070',
        'LENOVO-000071', 'LENOVO-000082', 'LENOVO-000083',
        'RYZEN-7-5700-16GB-256GB-GIGABYTE-NVIDIA-RTX-3060TI-AMD-POLOVNO-DESKTOP-RACUNAR',
        'LENOVO-THINKPAD-INTEL-CORE-I5-7200U-8GB-256GB-POLOVNO-LAPTOP',
        'DELL-LATITUDE-E5570-INTEL-CORE-I5-6300U-16GB-256GB-POLOVNO-LAPTOP',
    ],
    // GET /ig/... per client IP. A catalogue page asks for a few dozen covers at once and the Meta
    // feed crawler for more; cache hits cost one DB read and a few file headers.
    'rate_per_minute' => 600,
    // Seconds a request waits for another request drawing the same slide before it draws it itself (uncached).
    'lock_wait' => 5,
    // Photos above this pixel count are drawn from their 1600px rendition (ig:slides makes a missing one);
    // left out of the slides while there is none (usableImages: slide count, route and feed agree).
    // GD holds the whole decoded bitmap (4 bytes per pixel, twice with a rotation), so on a small
    // memory_limit (128 MB on the shared host) 16 MP (about 64 MB per bitmap) is already the ceiling.
    'max_source_pixels' => 16_000_000,

    // The first pair that exists on disk is used: Inter (SIL OFL) when present, DejaVu otherwise.
    'font' => [
        'preferred' => [
            'regular' => resource_path('fonts/Inter-Regular.ttf'),
            'bold' => resource_path('fonts/Inter-Bold.ttf'),
        ],
        'fallback' => [
            'regular' => resource_path('fonts/DejaVuSans.ttf'),
            'bold' => resource_path('fonts/DejaVuSans-Bold.ttf'),
        ],
    ],

    // Read only when the file exists; otherwise a text mark "AP" is drawn.
    'logo' => resource_path('ig/ap-logo-emblem.png'),
    // Brand logos for the cover (sources: resources/ig/SOURCES.md): {dir}/{brand}.png. Without a file the brand name is written.
    'brand_logo_dir' => resource_path('ig/brands'),
    'handle' => '@ap.computers_',
    'instagram' => resource_path('ig/instagram.png'),
    'tiktok' => resource_path('ig/tiktok.png'),
    // Original processor badges, {dir}/intel-core-i5-gen11-13.png and the like. No file, no badge.
    'cpu_badge_dir' => resource_path('ig/cpu'),
    // Original graphics badges, {dir}/amd-rx-500.png and the like. No file, no badge.
    'gpu_badge_dir' => resource_path('ig/gpu'),

    // Cobalt tokens copied from public/assets/css/ald1n-tokens.css (dark theme).
    'colors' => [
        'bg_top' => '0d1216',
        'bg_bottom' => '131c2c',
        'surface' => '182026',
        'card' => 'f3f5f8',
        'text' => 'eef2f5',
        'text_secondary' => 'c8d2d9',
        'accent' => 'a9c3ff',
        'accent_deep' => '80a0ee',
    ],

    // SKUs whose first photo is a ready poster: slide 1 is that photo fitted into 4:5.
    'poster_skus' => [],
    // Extra clockwise rotation in degrees per product_images.id (EXIF is applied on top).
    'rotations' => [],

    'specs' => [
        'max_length' => 60,
        // specification_fields.slug values never shown on a slide.
        'skip_slugs' => [],
        // Slide 2 (specification table): most rows drawn. No specification at all = slide 2 is skipped.
        'table_rows' => 8,
    ],

    // Device badge. Matching is on ASCII lower-case words (prefix match). Unknown = no badge.
    'device' => [
        'type_keywords' => [
            'PUNJAČ' => ['punjac', 'charger'],
            // shortcut: keywords on type slug + name only, real product_types values not confirmed from the repo (nepotvrđeno); extend here once the host list is known.
            'PERIFERIJA' => ['monitor', 'tastatur', 'keyboard', 'mis', 'mouse', 'periferij', 'peripheral'],
            'KOMPONENTA' => ['ram', 'ssd', 'hdd', 'gpu', 'cpu', 'graficka', 'maticna', 'procesor', 'napajanj', 'kuciste', 'hladnjak', 'memorij', 'disk'],
        ],
        'line_keywords' => [
            'GAMING' => ['legion', 'rog', 'nitro', 'predator', 'alienware', 'omen', 'victus', 'tuf', 'loq'],
            'WORKSTATION' => ['precision', 'thinkstation', 'zbook', 'workstation', 'radna stanica'],
            'OFFICE' => ['thinkpad', 'latitude', 'elitebook', 'probook', 'optiplex', 'prodesk', 'elitedesk', 'thinkcentre', 'vostro'],
        ],
    ],
];
