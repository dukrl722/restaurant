<?php

namespace App\Services;

use App\Enums\EntryType;
use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Notifications\ReservationCancelled;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Travas, sempre nesta ordem: cliente, configuração da refeição, horário.
 * As leituras comuns vêm depois das travas, para enxergarem os dados já confirmados.
 */
class Booking
{
    public const MAX_MEALS = 4;

    public const MAX_DAYS_AHEAD = 13;

    public function __construct(private Wallet $wallet) {}

    /**
     * @param  array<int, int>  $quantities  Quantidade por id de prato.
     * @param  int  $expectedTotal  Total que o cliente viu, para nunca cobrar outro valor sem aviso.
     */
    public function reserve(User $user, CarbonImmutable $date, Meal $meal, string $time, array $quantities, ?string $notes, int $expectedTotal): Reservation
    {
        return DB::transaction(function () use ($user, $date, $meal, $time, $quantities, $notes, $expectedTotal) {
            User::lockForUpdate()->findOrFail($user->id);
            $setting = MealSetting::where('meal', $meal)->sharedLock()->firstOrFail();
            $slot = TimeSlot::where('meal', $meal)->where('time', $time)->lockForUpdate()->first();

            $day = $date->toDateString();
            $quantity = array_sum($quantities);

            if ($date->isBefore(CarbonImmutable::today()) || $date->isAfter(CarbonImmutable::today()->addDays(self::MAX_DAYS_AHEAD))) {
                $this->fail('Este dia não está disponível para reserva.');
            }
            if (DB::table('closed_days')->where('date', $day)->exists()) {
                $this->fail('O restaurante está fechado neste dia.');
            }
            if (! $slot || ! $date->setTimeFromTimeString($slot->time)->isFuture()) {
                $this->fail('Este horário não está mais disponível.');
            }
            if ($user->reservations()->active()->where('date', $day)->where('meal', $meal)->exists()) {
                $this->fail('Você já tem reserva para esta refeição.');
            }

            $dishes = Dish::where('date', $day)->where('meal', $meal)->whereIn('id', array_keys($quantities))->orderBy('position')->get();
            if ($dishes->count() !== count($quantities)) {
                $this->fail('O cardápio mudou. Escolha os pratos de novo.');
            }
            if ($quantity > $slot->seats - $this->seatsTaken($day, $meal, $time)) {
                $this->fail('Não há vagas suficientes neste horário.');
            }

            $lateFee = $setting->isLateFor($date) ? $setting->late_fee_cents : 0;
            $total = ($setting->price_cents + $lateFee) * $quantity;
            if ($total !== $expectedTotal) {
                $this->fail('O preço mudou. Confira o novo valor e confirme de novo.');
            }

            $reservation = Reservation::create([
                'user_id' => $user->id,
                'date' => $day,
                'meal' => $meal,
                'time' => $time,
                'quantity' => $quantity,
                'unit_price_cents' => $setting->price_cents,
                'late_fee_cents' => $lateFee,
                'total_cents' => $total,
                'notes' => $notes,
            ]);
            $reservation->items()->createMany($dishes->map(fn (Dish $dish) => [
                'dish_id' => $dish->id,
                'dish_name' => $dish->name,
                'quantity' => $quantities[$dish->id],
            ]));

            $this->wallet->post($user, EntryType::Reservation, -$total, $reservation->title(), $reservation->summary().($lateFee ? ' (fora do prazo)' : ''), $reservation);

            return $reservation;
        }, attempts: 3);
    }

    public function cancel(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation): void {
            $user = User::lockForUpdate()->findOrFail($reservation->user_id);
            $current = Reservation::lockForUpdate()->findOrFail($reservation->id);

            if (! $current->canBeCancelled(MealSetting::where('meal', $current->meal)->firstOrFail())) {
                $this->fail('Esta reserva não pode mais ser cancelada.');
            }

            $current->update(['cancelled_at' => now()]);
            $this->wallet->post($user, EntryType::Refund, $current->total_cents, 'Reserva cancelada', $current->title(), $current);
        }, attempts: 3);
    }

    /**
     * Cancelamento pelo restaurante: não depende do prazo e avisa cada cliente.
     *
     * @param  list<int>  $ids
     * @return int Quantas foram canceladas; as já canceladas ou servidas ficam de fora.
     */
    public function cancelByAdmin(array $ids, string $reason, User $admin): int
    {
        $cancelled = DB::transaction(function () use ($ids, $reason, $admin) {
            // Clientes antes das reservas e sempre em ordem de id, para não travar com outras operações.
            $users = User::whereIn('id', Reservation::whereIn('id', $ids)->pluck('user_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $reservations = Reservation::active()->whereNull('served_at')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            foreach ($reservations as $reservation) {
                $reservation->update(['cancelled_at' => now()]);
                $this->wallet->post($users[$reservation->user_id], EntryType::Refund, $reservation->total_cents, 'Reserva cancelada pelo restaurante', "{$reservation->title()}. Motivo: {$reason}", $reservation, $admin);
                $reservation->setRelation('user', $users[$reservation->user_id]);
            }

            return $reservations;
        }, attempts: 3);

        foreach ($cancelled as $reservation) {
            $reservation->user->notify(new ReservationCancelled($reservation->title(), $reservation->total_cents, $reason));
        }

        return $cancelled->count();
    }

    /** A trava garante que dois atendentes não sirvam a mesma reserva. */
    public function markServed(Reservation $reservation, bool $served): void
    {
        DB::transaction(function () use ($reservation, $served): void {
            $current = Reservation::lockForUpdate()->findOrFail($reservation->id);

            if ($current->cancelled_at) {
                $this->fail("A reserva de {$current->user->name} foi cancelada.");
            }
            if ($served && $current->served_at) {
                $this->fail("Atenção: a reserva de {$current->user->name} já foi servida às {$current->served_at->format('H:i')}.");
            }

            $current->update(['served_at' => $served ? now() : null]);
        }, attempts: 3);
    }

    public function seatsTaken(string $day, Meal $meal, string $time): int
    {
        return (int) Reservation::active()->where('date', $day)->where('meal', $meal)->where('time', $time)->sum('quantity');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reservation' => $message]);
    }
}
