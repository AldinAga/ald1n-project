<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Redactor;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Models\AfterSalesCase;
use App\Services\AfterSalesAccessService;

/** Author: Ald1n <https://ald1n.com> */
final class AfterSalesListTool extends Tool
{
    private const STATUSES = ['open', 'under_review', 'awaiting_customer', 'approved', 'in_service', 'resolved', 'rejected', 'closed'];

    public function name(): string
    {
        return 'after_sales_list';
    }

    public function description(): string
    {
        return 'Reklamacije, povrati i servisni slučajevi sa narudžbom, statusom, prioritetom i rokom. Naslov, opis i rješenje vraćaju samo dužinu.';
    }

    public function permission(): string
    {
        return 'after_sales.manage';
    }

    public function properties(): array
    {
        return [
            'status' => ['type' => 'string', 'enum' => self::STATUSES],
            'open_only' => ['type' => 'boolean', 'description' => 'true: samo slučajevi koji nisu riješeni, odbijeni ni zatvoreni.'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'id', 'case_number', 'case_type', 'priority', 'status', 'order_id', 'order_number', 'customer', 'customer_id',
                'assigned_to', 'requested_resolution', 'resolution_type', 'due_at', 'first_response_at', 'resolved_at',
                'closed_at', 'created_at',
            ],
            pii: ['customer_name_snapshot', 'customer_phone_snapshot', 'customer_address_snapshot'],
            text: ['subject', 'description', 'resolution_summary'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = AfterSalesCase::query()->with('order:id,order_number,user_id,supplier_user_id')->orderByDesc('id');
        app(AfterSalesAccessService::class)->applyVisibleScope($query, $ctx->user);

        if (($v = $this->enumArg($args, 'status', self::STATUSES)) !== null) {
            $query->where('status', $v);
        }
        if ($this->boolArg($args, 'open_only')) {
            $query->whereNotIn('status', ['resolved', 'rejected', 'closed']);
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static function (AfterSalesCase $case): array {
                $row = $case->attributesToArray();
                foreach (['due_at', 'first_response_at', 'resolved_at', 'closed_at', 'created_at'] as $key) {
                    $row[$key] = $case->{$key}?->format(DATE_ATOM);
                }
                $row['order_number'] = $case->order?->order_number;
                $row['customer_id'] = $case->order?->user_id;
                $row['customer'] = Redactor::customerLabel($row['customer_id']);

                return $row;
            })->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
