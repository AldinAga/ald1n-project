<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mcp\McpTokenService;
use App\Models\User;
use Illuminate\Console\Command;

/** Opoziva MCP tokene (sve, po korisniku ili po ID-u). Obični API tokeni se ne diraju. */
final class McpRevokeCommand extends Command
{
    protected $signature = 'mcp:revoke {--all : Opozovi sve MCP tokene} {--email= : Opozovi MCP tokene jednog korisnika} {--id= : Opozovi jedan MCP token po ID-u}';

    protected $description = 'Opoziva MCP tokene (naziv počinje sa "mcp:").';

    public function handle(McpTokenService $tokens): int
    {
        $email = $this->option('email');
        $id = $this->option('id');
        if (!$this->option('all') && !is_string($email) && !is_numeric($id)) {
            $this->error('Navedite --all, --email=... ili --id=...');

            return self::FAILURE;
        }

        $user = null;
        if (is_string($email) && $email !== '') {
            $user = User::query()->where('email', $email)->first();
            if ($user === null) {
                $this->error('Korisnik nije pronađen.');

                return self::FAILURE;
            }
        }

        $count = $tokens->revoke($user, is_numeric($id) ? (int) $id : null);
        $this->info('Opozvano MCP tokena: '.$count);

        return self::SUCCESS;
    }
}
