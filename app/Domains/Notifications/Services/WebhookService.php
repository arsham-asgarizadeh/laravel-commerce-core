<?php

declare(strict_types=1);

namespace App\Domains\Notifications\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    public function send(string $url, string $event, array $payload): bool
    {
        $signature = $this->sign($payload);

        $response = Http::withHeaders([
            'X-Commerce-Event' => $event,
            'X-Webhook-Signature' => $signature,
            'Content-Type' => 'application/json',
        ])->post($url, $payload);

        if (! $response->successful()) {
            Log::warning('Webhook delivery failed', [
                'event' => $event,
                'url' => $url,
                'status' => $response->status(),
            ]);
        }

        return $response->successful();
    }

    private function sign(array $payload): string
    {
        return hash_hmac('sha256', json_encode($payload) ?: '', config('app.key'));
    }
}
