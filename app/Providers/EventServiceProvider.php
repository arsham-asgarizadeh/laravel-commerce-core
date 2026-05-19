<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\ERP\Events\InvoiceGenerated;
use App\Domains\Inventory\Events\InventoryReserved;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Listeners\HandleOrderPlaced;
use App\Domains\Payments\Events\PaymentProcessed;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderPlaced::class => [
            HandleOrderPlaced::class,
        ],
        InventoryReserved::class => [],
        PaymentProcessed::class => [],
        InvoiceGenerated::class => [],
    ];
}
