<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PublicReservationExpiryService;
use Illuminate\Console\Command;
use Throwable;

final class ExpirePublicReservationsCommand extends Command
{
    protected $signature = 'app:expire-public-reservations';
    protected $description = 'Otkazuje javne porudžbine kojima je istekla rezervacija lagera (24 h bez uplate i potvrde) i vraća lager.';

    public function handle(PublicReservationExpiryService $expiry): int
    {
        try {
            $count = $expiry->expireDue();
        } catch (Throwable $exception) {
            $this->error('Istek rezervacija nije uspeo: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Istek rezervacija je završen. Otkazano porudžbina: '.$count);

        return self::SUCCESS;
    }
}
