<?php

namespace Tests\Unit;

use App\Services\Orders\OrderTotalsCalculator;
use InvalidArgumentException;
use Tests\TestCase;

class OrderTotalsCalculatorTest extends TestCase
{
    public function test_it_calculates_decimal_subtotals_and_flat_shipping_without_tax_or_discounts(): void
    {
        config(['commerce.shipping_fee' => '10000.00']);

        $totals = app(OrderTotalsCalculator::class)->calculate([
            ['unit_price' => '1000.25', 'quantity' => 2],
            ['unit_price' => '0.05', 'quantity' => 3],
        ]);

        $this->assertSame([
            'subtotal' => '2000.65',
            'shipping_fee' => '10000.00',
            'total' => '12000.65',
        ], $totals);
    }

    public function test_it_uses_a_server_configured_shipping_fee(): void
    {
        config(['commerce.shipping_fee' => '12500.50']);

        $totals = app(OrderTotalsCalculator::class)->calculate([
            ['unit_price' => '10.00', 'quantity' => 1],
        ]);

        $this->assertSame('12500.50', $totals['shipping_fee']);
        $this->assertSame('12510.50', $totals['total']);
    }

    public function test_it_rejects_missing_or_invalid_shipping_configuration(): void
    {
        config(['commerce.shipping_fee' => null]);

        $this->expectException(InvalidArgumentException::class);
        app(OrderTotalsCalculator::class)->calculate([
            ['unit_price' => '10.00', 'quantity' => 1],
        ]);
    }

    public function test_it_rejects_invalid_item_amounts_and_quantities(): void
    {
        config(['commerce.shipping_fee' => '10000.00']);

        $this->expectException(InvalidArgumentException::class);
        app(OrderTotalsCalculator::class)->calculate([
            ['unit_price' => '-1.00', 'quantity' => 1],
        ]);
    }

    public function test_it_rejects_float_prices(): void
    {
        config(['commerce.shipping_fee' => '10000.00']);

        $this->expectException(InvalidArgumentException::class);
        app(OrderTotalsCalculator::class)->calculate([
            ['unit_price' => 1.25, 'quantity' => 1],
        ]);
    }
}
