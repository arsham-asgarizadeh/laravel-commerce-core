<?php

declare(strict_types=1);

namespace App\Support\DTOs;

abstract class BaseDTO
{
    abstract public static function fromArray(array $data): static;

    public function toArray(): array
    {
        return array_map(
            fn ($value) => $value instanceof self ? $value->toArray() : $value,
            get_object_vars($this)
        );
    }
}
