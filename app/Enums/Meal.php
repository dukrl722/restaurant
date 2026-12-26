<?php

declare(strict_types = 1);

namespace App\Enums;

enum Meal: string
{
    case Lunch  = 'lunch';
    case Dinner = 'dinner';

    public function label(): string
    {
        return match ($this) {
            self::Lunch  => 'Almoço',
            self::Dinner => 'Janta',
        };
    }
}
