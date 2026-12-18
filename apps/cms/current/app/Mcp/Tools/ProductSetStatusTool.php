<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\ToolContext;
use App\Services\ProductStatusService;

/** Postavlja artikal na aktivan ili neaktivan kroz postojeći ProductStatusService (provjera kompletnosti, audit, obavještenja). */
final class ProductSetStatusTool extends ProductWriteTool
{
    private const STATUSES = ['active', 'inactive'];

    public function name(): string
    {
        return 'set_product_status';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka. Postavlja status jednog artikla na active ili inactive. '
            .'Prvi poziv bez confirm_token vraća pregled (stari i novi status) bez izmjene i jednokratni confirm_token (važi 5 minuta); '
            .'drugi poziv sa istim argumentima i confirm_token izvršava. Aktivacija traži dovoljnu kompletnost artikla i šalje push/e-mail obavještenja samo ako je notify=true (default false; pregled kaže kome). Administrator mijenja samo svoje artikle.';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'status' => ['type' => 'string', 'enum' => self::STATUSES],
            'notify' => ['type' => 'boolean', 'description' => 'Da li aktivacija šalje push i e-mail obavještenja. Default false.'],
        ];
    }

    /** @param array<string,mixed> $args */
    private function status(array $args): string
    {
        return $this->enumArg($args, 'status', self::STATUSES) ?? throw new \App\Mcp\ToolException('Argument "status" je obavezan (active ili inactive).');
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $product = $this->manageableProduct($args, $ctx);
        $new = $this->status($args);
        $notify = $this->boolArg($args, 'notify');

        return [
            'product' => $this->productSummary($product),
            'changes' => ['status' => ['old' => (string) $product->status, 'new' => $new]],
            'no_change' => (string) $product->status === $new,
            'may_queue_announcements' => $new === 'active' && (string) $product->status !== 'active' && $notify,
            'notifications' => $new === 'active' && (string) $product->status !== 'active'
                ? $this->notificationsPreview($notify)
                : ['notify' => false, 'napomena' => 'Ova promjena statusa ne šalje obavještenja.'],
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $product = $this->manageableProduct($args, $ctx);
        $status = $this->status($args);

        $result = $this->guarded(fn (): array => app(ProductStatusService::class)->change($product, $ctx->user, $status, $this->boolArg($args, 'notify')));

        return ['data' => [
            'product' => $this->productSummary($result['product']),
            'changed' => (bool) $result['changed'],
            'announcement_count' => (int) $result['announcement_count'],
        ], 'message' => $result['changed'] ? 'Status je promijenjen.' : 'Status je već bio postavljen.'];
    }
}
