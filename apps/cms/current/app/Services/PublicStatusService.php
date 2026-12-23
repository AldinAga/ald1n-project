<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BackupRun;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

/**
 * State of the public status page (/up): cheap live checks and a 30 day history
 * kept in a small JSON file, so both work while the database is down.
 * States are words only; nothing about the host, versions or errors leaves this class.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PublicStatusService
{
    public const DAYS = 30;

    public const COMPONENTS = [
        'app' => 'Aplikacija',
        'database' => 'Baza',
        'cache' => 'Keš',
        'scheduler' => 'Zakazani poslovi',
        'backup' => 'Sigurnosne kopije',
    ];

    private const SAMPLE_SECONDS = 300;

    /** A day may miss this many samples (deploy, maintenance) before it counts as partial. */
    private const MISSED_ALLOWED = 2;

    public function path(): string
    {
        return storage_path('app/private/status-history.json');
    }

    /**
     * Current state per component: ok, warn, down or unknown.
     * A failing health listener marks the application down; in debug mode it is rethrown, as Laravel does.
     *
     * @return array<string,string>
     */
    public function current(): array
    {
        $app = 'ok';
        try {
            Event::dispatch(new DiagnosingHealth());
        } catch (Throwable $exception) {
            if (app()->hasDebugModeEnabled()) {
                throw $exception;
            }
            report($exception);
            $app = 'down';
        }

        $database = $this->database();

        return [
            'app' => $app,
            'database' => $database,
            'cache' => $this->cache(),
            'scheduler' => $this->scheduler(),
            'backup' => $database === 'ok' ? $this->backup() : 'unknown',
        ];
    }

    public function record(): void
    {
        $states = $this->current();
        // The sample itself is the proof that the scheduler runs.
        $states['scheduler'] = 'ok';

        $now = now();
        $history = $this->history();
        $history['since'] ??= $now->getTimestamp();
        $history['last'] = $now->getTimestamp();

        $day = $now->format('Y-m-d');
        $entry = $history['days'][$day] ?? ['n' => 0];
        $entry['n']++;
        foreach ($states as $key => $state) {
            if ($state === 'warn' || $state === 'down') {
                $entry[$state][$key] = ($entry[$state][$key] ?? 0) + 1;
            }
        }
        $history['days'][$day] = $entry;

        $oldest = $now->copy()->subDays(self::DAYS - 1)->format('Y-m-d');
        $history['days'] = array_filter($history['days'], static fn (string $date): bool => $date >= $oldest, ARRAY_FILTER_USE_KEY);

        File::ensureDirectoryExists(dirname($this->path()));
        // Temporary file plus rename: a reader never sees half a file.
        File::replace($this->path(), json_encode($history, JSON_THROW_ON_ERROR));
    }

    /**
     * Last 30 days, oldest first, per component: ok, warn, down or none (before the first sample).
     *
     * @return array<string,array<string,string>> component => [Y-m-d => state]
     */
    public function days(): array
    {
        $history = $this->history();
        $since = isset($history['since']) ? Carbon::createFromTimestamp($history['since'], config('app.timezone')) : null;
        $now = now();
        $out = array_fill_keys(array_keys(self::COMPONENTS), []);

        for ($back = self::DAYS - 1; $back >= 0; $back--) {
            $start = $now->copy()->subDays($back)->startOfDay();
            $date = $start->format('Y-m-d');
            $entry = $history['days'][$date] ?? ['n' => 0];
            $measured = $since !== null && $date >= $since->format('Y-m-d');

            $expected = 0;
            if ($measured) {
                $from = max($start->getTimestamp(), $since->getTimestamp());
                $to = min($start->copy()->addDay()->getTimestamp(), $now->getTimestamp());
                $expected = intdiv(max(0, $to - $from), self::SAMPLE_SECONDS);
            }

            foreach ($out as $key => $_) {
                $down = $entry['down'][$key] ?? 0;
                $warn = $entry['warn'][$key] ?? 0;
                $out[$key][$date] = match (true) {
                    !$measured => 'none',
                    $entry['n'] === 0 => $expected > self::MISSED_ALLOWED ? 'down' : 'none',
                    $down === $entry['n'] => 'down',
                    $down + $warn > 0, $entry['n'] < $expected - self::MISSED_ALLOWED => 'warn',
                    default => 'ok',
                };
            }
        }

        return $out;
    }

    /** @return array{since?:int,last?:int,days:array<string,array<string,mixed>>} */
    private function history(): array
    {
        try {
            $data = is_file($this->path()) ? json_decode((string) file_get_contents($this->path()), true) : null;
        } catch (Throwable) {
            $data = null;
        }

        return is_array($data) && is_array($data['days'] ?? null) ? $data : ['days' => []];
    }

    private function database(): string
    {
        try {
            // Own connection with a short connect timeout, so a hanging server cannot hang the page.
            $config = (array) config('database.connections.'.config('database.default'));
            $config['options'] = [PDO::ATTR_TIMEOUT => 2] + (array) ($config['options'] ?? []);
            config(['database.connections.status_probe' => $config]);
            DB::connection('status_probe')->select('select 1');

            return 'ok';
        } catch (Throwable) {
            return 'down';
        } finally {
            DB::purge('status_probe');
        }
    }

    private function cache(): string
    {
        try {
            $value = bin2hex(random_bytes(8));
            Cache::put('public_status_probe', $value, 30);

            return Cache::get('public_status_probe') === $value ? 'ok' : 'down';
        } catch (Throwable) {
            return 'down';
        }
    }

    private function scheduler(): string
    {
        $last = $this->history()['last'] ?? null;
        if ($last === null) {
            return 'unknown';
        }
        $age = now()->getTimestamp() - $last;

        return $age <= 660 ? 'ok' : ($age <= 1800 ? 'warn' : 'down');
    }

    private function backup(): string
    {
        try {
            $finished = BackupRun::query()->where('status', 'completed')->latest('started_at')->first()?->finished_at;

            return $finished !== null && abs($finished->diffInHours(now())) <= 26 ? 'ok' : 'warn';
        } catch (Throwable) {
            return 'unknown';
        }
    }
}
