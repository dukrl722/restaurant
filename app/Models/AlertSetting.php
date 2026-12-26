<?php

declare(strict_types = 1);

namespace App\Models;

use Database\Factories\AlertSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $low_balance_cents
 * @property int $reminder_hours
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['low_balance_cents', 'reminder_hours'])]
class AlertSetting extends Model
{
    /** @use HasFactory<AlertSettingFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['low_balance_cents' => 'integer', 'reminder_hours' => 'integer'];
    }

    public static function current(): self
    {
        return self::query()->firstOrFail();
    }
}
