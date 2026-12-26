<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SetPasswordFromLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function create(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'action' => route('invitation.store', absolute: false),
            'token'  => $token,
            'email'  => $request->string('email')->toString(),
        ]);
    }

    public function store(SetPasswordRequest $request, SetPasswordFromLink $setPasswordFromLink): RedirectResponse
    {
        $setPasswordFromLink->handle('invitations', $request->toData());

        return to_route('login')->with('status', 'password-reset');
    }
}
