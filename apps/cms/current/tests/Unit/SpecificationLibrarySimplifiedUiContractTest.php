<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * @author Ald1n <https://ald1n.com>
 */
final class SpecificationLibrarySimplifiedUiContractTest extends TestCase
{
    private function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/'.$path);
    }

    public function test_every_specification_field_input_name_is_still_posted(): void
    {
        $fields = $this->source('resources/views/admin/dictionary/fields.blade.php');

        foreach (['name', 'slug', 'status', 'sort_order', 'data_type', 'filter_type', 'unit', 'placeholder', 'min_value', 'max_value', 'options_text', 'parent_field_id', 'detail_input_enabled', 'detail_label', 'detail_placeholder', 'dependency_map_text', 'help_text'] as $name) {
            self::assertStringContainsString('name="'.$name.'"', $fields, $name);
        }

        foreach (['Osnovno', 'Filter i prikaz', 'Opcije i veze', 'Napredno'] as $group) {
            self::assertStringContainsString($group, $fields);
        }
    }

    public function test_library_page_uses_collapsed_rows_instead_of_the_four_step_banner(): void
    {
        $index = $this->source('resources/views/admin/dictionary/index.blade.php');

        self::assertStringNotContainsString('a1-pc-flow', $index);
        self::assertStringNotContainsString('Definiši polje', $index);
        self::assertStringContainsString('+ Novo polje', $index);
        self::assertStringContainsString('a1-sl-row', $index);
        self::assertStringContainsString('Opasna zona', $index);
        self::assertStringContainsString('Trajno brisanje', $index);
        self::assertStringContainsString('confirm_name', $index);
        self::assertStringContainsString('data-spec-library-search', $index);
        self::assertStringContainsString('data-spec-library-filter="inactive"', $index);
        self::assertStringContainsString('data-sort-handle', $index);
        self::assertStringContainsString('ald1n-admin-spec-library.css', $index);
        self::assertStringNotContainsString('<details class="a1-acc a1-sl-row" open', $index);
        self::assertFileExists(dirname(__DIR__, 2).'/public/assets/css/ald1n-admin-spec-library.css');
    }

    public function test_library_search_matches_only_field_name_and_slug(): void
    {
        $index = $this->source('resources/views/admin/dictionary/index.blade.php');

        // Kartica sadrži select "Zavisi od polja" sa nazivima svih polja, pa pretraga ne smije čitati cijeli tekst reda.
        self::assertStringNotContainsString('row.textContent', $index);
        self::assertStringNotContainsString('row.innerText', $index);
        self::assertStringContainsString('row.dataset.searchName', $index);
        self::assertStringContainsString('row.dataset.searchSlug', $index);
        self::assertMatchesRegularExpression('/<article class="a1-sl-item"[^\n]*? data-search-name="\{\{ \$item->name \}\}" data-search-slug="\{\{ \$item->slug \}\}">/', $index);
    }
}
