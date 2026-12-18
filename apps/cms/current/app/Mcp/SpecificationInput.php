<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Models\ProductType;
use App\Models\SpecificationField;
use App\Models\SpecificationOption;
use App\Services\StorageSpecificationService;
use Illuminate\Support\Facades\DB;

/**
 * Preslikava MCP argumenta "specifications" (naziv polja: vrijednost) na polja tipa artikla, uz ista pravila
 * kao web forma (ProductRequest). Koriste ga product_create i product_specifications_set.
 *
 * Diskovi: polje sa redovima (npr. "Tip diska") prima red ili niz redova {type, capacity_gb, display_unit} ili tekst
 * poput "NVMe SSD 512 GB + HDD 1 TB". Izvedeno polje ukupnog kapaciteta se ne zadaje: računa se iz redova, kao u adminu.
 */
final class SpecificationInput
{
    /**
     * @param array<int,string> $existing postojeće vrijednosti artikla (field_id => tekst) za provjeru zavisnih polja pri izmjeni
     * @return array{values:array<int,string>,structured:array<int,list<array<string,mixed>>>,clear:list<int>,shown:array<string,mixed>}
     */
    public function map(?ProductType $type, mixed $input, bool $update = false, array $existing = []): array
    {
        $result = ['values' => [], 'structured' => [], 'clear' => [], 'shown' => []];
        if ($input === null || $input === [] || $input === '') {
            return $result;
        }
        if (!is_array($input) || array_is_list($input)) {
            throw new ToolException('Argument "specifications" mora biti objekat naziv polja: vrijednost.');
        }
        if ($type === null) {
            throw new ToolException('Novi tip artikla nema polja specifikacija: izostavite specifications ili ih upišite u opis.');
        }

        $byKey = [];
        foreach ($type->fields as $field) {
            $byKey[CatalogTaxonomy::norm((string) $field->name)] = $field;
            $byKey[CatalogTaxonomy::norm((string) $field->slug)] ??= $field;
        }
        foreach ($input as $key => $raw) {
            $field = $byKey[CatalogTaxonomy::norm((string) $key)] ?? null;
            if ($field === null) {
                $available = $type->fields->pluck('name')->take(40)->implode(', ');
                throw new ToolException('Specifikacija "'.mb_substr((string) $key, 0, 80).'" ne postoji za tip "'.$type->name.'". Dostupna polja: '.($available !== '' ? $available : 'nema').'.');
            }
            $id = (int) $field->id;

            if ($update && $raw === null) {
                if ($field->isDerivedStorageTotalField()) {
                    throw new ToolException($this->derivedMessage($field, $type));
                }
                $result['clear'][] = $id;
                $result['shown'][(string) $field->name] = null;
                foreach ($this->derivedTotals($type, $field) as $total) {
                    $result['clear'][] = (int) $total->id;
                    $result['shown'][(string) $total->name] = null;
                }
                continue;
            }
            $isDisk = $field->isRepeatableStorageField() || $field->isDerivedStorageTotalField() || $field->isStorageComponentsField();
            if (!$update && !is_scalar($raw)) {
                throw new ToolException('Specifikacija "'.$field->name.'" mora biti tekst, broj ili true/false.');
            }
            if ($isDisk && !$update) {
                throw new ToolException('Polje "'.$field->name.'" (diskovi) nije podržano kroz MCP; upišite ga u opis ili u administraciji.');
            }
            if ($field->isDerivedStorageTotalField()) {
                throw new ToolException($this->derivedMessage($field, $type));
            }
            if ($field->isRepeatableStorageField()) {
                $rows = $this->storageRows($field, $raw);
                $storage = app(StorageSpecificationService::class);
                $result['values'][$id] = $storage->displayRows($rows);
                $result['structured'][$id] = $rows;
                $result['shown'][(string) $field->name] = $result['values'][$id];
                foreach ($this->derivedTotals($type, $field) as $total) {
                    $result['values'][(int) $total->id] = (string) $storage->totalCapacity($rows);
                    $result['shown'][(string) $total->name] = $storage->totalCapacity($rows);
                }
                continue;
            }
            if (!is_scalar($raw)) {
                throw new ToolException('Specifikacija "'.$field->name.'" mora biti tekst, broj ili true/false.');
            }
            $result['values'][$id] = $this->fieldValue($field, $raw);
            $result['shown'][(string) $field->name] = $result['values'][$id];
        }

        $this->assertDependencies($type, $result['values'], $result['clear'], $existing);

        return $result;
    }

    /** @return list<SpecificationField> izvedena polja ukupnog kapaciteta vezana za ovo polje diskova */
    private function derivedTotals(ProductType $type, SpecificationField $source): array
    {
        return $type->fields->filter(static fn (SpecificationField $f): bool => $f->isDerivedStorageTotalField() && (int) $f->storage_source_field_id === (int) $source->id)->values()->all();
    }

    private function derivedMessage(SpecificationField $total, ProductType $type): string
    {
        $source = $type->fields->first(static fn (SpecificationField $f): bool => (int) $f->id === (int) $total->storage_source_field_id);

        return 'Polje "'.$total->name.'" se izračunava iz redova diskova i ne zadaje se ručno; zadajte polje "'.($source->name ?? 'Tip diska').'" (npr. [{"type": "NVMe SSD", "capacity_gb": 512}]).';
    }

    /**
     * @return list<array{type:string,capacity_gb:?int,display_unit:string}>
     */
    private function storageRows(SpecificationField $field, mixed $raw): array
    {
        $storage = app(StorageSpecificationService::class);
        $label = 'Specifikacija "'.$field->name.'"';
        if (is_string($raw)) {
            $rows = $storage->parseLegacyText($raw);
        } elseif (is_array($raw)) {
            $list = array_is_list($raw) ? $raw : [$raw];
            if (count($list) > 8) {
                throw new ToolException($label.': najviše 8 diskova.');
            }
            $rows = [];
            foreach ($list as $index => $row) {
                if (!is_array($row) || array_is_list($row)) {
                    throw new ToolException($label.': disk '.($index + 1).' mora biti objekat {type, capacity_gb, display_unit}.');
                }
                if ($unknown = array_diff(array_keys($row), ['type', 'capacity_gb', 'display_unit'])) {
                    throw new ToolException($label.': disk '.($index + 1).' ima nepoznato polje "'.(string) reset($unknown).'".');
                }
                $capacity = $row['capacity_gb'] ?? null;
                if ($capacity !== null && $capacity !== '' && (!(is_int($capacity) || (is_string($capacity) && ctype_digit($capacity))) || (int) $capacity > 10000000 || (int) $capacity < 0)) {
                    throw new ToolException($label.': kapacitet diska '.($index + 1).' mora biti cijeli broj GB (0 do 10000000).');
                }
                if (isset($row['display_unit']) && !in_array(strtoupper((string) $row['display_unit']), ['GB', 'TB'], true)) {
                    throw new ToolException($label.': display_unit mora biti GB ili TB.');
                }
                if (isset($row['type']) && !is_string($row['type'])) {
                    throw new ToolException($label.': type diska '.($index + 1).' mora biti tekst.');
                }
                $rows[] = $row;
            }
            $rows = $storage->normalizeRows($rows);
        } else {
            throw new ToolException($label.': očekuje se tekst (npr. "NVMe SSD 512 GB") ili niz diskova.');
        }
        if ($rows === []) {
            throw new ToolException($label.': nijedan disk nije zadat (za brisanje pošaljite null).');
        }

        $options = $field->data_type === 'select' ? $field->options : collect();
        foreach ($rows as $index => $row) {
            if (trim($row['type']) === '') {
                throw new ToolException($label.': disk '.($index + 1).' nema tip.');
            }
            if ($options->isNotEmpty()) {
                $rows[$index]['type'] = $this->matchOption($field, $options, $row['type']);
            }
        }

        return $rows;
    }

    /** @param \Illuminate\Support\Collection<int,SpecificationOption> $options */
    private function matchOption(SpecificationField $field, $options, string $text): string
    {
        $key = CatalogTaxonomy::norm($text);
        $option = $options->first(static fn (SpecificationOption $o): bool => (string) $o->value === $text)
            ?? $options->first(static fn (SpecificationOption $o): bool => CatalogTaxonomy::norm((string) $o->value) === $key || CatalogTaxonomy::norm((string) $o->label) === $key);
        if ($option === null) {
            throw new ToolException('Specifikacija "'.$field->name.'": vrijednost nije među ponuđenim ('.$options->pluck('value')->take(25)->implode(', ').').');
        }

        return (string) $option->value;
    }

    /**
     * Zavisna polja (npr. porodica pa model procesora): ista pravila kao ProductRequest.
     * Provjerava se svako zavisno polje čija je vrijednost ili čiji je roditelj poslat u ovom pozivu.
     *
     * @param array<int,string> $values @param list<int> $clear @param array<int,string> $existing
     */
    private function assertDependencies(ProductType $type, array $values, array $clear, array $existing): void
    {
        $effective = array_replace($existing, $values);
        foreach ($clear as $id) {
            unset($effective[$id]);
        }
        foreach ($type->fields as $field) {
            if ($field->data_type !== 'select' || $field->parent_field_id === null || $field->options->isEmpty()) {
                continue;
            }
            $touched = isset($values[(int) $field->id]) || isset($values[(int) $field->parent_field_id]) || in_array((int) $field->parent_field_id, $clear, true);
            $value = $effective[(int) $field->id] ?? null;
            if (!$touched || $value === null) {
                continue;
            }
            $parentValue = $effective[(int) $field->parent_field_id] ?? null;
            $parentOption = $parentValue === null ? null : SpecificationOption::query()->where('field_id', $field->parent_field_id)->where('status', 'active')->where('value', $parentValue)->value('id');
            $childOption = $field->options->first(static fn (SpecificationOption $o): bool => (string) $o->value === $value)?->id;
            if ($parentOption === null || $childOption === null || !DB::table('specification_option_dependencies')->where('parent_option_id', $parentOption)->where('child_option_id', $childOption)->exists()) {
                throw new ToolException('Specifikacija "'.$field->name.'": vrijednost nije povezana sa izborom roditeljskog polja (zadajte i njega).');
            }
        }
    }

    private function fieldValue(SpecificationField $field, bool|int|float|string $raw): string
    {
        $text = is_bool($raw) ? ($raw ? '1' : '0') : trim((string) $raw);
        if ($text === '') {
            throw new ToolException('Specifikacija "'.$field->name.'" je prazna.');
        }
        switch ((string) $field->data_type) {
            case 'integer':
            case 'decimal':
                $number = str_replace(',', '.', $text);
                if (!is_numeric($number) || ($field->requiresWholeGigabytes() && preg_match('/^\d+$/', $number) !== 1) || ((string) $field->data_type === 'integer' && preg_match('/^-?\d+$/', $number) !== 1)) {
                    throw new ToolException('Specifikacija "'.$field->name.'" mora biti '.((string) $field->data_type === 'integer' || $field->requiresWholeGigabytes() ? 'cijeli broj.' : 'broj.'));
                }
                if (($field->min_value !== null && (float) $number < (float) $field->min_value) || ($field->max_value !== null && (float) $number > (float) $field->max_value)) {
                    throw new ToolException('Specifikacija "'.$field->name.'" je izvan dozvoljenog raspona.');
                }

                return $number;
            case 'boolean':
                $yes = ['1', 'true', 'da', 'yes'];
                $no = ['0', 'false', 'ne', 'no'];
                if (in_array(mb_strtolower($text), $yes, true)) {
                    return '1';
                }
                if (in_array(mb_strtolower($text), $no, true)) {
                    return '0';
                }
                throw new ToolException('Specifikacija "'.$field->name.'" mora biti true ili false.');
            case 'select':
                if ($field->options->isEmpty()) {
                    return mb_substr($text, 0, 1000);
                }

                return $this->matchOption($field, $field->options, $text);
            default:
                return mb_substr($text, 0, 1000);
        }
    }
}
