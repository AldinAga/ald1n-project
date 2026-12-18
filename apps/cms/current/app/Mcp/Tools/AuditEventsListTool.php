<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\FieldSpec;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use Illuminate\Support\Facades\DB;

final class AuditEventsListTool extends Tool
{
    public function name(): string
    {
        return 'audit_events_list';
    }

    public function description(): string
    {
        return 'Revizijski zapisi (ko je šta radio i kada). Bez IP adresa, user agenta i starih/novih vrijednosti; izvor poziva (channel i source, npr. mcp) i naziv alata su vidljivi.';
    }

    public function permission(): string
    {
        return 'security.view';
    }

    public function properties(): array
    {
        return [
            'action' => ['type' => 'string', 'maxLength' => 100],
            'user_id' => ['type' => 'integer', 'minimum' => 1],
            'date_from' => ['type' => 'string', 'description' => 'GGGG-MM-DD'],
            'date_to' => ['type' => 'string', 'description' => 'GGGG-MM-DD'],
        ] + $this->pagingProperties();
    }

    public function spec(): FieldSpec
    {
        // "subject" može sadržavati ime, e-mail ili broj telefona: uz mcp.redact_pii=true izlazi samo dužina.
        return new FieldSpec(safe: [
            'id', 'user_id', 'action', 'level', 'request_id', 'auditable_type', 'auditable_id', 'subject_length', 'source', 'tool', 'channel', 'created_at',
        ], pii: ['subject']);
    }

    public function run(array $args, ToolContext $ctx): array
    {
        $paging = $this->paging($args);
        $query = DB::table('audit_logs')
            ->select(['id', 'user_id', 'action', 'level', 'request_id', 'auditable_type', 'auditable_id', 'subject', 'metadata_json', 'channel', 'created_at'])
            ->orderByDesc('id');

        if (($v = $this->stringArg($args, 'action', 100)) !== null) {
            $query->where('action', $v);
        }
        if (($v = $this->intArg($args, 'user_id')) !== null) {
            $query->where('user_id', $v);
        }
        if (($v = $this->dateArg($args, 'date_from')) !== null) {
            $query->where('created_at', '>=', $v.' 00:00:00');
        }
        if (($v = $this->dateArg($args, 'date_to')) !== null) {
            $query->where('created_at', '<=', $v.' 23:59:59');
        }

        $rows = $query->offset($paging['offset'])->limit($paging['limit'] + 1)->get()
            ->map(static function ($r): array {
                $row = (array) $r;
                $meta = is_string($row['metadata_json'] ?? null) ? json_decode($row['metadata_json'], true) : null;
                $meta = is_array($meta) ? $meta : [];
                $row['source'] = is_string($meta['source'] ?? null) ? $meta['source'] : null;
                $row['tool'] = is_string($meta['tool'] ?? null) ? $meta['tool'] : null;
                $row['subject_length'] = is_string($row['subject'] ?? null) ? mb_strlen($row['subject']) : null;
                unset($row['metadata_json']);

                return $row;
            })->all();

        return $this->page($rows, $paging, $this->spec(), $ctx);
    }
}
