<?php

declare(strict_types = 1);

namespace App\Enums;

enum CreditRequestStatus: string
{
    case Pending   = 'pending';
    case Approved  = 'approved';
    case Rejected  = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending   => __('Waiting'),
            self::Approved  => __('Confirmed'),
            self::Rejected  => __('Rejected'),
            self::Cancelled => __('Cancelled by the customer'),
        };
    }
}
