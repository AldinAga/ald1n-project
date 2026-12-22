<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\McpTokenService;
use App\Mcp\Redactor;
use App\Mcp\ToolContext;
use App\Mcp\ToolException;
use App\Mcp\ToolRegistry;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\McpFixtures;
use Tests\TestCase;

/** Author: Ald1n <https://ald1n.com> */
final class McpAfterSalesSalesToolsTest extends TestCase
{
    use McpFixtures;
    use RefreshDatabase;

    private const TOOLS = ['after_sales_list', 'warranties_list', 'subagent_sales'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false]);
        $this->seedMcpFixture();
        $this->seedAfterSalesFixture();
    }

    /** @param array<string,mixed> $args @return array<string,mixed> */
    private function runAs(User $user, string $tool, array $args = []): array
    {
        return app(ToolRegistry::class)->find($tool)->run($args, new ToolContext($user, new PersonalAccessToken(), new Redactor(false)));
    }

    public function test_filters(): void
    {
        $token = $this->mcpToken();
        $data = fn (string $tool, array $args): array => $this->callTool($token, $tool, $args)->json('result.structuredContent.data');

        self::assertCount(1, $data('after_sales_list', ['open_only' => true, 'status' => 'open']));
        self::assertCount(0, $data('after_sales_list', ['status' => 'closed']));
        self::assertCount(1, $data('warranties_list', ['expiring_in_days' => 10]));
        self::assertCount(0, $data('warranties_list', ['expiring_in_days' => 9]));
        self::assertCount(0, $data('subagent_sales', ['period' => 'year']), 'Podrazumijevani obuhvat su samo završene narudžbe.');
        self::assertTrue($this->callTool($token, 'after_sales_list', ['status' => 'nepoznat'])->json('result.isError'));
        self::assertTrue($this->callTool($token, 'subagent_sales', ['date_from' => '2026-02-01', 'date_to' => '2026-01-01'])->json('result.isError'));
    }

    public function test_token_of_a_non_superadmin_is_rejected(): void
    {
        $admin = $this->makeUser('mcp-admin', 'admin');
        $token = $admin->createToken('mcp:forged', [McpTokenService::ABILITY_READ], now()->addDay())->plainTextToken;

        foreach (self::TOOLS as $tool) {
            $response = $this->callTool($token, $tool);
            self::assertContains($response->getStatusCode(), [401, 403], $tool);
            self::assertStringNotContainsString('MCP-1', (string) $response->getContent(), $tool);
        }
    }

    public function test_row_scope_follows_the_web_rules(): void
    {
        $admin = $this->makeUser('mcp-admin', 'admin');
        self::assertSame([], $this->runAs($admin, 'after_sales_list')['data']);
        self::assertSame([], $this->runAs($admin, 'warranties_list')['data']);
        self::assertSame([], $this->runAs($admin, 'subagent_sales', ['scope' => 'active'])['data']);

        $this->order->forceFill(['supplier_user_id' => $admin->id])->save();
        self::assertCount(1, $this->runAs($admin, 'after_sales_list')['data']);
        self::assertCount(1, $this->runAs($admin, 'warranties_list')['data']);
        self::assertCount(1, $this->runAs($admin, 'subagent_sales', ['scope' => 'active'])['data']);
    }

    public function test_subagent_report_is_closed_to_non_operators(): void
    {
        $this->expectException(ToolException::class);
        $this->runAs($this->agent, 'subagent_sales');
    }
}
