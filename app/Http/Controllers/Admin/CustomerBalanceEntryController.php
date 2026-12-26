<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Balance\PostBalanceEntry;
use App\Actions\Credits\AddCredits;
use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBalanceEntryRequest;
use App\Models\User;
use App\Support\Money;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class CustomerBalanceEntryController extends Controller
{
    public function store(StoreBalanceEntryRequest $request, #[CurrentUser] User $user, User $customer, AddCredits $addCredits, PostBalanceEntry $postBalanceEntry): RedirectResponse
    {
        $cents         = Money::toCents($request->string('amount')->toString());
        $reason        = $request->validated('reason');
        $paymentMethod = PaymentMethod::from($request->string('payment_method')->toString());

        if ($request->validated('operation') === 'add') {
            $addCredits->handle($customer, $cents, $paymentMethod, $reason, $user);
        } else {
            $postBalanceEntry->handle($customer, EntryType::Adjustment, -$cents, 'Credits removed', $reason, author: $user, paymentMethod: $paymentMethod);
        }

        return back()->with('status', __('Balance updated: R$ :amount.', ['amount' => Money::toReais($customer->balance_cents)]));
    }
}
