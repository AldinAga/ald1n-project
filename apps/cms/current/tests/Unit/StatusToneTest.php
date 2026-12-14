<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\FieldWorkOrder;
use App\Models\ServicePartPurchaseRequest;
use App\Services\ReceivablesService;
use App\Support\OrderStatus;
use App\Support\StatusTone;
use PHPUnit\Framework\TestCase;

/**
 * DES-16: one status -> tone table. Every status the app knows has a tone, OrderStatus agrees with it,
 * and the migrated views no longer carry their own maps. Author: Ald1n <https://ald1n.com>
 */
final class StatusToneTest extends TestCase
{
    private const VIEWS = [
        'admin/receivables/index', 'admin/receivables/show', 'admin/warranties/index', 'admin/warranties/show',
        'warranties/index', 'warranties/show', 'admin/field-operations/show', 'admin/service-parts/purchase-show',
        'admin/field-operations/index', 'admin/service-parts/purchase-requests',
    ];

    /** @return list<string> */
    private function knownStatuses(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(OrderStatus::LABELS),
            array_keys(FieldWorkOrder::statusLabels()),
            array_keys(ServicePartPurchaseRequest::statusLabels()),
            ReceivablesService::STATUSES,
            ['pending', 'overdue', 'paid'],
            ['active', 'expired', 'void'],
            ['due', 'scheduled', 'completed', 'cancelled'],
        )));
    }

    public function test_every_known_status_has_an_explicit_tone(): void
    {
        $statuses = $this->knownStatuses();
        $this->assertGreaterThan(20, count($statuses));
        foreach ($statuses as $status) {
            $this->assertArrayHasKey($status, StatusTone::MAP, "Status {$status} nema ton u StatusTone::MAP");
        }
    }

    public function test_tones_are_from_the_fixed_set_and_map_to_pill_classes(): void
    {
        $classes = ['success' => 'a1-pill--ok', 'warning' => 'a1-pill--warning', 'danger' => 'a1-pill--danger', 'info' => 'a1-pill--info', 'neutral' => 'a1-pill--off'];
        foreach (StatusTone::MAP as $status => $tone) {
            $this->assertArrayHasKey($tone, $classes, $status);
            $this->assertSame($classes[$tone], StatusTone::pill($status));
        }
        $this->assertSame('neutral', StatusTone::tone('something-unknown'));
        $this->assertSame('neutral', StatusTone::tone(null));
    }

    public function test_same_status_has_the_same_tone_as_order_status(): void
    {
        $pill = ['ok' => 'a1-pill--ok', 'danger' => 'a1-pill--danger', 'info' => 'a1-pill--info', 'warning' => 'a1-pill--warning'];
        foreach (array_keys(OrderStatus::LABELS) as $status) {
            $this->assertSame($pill[OrderStatus::tone($status)], StatusTone::pill($status), $status);
        }
        $this->assertSame('info', StatusTone::tone('shipped'));
        $this->assertSame('danger', StatusTone::tone('cancelled'));
    }

    public function test_migrated_views_use_the_shared_map_and_have_no_local_tone_tables(): void
    {
        $root = dirname(__DIR__, 2).'/resources/views/';
        foreach (self::VIEWS as $view) {
            $source = (string) file_get_contents($root.$view.'.blade.php');
            $this->assertStringContainsString('StatusTone::pill(', $source, $view);
            $this->assertDoesNotMatchRegularExpression('/\$(statusTone|installmentTone|maintenanceTone|tone)\s*=/', $source, $view);
            $this->assertStringNotContainsString("=> ' a1-pill--", $source, $view);
        }
    }

    public function test_field_work_order_and_purchase_request_tones_are_pinned(): void
    {
        $expected = [
            'planned' => 'a1-pill--warning', 'en_route' => 'a1-pill--info', 'on_site' => 'a1-pill--info',
            'completed' => 'a1-pill--ok', 'cancelled' => 'a1-pill--danger',
            'submitted' => 'a1-pill--warning', 'ordered' => 'a1-pill--info', 'received' => 'a1-pill--ok',
            'draft' => 'a1-pill--off',
        ];
        foreach ($expected as $status => $class) {
            $this->assertSame($class, StatusTone::pill($status), $status);
        }
    }
}