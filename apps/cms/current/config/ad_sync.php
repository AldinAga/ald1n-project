<?php

declare(strict_types=1);

/**
 * Sinhronizacija oglasa sa partnerskim sajtom. Iskljucena podrazumijevano;
 * dok partnerski API ne postoji, jedini driver je "fake" (samo upis u log).
 * Kljucevi partnera idu iskljucivo u okruzenje servera, nikad u repozitorijum.
 *
 * @author Ald1n <https://ald1n.com>
 */
return [
    'enabled' => filter_var(env('AD_SYNC_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'driver' => (string) env('AD_SYNC_DRIVER', 'fake'),
    'base_url' => (string) env('AD_SYNC_BASE_URL', ''),
    'token' => (string) env('AD_SYNC_TOKEN', ''),
];
