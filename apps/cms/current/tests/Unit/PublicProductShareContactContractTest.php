<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\PublicContactPhone;
use PHPUnit\Framework\TestCase;

final class PublicProductShareContactContractTest extends TestCase
{
    private static function source(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/'.$path);
    }

    public function test_product_page_has_share_metadata_and_contact_links(): void
    {
        $view = self::source('resources/views/public-shop/show.blade.php');
        foreach ([
            '<meta name="description" content="{{ $share[\'description\'] }}">',
            '<link rel="canonical" href="{{ $share[\'url\'] }}">',
            'property="og:title" content="{{ $product[\'name\'] }}"',
            'property="og:description" content="{{ $share[\'description\'] }}"',
            'property="og:image" content="{{ $share[\'image\'] }}"',
            'property="og:url"',
            'property="og:type" content="product"',
            '@if($contact)',
            'href="{{ $contact[\'tel\'] }}" aria-label="Pozovi prodavca: ',
            'href="{{ $contact[\'viber\'] }}" aria-label="Viber poruka prodavcu: ',
        ] as $needle) {
            self::assertStringContainsString($needle, $view);
        }

        $controller = self::source('app/Http/Controllers/PublicShopController.php');
        self::assertStringContainsString("get('documents_company_phone', '')", $controller);
        self::assertStringContainsString("\$base.\$gallery[0]['large']", $controller);
    }

    public function test_phone_links_are_built_only_from_a_usable_number(): void
    {
        self::assertSame([
            'label' => '060/000-001',
            'tel' => 'tel:+38160000001',
            'viber' => 'viber://chat?number=%2B38160000001',
        ], PublicContactPhone::links(' 060/000-001, 011 000 000'));
        self::assertSame('tel:+38160000001', PublicContactPhone::links('+381 (0)60 000 001')['tel'] ?? null);
        self::assertSame('tel:+38160000001', PublicContactPhone::links('00381 60 000001')['tel'] ?? null);
        self::assertNull(PublicContactPhone::links('11000001')['viber'] ?? null);

        foreach (['', '123', 'pozovite nas', '060 000 001" onclick="x', str_repeat('1', 16)] as $bad) {
            self::assertNull(PublicContactPhone::links($bad), $bad);
        }
    }
}
