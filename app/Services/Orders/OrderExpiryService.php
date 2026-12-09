<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Inventory\InventoryService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OrderExpiryService
{
    public function __construct(private readonly InventoryService $inventoryService) {}

    public function expireOverdueOrders(?CarbonInterface $asOf = null): int
    {
        $cutoff = $asOf ?? now();

        $candidateIds = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('expires_at', '<=', $cutoff)
            ->orderBy('id')
            ->pluck('id');

        $expiredCount = 0;

        foreach ($candidateIds as $orderId) {
            $expired = DB::transaction(function () use ($orderId, $cutoff): bool {
                $order = Order::query()
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->first();

                if (
                    $order === null
                    || $order->status !== OrderStatus::PendingPayment
                    || $order->expires_at->gt($cutoff)
                ) {
                    return false;
                }

                $this->inventoryService->releaseOrderReservations(
                    $order,
                    'expired',
                    "Payment deadline expired for order {$order->order_number}",
                );

                $order->forceFill([
                    'status' => OrderStatus::Expired,
                ])->save();

                return true;
            }, attempts: 3);

            if ($expired) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }
}
