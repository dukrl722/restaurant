<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UndoReservationServing
{
    public function handle(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation): void {
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ($current->cancelled_at) {
                throw ValidationException::withMessages(['reservation' => __('The reservation of :name was cancelled.', ['name' => $current->user->name])]);
            }

            $current->update(['served_at' => null]);
        }, attempts: 3);
    }
}
