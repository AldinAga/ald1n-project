<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Quick actions in the dashboard greeting card wrap into rows on a phone.
 * They never become a horizontally scrolling strip with a scrollbar.
 */
final class DashboardQuickActionsNoHorizontalScrollTest extends TestCase
{
    public function test_hero_quick_actions_never_scroll_horizontally(): void
    {
        $root = dirname(__DIR__, 2);
        $css = (string) file_get_contents($root.'/public/assets/css/ald1n-admin.css');

        preg_match_all('/[^{}]*\.a1-hero__actions[^{}]*\{[^}]*\}/', $css, $rules);
        $this->assertNotEmpty($rules[0], 'The hero quick-actions rules must exist.');

        foreach ($rules[0] as $rule) {
            $this->assertStringNotContainsString('overflow-x:auto', $rule, $rule);
            $this->assertStringNotContainsString('overflow-x:scroll', $rule, $rule);
            $this->assertStringNotContainsString('flex-wrap:nowrap', $rule, $rule);
        }

        $view = (string) file_get_contents($root.'/resources/views/dashboard/index.blade.php');
        $this->assertStringNotContainsString('data-scroll-row', $view);
    }
}
