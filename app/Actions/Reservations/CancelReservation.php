<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelReservation
{
    public function __construct(private readonly PostBalanceEntry $postBalanceEntry) {}

    public function handle(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation): void {
            $user    = User::query()->lockForUpdate()->findOrFail($reservation->user_id);
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (!$current->isOpenForCustomer(MealSetting::query()->where('meal', $current->meal)->firstOrFail())) {
                throw ValidationException::withMessages(['reservation' => __('This reservation can no longer be cancelled.')]);
            }

            $current->update(['cancelled_at' => now()]);
            $this->postBalanceEntry->handle($user, EntryType::Refund, $current->total_cents, 'Reservation cancelled', $current->title(), $current);
        }, attempts: 3);
    }
}
