<?php

declare(strict_types = 1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SetPasswordFromLink
{
    /** @param  array{token: string, email: string, password: string}  $credentials */
    public function handle(string $broker, array $credentials): void
    {
        $status = Password::broker($broker)->reset($credentials, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            event(new PasswordReset($user));
        });

        // Um único texto para token ou e-mail inválido, para não revelar quem é cliente.
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }
    }
}
