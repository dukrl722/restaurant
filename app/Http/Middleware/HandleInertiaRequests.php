<?php

namespace App\Http\Middleware;

use App\Models\CreditRequest;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? ['name' => $user->name, 'role' => $user->role, 'balance' => $user->balance_cents, ...($user->isAdmin() ? ['pendingCredits' => CreditRequest::pending()->count()] : [])] : null,
            ],
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
