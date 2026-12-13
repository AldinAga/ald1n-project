<?php

declare(strict_types=1);

/**
 * Brisanje naloga: jedno mesto za rok mirovanja. Važi i za samouslužno i za
 * administratorsko brisanje, kao i za tekstove u e-pošti, aplikaciji i na
 * stranici /brisanje-naloga. Zahtevi već zakazani pre promene zadržavaju svoj rok.
 *
 * @author Ald1n <https://ald1n.com>
 */
return [
    'grace_days' => max(1, (int) env('ACCOUNT_DELETION_GRACE_DAYS', 30)),
];
