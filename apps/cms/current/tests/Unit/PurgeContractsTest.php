<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Port of the static parts of bin/order-operational-purge-smoke.php and bin/total-product-purge-contract-smoke.php
 * (audit CMS-01). The scripts' database and route checks (nullable product_id with ON DELETE SET NULL, route names and
 * middleware, "no order purged by the deployment") need a migrated database and are covered by the feature suite.
 */
final class PurgeContractsTest extends TestCase
{
    private static function read(string $relative): string
    {
        $contents = file_get_contents(dirname(__DIR__, 2).'/'.$relative);
        self::assertIsString($contents, $relative.' must exist');

        return $contents;
    }

    /** @return array<string,array{string,string}> */
    public static function orderPurgeNeedles(): array
    {
        $m = 'app/Models/Order.php';
        $s = 'app/Services/OrderArchiveService.php';
        $c = 'app/Http/Controllers/Admin/OrderController.php';
        $v = 'resources/views/admin/orders/archived.blade.php';

        return [
            'archived scope excludes purged orders' => [$m, "whereNull(\$this->qualifyColumn('purged_at'))"],
            'internal purged scope' => [$m, 'public function scopePurged('],
            'purgeById exists' => [$s, 'public function purgeById('],
            'superadmin only' => [$s, "hasRole('superadmin')"],
            'archive first' => [$s, 'Porudžbina mora prvo biti arhivirana'],
            'dedicated audit event' => [$s, 'order.purged_operationally'],
            'controller action' => [$c, 'public function purge('],
            'permanent delete UX hook' => [$v, 'data-order-permanent-delete'],
            'permanent delete copy' => [$v, 'Trajno obriši porudžbinu'],
            'exact order number confirmation' => [$v, 'upiši tačan broj porudžbine'],
            'preserved history explanation' => [$v, 'finansijska, pravna, dokumentaciona, garancijska i audit istorija'],
        ];
    }

    #[DataProvider('orderPurgeNeedles')]
    public function test_order_operational_purge_source_contract(string $file, string $needle): void
    {
        self::assertStringContainsString($needle, self::read($file));
    }

    /** @return array<string,array{string,string}> */
    public static function totalProductPurgeNeedles(): array
    {
        $c = 'app/Http/Controllers/Admin/ProductController.php';
        $s = 'app/Services/TotalProductPurgeService.php';
        $x = 'app/Services/TotalProductPurgeVerifier.php';
        $f = 'resources/views/admin/products/form.blade.php';

        return [
            'controller action' => [$c, 'public function totalPurge('],
            'superadmin only' => [$s, "hasRole('superadmin')"],
            'second irreversible confirmation phrase' => [$s, 'TRAJNO OBRIŠI SVE TRAGOVE'],
            'private file quarantine' => [$s, 'quarantinePublicProductDirectory'],
            'db transaction' => [$s, 'DB::transaction'],
            'explicit product row delete' => [$s, "DB::table('products')"],
            'database zero trace gate' => [$s, 'assertDatabaseZero'],
            'filesystem zero trace gate' => [$s, 'assertLiveFilesystemZero'],
            'unknown direct dependency guard' => [$x, 'unknown_direct'],
            'unknown text dependency guard' => [$x, 'unknown_text'],
            'sent email boundary guard' => [$x, 'sent_email_outbox_count'],
            'superadmin UI workspace' => [$f, 'data-total-product-purge-workspace'],
            'second irreversible UI confirmation' => [$f, 'total_irreversible_confirmation'],
            'off-host retention acknowledgement' => [$f, 'total_retention_acknowledged'],
            'safe deletion blockers remain' => ['app/Services/ProductDeletionService.php', 'public function blockers(Product $product): array'],
            'safe deletion purge remains' => ['app/Services/ProductDeletionService.php', 'public function purge(Product $product, User $actor, bool $deleteFiles): array'],
        ];
    }

    #[DataProvider('totalProductPurgeNeedles')]
    public function test_total_product_purge_source_contract(string $file, string $needle): void
    {
        self::assertStringContainsString($needle, self::read($file));
    }
}
