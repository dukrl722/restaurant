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
            self::Credit      => 'Crédito',
            self::Reservation => 'Reserva',
            self::Refund      => 'Estorno',
            self::Adjustment  => 'Ajuste',
        };
    }
}
