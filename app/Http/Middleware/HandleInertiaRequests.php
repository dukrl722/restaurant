<?php

declare(strict_types = 1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    #[\Override]
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth'    => [
                'user' => $user ? ['name' => $user->name, 'role' => $user->role, 'balance' => $user->balance_cents] : null,
            ],
            'status' => fn() => $request->session()->get('status'),
        ];
    }
}
