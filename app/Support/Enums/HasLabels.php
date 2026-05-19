<?php

declare(strict_types=1);

namespace App\Support\Enums;

trait HasLabels
{
    public function label(): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $this->name)));
    }

    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            static::cases()
        );
    }

    public static function values(): array
    {
        return array_column(static::cases(), 'value');
    }
}
