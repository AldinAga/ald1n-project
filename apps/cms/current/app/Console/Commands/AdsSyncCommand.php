<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\AdSync\AdSyncService;
use Illuminate\Console\Command;

/**
 * Priprema (dry-run) ili pokretanje sinhronizacije oglasa sa partnerskim sajtom.
 * Dok je ad_sync.enabled=false, komanda nikad ne salje nista.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdsSyncCommand extends Command
{
    protected $signature = 'ads:sync {--sku= : Jedan artikal po SKU} {--all : Svi artikli iz feeda} {--dry-run : Samo prikazi plan}';

    protected $description = 'Sinhronizuje oglase sa partnerskim sajtom (podrazumijevano samo plan, bez slanja)';

    public function handle(AdSyncService $sync): int
    {
        $sku = trim((string) $this->option('sku'));
        if (($sku === '') === !$this->option('all')) {
            $this->error('Navedi tacno jedno: --sku=SKU ili --all.');

            return self::INVALID;
        }

        $plan = $sync->plan($sku === '' ? null : $sku);
        $dryRun = (bool) $this->option('dry-run') || !(bool) config('ad_sync.enabled', false);
        $this->info(sprintf('%s: %d stavki.', $dryRun ? 'Plan (ništa se ne šalje)' : 'Sinhronizacija', count($plan)));
        foreach ($plan as $step) {
            $this->line($step['action'].' '.$step['externalId']);
        }
        if ($dryRun) {
            return self::SUCCESS;
        }

        $result = $sync->run($plan, $sync->publisher());
        $this->info(sprintf('Gotovo: %d, greške: %d', $result['done'], $result['failed']));
        foreach ($result['errors'] as $error) {
            $this->error($error);
        }

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
