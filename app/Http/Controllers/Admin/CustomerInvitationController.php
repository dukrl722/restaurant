<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Team\SendInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class CustomerInvitationController extends Controller
{
    public function store(User $customer, SendInvitation $sendInvitation): RedirectResponse
    {
        $sendInvitation->handle($customer);

        return back()->with('status', __('A new invitation will reach :email shortly.', ['email' => $customer->email]));
    }
}
