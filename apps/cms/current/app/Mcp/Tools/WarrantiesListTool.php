<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Redactor;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Models\ProductWarranty;

/** Author: Ald1n <https://ald1n.com> */
final class WarrantiesListTool extends Tool
{
    public function name(): string
    {
        return 'warranties_list';
    }

    public function description(): string
    {
        return 'Aktivirane garancije sa brojem, narudžbom, artiklom i datumima; filter za one koje ističu u narednih N dana. Razlog poništenja vraća samo dužinu.';
    }

    public function permission(): string
    {
        return 'warranties.manage';
    }

    public function properties(): array
    {
        return [
            'expiring_in_days' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 3650, 'description' => 'Samo aktivne garancije koje ističu od danas do danas + N dana.'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'id', 'warranty_number', 'status', 'order_id', 'order_number', 'product_id', 'product_sku_snapshot',
                'product_name_snapshot', 'quantity', 'starts_at', 'expires_at', 'next_maintenance_at', 'customer', 'customer_id',
            ],
            pii: [
                'customer_name_snapshot', 'customer_address_snapshot', 'customer_city_snapshot',
                'customer_postal_code_snapshot', 'customer_phone_snapshot',
            ],
            text: ['void_reason'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = ProductWarranty::query()->with('order:id,order_number');
        // Isti doseg kao admin stranica garancija.
        if (!$ctx->user->hasRole('superadmin')) {
            $query->whereHas('order', static fn ($orders) => $orders->where('supplier_user_id', $ctx->user->id));
        }
        if (($days = $this->intArg($args, 'expiring_in_days', null, 0, 3650)) !== null) {
            $query->where('status', 'active')
                ->whereDate('expires_at', '>=', today())
                ->whereDate('expires_at', '<=', today()->addDays($days))
                ->orderBy('expires_at');
        }

        $rows = $query->orderByDesc('id')->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static function (ProductWarranty $warranty): array {
                $row = $warranty->attributesToArray();
                foreach (['starts_at', 'expires_at', 'next_maintenance_at'] as $key) {
                    $row[$key] = $warranty->{$key}?->format('Y-m-d');
                }
                $row['status'] = $warranty->effectiveStatus();
                $row['order_number'] = $warranty->order?->order_number;
                $row['customer_id'] = $warranty->user_id;
                $row['customer'] = Redactor::customerLabel($warranty->user_id);

                return $row;
            })->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
