<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use Illuminate\Support\Facades\DB;

final class CommissionsListTool extends Tool
{
    public function name(): string
    {
        return 'commissions_list';
    }

    public function description(): string
    {
        return 'Provizije po narudžbi i korisniku sa statusima i datumima isplate. Napomene i reference isplate vraćaju samo dužinu.';
    }

    public function permission(): string
    {
        return 'commissions.manage';
    }

    public function properties(): array
    {
        return [
            'status' => ['type' => 'string', 'maxLength' => 50],
            'user_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Korisnik kojem pripada provizija.'],
            'order_id' => ['type' => 'integer', 'minimum' => 1],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'id', 'order_id', 'order_number', 'user_id', 'total_eur', 'status', 'approved_at', 'paid_at', 'cancelled_at',
                'payment_batch_id', 'payment_method', 'status_updated_at', 'created_at',
            ],
            pii: ['user_first_name', 'user_last_name'],
            text: ['status_note', 'payment_reference'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = DB::table('order_commissions as c')
            ->leftJoin('orders as o', 'o.id', '=', 'c.order_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->select([
                'c.id', 'c.order_id', 'o.order_number', 'c.user_id', 'c.total_eur', 'c.status', 'c.approved_at', 'c.paid_at',
                'c.cancelled_at', 'c.payment_batch_id', 'c.payment_method', 'c.status_updated_at', 'c.created_at',
                'c.status_note', 'c.payment_reference', 'u.first_name as user_first_name', 'u.last_name as user_last_name',
            ])
            ->orderByDesc('c.id');

        if (($v = $this->stringArg($args, 'status', 50)) !== null) {
            $query->where('c.status', $v);
        }
        if (($v = $this->intArg($args, 'user_id')) !== null) {
            $query->where('c.user_id', $v);
        }
        if (($v = $this->intArg($args, 'order_id')) !== null) {
            $query->where('c.order_id', $v);
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static fn ($r): array => (array) $r)->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
