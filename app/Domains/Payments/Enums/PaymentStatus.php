<?php

declare(strict_types=1);

namespace App\Domains\Payments\Enums;

use App\Support\Enums\HasLabels;

enum PaymentStatus: string
{
    use HasLabels;

    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case REFUNDED = 'refunded';
}
