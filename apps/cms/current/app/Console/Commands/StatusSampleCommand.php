<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PublicStatusService;
use Illuminate\Console\Command;

/** @author Ald1n <https://ald1n.com> */
final class StatusSampleCommand extends Command
{
    protected $signature = 'app:status-sample';

    protected $description = 'Zabilježi uzorak za istoriju javne status stranice';

    public function handle(PublicStatusService $status): int
    {
        $status->record();
        $this->info('PASS Uzorak stanja zabilježen.');

        return self::SUCCESS;
    }
}
