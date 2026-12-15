<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * FE-07 / FE-08: one theme bootstrap partial and one confirm attribute (data-confirm-message).
 * Author: Ald1n <https://ald1n.com>
 */
final class ThemeBootstrapConfirmContractTest extends TestCase
{
    private function views(): string
    {
        return dirname(__DIR__, 2).'/resources/views';
    }

    public function test_theme_bootstrap_lives_in_one_guarded_nonce_partial_used_by_every_admin_layout(): void
    {
        $partial = (string) file_get_contents($this->views().'/layouts/partials/theme-bootstrap.blade.php');
        self::assertStringContainsString('<script nonce="{{ request()->attributes->get(\'_csp_nonce\') }}">', $partial);
        self::assertMatchesRegularExpression('/try \{.*localStorage\.getItem\(.*\} catch \(e\)/s', $partial);

        foreach (['layouts/app', 'layouts/guest', 'errors/minimal'] as $view) {
            $source = (string) file_get_contents($this->views().'/'.$view.'.blade.php');
            self::assertStringContainsString("@include('layouts.partials.theme-bootstrap')", $source, $view);
            self::assertStringNotContainsString("localStorage.getItem('ald1n-theme", $source, $view.' still carries its own bootstrap');
        }
    }

    public function test_submit_listeners_that_disable_buttons_respect_a_cancelled_confirm(): void
    {
        $checked = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->views(), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            $source = (string) file_get_contents((string) $file);
            // addEventListener('submit', ...) whose body (next 400 chars) disables submit buttons
            preg_match_all("/addEventListener\\('submit',(.{0,400})/s", $source, $matches);
            foreach ($matches[1] as $body) {
                if (preg_match('/\[type="submit"\][^;]*disabled\s*=\s*true/s', $body) === 1) {
                    $checked++;
                    self::assertStringContainsString('event.defaultPrevented', $body, substr((string) $file, strlen($this->views()) + 1));
                }
            }
        }

        self::assertGreaterThanOrEqual(1, $checked, 'commissions/index listener not found');
        $commissions = (string) file_get_contents($this->views().'/admin/commissions/index.blade.php');
        self::assertMatchesRegularExpression("/data-disable-on-submit\\]'\\)\\.forEach\\(\\(form\\) => \\{\\s*form\\.addEventListener\\('submit', \\(event\\) => \\{\\s*if \\(event\\.defaultPrevented\\) return;/", $commissions);
    }

    public function test_confirm_uses_a_single_attribute_and_a_single_handler(): void
    {
        $legacy = [];
        $blade = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->views(), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            $source = (string) file_get_contents((string) $file);
            if (preg_match('/data-confirm(?!-message)|data-confirm-submit|onsubmit\s*=|onclick\s*=/', $source) === 1) {
                $legacy[] = substr((string) $file, strlen($this->views()) + 1);
            }
            $blade += substr_count($source, "getAttribute('data-confirm-message')");
        }

        self::assertSame([], $legacy);
        self::assertSame(0, $blade, 'no Blade view carries its own data-confirm-message handler (DES-17)');

        $runtime = (string) file_get_contents(dirname(__DIR__, 2).'/public/assets/js/ux-runtime.js');
        self::assertSame(1, substr_count($runtime, "getAttribute('data-confirm-message')"), 'exactly one handler, in ux-runtime.js');
        // The only window.confirm calls in the runtime are the two fallbacks for a missing <dialog> (submit handler and
        // window.a1Confirm); a cancelled dialog blocks the submit.
        self::assertSame(2, substr_count($runtime, 'window.confirm('));
        self::assertStringContainsString('window.a1Confirm = (text, options = {})', $runtime);

        // No Blade view calls window.confirm directly any more: dynamic cases go through window.a1Confirm.
        $direct = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->views(), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            $code = (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents((string) $file));
            if (preg_match('/(?<![A-Za-z0-9_.])(?:window\.)?confirm\s*\(/', $code) === 1) {
                $direct[] = substr((string) $file, strlen($this->views()) + 1);
            }
        }
        self::assertSame([], $direct, 'direct confirm() calls in Blade views');
        self::assertMatchesRegularExpression("/typeof dialog\\.showModal !== 'function'\\) \\{\\s*if \\(!window\\.confirm\\(text\\)\\) event\\.preventDefault\\(\\);/", $runtime);
        self::assertStringContainsString('form.requestSubmit(submitter)', $runtime);
        self::assertStringContainsString('confirmedForms.delete(form)', $runtime);
        // The intercepted (question) submit must not reach other listeners; the answer is settled synchronously, not on `close`.
        self::assertStringContainsString('event.stopImmediatePropagation()', $runtime);
        self::assertStringNotContainsString("addEventListener('close'", $runtime);
    }

    public function test_confirm_dialog_partial_is_included_once_and_is_an_accessible_nonce_free_alertdialog(): void
    {
        $partial = (string) file_get_contents($this->views().'/layouts/partials/confirm-dialog.blade.php');
        self::assertStringContainsString('<dialog', $partial);
        self::assertStringContainsString('role="alertdialog"', $partial);
        self::assertStringContainsString('aria-labelledby="a1-confirm-title"', $partial);
        self::assertStringContainsString('aria-describedby="a1-confirm-message"', $partial);
        self::assertStringContainsString("config('action_vocabulary.standard.cancel')", $partial);
        self::assertStringContainsString("config('action_vocabulary.standard.confirm')", $partial);
        self::assertStringNotContainsString('<script', $partial);
        self::assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/', $partial);

        $layout = (string) file_get_contents($this->views().'/layouts/app.blade.php');
        self::assertSame(1, substr_count($layout, "@include('layouts.partials.confirm-dialog')"));
        self::assertStringNotContainsString('confirm(', $layout);

        $vocabulary = require dirname(__DIR__, 2).'/config/action_vocabulary.php';
        self::assertSame('Potvrdi', $vocabulary['standard']['confirm']);
        self::assertSame('Odustani', $vocabulary['standard']['cancel']);
    }
}
