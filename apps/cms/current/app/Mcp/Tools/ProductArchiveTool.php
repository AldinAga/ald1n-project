<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Services\ProductAdminService;
use App\Services\ProductDeletionService;
use Illuminate\Support\Facades\DB;

/**
 * Arhiviranje artikla (status archived, sklanja se iz kataloga i feeda, podaci i istorija ostaju) i trajno brisanje artikla bez poslovne istorije.
 * Oba kroz iste servise kao web (ProductAdminService::archive, ProductDeletionService::purge).
 */
final class ProductArchiveTool extends ProductWriteTool
{
    public function name(): string
    {
        return 'product_archive';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Arhivira artikal (status archived; nije javno vidljiv, istorija i podaci ostaju; nađe se u catalog_search sa status=archived). '
            .'product_id i version (updated_at u sekundama, vidi version u catalog_get) su obavezni. '
            .'Trajno brisanje: permanent=true UZ confirm koji je tačno jednak SKU artikla (confirm morate poslati u OBA poziva); radi samo kad artikal nema narudžbi, ulaza robe, popisa ni kretanja lagera osim početnog; '
            .'briše artikal, sve njegove slike (i fajlove) i vrijednosti specifikacija NEPOVRATNO, a pregled to navodi. Ako postoji istorija, koristite arhiviranje. '
            .'Prvi poziv bez confirm_token vraća pregled bez izmjene i jednokratni confirm_token (5 minuta); drugi poziv sa istim argumentima i confirm_token izvršava.';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'version' => ['type' => 'integer', 'minimum' => 0, 'description' => 'updated_at artikla kao Unix vrijeme u sekundama (version iz catalog_get).'],
            'permanent' => ['type' => 'boolean', 'description' => 'true: trajno brisanje umjesto arhiviranja (traži confirm).'],
            'confirm' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Samo uz permanent=true: tačan SKU artikla.'],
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
        $permanent = $this->boolArg($args, 'permanent');
        $confirm = $this->stringArg($args, 'confirm', 100);

        if (!$permanent) {
            if ($confirm !== null) {
                throw new ToolException('Argument "confirm" se koristi samo uz permanent=true.');
            }
            if ((string) $product->status === 'archived') {
                throw new ToolException('Artikal je već arhiviran.');
            }

            return ['product' => $product, 'version' => $version, 'permanent' => false];
        }

        if ($confirm === null || $confirm !== (string) $product->sku) {
            throw new ToolException('Za trajno brisanje pošaljite confirm koji je tačno jednak SKU artikla (vidi sku u catalog_get), i u pregledu i u potvrdi.');
        }
        $blockers = app(ProductDeletionService::class)->blockers($product);
        if ($blockers !== []) {
            $text = collect($blockers)->map(static fn (int $count, string $label): string => $label.': '.$count)->implode(', ');
            throw new ToolException('Artikal ima poslovnu istoriju ('.$text.') i ne može se trajno obrisati. Arhivirajte ga (permanent=false).');
        }
        $images = DB::table('product_images')->where('product_id', $product->id)->get(['storage_disk']);

        return [
            'product' => $product, 'version' => $version, 'permanent' => true,
            'images' => $images->count(),
            'legacy_images' => $images->where('storage_disk', 'legacy')->count(),
            'specs' => (int) DB::table('product_spec_values')->where('product_id', $product->id)->count(),
        ];
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);
        if (!$p['permanent']) {
            return [
                'product' => $this->productSummary($p['product']),
                'changes' => ['status' => ['old' => (string) $p['product']->status, 'new' => 'archived']],
                'warnings' => ['Artikal nestaje iz javnog kataloga i feeda; slike, specifikacije i istorija ostaju. Povratak je moguć u administraciji.'],
            ];
        }

        return [
            'product' => $this->productSummary($p['product']),
            'will_delete' => [
                'artikal: '.$p['product']->sku,
                $p['images'].' slika (fajlovi i izvedene verzije se brišu)',
                $p['specs'].' vrijednosti specifikacija',
                'veze sa kategorijama i početno kretanje lagera',
            ],
            'warnings' => ['Trajno brisanje je NEPOVRATNO.'] + ($p['legacy_images'] > 0 ? [1 => $p['legacy_images'].' slika je u legacy skladištu (fajlovi se ne diraju, briše se samo zapis).'] : []),
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);
        $product = $p['product'];

        if (!$p['permanent']) {
            $archived = $this->guarded(fn (): Product => app(ProductAdminService::class)->archiveAtVersion($product, $ctx->user, $p['version']));

            return ['data' => ['product' => $this->productSummary($archived)], 'message' => 'Artikal je arhiviran.'];
        }

        $result = $this->guarded(function () use ($product, $p, $ctx): array {
            $fresh = Product::query()->findOrFail($product->id);
            if ((int) $fresh->updated_at?->getTimestamp() !== $p['version']) {
                throw new \Symfony\Component\HttpKernel\Exception\HttpException(409, 'Artikal je izmijenjen u međuvremenu. Učitajte ga ponovo (catalog_get).');
            }

            return app(ProductDeletionService::class)->purge($fresh, $ctx->user, true);
        });

        return ['data' => [
            'deleted' => ['id' => (int) $product->id, 'sku' => (string) $product->sku],
            'deleted_images' => (int) $result['deleted_images'],
            'files_deleted' => (bool) $result['files_deleted'],
        ], 'message' => 'Artikal '.$product->sku.' je trajno obrisan.'];
    }
}
