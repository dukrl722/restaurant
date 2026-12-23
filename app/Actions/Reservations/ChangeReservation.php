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
        private readonly ResolveOrderedDishes $resolveOrderedDishes,
        private readonly CountTakenSeats $countTakenSeats,
    ) {}

    /** @param  array<int, int>  $quantities */
    public function handle(Reservation $reservation, string $time, array $quantities, ?string $notes, int $expectedTotal): Reservation
    {
        return DB::transaction(function () use ($reservation, $time, $quantities, $notes, $expectedTotal): Reservation {
            // Ordem das travas: cliente, refeições, horários, reservas; leituras comuns só depois delas.
            $user = User::query()->lockForUpdate()->findOrFail($reservation->user_id);
            $setting = MealSetting::query()->where('meal', $reservation->meal)->sharedLock()->firstOrFail();
            $slot = TimeSlot::query()->where('meal', $reservation->meal)->where('time', $time)->lockForUpdate()->first();
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            $day = $current->date->toDateString();
            $quantity = array_sum($quantities);

            if (! $current->isOpenForCustomer($setting)) {
                $this->fail('Esta reserva não pode mais ser alterada.');
            }

            if (DB::table('closed_days')->where('date', $day)->exists()) {
                $this->fail('O restaurante está fechado neste dia.');
            }

            $dishes = $this->resolveOrderedDishes->handle($day, $current->meal, $quantities);
            $this->ensureSeats($current, $slot, $time, $quantity);

            $prices = array_pad(array_slice($current->mealPrices(), 0, $quantity), $quantity, $setting->price_cents);
            $total = array_sum($prices);

            if ($total !== $expectedTotal) {
                $this->fail('O preço mudou. Confira o novo valor e confirme de novo.');
            }

            $difference = $total - $current->total_cents;
            $current->update(['time' => $time, 'quantity' => $quantity, 'total_cents' => $total, 'meal_prices' => $prices, 'notes' => $notes]);
            $current->items()->delete();
            $current->items()->createMany($dishes);
            $current->load('items');

            if ($difference !== 0) {
                $type = $difference > 0 ? EntryType::Reservation : EntryType::Refund;
                $this->postBalanceEntry->handle($user, $type, -$difference, 'Reserva alterada', "{$current->title()}: {$current->summary()}", $current);
            }

            return $current;
        }, attempts: 3);
    }

    private function ensureSeats(Reservation $current, ?TimeSlot $slot, string $time, int $quantity): void
    {
        $needed = $time === $current->time ? $quantity - $current->quantity : $quantity;

        if ($needed <= 0) {
            return;
        }

        if (! $slot instanceof TimeSlot || ! $current->date->setTimeFromTimeString($slot->time)->isFuture()) {
            $this->fail('Este horário não está mais disponível.');
        }

        if ($needed > $slot->seats - $this->countTakenSeats->handle($current->date->toDateString(), $current->meal, $time)) {
            $this->fail('Não há vagas suficientes neste horário.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reservation' => $message]);
    }
}
