<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\McpServer;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductLine;
use App\Models\ProductType;
use App\Models\SpecificationField;
use App\Models\StockMovement;
use App\Services\ProductTypeCategoryService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImageFixtures;
use Tests\Support\McpFixtures;
use Tests\TestCase;

/** Faza 4: product_create i product_images_add (dvostepena potvrda, taksonomija, slike, SSRF, audit). */
final class McpProductCreateTest extends TestCase
{
    use ImageFixtures;
    use McpFixtures;
    use RefreshDatabase;

    private string $token = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false, 'mcp.write_enabled' => true]);
        $this->seedMcpFixture();
        $this->token = $this->super->createToken('mcp:pisanje', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
    }

    // ----- pomoćne funkcije -----

    /** @return array{type:ProductType,brand:Brand,line:?ProductLine} */
    private function taxonomy(string $type = 'Laptopovi', string $brand = 'HP', ?string $line = null): array
    {
        $typeRow = ProductType::query()->create(['name' => $type, 'slug' => Str::slug($type), 'status' => 'active']);
        app(ProductTypeCategoryService::class)->ensureForType($typeRow);
        $brandRow = Brand::query()->create(['name' => $brand, 'slug' => Str::slug($brand), 'status' => 'active']);
        DB::table('brand_product_type')->insert(['brand_id' => $brandRow->id, 'product_type_id' => $typeRow->id]);
        $lineRow = null;
        if ($line !== null) {
            $lineRow = ProductLine::query()->create(['brand_id' => $brandRow->id, 'name' => $line, 'slug' => Str::slug($line), 'status' => 'active']);
            DB::table('product_line_product_type')->insert(['product_line_id' => $lineRow->id, 'product_type_id' => $typeRow->id]);
        }

        return ['type' => $typeRow, 'brand' => $brandRow, 'line' => $lineRow];
    }

    private function jpeg64(int $w = 40, int $h = 30): string
    {
        return base64_encode($this->plainJpeg($w, $h));
    }

    /** @return array<string,mixed> */
    private function args(array $extra = []): array
    {
        return array_merge([
            'name' => 'HP EliteBook 840 G9', 'brand' => 'HP', 'product_type' => 'Laptopovi', 'price_amount' => 1200, 'price_currency' => 'EUR',
            'description' => 'Poslovni laptop.', 'stock_quantity' => 5, 'images' => [['base64' => $this->jpeg64(), 'alt' => 'Prednja strana']],
        ], $extra);
    }

    private function preview(array $args, string $tool = 'product_create'): TestResponse
    {
        return $this->callTool($this->token, $tool, $args)->assertOk();
    }

    /** Pregled pa potvrda; vraća odgovor potvrde. */
    private function createConfirmed(array $args, string $tool = 'product_create'): TestResponse
    {
        $confirm = $this->preview($args, $tool)->json('result.structuredContent.confirm_token');
        self::assertNotEmpty($confirm);

        return $this->callTool($this->token, $tool, $args + ['confirm_token' => $confirm])->assertOk();
    }

    private function error(TestResponse $r): string
    {
        self::assertTrue($r->json('result.isError'), 'očekivana greška, dobijeno: '.$r->getContent());

        return (string) $r->json('result.structuredContent.error');
    }

    private function assertNothingCreated(int $products, int $brands): void
    {
        self::assertSame($products, Product::query()->count());
        self::assertSame($brands, Brand::query()->count());
        self::assertSame([], Storage::disk('public')->allFiles('products'));
    }

    // ----- uspješno kreiranje -----

    public function test_creates_product_with_existing_brand_line_and_type_and_audits_with_channel_mcp(): void
    {
        $tax = $this->taxonomy('Laptopovi', 'HP', 'EliteBook');
        $args = $this->args(['product_line' => 'EliteBook', 'model' => '840 G9', 'sku' => 'hp-840-g9']);
        $before = [Product::query()->count(), Brand::query()->count(), ProductLine::query()->count(), ProductType::query()->count()];

        $first = $this->preview($args);
        self::assertTrue($first->json('result.structuredContent.requires_confirmation'));
        self::assertContains('postojeći brend: HP', $first->json('result.structuredContent.preview.will_create'));
        self::assertSame('active', $first->json('result.structuredContent.preview.product.status'));
        self::assertSame($before[0], Product::query()->count()); // pregled ne mijenja ništa

        $done = $this->callTool($this->token, 'product_create', $args + ['confirm_token' => $first->json('result.structuredContent.confirm_token')])->assertOk();
        self::assertFalse($done->json('result.isError'), $done->getContent());

        $product = Product::query()->findOrFail($done->json('result.structuredContent.data.product.id'));
        self::assertSame('HP-840-G9', $product->sku);
        self::assertSame((int) $tax['brand']->id, (int) $product->brand_id);
        self::assertSame((int) $tax['line']->id, (int) $product->product_line_id);
        self::assertSame((int) $tax['type']->id, (int) $product->product_type_id);
        self::assertSame('active', $product->status);
        self::assertSame(5, (int) $product->stock_quantity);
        self::assertSame('1200.00', (string) $product->price_amount);
        self::assertSame(1, $product->images()->count());
        self::assertTrue((bool) $product->images()->first()->is_primary);
        self::assertSame([$before[1], $before[2], $before[3]], [Brand::query()->count(), ProductLine::query()->count(), ProductType::query()->count()]);
        self::assertTrue(StockMovement::query()->where('product_id', $product->id)->where('source', 'product_creation')->exists());

        $audit = AuditLog::query()->where('action', 'product.created')->latest('id')->firstOrFail();
        self::assertSame('mcp', $audit->channel);
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.images.uploaded')->latest('id')->firstOrFail()->channel);
        // Dnevnik poziva ne nosi base64 slike ni confirm_token.
        $call = AuditLog::query()->where('action', 'mcp.tool_call')->latest('id')->firstOrFail();
        self::assertStringNotContainsString(substr($args['images'][0]['base64'], 0, 60), json_encode($call->metadata_json));
        self::assertSame('[REDACTED]', $call->metadata_json['arguments']['confirm_token']);
    }

    public function test_generates_sku_when_not_given_and_allows_similar_name(): void
    {
        $this->taxonomy();
        $done = $this->createConfirmed($this->args(['name' => $this->product->name]));

        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertMatchesRegularExpression('/^HP-\d{6}$/', (string) $done->json('result.structuredContent.data.product.sku'));
        self::assertSame(2, Product::query()->where('name', $this->product->name)->count());
    }

    // ----- taksonomija -----

    public function test_creates_new_brand_line_and_type_in_one_confirmation_and_says_so_in_preview(): void
    {
        $brands = Brand::query()->count();
        $args = $this->args(['brand' => 'Acme Tech', 'product_line' => 'Falcon', 'product_type' => 'Nova Kategorija']);

        $preview = $this->preview($args);
        $lines = $preview->json('result.structuredContent.preview.will_create');
        self::assertTrue((bool) array_filter($lines, static fn ($l) => str_starts_with($l, 'novi brend: Acme Tech')));
        self::assertTrue((bool) array_filter($lines, static fn ($l) => str_starts_with($l, 'nova serija: Falcon')));
        self::assertTrue((bool) array_filter($lines, static fn ($l) => str_starts_with($l, 'nova kategorija')));
        self::assertSame($brands, Brand::query()->count());
        self::assertFalse(ProductType::query()->where('name', 'Nova Kategorija')->exists());

        $confirm = $preview->json('result.structuredContent.confirm_token');
        $done = $this->callTool($this->token, 'product_create', $args + ['confirm_token' => $confirm])->assertOk();
        self::assertFalse($done->json('result.isError'), $done->getContent());

        $brand = Brand::query()->where('name', 'Acme Tech')->firstOrFail();
        $type = ProductType::query()->where('name', 'Nova Kategorija')->firstOrFail();
        $line = ProductLine::query()->where('name', 'Falcon')->where('brand_id', $brand->id)->firstOrFail();
        self::assertNotNull($type->category_id);
        self::assertTrue(DB::table('brand_product_type')->where('brand_id', $brand->id)->where('product_type_id', $type->id)->exists());
        self::assertTrue(DB::table('product_line_product_type')->where('product_line_id', $line->id)->where('product_type_id', $type->id)->exists());
        $product = Product::query()->findOrFail($done->json('result.structuredContent.data.product.id'));
        self::assertSame([(int) $brand->id, (int) $line->id, (int) $type->id], [(int) $product->brand_id, (int) $product->product_line_id, (int) $product->product_type_id]);
        self::assertSame([(int) $type->category_id], $product->categories()->pluck('categories.id')->map(fn ($i) => (int) $i)->all());

        foreach (['catalog.brand.created', 'catalog.line.created', 'catalog.dictionary.created', 'product.created'] as $action) {
            self::assertSame('mcp', AuditLog::query()->where('action', $action)->latest('id')->firstOrFail()->channel, $action);
        }
    }

    public function test_spelling_variants_do_not_create_duplicate_brand_line_or_type(): void
    {
        $tax = $this->taxonomy('Laptopovi', 'HP', 'Elite Book');
        $brands = Brand::query()->count();
        $lines = ProductLine::query()->count();
        $types = ProductType::query()->count();

        foreach ([['hp', 'EliteBook', 'laptopovi'], ['H.P.', 'ELITE  BOOK', ' LAPTOPOVI ']] as $i => [$brand, $line, $type]) {
            $done = $this->createConfirmed($this->args(['brand' => $brand, 'product_line' => $line, 'product_type' => $type, 'name' => 'Varijanta '.$i]));
            self::assertFalse($done->json('result.isError'), $done->getContent());
            $product = Product::query()->findOrFail($done->json('result.structuredContent.data.product.id'));
            self::assertSame([(int) $tax['brand']->id, (int) $tax['line']->id, (int) $tax['type']->id], [(int) $product->brand_id, (int) $product->product_line_id, (int) $product->product_type_id]);
        }
        self::assertSame([$brands, $lines, $types], [Brand::query()->count(), ProductLine::query()->count(), ProductType::query()->count()]);
    }

    public function test_diacritics_are_ignored_when_matching(): void
    {
        $tax = $this->taxonomy('Računari', 'Šenk', null);
        $done = $this->createConfirmed($this->args(['brand' => 'senk', 'product_type' => 'RACUNARI']));

        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertSame(1, Brand::query()->where('name', 'like', '%enk')->count());
        self::assertSame((int) $tax['brand']->id, (int) Product::query()->latest('id')->firstOrFail()->brand_id);
    }

    public function test_existing_brand_is_linked_to_a_new_type_without_duplicating(): void
    {
        $tax = $this->taxonomy('Laptopovi', 'HP');
        $done = $this->createConfirmed($this->args(['product_type' => 'Monitori', 'product_line' => 'Z-Series']));

        self::assertFalse($done->json('result.isError'), $done->getContent());
        $type = ProductType::query()->where('name', 'Monitori')->firstOrFail();
        self::assertSame(1, Brand::query()->where('name', 'HP')->count());
        self::assertTrue(DB::table('brand_product_type')->where('brand_id', $tax['brand']->id)->where('product_type_id', $type->id)->exists());
        self::assertTrue(DB::table('brand_product_type')->where('brand_id', $tax['brand']->id)->where('product_type_id', $tax['type']->id)->exists());
        self::assertSame(1, ProductLine::query()->where('brand_id', $tax['brand']->id)->where('name', 'Z-Series')->count());
    }

    public function test_inactive_brand_is_refused_instead_of_duplicated(): void
    {
        $tax = $this->taxonomy();
        $tax['brand']->update(['status' => 'inactive']);
        $products = Product::query()->count();

        self::assertStringContainsString('neaktivan', $this->error($this->preview($this->args())));
        self::assertSame($products, Product::query()->count());
        self::assertSame(1, Brand::query()->count());
    }

    // ----- duplikat SKU -----

    public function test_identical_sku_is_blocked_with_existing_product_in_the_error(): void
    {
        $this->taxonomy();
        $products = Product::query()->count();

        foreach (['MCP-SKU-1', 'mcp-sku-1'] as $sku) {
            $message = $this->error($this->preview($this->args(['sku' => $sku])));
            self::assertStringContainsString('već postoji', $message);
            self::assertStringContainsString('id '.$this->product->id, $message);
        }
        self::assertSame($products, Product::query()->count());
    }

    // ----- dvostepena potvrda, kapa, prava -----

    public function test_without_confirm_token_nothing_changes_and_wrong_or_foreign_token_is_refused(): void
    {
        $this->taxonomy();
        $args = $this->args(['sku' => 'TOK-1']);
        $products = Product::query()->count();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');

        self::assertSame($products, Product::query()->count());
        self::assertStringContainsString('Potvrda', $this->error($this->callTool($this->token, 'product_create', $args + ['confirm_token' => 'pogresan'])));
        // Token za druge argumente (druga cijena, drugi SKU, druga slika) se ne može iskoristiti.
        foreach ([['price_amount' => 1], ['sku' => 'TOK-2'], ['images' => [['base64' => $this->jpeg64(41, 30)]]], ['stock_quantity' => 99]] as $change) {
            $this->error($this->callTool($this->token, 'product_create', array_merge($args, $change) + ['confirm_token' => $confirm]));
        }
        self::assertSame($products, Product::query()->count());

        self::assertFalse($this->callTool($this->token, 'product_create', $args + ['confirm_token' => $confirm])->json('result.isError'));
        self::assertStringContainsString('iskorišten', $this->error($this->callTool($this->token, 'product_create', $args + ['confirm_token' => $confirm])));
        self::assertSame($products + 1, Product::query()->count());
    }

    public function test_daily_cap_counts_each_confirmed_creation(): void
    {
        $this->taxonomy();
        config(['mcp.write_daily_cap' => 1]);

        self::assertFalse($this->createConfirmed($this->args(['sku' => 'CAP-1']))->json('result.isError'));
        $blocked = $this->createConfirmed($this->args(['sku' => 'CAP-2']));
        self::assertStringContainsString('kapa', $this->error($blocked));
        self::assertFalse(Product::query()->where('sku', 'CAP-2')->exists());
    }

    public function test_only_superadmin_can_create_even_when_server_is_called_directly(): void
    {
        $this->taxonomy();
        $admin = $this->makeUser('mcp-admin', 'admin');
        $token = $admin->createToken('mcp:admin', ['mcp:read', 'mcp:write'], now()->addDay());
        $call = fn (string $tool, array $args) => app(McpServer::class)->handle(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => $args]],
            $admin, $token->accessToken, Request::create('/mcp', 'POST'),
        )['result'];
        $products = Product::query()->count();

        foreach ([['product_create', $this->args()], ['product_images_add', ['product_id' => $this->product->id, 'images' => [['base64' => $this->jpeg64()]]]]] as [$tool, $args]) {
            $result = $call($tool, $args);
            self::assertTrue($result['isError'], $tool);
            self::assertArrayNotHasKey('requires_confirmation', $result['structuredContent']);
        }
        self::assertSame($products, Product::query()->count());

        $plain = $this->agent->createToken('mcp:subagent', ['mcp:read', 'mcp:write'], now()->addDay());
        $this->callTool($plain->plainTextToken, 'product_create', $this->args())->assertUnauthorized();
    }

    public function test_tools_are_hidden_when_writing_is_disabled(): void
    {
        config(['mcp.write_enabled' => false]);
        $names = array_column($this->rpc($this->token, 'tools/list')->json('result.tools'), 'name');
        self::assertNotContains('product_create', $names);
        self::assertNotContains('product_images_add', $names);
        self::assertTrue($this->callTool($this->token, 'product_create', $this->args())->json('result.isError'));
    }

    // ----- vidljivost (lager i slika) -----

    public function test_product_without_stock_or_image_becomes_draft_and_is_not_publicly_visible(): void
    {
        $this->taxonomy();
        foreach ([['stock_quantity' => 0, 'razlog' => 'lager'], ['images' => [], 'razlog' => 'slik']] as $i => $change) {
            $razlog = $change['razlog'];
            unset($change['razlog']);
            $args = $this->args($change + ['sku' => 'DRAFT-'.$i]);
            $preview = $this->preview($args);
            self::assertSame('draft', $preview->json('result.structuredContent.preview.product.status'));
            self::assertStringContainsString($razlog, implode(' ', $preview->json('result.structuredContent.preview.warnings')));

            $done = $this->callTool($this->token, 'product_create', $args + ['confirm_token' => $preview->json('result.structuredContent.confirm_token')])->assertOk();
            $id = (int) $done->json('result.structuredContent.data.product.id');
            self::assertSame('draft', Product::query()->findOrFail($id)->status);
            self::assertFalse(Product::query()->publiclyVisible()->where('price_amount', '>', 0)->whereKey($id)->exists());
        }

        $ready = $this->createConfirmed($this->args(['sku' => 'READY-1']));
        $id = (int) $ready->json('result.structuredContent.data.product.id');
        self::assertTrue(Product::query()->publiclyVisible()->where('price_amount', '>', 0)->where('stock_quantity', '>', 0)->whereKey($id)->exists());
    }

    public function test_required_specification_missing_keeps_product_as_draft_and_unknown_specification_is_refused(): void
    {
        $tax = $this->taxonomy();
        $field = SpecificationField::query()->create(['name' => 'Procesor', 'slug' => 'procesor', 'data_type' => 'text', 'status' => 'active']);
        $tax['type']->fields()->attach($field->id, ['is_required' => true, 'is_filterable' => false, 'show_in_summary' => false, 'include_in_name' => false, 'sort_order' => 10, 'completeness_weight' => 1, 'default_value' => null, 'default_detail' => null, 'created_at' => now()]);

        $missing = $this->preview($this->args(['sku' => 'SPEC-1']));
        self::assertSame('draft', $missing->json('result.structuredContent.preview.product.status'));
        self::assertStringContainsString('Procesor', implode(' ', $missing->json('result.structuredContent.preview.warnings')));

        self::assertStringContainsString('ne postoji za tip', $this->error($this->preview($this->args(['specifications' => ['Nepoznato' => 'x']]))));

        $done = $this->createConfirmed($this->args(['sku' => 'SPEC-2', 'specifications' => ['procesor' => 'Intel Core i7']]));
        $id = (int) $done->json('result.structuredContent.data.product.id');
        self::assertSame('active', Product::query()->findOrFail($id)->status);
        self::assertSame('Intel Core i7', DB::table('product_spec_values')->where('product_id', $id)->where('field_id', $field->id)->value('value_text'));
    }

    public function test_input_is_validated_at_the_boundary(): void
    {
        $this->taxonomy();
        $products = Product::query()->count();
        foreach ([
            ['price_amount' => -1], ['price_currency' => 'USD'], ['stock_quantity' => -1], ['stock_quantity' => 1.5], ['name' => str_repeat('a', 191)],
            ['brand' => null], ['product_type' => null], ['description' => null], ['sku' => 'mala slova!'], ['specifications' => ['a', 'b']],
        ] as $bad) {
            $args = array_filter($this->args($bad), static fn ($v): bool => $v !== null);
            $this->error($this->preview($args));
        }
        self::assertSame($products, Product::query()->count());
    }

    // ----- slike: base64 -----

    public function test_rejects_wrong_mime_oversize_dimensions_oversize_bytes_and_too_many_images(): void
    {
        $this->taxonomy();
        $products = Product::query()->count();
        $brands = Brand::query()->count();

        $gif = base64_encode("GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;");
        $wide = imagecreatetruecolor(8001, 10);
        ob_start();
        imagepng($wide);
        $widePng = base64_encode((string) ob_get_clean());

        $cases = [
            'JPEG, PNG i WebP' => [['base64' => $gif]],
            'JPEG, PNG i WebP ' => [['base64' => base64_encode('ovo nije slika, samo tekst')]],
            '8000' => [['base64' => $widePng]],
            'veća od' => [['base64' => base64_encode(str_repeat("\xFF", (int) (5.2 * 1024 * 1024)))]],
            'base64 nije ispravan' => [['base64' => '@@@@']],
            'Najviše 10' => array_fill(0, 11, ['base64' => $this->jpeg64()]),
            'tačno jedno' => [['base64' => $this->jpeg64(), 'url' => 'https://8.8.8.8/a.jpg']],
        ];
        foreach ($cases as $expected => $images) {
            $message = $this->error($this->preview($this->args(['images' => $images])));
            self::assertStringContainsString(trim($expected), $message);
        }
        $this->assertNothingCreated($products, $brands);
    }

    public function test_mime_is_taken_from_content_not_from_the_name_or_a_data_uri_prefix(): void
    {
        $this->taxonomy();
        $disguised = 'data:image/jpeg;base64,'.base64_encode('<?php echo 1; ?>');
        self::assertStringContainsString('JPEG, PNG i WebP', $this->error($this->preview($this->args(['images' => [['base64' => $disguised, 'alt' => '../../evil.php']]]))));

        // Ime iz alt teksta nikad ne ulazi u putanju: sačuvan fajl ima slučajno ime i ekstenziju iz sadržaja.
        $done = $this->createConfirmed($this->args(['sku' => 'NAME-1', 'images' => [['base64' => 'data:image/png;base64,'.$this->jpeg64(), 'alt' => '../../evil.php']]]));
        self::assertFalse($done->json('result.isError'), $done->getContent());
        $image = ProductImage::query()->latest('id')->firstOrFail();
        self::assertSame('image/jpeg', $image->mime_type);
        self::assertStringNotContainsString('evil', $image->file_path);
        self::assertMatchesRegularExpression('/\.jpe?g$/', $image->file_path);
        self::assertStringNotContainsString('..', (string) $image->original_filename);
    }

    public function test_per_call_base64_limit_is_enforced_with_a_clear_message(): void
    {
        $this->taxonomy();
        config(['mcp.image_call_max_bytes' => 1024]);
        $noise = imagecreatetruecolor(120, 120);
        for ($x = 0; $x < 120; $x++) {
            for ($y = 0; $y < 120; $y++) {
                imagesetpixel($noise, $x, $y, imagecolorallocate($noise, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
            }
        }
        ob_start();
        imagejpeg($noise, null, 95);
        $big = base64_encode((string) ob_get_clean());
        self::assertStringContainsString('u jednom pozivu', $this->error($this->preview($this->args(['images' => [['base64' => $big]]]))));
    }

    // ----- slike: URL / SSRF -----

    public function test_url_images_reject_http_internal_addresses_and_odd_urls_without_any_request(): void
    {
        $this->taxonomy();
        Http::fake();
        foreach ([
            'http://8.8.8.8/a.jpg', 'ftp://8.8.8.8/a.jpg', 'https://127.0.0.1/a.jpg', 'https://10.0.0.5/a.jpg', 'https://192.168.1.10/a.jpg',
            'https://169.254.169.254/latest/meta-data', 'https://[::1]/a.jpg', 'https://[::ffff:127.0.0.1]/a.jpg', 'https://localhost/a.jpg',
            'https://intranet.local/a.jpg', 'https://user:pw@8.8.8.8/a.jpg', 'https://8.8.8.8:8443/a.jpg', 'https://100.64.0.1/a.jpg', '/a.jpg',
        ] as $url) {
            $message = $this->error($this->preview($this->args(['images' => [['url' => $url]]])));
            self::assertMatchesRegularExpression('/https|interni|javan|host|URL/', $message, $url);
            self::assertStringNotContainsString($url, $message);
        }
        Http::assertNothingSent();
    }

    public function test_redirect_to_internal_address_is_refused_and_nothing_is_created(): void
    {
        $this->taxonomy();
        Http::fake(['https://8.8.8.8/*' => Http::response('', 302, ['Location' => 'https://127.0.0.1/secret.jpg'])]);
        $products = Product::query()->count();
        $args = $this->args(['images' => [['url' => 'https://8.8.8.8/start.jpg']]]);

        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        Http::assertNothingSent(); // pregled ne preuzima
        $message = $this->error($this->callTool($this->token, 'product_create', $args + ['confirm_token' => $confirm]));

        self::assertStringContainsString('interni', $message);
        Http::assertSentCount(1); // do internog odredišta zahtjev nikad nije poslat
        self::assertSame($products, Product::query()->count());
        self::assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_public_https_image_is_downloaded_validated_and_stored(): void
    {
        $this->taxonomy();
        Http::fake(['https://8.8.8.8/*' => Http::response($this->plainJpeg(50, 40), 200, ['Content-Type' => 'image/jpeg'])]);

        $done = $this->createConfirmed($this->args(['sku' => 'URL-1', 'images' => [['url' => 'https://8.8.8.8/photo.jpg?token=tajna123', 'alt' => 'Sa URL-a']]]));

        self::assertFalse($done->json('result.isError'), $done->getContent());
        $product = Product::query()->where('sku', 'URL-1')->firstOrFail();
        self::assertSame(1, $product->images()->count());
        self::assertSame('active', $product->status);
        // URL parametri (npr. token) ne smiju u dnevnik.
        foreach (AuditLog::query()->get() as $row) {
            self::assertStringNotContainsString('tajna123', json_encode([$row->metadata_json, $row->subject]));
        }
    }

    public function test_url_that_returns_a_non_image_or_an_error_is_refused_without_leaking_the_url(): void
    {
        $this->taxonomy();
        Http::fake(['https://8.8.8.8/*' => Http::response('<html>nije slika</html>', 200)]);
        $args = $this->args(['images' => [['url' => 'https://8.8.8.8/x.jpg?secret=abc']]]);
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        $message = $this->error($this->callTool($this->token, 'product_create', $args + ['confirm_token' => $confirm]));

        self::assertStringContainsString('JPEG, PNG i WebP', $message);
        self::assertStringNotContainsString('secret=abc', $message);
    }

    // ----- product_images_add -----

    public function test_images_add_appends_images_and_enforces_the_per_product_limit(): void
    {
        $product = Product::query()->create([
            'sku' => 'IMG-1', 'name' => 'Bez slika', 'slug' => 'bez-slika', 'price_amount' => 10, 'price_currency' => 'EUR', 'description' => 'Opis.',
            'stock_quantity' => 2, 'low_stock_threshold' => 1, 'status' => 'draft', 'created_by' => $this->super->id,
        ]);
        $args = ['product_id' => $product->id, 'images' => [['base64' => $this->jpeg64(40, 30)], ['base64' => $this->jpeg64(41, 30)]]];

        $preview = $this->preview($args, 'product_images_add');
        self::assertSame(0, $preview->json('result.structuredContent.preview.existing_images'));
        self::assertSame(0, ProductImage::query()->where('product_id', $product->id)->count());

        $done = $this->callTool($this->token, 'product_images_add', $args + ['confirm_token' => $preview->json('result.structuredContent.confirm_token')])->assertOk();
        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertSame(2, $done->json('result.structuredContent.data.total_images'));
        $images = ProductImage::query()->where('product_id', $product->id)->orderBy('sort_order')->get();
        self::assertSame([true, false], $images->map(fn ($i) => (bool) $i->is_primary)->all());
        self::assertSame('draft', Product::query()->findOrFail($product->id)->status); // status se ne mijenja
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.images.uploaded')->latest('id')->firstOrFail()->channel);

        // 2 postojeće + 9 novih > 10.
        $tooMany = ['product_id' => $product->id, 'images' => array_fill(0, 9, ['base64' => $this->jpeg64()])];
        self::assertStringContainsString('Najviše', $this->error($this->preview($tooMany, 'product_images_add')));
        self::assertSame(2, ProductImage::query()->where('product_id', $product->id)->count());
    }

    public function test_images_add_refuses_unknown_product_and_empty_images(): void
    {
        self::assertStringContainsString('nije pronađen', $this->error($this->preview(['product_id' => 999999, 'images' => [['base64' => $this->jpeg64()]]], 'product_images_add')));
        $this->error($this->preview(['product_id' => $this->product->id, 'images' => []], 'product_images_add'));
    }
}
