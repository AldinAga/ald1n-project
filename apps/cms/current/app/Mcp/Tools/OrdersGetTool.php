<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Order;
use App\Services\OrderVersionService;
use Illuminate\Support\Facades\DB;

final class OrdersGetTool extends Tool
{
    public function name(): string
    {
        return 'orders_get';
    }

    public function description(): string
    {
        return 'Jedna narudžba po ID-u ili broju: zaglavlje, stavke i uplate. Bez bankovnih računa i dokaza o uplati; reference i napomene vraćaju samo dužinu.';
    }

    public function permission(): string
    {
        return 'orders.manage';
    }

    public function properties(): array
    {
        return [
            'id' => ['type' => 'integer', 'minimum' => 1],
            'order_number' => ['type' => 'string', 'maxLength' => 50],
        ];
    }

    public function spec(): FieldSpec
    {
        $base = OrdersListTool::orderSpec();

        return new FieldSpec(
            safe: [...$base->safe, 'version'],
            pii: $base->pii,
            text: $base->text,
            nested: [
                'shipment' => new FieldSpec(
                    safe: ['shipment_method', 'courier_name_snapshot', 'courier_tracking_url_snapshot', 'tracking_number_snapshot', 'shipped_at', 'returned_at'],
                    pii: ['recipient_name', 'recipient_phone'],
                    text: ['note', 'return_reason'],
                ),
                'items' => new FieldSpec(safe: [
                    'id', 'product_id', 'product_sku', 'product_name', 'quantity', 'unit_price_rsd', 'line_total_rsd',
                    'brand_name_snapshot', 'commission_total_eur_snapshot',
                ]),
                'payments' => new FieldSpec(
                    safe: ['id', 'payment_number', 'entry_type', 'status', 'amount_rsd', 'payment_method', 'paid_at', 'verified_at', 'rejected_at', 'voided_at'],
                    text: ['reference', 'note', 'rejection_reason'],
                ),
            ],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $id = $this->intArg($args, 'id');
        $number = $this->stringArg($args, 'order_number', 50);
        if ($id === null && $number === null) {
            throw new ToolException('Potreban je argument "id" ili "order_number".');
        }

        $query = DB::table('orders')->select(OrdersListTool::COLUMNS)->whereNull('purged_at');
        $id !== null ? $query->where('id', $id) : $query->where('order_number', $number);
        $order = $query->first();
        if ($order === null) {
            throw new ToolException('Narudžba nije pronađena.');
        }
        $row = OrdersListTool::decorate((array) $order);
        // Isporuka je odvojena od uplate: pošiljka (ako postoji) i status narudžbe; version je ulaz za order_set_status.
        $model = Order::query()->find($row['id']);
        $row['version'] = $model === null ? null : app(OrderVersionService::class)->token($model);
        $shipment = DB::table('order_shipments')->where('order_id', $row['id'])->first();
        $row['shipment'] = $shipment === null ? null : array_intersect_key((array) $shipment, array_flip([
            'shipment_method', 'courier_name_snapshot', 'courier_tracking_url_snapshot', 'tracking_number_snapshot',
            'shipped_at', 'returned_at', 'recipient_name', 'recipient_phone', 'note', 'return_reason',
        ]));

        $row['items'] = DB::table('order_items')->where('order_id', $row['id'])->orderBy('id')->limit(200)
            ->get(['id', 'product_id', 'product_sku', 'product_name', 'quantity', 'unit_price_rsd', 'line_total_rsd', 'brand_name_snapshot', 'commission_total_eur_snapshot'])
            ->map(static fn ($r): array => (array) $r)->all();
        $row['payments'] = DB::table('order_payments')->where('order_id', $row['id'])->orderBy('id')->limit(200)
            ->get(['id', 'payment_number', 'entry_type', 'status', 'amount_rsd', 'payment_method', 'paid_at', 'verified_at', 'rejected_at', 'voided_at', 'reference', 'note', 'rejection_reason'])
            ->map(static fn ($r): array => (array) $r)->all();

        return ['data' => $ctx->redactor->project($row, $this->spec())];
    }
}
