<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Redactor;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use Illuminate\Support\Facades\DB;

final class OrdersListTool extends Tool
{
    /** @var list<string> */
    public const COLUMNS = [
        'id', 'order_number', 'sales_channel', 'user_id', 'supplier_user_id', 'status', 'payment_status', 'payment_method',
        'subtotal_rsd', 'paid_total_rsd', 'eur_rsd_rate', 'tracking_number', 'created_at', 'accepted_at', 'completed_at',
        'cancelled_at', 'archived_at', 'payment_due_at',
        'shipping_full_name', 'shipping_address', 'shipping_city', 'shipping_postal_code', 'shipping_phone',
        'supplier_name_snapshot', 'supplier_email_snapshot', 'supplier_phone_snapshot',
        'customer_note', 'completion_note',
    ];

    public function name(): string
    {
        return 'orders_list';
    }

    public function description(): string
    {
        return 'Lista narudžbi sa filterima (status, plaćanje, period, kupac, broj narudžbe). Kupac se identifikuje oznakom "kupac #ID"; kontakt podaci samo ako ih konfiguracija dozvoljava.';
    }

    public function permission(): string
    {
        return 'orders.manage';
    }

    public function properties(): array
    {
        return [
            'order_number' => ['type' => 'string', 'maxLength' => 50, 'description' => 'Početak broja narudžbe.'],
            'status' => ['type' => 'string', 'maxLength' => 50],
            'payment_status' => ['type' => 'string', 'maxLength' => 50],
            'customer_id' => ['type' => 'integer', 'minimum' => 1],
            'date_from' => ['type' => 'string', 'description' => 'GGGG-MM-DD, datum kreiranja od.'],
            'date_to' => ['type' => 'string', 'description' => 'GGGG-MM-DD, datum kreiranja do.'],
        ] + array_replace_recursive($this->pagingProperties(), ['limit' => ['maximum' => self::pageCap()]]);
    }

    /** Narudžbe nose lične podatke, pa je stranica manja od opšte granice (najviše 25). */
    private static function pageCap(): int
    {
        return min(25, (int) config('mcp.max_page_size', 50));
    }

    public static function orderSpec(): FieldSpec
    {
        return new FieldSpec(
            safe: [
                'id', 'order_number', 'sales_channel', 'customer', 'customer_id', 'supplier_user_id', 'status', 'payment_status',
                'payment_method', 'subtotal_rsd', 'paid_total_rsd', 'outstanding_rsd', 'eur_rsd_rate', 'tracking_number',
                'created_at', 'accepted_at', 'completed_at', 'cancelled_at', 'archived_at', 'payment_due_at',
            ],
            pii: [
                'shipping_full_name', 'shipping_address', 'shipping_city', 'shipping_postal_code', 'shipping_phone',
                'supplier_name_snapshot', 'supplier_email_snapshot', 'supplier_phone_snapshot',
            ],
            text: ['customer_note', 'completion_note'],
        );
    }

    public function spec(): FieldSpec
    {
        return self::orderSpec();
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    public static function decorate(array $row): array
    {
        $row['customer_id'] = $row['user_id'] ?? null;
        $row['customer'] = Redactor::customerLabel($row['user_id'] ?? null);
        $row['outstanding_rsd'] = round(max(0.0, (float) ($row['subtotal_rsd'] ?? 0) - (float) ($row['paid_total_rsd'] ?? 0)), 2);

        return $row;
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        if ($paging['limit'] > self::pageCap()) {
            throw new ToolException('Argument "limit" mora biti cijeli broj između 1 i '.self::pageCap().'.');
        }
        $query = DB::table('orders')->select(self::COLUMNS)->whereNull('purged_at')->orderByDesc('id');

        if (($n = $this->stringArg($args, 'order_number', 50)) !== null) {
            $query->where('order_number', 'like', addcslashes($n, '\\%_').'%');
        }
        if (($s = $this->stringArg($args, 'status', 50)) !== null) {
            $query->where('status', $s);
        }
        if (($s = $this->stringArg($args, 'payment_status', 50)) !== null) {
            $query->where('payment_status', $s);
        }
        if (($c = $this->intArg($args, 'customer_id')) !== null) {
            $query->where('user_id', $c);
        }
        if (($d = $this->dateArg($args, 'date_from')) !== null) {
            $query->where('created_at', '>=', $d.' 00:00:00');
        }
        if (($d = $this->dateArg($args, 'date_to')) !== null) {
            $query->where('created_at', '<=', $d.' 23:59:59');
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static fn ($r): array => self::decorate((array) $r))->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
