<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServeReservation
{
    public function handle(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation): void {
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ($current->cancelled_at) {
                throw ValidationException::withMessages(['reservation' => "A reserva de {$current->user->name} foi cancelada."]);
            }

            if ($current->served_at) {
                throw ValidationException::withMessages(['reservation' => "Atenção: a reserva de {$current->user->name} já foi servida às {$current->served_at->format('H:i')}."]);
            }

            $current->update(['served_at' => now()]);
        }, attempts: 3);
    }
}
