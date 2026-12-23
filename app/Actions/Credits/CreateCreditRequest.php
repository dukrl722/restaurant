<?php

declare(strict_types = 1);

namespace App\Actions\Credits;

use App\Models\CreditRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateCreditRequest
{
    public function handle(User $customer, int $amountCents): CreditRequest
    {
        return DB::transaction(function () use ($customer, $amountCents): CreditRequest {
            User::query()->lockForUpdate()->findOrFail($customer->id);

            if (CreditRequest::query()->where('user_id', $customer->id)->pending()->exists()) {
                throw ValidationException::withMessages(['request' => 'Você já tem um pedido aguardando confirmação.']);
            }

            return CreditRequest::query()->create(['user_id' => $customer->id, 'amount_cents' => $amountCents]);
        }, attempts: 3);
    }
}
