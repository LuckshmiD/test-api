<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Redis;

class KpiService
{

    const KEY_PREFIX = 'kpi:daily:';
    const LEADERBOARD_KEY = 'leaderboard:customer:revenue';

    public function recordOrder(Order $order): void
    {
        $date = now()->toDateString();
        $total = $order->total;

        //Update KPIs (Revenue, Count)
        Redis::incr(self::KEY_PREFIX . $date . ':count');
        Redis::incrbyfloat(self::KEY_PREFIX . $date . ':revenue', $total);

        //Update Leaderboard (Sorted Set)
        Redis::zincrby(self::LEADERBOARD_KEY, $total, $order->customer_id);

    }

    public function rollbackOrder(Order $order, float $amount = null): void
    {
        $rollbackAmount = (float) ($amount ?? $order->total);
        $date = now()->toDateString();

        // Decrementing count only on full rollback (failure/full refund)
        if ($amount === null || $amount === $order->total) {
            Redis::decr(self::KEY_PREFIX . $date . ':count');
        }
        Redis::incrbyfloat(self::KEY_PREFIX . $date . ':revenue', -$rollbackAmount);

        //Rollback Leaderboard
        Redis::zincrby(self::LEADERBOARD_KEY, -$rollbackAmount, $order->customer_id);
    }

    public function getDailyKpis(string $date)
    {
        $count = Redis::get(self::KEY_PREFIX . $date . ':count') ?? 0;
        $revenue = Redis::get(self::KEY_PREFIX . $date . ':revenue') ?? 0;
        $average = $count > 0 ? $revenue / $count : 0;

        return compact('count', 'revenue', 'average');
    }

    public function getLeaderboard(int $limit = 10)
    {
        //Leader based on tot revenue
        return Redis::zrevrange(self::LEADERBOARD_KEY, 0, $limit - 1, ['withscores' => true]);
    }

}
