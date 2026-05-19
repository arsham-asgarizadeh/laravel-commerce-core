<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Services;

use App\Domains\Inventory\Events\InventoryReserved;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    public function reserveForOrder(Order $order): bool
    {
        $order->loadMissing('items.product.inventory');

        $success = true;

        foreach ($order->items as $item) {
            $inventory = $item->product?->inventory;

            if (! $inventory || ! $inventory->reserve($item->quantity)) {
                $success = false;
                Log::warning('Inventory reservation failed', [
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                ]);
            }
        }

        event(new InventoryReserved($order, $success));

        return $success;
    }
}
