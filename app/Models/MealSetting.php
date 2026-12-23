<?php

namespace App\Models;

use App\Enums\Meal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['price_cents', 'deadline', 'late_fee_cents'])]
class MealSetting extends Model
{
    protected function casts(): array
    {
        return ['meal' => Meal::class, 'price_cents' => 'integer', 'late_fee_cents' => 'integer'];
    }

    public function isLateFor(CarbonImmutable $day): bool
    {
        return CarbonImmutable::now()->isAfter($day->setTimeFromTimeString($this->deadline));
    }
}
