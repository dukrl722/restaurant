<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TeamMemberRequest;
use App\Models\User;
use App\Notifications\AccountCreated;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Team', [
            'members' => User::whereIn('role', Role::staff())->orderByDesc('active')->orderBy('name')->orderBy('id')->get()
                ->map(fn (User $user) => [...$user->only('id', 'name', 'email', 'active'), 'role' => $user->role->label(), 'self' => $user->is($request->user())]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/TeamForm', ['member' => null]);
    }

    public function store(TeamMemberRequest $request): RedirectResponse
    {
        // Senha aleatória: a pessoa escolhe a dela pelo convite.
        $member = (new User)->forceFill([...$request->validated(), 'password' => Str::random(40)]);
        $member->save();
        $this->sendInvitation($member);

        return redirect()->route('admin.team.index')->with('status', "Cadastro feito. O convite chega em instantes para {$member->email}.");
    }

    public function edit(Request $request, User $member): Response
    {
        $this->ensureStaff($member);

        return Inertia::render('Admin/TeamForm', [
            'member' => [...$member->only('id', 'name', 'email', 'active', 'role'), 'self' => $member->is($request->user())],
        ]);
    }

    public function update(TeamMemberRequest $request, User $member): RedirectResponse
    {
        $this->ensureStaff($member);
        $data = $request->validated();

        if ($member->role->value !== $data['role']) {
            $this->changeAccess($request->user(), $member, 'role', 'Você não pode mudar o próprio perfil.', fn (User $current) => $current->forceFill($data)->save());
        } else {
            $member->update($data);
        }

        return redirect()->route('admin.team.index')->with('status', 'Cadastro atualizado.');
    }

    public function setActive(Request $request, User $member): RedirectResponse
    {
        $this->ensureStaff($member);
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];
        $this->changeAccess($request->user(), $member, 'active', 'Você não pode desativar o próprio acesso.', fn (User $current) => $current->forceFill(['active' => $active])->save());

        return back()->with('status', $active ? 'Acesso reativado.' : 'Acesso desativado.');
    }

    public function invite(User $member): RedirectResponse
    {
        $this->ensureStaff($member);
        $this->sendInvitation($member);

        return back()->with('status', "Um novo convite chega em instantes para {$member->email}.");
    }

    /**
     * Quem altera precisa continuar sendo administrador ativo e não pode alterar a si mesmo:
     * assim sempre resta um, mesmo que dois administradores tentem se desativar ao mesmo tempo.
     */
    private function changeAccess(User $actor, User $member, string $field, string $selfMessage, Closure $change): void
    {
        if ($actor->is($member)) {
            throw ValidationException::withMessages([$field => $selfMessage]);
        }

        DB::transaction(function () use ($actor, $member, $change): void {
            $locked = User::whereKey([$actor->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($locked[$actor->id]->isAdmin() && $locked[$actor->id]->active, 403);
            $change($locked[$member->id]);
        }, attempts: 3);
    }

    private function sendInvitation(User $member): void
    {
        $member->notify(new AccountCreated(Password::broker('invitations')->createToken($member)));
    }

    /** Clientes têm a própria tela. */
    private function ensureStaff(User $user): void
    {
        abort_if($user->isCustomer(), 404);
    }
}
