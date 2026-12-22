<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Tools\AfterSalesListTool;
use App\Mcp\Tools\AuditEventsListTool;
use App\Mcp\Tools\SubagentSalesTool;
use App\Mcp\Tools\WarrantiesListTool;
use App\Mcp\Tools\CatalogGetTool;
use App\Mcp\Tools\CatalogSearchTool;
use App\Mcp\Tools\CommissionsListTool;
use App\Mcp\Tools\CustomersListTool;
use App\Mcp\Tools\InventoryListTool;
use App\Mcp\Tools\OrderSetStatusTool;
use App\Mcp\Tools\OrdersGetTool;
use App\Mcp\Tools\OrdersListTool;
use App\Mcp\Tools\ProductArchiveTool;
use App\Mcp\Tools\ProductCreateTool;
use App\Mcp\Tools\ProductImagesManageTool;
use App\Mcp\Tools\ProductImagesAddTool;
use App\Mcp\Tools\ProductSetStatusTool;
use App\Mcp\Tools\ProductSpecificationsSetTool;
use App\Mcp\Tools\ProductUpdateTool;
use App\Mcp\Tools\ProductUpdatePriceStockTool;
use App\Mcp\Tools\ReceivablesListTool;
use App\Mcp\Tools\ReportsManagementTool;
use App\Mcp\Tools\StockMovementsListTool;
use Illuminate\Container\Attributes\Singleton;

/** Registar alata: alati za čitanje (faza 1) i alati za pisanje artikala (faza 2). */
#[Singleton]
final class ToolRegistry
{
    /** @var array<string,Tool> */
    private array $tools = [];

    public function __construct()
    {
        foreach ([
            new CatalogSearchTool(), new CatalogGetTool(), new OrdersListTool(), new OrdersGetTool(),
            new CustomersListTool(), new InventoryListTool(), new StockMovementsListTool(),
            new CommissionsListTool(), new ReportsManagementTool(), new ReceivablesListTool(), new AuditEventsListTool(),
            new AfterSalesListTool(), new WarrantiesListTool(), new SubagentSalesTool(),
            // Pisanje (faza 2): vidljivo tek kad je mcp.write_enabled, uvijek kroz dvostepenu potvrdu.
            new ProductUpdatePriceStockTool(), new ProductSetStatusTool(),
            // Pisanje (faza 3): status narudžbe, samo SuperAdministrator, ista kapa i potvrda.
            new OrderSetStatusTool(),
            // Pisanje (faza 4): kreiranje artikla (sa brendom, serijom, tipom i slikama) i dodavanje slika.
            new ProductCreateTool(), new ProductImagesAddTool(),
            new ProductUpdateTool(), new ProductSpecificationsSetTool(), new ProductImagesManageTool(), new ProductArchiveTool(),
        ] as $tool) {
            $this->register($tool);
        }
    }

    public function register(Tool $tool): void
    {
        $this->tools[$tool->name()] = $tool;
    }

    public function find(string $name): ?Tool
    {
        return $this->tools[$name] ?? null;
    }

    /** @return array<string,Tool> */
    public function all(): array
    {
        return $this->tools;
    }
}
