<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReservationItemPolicy
{
    public function rate(User $user, ReservationItem $item): Response
    {
        return $item->reservation->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
