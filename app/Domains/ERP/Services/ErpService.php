<?php

declare(strict_types=1);

namespace App\Domains\ERP\Services;

use App\Domains\ERP\Events\InvoiceGenerated;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\Log;

class ErpService
{
    public function syncOrder(Order $order): string
    {
        $invoiceNumber = sprintf(
            'INV-%s-%06d',
            now()->format('Y'),
            $order->id
        );

        Log::info('ERP sync dispatched', [
            'order_id' => $order->id,
            'invoice_number' => $invoiceNumber,
        ]);

        event(new InvoiceGenerated($order, $invoiceNumber));

        return $invoiceNumber;
    }
}
