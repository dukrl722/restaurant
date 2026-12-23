<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAlertsRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class AlertPreferenceController extends Controller
{
    public function update(UpdateAlertsRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->forceFill($request->validated())->save();

        return back()->with('status', 'Avisos atualizados.');
    }
}
