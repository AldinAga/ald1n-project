<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\ImageIntake;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageService;
use Illuminate\Support\Facades\DB;

/**
 * Dodavanje slika postojećem artiklu kroz ProductImageService (isti pipeline kao admin: provjera, webp varijante,
 * potpisane putanje). Ukupno najviše 10 slika po artiklu; ako artikal nema slika, prva dodata je glavna.
 * Ne mijenja status artikla: nacrt koji je čekao sliku se aktivira alatom set_product_status.
 */
final class ProductImagesAddTool extends ProductWriteTool
{
    public function name(): string
    {
        return 'product_images_add';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Dodaje slike postojećem artiklu (product_id). images je niz objekata sa tačno jednim od base64 ili url (javni https), plus opcioni alt. '
            .'Samo JPEG, PNG i WebP do 5 MB; ukupno najviše 10 slika po artiklu (postojeće se računaju); zbir base64 slika u jednom pozivu je ograničen, pa veće serije šaljite u više poziva. '
            .'Prvi poziv bez confirm_token vraća pregled bez izmjene i jednokratni confirm_token (važi 5 minuta); drugi poziv sa istim argumentima i confirm_token izvršava. Status artikla se ne mijenja.';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'images' => [
                'type' => 'array', 'minItems' => 1, 'maxItems' => ImageIntake::MAX_PER_PRODUCT,
                'items' => ['type' => 'object', 'properties' => [
                    'base64' => ['type' => 'string', 'description' => 'Sadržaj slike u base64.'],
                    'url' => ['type' => 'string', 'description' => 'Javni https URL slike.'],
                    'alt' => ['type' => 'string', 'maxLength' => 200],
                ], 'additionalProperties' => false],
            ],
        ];
    }

    /** @return array{0:Product,1:int} artikal i broj slika koje već ima */
    private function target(array $args, ToolContext $ctx): array
    {
        $this->requireSuperAdmin($ctx);
        $product = $this->manageableProduct($args, $ctx);
        if ($product->deleted_at !== null || (string) $product->status === 'archived') {
            throw new ToolException('Artikal je arhiviran.');
        }
        if (!is_array($args['images'] ?? null) || $args['images'] === []) {
            throw new ToolException('Argument "images" je obavezan (najmanje jedna slika).');
        }

        return [$product, ProductImage::query()->where('product_id', $product->id)->count()];
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        [$product, $existing] = $this->target($args, $ctx);
        $intake = new ImageIntake();
        try {
            $images = $intake->load($args['images'], false, max(0, ImageIntake::MAX_PER_PRODUCT - $existing));
        } finally {
            $intake->cleanup();
        }

        return [
            'product' => $this->productSummary($product),
            'existing_images' => $existing,
            'adding' => array_map(static fn (array $i): array => array_filter([
                'source' => $i['source'], 'mime' => $i['mime'], 'bytes' => $i['bytes'], 'width' => $i['width'], 'height' => $i['height'], 'host' => $i['host'], 'smanjeno' => $i['resized'],
            ], static fn ($v): bool => $v !== null), $images),
            'becomes_primary' => $existing === 0 ? 'prva dodata slika' : null,
            'warnings' => array_values(array_filter([
                $existing + count($images) > ImageIntake::MAX_PER_PRODUCT ? 'Prekoračen limit slika.' : null,
                array_filter($images, static fn (array $i): bool => $i['source'] === 'url') !== [] ? 'Slike sa URL-a se preuzimaju pri potvrdi.' : null,
                (string) $product->status !== 'active' && $existing === 0 ? 'Artikal nije aktivan; aktivirajte ga sa set_product_status kad je spreman.' : null,
            ])),
        ];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        [$product, $existing] = $this->target($args, $ctx);
        $intake = new ImageIntake();
        try {
            // Preuzimanje i provjera idu prije transakcije; limit od 10 se potvrđuje atomično pod zaključanim artiklom.
            $images = $intake->load($args['images'], true, ImageIntake::MAX_PER_PRODUCT);
            $files = array_map(static fn (array $i) => $i['file'], $images);
            $created = $this->guarded(fn (): int => DB::transaction(function () use ($product, $files): int {
                Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                $have = ProductImage::query()->where('product_id', $product->id)->count();
                if ($have + count($files) > ImageIntake::MAX_PER_PRODUCT) {
                    throw new ToolException('Najviše '.ImageIntake::MAX_PER_PRODUCT.' slika po artiklu (artikal ih već ima '.$have.').');
                }

                return app(ProductImageService::class)->upload($product, $files);
            }));
        } finally {
            $intake->cleanup();
        }
        if ($created !== count($files)) {
            throw new ToolException('Sačuvano je '.$created.' od '.count($files).' slika.');
        }

        return ['data' => [
            'product' => $this->productSummary($product->fresh() ?? $product),
            'added' => $created,
            'total_images' => ProductImage::query()->where('product_id', $product->id)->count(),
        ], 'message' => 'Slike su dodate.'];
    }
}
