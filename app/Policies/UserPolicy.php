<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function manageCustomer(User $user, User $customer): Response
    {
        return $user->isAdmin() && $customer->isCustomer() ? Response::allow() : Response::denyAsNotFound();
    }

    public function manageMember(User $user, User $member): Response
    {
        return $user->isAdmin() && ! $member->isCustomer() ? Response::allow() : Response::denyAsNotFound();
    }
}
