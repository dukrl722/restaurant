<?php

declare(strict_types = 1);

namespace App\Models;

use Database\Factories\CreditSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['instructions'])]
class CreditSetting extends Model
{
    /** @use HasFactory<CreditSettingFactory> */
    use HasFactory;

    public static function current(): self
    {
        return self::query()->firstOrFail();
    }
}
