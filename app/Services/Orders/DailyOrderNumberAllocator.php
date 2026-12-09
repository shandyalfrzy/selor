<?php

namespace App\Services\Orders;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use OverflowException;
use RuntimeException;

class DailyOrderNumberAllocator
{
    private const MAX_DAILY_SEQUENCE = 999999;

    public function allocate(?DateTimeInterface $at = null): string
    {
        $businessDate = CarbonImmutable::instance($at ?? now())
            ->setTimezone((string) config('app.timezone'))
            ->startOfDay();
        $dateKey = $businessDate->toDateString();

        return DB::transaction(function () use ($businessDate, $dateKey): string {
            $now = now();

            DB::table('order_number_sequences')->insertOrIgnore([
                'business_date' => $dateKey,
                'last_value' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = DB::table('order_number_sequences')
                ->where('business_date', $dateKey)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                throw new RuntimeException('Unable to lock the order number sequence for the business date.');
            }

            $nextValue = (int) $sequence->last_value + 1;

            if ($nextValue > self::MAX_DAILY_SEQUENCE) {
                throw new OverflowException('The daily order number sequence has reached its six-digit limit.');
            }

            DB::table('order_number_sequences')
                ->where('business_date', $dateKey)
                ->update([
                    'last_value' => $nextValue,
                    'updated_at' => $now,
                ]);

            return sprintf('SEL-%s-%06d', $businessDate->format('Ymd'), $nextValue);
        }, attempts: 5);
    }
}
