<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Order;
use App\Services\OrderAccessService;
use App\Services\OrderVersionService;
use App\Services\OrderWorkflowService;

/**
 * Potvrda ili otkazivanje narudžbe kroz postojeći OrderWorkflowService (ista pravila kao web i API):
 * potvrda u jednom koraku, razlog otkazivanja obavezan, isporuka i uplate se ne diraju.
 * Samo SuperAdministrator. Alat ne upisuje uplate, provizije ni iznose; servis sam storno-uje proviziju i vraća zalihu pri otkazivanju.
 */
final class OrderSetStatusTool extends Tool
{
    private const STATUSES = ['confirmed', 'cancelled'];

    public function name(): string
    {
        return 'order_set_status';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Potvrđuje (confirmed) ili otkazuje (cancelled) jednu narudžbu. '
            .'Obavezni su order_id i order_version (polje version iz orders_get; zastarjela verzija vraća grešku 409); otkazivanje traži i reason. '
            .'Prvi poziv bez confirm_token vraća pregled bez izmjene i jednokratni confirm_token (važi 5 minuta); '
            .'drugi poziv sa istim argumentima i confirm_token izvršava. Otkazivanje vraća zalihu i stornira proviziju; isporuka i uplate se ne mijenjaju.';
    }

    public function permission(): string
    {
        return 'orders.manage';
    }

    public function isWrite(): bool
    {
        return true;
    }

    public function properties(): array
    {
        return [
            'order_id' => ['type' => 'integer', 'minimum' => 1],
            'status' => ['type' => 'string', 'enum' => self::STATUSES],
            'order_version' => ['type' => 'string', 'maxLength' => 64, 'description' => 'Polje version iz orders_get (zaštita od zastarjele izmjene).'],
            'reason' => ['type' => 'string', 'maxLength' => 1000, 'description' => 'Obavezan pri otkazivanju; pri potvrdi opciona napomena.'],
        ];
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(safe: ['id', 'order_number', 'status']);
    }

    /** @param array<string,mixed> $args */
    private function order(array $args, ToolContext $ctx): Order
    {
        if (!$ctx->user->hasRole('superadmin')) {
            throw new ToolException('Nemate potrebnu dozvolu (samo SuperAdministrator).');
        }
        $id = $this->intArg($args, 'order_id') ?? throw new ToolException('Argument "order_id" je obavezan.');
        $order = Order::query()->whereNull('purged_at')->find($id);
        if ($order === null || !app(OrderAccessService::class)->canManage($order, $ctx->user)) {
            throw new ToolException('Narudžba nije pronađena.');
        }

        return $order;
    }

    /** @param array<string,mixed> $args @return array{status:string,version:string,reason:?string} */
    private function input(array $args, Order $order): array
    {
        $status = $this->enumArg($args, 'status', self::STATUSES) ?? throw new ToolException('Argument "status" je obavezan (confirmed ili cancelled).');
        $version = $this->stringArg($args, 'order_version', 64) ?? throw new ToolException('Argument "order_version" je obavezan (polje version iz orders_get).');
        $reason = $this->stringArg($args, 'reason', 1000);
        if ($status === 'cancelled' && $reason === null && (string) $order->status !== 'cancelled') {
            throw new ToolException('Razlog otkazivanja je obavezan.');
        }

        return ['status' => $status, 'version' => $version, 'reason' => $reason];
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $order = $this->order($args, $ctx);
        $in = $this->input($args, $order);
        $old = (string) $order->status;
        if ($old !== $in['status'] && !in_array($in['status'], OrderWorkflowService::manualTransitions($old), true)) {
            throw new ToolException('Narudžba je u statusu "'.$old.'" i ne može preći u "'.$in['status'].'".');
        }
        $this->guarded(fn () => app(OrderVersionService::class)->assertFresh($order, $in['version'], 'order_version_token'));

        return [
            'order' => $ctx->redactor->project(['id' => (int) $order->id, 'order_number' => (string) $order->order_number, 'status' => $old], $this->spec()),
            'changes' => ['status' => ['old' => $old, 'new' => $in['status']]],
            'no_change' => $old === $in['status'],
            'effects' => $in['status'] === 'cancelled'
                ? ['vraća zalihu', 'stornira proviziju (isplaćena se zadužuje)', 'obavještava kupca']
                : ['preuzima narudžbu na ime SuperAdministratora ako nije preuzeta'],
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $order = $this->order($args, $ctx);
        $in = $this->input($args, $order);

        $updated = $this->guarded(function () use ($order, $in, $ctx): Order {
            // Servis provjerava svježinu samo pri potvrdi; otkazivanje provjeravamo ovdje, prije izmjene.
            app(OrderVersionService::class)->assertFresh($order, $in['version'], 'order_version_token');

            return app(OrderWorkflowService::class)->changeStatus($order, $in['status'], $ctx->user, $in['reason'], $in['version']);
        });

        return [
            'data' => $ctx->redactor->project(['id' => (int) $updated->id, 'order_number' => (string) $updated->order_number, 'status' => (string) $updated->status], $this->spec()),
            'message' => 'Status narudžbe je '.((string) $order->status === $in['status'] ? 'već bio postavljen.' : 'promijenjen.'),
        ];
    }
}
