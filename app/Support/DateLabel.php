<?php

declare(strict_types = 1);

namespace App\Support;

use Carbon\CarbonInterface;

class DateLabel
{
    public static function format(CarbonInterface $date, string $style, ?string $locale = null): string
    {
        $localized = $locale === null ? $date : $date->locale($locale);

        return str_replace('.', '', $localized->isoFormat(__("dates.{$style}", [], $locale)));
    }
}
