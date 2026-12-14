<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CorrelatedSpecificationUiContractTest extends TestCase
{
    /** A3: the catalog sidebar sits outside the filter form, so every control of the partial can bind to it with form="". */
    public function test_filter_partial_binds_every_control_to_the_optional_form_and_the_script_scopes_by_container(): void
    {
        $root = dirname(__DIR__, 2);
        $partial = (string) file_get_contents($root.'/resources/views/partials/correlated-specification-filters.blade.php');
        $script = (string) file_get_contents($root.'/resources/views/partials/correlated-specification-filter-script.blade.php');

        self::assertStringContainsString('$formId = $formId ?? null;', $partial);
        // select, boolean select, range min and max, text value, detail input.
        self::assertSame(6, substr_count($partial, '@if($formId) form="{{ $formId }}"@endif'));
        self::assertSame(6, substr_count($partial, 'name="spec_'), 'every named control needs the form binding');
        self::assertSame(6, preg_match_all('/name="spec_[a-z]+\[\{\{ \$field->id \}\}\]"@if\(\$formId\) form=/', $partial));
        self::assertStringContainsString("document.querySelectorAll('[data-correlated-spec-filter-form]')", $script);
        self::assertStringContainsString('form.querySelector(', $script);

        $adminList = (string) file_get_contents($root.'/resources/views/admin/products/index.blade.php');
        self::assertStringContainsString("@include('partials.correlated-specification-filters', ['filterFields' => \$filterFields])", $adminList);
    }

    public function test_catalog_forms_filter_brand_lines_and_dependent_options(): void
    {
        $root = dirname(__DIR__, 2);
        $form = (string) file_get_contents($root.'/resources/views/admin/products/form.blade.php');
        $dictionary = (string) file_get_contents($root.'/resources/views/admin/dictionary/fields.blade.php');
        $request = (string) file_get_contents($root.'/app/Http/Requests/ProductRequest.php');
        $service = (string) file_get_contents($root.'/app/Services/SpecificationDependencyService.php');
        $css = (string) file_get_contents($root.'/public/assets/css/ald1n-admin-products.css');

        self::assertStringContainsString('data-brand-select', $form);
        self::assertStringContainsString('data-line-select', $form);
        self::assertStringContainsString('data-parent-option-ids', $form);
        self::assertStringContainsString('spec_details[', $form);
        self::assertStringContainsString('refreshDependencies', $form);
        self::assertStringContainsString('is-dependency-empty', $form);
        self::assertStringContainsString('dependency_map_text', $dictionary);
        self::assertStringContainsString('Izabrana linija ne pripada izabranom brendu.', $request);
        self::assertStringContainsString('Izabrana opcija nije povezana sa roditeljskim izborom.', $request);
        self::assertStringContainsString('assertNoCycle', $service);
        self::assertStringContainsString('clearParentDependenciesForField', $service);
        self::assertStringContainsString('.a1-pc-specfield.is-dependency-empty{display:none}', $css);
    }
}
