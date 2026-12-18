<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\AuditLogger;
use App\Services\ProductImageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Upravljanje slikama postojećeg artikla kroz ProductImageService (isti servis kao admin): glavna slika, redoslijed, brisanje i ime fajla.
 * Slike se adresiraju po id-u (catalog_get vraća images[].id), pa nema version argumenta; zastarjelost hvata provjera da id-evi pripadaju artiklu.
 */
final class ProductImagesManageTool extends ProductWriteTool
{
    private const ACTIONS = ['set_primary', 'order', 'delete', 'rename'];

    public function name(): string
    {
        return 'product_images_manage';
    }

    public function description(): string
    {
        return 'PISANJE, dva koraka, samo SuperAdministrator. Upravlja slikama postojećeg artikla; id-evi slika su u catalog_get (images[].id). '
            .'action: set_primary (image_id postaje glavna), order (image_ids je TAČNA lista svih id-eva slika artikla u željenom redoslijedu; glavna slika uvijek ostaje prva, pa pregled prikazuje stvarni rezultat), '
            .'delete (image_id; briše fajl i izvedene verzije, NEPOVRATNO; zadnja slika aktivnog artikla se ne briše, a ako se briše glavna, sljedeća postaje glavna) i rename (image_id i alt; CMS nema polje alt, tekst postaje ime fajla). '
            .'Prvi poziv bez confirm_token vraća pregled bez izmjene i jednokratni confirm_token (5 minuta); drugi poziv sa istim argumentima i confirm_token izvršava.';
    }

    public function properties(): array
    {
        return [
            'product_id' => ['type' => 'integer', 'minimum' => 1],
            'action' => ['type' => 'string', 'enum' => self::ACTIONS],
            'image_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Za set_primary, delete i rename.'],
            'image_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'maxItems' => 50, 'description' => 'Za order: svi id-evi slika artikla u željenom redoslijedu.'],
            'alt' => ['type' => 'string', 'maxLength' => 200, 'description' => 'Za rename: opis koji postaje ime fajla.'],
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
        $action = $this->enumArg($args, 'action', self::ACTIONS) ?? throw new ToolException('Argument "action" je obavezan ('.implode(', ', self::ACTIONS).').');
        $images = ProductImage::query()->where('product_id', $product->id)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->get();

        $allowed = array_merge(['product_id', 'action', 'confirm_token'], match ($action) {
            'order' => ['image_ids'],
            'rename' => ['image_id', 'alt'],
            default => ['image_id'],
        });
        if ($extra = array_diff(array_keys($args), $allowed)) {
            throw new ToolException('Za action "'.$action.'" argument "'.(string) reset($extra).'" nije dozvoljen.');
        }

        if ($action === 'order') {
            $ids = $args['image_ids'] ?? null;
            if (!is_array($ids) || $ids === [] || !array_is_list($ids) || array_filter($ids, static fn ($v): bool => !is_int($v)) !== []) {
                throw new ToolException('Argument "image_ids" mora biti niz cijelih brojeva (svi id-evi slika artikla u željenom redoslijedu).');
            }
            $current = $images->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $given = array_values($ids);
            if (count($given) !== count(array_unique($given)) || array_diff($given, $current) !== [] || array_diff($current, $given) !== []) {
                throw new ToolException('image_ids mora sadržavati tačno sve id-eve slika artikla, bez duplikata. Trenutne slike: '.implode(', ', $current).'.');
            }
            $primary = $images->firstWhere('is_primary', true);
            $result = $given;
            $notes = [];
            if ($primary !== null && $result[0] !== (int) $primary->id) {
                $result = array_values(array_filter($result, static fn (int $id): bool => $id !== (int) $primary->id));
                array_unshift($result, (int) $primary->id);
                $notes[] = 'Glavna slika ('.$primary->id.') uvijek ostaje prva; za promjenu glavne slike koristite set_primary.';
            }
            if ($result === $current) {
                throw new ToolException('Redoslijed slika je već takav; nema šta mijenjati.');
            }

            return ['product' => $product, 'action' => $action, 'given' => $given, 'result' => $result, 'current' => $current, 'notes' => $notes];
        }

        $imageId = $this->intArg($args, 'image_id') ?? throw new ToolException('Argument "image_id" je obavezan za action "'.$action.'".');
        $image = $images->firstWhere('id', $imageId) ?? throw new ToolException('Slika '.$imageId.' ne pripada ovom artiklu. Slike artikla: '.$images->pluck('id')->implode(', ').'.');
        $notes = [];
        $extra = [];

        if ($action === 'set_primary') {
            if ((bool) $image->is_primary) {
                throw new ToolException('Slika '.$imageId.' je već glavna.');
            }
            $extra['old_primary'] = $images->firstWhere('is_primary', true)?->id;
        } elseif ($action === 'delete') {
            if ($image->storage_disk !== 'public') {
                throw new ToolException('Greška 422: Legacy fajl je read-only i ne može se obrisati kroz MCP.');
            }
            if ($images->count() === 1 && (string) $product->status === 'active') {
                throw new ToolException('Ovo je zadnja slika aktivnog artikla; prvo ga deaktivirajte (set_product_status) ili dodajte drugu sliku (product_images_add).');
            }
            $next = (bool) $image->is_primary ? $images->first(static fn ($i): bool => (int) $i->id !== $imageId) : null;
            $extra['next_primary'] = $next?->id;
            $notes[] = 'Slika i njene izvedene verzije se brišu NEPOVRATNO.';
            if ($next !== null) {
                $notes[] = 'Briše se glavna slika; glavna postaje slika '.$next->id.'.';
            }
        } else {
            $alt = $this->stringArg($args, 'alt', 200) ?? throw new ToolException('Argument "alt" je obavezan za action "rename".');
            $slug = Str::slug($alt);
            if ($slug === '') {
                throw new ToolException('Argument "alt" mora sadržavati slova ili cifre.');
            }
            $extension = strtolower(pathinfo((string) $image->file_path, PATHINFO_EXTENSION)) ?: 'jpg';
            $extra['new_name'] = mb_substr($slug, 0, 120).'.'.$extension;
            if ($extra['new_name'] === $image->original_filename) {
                throw new ToolException('Slika već ima to ime.');
            }
        }

        return ['product' => $product, 'action' => $action, 'image' => $image, 'notes' => $notes] + $extra;
    }

    public function preview(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);
        $changes = match ($p['action']) {
            'order' => ['order' => ['old' => $p['current'], 'new' => $p['result']]],
            'set_primary' => ['primary_image_id' => ['old' => $p['old_primary'], 'new' => (int) $p['image']->id]],
            'delete' => ['deleted_image_id' => (int) $p['image']->id, 'was_primary' => (bool) $p['image']->is_primary, 'next_primary_image_id' => $p['next_primary']],
            default => ['original_filename' => ['old' => $p['image']->original_filename, 'new' => $p['new_name']]],
        };

        return ['product' => $this->productSummary($p['product']), 'action' => $p['action'], 'changes' => $changes, 'warnings' => $p['notes']];
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $p = $this->parse($args, $ctx);
        $product = $p['product'];
        $service = app(ProductImageService::class);

        $this->guarded(function () use ($p, $product, $service): void {
            DB::transaction(function () use ($p, $product, $service): void {
                /** @var Product $locked */
                $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
                match ($p['action']) {
                    'order' => $service->reorder($locked, $p['given']),
                    'set_primary' => $service->setPrimary($locked, $p['image']),
                    'delete' => $this->delete($locked, $p['image'], $service),
                    default => $this->rename($locked, $p['image'], $p['new_name']),
                };
            });
        });

        $images = ProductImage::query()->where('product_id', $product->id)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->get(['id', 'is_primary', 'sort_order']);

        return ['data' => [
            'product' => $this->productSummary($product),
            'action' => $p['action'],
            'images' => $images->map(static fn ($i): array => ['id' => (int) $i->id, 'is_primary' => (bool) $i->is_primary, 'sort_order' => (int) $i->sort_order])->all(),
        ], 'message' => match ($p['action']) {
            'order' => 'Redoslijed slika je izmijenjen.',
            'set_primary' => 'Glavna slika je promijenjena.',
            'delete' => 'Slika je obrisana.',
            default => 'Ime slike je promijenjeno.',
        }];
    }

    private function delete(Product $product, ProductImage $image, ProductImageService $service): void
    {
        if (!ProductImage::query()->whereKey($image->id)->where('product_id', $product->id)->exists()) {
            throw new ToolException('Slika je u međuvremenu obrisana.');
        }
        if ((string) $product->status === 'active' && ProductImage::query()->where('product_id', $product->id)->count() <= 1) {
            throw new ToolException('Ovo je zadnja slika aktivnog artikla; brisanje je odbijeno.');
        }
        $service->delete($product, $image);
    }

    private function rename(Product $product, ProductImage $image, string $name): void
    {
        $old = (string) $image->original_filename;
        $image->update(['original_filename' => $name]);
        app(AuditLogger::class)->log('product.image.renamed', 'Promijenjeno ime slike artikla '.$product->sku, $product, metadata: ['image_id' => $image->id, 'old' => $old, 'new' => $name]);
    }
}
