<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['dish_id', 'dish_name', 'quantity', 'rating', 'comment'])]
class ReservationItem extends Model
{
    /** Dias para avaliar, ou mudar a avaliação, depois que a refeição é servida. */
    public const RATING_DAYS = 7;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** Pratos que este cliente ainda pode avaliar. */
    public function scopeRateableBy(Builder $query, User $user): void
    {
        $query->whereHas('reservation', fn (Builder $reservation) => $reservation->active()
            ->where('user_id', $user->id)->where('served_at', '>=', now()->subDays(self::RATING_DAYS)));
    }
}
