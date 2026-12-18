<?php

declare(strict_types=1);

namespace App\Mcp;

/**
 * Osnova alata. Alat je samo čitanje dok ne vrati isWrite() = true.
 * Pisanje (kasnije faze) prolazi kroz McpServer: ability mcp:write, config prekidač, dvostepena potvrda i dnevna kapa.
 */
abstract class Tool
{
    abstract public function name(): string;

    abstract public function description(): string;

    /** Gate dozvola koju korisnik mora imati (ista kao u webu i API-ju). */
    abstract public function permission(): string;

    /** @return array<string,mixed> JSON Schema svojstava (bez omotača "type: object"). */
    abstract public function properties(): array;

    abstract public function spec(): FieldSpec;

    /** @param array<string,mixed> $args @return array<string,mixed> */
    abstract public function run(array $args, ToolContext $ctx): array;

    public function isWrite(): bool
    {
        return false;
    }

    /**
     * Samo za alate za pisanje: pregled posljedica prije potvrde.
     * @param array<string,mixed> $args @return array<string,mixed>
     */
    public function preview(array $args, ToolContext $ctx): array
    {
        throw new ToolException('Alat nema pregled posljedica.');
    }

    /** @return array<string,mixed> */
    final public function inputSchema(): array
    {
        $properties = $this->properties();
        if ($this->isWrite()) {
            $properties['confirm_token'] = ['type' => 'string', 'description' => 'Izostavite u prvom pozivu (pregled bez izmjene). U drugom pozivu pošaljite vrijednost iz pregleda uz iste ostale argumente; važi 5 minuta i jednokratna je.'];
        }

        return ['type' => 'object', 'properties' => $properties ?: new \stdClass(), 'additionalProperties' => false];
    }

    /** Servisne greške (409 zastarjeli version, 404, 422, validacija) postaju jasna poruka umjesto interne greške. */
    protected function guarded(\Closure $action): mixed
    {
        try {
            return $action();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new ToolException((string) collect($e->errors())->flatten()->first());
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw new ToolException('Greška '.$e->getStatusCode().': '.($e->getMessage() !== '' ? $e->getMessage() : 'zahtjev odbijen.'));
        }
    }

    // ----- pomoćne funkcije za argumente -----

    /** @param array<string,mixed> $args */
    protected function intArg(array $args, string $key, ?int $default = null, int $min = 1, int $max = PHP_INT_MAX): ?int
    {
        if (!array_key_exists($key, $args) || $args[$key] === null || $args[$key] === '') {
            return $default;
        }
        if (is_string($args[$key]) && ctype_digit($args[$key])) {
            $args[$key] = (int) $args[$key];
        }
        if (!is_int($args[$key]) || $args[$key] < $min || $args[$key] > $max) {
            throw new ToolException('Argument "'.$key.'" mora biti cijeli broj između '.$min.' i '.$max.'.');
        }

        return $args[$key];
    }

    /** @param array<string,mixed> $args */
    protected function stringArg(array $args, string $key, int $maxLength = 100): ?string
    {
        if (!array_key_exists($key, $args) || $args[$key] === null || $args[$key] === '') {
            return null;
        }
        if (!is_string($args[$key])) {
            throw new ToolException('Argument "'.$key.'" mora biti tekst.');
        }
        $value = trim($args[$key]);
        if ($value === '') {
            return null;
        }
        if (mb_strlen($value) > $maxLength) {
            throw new ToolException('Argument "'.$key.'" je predug (najviše '.$maxLength.' znakova).');
        }

        return $value;
    }

    /** @param array<string,mixed> $args @param list<string> $allowed */
    protected function enumArg(array $args, string $key, array $allowed): ?string
    {
        $value = $this->stringArg($args, $key, 50);
        if ($value !== null && !in_array($value, $allowed, true)) {
            throw new ToolException('Argument "'.$key.'" mora biti jedno od: '.implode(', ', $allowed).'.');
        }

        return $value;
    }

    /** @param array<string,mixed> $args */
    protected function dateArg(array $args, string $key): ?string
    {
        $value = $this->stringArg($args, $key, 10);
        if ($value !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new ToolException('Argument "'.$key.'" mora biti datum u obliku GGGG-MM-DD.');
        }

        return $value;
    }

    /** @param array<string,mixed> $args */
    protected function boolArg(array $args, string $key, bool $default = false): bool
    {
        if (!array_key_exists($key, $args) || $args[$key] === null) {
            return $default;
        }
        if (!is_bool($args[$key])) {
            throw new ToolException('Argument "'.$key.'" mora biti true ili false.');
        }

        return $args[$key];
    }

    /** Escape za LIKE da korisnikov tekst ne postane šablon. */
    protected function like(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }

    /** @return array{limit:int,page:int,offset:int} */
    protected function paging(array $args): array
    {
        $max = (int) config('mcp.max_page_size', 50);
        $limit = $this->intArg($args, 'limit', min((int) config('mcp.default_page_size', 25), $max), 1, $max) ?? 25;
        $page = $this->intArg($args, 'page', 1, 1, 10000) ?? 1;

        return ['limit' => $limit, 'page' => $page, 'offset' => ($page - 1) * $limit];
    }

    /** @return array<string,mixed> */
    protected function pagingProperties(): array
    {
        return [
            'page' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Broj stranice, počinje od 1.'],
            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => (int) config('mcp.max_page_size', 50), 'description' => 'Broj redova po stranici.'],
        ];
    }

    /**
     * @param list<array<string,mixed>> $rows redovi, najviše limit + 1 (višak služi samo za has_more)
     * @return array<string,mixed>
     */
    protected function page(array $rows, array $paging, FieldSpec $spec, ToolContext $ctx): array
    {
        $hasMore = count($rows) > $paging['limit'];
        $rows = array_slice($rows, 0, $paging['limit']);

        return [
            'data' => $ctx->redactor->projectMany($rows, $spec),
            'meta' => ['page' => $paging['page'], 'limit' => $paging['limit'], 'count' => count($rows), 'has_more' => $hasMore],
        ];
    }
}
