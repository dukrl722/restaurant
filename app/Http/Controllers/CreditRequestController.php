<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Credits\CreateCreditRequest;
use App\Http\Requests\StoreCreditRequestRequest;
use App\Models\CreditRequest;
use App\Models\CreditSetting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CreditRequestController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Credits', [
            'instructions' => CreditSetting::current()->instructions,
            'requests'     => CreditRequest::query()->where('user_id', $user->id)->latest('id')->limit(10)->get()->map(fn(CreditRequest $credit): array => $credit->toRow()),
        ]);
    }

    public function store(StoreCreditRequestRequest $request, #[CurrentUser] User $user, CreateCreditRequest $createCreditRequest): RedirectResponse
    {
        $createCreditRequest->handle($user, Money::toCents($request->string('amount')->toString()));

        return back()->with('status', __('Request sent. Your balance is updated when the restaurant confirms the payment.'));
    }
}
