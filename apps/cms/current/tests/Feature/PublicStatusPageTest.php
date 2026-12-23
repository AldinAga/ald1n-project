<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BackupRun;
use App\Services\PublicStatusService;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/** @author Ald1n <https://ald1n.com> */
final class PublicStatusPageTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir().'/a1-status-'.bin2hex(random_bytes(6));
        $this->app->useStoragePath($this->storage);
        config(['app.debug' => false]);
        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    public function test_up_is_the_public_status_page_without_session_or_details(): void
    {
        $response = $this->get('/up')->assertOk()
            ->assertSee('Stanje sistema')
            ->assertSee('Nazad na vrh')
            ->assertSee('Zakazani poslovi')
            ->assertDontSee((string) config('app.version'))
            ->assertDontSee(PHP_VERSION)
            ->assertDontSee(base_path())
            ->assertDontSee('csrf-token');

        self::assertSame([], $response->headers->getCookies());
        self::assertSame('ok', $this->state($response, 'database'));
        self::assertSame('ok', $this->state($response, 'cache'));
        // Nothing measured yet: no invented history and no false alarm.
        self::assertSame('unknown', $this->state($response, 'scheduler'));
        self::assertSame(['none'], array_values(array_unique(app(PublicStatusService::class)->days()['app'])));

        $route = Route::getRoutes()->match(request()->create('/up'));
        self::assertContains('web', $route->excludedMiddleware());
        self::assertContains('throttle:120,1,status', $route->gatherMiddleware());
    }

    public function test_failing_health_listener_still_gives_500_without_the_message(): void
    {
        Event::listen(DiagnosingHealth::class, static function (): void {
            throw new RuntimeException('tajna-poruka-greske');
        });

        $response = $this->get('/up')->assertStatus(500)->assertDontSee('tajna-poruka-greske')->assertSee('Imamo prekid u radu');

        self::assertSame('down', $this->state($response, 'app'));
    }

    public function test_page_renders_red_while_the_database_is_down(): void
    {
        $default = config('database.default');
        config([
            'database.connections.broken' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'nema', 'username' => 'nema', 'password' => ''],
            'database.default' => 'broken',
        ]);

        try {
            $response = $this->get('/up');
        } finally {
            config(['database.default' => $default]);
        }

        $response->assertOk()->assertSee('Imamo prekid u radu')->assertDontSee('127.0.0.1')->assertDontSee('SQLSTATE');
        self::assertSame('down', $this->state($response, 'database'));
        self::assertSame('unknown', $this->state($response, 'backup'));
    }

    public function test_backup_age_decides_between_ok_and_warning(): void
    {
        self::assertSame('warn', $this->state($this->get('/up'), 'backup'));

        BackupRun::query()->forceCreate([
            'backup_key' => 'status-test',
            'backup_type' => 'daily',
            'status' => 'completed',
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHours(2),
        ]);

        self::assertSame('ok', $this->state($this->get('/up'), 'backup'));
    }

    public function test_sample_command_drives_scheduler_state_and_history(): void
    {
        $service = app(PublicStatusService::class);
        $this->artisan('app:status-sample')->assertExitCode(0);

        self::assertFileExists($service->path());
        self::assertSame('ok', $this->state($this->get('/up'), 'scheduler'));
        self::assertSame('ok', $service->days()['database']['2026-06-15']);

        $this->travel(20)->minutes();
        self::assertSame('warn', $this->state($this->get('/up'), 'scheduler'));

        // Two full days without a sample: 16.06. is an outage, days before the first sample stay empty.
        $this->travel(2)->days();
        $days = $service->days()['database'];
        self::assertCount(30, $days);
        self::assertSame('none', $days['2026-06-14']);
        self::assertSame('warn', $days['2026-06-15']);
        self::assertSame('down', $days['2026-06-16']);
        self::assertSame('down', $this->state($this->get('/up'), 'scheduler'));
    }

    public function test_history_is_limited_to_thirty_days(): void
    {
        $service = app(PublicStatusService::class);
        $service->record();
        $this->travel(40)->days();
        $service->record();

        $history = json_decode((string) file_get_contents($service->path()), true);

        self::assertSame(['2026-07-25'], array_keys($history['days']));
    }

    private function state(TestResponse $response, string $component): string
    {
        self::assertSame(1, preg_match('/data-component="'.$component.'" data-state="([a-z]+)"/', (string) $response->getContent(), $match));

        return $match[1];
    }
}
