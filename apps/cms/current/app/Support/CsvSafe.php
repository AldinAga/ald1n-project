<?php

declare(strict_types=1);

namespace App\Support;

/** Formula-injection guard for CSV exports (Excel, LibreOffice, Sheets). */
final class CsvSafe
{
    /** Leading characters spreadsheets skip before reading a formula: whitespace, NBSP, zero-width space, BOM. */
    private const SKIPPED = '/^[\s\x{00A0}\x{200B}\x{FEFF}]+/u';

    /** ASCII and full-width triggers plus the unicode minus. */
    private const TRIGGER = '/^[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}\x{2212}]/u';

    /** Plain negative amounts: -123.45, -1,50, -1.234,50, -1,234.50, -1 234,50, -.5 (D: no trailing newline). */
    private const NEGATIVE_AMOUNT = '/^-(?:(?:\d+|\d{1,3}(?:[ ,.\x{00A0}\x{202F}]\d{3})+)(?:[.,]\d+)?|[.,]\d+)$/Du';

    /**
     * Text that a spreadsheet could read as a formula (after skipping leading blanks) gets a leading
     * apostrophe. Non-strings (int, float, null) and plain negative amounts stay untouched.
     */
    public static function cell(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        if (preg_match(self::NEGATIVE_AMOUNT, $value) === 1) {
            return $value;
        }
        if ($value[0] === "\t" || $value[0] === "\r") {
            return "'".$value;
        }
        $stripped = preg_replace(self::SKIPPED, '', $value);
        // null: invalid UTF-8, cannot be inspected safely.
        if ($stripped === null || preg_match(self::TRIGGER, $stripped) === 1 || preg_match('/^[=+\-@]/', $stripped) === 1) {
            return "'".$value;
        }

        return $value;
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
