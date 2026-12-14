<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SystemHealthService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class SystemHealthLogWindowTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 12:00:00');
        $this->path = tempnam(sys_get_temp_dir(), 'shlog');
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function line(string $when, string $level): string
    {
        return "[$when] production.$level: something happened\n";
    }

    public function test_counts_only_last_24_hours_by_timestamp(): void
    {
        file_put_contents($this->path, $this->line('2026-12-12 09:00:00', 'ERROR')
            .$this->line('2026-12-13 11:59:59', 'ERROR')
            .$this->line('2026-12-13 12:30:00', 'CRITICAL')
            .$this->line('2026-12-14 08:00:00', 'INFO')
            .$this->line('2026-12-14 09:00:00', 'ERROR'));

        $result = (new SystemHealthService())->logErrorWindow($this->path);

        self::assertSame(['count' => 2, 'partial' => false, 'oversize' => false], $result);
    }

    public function test_oversized_log_is_warned_instead_of_reported_as_zero(): void
    {
        // Old entries first, recent ones in the tail; the head is never read.
        file_put_contents($this->path, $this->line('2026-12-01 00:00:00', 'ERROR').str_repeat("x\n", 600)
            .$this->line('2026-12-14 10:00:00', 'ERROR'));

        $result = (new SystemHealthService())->logErrorWindow($this->path, tailBytes: 200, maxBytes: 500);

        self::assertSame(1, $result['count']);
        self::assertTrue($result['oversize']);
    }

    public function test_tail_that_does_not_reach_back_24_hours_is_marked_partial(): void
    {
        file_put_contents($this->path, str_repeat($this->line('2026-12-14 10:00:00', 'ERROR'), 50));

        $result = (new SystemHealthService())->logErrorWindow($this->path, tailBytes: 300, maxBytes: 10_000_000);

        self::assertTrue($result['partial']);
        self::assertGreaterThan(0, $result['count']);
        self::assertFalse($result['oversize']);
    }

    public function test_missing_or_empty_log_is_clean(): void
    {
        $service = new SystemHealthService();
        file_put_contents($this->path, '');

        self::assertSame(['count' => 0, 'partial' => false, 'oversize' => false], $service->logErrorWindow($this->path));
        self::assertSame(['count' => 0, 'partial' => false, 'oversize' => false], $service->logErrorWindow($this->path.'.missing'));
    }
}
