<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Port of bin/global-command-search-smoke.php (audit CMS-01): source-level contract of the global command search. */
final class GlobalCommandSearchContractTest extends TestCase
{
    private static function read(string $relative): string
    {
        $contents = file_get_contents(dirname(__DIR__, 2).'/'.$relative);
        self::assertIsString($contents, $relative.' must exist');

        return $contents;
    }

    public function test_service_controller_and_route_exist(): void
    {
        self::assertNotSame('', self::read('app/Services/GlobalCommandSearchService.php'));
        self::assertNotSame('', self::read('app/Http/Controllers/GlobalCommandSearchController.php'));
        $routes = self::read('routes/web.php');
        self::assertStringContainsString('global-search.quick', $routes);
        self::assertStringContainsString('throttle:120,1', $routes);
        self::assertStringContainsString('catalog.quick-search', $routes);
    }

    /** @return array<string,array{string}> */
    public static function layoutNeedles(): array
    {
        return [
            'modal reused as global search' => ['data-global-command-search="1"'],
            'permission-aware endpoint' => ["route('global-search.quick')"],
            'global search copy' => ['Globalna pretraga'],
            // the smoke script still looked for the retired class header-product-search-group; the renderer now emits a1-cmd__group
            'group titles' => ['a1-cmd__group'],
            'groups server results' => ['item.group'],
            'not limited to catalog.view' => ['@canany(['],
            'accepts items and results alias' => ['renderProductSearchResults(payload?.items || payload?.results || []);'],
        ];
    }

    #[DataProvider('layoutNeedles')]
    public function test_layout_contains(string $needle): void
    {
        self::assertStringContainsString($needle, self::read('resources/views/layouts/app.blade.php'));
    }

    public function test_controller_keeps_results_compatibility_alias(): void
    {
        self::assertStringContainsString(
            "\$payload['results'] = \$payload['items'];",
            self::read('app/Http/Controllers/GlobalCommandSearchController.php')
        );
    }

    /** @return array<string,array{string}> */
    public static function serviceNeedles(): array
    {
        return [
            'catalog.view' => ["hasPermission('catalog.view')"],
            'orders.manage' => ["hasPermission('orders.manage')"],
            'orders.view_own' => ["hasPermission('orders.view_own')"],
            'order access scope' => ['applyManagedScope'],
            'system.manage_users' => ["hasPermission('system.manage_users')"],
            'warranties.manage' => ["hasPermission('warranties.manage')"],
            'warranties.view_own' => ["hasPermission('warranties.view_own')"],
            'after-sales visible scope' => ['applyVisibleScope($query, $actor)'],
            'user link to filtered users screen' => ["route('admin.users.index', ['q' => \$user->username])"],
        ];
    }

    #[DataProvider('serviceNeedles')]
    public function test_service_contains(string $needle): void
    {
        self::assertStringContainsString($needle, self::read('app/Services/GlobalCommandSearchService.php'));
    }

    public function test_service_has_no_direct_db_write_statements(): void
    {
        self::assertStringNotContainsString('DB::statement', self::read('app/Services/GlobalCommandSearchService.php'));
    }
}
