<?php

declare(strict_types = 1);

namespace App\Actions\Credits;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Models\User;
use App\Notifications\CreditsAdded;
use Illuminate\Support\Facades\DB;

class AddCredits
{
    public function __construct(private readonly PostBalanceEntry $postBalanceEntry) {}

    public function handle(User $customer, int $amountCents, PaymentMethod $paymentMethod, ?string $note, User $admin): void
    {
        DB::transaction(function () use ($customer, $amountCents, $paymentMethod, $note, $admin): void {
            $entry = $this->postBalanceEntry->handle($customer, EntryType::Credit, $amountCents, 'Credits added', $note, author: $admin, paymentMethod: $paymentMethod);
            $customer->notify(new CreditsAdded($amountCents, $entry->balance_after_cents)->afterCommit());
        }, attempts: 3);
    }
}
