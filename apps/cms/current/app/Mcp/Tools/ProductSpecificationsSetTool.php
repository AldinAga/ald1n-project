<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\SpecificationInput;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\ProductAdminService;
use Illuminate\Support\Facades\DB;

/**
 * Ciljana izmjena specifikacija: upisuju se ili brišu samo poslata polja, ostala se ne diraju.
 * Ne koristi ProductAdminService::update jer forma upisuje zadane vrijednosti za sva nepostavljena polja.
 */
final class ProductSpecificationsSetTool extends ProductWriteTool
{
    public function name(): string
    {
        return 'product_specifications_set';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Postavlja ili briše specifikacije postojećeg artikla. product_id, version (updated_at u sekundama, vidi version u catalog_get) i specifications su obavezni. '
            .'specifications je objekat naziv polja: vrijednost; null briše polje. Mijenjaju se SAMO poslata polja. Polja i dozvoljene vrijednosti vidi u catalog_get (specification_fields); '
            .'pogrešna vrijednost polja sa ponuđenim izborom vraća spisak dozvoljenih. '
            .'Diskovi: polje "Tip diska" prima tekst ("NVMe SSD 512 GB + HDD 1 TB"), objekat ili niz objekata {"type": "NVMe SSD", "capacity_gb": 512, "display_unit": "GB"} (najviše 8); '
            .'"Ukupan kapacitet diskova" se izračunava iz redova i ne zadaje se ručno. '
            .'Prvi poziv bez confirm_token vraća pregled sa starom i novom vrijednošću po polju i jednokratni confirm_token (5 minuta); drugi poziv sa istim argumentima i confirm_token izvršava. Zastarjeli version daje grešku 409.';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'version' => ['type' => 'integer', 'minimum' => 0, 'description' => 'updated_at artikla kao Unix vrijeme u sekundama (version iz catalog_get).'],
            'specifications' => ['type' => 'object', 'description' => 'Naziv polja: vrijednost (tekst, broj, true/false, za diskove niz objekata); null briše polje.'],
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
        if ($product->product_type_id === null) {
            throw new ToolException('Artikal nema tip pa nema ni polja specifikacija.');
        }
        $input = $args['specifications'] ?? null;
        if (!is_array($input) || $input === [] || array_is_list($input)) {
            throw new ToolException('Argument "specifications" je obavezan: objekat naziv polja: vrijednost (null briše polje).');
        }

        $type = ProductType::query()->with([
            'fields' => fn ($q) => $q->where('specification_fields.status', 'active')->orderBy('product_type_fields.sort_order'),
            'fields.options' => fn ($q) => $q->where('status', 'active')->orderBy('sort_order'),
        ])->findOrFail((int) $product->product_type_id);

        $rows = DB::table('product_spec_values')->where('product_id', $product->id)->get()->keyBy('field_id');
        $existing = [];
        foreach ($rows as $fieldId => $row) {
            $existing[(int) $fieldId] = $row->value_text !== null ? (string) $row->value_text : ($row->value_number !== null ? (string) (float) $row->value_number : ($row->value_boolean === null ? '' : ($row->value_boolean ? '1' : '0')));
        }
        $map = (new SpecificationInput())->map($type, $input, true, $existing);
        $clear = array_values(array_unique($map['clear']));
        $clear = array_values(array_filter($clear, static fn (int $id): bool => $rows->has($id)));

        $names = $type->fields->pluck('name', 'id');
        $changes = [];
        foreach ($map['values'] as $fieldId => $value) {
            $old = $existing[$fieldId] ?? null;
            if ($old === $value) {
                continue;
            }
            $changes[(string) $names->get($fieldId)] = ['old' => $old, 'new' => $value];
        }
        $warnings = [];
        foreach ($clear as $fieldId) {
            $changes[(string) $names->get($fieldId)] = ['old' => $existing[$fieldId] ?? null, 'new' => null];
            $field = $type->fields->firstWhere('id', $fieldId);
            if ((string) $product->status === 'active' && (bool) ($field?->pivot?->is_required ?? false)) {
                $warnings[] = 'Polje "'.$field->name.'" je obavezno za tip, a artikal je aktivan: brisanje može sniziti kompletnost.';
            }
        }
        if ($changes === []) {
            throw new ToolException('Poslate vrijednosti već postoje na artiklu; nema šta mijenjati.');
        }

        return ['product' => $product, 'version' => $version, 'map' => $map, 'clear' => $clear, 'changes' => $changes, 'warnings' => $warnings];
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);

        return [
            'product' => $this->productSummary($p['product']),
            'changes' => $p['changes'],
            'unchanged' => 'Sva ostala polja specifikacija, slike, cijena i lager ostaju netaknuti.',
            'warnings' => $p['warnings'],
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);
        /** @var Product $updated */
        $updated = $this->guarded(fn (): Product => app(ProductAdminService::class)->setSpecifications(
            $p['product'], $p['map']['values'], $p['map']['structured'], $p['clear'], $ctx->user, $p['version'],
        ));

        return ['data' => [
            'product' => $this->productSummary($updated),
            'changed_fields' => array_keys($p['changes']),
            'version' => (int) $updated->updated_at?->getTimestamp(),
        ], 'message' => 'Specifikacije su izmijenjene ('.implode(', ', array_keys($p['changes'])).').'];
    }
}
