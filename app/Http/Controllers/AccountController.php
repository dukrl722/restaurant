<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Account', $request->user()->only('name', 'email'));
    }

    /** As sessões em outros aparelhos caem sozinhas: o middleware de sessão percebe que a senha mudou. */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'A senha atual não confere.',
            'password.different' => 'Escolha uma senha diferente da atual.',
        ], ['current_password' => 'senha atual', 'password' => 'nova senha']);

        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return back()->with('status', 'Senha alterada. Os outros aparelhos conectados precisarão entrar de novo.');
    }
}
