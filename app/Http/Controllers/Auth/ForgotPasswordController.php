<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendResetLinkRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPasswordController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function store(SendResetLinkRequest $request): RedirectResponse
    {
        // Mesma resposta exista ou não a conta, para não revelar quem é cliente.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'link-sent');
    }
}
