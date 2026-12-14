<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// DATABASE-MIGRATION-REQUIRED: nova nullable kolona audit_logs.channel (izvor zahtjeva); postojeci redovi ostaju NULL ("nepoznato").
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            throw new RuntimeException('audit_logs table is missing; refusing to mark channel column as migrated.');
        }
        if (Schema::hasColumn('audit_logs', 'channel')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            $this->instantAlter('ALTER TABLE `audit_logs` ADD COLUMN `channel` VARCHAR(16) NULL, ALGORITHM=INSTANT, LOCK=NONE', 'ALTER TABLE `audit_logs` ADD COLUMN `channel` VARCHAR(16) NULL, ALGORITHM=INSTANT');
            return;
        }

        // Non-MySQL test environments retain the Laravel schema abstraction.
        Schema::table('audit_logs', static function (Blueprint $table): void {
            $table->string('channel', 16)->nullable();
        });
    }

    public function down(): void
    {
        // Zadrzi audit trag: kolona izvora se ne brise automatski.
    }

    private function instantAlter(string $mariaDbStatement, string $mysql84Statement): void
    {
        $table = DB::selectOne("SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_logs'");
        if (strcasecmp((string) ($table->engine ?? ''), 'InnoDB') !== 0) {
            throw new RuntimeException('Audit channel schema change requires a verified InnoDB table.');
        }

        $original = (string) (DB::selectOne('SELECT @@SESSION.lock_wait_timeout AS seconds')?->seconds ?? '');
        if (!preg_match('/^[0-9]{1,10}$/D', $original)) {
            throw new RuntimeException('Cannot safely read the existing lock_wait_timeout session setting.');
        }

        // MariaDB 10.11 permits LOCK=NONE with INSTANT; MySQL 8.4 rejects it (SQL 1221).
        // Both branches require INSTANT: never silently copy the table.
        $version = (string) (DB::selectOne('SELECT VERSION() AS version')?->version ?? '');
        if (preg_match('/^10\.11\.[0-9]+-MariaDB/', $version) === 1) {
            $statement = $mariaDbStatement;
        } elseif (preg_match('/^8\.4\.[0-9]+/', $version) === 1) {
            $statement = $mysql84Statement;
        } else {
            throw new RuntimeException('Unsupported DB version for bounded INSTANT audit channel migration.');
        }

        try {
            DB::statement('SET SESSION lock_wait_timeout = 5');
            DB::statement($statement);
        } finally {
            DB::statement('SET SESSION lock_wait_timeout = '.$original);
        }
    }
};