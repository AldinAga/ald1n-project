<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mcp\McpTokenService;
use App\Models\User;
use Illuminate\Console\Command;
use InvalidArgumentException;

/** Izdaje MCP token SuperAdministratoru. Token se ispisuje JEDNOM na ekranu i nigdje se ne bilježi. */
final class McpTokenCommand extends Command
{
    protected $signature = 'mcp:token {email : E-mail SuperAdministratora} {--label=claude : Oznaka klijenta (npr. desktop, telefon)} {--days= : Rok u danima (default iz mcp.token_ttl_days)} {--write : Dodaje sposobnost mcp:write (pisanje artikala uz dvostepenu potvrdu)}';

    protected $description = 'Izdaje MCP token (podrazumijevano samo čitanje) SuperAdministratoru; ispisuje ga jednom.';

    public function handle(McpTokenService $tokens): int
    {
        $user = User::query()->where('email', (string) $this->argument('email'))->first();
        if ($user === null) {
            $this->error('Korisnik nije pronađen.');

            return self::FAILURE;
        }

        $days = $this->option('days');
        try {
            $new = $tokens->issue($user, (string) $this->option('label'), is_numeric($days) ? (int) $days : null, (bool) $this->option('write'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        // Namjerno $this->line i bez Log/audit zapisa: token se vidi samo ovdje i samo sada.
        $this->line('MCP token (sačuvajte ga sada, ne može se ponovo prikazati):');
        $this->line($new->plainTextToken);
        $this->line('Važi do: '.$new->accessToken->expires_at?->format('d.m.Y H:i'));
        $this->line('Sposobnosti: '.implode(', ', (array) $new->accessToken->abilities));

        return self::SUCCESS;
    }
}
