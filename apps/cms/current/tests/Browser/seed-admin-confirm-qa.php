<?php

declare(strict_types=1);

/*
 * ISOLATED TEST FIXTURE ONLY. Author: Ald1n <https://ald1n.com>
 * Adds the few synthetic rows admin-confirm-browser.cjs needs (bank account, two products without
 * business history, one approved commission) AFTER the admin visual QA run, so the visual baselines
 * never see them. Same fail-closed guards as seed-admin-visual-qa.php; extends the fixture JSON it wrote.
 */

use App\Models\BankAccount;
use App\Models\OrderCommission;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$path = (string) getenv('ADMIN_VISUAL_FIXTURES_PATH');
if (
    getenv('ADMIN_VISUAL_CI') !== '1'
    || getenv('APP_ENV') !== 'testing'
    || getenv('DB_CONNECTION') !== 'mysql'
    || getenv('DB_DATABASE') !== 'ald1n_admin_visual_ci'
    || getenv('DB_HOST') !== '127.0.0.1'
    || !str_starts_with($path, '/')
    || !is_file($path)
) {
    fwrite(STDERR, "HOLD: admin confirm fixture requires the isolated testing env and the visual fixture file.\n");
    exit(2);
}

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('app.env') !== 'testing' || config('database.connections.mysql.database') !== 'ald1n_admin_visual_ci') {
    fwrite(STDERR, "HOLD: resolved Laravel configuration is not the disposable CI DB.\n");
    exit(3);
}

$payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
if (($payload['sentinel'] ?? '') !== 'ALD1N_ADMIN_VISUAL_CI_SYNTHETIC_ONLY') {
    fwrite(STDERR, "HOLD: invalid disposable fixture sentinel.\n");
    exit(4);
}

$admin = User::query()->where('username', 'admin-visual-superadmin')->firstOrFail();
$ids = $payload['ids'];

$bank = BankAccount::query()->create([
    'label' => 'Confirm QA račun', 'recipient_name' => 'Test Firma d.o.o.', 'recipient_address' => 'Test Grad',
    'account_number' => '160000000000000099', 'account_number_display' => '160-0000000000000-99', 'payment_code' => '221',
    'is_active' => true, 'created_by' => $admin->id, 'updated_by' => $admin->id,
]);

// No orders, stock moves or other history, so the purge button (not the "blocked" notice) is rendered.
$mk = static fn (string $sku): Product => Product::query()->create([
    'sku' => $sku, 'name' => 'Confirm QA '.$sku, 'description' => 'Samo izolovana CI provera potvrda.', 'slug' => strtolower($sku),
    'price_amount' => 10, 'price_currency' => 'EUR', 'status' => 'active', 'stock_quantity' => 0, 'low_stock_threshold' => 0,
    'created_by' => $admin->id,
]);
$live = $mk('CONFIRM-QA-LIVE');
$archived = $mk('CONFIRM-QA-ARCHIVED');
DB::table('products')->where('id', $archived->id)->update(['deleted_at' => '2026-01-20 09:00:00']);

// order_commissions.order_id is unique and the visual seed creates none; "approved" shows pay, storno and the reverse dialog.
$commission = OrderCommission::query()->create([
    'order_id' => $ids['order_paid'], 'user_id' => $ids['customer'], 'total_eur' => '12.50', 'status' => 'approved',
    'approved_by' => $admin->id, 'approved_at' => '2026-01-20 09:00:00', 'status_updated_at' => '2026-01-20 09:00:00',
]);

$payload['confirm'] = ['bank_account' => $bank->id, 'product_live' => $live->id, 'product_archived' => $archived->id, 'commission' => $commission->id];
file_put_contents($path, json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
echo "ADMIN_CONFIRM_FIXTURES=READY bank=1 products=2 commissions=1\n";
