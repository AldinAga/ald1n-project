<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Redactor;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use Illuminate\Support\Facades\DB;

final class CustomersListTool extends Tool
{
    public function name(): string
    {
        return 'customers_list';
    }

    public function description(): string
    {
        return 'Kupci (korisnici sa ulogom kupac) sa brojem narudžbi. Kontakt podaci se vraćaju samo kad konfiguracija to dozvoljava (mcp.redact_pii=false); inače samo "kupac #ID".';
    }

    public function permission(): string
    {
        return 'orders.manage';
    }

    public function properties(): array
    {
        return [
            'id' => ['type' => 'integer', 'minimum' => 1],
            'q' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Ime, prezime, e-mail ili telefon (isključeno kad je pseudonimizacija uključena).'],
            'status' => ['type' => 'string', 'enum' => ['pending', 'active', 'blocked']],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        return new FieldSpec(
            safe: ['id', 'customer', 'status', 'orders_count', 'created_at', 'last_login_at', 'portal_activated_at'],
            pii: ['first_name', 'last_name', 'email', 'phone', 'address', 'city', 'postal_code'],
        );
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->where('r.slug', 'customer')
            ->select([
                'u.id', 'u.status', 'u.created_at', 'u.last_login_at', 'u.portal_activated_at',
                'u.first_name', 'u.last_name', 'u.email', 'u.phone', 'u.address', 'u.city', 'u.postal_code',
            ])
            ->selectSub(DB::table('orders as o')->selectRaw('count(*)')->whereColumn('o.user_id', 'u.id'), 'orders_count')
            ->orderByDesc('u.id');

        if (($id = $this->intArg($args, 'id')) !== null) {
            $query->where('u.id', $id);
        }
        if (($status = $this->enumArg($args, 'status', ['pending', 'active', 'blocked'])) !== null) {
            $query->where('u.status', $status);
        }
        if (($q = $this->stringArg($args, 'q')) !== null) {
            if ($ctx->redactor->redactsPii()) {
                throw new ToolException('Pretraga po tekstu je isključena dok je pseudonimizacija uključena; koristite "id".');
            }
            $like = $this->like($q);
            $query->where(static function ($w) use ($like): void {
                $w->where('u.first_name', 'like', $like)->orWhere('u.last_name', 'like', $like)
                    ->orWhere('u.email', 'like', $like)->orWhere('u.phone', 'like', $like);
            });
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static function ($r): array {
                $row = (array) $r;
                $row['customer'] = Redactor::customerLabel($row['id']);

                return $row;
            })->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
