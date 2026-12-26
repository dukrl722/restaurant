<?php

declare(strict_types = 1);

namespace App\Actions\Credits;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\CreditRequestStatus;
use App\Enums\EntryType;
use App\Models\CreditRequest;
use App\Models\User;
use App\Notifications\CreditRequestDecided;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseCreditRequest
{
    public function __construct(private readonly PostBalanceEntry $postBalanceEntry) {}

    public function handle(CreditRequest $request, CreditRequestStatus $status, ?User $admin = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($request, $status, $admin, $reason): void {
            $customer = User::query()->lockForUpdate()->findOrFail($request->user_id);
            $current  = CreditRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($current->status !== CreditRequestStatus::Pending) {
                throw ValidationException::withMessages(['request' => __('Request no. :id is already closed: :status.', ['id' => $current->id, 'status' => $current->status->label()])]);
            }

            $current->update(['status' => $status, 'reason' => $reason, 'decided_by' => $admin?->id, 'decided_at' => now()]);

            if ($status === CreditRequestStatus::Approved) {
                $this->postBalanceEntry->handle($customer, EntryType::Credit, $current->amount_cents, 'Credits added', __('Request no. :id', ['id' => $current->id], $customer->locale), author: $admin);
            }

            if ($status !== CreditRequestStatus::Cancelled) {
                $customer->notify(new CreditRequestDecided($current->amount_cents, $reason)->afterCommit());
            }
        }, attempts: 3);
    }
}
