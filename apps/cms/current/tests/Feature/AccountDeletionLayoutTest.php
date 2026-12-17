<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Stranice brisanja naloga nemaju bocnu navigaciju, pa moraju koristiti jednostupcani
 * modifikator; inace se clanak stisne u prvu (260 px) kolonu .legal-shell mreze.
 */
final class AccountDeletionLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_three_views_use_the_single_column_modifier(): void
    {
        foreach (['show', 'result', 'token'] as $view) {
            $src = (string) file_get_contents(resource_path("views/public-shop/account-deletion/{$view}.blade.php"));
            self::assertStringContainsString('<div class="legal-shell legal-shell--single">', $src, $view);
        }
    }

    public function test_rendered_pages_carry_the_modifier(): void
    {
        $this->get('/brisanje-naloga')->assertOk()->assertSee('legal-shell--single', false);
        $this->post('/brisanje-naloga/potvrda', ['token' => str_repeat('a', 80)])
            ->assertOk()->assertSee('legal-shell--single', false);
    }

    public function test_css_defines_single_column_rule_and_keeps_mobile_override(): void
    {
        $css = (string) file_get_contents(public_path('assets/css/ald1n-public-storefront.css'));
        self::assertStringContainsString('.legal-shell--single{grid-template-columns:minmax(0,80ch);justify-content:center}', $css);
        self::assertStringContainsString('.legal-shell,.legal-shell--single{grid-template-columns:minmax(0,1fr)}', $css);
    }
}
