<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use Illuminate\Support\Facades\DB;

final class InventoryListTool extends Tool
{
    public function name(): string
    {
        return 'inventory_list';
    }

    public function description(): string
    {
        return 'Stanje zaliha po artiklu (količina, prag niske zalihe). Bez nabavnih cijena.';
    }

    public function permission(): string
    {
        return 'stock.view';
    }

    public function properties(): array
    {
        return [
            'q' => ['type' => 'string', 'maxLength' => 100],
            'low_stock' => ['type' => 'boolean', 'description' => 'true: samo artikli na ili ispod praga.'],
            'out_of_stock' => ['type' => 'boolean', 'description' => 'true: samo artikli bez zalihe.'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(safe: ['id', 'sku', 'name', 'status', 'stock_quantity', 'low_stock_threshold', 'is_low', 'brand']);
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = DB::table('products as p')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->whereNull('p.deleted_at')->where('p.status', '!=', 'archived')
            ->select(['p.id', 'p.sku', 'p.name', 'p.status', 'p.stock_quantity', 'p.low_stock_threshold', 'b.name as brand'])
            ->orderBy('p.stock_quantity')->orderBy('p.id');

        if (($q = $this->stringArg($args, 'q')) !== null) {
            $like = $this->like($q);
            $query->where(static fn ($w) => $w->where('p.name', 'like', $like)->orWhere('p.sku', 'like', $like));
        }
        if (($args['low_stock'] ?? null) === true) {
            $query->whereColumn('p.stock_quantity', '<=', 'p.low_stock_threshold');
        }
        if (($args['out_of_stock'] ?? null) === true) {
            $query->where('p.stock_quantity', '<=', 0);
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static function ($r): array {
                $row = (array) $r;
                $row['is_low'] = (int) $row['stock_quantity'] <= (int) $row['low_stock_threshold'];

                return $row;
            })->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
