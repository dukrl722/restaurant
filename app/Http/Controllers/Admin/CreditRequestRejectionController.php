<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Credits\CloseCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectCreditRequestRequest;
use App\Models\CreditRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class CreditRequestRejectionController extends Controller
{
    public function store(RejectCreditRequestRequest $request, #[CurrentUser] User $user, CreditRequest $credit, CloseCreditRequest $closeCreditRequest): RedirectResponse
    {
        $closeCreditRequest->handle($credit, CreditRequestStatus::Rejected, $user, $request->validated('reason'));

        return back()->with('status', __('Request from :name declined.', ['name' => $credit->user->name]));
    }
}
