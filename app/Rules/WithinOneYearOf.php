<?php

declare(strict_types = 1);

namespace App\Rules;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WithinOneYearOf implements ValidationRule
{
    public function __construct(private readonly string $start) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isDate = fn(mixed $date): bool => is_string($date) && CarbonImmutable::hasFormat($date, 'Y-m-d');

        if ($isDate($this->start) && $isDate($value) && CarbonImmutable::parse($this->start)->diffInDays(CarbonImmutable::parse($value)) >= 366) {
            $fail(__('Choose a period of up to one year.'));
        }
    }
}
