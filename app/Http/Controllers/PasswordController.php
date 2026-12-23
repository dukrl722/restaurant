<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    public function update(UpdatePasswordRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->forceFill(['password' => $request->string('password')->toString(), 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return back()->with('status', 'Senha alterada. Os outros aparelhos conectados precisarão entrar de novo.');
    }
}
