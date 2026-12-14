<?php

declare(strict_types=1);

// Author: Ald1n <https://ald1n.com>

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Redesign M1: the shell is presentation only. Which links a role sees must not change.
 */
final class AdminShellNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_superadmin_sees_every_navigation_group_with_exact_current_page_marking(): void
    {
        $html = $this->page($this->userWithRole('superadmin', 'shell-nav-super'), '/');
        $nav = $this->nav($html);

        foreach (['Početna', 'Artikli', 'Porudžbine', 'Administracija', 'Korisnici', 'Podešavanja', 'Sistem'] as $label) {
            self::assertStringContainsString('>'.$label, $nav, $label);
        }
        foreach (['admin.users.index', 'admin.settings.index', 'admin.orders.index', 'admin.stock.index'] as $route) {
            self::assertStringContainsString('href="'.route($route).'"', $nav, $route);
        }
        self::assertStringContainsString('data-nav-smtp-settings', $nav);
        self::assertStringContainsString('data-nav-public-storefront', $nav);
        // Exactly one entry is the current page: the dashboard link.
        self::assertSame(1, substr_count($nav, 'aria-current="page"'));
        self::assertMatchesRegularExpression('~<a class="a1-nav__link a1-nav__link--active" href="'.preg_quote(route('dashboard'), '~').'" aria-current="page">Početna</a>~', $nav);
    }

    public function test_restricted_role_does_not_see_admin_only_items_that_the_superadmin_sees(): void
    {
        $html = $this->page($this->userWithRole('user', 'shell-nav-user'), '/');
        $nav = $this->nav($html);

        self::assertStringContainsString('>Početna', $nav);
        foreach (['admin.users.index', 'admin.settings.index', 'admin.settings.smtp.index', 'admin.settings.public-storefront.index', 'admin.user-groups.index'] as $route) {
            self::assertStringNotContainsString('href="'.route($route).'"', $nav, $route);
        }
        foreach (['>Korisnici', '>Podešavanja', '>Sistem'] as $label) {
            self::assertStringNotContainsString($label, $nav, $label);
        }
        self::assertStringNotContainsString('data-nav-smtp-settings', $nav);
        self::assertStringNotContainsString('data-nav-public-storefront', $nav);
        // The restricted role still gets the shared shell controls.
        self::assertStringContainsString('data-theme-mode-option="dark"', $html);
        self::assertStringContainsString('action="'.route('logout').'"', $html);
    }

    public function test_subagent_gets_a_direct_catalog_link_and_privileged_roles_keep_the_articles_dropdown(): void
    {
        $catalog = route('catalog.index');

        // Group 1 is the standard SubAgent group (catalog.view, no product management).
        $subagent = $this->nav($this->page($this->userWithRole('user', 'shell-nav-catalog-user', 1), '/'));
        self::assertMatchesRegularExpression('~<a class="a1-nav__link" href="'.preg_quote($catalog, '~').'">Katalog</a>~', $subagent);
        self::assertStringNotContainsString('>Artikli</summary>', $subagent);
        self::assertStringNotContainsString('href="'.route('admin.products.create').'"', $subagent);

        $onCatalog = $this->nav($this->page($this->userWithRole('user', 'shell-nav-catalog-current', 1), '/catalog'));
        self::assertMatchesRegularExpression('~<a class="a1-nav__link a1-nav__link--active" href="'.preg_quote($catalog, '~').'" aria-current="page">Katalog</a>~', $onCatalog);

        $super = $this->nav($this->page($this->userWithRole('superadmin', 'shell-nav-catalog-super'), '/'));
        self::assertStringContainsString('>Artikli</summary>', $super);
        self::assertStringContainsString('>Katalog artikala</a>', $super);
        self::assertStringNotContainsString('>Katalog</a>', $super);
    }

    public function test_section_pages_mark_the_group_active_and_the_exact_item_current(): void
    {
        $html = $this->page($this->userWithRole('superadmin', 'shell-nav-section'), '/admin/users');
        $nav = $this->nav($html);

        self::assertMatchesRegularExpression('~<summary class="a1-nav__link a1-nav__link--active">Korisnici</summary>~', $nav);
        self::assertMatchesRegularExpression('~<a class="a1-nav-dd__item" href="'.preg_quote(route('admin.users.index'), '~').'" aria-current="page">Svi korisnici</a>~', $nav);
        self::assertStringNotContainsString('aria-current="page">Početna', $nav);
    }

    public function test_switched_off_module_is_absent_from_the_html_not_just_hidden(): void
    {
        $user = $this->userWithRole('superadmin', 'shell-nav-modules');
        $before = $this->nav($this->page($user, '/'));
        self::assertStringContainsString('href="'.route('admin.reports.index').'"', $before);
        self::assertStringContainsString('href="'.route('admin.receivables.index').'"', $before);

        app(\App\Services\SettingsService::class)->putMany([
            'module_enabled_reports' => '0',
            'module_enabled_receivables' => '0',
        ], $user->id);

        $after = $this->nav($this->page($user, '/'));
        self::assertStringNotContainsString(route('admin.reports.index'), $after);
        self::assertStringNotContainsString(route('admin.receivables.index'), $after);
        self::assertStringNotContainsString('data-module-visibility', $after);
        // Everything that stays enabled is still there.
        self::assertStringContainsString('href="'.route('admin.orders.index').'"', $after);
        self::assertStringContainsString('href="'.route('admin.users.index').'"', $after);
    }

    public function test_administrator_role_does_not_get_the_superadmin_only_settings_items(): void
    {
        $nav = $this->nav($this->page($this->userWithRole('admin', 'shell-nav-admin'), '/'));

        self::assertStringContainsString('>Početna', $nav);
        foreach (['admin.settings.smtp.index', 'admin.settings.public-storefront.index', 'admin.settings.couriers.index', 'admin.settings.modules.index'] as $route) {
            self::assertStringNotContainsString('href="'.route($route).'"', $nav, $route);
        }
        self::assertStringNotContainsString('data-nav-smtp-settings', $nav);
        self::assertStringNotContainsString('data-nav-public-storefront', $nav);
    }

    public function test_a_url_that_appears_twice_in_the_navigation_is_marked_current_once(): void
    {
        $nav = $this->nav($this->page($this->userWithRole('superadmin', 'shell-nav-dupes'), '/admin/user-groups'));

        // "Grupe pristupa" is listed once, under Korisnici (the duplicate under Podešavanja is gone).
        self::assertSame(1, substr_count($nav, 'href="'.route('admin.user-groups.index').'"'));
        self::assertSame(1, substr_count($nav, 'aria-current="page"'));
        self::assertMatchesRegularExpression('~<summary class="a1-nav__link a1-nav__link--active">Korisnici</summary>~', $nav);
    }

    public function test_superadmin_tools_live_in_the_sistem_group_and_not_in_podesavanja(): void
    {
        $nav = $this->nav($this->page($this->userWithRole('superadmin', 'shell-nav-system'), '/'));
        $sistem = $this->section($nav, 'Sistem');
        $settings = $this->section($nav, 'Podešavanja');

        foreach (['admin.settings.system-health.index', 'admin.settings.automation.index', 'admin.settings.smtp.index', 'admin.settings.modules.index', 'admin.settings.couriers.index', 'admin.settings.public-storefront.index'] as $route) {
            self::assertStringContainsString('href="'.route($route).'"', $sistem, $route);
            self::assertStringNotContainsString('href="'.route($route).'"', $settings, $route);
        }
        // Everyday settings stay where they were.
        foreach (['admin.settings.index', 'admin.settings.exchange.index', 'admin.settings.bank-accounts.index', 'admin.settings.documents.index'] as $route) {
            self::assertStringContainsString('href="'.route($route).'"', $settings, $route);
            self::assertStringNotContainsString('href="'.route($route).'"', $sistem, $route);
        }
    }

    public function test_sistem_group_is_active_on_its_pages_and_podesavanja_is_not(): void
    {
        $user = $this->userWithRole('superadmin', 'shell-nav-system-active');

        $onSmtp = $this->nav($this->page($user, route('admin.settings.smtp.index', [], false)));
        self::assertMatchesRegularExpression('~<summary class="a1-nav__link a1-nav__link--active">Sistem</summary>~', $onSmtp);
        self::assertMatchesRegularExpression('~<summary class="a1-nav__link">Podešavanja</summary>~', $onSmtp);

        $onSettings = $this->nav($this->page($user, route('admin.settings.index', [], false)));
        self::assertMatchesRegularExpression('~<summary class="a1-nav__link a1-nav__link--active">Podešavanja</summary>~', $onSettings);
        self::assertMatchesRegularExpression('~<summary class="a1-nav__link">Sistem</summary>~', $onSettings);
    }

    public function test_administrator_sees_at_most_system_health_in_sistem(): void
    {
        $nav = $this->nav($this->page($this->userWithRole('admin', 'shell-nav-admin-system'), '/'));
        $settings = $this->section($nav, 'Podešavanja');

        // Podešavanja has no system tools for the Administrator; System Health stays reachable.
        self::assertStringNotContainsString('href="'.route('admin.settings.system-health.index').'"', $settings);
        $sistem = $this->section($nav, 'Sistem');
        self::assertStringContainsString('href="'.route('admin.settings.system-health.index').'"', $sistem);
        foreach (['admin.settings.automation.index', 'admin.settings.smtp.index', 'admin.settings.modules.index', 'admin.settings.couriers.index', 'admin.settings.public-storefront.index'] as $route) {
            self::assertStringNotContainsString('href="'.route($route).'"', $nav, $route);
        }
    }

    public function test_pending_payments_item_is_listed_under_porudzbine_for_payments_manage_only(): void
    {
        $url = route('admin.payments.pending');

        foreach (['superadmin', 'admin'] as $slug) {
            $nav = $this->nav($this->page($this->userWithRole($slug, 'shell-nav-pay-'.$slug), '/'));
            self::assertStringContainsString('>Uplate na čekanju</a>', $this->section($nav, 'Porudžbine'), $slug);
            self::assertStringContainsString('href="'.$url.'"', $nav, $slug);
        }

        $nav = $this->nav($this->page($this->userWithRole('user', 'shell-nav-pay-user', 1), '/'));
        self::assertStringNotContainsString($url, $nav);
        self::assertStringNotContainsString('Uplate na čekanju', $nav);
    }

    /** The dropdown that starts at the given summary label, up to its closing tag. */
    private function section(string $nav, string $label): string
    {
        $begin = strpos($nav, '>'.$label.'</summary>');
        self::assertNotFalse($begin, $label);
        $end = strpos($nav, '</details>', $begin);
        self::assertNotFalse($end, $label);

        return substr($nav, $begin, $end - $begin);
    }

    private function userWithRole(string $slug, string $username, ?int $groupId = null): User
    {
        return User::query()->create([
            'user_group_id' => $groupId,
            'role_id' => Role::query()->where('slug', $slug)->valueOrFail('id'),
            'username' => $username,
            'email' => $username.'@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'first_name' => 'Shell',
            'status' => 'active',
        ]);
    }

    private function page(User $user, string $path): string
    {
        return (string) $this->actingAs($user)->get($path)->assertOk()->getContent();
    }

    private function nav(string $html): string
    {
        $begin = strpos($html, '<nav class="a1-header__nav"');
        $end = strpos($html, '</nav>', $begin ?: 0);
        self::assertNotFalse($begin);
        self::assertNotFalse($end);

        return substr($html, $begin, $end - $begin);
    }
}
