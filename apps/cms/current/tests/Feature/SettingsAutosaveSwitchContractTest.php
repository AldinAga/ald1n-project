<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Which settings switches save on click and which wait for the Save button.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class SettingsAutosaveSwitchContractTest extends TestCase
{
    public function test_switch_is_a_real_checkbox_and_passes_attributes_to_the_input(): void
    {
        $html = (string) $this->blade('<x-toggle name="a" :checked="true" data-autosave aria-label="Modul">tekst</x-toggle>');

        self::assertMatchesRegularExpression('/<input[^>]*data-autosave[^>]*aria-label="Modul"[^>]*type="checkbox" role="switch" name="a"[^>]*checked/', $html);
        self::assertStringContainsString('Uključen', $html);
        self::assertStringContainsString('Isključen', $html);
    }

    public function test_switches_with_customer_effect_do_not_save_on_click(): void
    {
        $view = (string) file_get_contents(resource_path('views/admin/settings/automation.blade.php'));

        foreach (['automation_enabled' => false, 'automation_warranty_alerts_enabled' => false, 'automation_low_stock_enabled' => true] as $name => $auto) {
            self::assertSame(1, preg_match('/<x-toggle name="'.$name.'".*?><span/', $view, $match), $name);
            self::assertSame($auto, str_contains($match[0], 'data-autosave'), $name);
        }
    }

    public function test_sensitive_settings_forms_have_no_auto_save(): void
    {
        foreach (['smtp', 'turnstile', 'order-emails', 'documents', 'public-storefront', 'exchange-rate', 'integrations'] as $view) {
            self::assertStringNotContainsString('data-autosave', (string) file_get_contents(resource_path('views/admin/settings/'.$view.'.blade.php')), $view);
        }
    }
}
