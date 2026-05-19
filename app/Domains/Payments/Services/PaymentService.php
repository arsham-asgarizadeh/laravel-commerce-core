<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Enums\PaymentStatus;
use App\Domains\Payments\Events\PaymentProcessed;
use App\Domains\Payments\Models\Payment;
use Illuminate\Support\Str;

class PaymentService
{
    public function processForOrder(Order $order): Payment
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'status' => PaymentStatus::PROCESSING->value,
            'amount' => $order->total_amount,
            'currency' => $order->currency,
            'gateway' => 'stub',
        ]);

        $transactionId = 'TXN-'.strtoupper(Str::random(12));

        $payment->update([
            'status' => PaymentStatus::COMPLETED->value,
            'gateway_transaction_id' => $transactionId,
            'processed_at' => now(),
        ]);

        event(new PaymentProcessed($payment, true));

        return $payment->fresh();
    }
}
