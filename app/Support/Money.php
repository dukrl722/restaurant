<?php

namespace App\Support;

/** Valores ficam em centavos inteiros; texto em reais só na entrada e na saída. */
class Money
{
    /** Aceita "22", "22,5" e "22,00". */
    public const PATTERN = '/^\d{1,5}([.,]\d{1,2})?$/';

    public static function toCents(string $reais): int
    {
        return (int) round((float) str_replace(',', '.', $reais) * 100);
    }

    public static function toReais(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
