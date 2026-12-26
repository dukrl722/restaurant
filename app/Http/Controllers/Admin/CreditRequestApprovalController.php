<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Credits\CloseCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\CreditRequest;
use App\Models\User;
use App\Support\Money;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class CreditRequestApprovalController extends Controller
{
    public function store(#[CurrentUser] User $user, CreditRequest $credit, CloseCreditRequest $closeCreditRequest): RedirectResponse
    {
        $closeCreditRequest->handle($credit, CreditRequestStatus::Approved, $user);

        return back()->with('status', __('Payment confirmed: R$ :amount added to the balance of :name.', ['amount' => Money::toReais($credit->amount_cents), 'name' => $credit->user->name]));
    }
}
