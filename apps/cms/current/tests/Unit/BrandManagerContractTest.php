<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Port of bin/brand-manager-v0.9-smoke.php (audit CMS-01): source contract of the Brand Manager across Laravel, Mobile and OpenAPI. */
final class BrandManagerContractTest extends TestCase
{
    private const MARKER = 'MOBILE_V0_9_GLOBAL_BRAND_MANAGER_BATCH3';
    private const LINE_EXPANSION_MARKER = 'MOBILE_V1_0_BRAND_LINE_EXPANSION_BATCH22_V3';

    private static function cms(string $relative): string
    {
        return self::file(dirname(__DIR__, 2).'/'.$relative);
    }

    private static function project(string $relative): string
    {
        return self::file(dirname(__DIR__, 5).'/'.$relative);
    }

    private static function file(string $path): string
    {
        $contents = file_get_contents($path);
        self::assertIsString($contents, $path.' must exist');

        return $contents;
    }

    public function test_laravel_side_service_request_controllers_routes_and_view(): void
    {
        $service = self::cms('app/Services/BrandManagerService.php');
        $request = self::cms('app/Http/Requests/BrandManagerRequest.php');
        $webController = self::cms('app/Http/Controllers/Admin/BrandManagerController.php');
        $apiController = self::cms('app/Http/Controllers/Api/V1/Admin/CatalogBrandController.php');
        $webRoutes = self::cms('routes/web.php');
        $apiRoutes = self::cms('routes/api.php');
        $view = self::cms('resources/views/admin/brands/index.blade.php');

        self::assertStringContainsString(self::MARKER, $service);
        self::assertStringContainsString(self::MARKER, $request);
        self::assertStringContainsString('catalog.manage_taxonomy', $request);
        self::assertStringContainsString(self::MARKER, $webController);
        self::assertStringContainsString('admin.brand-manager.index', $webController);
        self::assertStringContainsString(self::MARKER, $apiController);
        self::assertStringContainsString('BrandManagerService', $apiController);
        self::assertStringContainsString(self::MARKER, $webRoutes);
        self::assertStringContainsString('/catalog-settings/brands', $webRoutes);
        self::assertStringContainsString(self::MARKER, $apiRoutes);
        self::assertStringContainsString('permission:catalog.manage_taxonomy', $apiRoutes);
        foreach (['Pretraga brenda', '+ Dodaj brend', 'a1-table'] as $needle) {
            self::assertStringContainsString($needle, $view);
        }
        foreach (['brand_product_type', 'product_line_product_type', "DB::table('products')", 'ne može biti uklonjena'] as $needle) {
            self::assertStringContainsString($needle, $service);
        }
        self::assertStringContainsString(self::LINE_EXPANSION_MARKER, $service);
        self::assertStringContainsString('count($names) > 10', $service);
        self::assertStringContainsString("'max:10'", $request);
    }

    public function test_mobile_screens_api_and_query_keys(): void
    {
        $mobile = 'apps/mobile/current/src/';
        $api = self::project($mobile.'features/admin/brand-manager-api.ts');
        $screen = self::project($mobile.'app/(app)/admin/catalog/brands/index.tsx');
        $hub = self::project($mobile.'app/(app)/admin/index.tsx');
        $dictionaries = self::project($mobile.'app/(app)/admin/catalog/dictionaries/index.tsx');
        $keys = self::project($mobile.'features/admin/admin-query-keys.ts');

        self::assertStringContainsString(self::MARKER, $api);
        self::assertStringContainsString("'admin/catalog/brands'", $api);
        self::assertStringNotContainsString('/api/v1/admin/catalog/brands', $api);
        self::assertStringContainsString(self::MARKER, $screen);
        self::assertStringContainsString("can('catalog.manage_taxonomy')", $screen);
        self::assertStringContainsString('/admin/catalog/dictionaries', $hub);
        self::assertStringContainsString('MOBILE_V1_0_ADMIN_CATALOG_DICTIONARIES_BATCH22', $dictionaries);
        self::assertStringContainsString("can('catalog.manage_taxonomy')", $dictionaries);
        self::assertStringContainsString('/admin/catalog/brands', $dictionaries);
        self::assertStringContainsString(self::MARKER, $keys);
        self::assertStringContainsString('brandsList:', $keys);
        self::assertStringContainsString('brandOptions:', $keys);
    }

    public function test_openapi_documents_brand_manager_and_no_product_variants_leak_in(): void
    {
        $openApi = self::project('packages/api-contract/openapi.yaml');
        self::assertStringContainsString(self::MARKER, $openApi);
        self::assertStringContainsString('/api/v1/admin/catalog/brands/options:', $openApi);

        $combined = self::cms('app/Services/BrandManagerService.php')
            .self::cms('app/Http/Requests/BrandManagerRequest.php')
            .self::cms('app/Http/Controllers/Admin/BrandManagerController.php')
            .self::cms('app/Http/Controllers/Api/V1/Admin/CatalogBrandController.php')
            .self::cms('resources/views/admin/brands/index.blade.php')
            .self::project('apps/mobile/current/src/features/admin/brand-manager-api.ts')
            .self::project('apps/mobile/current/src/app/(app)/admin/catalog/brands/index.tsx');
        self::assertStringNotContainsString('ProductVariant', $combined);
        self::assertStringNotContainsString('product_variants', $combined);
    }
}
