<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Kobalt G2: the internal catalog pages, the cart control, the specification filters and the field operations
 * list use the a1-* components. Display only: every hook the scripts and the controllers rely on stays.
 */
final class CatalogCobaltContractTest extends TestCase
{
    private const OLD_CLASSES = 'panel|button|button-[a-z]+|form-section|stat-card|check-card|muted|admin-table|admin-table-wrap|status-badge|field-grid|page-heading|filter-panel|eyebrow|count-pill|empty-state|alert|alert-[a-z]+|table-wrap|form-grid|back-link|tags|pagination-wrap|inline-form|product-card|product-grid|description|alpha-note';

    private const VIEWS = [
        'catalog/index',
        'catalog/show',
        'partials/cart-add-control',
        'partials/correlated-specification-filters',
        'admin/field-operations/index',
    ];

    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    private static function view(string $name): string
    {
        return (string) file_get_contents(self::root().'/resources/views/'.$name.'.blade.php');
    }

    /** @return array<string, array{0: string}> */
    public static function views(): array
    {
        return array_combine(self::VIEWS, array_map(static fn (string $view): array => [$view], self::VIEWS));
    }

    #[DataProvider('views')]
    public function test_view_has_no_inline_style_and_no_hard_coded_colour(string $name): void
    {
        $view = self::view($name);

        self::assertStringNotContainsString('<style', $view);
        self::assertSame(0, preg_match('/\sstyle="/', $view), $name.' has an inline style attribute');
        self::assertSame(0, preg_match('/(?<![&\w])#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b(?![;\w-])/', $view), $name.' has a hex colour');
        self::assertSame(0, preg_match('/rgba?\(/', $view), $name.' has an rgb colour');
    }

    #[DataProvider('views')]
    public function test_view_no_longer_uses_the_legacy_presentation_classes(string $name): void
    {
        $view = self::view($name);
        preg_match_all('/class="([^"]*)"/', $view, $matches);
        $legacy = [];
        foreach ($matches[1] as $value) {
            foreach (preg_split('/\s+/', trim($value)) ?: [] as $token) {
                if ($token !== '' && preg_match('/^('.self::OLD_CLASSES.')$/', $token) === 1) {
                    $legacy[$token] = true;
                }
            }
        }

        self::assertSame([], array_keys($legacy), $name.' still uses legacy classes');
    }

    public function test_catalog_index_keeps_its_hooks_search_and_pagination(): void
    {
        $view = self::view('catalog/index');

        foreach ([
            'data-unified-catalog-ready="1"', 'data-catalog-management-actions', 'data-catalog-filter-form',
            'data-correlated-spec-filter-form', 'name="q"', 'name="per_page"', 'data-catalog-per-page',
            'data-catalog-filter-open', 'data-catalog-filter-drawer', 'data-catalog-filter-backdrop',
            'data-unified-product-select', 'data-unified-catalog-bulk', 'data-display-money', "@method('PATCH')",
            'data-product-status-toggle', "@include('partials.cart-add-control'", "@include('partials.correlated-specification-filters'",
        ] as $hook) {
            self::assertStringContainsString($hook, $view, $hook);
        }
        self::assertStringContainsString('[data-catalog-grid]', $view);
        self::assertSame(substr_count($view, '@csrf'), 1);
    }

    public function test_catalog_show_keeps_gallery_direct_sale_and_cart_hooks(): void
    {
        $view = self::view('catalog/show');

        foreach ([
            'data-product-gallery', 'data-product-lightbox', 'data-gallery-open', 'data-product-description-copy',
            'data-direct-sale-confirm=', 'data-direct-sale-payment-method', 'data-direct-sale-deferred-panel',
            'data-direct-sale-installments', 'data-direct-sale-installment-total', 'name="buyer_name"',
            'name="sale_price_rsd"', 'name="idempotency_key"', '@csrf', "@include('partials.cart-add-control'",
            'id="direct-sale-title"',
        ] as $hook) {
            self::assertStringContainsString($hook, $view, $hook);
        }
    }

    public function test_cart_control_keeps_the_script_hooks_and_the_form_target(): void
    {
        $view = self::view('partials/cart-add-control');

        foreach ([
            'data-cart-add-control', 'data-cart-quantity-toggle', 'data-cart-quantity-form', 'data-cart-quantity-minus',
            'data-cart-quantity-plus', 'data-cart-quantity-input', "route('cart.items.store', \$product)", '@csrf',
            'name="quantity"', "@can('orders.create')",
            'data-cart-feedback', 'role="status"',
        ] as $hook) {
            self::assertStringContainsString($hook, $view, $hook);
        }

        // Both add forms (quantity form and single-item form) opt in to the fetch enhancement; no inline handlers.
        self::assertSame(2, substr_count($view, 'data-cart-add-form'));
        self::assertSame(0, preg_match('/\son[a-z]+="/', $view), 'inline handler in the cart control');
    }

    public function test_cart_script_enhances_progressively_without_a_page_wide_busy_guard(): void
    {
        $js = (string) file_get_contents(self::root().'/public/assets/js/cart-ui.js');

        foreach (['data-cart-add-form', 'data-cart-header-link', "Accept: 'application/json'", 'form.submit()', 'aria-busy'] as $needle) {
            self::assertStringContainsString($needle, $js, $needle);
        }
        // Busy state lives on the pressed button only: never on body/document/main.
        self::assertSame(0, preg_match('/(?:document\.body|documentElement|querySelector\([\'"](?:body|main)[\'"]\))[^;]{0,60}aria-busy/', $js));
    }

    public function test_module_stylesheet_uses_tokens_only(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertNotSame('', $css);
        self::assertSame(0, preg_match('/#[0-9a-fA-F]{3,8}\b/', $css), 'hex colour in the catalog stylesheet');
        self::assertSame(0, preg_match('/rgba?\(|hsla?\(/', $css), 'rgb colour in the catalog stylesheet');
        self::assertStringContainsString('prefers-reduced-motion', $css);
        self::assertStringContainsString('forced-colors', $css);
    }

    /** G7 PR B: replaces bin/catalog-grid-responsive-smoke.php, which asserted the old 4-3-2-1 grid in ald1n-ui-v2.css. */
    public function test_catalog_grid_is_auto_fill_260_and_one_column_on_phones(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertStringContainsString('.a1-cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr))', $css);
        self::assertMatchesRegularExpression('/@media \(max-width:520px\)\{[^@]*\.a1-cat-grid\{grid-template-columns:minmax\(0,1fr\)\}/', $css);
        self::assertStringContainsString('.a1-cat-grid>.a1-empty{grid-column:1/-1}', $css);
    }

    /** A3: from 1280 px the filters are a sticky ~280 px sidebar on the right, the grid drops to 4 columns, below that the drawer stays. */
    public function test_filters_are_a_sticky_right_sidebar_from_1280_and_a_drawer_below(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertSame(1, preg_match('/@media \(min-width:1280px\)\{(.*?)\n\}/s', $css, $wide), 'no 1280px block');
        self::assertStringContainsString('.a1-cat-body{grid-template-columns:minmax(0,1fr) 280px', $wide[1]);
        self::assertMatchesRegularExpression('/\.a1-cat-drawer\{position:sticky;[^}]*top:calc\(var\(--a1-header-h,88px\)[^}]*max-height:calc\(100dvh[^}]*visibility:visible;transform:none/', $wide[1]);
        self::assertStringContainsString('.a1-cat-drawer__close,.a1-cat-open,.a1-cat-scrim{display:none}', $wide[1]);
        self::assertStringContainsString('.a1-cat-body.is-autoapply .a1-cat-apply{display:none}', $wide[1]);
        // 4 columns: 240 px cards beside the 280 px sidebar inside the 1440 px shell never reach a fifth column.
        self::assertStringContainsString('.a1-cat-body .a1-cat-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,240px),1fr))}', $wide[1]);
        // The phone drawer rules stay outside the media block.
        self::assertStringContainsString('.a1-cat-drawer{position:fixed;', $css);
        self::assertStringContainsString('.a1-cat-drawer.is-open{visibility:visible;transform:none}', $css);
    }

    /** Cards own forms, so the filter controls sit outside the filter form and bind to it with form="". */
    public function test_filter_controls_live_outside_the_form_and_bind_to_it(): void
    {
        $view = self::view('catalog/index');

        self::assertStringContainsString('<div class="a1-cat-body" data-catalog-body data-correlated-spec-filter-form>', $view);
        self::assertSame(1, preg_match('/<form [^>]*id="catalog-filter-form"[^>]*data-catalog-filter-form>/', $view));

        $formEnd = strpos($view, '</form>', (int) strpos($view, 'id="catalog-filter-form"'));
        $asideStart = strpos($view, '<aside class="a1-cat-drawer"');
        $asideEnd = strpos($view, '</aside>', (int) $asideStart);
        self::assertNotFalse($formEnd);
        self::assertNotFalse($asideStart);
        self::assertGreaterThan($formEnd, $asideStart, 'the sidebar must not be inside the filter form');
        self::assertGreaterThan(strpos($view, 'data-catalog-grid'), $asideStart, 'the sidebar follows the results so the cards keep their own forms');

        $aside = substr($view, (int) $asideStart, (int) $asideEnd - (int) $asideStart);
        self::assertStringNotContainsString('<form', $aside);
        preg_match_all('/<(?:select|input|button)\b[^>]*>/', $aside, $controls);
        self::assertNotEmpty($controls[0]);
        foreach ($controls[0] as $control) {
            if (str_contains($control, 'data-catalog-filter-close')) {
                continue;
            }
            self::assertStringContainsString('form="catalog-filter-form"', $control, $control);
        }
        self::assertStringContainsString("'formId' => 'catalog-filter-form'", $aside);
        self::assertStringContainsString('aria-label="Filteri kataloga"', $aside);
        self::assertStringContainsString('id="catalog-filter-title"', $aside);
    }

    public function test_filters_apply_on_their_own_on_wide_screens_and_the_drawer_keeps_focus_and_aria(): void
    {
        $view = self::view('catalog/index');

        foreach ([
            "window.matchMedia('(min-width:1280px)')", 'form.requestSubmit()', 'schedule(600)', 'el.form !== form',
            "drawer.setAttribute('role', 'dialog')", "drawer.setAttribute('aria-modal', 'true')", "event.key !== 'Tab'", 'opener?.focus()',
            "body.classList.toggle('is-autoapply', wide.matches)",
        ] as $needle) {
            self::assertStringContainsString($needle, $view, $needle);
        }
        // The filter script must stay on the page nonce (no inline script without it).
        $nonce = '<script nonce="{{ request()->attributes->get(\'_csp_nonce\') }}"';
        self::assertSame(substr_count($view, '<script'), substr_count($view, $nonce));
        // D6b: the only script that is not inline is the external inline-edit file, still under the nonce.
        self::assertSame(1, substr_count($view, $nonce.' src="'));
    }

    /** A tall product photo must never stretch the 4:3 image box and cover the title/SKU rows of the card below it. */
    public function test_catalog_card_image_is_clipped_to_its_aspect_box(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertMatchesRegularExpression('/\.a1-cat-card__media\{[^}]*aspect-ratio:4\/3[^}]*min-height:0[^}]*overflow:hidden/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-card__image\{[^}]*position:absolute[^}]*inset:0[^}]*overflow:hidden/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-card__image img\{[^}]*max-height:100%[^}]*object-fit:contain/', $css);
    }

    public function test_catalog_card_image_grid_has_a_definite_track_so_tall_photos_are_not_cropped(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertMatchesRegularExpression('/\.a1-cat-card__image\{[^}]*grid-template-rows:minmax\(0,1fr\)[^}]*grid-template-columns:minmax\(0,1fr\)/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-card__image img\{[^}]*min-height:0/', $css);
    }

    public function test_catalog_card_has_one_action_slot_with_full_width_buttons_and_a_disabled_out_of_stock_button(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');
        $index = self::view('catalog/index');
        $cart = self::view('partials/cart-add-control');

        // One slot for readers (inside the actions block) and one for catalog managers; the old duplicate in the price row is gone.
        self::assertSame(2, substr_count($index, 'Detalji</a>'));        self::assertStringContainsString('a1-cat-card__actions', $index);
        self::assertStringContainsString('Nema na lageru</button>', $cart);
        self::assertStringContainsString('class="a1-cart__single"', $cart);
        self::assertMatchesRegularExpression('/\.a1-cart \.a1-btn,\.a1-cart__single\{width:100%\}/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-card__body\{display:flex;flex-direction:column/', $css);
        self::assertMatchesRegularExpression('/\.a1-cart__stepper \.a1-input\{min-height:var\(--a1-size-touch-target\)/', $css);
    }

    /** A glass card (backdrop-filter) traps position:fixed descendants; the lightbox must be mounted on <body> when it opens. */
    public function test_lightbox_is_mounted_on_body_when_it_opens(): void
    {
        $view = (string) file_get_contents(self::root().'/resources/views/catalog/show.blade.php');

        self::assertStringContainsString('if (lightbox.parentElement !== document.body) document.body.appendChild(lightbox);', $view);
        self::assertStringContainsString("lightbox.querySelector('[data-lightbox-close]:not([tabindex=\"-1\"])')", $view);
    }

    public function test_lightbox_is_fullscreen_on_phones_and_never_taller_than_the_viewport(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertStringContainsString('.a1-cat-lb{position:fixed;inset:0;', $css);
        self::assertStringContainsString('height:min(940px,calc(100dvh - 48px))', $css);
        // 24px free edge on desktop, 12px on phones (dialog fills the rest, no border), so the backdrop can be tapped to close.
        self::assertMatchesRegularExpression('/\.a1-cat-lb\{position:fixed;inset:0;[^}]*padding:24px/', $css);
        self::assertMatchesRegularExpression('/@media \(max-width:820px\)\{[^@]*\.a1-cat-lb\{padding:12px\}\s*\.a1-cat-lb__dialog\{width:100%;height:calc\(100dvh - 24px\);border:0\}/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-lb__close\{[^}]*min-width:44px;min-height:44px/', $css);
    }

    public function test_lightbox_backdrop_closes_it_and_scroll_lock_never_sticks(): void
    {
        $view = (string) file_get_contents(self::root().'/resources/views/catalog/show.blade.php');
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertMatchesRegularExpression('/<button class="a1-cat-lb__backdrop"[^>]*data-lightbox-close[^>]*tabindex="-1"/', $view);
        self::assertStringContainsString('aria-modal="true"', $view);
        self::assertStringContainsString('html.a1-cat-lb-open{scrollbar-gutter:stable}', $css);
        foreach (["addEventListener('pagehide', unlockScroll)", "addEventListener('popstate', closeLightbox)", 'new MutationObserver(', "event.key === 'Tab'"] as $needle) {
            self::assertStringContainsString($needle, $view);
        }
    }

    public function test_wheel_zooms_only_with_ctrl_or_meta_and_touch_does_not_block_page_scroll(): void
    {
        $view = (string) file_get_contents(self::root().'/resources/views/catalog/show.blade.php');
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertMatchesRegularExpression('/addEventListener\(\'wheel\', \(event\) => \{[^}]*if \(!event\.ctrlKey && !event\.metaKey\) return;\s*event\.preventDefault\(\);/s', $view);
        self::assertDoesNotMatchRegularExpression('/\.a1-cat-lb__viewport\{[^}]*touch-action:none/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-lb\{[^}]*overscroll-behavior:contain/', $css);
    }

    /** D6b: inline price/stock fields exist only in markup for users who may change them; no inline script. */
    public function test_inline_price_and_stock_markup_is_gated_and_wired_to_the_inline_route(): void
    {
        $view = self::view('catalog/index');

        self::assertStringContainsString("\$canAdjustStock = (bool) auth()->user()?->can('stock.adjust')", $view);
        self::assertStringContainsString('$canInlinePrice = $canManageThis && $canViewPrices', $view);
        self::assertStringContainsString('$canInlineStock = $canManageThis && $canAdjustStock', $view);
        self::assertStringContainsString("@if(\$canInlinePrice || \$canInlineStock) data-inline-url=\"{{ route('admin.products.inline-update', \$product) }}\"", $view);
        self::assertStringContainsString('data-inline-version="{{ (int) $product->updated_at?->getTimestamp() }}"', $view);
        self::assertSame(1, substr_count($view, 'data-inline-field="price"'));
        self::assertSame(1, substr_count($view, 'data-inline-field="stock"'));
        // Every inline button sits behind its gate.
        self::assertMatchesRegularExpression('/@if\(\$canInlinePrice\)\s*<span data-inline-slot="price"><button[^>]*data-inline-field="price"/', $view);
        self::assertMatchesRegularExpression('/@if\(\$canInlineStock\)\s*<button[^>]*data-inline-field="stock"/', $view);
        // Script is an external file under the request nonce, only for catalog managers.
        self::assertMatchesRegularExpression('/@if\(\$canManageCatalog\)\s*@push\(\'scripts\'\)\s*<script nonce="\{\{ request\(\)->attributes->get\(\'_csp_nonce\'\) \}\}" src="\{\{ asset\(\'assets\/js\/catalog-inline-edit\.js\'\)/', $view);
    }

    public function test_inline_edit_script_sends_the_version_with_csrf_and_handles_enter_blur_and_escape(): void
    {
        $js = (string) file_get_contents(self::root().'/public/assets/js/catalog-inline-edit.js');

        foreach (["method: 'PATCH'", 'X-CSRF-TOKEN', "Accept: 'application/json'", 'version:', 'price_amount', 'stock_quantity',
            "event.key === 'Escape'", "addEventListener('blur'", "addEventListener('submit'", 'aria-busy', 'aria-invalid', 'role', 'status === 409', 'status === 403', 'status === 422',
            'payload.version'] as $needle) {
            self::assertStringContainsString($needle, $js, $needle);
        }
        // Busy state only on the field, never page-wide.
        self::assertSame(0, preg_match('/(?:document\.body|documentElement|querySelector\([\'"](?:body|main)[\'"]\))[^;]{0,60}aria-busy/', $js));
        self::assertSame(0, preg_match('/\.disabled\s*=\s*true/', $js), 'a disabled input would drop focus');
    }

    public function test_inline_edit_styles_keep_a_44px_touch_target_and_use_tokens(): void
    {
        $css = (string) file_get_contents(self::root().'/public/assets/css/ald1n-admin-catalog.css');

        self::assertMatchesRegularExpression('/\.a1-cat-inline\{[^}]*min-height:var\(--a1-size-touch-target\)/', $css);
        self::assertMatchesRegularExpression('/\.a1-cat-inline-form \.a1-cat-inline-input\{[^}]*min-height:var\(--a1-size-touch-target\)/', $css);
    }
}
