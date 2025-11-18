<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\KpiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessOrderWorkflowJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $orderId;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
        $this->onQueue('processing'); // High-priority queue
    }

    public function handle(KpiService $kpiService): void
    {
        $order = Order::find($this->orderId);
        if (!$order || $order->status !== Order::STATUS_PENDING) {
            echo "Order #{$this->orderId} is not in PENDING status. Skipping.\n";
            return;
        }

        try {
            // RESERVE STOCK (Transactional/Atomic operation)
            $this->reserveStock($order);

            // SIMULATE PAYMENT
            $paymentResult = $this->simulatePayment($order->total);

            if ($paymentResult['success']) {
                // PAYMENT CALLBACK & FINALIZATION
                $order->status = Order::STATUS_PAID;
                $order->payment_txn_id = $paymentResult['txn_id'];
                $order->save();

                // ANALYTICS UPDATE
                $kpiService->recordOrder($order);

                echo "Order #{$order->id} successfully processed and paid.\n";
                NotifyOrderProcessedJob::dispatch($order->id, 'SUCCESS');

            } else {
                // PAYMENT FAILED: Rollback stock and mark as FAILED
                $this->rollbackStock($order);
                $order->status = Order::STATUS_FAILED;
                $order->save();

                echo "Order #{$order->id} failed payment. Rolled back.\n";
                NotifyOrderProcessedJob::dispatch($order->id, 'FAILURE');
            }

        } catch (\Exception $e) {
            // GENERAL FAILURE: Rollback all, mark as FAILED
            $this->rollbackStock($order); // Make stock is always rolled back on error
            $order->status = Order::STATUS_FAILED;
            $order->save();

            echo "Order #{$order->id} failed due to exception: {$e->getMessage()}. Rolled back.\n";
            NotifyOrderProcessedJob::dispatch($order->id, 'FAILURE');
            // Re-throw if necessary for queue retry mechanism
            throw $e;
        }
    }

    private function reserveStock(Order $order): void
    {
        // In a real app, this would deduct from the inventory table.
        // For simulation, we assume success and track the reserved amount.
        $reservedAmount = 1; // Assuming 1 item per order for simplicity
        $order->reserved_stock = $reservedAmount;
        $order->save();
        echo "Stock reserved for Order #{$order->id}.\n";
    }

    private function rollbackStock(Order $order): void
    {
        // In a real app, this would return reserved stock to inventory.
        $order->reserved_stock = 0;
        $order->save();
        echo "Stock rolled back for Order #{$order->id}.\n";
    }

    /**
     * Simulates an external payment gateway call.
     */
    private function simulatePayment(float $total): array
    {
        // 90% success rate simulation
        if (rand(1, 10) > 1) {
            return [
                'success' => true,
                'txn_id' => 'TXN-' . time() . '-' . uniqid(),
            ];
        }

        return [
            'success' => false,
            'error' => 'Simulated Payment Gateway failure.',
        ];
    }
}
