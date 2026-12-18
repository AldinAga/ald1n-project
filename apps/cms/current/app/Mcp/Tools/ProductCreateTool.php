<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\CatalogTaxonomy;
use App\Mcp\ImageIntake;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\SpecificationField;
use App\Models\SpecificationOption;
use App\Services\ProductAdminService;
use App\Services\ProductAnnouncementService;
use App\Services\ProductTemplateService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Kreiranje novog artikla (sa brendom, serijom, tipom, specifikacijama i slikama) kroz ProductAdminService,
 * isti servis koji koristi web forma. Dvostepena potvrda: pregled kaže šta će biti kreirano, potvrda sve izvršava
 * u jednoj transakciji. Samo SuperAdministrator.
 *
 * Status: artikal je odmah aktivan samo kad ima lager veći od nule, bar jednu sliku, cijenu veću od nule i ispunjava
 * pravila tipa (obavezne specifikacije, minimalna kompletnost). Inače nastaje kao nacrt (nije javno vidljiv) i pregled
 * navodi razloge; pravila kataloga i feeda se ne mijenjaju.
 */
final class ProductCreateTool extends ProductWriteTool
{
    public function name(): string
    {
        return 'product_create';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Kreira novi artikal. PRVO pozovite catalog_search (po nazivu, modelu i SKU) da nema duplikata. '
            .'Obavezni su name, brand, product_type, price_amount, price_currency (RSD ili EUR) i description. Opciono: sku (inače ga generiše CMS; identičan postojeći SKU se odbija), '
            .'product_line (serija), model, stock_quantity (cijeli broj, default 0), specifications (objekat naziv polja: vrijednost, samo polja koja tip već ima; '
            .'stanje novo/korišteno zadajte kao "Stanje" ako tip ima to polje, inače ga upišite u opis) i images (do 10 slika, svaka objekat sa tačno jednim od base64 ili url, plus opcioni alt; prva je glavna). '
            .'Slike: samo JPEG, PNG i WebP do 5 MB, url mora biti javni https; zbir base64 slika u jednom pozivu je ograničen (vidi grešku), ostale dodajte kroz product_images_add. '
            .'Brend, serija i tip biraju se među postojećim (bez razlike velikih/malih slova i dijakritika); ako ne postoje, KREIRAJU se, a pregled to jasno navodi ("novi brend", "nova serija", "nova kategorija"). '
            .'Prvi poziv bez confirm_token vraća pregled bez izmjene i jednokratni confirm_token (važi 5 minuta); drugi poziv sa istim argumentima i confirm_token izvršava sve odjednom. '
            .'Artikal postaje aktivan samo ako ima lager i bar jednu sliku (i ispunjava pravila tipa); inače nastaje kao nacrt, a razlog piše u pregledu. Ako odgovor izostane, provjerite catalog_search prije ponavljanja.';
    }

    public function properties(): array
    {
        return [
            'sku' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Opciono; velika slova, cifre i . _ / - . Bez njega CMS generiše šifru.'],
            'name' => ['type' => 'string', 'maxLength' => 190],
            'brand' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Naziv brenda; postojeći se bira, nepostojeći se kreira.'],
            'product_line' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Serija brenda (opciono); nepostojeća se kreira.'],
            'model' => ['type' => 'string', 'maxLength' => 190],
            'product_type' => ['type' => 'string', 'maxLength' => 120, 'description' => 'Tip artikla / kategorija; nepostojeći se kreira.'],
            'price_amount' => ['type' => 'number', 'minimum' => 0],
            'price_currency' => ['type' => 'string', 'enum' => ['RSD', 'EUR']],
            'stock_quantity' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 1000000],
            'description' => ['type' => 'string', 'maxLength' => 65000],
            'specifications' => ['type' => 'object', 'description' => 'Naziv polja specifikacije: vrijednost (tekst, broj ili true/false). Polja koja tip nema se odbijaju.', 'additionalProperties' => ['type' => ['string', 'number', 'boolean']]],
            'images' => [
                'type' => 'array', 'maxItems' => ImageIntake::MAX_PER_PRODUCT,
                'items' => ['type' => 'object', 'properties' => [
                    'base64' => ['type' => 'string', 'description' => 'Sadržaj slike u base64 (JPEG, PNG ili WebP, do 5 MB).'],
                    'url' => ['type' => 'string', 'description' => 'Javni https URL slike.'],
                    'alt' => ['type' => 'string', 'maxLength' => 200, 'description' => 'Opis slike; koristi se za ime fajla (CMS nema posebno polje alt).'],
                ], 'additionalProperties' => false],
            ],
        ];
    }

    /**
     * @param array<string,mixed> $args
     * @return array<string,mixed>
     */
    private function parse(array $args, ToolContext $ctx, bool $fetch, ImageIntake $intake): array
    {
        $this->requireSuperAdmin($ctx);

        $name = $this->stringArg($args, 'name', 190) ?? throw new ToolException('Argument "name" je obavezan.');
        $brand = $this->stringArg($args, 'brand', 120) ?? throw new ToolException('Argument "brand" je obavezan.');
        $typeName = $this->stringArg($args, 'product_type', 120) ?? throw new ToolException('Argument "product_type" je obavezan.');
        $line = $this->stringArg($args, 'product_line', 120);
        $model = $this->stringArg($args, 'model', 190);
        $description = $this->stringArg($args, 'description', 65000) ?? throw new ToolException('Argument "description" je obavezan.');

        $input = $args;
        if (isset($input['price_amount']) && is_string($input['price_amount'])) {
            $input['price_amount'] = str_replace(',', '.', $input['price_amount']);
        }
        $validator = Validator::make($input, [
            'price_amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'price_currency' => ['required', Rule::in(['RSD', 'EUR'])],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);
        if ($validator->fails()) {
            throw new ToolException((string) $validator->errors()->first());
        }
        $price = round((float) $validator->validated()['price_amount'], 2);
        $currency = (string) $validator->validated()['price_currency'];
        $stock = (int) ($validator->validated()['stock_quantity'] ?? 0);

        // SKU: samo identičan (bez razlike velikih/malih slova) je duplikat; sličan naziv nije.
        $sku = $this->stringArg($args, 'sku', 100);
        if ($sku !== null) {
            $sku = strtoupper($sku);
            if (preg_match('#^[A-Z0-9._/-]+$#', $sku) !== 1) {
                throw new ToolException('SKU smije sadržavati samo velika slova, cifre i znakove . _ / -');
            }
            $existing = Product::query()->whereRaw('LOWER(sku) = ?', [strtolower($sku)])->first(['id', 'sku', 'name', 'status']);
            if ($existing !== null) {
                throw new ToolException('Artikal sa SKU "'.$existing->sku.'" već postoji (id '.$existing->id.', "'.$existing->name.'", status '.$existing->status.'). Novi artikal nije kreiran.');
            }
        }

        $taxonomy = new CatalogTaxonomy();
        $plan = $taxonomy->plan($typeName, $brand, $line);
        $createsTaxonomy = $plan['type']['new'] || $plan['brand']['new'] || ($plan['line']['new'] ?? false) || $plan['link_brand_type'] || $plan['link_line_type'];
        if ($createsTaxonomy && !Gate::forUser($ctx->user)->allows('catalog.manage_taxonomy')) {
            throw new ToolException('Nemate potrebnu dozvolu (catalog.manage_taxonomy) za kreiranje brenda, serije ili tipa.');
        }

        $type = null;
        $categoryId = null;
        if (!$plan['type']['new']) {
            $type = ProductType::query()->with([
                'fields' => fn ($q) => $q->where('specification_fields.status', 'active')->orderBy('product_type_fields.sort_order'),
                'fields.options' => fn ($q) => $q->where('status', 'active'),
            ])->findOrFail((int) $plan['type']['id']);
            if ($type->category_id === null) {
                throw new ToolException('Izabrani tip nema sistemsku kategoriju. Pokrenite popravku kataloga u administraciji.');
            }
            $categoryId = (int) $type->category_id;
        }

        $specs = $this->mapSpecifications($type, $args['specifications'] ?? []);
        $images = $intake->load($args['images'] ?? [], $fetch);

        // Aktivan samo kad je artikal zaista spreman; inače nacrt.
        $reasons = [];
        if ($stock < 1) {
            $reasons[] = 'nema lagera';
        }
        if ($images === []) {
            $reasons[] = 'nema slike';
        }
        if ($price < 0.01) {
            $reasons[] = 'cijena zaokružena na dvije decimale nije veća od nule';
        }
        $completeness = null;
        if ($type !== null) {
            $templates = app(ProductTemplateService::class);
            $withDefaults = $specs['values'];
            foreach ($templates->defaults($type)['specs'] as $fieldId => $value) {
                if (!isset($withDefaults[$fieldId]) || $withDefaults[$fieldId] === '') {
                    $withDefaults[$fieldId] = $value;
                }
            }
            foreach ($type->fields as $field) {
                if ((bool) ($field->pivot?->is_required ?? false) && !$field->isDerivedStorageTotalField() && trim((string) ($withDefaults[$field->id] ?? '')) === '') {
                    $reasons[] = 'nedostaje obavezna specifikacija "'.$field->name.'"';
                }
            }
            $completeness = $templates->completeness($type, [
                'brand_id' => $plan['brand']['id'] ?? 1, 'product_line_id' => $plan['line'] !== null ? ($plan['line']['id'] ?? 1) : null,
                'model_name' => $model, 'category_ids' => [$categoryId], 'description' => $description, 'price_amount' => $price,
            ], $withDefaults);
            $minimum = max(0, min(100, (int) ($type->minimum_completeness_percent ?? 0)));
            if ($completeness['percent'] < $minimum) {
                $reasons[] = 'kompletnost '.$completeness['percent'].'% je ispod minimuma tipa ('.$minimum.'%)';
            }
        }

        return [
            'name' => $name, 'sku' => $sku, 'model' => $model, 'description' => $description,
            'price' => $price, 'currency' => $currency, 'stock' => $stock,
            'plan' => $plan, 'type' => $type, 'category_id' => $categoryId,
            'specs' => $specs, 'images' => $images,
            'status' => $reasons === [] ? 'active' : 'draft', 'reasons' => $reasons,
            'completeness' => $completeness['percent'] ?? null,
        ];
    }

    /**
     * Preslikava nazive polja na polja tipa (normalizovano poređenje) i provjerava vrijednosti kao web forma.
     *
     * @return array{values:array<int,string>,shown:array<string,string>}
     */
    private function mapSpecifications(?ProductType $type, mixed $input): array
    {
        if ($input === null || $input === [] || $input === '') {
            return ['values' => [], 'shown' => []];
        }
        if (!is_array($input) || array_is_list($input)) {
            throw new ToolException('Argument "specifications" mora biti objekat naziv polja: vrijednost.');
        }
        if ($type === null) {
            throw new ToolException('Novi tip artikla nema polja specifikacija: izostavite specifications ili ih upišite u opis.');
        }

        $byKey = [];
        foreach ($type->fields as $field) {
            $byKey[CatalogTaxonomy::norm((string) $field->name)] = $field;
            $byKey[CatalogTaxonomy::norm((string) $field->slug)] ??= $field;
        }
        $values = [];
        $shown = [];
        foreach ($input as $key => $raw) {
            $field = $byKey[CatalogTaxonomy::norm((string) $key)] ?? null;
            if ($field === null) {
                $available = $type->fields->pluck('name')->take(40)->implode(', ');
                throw new ToolException('Specifikacija "'.mb_substr((string) $key, 0, 80).'" ne postoji za tip "'.$type->name.'". Dostupna polja: '.($available !== '' ? $available : 'nema').'.');
            }
            if (!is_scalar($raw)) {
                throw new ToolException('Specifikacija "'.$field->name.'" mora biti tekst, broj ili true/false.');
            }
            if ($field->isRepeatableStorageField() || $field->isDerivedStorageTotalField() || $field->isStorageComponentsField()) {
                throw new ToolException('Polje "'.$field->name.'" (diskovi) nije podržano kroz MCP; upišite ga u opis ili u administraciji.');
            }
            $values[(int) $field->id] = $this->fieldValue($field, $raw);
            $shown[(string) $field->name] = $values[(int) $field->id];
        }

        // Zavisna polja (npr. porodica pa model procesora): ista pravila kao ProductRequest.
        foreach ($type->fields as $field) {
            $value = $values[(int) $field->id] ?? null;
            if ($value === null || $field->data_type !== 'select' || $field->parent_field_id === null || $field->options->isEmpty()) {
                continue;
            }
            $parentValue = $values[(int) $field->parent_field_id] ?? null;
            $parentOption = $parentValue === null ? null : SpecificationOption::query()->where('field_id', $field->parent_field_id)->where('status', 'active')->where('value', $parentValue)->value('id');
            $childOption = $field->options->first(static fn (SpecificationOption $o): bool => (string) $o->value === $value)?->id;
            if ($parentOption === null || $childOption === null || !DB::table('specification_option_dependencies')->where('parent_option_id', $parentOption)->where('child_option_id', $childOption)->exists()) {
                throw new ToolException('Specifikacija "'.$field->name.'": vrijednost nije povezana sa izborom roditeljskog polja (zadajte i njega).');
            }
        }

        return ['values' => $values, 'shown' => $shown];
    }

    private function fieldValue(SpecificationField $field, bool|int|float|string $raw): string
    {
        $text = is_bool($raw) ? ($raw ? '1' : '0') : trim((string) $raw);
        if ($text === '') {
            throw new ToolException('Specifikacija "'.$field->name.'" je prazna.');
        }
        switch ((string) $field->data_type) {
            case 'integer':
            case 'decimal':
                $number = str_replace(',', '.', $text);
                if (!is_numeric($number) || ($field->requiresWholeGigabytes() && preg_match('/^\d+$/', $number) !== 1) || ((string) $field->data_type === 'integer' && preg_match('/^-?\d+$/', $number) !== 1)) {
                    throw new ToolException('Specifikacija "'.$field->name.'" mora biti '.((string) $field->data_type === 'integer' || $field->requiresWholeGigabytes() ? 'cijeli broj.' : 'broj.'));
                }
                if (($field->min_value !== null && (float) $number < (float) $field->min_value) || ($field->max_value !== null && (float) $number > (float) $field->max_value)) {
                    throw new ToolException('Specifikacija "'.$field->name.'" je izvan dozvoljenog raspona.');
                }

                return $number;
            case 'boolean':
                $yes = ['1', 'true', 'da', 'yes'];
                $no = ['0', 'false', 'ne', 'no'];
                if (in_array(mb_strtolower($text), $yes, true)) {
                    return '1';
                }
                if (in_array(mb_strtolower($text), $no, true)) {
                    return '0';
                }
                throw new ToolException('Specifikacija "'.$field->name.'" mora biti true ili false.');
            case 'select':
                if ($field->options->isEmpty()) {
                    return mb_substr($text, 0, 1000);
                }
                $key = CatalogTaxonomy::norm($text);
                $option = $field->options->first(static fn (SpecificationOption $o): bool => (string) $o->value === $text)
                    ?? $field->options->first(static fn (SpecificationOption $o): bool => CatalogTaxonomy::norm((string) $o->value) === $key || CatalogTaxonomy::norm((string) $o->label) === $key);
                if ($option === null) {
                    throw new ToolException('Specifikacija "'.$field->name.'": vrijednost nije među ponuđenim ('.$field->options->pluck('value')->take(25)->implode(', ').').');
                }

                return (string) $option->value;
            default:
                return mb_substr($text, 0, 1000);
        }
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $intake = new ImageIntake();
        try {
            $p = $this->parse($args, $ctx, false, $intake);
            $images = array_map(static fn (array $i): array => array_filter([
                'source' => $i['source'], 'mime' => $i['mime'], 'bytes' => $i['bytes'], 'width' => $i['width'], 'height' => $i['height'],
                'host' => $i['host'], 'napomena' => $i['source'] === 'url' ? 'preuzima se tek pri potvrdi' : null,
            ], static fn ($v): bool => $v !== null), $p['images']);
        } finally {
            $intake->cleanup();
        }

        $warnings = [];
        if ($p['status'] === 'active') {
            $warnings[] = 'Artikal će odmah biti AKTIVAN i javno vidljiv; može pokrenuti obavještenja korisnicima (push i, ako je uključeno, e-mail).';
        } else {
            $warnings[] = 'Artikal će nastati kao NACRT (nije javno vidljiv): '.implode('; ', $p['reasons']).'. Kad ga dopunite, aktivirajte ga alatom set_product_status.';
        }
        if (array_filter($p['images'], static fn (array $i): bool => $i['source'] === 'url') !== []) {
            $warnings[] = 'Slike sa URL-a se preuzimaju pri potvrdi; ako preuzimanje ne uspije, ništa se ne kreira.';
        }

        return [
            'will_create' => [...CatalogTaxonomy::describe($p['plan']), 'artikal: '.$p['name']],
            'product' => [
                'sku' => $p['sku'] ?? '(generiše CMS)', 'name' => $p['name'], 'model' => $p['model'],
                'price_amount' => number_format($p['price'], 2, '.', ''), 'price_currency' => $p['currency'], 'stock_quantity' => $p['stock'],
                'status' => $p['status'], 'completeness_percent' => $p['completeness'],
            ],
            'specifications' => $p['specs']['shown'],
            'images' => $images,
            'warnings' => $warnings,
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $intake = new ImageIntake();
        $createdId = null;
        try {
            $p = $this->parse($args, $ctx, true, $intake);
            $files = array_map(static fn (array $i) => $i['file'], $p['images']);

            try {
                $product = $this->guarded(fn (): Product => $this->locked(fn (): Product => DB::transaction(function () use ($p, $args, $files, $ctx, &$createdId): Product {
                    $ids = (new CatalogTaxonomy())->apply((string) $this->stringArg($args, 'product_type', 120), (string) $this->stringArg($args, 'brand', 120), $this->stringArg($args, 'product_line', 120), $ctx->user);
                    $type = $p['type'] ?? CatalogTaxonomy::type($ids['type_id']);
                    $categoryId = $p['category_id'] ?? (int) $type->category_id;
                    if ($categoryId < 1) {
                        throw new ToolException('Tip nema sistemsku kategoriju; ništa nije kreirano.');
                    }

                    $product = app(ProductAdminService::class)->create([
                        'product_type_id' => $ids['type_id'], 'brand_id' => $ids['brand_id'], 'product_line_id' => $ids['line_id'],
                        'model_name' => $p['model'], 'manual_sku' => $p['sku'], 'name' => $p['name'], 'description' => $p['description'],
                        'price_amount' => $p['price'], 'price_currency' => $p['currency'], 'stock_quantity' => $p['stock'], 'low_stock_threshold' => 1,
                        'status' => $p['status'], 'category_ids' => [$categoryId], 'specs' => $p['specs']['values'], 'images' => $files,
                    ], $ctx->user);
                    $createdId = (int) $product->id;
                    if ($product->images()->count() !== count($files)) {
                        throw new ToolException('Sve slike nisu sačuvane; ništa nije kreirano.');
                    }

                    return $product;
                })));
            } catch (UniqueConstraintViolationException $e) {
                $this->discardFiles($createdId);
                throw new ToolException($this->duplicateMessage($e));
            } catch (\Throwable $e) {
                $this->discardFiles($createdId);
                throw $e;
            }
        } finally {
            $intake->cleanup();
        }

        $announcements = 0;
        $note = null;
        if ((string) $product->status === 'active') {
            try {
                $announcements = app(ProductAnnouncementService::class)->queueForNewlyPublished($product, $ctx->user);
            } catch (\Throwable $e) {
                report($e);
                $note = 'Artikal je kreiran, ali priprema obavještenja nije uspjela.';
            }
        }

        return ['data' => [
            'product' => $this->productSummary($product),
            'created' => $p['plan'] !== null ? $this->createdSummary($p['plan']) : [],
            'image_count' => count($files),
            'status_reasons' => $p['reasons'],
            'announcement_count' => $announcements,
        ], 'message' => 'Artikal je kreiran'.((string) $product->status === 'draft' ? ' kao nacrt ('.implode('; ', $p['reasons']).').' : ' i aktivan.').($note !== null ? ' '.$note : '')];
    }

    /** @param array<string,mixed> $plan @return list<string> */
    private function createdSummary(array $plan): array
    {
        $out = [];
        foreach (['type' => 'tip artikla', 'brand' => 'brend', 'line' => 'serija'] as $key => $label) {
            if (($plan[$key]['new'] ?? false) === true) {
                $out[] = $label.': '.$plan[$key]['name'];
            }
        }

        return $out;
    }

    /** Jedan upis taksonomije i artikla istovremeno: bez ovoga dva poziva mogu napraviti isti brend, tip ili seriju. */
    private function locked(\Closure $action): mixed
    {
        // GET_LOCK je zaključavanje na nivou baze (ne zavisi od cache drajvera); na drugim bazama (npr. SQLite u razvoju) nema zaključavanja.
        if (!in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return $action();
        }
        $name = 'mcp_catalog_create';
        if ((int) (DB::selectOne('SELECT GET_LOCK(?, 15) AS l', [$name])->l ?? 0) !== 1) {
            throw new ToolException('Server trenutno kreira drugi artikal; pokušajte ponovo za nekoliko sekundi.');
        }
        try {
            return $action();
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS l', [$name]);
        }
    }

    /** Poruka prema tabeli i ključu koji je pao (ne uvijek SKU). */
    private function duplicateMessage(UniqueConstraintViolationException $e): string
    {
        $m = mb_strtolower($e->getMessage());
        $map = [
            'products' => str_contains($m, 'sku') ? 'Artikal sa istom šifrom (SKU) već postoji' : 'Artikal sa istim nazivom/slugom već postoji, pokušajte ponovo',
            'brands' => 'Brend sa istim nazivom ili slugom već postoji (kreiran paralelno), pokušajte ponovo',
            'product_types' => 'Tip artikla sa istim nazivom ili slugom već postoji (kreiran paralelno), pokušajte ponovo',
            'product_lines' => 'Serija sa istim nazivom ili slugom već postoji (kreirana paralelno), pokušajte ponovo',
            'categories' => 'Kategorija sa istim nazivom ili slugom već postoji (kreirana paralelno), pokušajte ponovo',
        ];
        // MariaDB/MySQL: ... for key 'tabela.indeks'; SQLite: UNIQUE constraint failed: tabela.kolona.
        preg_match("/for key '([^']+)'|failed: ([a-z_.]+)/", $m, $found);
        $key = $found[1] ?? $found[2] ?? $m;
        foreach ($map as $table => $text) {
            if (str_contains($key, $table)) {
                return $text.'; ništa nije kreirano.';
            }
        }

        return 'Konflikt jedinstvenosti pri upisu (duplikat); ništa nije kreirano, pokušajte ponovo.';
    }

    /** Slike se upisuju prije kraja transakcije; ako se ona vrati, fajlovi artikla (i izvedene verzije) se brišu. */
    private function discardFiles(?int $productId): void
    {
        if ($productId !== null) {
            Storage::disk('public')->deleteDirectory('products/'.$productId);
            Storage::disk('public')->deleteDirectory('products/_optimized/'.$productId);
        }
    }
}
