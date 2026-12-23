<?php

namespace App\Services;

use App\Enums\CreditRequestStatus;
use App\Enums\EntryType;
use App\Models\CreditRequest;
use App\Models\User;
use App\Notifications\CreditRequestDecided;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Travas, sempre nesta ordem: cliente, pedido. Cada pedido é decidido uma única vez. */
class CreditRequests
{
    public function __construct(private Wallet $wallet) {}

    public function create(User $customer, int $cents): CreditRequest
    {
        return DB::transaction(function () use ($customer, $cents) {
            User::lockForUpdate()->findOrFail($customer->id);
            if (CreditRequest::where('user_id', $customer->id)->pending()->exists()) {
                $this->fail('Você já tem um pedido aguardando confirmação.');
            }

            return CreditRequest::create(['user_id' => $customer->id, 'amount_cents' => $cents]);
        }, attempts: 3);
    }

    public function approve(CreditRequest $request, User $admin): void
    {
        $this->close($request, CreditRequestStatus::Approved, $admin, null, function (CreditRequest $current, User $customer) use ($admin): void {
            $this->wallet->post($customer, EntryType::Credit, $current->amount_cents, 'Créditos adicionados', "Pedido nº {$current->id}", by: $admin);
        });
    }

    public function reject(CreditRequest $request, User $admin, string $reason): void
    {
        $this->close($request, CreditRequestStatus::Rejected, $admin, $reason);
    }

    public function cancel(CreditRequest $request): void
    {
        $this->close($request, CreditRequestStatus::Cancelled);
    }

    private function close(CreditRequest $request, CreditRequestStatus $status, ?User $admin = null, ?string $reason = null, ?Closure $then = null): void
    {
        DB::transaction(function () use ($request, $status, $admin, $reason, $then): void {
            $customer = User::lockForUpdate()->findOrFail($request->user_id);
            $current = CreditRequest::lockForUpdate()->findOrFail($request->id);
            if ($current->status !== CreditRequestStatus::Pending) {
                $this->fail("O pedido nº {$current->id} já foi encerrado: {$current->status->label()}.");
            }

            $current->update(['status' => $status, 'reason' => $reason, 'decided_by' => $admin?->id, 'decided_at' => now()]);
            if ($then) {
                $then($current, $customer);
            }
            if ($admin) {
                $customer->notify((new CreditRequestDecided($current->amount_cents, $reason))->afterCommit());
            }
        }, attempts: 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['request' => $message]);
    }
}
