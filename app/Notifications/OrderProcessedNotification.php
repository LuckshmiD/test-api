<?php

namespace App\Notifications;

use App\Models\NotificationLog;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;

class OrderProcessedNotification extends Notification
{
    use Queueable;

    public $order;
    public $statusType; // SUCCESS, FAILURE, REFUND

    public function __construct(Order $order, string $statusType)
    {
        $this->order = $order;
        $this->statusType = $statusType;
    }

    public function via($notifiable)
    {
        return ['mail', 'database']; 
    }

    public function toMail($notifiable)
    {
        return (new Mailable)
            ->subject("Order #{$this->order->id} {$this->statusType}")
            ->html("
                <h1>Order Update: #{$this->order->id}</h1>
                <p>Status: {$this->order->status}</p>
                <p>Customer: {$this->order->customer_id}</p>
                <p>Total: {$this->order->total}</p>
            ");
    }

    public function toDatabase($notifiable)
    {
        return NotificationLog::create([
            'order_id' => $this->order->id,
            'customer_id' => $this->order->customer_id,
            'type' => $this->statusType,
            'message' => "Order #{$this->order->id} processing {$this->statusType} with total {$this->order->total}.",
            'total' => $this->order->total,
        ]);
    }
}
