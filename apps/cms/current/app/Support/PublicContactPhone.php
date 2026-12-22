<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Call and Viber links from the free-text company phone (PDF settings).
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PublicContactPhone
{
    /** @return array{label:string,tel:string,viber:?string}|null Null when the text is not a usable number. */
    public static function links(string $raw): ?array
    {
        // Only the first number when several are listed.
        $label = trim(preg_split('/[,;]/', $raw)[0]);
        if (preg_match('~^\+?[0-9 ()./-]+$~D', $label) !== 1) {
            return null;
        }
        $number = (string) preg_replace('/[^0-9+]/', '', str_replace('(0)', '', $label));
        $digits = strlen(ltrim($number, '+'));
        if ($digits < 6 || $digits > 15) {
            return null;
        }
        // Viber needs the international form; a leading single 0 is a Serbian national number.
        $international = match (true) {
            str_starts_with($number, '+') => $number,
            str_starts_with($number, '00') => '+'.substr($number, 2),
            str_starts_with($number, '0') => '+381'.substr($number, 1),
            default => null,
        };

        return [
            'label' => $label,
            'tel' => 'tel:'.($international ?? $number),
            'viber' => $international === null ? null : 'viber://chat?number='.rawurlencode($international),
        ];
    }
}
