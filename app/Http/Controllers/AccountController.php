<?php

namespace App\Http\Controllers;

use App\Models\AlertSetting;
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
        $user = $request->user();
        $settings = AlertSetting::current();

        return Inertia::render('Account', [
            ...$user->only('name', 'email'),
            'alerts' => $user->isCustomer() ? [
                ...$user->only('low_balance_alert', 'deadline_reminder'),
                'low_balance_cents' => $settings->low_balance_cents,
                'reminder_hours' => $settings->reminder_hours,
            ] : null,
        ]);
    }

    public function updateAlerts(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'low_balance_alert' => ['required', 'boolean'],
            'deadline_reminder' => ['required', 'boolean'],
        ]);
        $request->user()->forceFill($data)->save();

        return back()->with('status', 'Avisos atualizados.');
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
