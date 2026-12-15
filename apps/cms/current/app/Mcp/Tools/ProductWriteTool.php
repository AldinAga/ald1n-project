<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Services\CatalogAccessService;
use Closure;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Osnova alata za pisanje artikala. Pravo izmjene je isto kao u webu: catalog.manage_products,
 * a Administrator mijenja samo svoje artikle, SuperAdministrator sve (CatalogAccessService::canManage).
 * Izmjena ide kroz postojeće servise; ovdje nema SQL-a ni dupliranja poslovne logike.
 */
abstract class ProductWriteTool extends Tool
{
    public function permission(): string
    {
        return 'catalog.manage_products';
    }

    public function isWrite(): bool
    {
        return true;
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(safe: ['id', 'sku', 'name', 'status']);
    }

    /** Artikal koji token korisnik smije mijenjati; isti odgovor za nepostojeći i tuđi artikal (bez curenja postojanja). */
    protected function manageableProduct(array $args, ToolContext $ctx): Product
    {
        $id = $this->intArg($args, 'product_id');
        if ($id === null) {
            throw new ToolException('Argument "product_id" je obavezan.');
        }
        $product = Product::query()->find($id);
        if ($product === null || !app(CatalogAccessService::class)->canManage($product, $ctx->user)) {
            throw new ToolException('Artikal nije pronađen ili ga ne možete mijenjati.');
        }

        return $product;
    }

    /** Servisne greške (409 zastarjeli version, 404, 422, validacija) postaju jasna poruka umjesto interne greške. */
    protected function guarded(Closure $action): mixed
    {
        try {
            return $action();
        } catch (ValidationException $e) {
            throw new ToolException((string) collect($e->errors())->flatten()->first());
        } catch (HttpException $e) {
            throw new ToolException('Greška '.$e->getStatusCode().': '.($e->getMessage() !== '' ? $e->getMessage() : 'zahtjev odbijen.'));
        }
    }

    /** @return array<string,mixed> */
    protected function productSummary(Product $product): array
    {
        return ['id' => (int) $product->id, 'sku' => (string) $product->sku, 'name' => (string) $product->name, 'status' => (string) $product->status];
    }
}
