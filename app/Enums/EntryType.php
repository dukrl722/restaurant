<?php

declare(strict_types = 1);

namespace App\Enums;

enum EntryType: string
{
    case Credit      = 'credit';
    case Reservation = 'reservation';
    case Refund      = 'refund';
    case Adjustment  = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Credit      => __('Credit'),
            self::Reservation => __('Reservation'),
            self::Refund      => __('Refund'),
            self::Adjustment  => __('Adjustment'),
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::Credit      => __('Credits'),
            self::Reservation => __('Reservations'),
            self::Refund      => __('Refunds'),
            self::Adjustment  => __('Adjustments'),
        };
    }
}
