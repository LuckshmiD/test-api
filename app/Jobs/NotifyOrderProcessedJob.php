<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Models\Order;
use App\Notifications\OrderProcessedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyOrderProcessedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $orderId;
    protected $statusType;

    public function __construct(int $orderId, string $statusType)
    {
        $this->orderId = $orderId;
        $this->statusType = $statusType;
        $this->onQueue('notifications'); // Dedicated queue for notifications
    }

    public function handle(): void
    {
        $order = Order::find($this->orderId);
        if (!$order) {
            echo "Error: Order {$this->orderId} not found for notification.\n";
            return;
        }

        NotificationLog::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'type' => $this->statusType,
            'message' => "Order #{$order->id} processing {$this->statusType} with total {$order->total}.",
            'total' => $order->total,
        ]);


        echo "Notification dispatched and logged for Order #{$order->id}.\n";
    }
}
