<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ProductTypePageRenderHotfixContractTest extends TestCase
{
    public function test_controller_prepares_and_passes_ordered_fields(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/Admin/CatalogDictionaryController.php');

        self::assertStringContainsString('$orderedFields = $fields->sortBy', $source);
        self::assertStringContainsString("'orderedFields' => \$orderedFields", $source);
    }

    public function test_blade_partial_has_defensive_collection_fallback(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/resources/views/admin/dictionary/fields.blade.php');

        self::assertStringContainsString('$fields = collect($fields ?? []);', $source);
        self::assertStringContainsString('$orderedFields = collect($orderedFields ?? $fields);', $source);
        self::assertStringNotContainsString('$orderedFields = $fields->sortBy(function', $source);
        self::assertStringContainsString('@foreach($orderedFields as $field)', $source);
    }

    public function test_product_type_page_is_a_compact_list_that_keeps_every_form_field(): void
    {
        $root = dirname(__DIR__, 2);
        $page = (string) file_get_contents($root.'/resources/views/admin/dictionary/product-type.blade.php');

        self::assertFileExists($root.'/public/assets/css/ald1n-admin-type-settings.css');
        self::assertFileExists($root.'/public/assets/js/type-settings.js');
        self::assertStringContainsString('ald1n-admin-type-settings.css', $page);
        self::assertStringContainsString('Napredna pravila tipa', $page);
        self::assertStringContainsString('Pregled forme (', $page);
        self::assertStringContainsString('Dostupna polja (', $page);
        self::assertStringNotContainsString('a1-pc-flow', $page);
        self::assertStringNotContainsString('Od tipa artikla do forme artikla', $page);
        foreach (['name="name"', 'name="slug"', 'name="status"', 'name="sort_order"', 'name="description"', 'name="default_product_status"', 'name="minimum_completeness_percent"', 'name="auto_name_enabled"', 'name="name_template"', 'name="required_core_fields[]"'] as $control) {
            self::assertStringContainsString($control, $page);
        }
        foreach (['enabled', 'sort_order', 'completeness_weight', 'default_value', 'default_detail', 'is_required', 'is_filterable', 'show_in_summary', 'include_in_name'] as $key) {
            self::assertStringContainsString('field_config[{{ $fid }}]['.$key.']', $page);
        }
        foreach (['data-template-field-table', 'data-dictionary-sortable', 'data-reorder-url', 'data-sort-scope="product-type-fields"', 'data-template-field-row', 'data-sort-item', 'data-sort-id', 'data-sort-handle', 'data-sort-edit-start', 'data-sort-edit-finish', 'data-sort-finish-bar'] as $hook) {
            self::assertStringContainsString($hook, $page);
        }
        self::assertStringContainsString('@csrf @method(\'PUT\')', $page);
        self::assertStringContainsString("route('admin.dictionary.update',['product-types',\$item->id])", $page);
    }

    public function test_doctor_renders_every_product_type_form(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/app/Console/Commands/CmsV214DoctorCommand.php');

        self::assertStringContainsString('renderProductTypeFieldForms', $source);
        self::assertStringContainsString("view('admin.dictionary.fields'", $source);
        self::assertStringContainsString("str_contains(\$html, 'template-field-table')", $source);
    }
}
