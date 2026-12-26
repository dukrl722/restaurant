<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Team\ChangeMemberAccess;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class MemberDeactivationController extends Controller
{
    public function store(#[CurrentUser] User $user, User $member, ChangeMemberAccess $changeMemberAccess): RedirectResponse
    {
        $changeMemberAccess->handle($user, $member, ['active' => false]);

        return back()->with('status', __('Access deactivated.'));
    }
}
