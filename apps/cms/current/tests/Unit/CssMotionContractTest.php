<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** @author Ald1n <https://ald1n.com> */
final class CssMotionContractTest extends TestCase
{
    private static function asset(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/public/assets/'.$path);
    }

    public function test_public_shop_durations_come_from_tokens_with_the_same_values(): void
    {
        $tokens = self::asset('css/ald1n-tokens.css');
        $shop = self::asset('css/ald1n-public-storefront.css');

        foreach (['fast', 'base', 'slow', 'rise', 'lift'] as $name) {
            $pattern = '/--a1-motion-duration-'.$name.':\s*(\d+ms);/';
            self::assertSame(1, preg_match($pattern, $tokens, $token), $name);
            self::assertSame(1, preg_match($pattern, $shop, $copy), $name);
            self::assertSame($token[1], $copy[1], $name);
        }
        foreach (['storefront', 'gallery', 'register'] as $sheet) {
            self::assertSame(0, preg_match('/ \.(18|22|32|55|6)s[ ,;}]/', self::asset('css/ald1n-public-'.$sheet.'.css')), $sheet);
        }
    }

    public function test_cart_motion_is_opt_in_and_wired_to_the_script(): void
    {
        $css = self::asset('css/ald1n-admin.css').self::asset('css/ald1n-admin-catalog.css');
        $js = self::asset('js/cart-ui.js');

        foreach (['is-bump', 'is-leaving', 'is-swapped'] as $class) {
            self::assertStringContainsString("'".$class."'", $js, $class);
            self::assertMatchesRegularExpression('/@media \(prefers-reduced-motion:no-preference\)\{(?:[^{}]*\{[^{}]*\})*?[^{}]*\.'.$class.'\{animation:/', $css, $class);
        }
    }
}
