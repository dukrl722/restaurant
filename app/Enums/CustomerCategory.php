<?php

declare(strict_types = 1);

namespace App\Enums;

enum CustomerCategory: string
{
    case Student  = 'student';
    case Employee = 'employee';
    case Visitor  = 'visitor';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Student  => __('Student', [], $locale),
            self::Employee => __('Employee', [], $locale),
            self::Visitor  => __('Visitor', [], $locale),
        };
    }

    /** @return list<array{value: string, name: string}> */
    public static function options(): array
    {
        return array_map(fn(self $category): array => ['value' => $category->value, 'name' => $category->label()], self::cases());
    }
}
