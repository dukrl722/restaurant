<?php

declare(strict_types = 1);

namespace App\Enums;

use Illuminate\Support\Str;

enum Locale: string
{
    case English    = 'en';
    case Portuguese = 'pt_BR';
    case Spanish    = 'es';

    /** @param  array<string>  $languages */
    public static function preferredFrom(array $languages): self
    {
        foreach ($languages as $language) {
            foreach (self::cases() as $locale) {
                if (Str::startsWith($locale->value, strtolower(substr($language, 0, 2)))) {
                    return $locale;
                }
            }
        }

        return self::from(config()->string('app.fallback_locale'));
    }
}
