<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use Illuminate\Support\Facades\DB;

final class StockMovementsListTool extends Tool
{
    public function name(): string
    {
        return 'stock_movements_list';
    }

    public function description(): string
    {
        return 'Kretanje zaliha (ulaz, izlaz, korekcija) po artiklu ili narudžbi, od najnovijeg.';
    }

    public function permission(): string
    {
        return 'stock.view';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'order_id' => ['type' => 'integer', 'minimum' => 1],
            'movement_type' => ['type' => 'string', 'maxLength' => 50],
            'date_from' => ['type' => 'string', 'description' => 'GGGG-MM-DD'],
            'date_to' => ['type' => 'string', 'description' => 'GGGG-MM-DD'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: ['id', 'product_id', 'order_id', 'user_id', 'movement_type', 'source', 'quantity_change', 'quantity_before', 'quantity_after', 'created_at'],
            text: ['note'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = DB::table('stock_movements')
            ->select(['id', 'product_id', 'order_id', 'user_id', 'movement_type', 'source', 'quantity_change', 'quantity_before', 'quantity_after', 'note', 'created_at'])
            ->orderByDesc('id');

        if (($v = $this->intArg($args, 'product_id')) !== null) {
            $query->where('product_id', $v);
        }
        if (($v = $this->intArg($args, 'order_id')) !== null) {
            $query->where('order_id', $v);
        }
        if (($v = $this->stringArg($args, 'movement_type', 50)) !== null) {
            $query->where('movement_type', $v);
        }
        if (($v = $this->dateArg($args, 'date_from')) !== null) {
            $query->where('created_at', '>=', $v.' 00:00:00');
        }
        if (($v = $this->dateArg($args, 'date_to')) !== null) {
            $query->where('created_at', '<=', $v.' 23:59:59');
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static fn ($r): array => (array) $r)->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
