<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Models\Product;
use App\Services\CatalogAccessService;
use App\Services\ProductAnnouncementService;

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

    /** Alati koji prave artikle, brendove i slike rade samo za SuperAdministratora (i kad se server pozove mimo HTTP sloja). */
    protected function requireSuperAdmin(ToolContext $ctx): void
    {
        if (!$ctx->user->hasRole('superadmin')) {
            throw new ToolException('Nemate potrebnu dozvolu (samo SuperAdministrator).');
        }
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

    /** Zaštita od zastarjele izmjene: version je updated_at artikla u sekundama (isti ugovor kao update_product_price_stock). */
    protected function assertVersion(Product $product, array $args): int
    {
        $version = $this->intArg($args, 'version', null, 0) ?? throw new ToolException('Argument "version" je obavezan (updated_at artikla kao Unix vrijeme u sekundama, vidi version u catalog_get).');
        if ((int) $product->updated_at?->getTimestamp() !== $version) {
            throw new ToolException('Greška 409: artikal je u međuvremenu izmijenjen. Učitajte ga ponovo (catalog_get) i pokušajte sa novim version.');
        }

        return $version;
    }

    /** Pregled obavještenja pri aktivaciji: da li se šalju i kome. @return array<string,mixed> */
    protected function notificationsPreview(bool $notify): array
    {
        if (!$notify) {
            return ['notify' => false, 'napomena' => 'Obavještenja se NE šalju (notify=false).'];
        }
        $summary = app(ProductAnnouncementService::class)->recipientSummary();

        return [
            'notify' => true,
            'push_primalaca' => $summary['push_recipients'],
            'e_mail' => $summary['email_enabled'] ? 'uključen, '.$summary['email_recipients'].' aktivnih korisnika sa e-mail adresom' : 'isključen u postavkama (product_email_new_items_enabled)',
            'napomena' => 'Aktivacija ŠALJE obavještenja: push korisnicima sa uključenim push obavještenjima i e-mail aktivnim korisnicima ako je e-mail obavještenje uključeno.',
        ];
    }

    /** @return array<string,mixed> */
    protected function productSummary(Product $product): array
    {
        return ['id' => (int) $product->id, 'sku' => (string) $product->sku, 'name' => (string) $product->name, 'status' => (string) $product->status];
    }
}
