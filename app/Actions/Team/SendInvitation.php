<?php

declare(strict_types = 1);

namespace App\Actions\Team;

use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Password;

class SendInvitation
{
    public function handle(User $user): void
    {
        /** @var PasswordBroker $broker */
        $broker = Password::broker('invitations');

        $user->notify(new AccountCreated($broker->createToken($user))->locale($user->locale ?? App::getLocale()));
    }
}
