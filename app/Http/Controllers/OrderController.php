<?php

namespace App\Http\Controllers;

use App\Jobs\RefundOrderJob;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function requestRefund(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
        ]);

        $order = Order::find($orderId);

        if (!$order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        if ($order->status === Order::STATUS_REFUNDED) {
            return response()->json(['message' => 'Order is already fully refunded.'], 200);
        }

        $amount = $request->input('amount');

        RefundOrderJob::dispatch($orderId, $amount);

        return response()->json([
            'message' => 'Refund request queued successfully. The order status and analytics will be updated shortly.',
            'order_id' => $orderId,
            'refund_amount' => $amount ?? 'Full Amount',
        ], 202);
    }
}
