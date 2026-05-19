<?php

declare(strict_types=1);

namespace App\Domains\Orders\DTOs;

use App\Support\DTOs\BaseDTO;

final class OrderDTO extends BaseDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly string $currency,
        public readonly ?string $notes,
        public readonly array $items,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            userId: (int) $data['user_id'],
            currency: $data['currency'] ?? 'USD',
            notes: $data['notes'] ?? null,
            items: array_map(
                fn (array $item) => OrderItemDTO::fromArray($item),
                $data['items']
            ),
        );
    }
}
