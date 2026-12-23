<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Linha única, criada na migration. */
#[Fillable(['instructions'])]
class CreditSetting extends Model
{
    public static function current(): self
    {
        return self::query()->firstOrFail();
    }
}
