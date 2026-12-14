<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\CatalogAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Brza izmena cene i lagera iz kataloga; ista pravila i ista prava kao forma artikla. */
final class ProductInlineUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $product = $this->route('product');
        if ($user === null || !$product instanceof Product || !$user->can('catalog.manage_products')) return false;
        if (!app(CatalogAccessService::class)->canManage($product, $user)) return false;
        if ($this->filled('stock_quantity') && (int) $this->input('stock_quantity') !== (int) $product->stock_quantity) {
            return $user->can('stock.adjust');
        }

        return true;
    }

    public function rules(): array
    {
        $active = (string) $this->route('product')?->status === 'active';

        return [
            'price_amount' => ['nullable', 'required_without:stock_quantity', 'numeric', $active ? 'min:0.01' : 'min:0', 'max:9999999999.99'],
            'price_currency' => ['nullable', Rule::in(['RSD', 'EUR'])],
            'stock_quantity' => ['nullable', 'required_without:price_amount', 'integer', 'min:0', 'max:1000000'],
            'version' => ['required', 'integer'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('price_amount')) {
            $this->merge(['price_amount' => str_replace(',', '.', (string) $this->input('price_amount'))]);
        }
    }
}
