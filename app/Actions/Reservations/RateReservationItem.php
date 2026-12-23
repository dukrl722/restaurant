<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RateReservationItem
{
    public function handle(User $user, ReservationItem $item, int $rating, ?string $comment): void
    {
        if (ReservationItem::query()->rateableBy($user)->whereKey($item->id)->doesntExist()) {
            throw ValidationException::withMessages(['rating' => 'Este prato não pode mais ser avaliado.']);
        }

        $item->update(['rating' => $rating, 'comment' => $comment]);
    }
}
