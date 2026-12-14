<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'action', 'level', 'request_id', 'auditable_type', 'auditable_id', 'subject',
        'before_json', 'after_json', 'metadata_json', 'ip_address', 'user_agent', 'channel', 'created_at',
    ];

    public const CHANNELS = ['web' => 'Web', 'mobile' => 'Mobilna', 'mcp' => 'MCP', 'cli' => 'CLI/sistem'];

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? 'Nepoznato';
    }

    protected function casts(): array
    {
        return [
            'before_json' => 'array',
            'after_json' => 'array',
            'metadata_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
