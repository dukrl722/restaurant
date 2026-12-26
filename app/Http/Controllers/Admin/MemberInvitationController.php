<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Team\SendInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class MemberInvitationController extends Controller
{
    public function store(User $member, SendInvitation $sendInvitation): RedirectResponse
    {
        $sendInvitation->handle($member);

        return back()->with('status', __('A new invitation will reach :email shortly.', ['email' => $member->email]));
    }
}
