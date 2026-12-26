<?php

declare(strict_types = 1);

namespace App\Actions\Balance;

use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Models\AlertSetting;
use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LowBalance;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostBalanceEntry
{
    public function handle(User $user, EntryType $type, int $amountCents, string $title, ?string $detail = null, ?Reservation $reservation = null, ?User $author = null, ?PaymentMethod $paymentMethod = null): BalanceEntry
    {
        return DB::transaction(function () use ($user, $type, $amountCents, $title, $detail, $reservation, $author, $paymentMethod): BalanceEntry {
            $locked  = User::query()->lockForUpdate()->findOrFail($user->id);
            $balance = $locked->balance_cents + $amountCents;

            if ($balance < 0) {
                throw ValidationException::withMessages(['balance' => __('Insufficient balance. You need R$ :amount more.', ['amount' => Money::toReais(-$balance)])]);
            }

            $locked->balance_cents = $balance;

            $this->updateLowBalanceAlert($locked, $type, $amountCents);

            $locked->save();

            $user->balance_cents = $balance;

            $user->syncOriginalAttribute('balance_cents');

            return BalanceEntry::query()->create([
                'user_id'             => $user->id,
                'reservation_id'      => $reservation?->id,
                'created_by'          => $author?->id,
                'type'                => $type,
                'payment_method'      => $paymentMethod,
                'amount_cents'        => $amountCents,
                'balance_after_cents' => $balance,
                'title'               => $title,
                'detail'              => $detail,
            ]);
        });
    }

    private function updateLowBalanceAlert(User $user, EntryType $type, int $amountCents): void
    {
        if ($type === EntryType::Credit) {
            $user->low_balance_notified_at = null;

            return;
        }

        $canAlert = $amountCents < 0 && $user->active && $user->low_balance_alert && !$user->low_balance_notified_at;

        if ($canAlert && $user->balance_cents < AlertSetting::current()->low_balance_cents) {
            $user->low_balance_notified_at = now();
            $user->notify(new LowBalance()->afterCommit());
        }
    }
}
