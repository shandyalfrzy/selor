<?php

namespace App\Services\Orders;

use InvalidArgumentException;

class OrderTotalsCalculator
{
    private const MAX_MINOR_UNITS = 999_999_999_999;

    /**
     * @param iterable<array{unit_price: int|string, quantity: int}> $items
     * @return array{subtotal: string, shipping_fee: string, total: string}
     */
    public function calculate(iterable $items): array
    {
        $subtotal = 0;

        foreach ($items as $item) {
            if (
                ! is_array($item)
                || ! array_key_exists('unit_price', $item)
                || ! array_key_exists('quantity', $item)
            ) {
                throw new InvalidArgumentException('Each order item must include a unit_price and quantity.');
            }

            if (! is_int($item['unit_price']) && ! is_string($item['unit_price'])) {
                throw new InvalidArgumentException('Money amounts must be integer or decimal strings.');
            }

            $lineSubtotal = $this->lineSubtotalMinorUnits($item['unit_price'], $item['quantity']);
            $subtotal = $this->addMinorUnits($subtotal, $lineSubtotal);
        }

        $shippingFee = $this->toMinorUnits(config('commerce.shipping_fee'));
        $total = $this->addMinorUnits($subtotal, $shippingFee);

        return [
            'subtotal' => $this->formatMinorUnits($subtotal),
            'shipping_fee' => $this->formatMinorUnits($shippingFee),
            'total' => $this->formatMinorUnits($total),
        ];
    }

    public function lineSubtotal(int|string $unitPrice, int $quantity): string
    {
        return $this->formatMinorUnits($this->lineSubtotalMinorUnits($unitPrice, $quantity));
    }

    private function lineSubtotalMinorUnits(int|string $unitPrice, mixed $quantity): int
    {
        if (! is_int($quantity) || $quantity < 1) {
            throw new InvalidArgumentException('Order item quantity must be a positive integer.');
        }

        $unitPriceMinorUnits = $this->toMinorUnits($unitPrice);

        if ($unitPriceMinorUnits > intdiv(self::MAX_MINOR_UNITS, $quantity)) {
            throw new InvalidArgumentException('Order item subtotal exceeds the supported decimal range.');
        }

        return $unitPriceMinorUnits * $quantity;
    }

    private function toMinorUnits(mixed $amount): int
    {
        if (! is_string($amount) && ! is_int($amount)) {
            throw new InvalidArgumentException('Money amounts must be integer or decimal strings.');
        }

        $amount = (string) $amount;

        if (! preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/', $amount, $matches)) {
            throw new InvalidArgumentException('Money amounts must be non-negative with at most two decimal places.');
        }

        $whole = (int) $matches[1];

        if ($whole > intdiv(self::MAX_MINOR_UNITS, 100)) {
            throw new InvalidArgumentException('Money amount exceeds the supported decimal range.');
        }

        $fraction = (int) str_pad($matches[2] ?? '', 2, '0');
        $minorUnits = ($whole * 100) + $fraction;

        if ($minorUnits > self::MAX_MINOR_UNITS) {
            throw new InvalidArgumentException('Money amount exceeds the supported decimal range.');
        }

        return $minorUnits;
    }

    private function addMinorUnits(int $left, int $right): int
    {
        if ($left > self::MAX_MINOR_UNITS - $right) {
            throw new InvalidArgumentException('Order total exceeds the supported decimal range.');
        }

        return $left + $right;
    }

    private function formatMinorUnits(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
