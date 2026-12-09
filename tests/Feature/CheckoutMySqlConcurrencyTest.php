<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Checkout\PlaceOrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CheckoutMySqlConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) env('ORDER_TEST_MYSQL_DATABASE', '');

        if ($database === '') {
            $this->markTestSkipped('Set ORDER_TEST_MYSQL_DATABASE to an isolated MySQL scratch database to run concurrency tests.');
        }

        if (! preg_match('/^selor_phase31_[a-z0-9_]+$/', $database) || $database === 'selor_db') {
            $this->fail('MySQL concurrency tests require a dedicated database whose name starts with selor_phase31_.');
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
            'commerce.shipping_fee' => '10000.00',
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

    public function test_concurrent_double_click_with_same_idempotency_key_creates_only_one_order(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $key = (string) Str::uuid();
        $workers = [];

        for ($i = 0; $i < 4; $i++) {
            $process = new Process([
                PHP_BINARY,
                base_path('tests/Support/checkout-concurrency-worker.php'),
                'place',
                (string) $customer->getKey(),
                (string) $address->getKey(),
                $key,
            ], base_path(), timeout: 60);
            $process->start();
            $workers[] = $process;
        }

        $outputs = [];
        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertSame(0, $worker->getExitCode(), $worker->getErrorOutput());
            $outputs[] = trim($worker->getOutput());
        }

        $this->assertCount(1, array_unique($outputs));
        $this->assertStringStartsWith('ORDER:', $outputs[0]);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, InventoryReservation::query()->count());
        $this->assertSame(2, $variant->fresh()->stock_reserved);
    }

    public function test_concurrent_checkouts_competing_for_last_stock_prevent_overselling(): void
    {
        $customerA = $this->createCustomerUser();
        $addressA = $this->createAddress($customerA);
        $customerB = $this->createCustomerUser();
        $addressB = $this->createAddress($customerB);

        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 1]);
        app(CartService::class)->addItem($customerA, $variant->getKey(), 1);
        app(CartService::class)->addItem($customerB, $variant->getKey(), 1);

        $workerA = new Process([
            PHP_BINARY,
            base_path('tests/Support/checkout-concurrency-worker.php'),
            'place',
            (string) $customerA->getKey(),
            (string) $addressA->getKey(),
            (string) Str::uuid(),
        ], base_path(), timeout: 60);

        $workerB = new Process([
            PHP_BINARY,
            base_path('tests/Support/checkout-concurrency-worker.php'),
            'place',
            (string) $customerB->getKey(),
            (string) $addressB->getKey(),
            (string) Str::uuid(),
        ], base_path(), timeout: 60);

        $workerA->start();
        $workerB->start();
        $workerA->wait();
        $workerB->wait();

        $this->assertSame(0, $workerA->getExitCode(), $workerA->getErrorOutput());
        $this->assertSame(0, $workerB->getExitCode(), $workerB->getErrorOutput());

        $results = [trim($workerA->getOutput()), trim($workerB->getOutput())];
        $successes = array_filter($results, fn (string $r) => str_starts_with($r, 'ORDER:'));
        $failures = array_filter($results, fn (string $r) => str_starts_with($r, 'VALIDATION:'));

        $this->assertCount(1, $successes);
        $this->assertCount(1, $failures);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, InventoryReservation::query()->count());
        $this->assertSame(1, $variant->fresh()->stock_reserved);
        $this->assertSame(0, $variant->fresh()->available_stock);
    }

    public function test_concurrent_order_expiry_releases_stock_only_once(): void
    {
        $customer = $this->createCustomerUser();
        $address = $this->createAddress($customer);
        [, $variant] = $this->createPublishedProduct([], ['stock_on_hand' => 5]);
        app(CartService::class)->addItem($customer, $variant->getKey(), 2);

        $order = app(PlaceOrderService::class)->placeOrder(
            $customer,
            $address->getKey(),
            (string) Str::uuid(),
        );
        $order->forceFill(['expires_at' => now()->subMinute()])->save();

        $workers = [];
        for ($i = 0; $i < 4; $i++) {
            $process = new Process([
                PHP_BINARY,
                base_path('tests/Support/checkout-concurrency-worker.php'),
                'expire',
            ], base_path(), timeout: 60);
            $process->start();
            $workers[] = $process;
        }

        $totalExpired = 0;
        foreach ($workers as $worker) {
            $worker->wait();
            $this->assertSame(0, $worker->getExitCode(), $worker->getErrorOutput());
            $output = trim($worker->getOutput());
            $this->assertStringStartsWith('EXPIRED:', $output);
            $totalExpired += (int) substr($output, strlen('EXPIRED:'));
        }

        $this->assertSame(1, $totalExpired);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(0, $variant->fresh()->stock_reserved);
        $this->assertSame(
            1,
            InventoryMovement::query()
                ->where('order_id', $order->id)
                ->where('movement_type', 'release')
                ->count(),
        );
    }

    private function createAddress(User $user): Address
    {
        return Address::query()->create([
            'user_id' => $user->getKey(),
            'label' => 'Home',
            'recipient_name' => 'Ayu Lestari',
            'phone' => '081234567890',
            'address_line' => 'Jl. Contoh No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'subdistrict' => 'Senayan',
            'postal_code' => '12110',
            'country_code' => 'ID',
            'is_default' => true,
        ]);
    }
}
