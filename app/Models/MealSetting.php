<?php

declare(strict_types = 1);

namespace App\Models;

use App\Enums\Meal;
use Carbon\CarbonImmutable;
use Database\Factories\MealSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Meal $meal
 * @property int $price_cents
 * @property string $deadline
 * @property int $late_fee_cents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['price_cents', 'deadline', 'late_fee_cents'])]
class MealSetting extends Model
{
    /** @use HasFactory<MealSettingFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['meal' => Meal::class, 'price_cents' => 'integer', 'late_fee_cents' => 'integer'];
    }

    /** @return array<string, self> */
    public static function byMeal(): array
    {
        return self::query()->get()->keyBy(fn(self $setting): string => $setting->meal->value)->all();
    }

    public function isLateFor(CarbonImmutable $day): bool
    {
        return CarbonImmutable::now()->isAfter($day->setTimeFromTimeString($this->deadline));
    }
}
