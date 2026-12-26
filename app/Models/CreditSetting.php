<?php

declare(strict_types = 1);

namespace App\Models;

use Database\Factories\CreditSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $instructions
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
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
