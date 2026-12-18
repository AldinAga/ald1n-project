<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\CatalogTaxonomy;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\ProductAdminService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Izmjena osnovnih podataka artikla: mijenjaju se samo poslata polja, ostalo ostaje netaknuto.
 * Ne koristi ProductAdminService::update jer web forma pri snimanju vraća zadane vrijednosti i ponovo upisuje sve specifikacije.
 * Cijena i lager se mijenjaju alatom update_product_price_stock, status alatima set_product_status i product_archive.
 */
final class ProductUpdateTool extends ProductWriteTool
{
    private const FIELDS = ['name', 'description', 'model', 'brand', 'product_line', 'product_type', 'sku', 'ean', 'supplier_code', 'low_stock_threshold'];

    public function name(): string
    {
        return 'product_update';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Mijenja osnovne podatke postojećeg artikla: name, description, model, brand, product_line, product_type, sku, ean, supplier_code, low_stock_threshold. '
            .'product_id i version (updated_at artikla u sekundama, vidi version u catalog_get) su obavezni; mijenjaju se SAMO poslata polja, a ostala (specifikacije, slike, cijena, lager) ostaju netaknuta. '
            .'Brend, serija i tip biraju se među postojećim ili se kreiraju kao u product_create; pregled to navodi. Promjena tipa uklanja vrijednosti polja koja novi tip nema (pregled ih navodi). '
            .'Prvi poziv bez confirm_token vraća pregled sa starom i novom vrijednošću po polju i jednokratni confirm_token (5 minuta); drugi poziv sa istim argumentima i confirm_token izvršava. Zastarjeli version daje grešku 409. '
            .'Polje se ne može obrisati slanjem praznog teksta (prazno se ignoriše).';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'version' => ['type' => 'integer', 'minimum' => 0, 'description' => 'updated_at artikla kao Unix vrijeme u sekundama (version iz catalog_get).'],
            'name' => ['type' => 'string', 'maxLength' => 190, 'description' => 'Novi naziv; ručno postavljen naziv se ne regeneriše automatski.'],
            'description' => ['type' => 'string', 'maxLength' => 65000],
            'model' => ['type' => 'string', 'maxLength' => 190],
            'brand' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Naziv brenda; postojeći se bira, nepostojeći se kreira. Promjena brenda bez product_line uklanja seriju.'],
            'product_line' => ['type' => 'string', 'maxLength' => 120],
            'product_type' => ['type' => 'string', 'maxLength' => 120],
            'sku' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Velika slova, cifre i . _ / - ; mora biti jedinstven.'],
            'ean' => ['type' => 'string', 'maxLength' => 20, 'description' => '8 do 14 cifara.'],
            'supplier_code' => ['type' => 'string', 'maxLength' => 100],
            'low_stock_threshold' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 1000000],
        ];
    }

    /**
     * @param array<string,mixed> $args
     * @return array<string,mixed>
     */
    private function parse(array $args, ToolContext $ctx): array
    {
        $this->requireSuperAdmin($ctx);
        $product = $this->manageableProduct($args, $ctx);
        $version = $this->assertVersion($product, $args);
        $product->loadMissing(['brand:id,name', 'line:id,name', 'type:id,name,category_id']);

        $new = [];
        foreach (['name' => 190, 'description' => 65000, 'model' => 190, 'supplier_code' => 100] as $field => $max) {
            $new[$field] = $this->stringArg($args, $field, $max);
        }
        $new['sku'] = $this->stringArg($args, 'sku', 100);
        if ($new['sku'] !== null) {
            $new['sku'] = strtoupper($new['sku']);
            if (preg_match('#^[A-Z0-9._/-]+$#', $new['sku']) !== 1) {
                throw new ToolException('SKU smije sadržavati samo velika slova, cifre i znakove . _ / -');
            }
            $other = Product::query()->whereRaw('LOWER(sku) = ?', [strtolower($new['sku'])])->where('id', '!=', $product->id)->first(['id', 'sku', 'name']);
            if ($other !== null) {
                throw new ToolException('Artikal sa SKU "'.$other->sku.'" već postoji (id '.$other->id.', "'.$other->name.'").');
            }
        }
        $ean = $this->stringArg($args, 'ean', 20);
        if ($ean !== null) {
            $ean = preg_replace('/[\s-]+/', '', $ean) ?? $ean;
            if (preg_match('/^\d{8,14}$/', $ean) !== 1) {
                throw new ToolException('EAN mora imati 8 do 14 cifara.');
            }
        }
        $new['ean'] = $ean;
        $new['low_stock_threshold'] = $this->intArg($args, 'low_stock_threshold', null, 0, 1000000);

        $current = [
            'name' => (string) $product->name, 'description' => (string) $product->description, 'model' => $product->model_name,
            'sku' => (string) $product->sku, 'ean' => $product->ean, 'supplier_code' => $product->supplier_code,
            'low_stock_threshold' => $product->low_stock_threshold === null ? null : (int) $product->low_stock_threshold,
        ];

        $changes = [];
        $diff = [];
        $columns = ['model' => 'model_name'];
        foreach ($new as $field => $value) {
            if ($value === null || $value === $current[$field]) {
                continue;
            }
            $changes[$columns[$field] ?? $field] = $value;
            $diff[$field] = ['old' => $this->shorten($current[$field]), 'new' => $this->shorten($value)];
        }

        $typeArg = $this->stringArg($args, 'product_type', 120);
        $brandArg = $this->stringArg($args, 'brand', 120);
        $lineArg = $this->stringArg($args, 'product_line', 120);
        $plan = null;
        $notes = [];
        $removedFields = [];
        if ($typeArg !== null || $brandArg !== null || $lineArg !== null) {
            $typeName = $typeArg ?? $product->type?->name ?? throw new ToolException('Artikal nema tip; zadajte product_type.');
            $brandName = $brandArg ?? $product->brand?->name ?? throw new ToolException('Artikal nema brend; zadajte brand.');
            $lineName = $lineArg ?? ($brandArg !== null && CatalogTaxonomy::norm($brandArg) !== CatalogTaxonomy::norm((string) $product->brand?->name) ? null : $product->line?->name);
            $taxonomy = new CatalogTaxonomy();
            $plan = $taxonomy->plan($typeName, $brandName, $lineName);
            $createsTaxonomy = $plan['type']['new'] || $plan['brand']['new'] || ($plan['line']['new'] ?? false) || $plan['link_brand_type'] || $plan['link_line_type'];
            if ($createsTaxonomy && !Gate::forUser($ctx->user)->allows('catalog.manage_taxonomy')) {
                throw new ToolException('Nemate potrebnu dozvolu (catalog.manage_taxonomy) za kreiranje brenda, serije ili tipa.');
            }
            $typeChanged = $plan['type']['new'] || (int) $plan['type']['id'] !== (int) $product->product_type_id;
            $brandChanged = $plan['brand']['new'] || (int) $plan['brand']['id'] !== (int) $product->brand_id;
            $lineId = $plan['line'] === null ? null : ($plan['line']['id'] ?? null);
            $lineChanged = $plan['line']['new'] ?? false ? true : ((int) ($lineId ?? 0) !== (int) ($product->product_line_id ?? 0));
            if ($typeChanged) {
                $diff['product_type'] = ['old' => $product->type?->name, 'new' => $plan['type']['name']];
                if (!$plan['type']['new']) {
                    $newType = ProductType::query()->findOrFail((int) $plan['type']['id']);
                    if ($newType->category_id === null) {
                        throw new ToolException('Izabrani tip nema sistemsku kategoriju. Pokrenite popravku kataloga u administraciji.');
                    }
                    $removedFields = DB::table('product_spec_values as v')->join('specification_fields as f', 'f.id', '=', 'v.field_id')
                        ->where('v.product_id', $product->id)
                        ->whereNotIn('v.field_id', DB::table('product_type_fields')->where('product_type_id', $newType->id)->select('field_id'))
                        ->pluck('f.name')->all();
                } else {
                    $removedFields = DB::table('product_spec_values as v')->join('specification_fields as f', 'f.id', '=', 'v.field_id')->where('v.product_id', $product->id)->pluck('f.name')->all();
                }
                $changes['product_type_id'] = true;
                $notes[] = 'Tip se mijenja: kategorija artikla prati novi tip.';
                if ($removedFields !== []) {
                    $notes[] = 'Vrijednosti polja koja novi tip nema bit će UKLONJENE: '.implode(', ', array_slice($removedFields, 0, 30)).'.';
                }
                if ((string) $product->status === 'active') {
                    $notes[] = 'Artikal je aktivan: promjena tipa može sniziti kompletnost (provjerite catalog_get poslije izmjene).';
                }
            }
            if ($brandChanged) {
                $diff['brand'] = ['old' => $product->brand?->name, 'new' => $plan['brand']['name']];
                $changes['brand_id'] = true;
            }
            if ($lineChanged) {
                $diff['product_line'] = ['old' => $product->line?->name, 'new' => $plan['line']['name'] ?? null];
                $changes['product_line_id'] = true;
                if ($plan['line'] === null) {
                    $notes[] = 'Serija se uklanja jer se brend mijenja bez nove serije.';
                }
            }
            if ($plan['type']['new'] || $plan['brand']['new'] || ($plan['line']['new'] ?? false)) {
                $notes[] = 'Potvrda KREIRA novi zapis: '.implode('; ', array_filter(CatalogTaxonomy::describe($plan), static fn (string $t): bool => str_starts_with($t, 'nov'))).'.';
            }
        }

        if ($changes === []) {
            throw new ToolException('Nijedno poslato polje ne mijenja artikal (ili nije poslato nijedno polje za izmjenu).');
        }
        if (isset($changes['name'])) {
            $notes[] = 'Naziv se postavlja ručno (name_is_manual) i regeneriše se slug.';
        }

        return ['product' => $product, 'version' => $version, 'changes' => $changes, 'diff' => $diff, 'plan' => $plan, 'notes' => $notes,
            'type_input' => $typeArg ?? $product->type?->name, 'brand_input' => $brandArg ?? $product->brand?->name,
            'line_input' => $plan === null ? null : ($plan['line']['input'] ?? null)];
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);

        return [
            'product' => $this->productSummary($p['product']),
            'changes' => $p['diff'],
            'unchanged' => 'Specifikacije, slike, cijena, lager i status ostaju netaknuti.',
            'warnings' => $p['notes'],
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);
        $changes = $p['changes'];

        try {
            $updated = $this->guarded(fn (): Product => DB::transaction(function () use ($p, $changes, $ctx): Product {
                if ($p['plan'] !== null) {
                    $ids = (new CatalogTaxonomy())->apply((string) $p['type_input'], (string) $p['brand_input'], $p['line_input'], $ctx->user);
                    foreach (['product_type_id' => 'type_id', 'brand_id' => 'brand_id', 'product_line_id' => 'line_id'] as $column => $key) {
                        if (isset($changes[$column])) {
                            $changes[$column] = $ids[$key];
                        }
                    }
                    if (isset($changes['product_type_id'])) {
                        $category = (int) CatalogTaxonomy::type((int) $ids['type_id'])->category_id;
                        if ($category < 1) {
                            throw new ToolException('Tip nema sistemsku kategoriju; ništa nije izmijenjeno.');
                        }
                        $changes['category_id'] = $category;
                    }
                }

                return app(ProductAdminService::class)->updateDetails($p['product'], $changes, $ctx->user, $p['version']);
            }));
        } catch (UniqueConstraintViolationException) {
            throw new ToolException('Konflikt jedinstvenosti (SKU, naziv ili brend već postoje); ništa nije izmijenjeno.');
        }

        return ['data' => [
            'product' => $this->productSummary($updated),
            'changed_fields' => array_keys($p['diff']),
            'version' => (int) $updated->updated_at?->getTimestamp(),
        ], 'message' => 'Artikal je izmijenjen ('.implode(', ', array_keys($p['diff'])).').'];
    }

    private function shorten(mixed $value): mixed
    {
        return is_string($value) && mb_strlen($value) > 500 ? mb_substr($value, 0, 500).'… ('.mb_strlen($value).' znakova)' : $value;
    }
}
