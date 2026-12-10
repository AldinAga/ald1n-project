<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * On a phone (<=767px) rows of tabs and thumbnails wrap instead of scrolling sideways.
 * Tables inside .a1-tablewrap are the only allowed horizontal scrollers.
 */
final class PhoneRowsNeverScrollHorizontallyTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function rows(): array
    {
        return [
            'admin tabs' => ['ald1n-admin.css', '.a1-tabs'],
            'catalog gallery thumbs' => ['ald1n-admin-catalog.css', '.a1-cat-gal__thumbs'],
            'storefront gallery thumbs' => ['ald1n-public-gallery.css', '.shop-thumbs'],
        ];
    }

    #[DataProvider('rows')]
    public function test_row_wraps_on_phone(string $file, string $selector): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/public/assets/css/'.$file);

        $rule = preg_quote($selector, '/');
        $this->assertSame(1, preg_match('/(?:^|[\n{])\s*'.$rule.'\s*\{[^}]*flex-wrap:\s*wrap[^}]*overflow:\s*visible[^}]*\}/', $css, $m, PREG_OFFSET_CAPTURE), $selector.' needs a wrapping rule');
        // The rule sits inside the closest preceding @media, which must be the phone query.
        $before = substr($css, 0, (int) $m[0][1]);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*767px\)[^@]*$/', $before, $selector.' must wrap at <=767px');
    }

    public function test_no_scroll_row_escape_hatch_remains(): void
    {
        $root = dirname(__DIR__, 2);
        $this->assertStringNotContainsString('data-scroll-row', (string) file_get_contents($root.'/tests/Browser/admin-visual-qa.cjs'));

        $views = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/resources/views', \FilesystemIterator::SKIP_DOTS));
        $seen = 0;
        foreach ($views as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            $seen++;
            $this->assertStringNotContainsString('data-scroll-row', (string) file_get_contents((string) $file), (string) $file);
        }
        $this->assertGreaterThan(0, $seen);
    }
}
