<?php

declare(strict_types=1);

namespace App\Domains\Orders\DTOs;

use App\Support\DTOs\BaseDTO;

final class OrderItemDTO extends BaseDTO
{
    public function __construct(
        public readonly int $productId,
        public readonly int $quantity,
        public readonly float $unitPrice,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            productId: (int) $data['product_id'],
            quantity: (int) $data['quantity'],
            unitPrice: (float) $data['unit_price'],
        );
    }
}
