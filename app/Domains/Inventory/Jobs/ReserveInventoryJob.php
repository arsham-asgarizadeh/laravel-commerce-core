<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Jobs;

use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReserveInventoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 30, 60];

    public function __construct(public readonly Order $order) {}

    public function handle(InventoryService $service): void
    {
        $service->reserveForOrder($this->order);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('ReserveInventoryJob failed', [
            'order_id' => $this->order->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
