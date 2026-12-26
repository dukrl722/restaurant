<?php

declare(strict_types = 1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Pix  = 'pix';
    case Cash = 'cash';
    case Card = 'card';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Pix  => __('Pix'),
            self::Cash => __('Cash'),
            self::Card => __('Card'),
            self::None => __('No payment'),
        };
    }

    /** @return list<array{value: string, name: string}> */
    public static function options(): array
    {
        return array_map(fn(self $method): array => ['value' => $method->value, 'name' => $method->label()], self::cases());
    }
}
