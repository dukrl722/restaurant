<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationCancelled;
use Illuminate\Support\Facades\DB;

class CancelReservationsByRestaurant
{
    public function __construct(private readonly PostBalanceEntry $postBalanceEntry) {}

    /** @param  list<int>  $ids */
    public function handle(array $ids, string $reason, User $admin): int
    {
        return DB::transaction(function () use ($ids, $reason, $admin): int {
            // Clientes antes das reservas e em ordem de id, para não travar com as outras operações.
            $users = User::query()->whereIn('id', Reservation::query()->whereIn('id', $ids)->pluck('user_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $reservations = Reservation::query()->active()->whereNull('served_at')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            foreach ($reservations as $reservation) {
                $user = $users->findOrFail($reservation->user_id);
                $reservation->update(['cancelled_at' => now()]);
                $this->postBalanceEntry->handle($user, EntryType::Refund, $reservation->total_cents, 'Reserva cancelada pelo restaurante', "{$reservation->title()}. Motivo: {$reason}", $reservation, $admin);
                $user->notify(new ReservationCancelled($reservation->title(), $reservation->total_cents, $reason)->afterCommit());
            }

            return $reservations->count();
        }, attempts: 3);
    }
}
