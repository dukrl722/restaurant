<?php

namespace App\Services;

use App\Enums\EntryType;
use App\Models\AlertSetting;
use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LowBalance;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Único lugar que muda saldo: saldo e extrato são gravados juntos. */
class Wallet
{
    /** @param int $amount Em centavos; negativo para débito. */
    public function post(User $user, EntryType $type, int $amount, string $title, ?string $detail = null, ?Reservation $reservation = null, ?User $by = null): BalanceEntry
    {
        return DB::transaction(function () use ($user, $type, $amount, $title, $detail, $reservation, $by) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $balance = $locked->balance_cents + $amount;

            if ($balance < 0) {
                throw ValidationException::withMessages(['balance' => 'Saldo insuficiente. Faltam R$ '.Money::toReais(-$balance).'.']);
            }

            $locked->balance_cents = $balance;
            $this->updateLowBalanceAlert($locked, $type, $amount);
            $locked->save();
            $user->balance_cents = $balance;
            $user->syncOriginalAttribute('balance_cents');

            return BalanceEntry::create([
                'user_id' => $user->id,
                'reservation_id' => $reservation?->id,
                'created_by' => $by?->id,
                'type' => $type,
                'amount_cents' => $amount,
                'balance_after_cents' => $balance,
                'title' => $title,
                'detail' => $detail,
            ]);
        });
    }

    /** Avisa uma vez; só volta a avisar depois que o cliente recebe créditos. */
    private function updateLowBalanceAlert(User $user, EntryType $type, int $amount): void
    {
        if ($type === EntryType::Credit) {
            $user->low_balance_notified_at = null;
        } elseif ($amount < 0 && $user->active && $user->low_balance_alert && ! $user->low_balance_notified_at
            && $user->balance_cents < AlertSetting::current()->low_balance_cents) {
            $user->low_balance_notified_at = now();
            $user->notify((new LowBalance)->afterCommit());
        }
    }
}
