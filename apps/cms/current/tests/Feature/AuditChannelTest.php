<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/** SA-06: audit zapis nosi izvor (web, mobile, mcp, cli); stari redovi su "Nepoznato". */
final class AuditChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_logger_derives_channel_from_request_context(): void
    {
        $logger = app(AuditLogger::class);
        $channel = fn (Request $request): ?string => $logger->log('t.action', 'predmet', request: $request)->channel;

        self::assertSame('web', $channel(Request::create('/admin/orders', 'POST')));
        self::assertSame('web', $channel(Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '203.0.113.1'])->setRouteResolver(fn () => new \Illuminate\Routing\Route('GET', '/', []))));
        self::assertSame('mobile', $channel(Request::create('/api/v1/admin/orders', 'POST')));
        self::assertSame('mcp', $channel(Request::create('/mcp', 'POST')));
        // Konzola: lazni zahtjev "/" bez rute.
        self::assertSame('cli', $channel(Request::create('/', 'GET')));
    }

    public function test_list_filters_by_channel_marks_legacy_rows_unknown_and_exports_it(): void
    {
        $this->seed(CoreAccessSeeder::class);
        $super = User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'), 'username' => 'audit-channel',
            'email' => 'audit-channel@test.local', 'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
        $make = fn (string $subject, ?string $channel) => AuditLog::query()->create([
            'action' => 'x.y', 'level' => 'info', 'subject' => $subject, 'channel' => $channel, 'created_at' => now(),
        ]);
        $make('red-web', 'web');
        $make('red-mobilna', 'mobile');
        $make('red-mcp', 'mcp');
        $make('red-staro', null);

        $html = $this->actingAs($super)->get(route('admin.audit.index'))->assertOk()->getContent();
        self::assertStringContainsString('Nepoznato', $html);
        self::assertStringContainsString('Mobilna', $html);

        $mcp = $this->actingAs($super)->get(route('admin.audit.index', ['channel' => 'mcp']))->assertOk()->getContent();
        self::assertStringContainsString('red-mcp', $mcp);
        self::assertStringNotContainsString('red-web', $mcp);
        self::assertStringNotContainsString('red-staro', $mcp);

        $unknown = $this->actingAs($super)->get(route('admin.audit.index', ['channel' => 'unknown']))->assertOk()->getContent();
        self::assertStringContainsString('red-staro', $unknown);
        self::assertStringNotContainsString('red-web', $unknown);

        $response = $this->actingAs($super)->get(route('admin.audit.csv', ['channel' => 'mobile']))->assertOk();
        $csv = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : (string) $response->getContent();
        self::assertStringContainsString('Kanal', $csv);
        self::assertStringContainsString('red-mobilna;', $csv);
        self::assertStringContainsString('Mobilna', $csv);
        self::assertStringNotContainsString('red-web', $csv);
    }
}