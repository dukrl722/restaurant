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
            self::Pending   => 'Aguardando',
            self::Approved  => 'Confirmado',
            self::Rejected  => 'Recusado',
            self::Cancelled => 'Cancelado pelo cliente',
        };
    }
}
