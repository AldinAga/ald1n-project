<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\ImageIntake;
use App\Mcp\McpServer;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\OrderEmailOutbox;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\SpecificationField;
use App\Models\SpecificationOption;
use App\Services\ProductTypeCategoryService;
use App\Services\SettingsService;
use App\Services\StorageSpecificationService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImageFixtures;
use Tests\Support\McpFixtures;
use Tests\TestCase;

/** Izmjena postojećeg artikla kroz MCP: product_update, product_specifications_set, product_images_manage, product_archive, notify/status i smanjenje slika. */
final class McpProductEditTest extends TestCase
{
    use ImageFixtures;
    use McpFixtures;
    use RefreshDatabase;

    private const NEW_TOOLS = ['product_update', 'product_specifications_set', 'product_images_manage', 'product_archive'];

    private string $token = '';
    private ProductType $type;
    private Brand $brand;
    /** @var array<string,SpecificationField> */
    private array $f = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false, 'mcp.write_enabled' => true]);
        $this->seedMcpFixture();
        $this->token = $this->super->createToken('mcp:pisanje', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
        $this->schema();
        $this->attach($this->product);
        DB::table('product_images')->where('product_id', $this->product->id)->delete();
    }

    // ----- pomoćne funkcije -----

    private function field(string $name, string $dataType, int $sort, array $extra = []): SpecificationField
    {
        $field = SpecificationField::query()->create(['name' => $name, 'slug' => Str::slug($name), 'data_type' => $dataType, 'status' => 'active'] + $extra);
        $this->type->fields()->attach($field->id, ['is_required' => false, 'is_filterable' => false, 'show_in_summary' => false, 'include_in_name' => false, 'sort_order' => $sort, 'completeness_weight' => 1, 'default_value' => null, 'default_detail' => null, 'created_at' => now()]);

        return $field;
    }

    /** @param list<string> $values */
    private function addOptions(SpecificationField $field, array $values): void
    {
        foreach ($values as $i => $value) {
            SpecificationOption::query()->create(['field_id' => $field->id, 'label' => $value, 'value' => $value, 'status' => 'active', 'sort_order' => $i + 1]);
        }
    }

    private function schema(): void
    {
        $this->type = ProductType::query()->create(['name' => 'Laptopovi', 'slug' => 'laptopovi', 'status' => 'active']);
        app(ProductTypeCategoryService::class)->ensureForType($this->type);
        $this->type->refresh();
        $this->brand = Brand::query()->create(['name' => 'HP', 'slug' => 'hp', 'status' => 'active']);
        DB::table('brand_product_type')->insert(['brand_id' => $this->brand->id, 'product_type_id' => $this->type->id]);

        $this->f['os'] = $this->field('Operativni sistem', 'select', 10);
        $this->addOptions($this->f['os'], ['Windows 11 Pro 26H2', 'Windows 11 Pro 25H2', 'Windows 10 Pro 22H2']);
        $this->f['disk'] = $this->field('Tip diska', 'select', 20, ['storage_role' => StorageSpecificationService::ROLE_COMPONENTS]);
        $this->addOptions($this->f['disk'], ['NVMe SSD', 'SATA SSD', 'HDD']);
        $this->f['total'] = $this->field('Ukupan kapacitet diskova', 'integer', 30, ['storage_role' => StorageSpecificationService::ROLE_TOTAL_CAPACITY, 'storage_source_field_id' => $this->f['disk']->id, 'unit' => 'GB']);
        $this->f['gpu'] = $this->field('Grafika', 'text', 40);
        $this->f['ram'] = $this->field('RAM', 'integer', 50, ['unit' => 'GB']);
    }

    /** Veže artikal za tip i brend i upisuje tri postojeće specifikacije koje alat ne smije dirati. */
    private function attach(Product $product): void
    {
        DB::table('products')->where('id', $product->id)->update(['product_type_id' => $this->type->id, 'brand_id' => $this->brand->id, 'updated_at' => now()->subMinute()]);
        $row = ['product_id' => $product->id, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()];
        DB::table('product_spec_values')->insert($row + ['field_id' => $this->f['gpu']->id, 'value_text' => 'Intel Iris Xe']);
        DB::table('product_spec_values')->insert($row + ['field_id' => $this->f['ram']->id, 'value_number' => 16]);
        DB::table('product_spec_values')->insert($row + ['field_id' => $this->f['os']->id, 'value_text' => 'Windows 10 Pro 22H2']);
    }

    private function makeProduct(string $sku, string $status = 'active'): Product
    {
        $product = Product::query()->create([
            'sku' => $sku, 'name' => 'Artikal '.$sku, 'slug' => Str::slug('artikal '.$sku), 'price_amount' => 500, 'price_currency' => 'EUR',
            'description' => 'Opis '.$sku, 'stock_quantity' => 2, 'low_stock_threshold' => 1, 'status' => $status, 'created_by' => $this->super->id,
        ]);
        $this->attach($product);

        return $product;
    }

    private function image(Product $product, string $name, bool $primary, int $sort): ProductImage
    {
        Storage::disk('public')->put('products/'.$product->id.'/'.$name, $this->plainJpeg(10, 10));

        return ProductImage::query()->create([
            'product_id' => $product->id, 'file_path' => 'products/'.$product->id.'/'.$name, 'storage_disk' => 'public', 'original_filename' => $name,
            'mime_type' => 'image/jpeg', 'file_size' => 100, 'rotation_degrees' => 0, 'sort_order' => $sort, 'is_primary' => $primary, 'created_at' => now(),
        ]);
    }

    /** @return list<ProductImage> */
    private function threeImages(Product $product): array
    {
        return [$this->image($product, 'a.jpg', true, 10), $this->image($product, 'b.jpg', false, 20), $this->image($product, 'c.jpg', false, 30)];
    }

    private function version(Product $product): int
    {
        return (int) Product::query()->findOrFail($product->id)->updated_at->getTimestamp();
    }

    private function preview(string $tool, array $args): TestResponse
    {
        return $this->callTool($this->token, $tool, $args)->assertOk();
    }

    private function confirm(string $tool, array $args): TestResponse
    {
        $token = $this->preview($tool, $args)->json('result.structuredContent.confirm_token');
        self::assertNotEmpty($token, 'nema confirm_token za '.$tool);

        return $this->callTool($this->token, $tool, $args + ['confirm_token' => $token])->assertOk();
    }

    private function error(TestResponse $response): string
    {
        self::assertTrue($response->json('result.isError'), 'očekivana greška, dobijeno: '.$response->getContent());

        return (string) $response->json('result.structuredContent.error');
    }

    private function specValue(Product $product, SpecificationField $field): ?object
    {
        return DB::table('product_spec_values')->where('product_id', $product->id)->where('field_id', $field->id)->first();
    }

    /** Sve što alati mogu promijeniti, za dokaz da pregled ništa ne mijenja. */
    private function state(Product $product): string
    {
        return json_encode([
            DB::table('products')->where('id', $product->id)->first(),
            DB::table('product_images')->where('product_id', $product->id)->orderBy('id')->get(),
            DB::table('product_spec_values')->where('product_id', $product->id)->orderBy('field_id')->get(),
        ], JSON_THROW_ON_ERROR);
    }

    /** @return array<string,array<string,mixed>> */
    private function validCalls(Product $product, array $images = []): array
    {
        return [
            'product_update' => ['product_id' => $product->id, 'version' => $this->version($product), 'description' => 'Izmijenjen opis.'],
            'product_specifications_set' => ['product_id' => $product->id, 'version' => $this->version($product), 'specifications' => ['Grafika' => 'NVIDIA T500']],
            'product_images_manage' => ['product_id' => $product->id, 'action' => 'order', 'image_ids' => array_reverse(array_map(static fn (ProductImage $i): int => (int) $i->id, $images))],
            'product_archive' => ['product_id' => $product->id, 'version' => $this->version($product)],
        ];
    }

    // ----- zajednička pravila pisanja -----

    public function test_new_tools_are_listed_with_confirm_token_and_hidden_when_writing_is_disabled(): void
    {
        $tools = collect($this->rpc($this->token, 'tools/list')->json('result.tools'))->keyBy('name');
        foreach (self::NEW_TOOLS as $name) {
            self::assertFalse($tools[$name]['annotations']['readOnlyHint'], $name);
            self::assertArrayHasKey('confirm_token', $tools[$name]['inputSchema']['properties'], $name);
        }

        config(['mcp.write_enabled' => false]);
        $names = array_column($this->rpc($this->token, 'tools/list')->json('result.tools'), 'name');
        foreach (self::NEW_TOOLS as $name) {
            self::assertNotContains($name, $names);
            self::assertTrue($this->callTool($this->token, $name, ['product_id' => $this->product->id])->json('result.isError'), $name);
        }
    }

    public function test_preview_changes_nothing_confirm_executes_and_both_are_audited_with_channel_mcp_and_tool_name(): void
    {
        foreach (self::NEW_TOOLS as $i => $tool) {
            $product = $this->makeProduct('EDIT-'.$i);
            $images = $this->threeImages($product);
            $args = $this->validCalls($product, $images)[$tool];

            $before = $this->state($product);
            $preview = $this->preview($tool, $args);
            self::assertFalse($preview->json('result.isError'), $tool.': '.$preview->getContent());
            self::assertTrue($preview->json('result.structuredContent.requires_confirmation'), $tool);
            self::assertSame($before, $this->state($product), $tool.': pregled je promijenio podatke');

            $done = $this->callTool($this->token, $tool, $args + ['confirm_token' => $preview->json('result.structuredContent.confirm_token')])->assertOk();
            self::assertFalse($done->json('result.isError'), $tool.': '.$done->getContent());
            self::assertNotSame($before, $this->state($product), $tool.': potvrda nije ništa promijenila');

            $calls = AuditLog::query()->where('action', 'mcp.tool_call')->get()->filter(fn (AuditLog $l): bool => ($l->metadata_json['tool'] ?? null) === $tool);
            self::assertCount(2, $calls, $tool);
            foreach ($calls as $call) {
                self::assertSame('mcp', $call->channel);
                self::assertTrue($call->metadata_json['write']);
            }
        }
    }

    public function test_audit_events_list_shows_the_mcp_source_for_new_tools(): void
    {
        $this->confirm('product_update', $this->validCalls($this->product)['product_update']);

        $rows = $this->callTool($this->token, 'audit_events_list', ['action' => 'mcp.tool_call'])->json('result.structuredContent.data');
        $call = collect($rows)->firstWhere('tool', 'product_update');
        self::assertNotNull($call);
        self::assertSame('mcp', $call['source']);
        self::assertSame('mcp', $call['channel']);

        $service = collect($this->callTool($this->token, 'audit_events_list', ['action' => 'product.updated'])->json('result.structuredContent.data'))->first();
        self::assertSame('mcp', $service['channel']);
    }

    public function test_daily_cap_counts_each_confirmed_new_tool_call(): void
    {
        config(['mcp.write_daily_cap' => 1]);
        $a = $this->makeProduct('CAP-1');
        $b = $this->makeProduct('CAP-2');

        self::assertFalse($this->confirm('product_update', $this->validCalls($a)['product_update'])->json('result.isError'));
        $second = $this->validCalls($b)['product_specifications_set'];
        $blocked = $this->callTool($this->token, 'product_specifications_set', $second + ['confirm_token' => $this->preview('product_specifications_set', $second)->json('result.structuredContent.confirm_token')]);
        self::assertStringContainsString('kapa', $this->error($blocked));
        self::assertSame('Intel Iris Xe', $this->specValue($b, $this->f['gpu'])->value_text);
    }

    public function test_stale_version_gives_409_at_preview_and_at_confirmation(): void
    {
        foreach (['product_update', 'product_specifications_set', 'product_archive'] as $tool) {
            $product = $this->makeProduct('STALE-'.$tool);
            $args = $this->validCalls($product)[$tool];

            self::assertStringContainsString('409', $this->error($this->preview($tool, ['version' => $args['version'] - 100] + $args)), $tool);

            $token = $this->preview($tool, $args)->json('result.structuredContent.confirm_token');
            DB::table('products')->where('id', $product->id)->update(['updated_at' => now()->addHour()]);
            $atConfirm = $this->callTool($this->token, $tool, $args + ['confirm_token' => $token])->assertOk();
            self::assertStringContainsString('409', $this->error($atConfirm), $tool);
            $fresh = Product::query()->findOrFail($product->id);
            self::assertNotSame('archived', (string) $fresh->status, $tool);
            self::assertSame('Intel Iris Xe', $this->specValue($product, $this->f['gpu'])->value_text, $tool);
        }
    }

    public function test_token_without_write_ability_and_non_superadmin_are_refused(): void
    {
        $readOnly = $this->mcpToken();
        foreach ($this->validCalls($this->product, $this->threeImages($this->product)) as $tool => $args) {
            self::assertTrue($this->callTool($readOnly, $tool, $args)->json('result.isError'), $tool);
        }

        $admin = $this->makeUser('mcp-admin', 'admin');
        $token = $admin->createToken('mcp:admin', ['mcp:read', 'mcp:write'], now()->addDay());
        $own = Product::query()->create([
            'sku' => 'ADMIN-OWN', 'name' => 'Admin artikal', 'slug' => 'admin-artikal', 'price_amount' => 100, 'price_currency' => 'RSD',
            'description' => 'Opis.', 'stock_quantity' => 1, 'low_stock_threshold' => 1, 'status' => 'inactive', 'created_by' => $admin->id,
        ]);
        $this->attach($own);
        foreach ($this->validCalls($own, $this->threeImages($own)) as $tool => $args) {
            $result = app(McpServer::class)->handle(
                ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => $args]],
                $admin, $token->accessToken, Request::create('/mcp', 'POST'),
            )['result'];
            self::assertTrue($result['isError'], $tool);
            self::assertArrayNotHasKey('requires_confirmation', $result['structuredContent'], $tool);
            self::assertStringContainsString('dozvolu', $result['structuredContent']['error'], $tool);
        }
        self::assertSame('Opis.', Product::query()->findOrFail($own->id)->description);
    }

    // ----- catalog_get / catalog_search -----

    public function test_catalog_get_returns_version_all_type_fields_and_allowed_values(): void
    {
        $this->specValueRow($this->f['disk'], 'NVMe SSD 512 GB', json: [['type' => 'NVMe SSD', 'capacity_gb' => 512, 'display_unit' => 'GB']]);

        $data = $this->callTool($this->token, 'catalog_get', ['id' => $this->product->id])->json('result.structuredContent.data');
        self::assertSame($this->version($this->product), $data['version']);
        $fields = collect($data['specification_fields'])->keyBy('name');
        self::assertSame(['Operativni sistem', 'Tip diska', 'Ukupan kapacitet diskova', 'Grafika', 'RAM'], $fields->keys()->all());
        self::assertSame('Windows 11 Pro 26H2 | Windows 11 Pro 25H2 | Windows 10 Pro 22H2', $fields['Operativni sistem']['allowed_values']);
        self::assertSame('Windows 10 Pro 22H2', $fields['Operativni sistem']['value']);
        self::assertTrue($fields['Ukupan kapacitet diskova']['calculated']);
        self::assertNull($fields['Ukupan kapacitet diskova']['value']);
        self::assertSame('NVMe SSD 512 GB', $fields['Tip diska']['value']);
        self::assertSame([['type' => 'NVMe SSD', 'capacity_gb' => 512, 'display_unit' => 'GB']], $fields['Tip diska']['disks']);
        self::assertSame('Intel Iris Xe', $fields['Grafika']['value']);
    }

    private function specValueRow(SpecificationField $field, string $text, ?array $json = null): void
    {
        DB::table('product_spec_values')->insert([
            'product_id' => $this->product->id, 'field_id' => $field->id, 'value_text' => $text,
            'value_json' => $json === null ? null : json_encode($json), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ----- product_update -----

    public function test_product_update_changes_only_the_description_and_nothing_else(): void
    {
        $p = $this->product;
        $before = Product::query()->findOrFail($p->id)->only(['name', 'slug', 'sku', 'price_amount', 'price_currency', 'stock_quantity', 'status', 'model_name', 'ean', 'supplier_code', 'brand_id']);
        $specs = DB::table('product_spec_values')->where('product_id', $p->id)->orderBy('field_id')->get()->all();
        $args = ['product_id' => $p->id, 'version' => $this->version($p), 'description' => 'Novi opis artikla.'];

        $preview = $this->preview('product_update', $args);
        self::assertSame(['old' => 'Javni opis artikla.', 'new' => 'Novi opis artikla.'], $preview->json('result.structuredContent.preview.changes.description'));
        self::assertSame(['description'], array_keys($preview->json('result.structuredContent.preview.changes')));
        self::assertSame('Javni opis artikla.', Product::query()->findOrFail($p->id)->description);

        $done = $this->confirm('product_update', $args);
        self::assertFalse($done->json('result.isError'), $done->getContent());
        $fresh = Product::query()->findOrFail($p->id);
        self::assertSame('Novi opis artikla.', $fresh->description);
        self::assertSame($before, $fresh->only(array_keys($before)));
        self::assertEquals($specs, DB::table('product_spec_values')->where('product_id', $p->id)->orderBy('field_id')->get()->all());
        self::assertSame($fresh->updated_at->getTimestamp(), $done->json('result.structuredContent.data.version'));
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.updated')->latest('id')->firstOrFail()->channel);
    }

    public function test_product_update_name_model_sku_ean_supplier_code_and_threshold(): void
    {
        $p = $this->product;
        $args = ['product_id' => $p->id, 'version' => $this->version($p), 'name' => 'Novi naziv', 'model' => 'M-1', 'sku' => 'mcp-new-1', 'ean' => '3850-0000 0000 28', 'supplier_code' => 'SUP-9', 'low_stock_threshold' => 2];
        $preview = $this->preview('product_update', $args)->json('result.structuredContent.preview.changes');
        self::assertSame(['old' => 'MCP-SKU-1', 'new' => 'MCP-NEW-1'], $preview['sku']);
        self::assertSame(['old' => '3850000000011', 'new' => '38500000000028'], $preview['ean']);

        $this->confirm('product_update', $args);
        $fresh = Product::query()->findOrFail($p->id);
        self::assertSame('Novi naziv', $fresh->name);
        self::assertSame('novi-naziv', $fresh->slug);
        self::assertTrue((bool) $fresh->name_is_manual);
        self::assertSame('M-1', $fresh->model_name);
        self::assertSame('MCP-NEW-1', $fresh->sku);
        self::assertSame('38500000000028', $fresh->ean);
        self::assertSame('SUP-9', $fresh->supplier_code);
        self::assertSame(2, (int) $fresh->low_stock_threshold);
    }

    public function test_product_update_rejects_bad_input_duplicates_and_unknown_fields(): void
    {
        $other = $this->makeProduct('TAKEN-1');
        $p = $this->product;
        $v = $this->version($p);
        $base = ['product_id' => $p->id, 'version' => $v];

        self::assertStringContainsString('već postoji', $this->error($this->preview('product_update', $base + ['sku' => 'taken-1'])));
        self::assertStringContainsString('SKU', $this->error($this->preview('product_update', $base + ['sku' => 'mala slova!'])));
        self::assertStringContainsString('EAN', $this->error($this->preview('product_update', $base + ['ean' => '123'])));
        self::assertStringContainsString('najviše', $this->error($this->preview('product_update', $base + ['name' => str_repeat('a', 191)])));
        self::assertStringContainsString('low_stock_threshold', $this->error($this->preview('product_update', $base + ['low_stock_threshold' => -1])));
        self::assertStringContainsString('Nijedno poslato polje', $this->error($this->preview('product_update', $base)));
        self::assertStringContainsString('Nijedno poslato polje', $this->error($this->preview('product_update', $base + ['description' => 'Javni opis artikla.'])));
        self::assertStringContainsString('version', $this->error($this->preview('product_update', ['product_id' => $p->id, 'description' => 'x'])));
        // cijena, status i lager se ne mijenjaju ovim alatom (nepoznat argument).
        foreach (['price_amount' => 1, 'status' => 'inactive', 'stock_quantity' => 9, 'notes' => 'x'] as $key => $value) {
            $response = $this->callTool($this->token, 'product_update', $base + ['description' => 'x', $key => $value]);
            self::assertTrue($response->json('result.isError') === true || $response->json('error') !== null, $key);
        }
        self::assertSame('Javni opis artikla.', Product::query()->findOrFail($p->id)->description);
        self::assertSame('TAKEN-1', Product::query()->findOrFail($other->id)->sku);
    }

    public function test_product_update_creates_new_brand_and_says_so_in_the_preview(): void
    {
        $p = $this->product;
        $args = ['product_id' => $p->id, 'version' => $this->version($p), 'brand' => 'Lenovo'];
        $preview = $this->preview('product_update', $args);
        self::assertSame(['old' => 'HP', 'new' => 'Lenovo'], $preview->json('result.structuredContent.preview.changes.brand'));
        self::assertStringContainsString('novi brend: Lenovo', implode(' ', $preview->json('result.structuredContent.preview.warnings')));
        self::assertNull(Brand::query()->where('name', 'Lenovo')->first());

        $this->confirm('product_update', $args);
        $lenovo = Brand::query()->where('name', 'Lenovo')->firstOrFail();
        self::assertSame((int) $lenovo->id, (int) Product::query()->findOrFail($p->id)->brand_id);
        self::assertTrue(DB::table('brand_product_type')->where('brand_id', $lenovo->id)->where('product_type_id', $this->type->id)->exists());
    }

    public function test_product_update_existing_brand_does_not_duplicate_and_type_change_moves_category_and_drops_foreign_specs(): void
    {
        $desktop = ProductType::query()->create(['name' => 'Desktop racunari', 'slug' => 'desktop-racunari', 'status' => 'active']);
        app(ProductTypeCategoryService::class)->ensureForType($desktop);
        $desktop->refresh();
        $p = $this->product;
        $brands = Brand::query()->count();
        $args = ['product_id' => $p->id, 'version' => $this->version($p), 'brand' => 'hp', 'product_type' => 'desktop racunari'];

        $preview = $this->preview('product_update', $args);
        $changes = $preview->json('result.structuredContent.preview.changes');
        self::assertArrayNotHasKey('brand', $changes);
        self::assertSame(['old' => 'Laptopovi', 'new' => 'Desktop racunari'], $changes['product_type']);
        $warnings = implode(' ', $preview->json('result.structuredContent.preview.warnings'));
        self::assertStringContainsString('UKLONJENE', $warnings);
        self::assertStringContainsString('Grafika', $warnings);
        self::assertSame(3, DB::table('product_spec_values')->where('product_id', $p->id)->count());

        $this->confirm('product_update', $args);
        self::assertSame($brands, Brand::query()->count());
        $fresh = Product::query()->findOrFail($p->id);
        self::assertSame((int) $desktop->id, (int) $fresh->product_type_id);
        self::assertSame([(int) $desktop->category_id], DB::table('product_categories')->where('product_id', $p->id)->pluck('category_id')->map(fn ($id): int => (int) $id)->all());
        self::assertSame(0, DB::table('product_spec_values')->where('product_id', $p->id)->count());
    }

    // ----- product_specifications_set -----

    public function test_specifications_set_writes_disk_and_derives_the_total_without_touching_other_fields(): void
    {
        // Dva artikla (scenarij vlasnika: disk na dva artikla); drugi je artikal bez ikakvih diskova.
        foreach ([$this->product, $this->makeProduct('DISK-2')] as $p) {
            $untouched = [
                $this->specValue($p, $this->f['gpu'])->value_text,
                (float) $this->specValue($p, $this->f['ram'])->value_number,
                $this->specValue($p, $this->f['os'])->value_text,
            ];
            $args = ['product_id' => $p->id, 'version' => $this->version($p), 'specifications' => ['Tip diska' => [['type' => 'NVMe SSD', 'capacity_gb' => 512]]]];

            $preview = $this->preview('product_specifications_set', $args)->json('result.structuredContent.preview.changes');
            self::assertSame(['old' => null, 'new' => 'NVMe SSD 512 GB'], $preview['Tip diska']);
            self::assertSame(['old' => null, 'new' => '512'], $preview['Ukupan kapacitet diskova']);
            self::assertNull($this->specValue($p, $this->f['disk']));

            $done = $this->confirm('product_specifications_set', $args);
            self::assertFalse($done->json('result.isError'), $done->getContent());
            $disk = $this->specValue($p, $this->f['disk']);
            self::assertSame('NVMe SSD 512 GB', $disk->value_text);
            self::assertSame([['type' => 'NVMe SSD', 'capacity_gb' => 512, 'display_unit' => 'GB']], json_decode((string) $disk->value_json, true));
            self::assertEqualsWithDelta(512.0, (float) $this->specValue($p, $this->f['total'])->value_number, 0.001);
            // Poznata greška forme (zadane vrijednosti za nepostavljena polja) se ovdje ne smije desiti.
            self::assertSame($untouched, [
                $this->specValue($p, $this->f['gpu'])->value_text,
                (float) $this->specValue($p, $this->f['ram'])->value_number,
                $this->specValue($p, $this->f['os'])->value_text,
            ]);
            self::assertSame('mcp', AuditLog::query()->where('action', 'product.updated')->latest('id')->firstOrFail()->channel);
        }
    }

    public function test_specifications_set_accepts_text_with_several_disks_and_sums_them(): void
    {
        $p = $this->product;
        $this->confirm('product_specifications_set', ['product_id' => $p->id, 'version' => $this->version($p), 'specifications' => ['Tip diska' => 'NVMe SSD 512 GB + HDD 1 TB']]);

        self::assertSame('NVMe SSD 512 GB + HDD 1 TB', $this->specValue($p, $this->f['disk'])->value_text);
        self::assertEqualsWithDelta(1536.0, (float) $this->specValue($p, $this->f['total'])->value_number, 0.001);

        // Izmjena jednog diska preračunava ukupno, ostala polja ostaju.
        $this->confirm('product_specifications_set', ['product_id' => $p->id, 'version' => $this->version($p), 'specifications' => ['Tip diska' => ['type' => 'SATA SSD', 'capacity_gb' => 256]]]);
        self::assertSame('SATA SSD 256 GB', $this->specValue($p, $this->f['disk'])->value_text);
        self::assertEqualsWithDelta(256.0, (float) $this->specValue($p, $this->f['total'])->value_number, 0.001);
        self::assertSame('Intel Iris Xe', $this->specValue($p, $this->f['gpu'])->value_text);
    }

    public function test_specifications_set_refuses_wrong_values_and_lists_allowed_ones(): void
    {
        $p = $this->product;
        $base = ['product_id' => $p->id, 'version' => $this->version($p)];

        self::assertSame(
            'Specifikacija "Operativni sistem": vrijednost nije među ponuđenim (Windows 11 Pro 26H2, Windows 11 Pro 25H2, Windows 10 Pro 22H2).',
            $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Operativni sistem' => 'Windows 11 Pro']])),
        );
        self::assertSame(
            'Specifikacija "Tip diska": vrijednost nije među ponuđenim (NVMe SSD, SATA SSD, HDD).',
            $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Tip diska' => [['type' => 'Floppy', 'capacity_gb' => 1]]]])),
        );
        self::assertStringContainsString('izračunava', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Ukupan kapacitet diskova' => 1000]])));
        self::assertStringContainsString('ne postoji za tip', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Nepoznato' => 'x']])));
        self::assertStringContainsString('mora biti cijeli broj', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['RAM' => '7.5']])));
        self::assertStringContainsString('najviše 8', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Tip diska' => array_fill(0, 9, ['type' => 'HDD', 'capacity_gb' => 1])]])));
        self::assertStringContainsString('kapacitet', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Tip diska' => [['type' => 'HDD', 'capacity_gb' => -5]]]])));
        self::assertStringContainsString('nepoznato polje', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Tip diska' => [['type' => 'HDD', 'capacity_gb' => 5, 'boja' => 'x']]]])));
        self::assertStringContainsString('obavezan', $this->error($this->preview('product_specifications_set', $base)));
        self::assertStringContainsString('obavezan', $this->error($this->preview('product_specifications_set', $base + ['specifications' => []])));
        self::assertStringContainsString('već postoje', $this->error($this->preview('product_specifications_set', $base + ['specifications' => ['Grafika' => 'Intel Iris Xe']])));
        self::assertSame('Windows 10 Pro 22H2', $this->specValue($p, $this->f['os'])->value_text);
    }

    public function test_specifications_set_matches_allowed_value_ignoring_case_and_null_deletes_only_that_field(): void
    {
        $p = $this->product;
        $this->confirm('product_specifications_set', ['product_id' => $p->id, 'version' => $this->version($p), 'specifications' => ['operativni sistem' => 'windows 11 pro 25h2', 'Tip diska' => 'HDD 1 TB']]);
        self::assertSame('Windows 11 Pro 25H2', $this->specValue($p, $this->f['os'])->value_text);
        self::assertNotNull($this->specValue($p, $this->f['total']));

        $this->confirm('product_specifications_set', ['product_id' => $p->id, 'version' => $this->version($p), 'specifications' => ['Tip diska' => null, 'Grafika' => null]]);
        self::assertNull($this->specValue($p, $this->f['disk']));
        self::assertNull($this->specValue($p, $this->f['total']));
        self::assertNull($this->specValue($p, $this->f['gpu']));
        self::assertSame('Windows 11 Pro 25H2', $this->specValue($p, $this->f['os'])->value_text);
        self::assertEqualsWithDelta(16.0, (float) $this->specValue($p, $this->f['ram'])->value_number, 0.001);
    }

    // ----- product_images_manage -----

    public function test_images_order_changes_the_order_keeps_the_primary_first_and_preview_changes_nothing(): void
    {
        [$a, $b, $c] = $this->threeImages($this->product);
        $args = ['product_id' => $this->product->id, 'action' => 'order', 'image_ids' => [(int) $a->id, (int) $c->id, (int) $b->id]];

        $preview = $this->preview('product_images_manage', $args);
        self::assertSame(['old' => [$a->id, $b->id, $c->id], 'new' => [$a->id, $c->id, $b->id]], $preview->json('result.structuredContent.preview.changes.order'));
        self::assertSame([$a->id, $b->id, $c->id], ProductImage::query()->where('product_id', $this->product->id)->orderBy('sort_order')->pluck('id')->all());

        $done = $this->confirm('product_images_manage', $args);
        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertSame([$a->id, $c->id, $b->id], ProductImage::query()->where('product_id', $this->product->id)->orderBy('sort_order')->pluck('id')->all());
        self::assertSame([$a->id, $c->id, $b->id], array_column($done->json('result.structuredContent.data.images'), 'id'));
        self::assertTrue((bool) $a->fresh()->is_primary);
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.images.reordered')->latest('id')->firstOrFail()->channel);

        // Glavna slika ostaje prva i kad je pošaljemo drugu; pregled to kaže.
        $second = $this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'order', 'image_ids' => [(int) $b->id, (int) $c->id, (int) $a->id]]);
        self::assertSame([$a->id, $b->id, $c->id], $second->json('result.structuredContent.preview.changes.order.new'));
        self::assertStringContainsString('set_primary', implode(' ', $second->json('result.structuredContent.preview.warnings')));
    }

    public function test_images_order_requires_the_exact_set_of_ids(): void
    {
        [$a, $b, $c] = $this->threeImages($this->product);
        $foreign = $this->image($this->makeProduct('FOREIGN-IMG'), 'x.jpg', true, 10);
        $call = fn (array $ids): string => $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'order', 'image_ids' => $ids]));

        self::assertStringContainsString('tačno sve id-eve', $call([(int) $a->id, (int) $b->id]));
        self::assertStringContainsString('tačno sve id-eve', $call([(int) $a->id, (int) $b->id, (int) $foreign->id]));
        self::assertStringContainsString('tačno sve id-eve', $call([(int) $a->id, (int) $a->id, (int) $b->id, (int) $c->id]));
        self::assertStringContainsString('već takav', $call([(int) $a->id, (int) $b->id, (int) $c->id]));
        self::assertStringContainsString('image_ids', $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'order', 'image_ids' => ['a']])));
        self::assertStringContainsString('nije dozvoljen', $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'order', 'image_ids' => [(int) $a->id], 'image_id' => 1])));
    }

    public function test_images_set_primary_rename_and_foreign_image_refused(): void
    {
        [$a, $b, $c] = $this->threeImages($this->product);
        $foreign = $this->image($this->makeProduct('FOREIGN-IMG'), 'x.jpg', true, 10);

        self::assertStringContainsString('ne pripada', $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'set_primary', 'image_id' => (int) $foreign->id])));
        self::assertStringContainsString('već glavna', $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'set_primary', 'image_id' => (int) $a->id])));

        $args = ['product_id' => $this->product->id, 'action' => 'set_primary', 'image_id' => (int) $c->id];
        self::assertSame(['old' => $a->id, 'new' => $c->id], $this->preview('product_images_manage', $args)->json('result.structuredContent.preview.changes.primary_image_id'));
        self::assertTrue((bool) $a->fresh()->is_primary);
        $this->confirm('product_images_manage', $args);
        self::assertTrue((bool) $c->fresh()->is_primary);
        self::assertFalse((bool) $a->fresh()->is_primary);
        self::assertSame($c->id, ProductImage::query()->where('product_id', $this->product->id)->orderBy('sort_order')->value('id'));

        $rename = ['product_id' => $this->product->id, 'action' => 'rename', 'image_id' => (int) $b->id, 'alt' => 'Prednja strana laptopa'];
        self::assertSame(['old' => 'b.jpg', 'new' => 'prednja-strana-laptopa.jpg'], $this->preview('product_images_manage', $rename)->json('result.structuredContent.preview.changes.original_filename'));
        self::assertSame('b.jpg', $b->fresh()->original_filename);
        $this->confirm('product_images_manage', $rename);
        self::assertSame('prednja-strana-laptopa.jpg', $b->fresh()->original_filename);
        self::assertStringContainsString('alt', $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'rename', 'image_id' => (int) $b->id])));
    }

    public function test_images_delete_removes_the_file_promotes_the_next_and_protects_the_last_image_of_an_active_product(): void
    {
        [$a, $b] = [$this->image($this->product, 'a.jpg', true, 10), $this->image($this->product, 'b.jpg', false, 20)];
        $args = ['product_id' => $this->product->id, 'action' => 'delete', 'image_id' => (int) $a->id];

        $preview = $this->preview('product_images_manage', $args);
        self::assertSame($b->id, $preview->json('result.structuredContent.preview.changes.next_primary_image_id'));
        self::assertStringContainsString('NEPOVRATNO', implode(' ', $preview->json('result.structuredContent.preview.warnings')));
        Storage::disk('public')->assertExists($a->file_path);

        $this->confirm('product_images_manage', $args);
        Storage::disk('public')->assertMissing($a->file_path);
        self::assertNull(ProductImage::query()->find($a->id));
        self::assertTrue((bool) $b->fresh()->is_primary);
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.image.deleted')->latest('id')->firstOrFail()->channel);

        // Zadnja slika aktivnog artikla se ne briše; neaktivnom se može.
        $last = ['product_id' => $this->product->id, 'action' => 'delete', 'image_id' => (int) $b->id];
        self::assertStringContainsString('zadnja slika', $this->error($this->preview('product_images_manage', $last)));
        DB::table('products')->where('id', $this->product->id)->update(['status' => 'inactive']);
        $this->confirm('product_images_manage', $last);
        self::assertSame(0, ProductImage::query()->where('product_id', $this->product->id)->count());
    }

    public function test_images_delete_refuses_a_legacy_image(): void
    {
        $legacy = $this->image($this->product, 'l.jpg', true, 10);
        $this->image($this->product, 'm.jpg', false, 20);
        DB::table('product_images')->where('id', $legacy->id)->update(['storage_disk' => 'legacy']);

        self::assertStringContainsString('read-only', $this->error($this->preview('product_images_manage', ['product_id' => $this->product->id, 'action' => 'delete', 'image_id' => (int) $legacy->id])));
        self::assertNotNull(ProductImage::query()->find($legacy->id));
    }

    // ----- product_archive -----

    public function test_archive_hides_the_product_but_keeps_it_visible_to_search_with_status_archived(): void
    {
        $p = $this->product;
        $args = ['product_id' => $p->id, 'version' => $this->version($p)];

        $preview = $this->preview('product_archive', $args);
        self::assertSame(['old' => 'active', 'new' => 'archived'], $preview->json('result.structuredContent.preview.changes.status'));
        self::assertSame('active', Product::query()->findOrFail($p->id)->status);

        $this->confirm('product_archive', $args);
        $fresh = Product::query()->findOrFail($p->id);
        self::assertSame('archived', (string) $fresh->status);
        self::assertNotNull($fresh->deleted_at);
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.archived')->latest('id')->firstOrFail()->channel);

        $archived = collect($this->callTool($this->token, 'catalog_search', ['status' => 'archived'])->json('result.structuredContent.data'));
        self::assertSame([$p->id], $archived->pluck('id')->all());
        self::assertNotContains($p->id, collect($this->callTool($this->token, 'catalog_search', ['q' => 'MCP-SKU'])->json('result.structuredContent.data'))->pluck('id')->all());
        self::assertSame('archived', $this->callTool($this->token, 'catalog_get', ['id' => $p->id])->json('result.structuredContent.data.status'));

        self::assertStringContainsString('već arhiviran', $this->error($this->preview('product_archive', ['product_id' => $p->id, 'version' => $this->version($p)])));
    }

    public function test_permanent_delete_needs_the_sku_as_confirm_and_is_refused_when_there_is_history(): void
    {
        // Fixture artikal ima narudžbu: trajno brisanje je odbijeno čak i uz tačan SKU.
        $withOrder = ['product_id' => $this->product->id, 'version' => $this->version($this->product), 'permanent' => true, 'confirm' => 'MCP-SKU-1'];
        self::assertStringContainsString('Porudžbine', $this->error($this->preview('product_archive', $withOrder)));
        self::assertNotNull(Product::query()->find($this->product->id));

        $p = $this->makeProduct('DEL-1');
        $images = $this->threeImages($p);
        $base = ['product_id' => $p->id, 'version' => $this->version($p), 'permanent' => true];
        foreach ([[], ['confirm' => 'del-1'], ['confirm' => 'DEL-2']] as $wrong) {
            self::assertStringContainsString('tačno jednak SKU', $this->error($this->preview('product_archive', $base + $wrong)));
        }
        self::assertStringContainsString('samo uz permanent', $this->error($this->preview('product_archive', ['product_id' => $p->id, 'version' => $this->version($p), 'confirm' => 'DEL-1'])));

        $args = $base + ['confirm' => 'DEL-1'];
        $preview = $this->preview('product_archive', $args);
        $text = implode(' | ', $preview->json('result.structuredContent.preview.will_delete'));
        self::assertStringContainsString('3 slika', $text);
        self::assertStringContainsString('3 vrijednosti specifikacija', $text);
        self::assertNotNull(Product::query()->find($p->id));
        Storage::disk('public')->assertExists($images[0]->file_path);

        // confirm je dio potpisanih argumenata: drugi poziv bez njega ili sa drugim tekstom ne prolazi.
        $token = $preview->json('result.structuredContent.confirm_token');
        self::assertTrue($this->callTool($this->token, 'product_archive', $base + ['confirm_token' => $token])->json('result.isError'));
        self::assertNotNull(Product::query()->find($p->id));

        $done = $this->callTool($this->token, 'product_archive', $args + ['confirm_token' => $token])->assertOk();
        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertNull(Product::query()->find($p->id));
        self::assertSame(0, ProductImage::query()->where('product_id', $p->id)->count());
        self::assertSame(0, DB::table('product_spec_values')->where('product_id', $p->id)->count());
        self::assertSame([], Storage::disk('public')->allFiles('products/'.$p->id));
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.purged')->latest('id')->firstOrFail()->channel);
    }

    // ----- notify i status -----

    /** @return array<string,mixed> */
    private function createArgs(array $extra = []): array
    {
        return array_merge([
            'name' => 'HP ProBook 450', 'brand' => 'HP', 'product_type' => 'Laptopovi', 'price_amount' => 900, 'price_currency' => 'EUR',
            'description' => 'Laptop.', 'stock_quantity' => 4, 'sku' => 'NOTIFY-1', 'images' => [['base64' => base64_encode($this->plainJpeg(40, 30)), 'alt' => 'Prednja']],
        ], $extra);
    }

    private function enableProductEmails(): void
    {
        app(SettingsService::class)->putMany(['product_email_new_items_enabled' => '1'], $this->super->id);
    }

    private function productEmails(): int
    {
        return OrderEmailOutbox::query()->where('event_type', 'product_published')->count();
    }

    public function test_product_create_with_notify_false_activates_without_any_announcement(): void
    {
        $this->enableProductEmails();
        $args = $this->createArgs();

        $preview = $this->preview('product_create', $args)->json('result.structuredContent.preview');
        self::assertSame('active', $preview['product']['status']);
        self::assertFalse($preview['notifications']['notify']);
        self::assertStringContainsString('NE šalju', $preview['notifications']['napomena']);

        $done = $this->confirm('product_create', $args);
        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertSame('active', $done->json('result.structuredContent.data.product.status'));
        self::assertSame(0, $done->json('result.structuredContent.data.announcement_count'));
        self::assertSame(0, $this->productEmails());
    }

    public function test_product_create_with_notify_true_says_who_gets_it_and_queues_announcements(): void
    {
        $this->enableProductEmails();
        $args = $this->createArgs(['sku' => 'NOTIFY-2', 'notify' => true]);

        $notifications = $this->preview('product_create', $args)->json('result.structuredContent.preview.notifications');
        self::assertTrue($notifications['notify']);
        self::assertStringContainsString('aktivnih korisnika sa e-mail adresom', $notifications['e_mail']);
        self::assertStringContainsString('ŠALJE', $notifications['napomena']);
        self::assertSame(0, $this->productEmails());

        $done = $this->confirm('product_create', $args);
        self::assertGreaterThan(0, $done->json('result.structuredContent.data.announcement_count'));
        self::assertSame($done->json('result.structuredContent.data.announcement_count'), $this->productEmails());
    }

    public function test_product_create_status_draft_makes_a_draft_even_when_ready_and_set_status_respects_notify(): void
    {
        $this->enableProductEmails();
        $args = $this->createArgs(['sku' => 'DRAFT-READY', 'status' => 'draft']);
        $preview = $this->preview('product_create', $args)->json('result.structuredContent.preview');
        self::assertSame('draft', $preview['product']['status']);
        self::assertStringContainsString('draft', implode(' ', $preview['warnings']));

        $id = (int) $this->confirm('product_create', $args)->json('result.structuredContent.data.product.id');
        self::assertSame('draft', Product::query()->findOrFail($id)->status);
        self::assertSame(0, $this->productEmails());

        // Aktivacija bez notify: nula obavještenja; pregled to kaže.
        $activate = ['product_id' => $id, 'status' => 'active'];
        $p = $this->preview('set_product_status', $activate)->json('result.structuredContent.preview');
        self::assertFalse($p['may_queue_announcements']);
        self::assertStringContainsString('NE šalju', $p['notifications']['napomena']);
        $done = $this->confirm('set_product_status', $activate);
        self::assertSame('active', Product::query()->findOrFail($id)->status);
        self::assertSame(0, $done->json('result.structuredContent.data.announcement_count'));
        self::assertSame(0, $this->productEmails());

        // Isti tok sa notify:true šalje obavještenja.
        $second = (int) $this->confirm('product_create', $this->createArgs(['sku' => 'DRAFT-READY-2', 'status' => 'draft']))->json('result.structuredContent.data.product.id');
        $withNotify = ['product_id' => $second, 'status' => 'active', 'notify' => true];
        self::assertTrue($this->preview('set_product_status', $withNotify)->json('result.structuredContent.preview.may_queue_announcements'));
        $sent = $this->confirm('set_product_status', $withNotify);
        self::assertGreaterThan(0, $sent->json('result.structuredContent.data.announcement_count'));
        self::assertSame($sent->json('result.structuredContent.data.announcement_count'), $this->productEmails());
    }

    public function test_notify_must_be_a_boolean_and_status_must_be_draft_or_active(): void
    {
        self::assertStringContainsString('notify', $this->error($this->preview('product_create', $this->createArgs(['notify' => 'da']))));
        self::assertTrue($this->callTool($this->token, 'product_create', $this->createArgs(['status' => 'archived']))->json('result.isError'));
        self::assertStringContainsString('notify', $this->error($this->preview('set_product_status', ['product_id' => $this->product->id, 'status' => 'inactive', 'notify' => 1])));
    }

    // ----- slike: automatsko smanjenje -----

    private function pngOfSize(int $w, int $h): string
    {
        $image = imagecreatetruecolor($w, $h);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    public function test_image_over_the_dimension_limit_is_shrunk_to_1600px_jpeg_instead_of_refused(): void
    {
        $args = $this->createArgs(['sku' => 'BIG-1', 'images' => [['base64' => base64_encode($this->pngOfSize(8001, 10)), 'alt' => 'Široka']]]);
        $preview = $this->preview('product_create', $args)->json('result.structuredContent.preview.images.0');
        self::assertSame('image/jpeg', $preview['mime']);
        self::assertSame(1600, $preview['width']);
        self::assertLessThanOrEqual(ImageIntake::MAX_BYTES, $preview['bytes']);
        self::assertStringContainsString('8001x10 px', $preview['smanjeno']);

        $done = $this->confirm('product_create', $args);
        self::assertFalse($done->json('result.isError'), $done->getContent());
        $image = ProductImage::query()->latest('id')->firstOrFail();
        self::assertSame('image/jpeg', $image->mime_type);
        $size = getimagesize(Storage::disk('public')->path($image->file_path));
        self::assertSame(1600, $size[0]);
    }

    public function test_image_over_five_megabytes_is_shrunk_when_the_call_limit_allows_it(): void
    {
        config(['mcp.image_call_max_bytes' => 12 * 1024 * 1024]);
        $jpeg = $this->plainJpeg(40, 30);
        $big = $jpeg.str_repeat("\0", 5 * 1024 * 1024 + 1 - strlen($jpeg));

        $preview = $this->preview('product_create', $this->createArgs(['sku' => 'BIG-2', 'images' => [['base64' => base64_encode($big)]]]))->json('result.structuredContent.preview.images.0');
        self::assertLessThan(ImageIntake::MAX_BYTES, $preview['bytes']);
        self::assertStringContainsString('MB', $preview['smanjeno']);

        // Image u granicama (tačno 5 MB i 8000 px) se ne dira.
        $exact = $jpeg.str_repeat("\0", 5 * 1024 * 1024 - strlen($jpeg));
        $same = $this->preview('product_create', $this->createArgs(['sku' => 'BIG-3', 'images' => [['base64' => base64_encode($exact)]]]))->json('result.structuredContent.preview.images.0');
        self::assertSame(5 * 1024 * 1024, $same['bytes']);
        self::assertArrayNotHasKey('smanjeno', $same);
    }

    public function test_image_beyond_the_processing_limit_is_still_refused(): void
    {
        $message = $this->error($this->preview('product_create', $this->createArgs(['sku' => 'BIG-4', 'images' => [['base64' => base64_encode($this->pngOfSize(12001, 10))]]])));
        self::assertSame('Slika 1: Slika je prevelika: najviše 12000 x 12000 piksela (veće se ne smanjuju automatski).', $message);
        self::assertNull(Product::query()->where('sku', 'BIG-4')->first());
    }
}
