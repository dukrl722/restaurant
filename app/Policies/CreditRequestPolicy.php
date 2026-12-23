<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\CreditRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CreditRequestPolicy
{
    public function cancel(User $user, CreditRequest $credit): Response
    {
        return $credit->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function decide(User $user): bool
    {
        return $user->isAdmin();
    }
}
