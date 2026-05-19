<?php

declare(strict_types=1);

namespace App\Domains\Notifications\Jobs;

use App\Domains\Notifications\Services\WebhookService;
use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 10;

    public array $backoff = [10, 30, 60, 120, 300, 600, 900, 1800, 3600, 7200];

    public function __construct(
        public readonly Order $order,
        public readonly string $eventName,
    ) {}

    public function handle(WebhookService $service): void
    {
        $webhookUrl = config('services.webhook_url');

        if (! $webhookUrl) {
            return;
        }

        $service->send($webhookUrl, $this->eventName, [
            'event' => $this->eventName,
            'order_id' => $this->order->id,
            'status' => $this->order->status->value,
            'total' => $this->order->total_amount,
            'currency' => $this->order->currency,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendWebhookJob failed', [
            'order_id' => $this->order->id,
            'event' => $this->eventName,
            'error' => $exception->getMessage(),
        ]);
    }
}
