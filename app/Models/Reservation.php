<?php

declare(strict_types = 1);

namespace App\Models;

use App\Enums\Meal;
use App\Support\DateLabel;
use Carbon\CarbonImmutable;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property Meal $meal
 * @property string $time
 * @property int $quantity
 * @property int $unit_price_cents
 * @property int $late_fee_cents
 * @property int $total_cents
 * @property string|null $notes
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $served_at
 * @property array<int, int>|null $meal_prices
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Collection<int, ReservationItem> $items
 */
#[Fillable(['user_id', 'date', 'meal', 'time', 'quantity', 'unit_price_cents', 'late_fee_cents', 'total_cents', 'notes', 'cancelled_at', 'served_at', 'meal_prices'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    public const int MAX_MEALS = 4;

    public const int MAX_DAYS_AHEAD = 13;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date' => 'immutable_date:Y-m-d', 'meal' => Meal::class, 'cancelled_at' => 'datetime', 'served_at' => 'datetime', 'meal_prices' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ReservationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    /** @param  Builder<Reservation>  $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function title(?string $locale = null): string
    {
        return __(':meal, :date at :time', ['meal' => $this->meal->label($locale), 'date' => DateLabel::format($this->date, 'short', $locale), 'time' => $this->time], $locale);
    }

    public function summary(): string
    {
        return $this->items->map(fn(ReservationItem $item) => "{$item->quantity}× {$item->dish_name}")->join(', ');
    }

    /** @return list<int> */
    public function mealPrices(): array
    {
        return array_values($this->meal_prices ?? array_fill(0, $this->quantity, $this->unit_price_cents));
    }

    public function isOpenForCustomer(MealSetting $setting): bool
    {
        return $this->cancelled_at === null && $this->served_at === null && !$setting->isLateFor($this->date) && !$this->wasLate();
    }

    public function wasLate(): bool
    {
        return $this->late_fee_cents > 0;
    }
}
