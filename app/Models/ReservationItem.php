<?php

declare(strict_types = 1);

namespace App\Models;

use Database\Factories\ReservationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['dish_id', 'dish_name', 'quantity', 'rating', 'comment'])]
#[WithoutTimestamps]
class ReservationItem extends Model
{
    /** @use HasFactory<ReservationItemFactory> */
    use HasFactory;

    public const int RATING_DAYS = 7;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** @param  Builder<ReservationItem>  $query */
    #[Scope]
    protected function rateableBy(Builder $query, User $user): void
    {
        $query->whereHas('reservation', fn(Builder $reservation) => $reservation->whereNull('cancelled_at')
            ->where('user_id', $user->id)->where('served_at', '>=', now()->subDays(self::RATING_DAYS)));
    }
}
