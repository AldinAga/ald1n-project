<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BackupRun;
use App\Models\OrderEmailOutbox;
use App\Models\SecurityEvent;
use App\Models\SystemHealthSnapshot;
use App\Models\SystemRuntimeState;
use App\Support\DiskSpaceHealthPolicy;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class SystemHealthService
{
    /** @return array{status:string,checks:list<array{key:string,label:string,status:string,message:string}>,metrics:array<string,mixed>,checked_at:string} */
    public function inspect(): array
    {
        $checks = [];
        $add = static function (string $key, string $label, string $status, string $message) use (&$checks): void {
            $checks[] = compact('key', 'label', 'status', 'message');
        };

        $add('app_debug', 'Produkcioni debug', config('app.debug') ? 'critical' : 'healthy', config('app.debug') ? 'APP_DEBUG mora biti false.' : 'APP_DEBUG je isključen.');
        $add('environment', 'Aplikaciono okruženje', app()->environment('production') ? 'healthy' : 'warning', 'APP_ENV='.(string) app()->environment());
        $add('redis_disabled', 'Redis', !array_key_exists('redis', (array) config('database.connections')) ? 'healthy' : 'warning', 'Redis ostaje isključen iz runtime arhitekture.');

        $runtimeOk = true;
        $runtimeMessages = [];
        foreach ([
            storage_path('framework/sessions'), storage_path('framework/cache/data'),
            storage_path('framework/views'), storage_path('logs'), base_path('bootstrap/cache'),
        ] as $directory) {
            $ok = is_dir($directory) && is_writable($directory);
            $runtimeOk = $runtimeOk && $ok;
            if (!$ok) $runtimeMessages[] = $directory;
        }
        $add('runtime', 'Runtime direktorijumi', $runtimeOk ? 'healthy' : 'critical', $runtimeOk ? 'Session, cache, view i log direktorijumi su upisivi.' : 'Nisu upisivi: '.implode(', ', $runtimeMessages));

        $databaseOk = false;
        $pendingMigrations = null;
        try {
            DB::connection()->getPdo();
            $databaseOk = true;
            $pendingMigrations = $this->pendingMigrationCount();
        } catch (Throwable $exception) {
            $add('database', 'Laravel baza', 'critical', $exception->getMessage());
        }
        if ($databaseOk) {
            $add('database', 'Laravel baza', 'healthy', 'Konekcija je uspešna.');
            $add('migrations', 'Migracije', $pendingMigrations === 0 ? 'healthy' : 'critical', $pendingMigrations === 0 ? 'Nema migracija na čekanju.' : 'Migracija na čekanju: '.$pendingMigrations.'.');
        }

        $heartbeat = $this->runtimeState('scheduler_heartbeat');
        $heartbeatAge = $heartbeat?->recorded_at !== null
            ? (int) floor(abs($heartbeat->recorded_at->diffInMinutes(now())))
            : null;
        $schedulerHealthy = $heartbeatAge !== null && $heartbeatAge <= 5;
        $schedulerMessage = $heartbeatAge === null
            ? 'Heartbeat još nije zabeležen.'
            : 'Poslednji heartbeat pre '.$heartbeatAge.' min.';
        if (!$schedulerHealthy) {
            $schedulerMessage .= ' Pokreni `php artisan app:scheduler-heartbeat`, a zatim proveri hosting cron: `* * * * * cd '.base_path().' && '.PHP_BINARY.' artisan schedule:run >> /dev/null 2>&1`.';
        }
        $add('scheduler', 'Laravel scheduler', $schedulerHealthy ? 'healthy' : 'critical', $schedulerMessage);

        $automation = $this->runtimeState('automation_last_success');
        $automationAge = $automation?->recorded_at !== null
            ? (int) floor(abs($automation->recorded_at->diffInHours(now())))
            : null;
        $automationHealthy = $automationAge !== null && $automationAge <= 3;
        $automationMessage = $automationAge === null
            ? 'Uspešno pokretanje još nije zabeleženo.'
            : 'Poslednji uspeh pre '.$automationAge.' h.';
        if (!$automationHealthy) {
            $automationMessage .= ' Pokreni `php artisan app:automation-run` i proveri da scheduler izvršava hourly zadatak.';
        }
        $add('automation', 'Operativna automatizacija', $automationHealthy ? 'healthy' : 'warning', $automationMessage);

        $latestBackup = null;
        try {
            if (Schema::hasTable('backup_runs')) {
                $latestBackup = BackupRun::query()->where('status', 'completed')->latest('started_at')->first();
            }
        } catch (Throwable) {
            $latestBackup = null;
        }
        $backupAge = $latestBackup?->finished_at !== null
            ? (int) floor(abs($latestBackup->finished_at->diffInHours(now())))
            : null;
        $backupStatus = $backupAge === null ? 'warning' : ($backupAge <= 26 ? 'healthy' : 'critical');
        $backupMessage = $backupAge === null
            ? 'Još nema uspešnog backupa.'
            : 'Poslednji backup pre '.$backupAge.' h, '.number_format(((int) $latestBackup->size_bytes) / 1048576, 2, ',', '.').' MB.';
        if ($backupStatus !== 'healthy') {
            $backupMessage .= ' Pokreni `php artisan app:backup-create --type=manual`, proveri rezultat i zadrži dnevni scheduler zadatak u 02:30.';
        }
        $add('backup', 'Bezbednosna kopija', $backupStatus, $backupMessage);

        $backupPathStatus = 'healthy';
        $backupPathMessage = '';
        try {
            $path = app(BackupService::class)->safeBasePath();
            $backupPathMessage = 'Privatni direktorijum: '.$path;
        } catch (Throwable $exception) {
            $backupPathStatus = 'critical';
            $backupPathMessage = $exception->getMessage();
        }
        $add('backup_path', 'Backup lokacija', $backupPathStatus, $backupPathMessage);

        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        $disk = DiskSpaceHealthPolicy::evaluate($free, $total, (array) config('system_health.disk', []));
        $add('disk', 'Prostor na disku', $disk['status'], $disk['message']);

        $securityCritical = 0;
        try {
            if (Schema::hasTable('security_events')) {
                $securityCritical = SecurityEvent::query()->where('severity', 'critical')->where('created_at', '>=', now()->subDay())->count();
            }
        } catch (Throwable) {
            $securityCritical = 0;
        }
        $add('security_events', 'Security događaji / 24h', $securityCritical > 0 ? 'warning' : 'healthy', $securityCritical.' kritičnih događaja.');

        $log = $this->logErrorWindow(storage_path('logs/laravel.log'));
        $logErrors = $log['count'];
        $logMessage = $logErrors.' zapisa ERROR/CRITICAL/ALERT/EMERGENCY.';
        if ($log['partial']) {
            $logMessage = 'Najmanje '.$logMessage.' Provereni su samo poslednji zapisi loga, pa broj može biti veći.';
        }
        if ($log['oversize']) {
            $logMessage .= ' Log je veći od 50 MB: arhiviraj ili rotiraj laravel.log.';
        }
        $add('errors', 'Aplikacione greške / 24h', ($logErrors > 0 || $log['partial'] || $log['oversize']) ? 'warning' : 'healthy', $logMessage);

        $overall = 'healthy';
        foreach ($checks as $check) {
            if ($check['status'] === 'critical') {
                $overall = 'critical';
                break;
            }
            if ($check['status'] === 'warning') $overall = 'warning';
        }

        return [
            'status' => $overall,
            'checks' => $checks,
            'metrics' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => Application::VERSION,
                'app_version' => (string) config('app.version'),
                'last_backup_at' => $latestBackup?->finished_at?->toIso8601String(),
                'scheduler_heartbeat_age_min' => $heartbeatAge,
                'pending_migrations' => $pendingMigrations,
                'security_critical_24h' => $securityCritical,
                'log_errors_24h' => $logErrors,
                'disk_free_bytes' => $free,
                'disk_total_bytes' => $total,
                'disk_free_percent' => $disk['free_percent'],
            ],
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * "Stanje sistema" (SA-03): one traffic-light board built on inspect() plus the mail queue, failed jobs,
     * cache and MCP state. Never contains secrets, env values or tokens.
     *
     * @param array<string,mixed>|null $report result of inspect() when the caller already has it
     * @return array{status:string,items:list<array{key:string,label:string,status:string,value:string,detail:string,route:?string}>,counts:array{healthy:int,warning:int,critical:int},checked_at:string}
     */
    public function statusBoard(?array $report = null): array
    {
        $report ??= $this->inspect();
        $checks = [];
        foreach ($report['checks'] as $check) $checks[$check['key']] = $check;
        $metrics = $report['metrics'];
        $items = [];
        $add = static function (string $key, string $label, string $status, string $value, string $detail, ?string $route = null) use (&$items): void {
            $items[] = compact('key', 'label', 'status', 'value', 'detail', 'route');
        };
        $worst = static function (string ...$statuses): string {
            return in_array('critical', $statuses, true) ? 'critical' : (in_array('warning', $statuses, true) ? 'warning' : 'healthy');
        };

        $lastBackup = $metrics['last_backup_at'] ?? null;
        $add('backup', 'Backup', $checks['backup']['status'] ?? 'warning',
            $lastBackup !== null ? \Illuminate\Support\Carbon::parse($lastBackup)->format('d.m.Y H:i') : 'Nema backupa',
            (string) ($checks['backup']['message'] ?? ''), 'admin.settings.system-health.index');

        $mail = $this->mailQueueState();
        $add('mail_queue', 'Red e-pošte', $mail['status'], $mail['value'], $mail['detail'], 'admin.settings.order-emails.index');

        $failedJobs = $this->failedJobsCount();
        if ($failedJobs !== null) {
            $add('failed_jobs', 'Neuspjeli poslovi', $failedJobs > 0 ? 'warning' : 'healthy', (string) $failedJobs,
                $failedJobs > 0 ? 'Poslovi u tablici failed_jobs čekaju pregled ili ponovno pokretanje.' : 'Nema neuspjelih poslova.');
        }

        $age = $metrics['scheduler_heartbeat_age_min'] ?? null;
        $add('scheduler', 'Cron (schedule:run)',
            $age === null ? 'warning' : ($age <= 5 ? 'healthy' : 'critical'),
            $age === null ? 'Nepotvrđeno' : 'Prije '.$age.' min',
            $age === null ? 'Heartbeat još nije zabilježen, pa se rad crona ne može potvrditi.' : (string) ($checks['scheduler']['message'] ?? ''),
            'admin.settings.automation.index');

        $errors = (int) ($metrics['log_errors_24h'] ?? 0);
        $add('errors', 'Greške u logu / 24h', $checks['errors']['status'] ?? 'warning', (string) $errors, (string) ($checks['errors']['message'] ?? ''), 'admin.audit.index');

        $add('version', 'Verzija i izdanje', $checks['app_debug']['status'] ?? 'healthy', 'v'.$metrics['app_version'],
            'PHP '.$metrics['php_version'].' · Laravel '.$metrics['laravel_version'].' · okruženje '.app()->environment().'.');

        $dbStatus = $worst($checks['database']['status'] ?? 'critical', $checks['migrations']['status'] ?? 'healthy');
        $add('database', 'Baza', $dbStatus, $dbStatus === 'healthy' ? 'Radi' : 'Problem',
            ($checks['database']['status'] ?? 'critical') !== 'healthy' ? 'Konekcija nije uspjela.' : (string) ($checks['migrations']['message'] ?? ''));

        $cacheOk = $this->cacheRoundTrip();
        $add('cache', 'Keš', $cacheOk ? 'healthy' : 'critical', $cacheOk ? 'Radi' : 'Ne radi', $cacheOk ? 'Upis i čitanje iz keša su uspjeli.' : 'Upis ili čitanje iz keša nije uspjelo.');

        $mcpOn = (bool) config('mcp.enabled');
        $mcpRisk = $mcpOn && app()->environment('production') && !config('mcp.require_https');
        $add('mcp', 'MCP', $mcpRisk ? 'warning' : 'healthy', $mcpOn ? 'Uključen' : 'Isključen',
            $mcpRisk ? 'MCP je uključen bez obaveznog HTTPS-a.' : ($mcpOn ? 'Ruta /mcp prima zahtjeve s važećim tokenom.' : 'Ruta /mcp odgovara 404.'));

        $counts = ['healthy' => 0, 'warning' => 0, 'critical' => 0];
        foreach ($items as $item) $counts[$item['status']]++;

        return [
            'status' => $worst(...array_column($items, 'status')),
            'items' => $items,
            'counts' => $counts,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /** Short cached copy of statusBoard() for the dashboard card (2 min); a broken cache falls back to a live read. */
    public function statusSummary(): array
    {
        try {
            return Cache::remember('system_status_board_summary', 120, fn (): array => $this->statusBoard());
        } catch (Throwable) {
            return $this->statusBoard();
        }
    }

    /** @return array{status:string,value:string,detail:string} */
    private function mailQueueState(): array
    {
        try {
            if (!Schema::hasTable('order_email_outbox')) {
                return ['status' => 'healthy', 'value' => 'Nije podešeno', 'detail' => 'Tablica reda e-pošte ne postoji.'];
            }
            $pending = OrderEmailOutbox::query()->whereIn('status', ['pending', 'retry'])->count();
            $stale = OrderEmailOutbox::query()->whereIn('status', ['pending', 'retry'])->where('scheduled_for', '<=', now()->subHour())->count();
            $failed = OrderEmailOutbox::query()->where('status', 'failed')->count();
        } catch (Throwable) {
            return ['status' => 'warning', 'value' => 'Nije provjereno', 'detail' => 'Red e-pošte se nije mogao pročitati.'];
        }
        $detail = $failed > 0 ? $failed.' poruka nije poslato.' : 'Nema neuspjelih poruka.';
        if ($stale > 0) $detail .= ' '.$stale.' čeka duže od sat vremena.';

        return [
            'status' => ($failed > 0 || $stale > 0) ? 'warning' : 'healthy',
            'value' => $pending.' na čekanju · '.$failed.' neuspjelo',
            'detail' => $detail,
        ];
    }

    private function failedJobsCount(): ?int
    {
        try {
            return Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function cacheRoundTrip(): bool
    {
        try {
            $token = bin2hex(random_bytes(4));
            Cache::put('system_status_probe', $token, 30);
            $ok = Cache::get('system_status_probe') === $token;
            Cache::forget('system_status_probe');
            return $ok;
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array{status:string,checks:array<int,array<string,mixed>>,metrics:array<string,mixed>,checked_at:string} $report */
    public function snapshot(array $report, ?int $userId = null): ?SystemHealthSnapshot
    {
        if (!Schema::hasTable('system_health_snapshots')) return null;
        return SystemHealthSnapshot::query()->create([
            'status' => $report['status'],
            'checks_json' => $report['checks'],
            'metrics_json' => $report['metrics'],
            'checked_by' => $userId,
            'checked_at' => now(),
            'created_at' => now(),
        ]);
    }

    private function pendingMigrationCount(): int
    {
        if (!Schema::hasTable('migrations')) return count(File::files(database_path('migrations')));
        $ran = DB::table('migrations')->pluck('migration')->all();
        $files = array_map(static fn ($file): string => pathinfo($file->getFilename(), PATHINFO_FILENAME), File::files(database_path('migrations')));
        return count(array_diff($files, $ran));
    }

    private function runtimeState(string $key): ?SystemRuntimeState
    {
        try {
            if (!Schema::hasTable('system_runtime_states')) return null;
            return SystemRuntimeState::query()->where('state_key', $key)->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Counts ERROR+ entries of the last 24 h from the tail of the log only (bounded read).
     * partial = the tail did not reach back 24 h, so the count may be too low; oversize = log above the size limit.
     *
     * @return array{count:int,partial:bool,oversize:bool}
     */
    public function logErrorWindow(string $path, int $tailBytes = 2_000_000, int $maxBytes = 50_000_000): array
    {
        $size = is_file($path) ? (int) filesize($path) : 0;
        if ($size === 0) return ['count' => 0, 'partial' => false, 'oversize' => false];
        $handle = @fopen($path, 'rb');
        if ($handle === false) return ['count' => 0, 'partial' => false, 'oversize' => $size > $maxBytes];
        $truncated = $size > $tailBytes;
        if ($truncated) fseek($handle, -$tailBytes, SEEK_END);
        $contents = (string) stream_get_contents($handle);
        fclose($handle);

        $cutoff = now()->subDay();
        $count = 0;
        $reachedCutoff = !$truncated;
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})[^\]]*\]\s+\S+\.([A-Za-z]+):/m', $contents, $entries, PREG_SET_ORDER);
        foreach ($entries as $entry) {
            if (\Illuminate\Support\Carbon::parse($entry[1])->lt($cutoff)) {
                $reachedCutoff = true;
                continue;
            }
            if (in_array(strtoupper($entry[2]), ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)) $count++;
        }

        return ['count' => $count, 'partial' => !$reachedCutoff, 'oversize' => $size > $maxBytes];
    }
}
