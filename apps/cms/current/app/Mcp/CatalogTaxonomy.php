<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Models\Brand;
use App\Models\ProductType;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BrandManagerService;
use App\Services\CatalogDictionaryManagerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Izbor ili kreiranje tipa artikla, brenda i serije za MCP alat product_create.
 *
 * Poređenje je normalizovano (velika/mala slova, dijakritici, razmaci i interpunkcija se ignorišu), pa
 * "HP", "Hp" i "H.P." su isti brend. Postojeći ali neaktivan zapis se ne koristi i ne duplira se: alat traži da ga
 * vlasnik aktivira u administraciji. Kreiranje ide kroz iste servise kao web (BrandManagerService,
 * CatalogDictionaryManagerService); ovdje nema vlastitog SQL-a za brendove ni tipove.
 */
final class CatalogTaxonomy
{
    public static function norm(string $value): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($value)));
        $key = preg_replace('/[^a-z0-9]+/', '', $ascii) ?? '';

        return $key !== '' ? $key : (preg_replace('/\s+/u', ' ', mb_strtolower(trim($value))) ?? '');
    }

    public static function clean(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
    }

    /**
     * Samo čitanje: šta će biti iskorišteno, a šta kreirano.
     *
     * @return array{type:array<string,mixed>,brand:array<string,mixed>,line:?array<string,mixed>,link_brand_type:bool,link_line_type:bool}
     */
    public function plan(string $type, string $brand, ?string $line): array
    {
        $typeRow = $this->match('product_types', null, $type, 'Tip artikla');
        $brandRow = $this->match('brands', null, $brand, 'Brend');
        $lineRow = null;
        if ($line !== null && $brandRow !== null) {
            $lineRow = $this->match('product_lines', ['brand_id' => (int) $brandRow->id], $line, 'Serija');
        }

        $linkBrandType = $brandRow !== null && $typeRow !== null
            && !DB::table('brand_product_type')->where('brand_id', $brandRow->id)->where('product_type_id', $typeRow->id)->exists();
        $linkLineType = $lineRow !== null && $typeRow !== null
            && !DB::table('product_line_product_type')->where('product_line_id', $lineRow->id)->where('product_type_id', $typeRow->id)->exists();

        return [
            'type' => ['id' => $typeRow?->id, 'name' => $typeRow->name ?? self::clean($type), 'new' => $typeRow === null, 'input' => self::clean($type)],
            'brand' => ['id' => $brandRow?->id, 'name' => $brandRow->name ?? self::clean($brand), 'new' => $brandRow === null, 'input' => self::clean($brand)],
            'line' => $line === null ? null : ['id' => $lineRow?->id, 'name' => $lineRow->name ?? self::clean($line), 'new' => $lineRow === null, 'input' => self::clean($line)],
            'link_brand_type' => $linkBrandType,
            'link_line_type' => $linkLineType,
        ];
    }

    /** Ljudski čitljiv spisak onoga što potvrda kreira ili povezuje. @return list<string> */
    public static function describe(array $plan): array
    {
        $out = [];
        $out[] = $plan['type']['new'] ? 'nova kategorija (tip artikla): '.$plan['type']['name'].' (uz automatsku sistemsku kategoriju)' : 'postojeća kategorija (tip artikla): '.$plan['type']['name'];
        $out[] = $plan['brand']['new'] ? 'novi brend: '.$plan['brand']['name'] : 'postojeći brend: '.$plan['brand']['name'];
        if ($plan['line'] !== null) {
            $out[] = $plan['line']['new'] ? 'nova serija: '.$plan['line']['name'] : 'postojeća serija: '.$plan['line']['name'];
        }
        if (!$plan['brand']['new'] && ($plan['link_brand_type'] || $plan['type']['new'])) {
            $out[] = 'brend '.$plan['brand']['name'].' će biti povezan sa tipom '.$plan['type']['name'];
        }
        if ($plan['line'] !== null && !$plan['line']['new'] && ($plan['link_line_type'] || $plan['type']['new'])) {
            $out[] = 'serija '.$plan['line']['name'].' će biti povezana sa tipom '.$plan['type']['name'];
        }

        return $out;
    }

    /**
     * Izvršava plan (poziva se unutar transakcije). Vraća ID-eve i šta je kreirano.
     *
     * @return array{type_id:int,brand_id:int,line_id:?int,created:list<string>}
     */
    public function apply(array $plan, User $actor): array
    {
        $created = [];
        $audit = app(AuditLogger::class);

        // 1. tip artikla (kreira i sistemsku kategoriju)
        if ($plan['type']['new']) {
            $typeResult = app(CatalogDictionaryManagerService::class)->create('product-types', [
                'name' => $plan['type']['name'],
                'slug' => $this->uniqueSlug('product_types', $plan['type']['name']),
                'status' => 'active',
                'sort_order' => 100,
                'default_product_status' => 'draft',
                'minimum_completeness_percent' => 0,
                'auto_name_enabled' => false,
            ], $actor, 'mcp');
            $typeId = (int) $typeResult['model']->getKey();
            $created[] = 'tip artikla: '.$plan['type']['name'];
        } else {
            $typeId = (int) $plan['type']['id'];
        }

        // 2. brend i serija
        $lineName = $plan['line']['name'] ?? null;
        $brandService = app(BrandManagerService::class);
        if ($plan['brand']['new']) {
            $brand = $brandService->create([
                'name' => $plan['brand']['name'],
                'status' => 'active',
                'sort_order' => 100,
                'product_type_ids' => [$typeId],
                'line_names_by_type' => $lineName !== null ? [$typeId => [$lineName]] : [],
            ], $actor);
            $audit->log('catalog.brand.created', 'Kreiran globalni brend '.$brand->name, $brand, after: $brandService->brandPayload((int) $brand->getKey()), metadata: ['source' => 'mcp', 'product_type_ids' => [$typeId]], user: $actor);
            $created[] = 'brend: '.$brand->name;
        } else {
            $brand = Brand::query()->findOrFail((int) $plan['brand']['id']);
            if ($plan['link_brand_type'] || $plan['type']['new'] || ($lineName !== null && ($plan['line']['new'] || $plan['link_line_type']))) {
                $typeIds = DB::table('brand_product_type')->where('brand_id', $brand->id)->pluck('product_type_id')->map(static fn ($id): int => (int) $id)->all();
                $brandService->update($brand, [
                    'name' => $brand->name,
                    'description' => $brand->description,
                    'website_url' => $brand->website_url,
                    'status' => $brand->status,
                    'sort_order' => (int) $brand->sort_order,
                    'product_type_ids' => array_values(array_unique([...$typeIds, $typeId])),
                    'line_names_by_type' => $lineName !== null ? [$typeId => [$lineName]] : [],
                ], $actor);
                $audit->log('catalog.brand.updated', 'Brend '.$brand->name.' povezan sa novim tipom/serijom', $brand, metadata: ['source' => 'mcp', 'linked_product_type_id' => $typeId], user: $actor);
            }
        }

        $lineId = null;
        if ($lineName !== null) {
            $lineRow = DB::table('product_lines')->where('brand_id', $brand->id)->get(['id', 'name'])
                ->first(static fn ($row): bool => self::norm((string) $row->name) === self::norm($lineName));
            $lineId = $lineRow !== null ? (int) $lineRow->id : null;
            if ($lineId === null) {
                throw new ToolException('Serija nije mogla biti kreirana.');
            }
            if ($plan['line']['new']) {
                $audit->log('catalog.line.created', 'Kreirana serija '.$lineName.' brenda '.$brand->name, null, after: ['id' => $lineId, 'brand_id' => (int) $brand->id, 'name' => $lineName], metadata: ['source' => 'mcp', 'product_type_id' => $typeId], user: $actor);
                $created[] = 'serija: '.$lineName;
            }
        }

        return ['type_id' => $typeId, 'brand_id' => (int) $brand->id, 'line_id' => $lineId, 'created' => $created];
    }

    /** @param array<string,int>|null $scope @return object{id:int,name:string,status:string}|null */
    private function match(string $table, ?array $scope, string $input, string $label): ?object
    {
        $key = self::norm($input);
        if ($key === '') {
            throw new ToolException($label.': naziv je prazan.');
        }
        $query = DB::table($table);
        foreach ($scope ?? [] as $column => $value) {
            $query->where($column, $value);
        }
        $matches = $query->get(['id', 'name', 'status'])->filter(static fn ($row): bool => self::norm((string) $row->name) === $key)->values();
        if ($matches->isEmpty()) {
            return null;
        }
        $active = $matches->where('status', 'active')->values();
        if ($active->count() === 1) {
            return $active->first();
        }
        if ($active->isEmpty()) {
            throw new ToolException($label.' "'.$matches->first()->name.'" postoji, ali je neaktivan. Aktivirajte ga u administraciji da ne nastane duplikat.');
        }

        throw new ToolException($label.' "'.$input.'" odgovara više zapisa ('.$active->pluck('name')->implode(', ').'). Zadajte tačan naziv.');
    }

    private function uniqueSlug(string $table, string $name): string
    {
        $base = Str::slug($name) ?: 'tip';
        $slug = $base;
        for ($i = 2; DB::table($table)->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Potrebno samo za testove i alate: tip po ID-u. */
    public static function type(int $id): ProductType
    {
        return ProductType::query()->findOrFail($id);
    }
}
