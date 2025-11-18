<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\KpiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RefundOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $orderId;
    protected $amount; // Null if full refund

    public function __construct(int $orderId, float $amount = null)
    {
        $this->orderId = $orderId;
        $this->amount = $amount;
        $this->onQueue('refunds');
    }

    public function handle(KpiService $kpiService): void
    {
        $order = Order::find($this->orderId);
        if (!$order || $order->status === Order::STATUS_REFUNDED) {
            echo "Order #{$this->orderId} not found or already fully refunded. IDEMPOTENT SKIP.\n";
            return;
        }

        // Full or Partial refund logic
        $refundAmount = $this->amount ?? $order->total;

        // Idempotency check logic: We assume the external payment provider
        // ensures idempotency via a unique request ID. Here, we track the
        // order's refund status and only proceed if it's not fully refunded.
        // For partial refunds, we'd need a separate 'refunds' table to track
        // total refunded amount and compare it with $order->total.

        try {
            // SIMULATE EXTERNAL REFUND API CALL
            // In a real app, this checks if the refund has already been processed by the gateway
            $externalRefundSuccess = $this->simulateExternalRefund($order->payment_txn_id, $refundAmount);

            if ($externalRefundSuccess) {
                // UPDATE ORDER STATUS AND ANALYTICS
                if ($refundAmount >= $order->total) {
                    $order->status = Order::STATUS_REFUNDED;
                    $order->save();
                    echo "Order #{$order->id} fully refunded.\n";
                } else {
                    // For partial, we'd update a 'refunded_amount' field and keep status as PAID
                    // For this simple blueprint, we focus on full refund KPI rollback
                    echo "Order #{$order->id} partially refunded (not fully reflected in status).\n";
                }

                // ANALYTICS ROLLBACK (Real-time update)
                $kpiService->rollbackOrder($order, $refundAmount);

                // NOTIFICATION
                NotifyOrderProcessedJob::dispatch($order->id, 'REFUND');

            } else {
                echo "Refund failed for Order #{$order->id} at payment gateway.\n";
                // Optionally retry or log error
            }

        } catch (\Exception $e) {
            echo "Refund failed for Order #{$order->id} due to exception: {$e->getMessage()}.\n";
            throw $e;
        }
    }

    private function simulateExternalRefund(string $txnId, float $amount): bool
    {
        // Simulating 99% success rate for refunds
        if (rand(1, 100) < 99) {
            return true;
        }
        return false;
    }
}
