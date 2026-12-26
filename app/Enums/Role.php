<?php

declare(strict_types = 1);

namespace App\Enums;

enum Role: string
{
    case Customer  = 'customer';
    case Attendant = 'attendant';
    case Admin     = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer  => __('Customer'),
            self::Attendant => __('Attendant'),
            self::Admin     => __('Administration'),
        };
    }

    /** @return list<self> */
    public static function staff(): array
    {
        return [self::Attendant, self::Admin];
    }
}
