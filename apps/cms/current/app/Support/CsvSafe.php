<?php

declare(strict_types=1);

namespace App\Support;

/** Formula-injection guard for CSV exports (Excel, LibreOffice, Sheets). */
final class CsvSafe
{
    /**
     * Text starting with = + - @ tab or CR gets a leading apostrophe. Non-strings (int, float, null)
     * and plain negative decimals such as "-123.45" or "-1,50" (formatted money) stay untouched.
     */
    public static function cell(mixed $value): mixed
    {
        if (!is_string($value) || $value === '' || !str_contains("=+-@\t\r", $value[0])) {
            return $value;
        }

        return preg_match('/^-\d+(?:[.,]\d+)?$/', $value) === 1 ? $value : "'".$value;
    }

    /**
     * @param array<array-key,mixed> $row
     * @return array<array-key,mixed>
     */
    public static function row(array $row): array
    {
        return array_map(static fn (mixed $v): mixed => self::cell($v), $row);
    }
}
