<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/** Kontekst jednog poziva alata. */
final class ToolContext
{
    public function __construct(
        public readonly User $user,
        public readonly PersonalAccessToken $token,
        public readonly Redactor $redactor,
    ) {
    }
}
