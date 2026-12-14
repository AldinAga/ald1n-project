<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CmsV215ContractTest extends TestCase
{
    public function test_global_ux_runtime_is_loaded_and_protects_long_forms(): void
    {
        $root = dirname(__DIR__, 2);
        $layout = (string) file_get_contents($root.'/resources/views/layouts/app.blade.php');
        $runtime = (string) file_get_contents($root.'/public/assets/js/ux-runtime.js');

        self::assertStringContainsString('assets/js/ux-runtime.js', $layout);
        self::assertStringContainsString('createMobileActionDock', $runtime);
        self::assertStringContainsString('protectForms', $runtime);
        self::assertStringContainsString('protectUnsavedChanges', $runtime);
        self::assertStringContainsString("setAttribute('aria-busy', 'true')", $runtime);
        self::assertStringContainsString("window.addEventListener('beforeunload'", $runtime);
    }

    public function test_mobile_and_accessibility_css_contract_is_present(): void
    {
        // G7: touch target, action dock and field errors are a1-* in ald1n-admin.css; the old --ux-* / .has-field-error rules go with app.css.
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/public/assets/css/ald1n-admin.css');

        // DES-05: sm 36 / md 44 / lg 48; touch screens keep 44 for sm.
        self::assertStringContainsString('.a1-btn--sm{min-height:var(--a1-btn-h-sm)', $css);
        self::assertStringContainsString('.a1-btn--lg{min-height:var(--a1-btn-h-lg)', $css);
        self::assertStringContainsString('@media (pointer:coarse),(max-width:1099px){.a1-btn--sm{min-height:var(--a1-btn-h-md)}', $css);
        // DES-08: one focus ring for the whole body, not four wrappers.
        self::assertStringContainsString('.a1-body :focus-visible,.a1-app :focus-visible{outline:var(--a1-focus-width) solid var(--a1-focus-ring)', $css);
        self::assertStringContainsString('html:has(.a1-body,.a1-app){scroll-padding-block', $css);
        // DES-15: form field outline uses the 3:1 control border token.
        self::assertMatchesRegularExpression('/\.a1-input,\.a1-select,\.a1-textarea\{[^}]*border:var\(--a1x-border-width\) solid var\(--a1-border-control\)/', $css);
        self::assertStringContainsString('.a1-dock', $css);
        self::assertStringContainsString('.a1-error{', $css);
        self::assertStringContainsString('aria-invalid', $css);
        self::assertStringContainsString('prefers-reduced-motion', $css);
    }

    public function test_system_error_pages_are_available(): void
    {
        $root = dirname(__DIR__, 2);
        foreach ([403, 404, 419, 429, 500, 503] as $status) {
            self::assertFileExists($root.'/resources/views/errors/'.$status.'.blade.php');
        }
        self::assertFileExists($root.'/resources/views/errors/minimal.blade.php');
    }

    public function test_runtime_doctor_audits_route_controller_actions(): void
    {
        $doctor = (string) file_get_contents(dirname(__DIR__, 2).'/app/Console/Commands/CmsV215DoctorCommand.php');

        self::assertStringContainsString('auditRouteActions', $doctor);
        self::assertStringContainsString('class_exists($class)', $doctor);
        self::assertStringContainsString('method_exists($class, $method)', $doctor);
    }

    public function test_desktop_power_supply_migration_uses_existing_dictionary_field(): void
    {
        $root = dirname(__DIR__, 2);
        $migration = (string) file_get_contents($root.'/database/migrations/2026_08_05_000037_place_desktop_power_supply_field_v2_1_5.php');

        self::assertStringContainsString("PRODUCT_TYPE_SLUG = 'desktop-racunar'", $migration);
        self::assertStringContainsString("FIELD_SLUG = 'snaga-napajanja'", $migration);
        self::assertStringContainsString("['status' => 'active']", $migration);
        self::assertStringContainsString('intdiv(count($assignedIds) + 1, 2)', $migration);
        self::assertStringNotContainsString("DB::table('specification_fields')->insert", $migration);
    }

    public function test_stable_release_profile_contains_v215_doctor_with_render_and_repair(): void
    {
        $config = require dirname(__DIR__, 2).'/config/release.php';

        self::assertContains('cms_v215', $config['profiles']['stable']);
        self::assertSame('app:cms-v2-1-5-doctor', $config['checks']['cms_v215']['command']);
        self::assertSame(['--render' => true], $config['checks']['cms_v215']['render']);
        self::assertSame(['--repair' => true], $config['checks']['cms_v215']['repair']);
    }
}
