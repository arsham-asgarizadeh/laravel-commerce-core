<?php

declare(strict_types=1);

namespace App\Domains\Orders\Listeners;

use App\Domains\ERP\Jobs\SendOrderToErpJob;
use App\Domains\Inventory\Jobs\ReserveInventoryJob;
use App\Domains\Notifications\Jobs\SendWebhookJob;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Payments\Jobs\ProcessPaymentJob;

class HandleOrderPlaced
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;

        ReserveInventoryJob::dispatch($order)->onQueue('inventory');
        ProcessPaymentJob::dispatch($order)->onQueue('payments');
        SendOrderToErpJob::dispatch($order)->onQueue('erp');
        SendWebhookJob::dispatch($order, 'order.placed')->onQueue('webhooks');
    }
}
