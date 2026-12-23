<?php

declare(strict_types = 1);

use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 09:00:00');

    foreach (['2026-12-24', '2026-12-28', '2026-12-29'] as $date) {
        Dish::factory()->create(['date' => $date]);
        Dish::factory()->dinner()->create(['date' => $date]);
    }

    $this->customer = User::factory()->withBalance(10000)->create();
    $this->actingAs($this->customer);
    $this->order = fn(string $date, string $meal = 'lunch', array $changes = []): array => [
        'date' => $date, 'meal' => $meal, 'time' => $meal === 'lunch' ? '12:00' : '19:00', 'dish_id' => Dish::query()->where('date', $date)->where('meal', $meal)->value('id'), ...$changes,
    ];
    $this->assertRejected = function (array $orders, int $total, array $keys): void {
        $before = Reservation::query()->count();
        $this->post(route('reservations.week.store'), ['orders' => $orders, 'total' => $total])->assertSessionHasErrors($keys);
        expect(Reservation::query()->count())->toBe($before)->and($this->customer->fresh()->balance_cents)->toBe(10000);
    };
});

test('several days and meals are booked together', function (): void {
    $orders = [($this->order)('2026-12-28', 'dinner'), ($this->order)('2026-12-24'), ($this->order)('2026-12-28')];
    $this->post(route('reservations.week.store'), ['orders' => $orders, 'total' => 7000, 'notes' => 'sem lactose'])->assertSessionHasNoErrors();

    expect($this->customer->fresh()->balance_cents)->toBe(3000)
        ->and(BalanceEntry::query()->oldest('id')->pluck('balance_after_cents')->all())->toBe([7400, 5200, 3000])
        ->and(Reservation::query()->where('notes', 'sem lactose')->count())->toBe(3);
});

test('late days cost more only for themselves', function (): void {
    $this->travelTo('2026-12-24 10:30:00');
    $orders = [($this->order)('2026-12-24'), ($this->order)('2026-12-28')];

    ($this->assertRejected)($orders, 4400, ['reservation']);
    $this->post(route('reservations.week.store'), ['orders' => $orders, 'total' => 5200])->assertSessionHasNoErrors();
    expect(Reservation::query()->orderBy('date')->pluck('late_fee_cents')->all())->toBe([800, 0]);
});

test('one problem blocks everything and points to each day', function (): void {
    TimeSlot::query()->where('time', '12:00')->update(['seats' => 1]);
    Reservation::factory()->create(['date' => '2026-12-28']);
    DB::table('closed_days')->insert(['date' => '2026-12-29']);

    ($this->assertRejected)([($this->order)('2026-12-24'), ($this->order)('2026-12-28'), ($this->order)('2026-12-29')], 6600, ['orders.1', 'orders.2']);
});

test('repeated meals, dishes of another day, empty orders and missing balance are rejected', function (): void {
    ($this->assertRejected)([($this->order)('2026-12-24'), ($this->order)('2026-12-24', changes: ['time' => '12:30'])], 4400, ['orders.1']);
    ($this->assertRejected)([($this->order)('2026-12-24', changes: ['dish_id' => Dish::query()->where('date', '2026-12-28')->value('id')])], 2200, ['orders.0']);
    ($this->assertRejected)([], 0, ['orders']);

    $all = collect(['2026-12-24', '2026-12-28', '2026-12-29'])->flatMap(fn(string $date): array => [($this->order)($date), ($this->order)($date, 'dinner')])->all();
    ($this->assertRejected)($all, 14400, ['balance']);
});

test('page lists only open days', function (): void {
    DB::table('closed_days')->insert(['date' => '2026-12-28']);
    Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24']);

    $this->get(route('reservations.week.create'))->assertInertia(fn(Assert $page) => $page->has('days', 2)
        ->where('days.0.meals.0.reserved', true)->where('days.0.meals.0.slots.1.left', 29)->where('days.1.date', '2026-12-29')->where('days.1.meals.0.reserved', false));
});
