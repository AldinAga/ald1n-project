<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Services\ProductAdminService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Izmjena cijene, valute i/ili zalihe artikla; ista pravila i isti servis kao brza izmjena u katalogu (PR #418). */
final class ProductUpdatePriceStockTool extends ProductWriteTool
{
    public function name(): string
    {
        return 'update_product_price_stock';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka. Mijenja cijenu (price_amount, price_currency RSD ili EUR) i/ili zalihu (stock_quantity) jednog artikla. '
            .'Obavezni su product_id i version (iz catalog_get: updated_at kao Unix vrijeme u sekundama) te barem jedno od price_amount i stock_quantity. '
            .'Prvi poziv bez confirm_token vraća pregled (staro i novo) bez izmjene i jednokratni confirm_token (važi 5 minuta); '
            .'drugi poziv sa istim argumentima i confirm_token izvršava. Zastarjeli version vraća grešku 409. Administrator mijenja samo svoje artikle.';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'version' => ['type' => 'integer', 'description' => 'updated_at artikla kao Unix vrijeme u sekundama (zaštita od zastarjele izmjene).'],
            'price_amount' => ['type' => 'number', 'minimum' => 0, 'description' => 'Nova cijena.'],
            'price_currency' => ['type' => 'string', 'enum' => ['RSD', 'EUR'], 'description' => 'Valuta nove cijene; bez nje ostaje postojeća.'],
            'stock_quantity' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 1000000, 'description' => 'Nova količina zalihe.'],
        ];
    }

    /** @param array<string,mixed> $args @return array{changes:array<string,mixed>,version:int} */
    private function parse(array $args, Product $product, ToolContext $ctx): array
    {
        $input = $args;
        if (isset($input['price_amount']) && is_string($input['price_amount'])) {
            $input['price_amount'] = str_replace(',', '.', $input['price_amount']);
        }
        // Ista pravila kao ProductInlineUpdateRequest.
        $validator = Validator::make($input, [
            'version' => ['required', 'integer'],
            'price_amount' => ['nullable', 'required_without:stock_quantity', 'numeric', $product->status === 'active' ? 'min:0.01' : 'min:0', 'max:9999999999.99'],
            'price_currency' => ['nullable', Rule::in(['RSD', 'EUR'])],
            'stock_quantity' => ['nullable', 'required_without:price_amount', 'integer', 'min:0', 'max:1000000'],
        ]);
        if ($validator->fails()) {
            throw new ToolException((string) $validator->errors()->first());
        }
        $data = $validator->validated();
        if (($data['price_currency'] ?? null) !== null && ($data['price_amount'] ?? null) === null) {
            throw new ToolException('price_currency se zadaje samo uz price_amount.');
        }
        $changes = array_filter([
            'price_amount' => $data['price_amount'] ?? null,
            'price_currency' => $data['price_currency'] ?? null,
            'stock_quantity' => $data['stock_quantity'] ?? null,
        ], static fn ($v): bool => $v !== null);

        // Promjena zalihe traži i stock.adjust, kao u webu.
        if (isset($changes['stock_quantity']) && (int) $changes['stock_quantity'] !== (int) $product->stock_quantity
            && !Gate::forUser($ctx->user)->allows('stock.adjust')) {
            throw new ToolException('Nemate potrebnu dozvolu (stock.adjust).');
        }

        return ['changes' => $changes, 'version' => (int) $data['version']];
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $product = $this->manageableProduct($args, $ctx);
        ['changes' => $changes, 'version' => $version] = $this->parse($args, $product, $ctx);
        if ((int) $product->updated_at?->getTimestamp() !== $version) {
            throw new ToolException('Greška 409: artikal je u međuvremenu izmijenjen. Učitajte ga ponovo (catalog_get) i pokušajte sa novim version.');
        }

        $diff = [];
        if (isset($changes['price_amount'])) {
            $diff['price_amount'] = ['old' => (string) $product->price_amount, 'new' => number_format((float) $changes['price_amount'], 2, '.', '')];
            $diff['price_currency'] = ['old' => (string) $product->price_currency, 'new' => (string) ($changes['price_currency'] ?? $product->price_currency)];
        }
        if (isset($changes['stock_quantity'])) {
            $diff['stock_quantity'] = ['old' => (int) $product->stock_quantity, 'new' => (int) $changes['stock_quantity']];
        }

        return ['product' => $this->productSummary($product), 'changes' => $diff];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $product = $this->manageableProduct($args, $ctx);
        ['changes' => $changes, 'version' => $version] = $this->parse($args, $product, $ctx);

        $updated = $this->guarded(fn (): Product => app(ProductAdminService::class)->updatePriceStock($product, $changes, $ctx->user, $version));

        return ['data' => [
            'product' => $this->productSummary($updated),
            'price_amount' => number_format((float) $updated->price_amount, 2, '.', ''),
            'price_currency' => (string) $updated->price_currency,
            'stock_quantity' => (int) $updated->stock_quantity,
            'version' => (int) $updated->updated_at?->getTimestamp(),
        ], 'message' => 'Izmjena je sačuvana.'];
    }
}
