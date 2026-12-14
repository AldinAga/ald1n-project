<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Tools\AuditEventsListTool;
use App\Mcp\Tools\CatalogGetTool;
use App\Mcp\Tools\CatalogSearchTool;
use App\Mcp\Tools\CommissionsListTool;
use App\Mcp\Tools\CustomersListTool;
use App\Mcp\Tools\InventoryListTool;
use App\Mcp\Tools\OrdersGetTool;
use App\Mcp\Tools\OrdersListTool;
use App\Mcp\Tools\ReceivablesListTool;
use App\Mcp\Tools\ReportsManagementTool;
use App\Mcp\Tools\StockMovementsListTool;
use Illuminate\Container\Attributes\Singleton;

/** Registar alata. Faza 1 registruje samo alate za čitanje; kasnije faze dodaju alate za pisanje kroz register(). */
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
