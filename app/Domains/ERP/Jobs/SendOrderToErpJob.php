<?php

declare(strict_types=1);

namespace App\Domains\ERP\Jobs;

use App\Domains\ERP\Services\ErpService;
use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendOrderToErpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public array $backoff = [30, 120, 300, 600, 1800];

    public function __construct(public readonly Order $order) {}

    public function handle(ErpService $service): void
    {
        $service->syncOrder($this->order);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendOrderToErpJob failed', [
            'order_id' => $this->order->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
