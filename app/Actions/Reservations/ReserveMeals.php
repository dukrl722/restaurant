<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Enums\Meal;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type Order array{date: CarbonImmutable, meal: Meal, time: string, quantities: array<int, int>}
 * @phpstan-type Plan array{data: array{date: string, meal: Meal, time: string, quantity: int, unit_price_cents: int, late_fee_cents: int, total_cents: int}, items: list<array{dish_id: int, dish_name: string, quantity: int}>}
 */
class ReserveMeals
{
    public function __construct(
        private readonly PostBalanceEntry $postBalanceEntry,
        private readonly ResolveOrderedDishes $resolveOrderedDishes,
        private readonly CountTakenSeats $countTakenSeats,
    ) {}

    /**
     * @param  list<Order>  $orders
     * @return list<Reservation>
     */
    public function handle(User $user, array $orders, ?string $notes, int $expectedTotal): array
    {
        return DB::transaction(function () use ($user, $orders, $notes, $expectedTotal): array {
            $locked   = User::query()->lockForUpdate()->findOrFail($user->id);
            $settings = MealSetting::query()->orderBy('id')->sharedLock()->get()->keyBy(fn(MealSetting $setting): string => $setting->meal->value);
            $slots    = $this->lockSlots($orders);

            $plans = $this->planAll($locked, $orders, $settings->all(), $slots);
            $total = array_sum(array_map(fn(array $plan): int => $plan['data']['total_cents'], $plans));

            if ($total !== $expectedTotal) {
                $this->fail(__('The price has changed. Check the new amount and confirm again.'));
            }

            if ($total > $locked->balance_cents) {
                throw ValidationException::withMessages(['balance' => __('Insufficient balance. You need R$ :amount more.', ['amount' => Money::toReais($total - $locked->balance_cents)])]);
            }

            return array_map(fn(array $plan): Reservation => $this->store($user, $plan, $notes), $plans);
        }, attempts: 3);
    }

    /**
     * @param  list<Order>  $orders
     * @return array<string, TimeSlot|null>
     */
    private function lockSlots(array $orders): array
    {
        $keys = array_unique(array_map($this->slotKey(...), $orders));
        sort($keys);
        $slots = [];

        foreach ($keys as $key) {
            [$meal, $time] = explode(' ', $key);
            $slots[$key]   = TimeSlot::query()->where('meal', $meal)->where('time', $time)->lockForUpdate()->first();
        }

        return $slots;
    }

    /** @param  Order  $order */
    private function slotKey(array $order): string
    {
        return $order['meal']->value . ' ' . $order['time'];
    }

    /**
     * @param  list<Order>  $orders
     * @param  array<string, MealSetting>  $settings
     * @param  array<string, TimeSlot|null>  $slots
     * @return list<Plan>
     */
    private function planAll(User $user, array $orders, array $settings, array $slots): array
    {
        $plans  = [];
        $errors = [];
        $seen   = [];

        foreach ($orders as $i => $order) {
            $meal = $order['date']->toDateString() . $order['meal']->value;

            try {
                if (isset($seen[$meal])) {
                    $this->fail(__('There is more than one order for this meal.'));
                }

                $seen[$meal] = true;
                $plans[]     = $this->plan($user, $order, $settings[$order['meal']->value], $slots[$this->slotKey($order)]);
            } catch (ValidationException $e) {
                $errors["orders.{$i}"] = $e->errors()['reservation'];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $plans;
    }

    /**
     * @param  Order  $order
     * @return Plan
     */
    private function plan(User $user, array $order, MealSetting $setting, ?TimeSlot $slot): array
    {
        ['date' => $date, 'meal' => $meal, 'time' => $time, 'quantities' => $quantities] = $order;
        $day                                                                             = $date->toDateString();
        $quantity                                                                        = array_sum($quantities);
        $today                                                                           = CarbonImmutable::today();

        if ($date->isBefore($today) || $date->isAfter($today->addDays(Reservation::MAX_DAYS_AHEAD))) {
            $this->fail(__('This day is not available for reservations.'));
        }

        if (DB::table('closed_days')->where('date', $day)->exists()) {
            $this->fail(__('The restaurant is closed on this day.'));
        }

        if (!$slot instanceof TimeSlot || !$date->setTimeFromTimeString($slot->time)->isFuture()) {
            $this->fail(__('This time is no longer available.'));
        }

        if ($user->reservations()->active()->where('date', $day)->where('meal', $meal)->exists()) {
            $this->fail(__('You already have a reservation for this meal.'));
        }

        $dishes = $this->resolveOrderedDishes->handle($day, $meal, $quantities);

        if ($quantity > $slot->seats - $this->countTakenSeats->handle($day, $meal, $time)) {
            $this->fail(__('There are not enough seats at this time.'));
        }

        $price   = $setting->priceFor($user->category);
        $lateFee = $setting->isLateFor($date) ? $setting->late_fee_cents : 0;

        return [
            'data' => [
                'date'             => $day,
                'meal'             => $meal,
                'time'             => $time,
                'quantity'         => $quantity,
                'unit_price_cents' => $price,
                'late_fee_cents'   => $lateFee,
                'total_cents'      => ($price + $lateFee) * $quantity,
            ],
            'items' => $dishes,
        ];
    }

    /** @param  Plan  $plan */
    private function store(User $user, array $plan, ?string $notes): Reservation
    {
        $reservation = Reservation::query()->create([...$plan['data'], 'user_id' => $user->id, 'notes' => $notes]);
        $reservation->items()->createMany($plan['items']);
        $detail = $reservation->wasLate() ? __(':dishes (late reservation)', ['dishes' => $reservation->summary()]) : $reservation->summary();
        $this->postBalanceEntry->handle($user, EntryType::Reservation, -$reservation->total_cents, $reservation->title(), $detail, $reservation);

        return $reservation;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reservation' => $message]);
    }
}
