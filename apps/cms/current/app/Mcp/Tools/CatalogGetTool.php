<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\ProductType;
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
                'product_type', 'description', 'created_at', 'updated_at', 'version',
            ],
            text: ['notes'],
            nested: [
                'images' => new FieldSpec(safe: ['id', 'sort_order', 'is_primary', 'mime_type', 'file_size']),
                'specifications' => new FieldSpec(safe: ['name', 'unit', 'value_text', 'value_number', 'value_boolean']),
                'specification_fields' => new FieldSpec(safe: ['name', 'data_type', 'unit', 'required', 'allowed_values', 'value', 'calculated', 'depends_on'], nested: ['disks' => new FieldSpec(safe: ['type', 'capacity_gb', 'display_unit'])]),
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
            ->where(static fn ($w) => $w->whereNull('p.deleted_at')->orWhere('p.status', 'archived'))->where('p.id', $id)
            ->select([
                'p.id', 'p.sku', 'p.name', 'p.slug', 'p.model_name', 'p.price_amount', 'p.price_currency',
                'p.stock_quantity', 'p.low_stock_threshold', 'p.status', 'p.ean', 'p.supplier_code',
                'p.product_type_id', 'p.completeness_percent', 'p.description', 'p.notes', 'p.created_at', 'p.updated_at',
                'b.name as brand', 't.name as product_type',
            ])->first();
        if ($product === null) {
            throw new ToolException('Artikal nije pronađen.');
        }
        $row = (array) $product;

        $typeId = (int) ($row['product_type_id'] ?? 0);
        unset($row['product_type_id']);
        $row['version'] = (int) strtotime((string) $row['updated_at']);
        $row['images'] = DB::table('product_images')->where('product_id', $id)
            ->orderBy('sort_order')->orderBy('id')->limit(50)
            ->get(['id', 'sort_order', 'is_primary', 'mime_type', 'file_size'])
            ->map(static fn ($r): array => (array) $r)->all();
        $row['specifications'] = DB::table('product_spec_values as v')
            ->join('specification_fields as f', 'f.id', '=', 'v.field_id')
            ->where('v.product_id', $id)->orderBy('f.sort_order')->orderBy('f.id')->limit(200)
            ->get(['f.name', 'f.unit', 'v.value_text', 'v.value_number', 'v.value_boolean'])
            ->map(static fn ($r): array => (array) $r)->all();

        $row['specification_fields'] = $this->specificationFields($id, $typeId);

        if (!Gate::forUser($ctx->user)->allows('catalog.view_prices')) {
            unset($row['price_amount'], $row['price_currency']);
        }

        return ['data' => $ctx->redactor->project($row, $this->spec())];
    }

    /** Sva aktivna polja tipa artikla (popunjena i prazna) sa dozvoljenim vrijednostima, da se zna šta product_specifications_set prima. @return list<array<string,mixed>> */
    private function specificationFields(int $productId, int $typeId): array
    {
        if ($typeId < 1) {
            return [];
        }
        $type = ProductType::query()->with([
            'fields' => fn ($q) => $q->where('specification_fields.status', 'active')->orderBy('product_type_fields.sort_order'),
            'fields.options' => fn ($q) => $q->where('status', 'active')->orderBy('sort_order'),
        ])->find($typeId);
        if ($type === null) {
            return [];
        }
        $values = DB::table('product_spec_values')->where('product_id', $productId)->get()->keyBy('field_id');
        $names = $type->fields->pluck('name', 'id');

        return $type->fields->take(200)->map(static function ($field) use ($values, $names): array {
            $v = $values->get($field->id);
            $value = $v === null ? null : ($v->value_text ?? $v->value_number ?? ($v->value_boolean === null ? null : (bool) $v->value_boolean));
            $row = [
                'name' => (string) $field->name,
                'data_type' => (string) $field->data_type,
                'unit' => $field->unit,
                'required' => (bool) ($field->pivot?->is_required ?? false),
                'value' => $value,
                'calculated' => $field->isDerivedStorageTotalField(),
            ];
            if ($field->options->isNotEmpty()) {
                $row['allowed_values'] = $field->options->pluck('value')->take(100)->implode(' | ');
            }
            if ($field->parent_field_id !== null) {
                $row['depends_on'] = $names->get((int) $field->parent_field_id);
            }
            if ($field->isRepeatableStorageField() && $v?->value_json !== null) {
                $row['disks'] = json_decode((string) $v->value_json, true) ?: [];
            }

            return $row;
        })->values()->all();
    }
}
