<?php

namespace App\Models;

use App\Enums\Meal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'date', 'meal', 'time', 'quantity', 'unit_price_cents', 'late_fee_cents', 'total_cents', 'notes', 'cancelled_at', 'served_at', 'meal_prices'])]
class Reservation extends Model
{
    protected function casts(): array
    {
        return ['date' => 'immutable_date:Y-m-d', 'meal' => Meal::class, 'cancelled_at' => 'datetime', 'served_at' => 'datetime', 'meal_prices' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /** Ex.: "Janta, seg 28/12 às 19:00". */
    public function title(): string
    {
        $week = rtrim($this->date->locale('pt_BR')->isoFormat('ddd'), '.');

        return "{$this->meal->label()}, {$week} {$this->date->format('d/m')} às {$this->time}";
    }

    /** Ex.: "1× Risoto, 2× Sopa". */
    public function summary(): string
    {
        return $this->items->map(fn (ReservationItem $item) => "{$item->quantity}× {$item->dish_name}")->join(', ');
    }

    /** @return list<int> Preço de cada refeição, sem acréscimo, na ordem em que entrou. */
    public function mealPrices(): array
    {
        return $this->meal_prices ?? array_fill(0, $this->quantity, $this->unit_price_cents);
    }

    /** Vale também para alterar. Só dentro do prazo; reserva feita com acréscimo já nasce fora dele. */
    public function canBeCancelled(MealSetting $setting): bool
    {
        return $this->cancelled_at === null && $this->served_at === null && ! $setting->isLateFor($this->date) && ! $this->wasLate();
    }

    public function wasLate(): bool
    {
        return $this->late_fee_cents > 0;
    }
}
