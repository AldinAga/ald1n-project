<?php

declare(strict_types=1);

namespace App\Mcp;

use BackedEnum;
use DateTimeInterface;
use stdClass;

/**
 * Jedino mjesto kroz koje podaci izlaze iz MCP alata (default-deny).
 * Polje koje nije u FieldSpec allowlisti alata ne izlazi, bez obzira šta model ili upit vrate.
 */
final class Redactor
{
    public function __construct(private readonly bool $redactPii)
    {
    }

    public static function fromConfig(): self
    {
        return new self((bool) config('mcp.redact_pii', false));
    }

    public function redactsPii(): bool
    {
        return $this->redactPii;
    }

    /** Oznaka kupca koja ne otkriva ništa: "kupac #123". */
    public static function customerLabel(int|string|null $id): ?string
    {
        return $id === null || $id === '' ? null : 'kupac #'.$id;
    }

    /** @param array<string,mixed>|stdClass $row @return array<string,mixed> */
    public function project(array|stdClass $row, FieldSpec $spec): array
    {
        $row = is_array($row) ? $row : (array) $row;
        $out = [];

        foreach ($spec->safe as $key) {
            if (array_key_exists($key, $row)) {
                $out[$key] = $this->scalar($row[$key]);
            }
        }
        if (!$this->redactPii) {
            foreach ($spec->pii as $key) {
                if (array_key_exists($key, $row)) {
                    $out[$key] = $this->scalar($row[$key]);
                }
            }
        }
        foreach ($spec->text as $key) {
            if (array_key_exists($key, $row)) {
                $out[$key.'_length'] = is_string($row[$key]) ? mb_strlen($row[$key]) : null;
            }
        }
        foreach ($spec->nested as $key => $child) {
            if (!isset($row[$key]) || !is_array($row[$key])) {
                continue;
            }
            $value = $row[$key];
            $out[$key] = array_is_list($value)
                ? array_map(fn ($item): array => $this->project($item, $child), $value)
                : $this->project($value, $child);
        }

        return $this->scrub($out);
    }

    /** @param iterable<array<string,mixed>|stdClass> $rows @return list<array<string,mixed>> */
    public function projectMany(iterable $rows, FieldSpec $spec): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[] = $this->project($row, $spec);
        }

        return $out;
    }

    /** Zadnja linija odbrane: ključ koji liči na tajnu se uklanja i kad bi nekako stigao do izlaza. */
    /** @param array<string,mixed> $data @return array<string,mixed> */
    public function scrub(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && FieldSpec::isSecretKey($key)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->scrub($value) : $value;
        }

        return $clean;
    }

    private function scalar(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
            $value instanceof BackedEnum => $value->value,
            is_scalar($value) || $value === null => $value,
            default => null,
        };
    }
}
