<?php

declare(strict_types = 1);

namespace App\Support;

class Money
{
    public const string PATTERN = '/^\d{1,5}([.,]\d{1,2})?$/';

    public static function toCents(string $reais): int
    {
        return (int) round((float) str_replace(',', '.', $reais) * 100);
    }

    public static function toReais(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
