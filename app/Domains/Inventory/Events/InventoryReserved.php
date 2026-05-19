<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Events;

use App\Domains\Orders\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InventoryReserved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly bool $success,
    ) {}
}
