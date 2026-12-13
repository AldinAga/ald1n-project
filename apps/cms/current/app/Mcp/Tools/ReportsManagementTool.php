<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Services\ManagementReportService;

final class ReportsManagementTool extends Tool
{
    public function name(): string
    {
        return 'reports_management';
    }

    public function description(): string
    {
        return 'Upravljački izvještaj za period: broj narudžbi, promet, bruto dobit, marža, provizije, povrati i neizmireni iznos (samo zbirne brojke, bez imena).';
    }

    public function permission(): string
    {
        return 'reports.view';
    }

    public function properties(): array
    {
        return [
            'date_from' => ['type' => 'string', 'description' => 'GGGG-MM-DD (podrazumijevano početak tekućeg mjeseca).'],
            'date_to' => ['type' => 'string', 'description' => 'GGGG-MM-DD (podrazumijevano danas).'],
        ];
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(safe: [
            'orders_count', 'units_count', 'revenue_rsd', 'known_revenue_rsd', 'cogs_rsd', 'gross_profit_rsd', 'gross_margin_percent',
            'commissions_rsd', 'refunds_rsd', 'service_cost_rsd', 'net_contribution_rsd', 'net_margin_percent', 'average_order_rsd',
            'outstanding_rsd', 'missing_cost_lines', 'revenue_missing_cost_rsd', 'cost_coverage_percent', 'revenue_eur', 'gross_profit_eur',
            'date_from', 'date_to',
        ]);
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $reports = app(ManagementReportService::class);
        if ($reports->readinessIssues() !== []) {
            throw new ToolException('Upravljački izvještaji trenutno nisu dostupni.');
        }

        $input = array_filter([
            'date_from' => $this->dateArg($args, 'date_from'),
            'date_to' => $this->dateArg($args, 'date_to'),
        ], static fn ($v): bool => $v !== null);
        $filters = $reports->normalizeFilters($input);
        $summary = $reports->summary($ctx->user, $filters);
        $summary['date_from'] = $filters['date_from'];
        $summary['date_to'] = $filters['date_to'];

        return ['data' => $ctx->redactor->project($summary, $this->spec())];
    }
}
