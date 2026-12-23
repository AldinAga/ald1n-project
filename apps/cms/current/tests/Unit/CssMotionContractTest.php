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
