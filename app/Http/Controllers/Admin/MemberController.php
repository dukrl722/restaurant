<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Team\ChangeMemberAccess;
use App\Actions\Team\SendInvitation;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMemberRequest;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Admin/Team', [
            'members' => User::query()->whereIn('role', Role::staff())->orderByDesc('active')->orderBy('name')->orderBy('id')->get()
                ->map(fn(User $member): array => [...$member->only('id', 'name', 'email', 'active'), 'role' => $member->role->label(), 'self' => $member->is($user)]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/TeamForm', ['member' => null]);
    }

    public function store(StoreMemberRequest $request, SendInvitation $sendInvitation): RedirectResponse
    {
        $member = new User()->forceFill([...$request->validated(), 'password' => Str::random(40)]);
        $member->save();
        $sendInvitation->handle($member);

        return to_route('admin.team.index')->with('status', __('Person added. The invitation will reach :email shortly.', ['email' => $member->email]));
    }

    public function edit(#[CurrentUser] User $user, User $member): Response
    {
        return Inertia::render('Admin/TeamForm', [
            'member' => [...$member->only('id', 'name', 'email', 'active', 'role'), 'self' => $member->is($user)],
        ]);
    }

    public function update(UpdateMemberRequest $request, #[CurrentUser] User $user, User $member, ChangeMemberAccess $changeMemberAccess): RedirectResponse
    {
        if ($member->role->value === $request->validated('role')) {
            $member->update($request->safe(['name', 'email']));
        } else {
            $changeMemberAccess->handle($user, $member, $request->validated());
        }

        return to_route('admin.team.index')->with('status', __('Record updated.'));
    }
}
