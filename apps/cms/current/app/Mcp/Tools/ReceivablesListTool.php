<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Redactor;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use Illuminate\Support\Facades\DB;

final class ReceivablesListTool extends Tool
{
    public function name(): string
    {
        return 'receivables_list';
    }

    public function description(): string
    {
        return 'Potraživanja (slučajevi naplate) sa narudžbom, neizmirenim iznosom i brojem rata u kašnjenju. Interna napomena vraća samo dužinu.';
    }

    public function permission(): string
    {
        return 'receivables.manage';
    }

    public function properties(): array
    {
        return [
            'status' => ['type' => 'string', 'maxLength' => 30],
            'overdue_only' => ['type' => 'boolean', 'description' => 'true: samo slučajevi sa ratom u kašnjenju.'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'id', 'case_number', 'status', 'collection_stage', 'order_id', 'order_number', 'customer', 'customer_id',
                'subtotal_rsd', 'paid_total_rsd', 'outstanding_rsd', 'installments_count', 'overdue_installments',
                'next_action_at', 'promised_payment_at', 'last_contact_at', 'closed_at', 'assigned_to',
            ],
            text: ['internal_note'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $now = now()->format('Y-m-d H:i:s');
        $query = DB::table('receivable_cases as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->select([
                'c.id', 'c.case_number', 'c.status', 'c.collection_stage', 'c.order_id', 'o.order_number', 'o.user_id',
                'o.subtotal_rsd', 'o.paid_total_rsd', 'c.next_action_at', 'c.promised_payment_at', 'c.last_contact_at',
                'c.closed_at', 'c.assigned_to', 'c.internal_note',
            ])
            ->selectSub(DB::table('receivable_installments as i')->selectRaw('count(*)')->whereColumn('i.receivable_case_id', 'c.id'), 'installments_count')
            ->selectSub(
                DB::table('receivable_installments as i')->selectRaw('count(*)')->whereColumn('i.receivable_case_id', 'c.id')
                    ->where('i.status', '!=', 'paid')->where('i.due_at', '<', $now)->whereColumn('i.paid_amount_rsd', '<', 'i.amount_rsd'),
                'overdue_installments',
            )
            ->orderByDesc('c.id');

        if (($v = $this->stringArg($args, 'status', 30)) !== null) {
            $query->where('c.status', $v);
        }
        if (($args['overdue_only'] ?? null) === true) {
            $query->whereExists(static function ($q) use ($now): void {
                $q->selectRaw('1')->from('receivable_installments as i')->whereColumn('i.receivable_case_id', 'c.id')
                    ->where('i.status', '!=', 'paid')->where('i.due_at', '<', $now)->whereColumn('i.paid_amount_rsd', '<', 'i.amount_rsd');
            });
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static function ($r): array {
                $row = (array) $r;
                $row['customer_id'] = $row['user_id'];
                $row['customer'] = Redactor::customerLabel($row['user_id']);
                $row['outstanding_rsd'] = round(max(0.0, (float) $row['subtotal_rsd'] - (float) $row['paid_total_rsd']), 2);

                return $row;
            })->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
