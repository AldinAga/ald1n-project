<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/** Web lista i CSV audita koriste isti prikaz detalja kao API. */
final class AuditListPresenterTest extends TestCase
{
    use RefreshDatabase;

    private const MARKERS = ['marker-zaglavlje-1', 'marker-kolacic-2', 'marker-agent-3', 'marker-telo-4', 'marker-ugnijezdeno-5'];

    public function test_web_list_and_csv_omit_fields_removed_by_the_shared_presenter(): void
    {
        $this->seed(CoreAccessSeeder::class);
        $super = User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'), 'username' => 'audit-super',
            'email' => 'audit-super@test.local', 'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
        SecurityEvent::query()->create([
            'user_id' => $super->id, 'event_type' => 'test.event', 'severity' => 'info', 'request_id' => 'req-1', 'route_name' => 'r.test',
            'method' => 'GET', 'ip_address' => '203.0.113.7', 'user_agent' => 'Mozilla',
            'context_json' => [
                'headers' => ['x-a' => self::MARKERS[0]],
                'cookies' => ['c' => self::MARKERS[1]],
                'user_agent' => self::MARKERS[2],
                'raw_body' => self::MARKERS[3],
                'nested' => ['request_headers' => ['x-b' => self::MARKERS[4]]],
                'kept' => 'vidljivo-polje',
            ],
            'created_at' => now(),
        ]);

        $html = $this->actingAs($super)->get(route('admin.audit.index', ['source' => 'security']))->assertOk()->getContent();
        $csv = $this->csv($this->actingAs($super)->get(route('admin.audit.csv', ['source' => 'security'])));

        self::assertStringContainsString('vidljivo-polje', $html);
        self::assertStringContainsString('vidljivo-polje', $csv);
        foreach (self::MARKERS as $marker) {
            self::assertStringNotContainsString($marker, $html, 'web: '.$marker);
            self::assertStringNotContainsString($marker, $csv, 'csv: '.$marker);
        }
    }

    private function csv(\Illuminate\Testing\TestResponse $response): string
    {
        $response->assertOk();

        return $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : (string) $response->getContent();
    }
}
