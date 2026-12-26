<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Models\AlertSetting;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        $settings = AlertSetting::current();

        return Inertia::render('Account', [
            ...$user->only('name', 'email'),
            'category'     => $user->isCustomer() ? $user->category->label() : null,
            'registration' => $user->registration,
            'alerts'       => $user->isCustomer() ? [
                ...$user->only('low_balance_alert', 'deadline_reminder'),
                'low_balance_cents' => $settings->low_balance_cents,
                'reminder_hours'    => $settings->reminder_hours,
            ] : null,
        ]);
    }
}
