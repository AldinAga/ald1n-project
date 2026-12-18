<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CatalogSearchTool extends Tool
{
    public function name(): string
    {
        return 'catalog_search';
    }

    public function description(): string
    {
        return 'Pretraga artikala po nazivu, šifri (SKU), modelu ili EAN-u, sa filterima statusa, brenda i zalihe.';
    }

    public function permission(): string
    {
        return 'catalog.view';
    }

    public function properties(): array
    {
        return [
            'q' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Tekst za naziv, SKU, model ili EAN.'],
            'status' => ['type' => 'string', 'enum' => ['draft', 'active', 'inactive', 'archived']],
            'brand_id' => ['type' => 'integer', 'minimum' => 1],
            'in_stock' => ['type' => 'boolean', 'description' => 'true: samo artikli sa zalihom veće od nule.'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return self::listSpec();
    }

    public static function listSpec(): FieldSpec
    {
        return new FieldSpec(safe: [
            'id', 'sku', 'name', 'slug', 'model_name', 'price_amount', 'price_currency', 'stock_quantity',
            'low_stock_threshold', 'status', 'ean', 'supplier_code', 'completeness_percent', 'brand', 'product_type', 'updated_at',
        ]);
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = DB::table('products as p')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->leftJoin('product_types as t', 't.id', '=', 'p.product_type_id')
            ->select([
                'p.id', 'p.sku', 'p.name', 'p.slug', 'p.model_name', 'p.price_amount', 'p.price_currency',
                'p.stock_quantity', 'p.low_stock_threshold', 'p.status', 'p.ean', 'p.supplier_code',
                'p.completeness_percent', 'b.name as brand', 't.name as product_type', 'p.updated_at',
            ])
            ->orderByDesc('p.id');

        if (($q = $this->stringArg($args, 'q')) !== null) {
            $like = $this->like($q);
            $query->where(static function ($w) use ($like): void {
                $w->where('p.name', 'like', $like)->orWhere('p.sku', 'like', $like)
                    ->orWhere('p.model_name', 'like', $like)->orWhere('p.ean', 'like', $like);
            });
        }
        $status = $this->enumArg($args, 'status', ['draft', 'active', 'inactive', 'archived']);
        if ($status !== null) {
            $query->where('p.status', $status);
        }
        if ($status !== 'archived') {
            $query->whereNull('p.deleted_at');
        }
        if (($brand = $this->intArg($args, 'brand_id')) !== null) {
            $query->where('p.brand_id', $brand);
        }
        if (($args['in_stock'] ?? null) === true) {
            $query->where('p.stock_quantity', '>', 0);
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static fn ($r): array => (array) $r)->all();

        // Cijene samo uz dozvolu koju koristi i web.
        if (!Gate::forUser($ctx->user)->allows('catalog.view_prices')) {
            $rows = array_map(static function (array $r): array {
                unset($r['price_amount'], $r['price_currency']);

                return $r;
            }, $rows);
        }

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
