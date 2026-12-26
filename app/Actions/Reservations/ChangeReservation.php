<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeReservation
{
    public function __construct(
        private readonly PostBalanceEntry $postBalanceEntry,
        private readonly ResolveOrderedDish $resolveOrderedDish,
        private readonly CountTakenSeats $countTakenSeats,
    ) {}

    public function handle(Reservation $reservation, string $time, int $dishId, ?string $notes): Reservation
    {
        return DB::transaction(function () use ($reservation, $time, $dishId, $notes): Reservation {
            $user    = User::query()->lockForUpdate()->findOrFail($reservation->user_id);
            $setting = MealSetting::query()->where('meal', $reservation->meal)->sharedLock()->firstOrFail();
            $slot    = TimeSlot::query()->where('meal', $reservation->meal)->where('time', $time)->lockForUpdate()->first();
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            $day = $current->date->toDateString();

            if (!$current->isOpenForCustomer($setting)) {
                $this->fail(__('This reservation can no longer be changed.'));
            }

            if (DB::table('closed_days')->where('date', $day)->exists()) {
                $this->fail(__('The restaurant is closed on this day.'));
            }

            $item = $this->resolveOrderedDish->handle($day, $current->meal, $dishId);
            $this->ensureSeat($current, $slot, $time);

            $price  = $current->mealPrices()[0];
            $refund = $current->total_cents - $price;
            $current->update(['time' => $time, 'quantity' => 1, 'total_cents' => $price, 'meal_prices' => [$price], 'notes' => $notes]);
            $current->items()->delete();
            $current->items()->create($item);
            $current->load('items');

            if ($refund > 0) {
                $this->postBalanceEntry->handle($user, EntryType::Refund, $refund, 'Reservation changed', "{$current->title()}: {$current->summary()}", $current);
            }

            return $current;
        }, attempts: 3);
    }

    private function ensureSeat(Reservation $current, ?TimeSlot $slot, string $time): void
    {
        if ($time === $current->time) {
            return;
        }

        if (!$slot instanceof TimeSlot || !$current->date->setTimeFromTimeString($slot->time)->isFuture()) {
            $this->fail(__('This time is no longer available.'));
        }

        if (1 > $slot->seats - $this->countTakenSeats->handle($current->date->toDateString(), $current->meal, $time)) {
            $this->fail(__('There are not enough seats at this time.'));
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reservation' => $message]);
    }
}
