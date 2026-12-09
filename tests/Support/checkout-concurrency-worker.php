<?php

use App\Models\User;
use App\Services\Checkout\PlaceOrderService;
use App\Services\Orders\OrderExpiryService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) getenv('ORDER_TEST_MYSQL_DATABASE');

if (! preg_match('/^selor_phase31_[a-z0-9_]+$/', $database) || $database === 'selor_db') {
    fwrite(STDERR, "A dedicated Phase 3.1 MySQL scratch database is required.\n");
    exit(2);
}

config([
    'database.connections.order_scratch' => [
        'driver' => 'mysql',
        'host' => getenv('ORDER_TEST_MYSQL_HOST') ?: '127.0.0.1',
        'port' => getenv('ORDER_TEST_MYSQL_PORT') ?: '3306',
        'database' => $database,
        'username' => getenv('ORDER_TEST_MYSQL_USERNAME') ?: 'root',
        'password' => getenv('ORDER_TEST_MYSQL_PASSWORD') ?: '',
        'unix_socket' => getenv('ORDER_TEST_MYSQL_SOCKET') ?: '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'prefix_indexes' => true,
        'strict' => true,
        'engine' => 'InnoDB',
    ],
    'database.default' => 'order_scratch',
    'commerce.shipping_fee' => '10000.00',
]);

DB::purge('order_scratch');
DB::setDefaultConnection('order_scratch');

if (DB::connection()->getDatabaseName() !== $database) {
    fwrite(STDERR, "Refusing to run against a non-scratch database.\n");
    exit(3);
}

$action = $argv[1] ?? '';

if ($action === 'place') {
    $userId = (int) ($argv[2] ?? 0);
    $addressId = (int) ($argv[3] ?? 0);
    $idempotencyKey = (string) ($argv[4] ?? '');

    try {
        $user = User::query()->findOrFail($userId);
        $order = app(PlaceOrderService::class)->placeOrder($user, $addressId, $idempotencyKey);
        echo "ORDER:{$order->id}:{$order->order_number}\n";
    } catch (ValidationException $exception) {
        $firstError = collect($exception->errors())->flatten()->first() ?? 'Validation failed';
        echo "VALIDATION:{$firstError}\n";
    }

    exit(0);
}

if ($action === 'expire') {
    $count = app(OrderExpiryService::class)->expireOverdueOrders();
    echo "EXPIRED:{$count}\n";
    exit(0);
}

fwrite(STDERR, "Unknown worker action: {$action}\n");
exit(4);
