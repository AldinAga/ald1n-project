<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CatalogGetTool extends Tool
{
    public function name(): string
    {
        return 'catalog_get';
    }

    public function description(): string
    {
        return 'Jedan artikal po ID-u: osnovni podaci, opis, specifikacije i spisak slika (bez putanja fajlova). Interne napomene vraćaju samo dužinu.';
    }

    public function permission(): string
    {
        return 'catalog.view';
    }

    public function properties(): array
    {
        return ['id' => ['type' => 'integer', 'minimum' => 1]];
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'id', 'sku', 'name', 'slug', 'model_name', 'price_amount', 'price_currency', 'stock_quantity',
                'low_stock_threshold', 'status', 'ean', 'supplier_code', 'completeness_percent', 'brand',
                'product_type', 'description', 'created_at', 'updated_at',
            ],
            text: ['notes'],
            nested: [
                'images' => new FieldSpec(safe: ['id', 'sort_order', 'is_primary', 'mime_type', 'file_size']),
                'specifications' => new FieldSpec(safe: ['name', 'unit', 'value_text', 'value_number', 'value_boolean']),
            ],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $id = $this->intArg($args, 'id');
        if ($id === null) {
            throw new ToolException('Argument "id" je obavezan.');
        }

        $product = DB::table('products as p')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->leftJoin('product_types as t', 't.id', '=', 'p.product_type_id')
            ->whereNull('p.deleted_at')->where('p.id', $id)
            ->select([
                'p.id', 'p.sku', 'p.name', 'p.slug', 'p.model_name', 'p.price_amount', 'p.price_currency',
                'p.stock_quantity', 'p.low_stock_threshold', 'p.status', 'p.ean', 'p.supplier_code',
                'p.completeness_percent', 'p.description', 'p.notes', 'p.created_at', 'p.updated_at',
                'b.name as brand', 't.name as product_type',
            ])->first();
        if ($product === null) {
            throw new ToolException('Artikal nije pronađen.');
        }
        $row = (array) $product;

        $row['images'] = DB::table('product_images')->where('product_id', $id)
            ->orderBy('sort_order')->orderBy('id')->limit(50)
            ->get(['id', 'sort_order', 'is_primary', 'mime_type', 'file_size'])
            ->map(static fn ($r): array => (array) $r)->all();
        $row['specifications'] = DB::table('product_spec_values as v')
            ->join('specification_fields as f', 'f.id', '=', 'v.field_id')
            ->where('v.product_id', $id)->orderBy('f.sort_order')->orderBy('f.id')->limit(200)
            ->get(['f.name', 'f.unit', 'v.value_text', 'v.value_number', 'v.value_boolean'])
            ->map(static fn ($r): array => (array) $r)->all();

        if (!Gate::forUser($ctx->user)->allows('catalog.view_prices')) {
            unset($row['price_amount'], $row['price_currency']);
        }

        return ['data' => $ctx->redactor->project($row, $this->spec())];
    }
}
