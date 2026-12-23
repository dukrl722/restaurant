<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Linha única, criada na migration. Limite de saldo zero desliga o aviso para todos. */
#[Fillable(['low_balance_cents', 'reminder_hours'])]
class AlertSetting extends Model
{
    protected function casts(): array
    {
        return ['low_balance_cents' => 'integer', 'reminder_hours' => 'integer'];
    }

    public static function current(): self
    {
        return self::query()->firstOrFail();
    }
}
