<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Credits\CloseCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Models\CreditRequest;
use Illuminate\Http\RedirectResponse;

class CreditRequestCancellationController extends Controller
{
    public function store(CreditRequest $credit, CloseCreditRequest $closeCreditRequest): RedirectResponse
    {
        $closeCreditRequest->handle($credit, CreditRequestStatus::Cancelled);

        return back()->with('status', __('Request cancelled.'));
    }
}
