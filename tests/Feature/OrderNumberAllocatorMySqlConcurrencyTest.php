<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class OrderNumberAllocatorMySqlConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) env('ORDER_TEST_MYSQL_DATABASE', '');

        if ($database === '') {
            $this->markTestSkipped('Set ORDER_TEST_MYSQL_DATABASE to an isolated MySQL scratch database to run locking tests.');
        }

        if (! preg_match('/^selor_phase31_[a-z0-9_]+$/', $database) || $database === 'selor_db') {
            $this->fail('MySQL locking tests require a dedicated database whose name starts with selor_phase31_.');
        }

        config([
            'database.connections.order_scratch' => [
                'driver' => 'mysql',
                'host' => env('ORDER_TEST_MYSQL_HOST', '127.0.0.1'),
                'port' => env('ORDER_TEST_MYSQL_PORT', '3306'),
                'database' => $database,
                'username' => env('ORDER_TEST_MYSQL_USERNAME', 'root'),
                'password' => env('ORDER_TEST_MYSQL_PASSWORD', ''),
                'unix_socket' => env('ORDER_TEST_MYSQL_SOCKET', ''),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => 'InnoDB',
                'options' => extension_loaded('pdo_mysql') ? array_filter([
                    \PDO::ATTR_TIMEOUT => 10,
                ], fn ($value) => $value !== null) : [],
            ],
            'database.default' => 'order_scratch',
        ]);

        DB::purge('order_scratch');
        DB::setDefaultConnection('order_scratch');

        if (DB::connection()->getDatabaseName() !== $database) {
            $this->fail('Refusing to run migrations against a database other than the configured scratch database.');
        }

        Artisan::call('migrate:fresh', [
            '--database' => 'order_scratch',
            '--force' => true,
        ]);
    }

    public function test_concurrent_mysql_allocations_are_unique_and_sequential(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $workerCount = 8;
        $workers = [];

        for ($index = 0; $index < $workerCount; $index++) {
            $process = new Process([
                PHP_BINARY,
                base_path('tests/Support/allocate-order-number-worker.php'),
            ], base_path(), timeout: 60);
            $process->start();
            $workers[] = $process;
        }

        $numbers = [];

        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertSame(0, $worker->getExitCode(), $worker->getErrorOutput());
            $numbers[] = trim($worker->getOutput());
        }

        sort($numbers);
        $date = now(config('app.timezone'))->format('Ymd');
        $expected = [];

        for ($sequence = 1; $sequence <= $workerCount; $sequence++) {
            $expected[] = sprintf('SEL-%s-%06d', $date, $sequence);
        }

        $this->assertSame($expected, $numbers);
        $this->assertCount($workerCount, array_unique($numbers));
        $this->assertDatabaseCount('order_number_sequences', 1);
        $this->assertDatabaseHas('order_number_sequences', [
            'business_date' => now(config('app.timezone'))->toDateString(),
            'last_value' => $workerCount,
        ]);
    }

    public function test_mysql_rejects_orders_that_violate_financial_checks(): void
    {
        $customer = User::factory()->create();

        try {
            DB::table('orders')->insert([
                'user_id' => $customer->id,
                'order_number' => sprintf('SEL-%s-999999', now(config('app.timezone'))->format('Ymd')),
                'status' => 'pending_payment',
                'currency' => 'IDR',
                'subtotal' => '-1.00',
                'shipping_fee' => '10000.00',
                'total' => '9999.00',
                'shipping_address_snapshot' => '{}',
                'expires_at' => now()->addDay(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected MySQL CHECK constraints to reject a negative order subtotal.');
        } catch (QueryException) {
            $this->assertDatabaseCount('orders', 0);
        }
    }

    public function test_mysql_rejects_non_positive_order_item_quantities(): void
    {
        $customer = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => sprintf('SEL-%s-000001', now(config('app.timezone'))->format('Ymd')),
            'status' => 'pending_payment',
            'currency' => 'IDR',
            'subtotal' => '0.00',
            'shipping_fee' => '10000.00',
            'total' => '10000.00',
            'shipping_address_snapshot' => [],
            'expires_at' => now()->addDay(),
        ]);

        try {
            DB::table('order_items')->insert([
                'order_id' => $order->id,
                'product_name' => 'Test product',
                'sku' => 'TEST-SKU',
                'variant_label' => 'M / Black',
                'unit_price' => '0.00',
                'quantity' => 0,
                'subtotal' => '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected MySQL CHECK constraints to reject a zero item quantity.');
        } catch (QueryException) {
            $this->assertDatabaseCount('order_items', 0);
        }
    }
}
