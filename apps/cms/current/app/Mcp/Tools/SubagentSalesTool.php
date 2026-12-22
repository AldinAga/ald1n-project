<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Services\SubagentSalesReportService;

/** Author: Ald1n <https://ald1n.com> */
final class SubagentSalesTool extends Tool
{
    public function name(): string
    {
        return 'subagent_sales';
    }

    public function description(): string
    {
        return 'Prodaja po subagentima za period (promet, zarada, provizija u RSD), ista računica i doseg kao web izvještaj. Redovi bez subagenta nose polje bucket.';
    }

    public function permission(): string
    {
        return 'reports.view';
    }

    public function properties(): array
    {
        return [
            'period' => ['type' => 'string', 'enum' => array_keys(SubagentSalesReportService::PERIODS), 'description' => 'Podrazumijevano tekući mjesec; uz date_from i date_to je custom.'],
            'date_from' => ['type' => 'string', 'description' => 'GGGG-MM-DD'],
            'date_to' => ['type' => 'string', 'description' => 'GGGG-MM-DD'],
            'scope' => ['type' => 'string', 'enum' => array_keys(SubagentSalesReportService::SCOPES), 'description' => 'Podrazumijevano completed.'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'subagent_id', 'bucket', 'orders', 'units', 'revenue', 'cogs', 'gross', 'margin', 'commission', 'paid', 'unpaid',
                'net', 'avg', 'share', 'missing_lines', 'missing_revenue',
            ],
            pii: ['subagent'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        // Isto pravilo kao web: dozvola reports.view nije dovoljna bez uloge operatera.
        if (!$ctx->user->hasRole('admin', 'superadmin')) {
            throw new ToolException('Izvještaj po subagentima vide samo Administrator i SuperAdministrator.');
        }
        $paging = $this->paging($args);
        $input = array_filter([
            'period' => $this->enumArg($args, 'period', array_keys(SubagentSalesReportService::PERIODS)),
            'date_from' => $this->dateArg($args, 'date_from'),
            'date_to' => $this->dateArg($args, 'date_to'),
            'scope' => $this->enumArg($args, 'scope', array_keys(SubagentSalesReportService::SCOPES)),
        ], static fn (?string $v): bool => $v !== null);

        $reports = app(SubagentSalesReportService::class);
        if (($issues = $reports->readinessIssues()) !== []) {
            throw new ToolException('Izvještaj trenutno nije dostupan: '.$issues[0]);
        }
        $validator = $reports->validator($input, ['subagents' => [], 'brands' => [], 'types' => []]);
        if ($validator->fails()) {
            throw new ToolException((string) $validator->errors()->first());
        }
        $filters = $reports->filters($validator->validated());
        $report = $reports->build($ctx->user, $filters);

        $rows = array_map(static function (array $row): array {
            $row['subagent_id'] = $row['drill_id'];
            $row[$row['drill_id'] === null ? 'bucket' : 'subagent'] = $row['label'];

            return $row;
        }, array_slice($report['rows'], $paging['offset'], $paging['limit'] + 1));

        return $this->page($rows, $paging, $this->spec(), $ctx) + [
            'period' => ['date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'scope' => $filters['scope']],
            'totals' => $ctx->redactor->project($report['totals'], $this->spec()),
            'truncated' => $report['truncated'],
        ];
    }
}
