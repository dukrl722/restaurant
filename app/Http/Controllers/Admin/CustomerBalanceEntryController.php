<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBalanceEntryRequest;
use App\Models\User;
use App\Support\Money;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class CustomerBalanceEntryController extends Controller
{
    public function store(StoreBalanceEntryRequest $request, #[CurrentUser] User $user, User $customer, PostBalanceEntry $postBalanceEntry): RedirectResponse
    {
        $cents  = Money::toCents($request->string('amount')->toString());
        $reason = $request->validated('reason');

        if ($request->validated('operation') === 'add') {
            $postBalanceEntry->handle($customer, EntryType::Credit, $cents, 'Créditos adicionados', $reason, author: $user);
        } else {
            $postBalanceEntry->handle($customer, EntryType::Adjustment, -$cents, 'Créditos retirados', $reason, author: $user);
        }

        return back()->with('status', 'Saldo atualizado: R$ ' . Money::toReais($customer->balance_cents) . '.');
    }
}
