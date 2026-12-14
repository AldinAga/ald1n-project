<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Port of bin/admin-orders-index-ux-smoke.php (audit CMS-01): read-only source contract of the admin orders list. */
final class AdminOrdersIndexUxContractTest extends TestCase
{
    private static function read(string $relative): string
    {
        $contents = file_get_contents(dirname(__DIR__, 2).'/'.$relative);
        self::assertIsString($contents, $relative.' must exist');

        return $contents;
    }

    private static function blade(): string
    {
        // Row actions live in a partial; the contract covers both sources.
        return self::read('resources/views/admin/orders/index.blade.php')
            ."\n".self::read('resources/views/admin/orders/partials/row-action.blade.php');
    }

    public function test_workspace_navigation_filters_and_recovery_panel_remain(): void
    {
        $blade = self::blade();

        self::assertStringContainsString('class="a1-ops" data-orders-page-ready="1"', $blade);
        self::assertStringContainsString("route('admin.orders.archived')", $blade);
        self::assertStringContainsString("route('admin.reports.index')", $blade);
        self::assertStringContainsString("@can('reports.view')", $blade);
        self::assertStringContainsString('a1-ol-recovery', $blade);
        self::assertStringContainsString('app:orders-doctor --repair --render', $blade);
        self::assertStringContainsString("['attention' => 'unaccepted']", $blade);
        self::assertStringContainsString("['attention' => 'overdue']", $blade);
        self::assertStringContainsString('a1-ol-tiles', $blade);
        foreach (['q', 'source_system', 'status', 'payment_status', 'supplier_user_id', 'date_from', 'date_to'] as $name) {
            self::assertStringContainsString('name="'.$name.'"', $blade, 'filter '.$name);
        }
        self::assertStringContainsString('<form class="a1-filters a1-ol-filters" method="get"', $blade);
        self::assertStringContainsString('role="search" aria-label="Filtriranje porudžbina"', $blade);
        // Filters are the only form in the index view; the row-action partial adds exactly one more (the confirm POST, ADM-02).
        self::assertSame(1, substr_count(self::read('resources/views/admin/orders/index.blade.php'), '<form'), 'filters are the only form in the index view');
        self::assertSame(1, substr_count(self::read('resources/views/admin/orders/partials/row-action.blade.php'), '<form'), 'row action has only the confirm form');
    }

    public function test_table_is_semantic_with_unique_labelled_cells_in_dom_order(): void
    {
        $blade = self::blade();

        self::assertStringContainsString('<table class="a1-table a1-table--cards a1-ol-table" role="table">', $blade);
        self::assertStringContainsString('aria-label="Lista porudžbina"', $blade);
        self::assertSame(8, substr_count($blade, '<th scope="col"'));

        preg_match_all('/<td\s+role="cell"[^>]*data-label="([^"]+)"/', $blade, $cells);
        self::assertSame(
            ['Broj', 'Korisnik', 'Odgovorno lice', 'Status obrade', 'Plaćanje i rok', 'Iznos', 'Datum', 'Brze akcije'],
            $cells[1] ?? [],
        );
        self::assertCount(8, array_unique($cells[1]));

        $number = strpos($blade, 'data-label="Broj"');
        $status = strpos($blade, 'data-label="Status obrade"');
        $actions = strpos($blade, 'data-label="Brze akcije"');
        self::assertNotFalse($number);
        self::assertNotFalse($status);
        self::assertNotFalse($actions);
        self::assertLessThan($status, $number);
        self::assertLessThan($actions, $status);
    }

    public function test_read_only_values_and_quick_actions_remain_without_inline_status_forms(): void
    {
        $blade = self::blade();

        foreach (['$order->subtotal_rsd', '$order->expected_shipping_at', '$order->payment_status'] as $needle) {
            self::assertStringContainsString($needle, $blade);
        }
        foreach (["route('admin.orders.show', \$order)", "route('admin.orders.confirm', \$order)", 'name="order_version_token"', 'data-confirm-message', '#order-workspace-logistics-actions', 'a1-ol-actions', "\$order->source_system === 'laravel'"] as $needle) {
            self::assertStringContainsString($needle, $blade);
        }
        // "Potvrdi" is a one-step POST with the freshness token (ADM-02); no PATCH status forms in list rows.
        foreach (["@method('PATCH')", "route('admin.orders.accept'", 'value="processing"'] as $needle) {
            self::assertStringNotContainsString($needle, $blade);
        }
        $form = strpos($blade, '<form');
        $table = strpos($blade, '<table');
        self::assertNotFalse($form);
        self::assertNotFalse($table);
        self::assertLessThan($table, $form);
        self::assertLessThan($table, (int) strpos($blade, '</form>'));

        self::assertStringContainsString('aria-label="Potvrdi porudžbinu: ', $blade);
        self::assertStringNotContainsString('aria-label="Preuzmi', $blade);
        self::assertStringNotContainsString('aria-label="U obradu', $blade);
    }

    public function test_stylesheet_keeps_sticky_header_card_layout_and_focus_treatment(): void
    {
        $css = self::read('public/assets/css/ald1n-admin.css');

        foreach ([
            '.a1-tablewrap--sticky',
            '.a1-table .a1-table__num',
            '.a1-table--cards tr{display:flex',
            '.a1-table--cards td.a1-table__primary',
            '@media (max-width:560px)',
            'content:attr(data-label)',
            '.a1-ops :focus-visible',
            'outline-offset:var(--a1-focus-offset)',
        ] as $needle) {
            self::assertStringContainsString($needle, $css);
        }
    }
}
