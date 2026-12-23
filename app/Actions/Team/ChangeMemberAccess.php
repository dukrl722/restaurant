<?php

declare(strict_types = 1);

namespace App\Actions\Team;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ChangeMemberAccess
{
    /** @param  array<string, mixed>  $changes */
    public function handle(User $actor, User $member, array $changes): void
    {
        if ($actor->is($member)) {
            throw ValidationException::withMessages(array_key_exists('role', $changes)
                ? ['role' => 'Você não pode mudar o próprio perfil.']
                : ['active' => 'Você não pode desativar o próprio acesso.']);
        }

        DB::transaction(function () use ($actor, $member, $changes): void {
            // Travar os dois impede que dois administradores se desativem ao mesmo tempo.
            $locked = User::query()->whereKey([$actor->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $locked->findOrFail($actor->id);
            abort_unless($current->isAdmin() && $current->active, Response::HTTP_FORBIDDEN);
            $locked->findOrFail($member->id)->forceFill($changes)->save();
        }, attempts: 3);
    }
}
