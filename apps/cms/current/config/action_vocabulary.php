<?php

/**
 * DES-31: one word per action. New views use the labels in 'standard' (ekavica, latinica). The words in 'replace' are
 * the variants found in the old views; the key is the old label, the value points at the standard key. Not listed on
 * purpose: "Poništi" (also means "undo my input"), "Otkaži" and "Storniraj" (owner decision pending, DES-31 note).
 * Blade use: config('action_vocabulary.standard.apply'). Author: Ald1n <https://ald1n.com>
 */
return [
    'standard' => [
        'apply' => 'Primeni',
        'reset' => 'Resetuj',
        'save' => 'Sačuvaj',
        'cancel' => 'Odustani',
        'confirm' => 'Potvrdi',
        'back' => 'Nazad',
        'edit' => 'Uredi',
        'close' => 'Zatvori',
    ],

    'replace' => [
        'Primijeni' => 'apply',
        'Primeni filtere' => 'apply',
        'Filtriraj' => 'apply',
        'Pretraži' => 'apply',
        'Reset' => 'reset',
        'Resetuj filtere' => 'reset',
        'Poništi filtere' => 'reset',
        'Očisti' => 'reset',
        'Izmeni' => 'edit',
    ],
];
