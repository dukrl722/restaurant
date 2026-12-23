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
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Travas, sempre nesta ordem: cliente, configurações das refeições, horários.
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
        try {
            return $this->reserveMany($user, [['date' => $date, 'meal' => $meal, 'time' => $time, 'quantities' => $quantities]], $notes, $expectedTotal)[0];
        } catch (ValidationException $e) {
            $errors = $e->errors();
            throw isset($errors['orders.0']) ? ValidationException::withMessages(['reservation' => $errors['orders.0']]) : $e;
        }
    }

    /**
     * Grava todas as reservas ou nenhuma. Os problemas de cada pedido voltam na chave "orders.{posição}".
     *
     * @param  list<array{date: CarbonImmutable, meal: Meal, time: string, quantities: array<int, int>}>  $orders
     * @return list<Reservation>
     */
    public function reserveMany(User $user, array $orders, ?string $notes, int $expectedTotal): array
    {
        return DB::transaction(function () use ($user, $orders, $notes, $expectedTotal) {
            // Todas as travas antes de qualquer leitura comum: depois da primeira leitura,
            // o banco passaria a mostrar as vagas como estavam naquele instante.
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $settings = MealSetting::orderBy('id')->sharedLock()->get()->keyBy(fn (MealSetting $setting) => $setting->meal->value);
            $slotKeys = array_unique(array_map(fn (array $order) => $order['meal']->value.' '.$order['time'], $orders));
            sort($slotKeys);
            $slots = [];
            foreach ($slotKeys as $key) {
                [$meal, $time] = explode(' ', $key);
                $slots[$key] = TimeSlot::where('meal', $meal)->where('time', $time)->lockForUpdate()->first();
            }

            $plans = $errors = $seen = [];
            foreach ($orders as $i => $order) {
                try {
                    $meal = $order['date']->toDateString().$order['meal']->value;
                    if (isset($seen[$meal])) {
                        $this->fail('Há mais de um pedido para esta refeição.');
                    }
                    $seen[$meal] = true;
                    $plans[] = $this->plan($user, $order, $settings[$order['meal']->value], $slots[$order['meal']->value.' '.$order['time']]);
                } catch (ValidationException $e) {
                    $errors["orders.{$i}"] = $e->errors()['reservation'];
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $total = array_sum(array_map(fn (array $plan) => $plan['data']['total_cents'], $plans));
            if ($total !== $expectedTotal) {
                $this->fail('O preço mudou. Confira o novo valor e confirme de novo.');
            }
            if ($total > $locked->balance_cents) {
                throw ValidationException::withMessages(['balance' => 'Saldo insuficiente. Faltam R$ '.Money::toReais($total - $locked->balance_cents).'.']);
            }

            return array_map(function (array $plan) use ($user, $notes) {
                $reservation = Reservation::create([...$plan['data'], 'user_id' => $user->id, 'notes' => $notes]);
                $reservation->items()->createMany($plan['items']);
                $this->wallet->post($user, EntryType::Reservation, -$reservation->total_cents, $reservation->title(), $reservation->summary().($reservation->wasLate() ? ' (fora do prazo)' : ''), $reservation);

                return $reservation;
            }, $plans);
        }, attempts: 3);
    }

    /**
     * Confere um pedido, já com as travas feitas, e devolve o que será gravado.
     *
     * @param  array{date: CarbonImmutable, meal: Meal, time: string, quantities: array<int, int>}  $order
     * @return array{data: array<string, mixed>, items: list<array<string, mixed>>}
     */
    private function plan(User $user, array $order, MealSetting $setting, ?TimeSlot $slot): array
    {
        ['date' => $date, 'meal' => $meal, 'time' => $time, 'quantities' => $quantities] = $order;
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

        $dishes = $this->dishes($day, $meal, $quantities);
        if ($quantity > $slot->seats - $this->seatsTaken($day, $meal, $time)) {
            $this->fail('Não há vagas suficientes neste horário.');
        }

        $lateFee = $setting->isLateFor($date) ? $setting->late_fee_cents : 0;

        return [
            'data' => [
                'date' => $day,
                'meal' => $meal,
                'time' => $time,
                'quantity' => $quantity,
                'unit_price_cents' => $setting->price_cents,
                'late_fee_cents' => $lateFee,
                'total_cents' => ($setting->price_cents + $lateFee) * $quantity,
            ],
            'items' => $dishes,
        ];
    }

    /**
     * Troca pratos, horário, quantidade ou observações e acerta só a diferença no saldo.
     * As refeições já reservadas mantêm o preço; as acrescentadas pagam o atual, e as últimas são as primeiras a sair.
     *
     * @param  array<int, int>  $quantities  Quantidade por id de prato.
     */
    public function change(Reservation $reservation, string $time, array $quantities, ?string $notes, int $expectedTotal): Reservation
    {
        return DB::transaction(function () use ($reservation, $time, $quantities, $notes, $expectedTotal) {
            $user = User::lockForUpdate()->findOrFail($reservation->user_id);
            $setting = MealSetting::where('meal', $reservation->meal)->sharedLock()->firstOrFail();
            $slot = TimeSlot::where('meal', $reservation->meal)->where('time', $time)->lockForUpdate()->first();
            $current = Reservation::lockForUpdate()->findOrFail($reservation->id);

            $day = $current->date->toDateString();
            $quantity = array_sum($quantities);

            if (! $current->canBeCancelled($setting)) {
                $this->fail('Esta reserva não pode mais ser alterada.');
            }
            if (DB::table('closed_days')->where('date', $day)->exists()) {
                $this->fail('O restaurante está fechado neste dia.');
            }

            $dishes = $this->dishes($day, $current->meal, $quantities);

            // Quem fica no mesmo horário já tem as próprias vagas, mesmo que o horário tenha saído da lista.
            $needed = $time === $current->time ? $quantity - $current->quantity : $quantity;
            if ($needed > 0) {
                if (! $slot || ! $current->date->setTimeFromTimeString($slot->time)->isFuture()) {
                    $this->fail('Este horário não está mais disponível.');
                }
                if ($needed > $slot->seats - $this->seatsTaken($day, $current->meal, $time)) {
                    $this->fail('Não há vagas suficientes neste horário.');
                }
            }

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
                $this->wallet->post($user, $difference > 0 ? EntryType::Reservation : EntryType::Refund, -$difference, 'Reserva alterada', "{$current->title()}: {$current->summary()}", $current);
            }

            return $current;
        }, attempts: 3);
    }

    /**
     * @param  array<int, int>  $quantities
     * @return list<array{dish_id: int, dish_name: string, quantity: int}>
     */
    private function dishes(string $day, Meal $meal, array $quantities): array
    {
        $dishes = Dish::where('date', $day)->where('meal', $meal)->whereIn('id', array_keys($quantities))->orderBy('position')->get();
        if ($dishes->count() !== count($quantities)) {
            $this->fail('O cardápio mudou. Escolha os pratos de novo.');
        }

        return $dishes->map(fn (Dish $dish) => ['dish_id' => $dish->id, 'dish_name' => $dish->name, 'quantity' => $quantities[$dish->id]])->all();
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
