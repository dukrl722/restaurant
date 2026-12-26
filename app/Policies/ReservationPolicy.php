<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;

class ReservationPolicy
{
    public function update(User $user, Reservation $reservation): Response
    {
        return $reservation->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function cancelAsRestaurant(User $user, Reservation $reservation): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        return $reservation->date->isBefore(CarbonImmutable::today())
            ? Response::deny(__('Reservations from past days cannot be cancelled.'))
            : Response::allow();
    }

    public function serve(User $user, Reservation $reservation): Response
    {
        if ($user->isCustomer()) {
            return Response::deny();
        }

        return $reservation->date->isAfter(CarbonImmutable::today())
            ? Response::deny(__('Only reservations from today or past days can be served.'))
            : Response::allow();
    }
}
