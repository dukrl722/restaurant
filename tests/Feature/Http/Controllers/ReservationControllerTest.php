<?php

declare(strict_types = 1);

use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 09:00:00');
    $this->beef     = Dish::factory()->create(['date' => '2026-12-24']);
    $this->customer = User::factory()->withBalance(10000)->create();
    $this->actingAs($this->customer);

    $this->reserve = fn(array $changes = []): TestResponse => $this->post(route('reservations.store'), [
        'date' => '2026-12-24', 'meal' => 'lunch', 'time' => '12:00', 'notes' => 'sem lactose', 'total' => 2200, 'dish_id' => $this->beef->id, ...$changes,
    ]);
    $this->assertRejected = function (array $changes = [], string $key = 'reservation'): void {
        $snapshot = fn(): array => [User::query()->sum('balance_cents'), Reservation::query()->count(), BalanceEntry::query()->count()];
        $before   = $snapshot();
        ($this->reserve)($changes)->assertSessionHasErrors($key);
        expect($snapshot())->toBe($before);
    };
});

test('reservation charges right away and shows in the history', function (): void {
    ($this->reserve)()->assertSessionHasNoErrors();

    expect($this->customer->fresh()->balance_cents)->toBe(7800);
    $this->get(route('history.index', ['type' => 'reservation']))->assertInertia(fn(Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.amount', -2200)->where('entries.data.0.balance', 7800));
    $this->get(route('history.index', ['type' => 'credit']))->assertInertia(fn(Assert $page) => $page->has('entries.data', 0));
    $this->get(route('reservations.index', ['date' => '2026-12-24']))->assertInertia(fn(Assert $page) => $page
        ->where('date', '2026-12-24')->where('auth.user.balance', 7800)->where('meals.0.reserved', true)->where('meals.0.slots.1.left', 29)->where('upcoming.0.canCancel', true)->where('upcoming.0.total', 2200));
});

test('price is normal exactly at the deadline and higher right after it', function (): void {
    $this->travelTo('2026-12-24 10:00:01');
    ($this->assertRejected)();
    $this->travelTo('2026-12-24 10:00:00');
    ($this->reserve)()->assertSessionHasNoErrors();
});

test('late reservation costs more', function (): void {
    $this->travelTo('2026-12-24 10:00:01');
    ($this->reserve)(['total' => 3000])->assertSessionHasNoErrors();

    expect(Reservation::query()->sole()->late_fee_cents)->toBe(800)->and($this->customer->fresh()->balance_cents)->toBe(7000);
});

test('each category sees and pays its own price', function (): void {
    MealSetting::query()->where('meal', 'lunch')->firstOrFail()->update(['prices_cents' => ['student' => 500, 'employee' => 1200, 'visitor' => 2200]]);

    foreach (['student' => 500, 'employee' => 1200, 'visitor' => 2200] as $category => $price) {
        $customer = User::factory()->withBalance(10000)->create(['category' => $category]);
        $this->flushSession()->actingAs($customer);

        $this->get(route('reservations.index', ['date' => '2026-12-24']))->assertInertia(fn(Assert $page) => $page->where('meals.0.price', $price));
        $this->get(route('reservations.week.create'))->assertInertia(fn(Assert $page) => $page->where('days.0.meals.0.price', $price));
        ($this->reserve)(['total' => $price + 1])->assertSessionHasErrors('reservation');
        ($this->reserve)(['total' => $price])->assertSessionHasNoErrors();
        expect($customer->fresh()->balance_cents)->toBe(10000 - $price);
    }
});

test('each category pays its own late fee', function (): void {
    MealSetting::query()->where('meal', 'lunch')->firstOrFail()->update(['late_fees_cents' => ['student' => 0, 'employee' => 300, 'visitor' => 800]]);
    $this->travelTo('2026-12-24 10:00:01');

    foreach (['student' => 0, 'employee' => 300, 'visitor' => 800] as $category => $fee) {
        $customer = User::factory()->withBalance(10000)->create(['category' => $category]);
        $this->flushSession()->actingAs($customer);

        $this->get(route('reservations.index', ['date' => '2026-12-24']))->assertInertia(fn(Assert $page) => $page->where('meals.0.price', 2200 + $fee)->where('meals.0.lateFee', $fee));
        ($this->reserve)(['total' => 2200 + $fee])->assertSessionHasNoErrors();
        expect($customer->fresh()->balance_cents)->toBe(7800 - $fee);
    }
});

test('invalid reservations change nothing', function (): void {
    $dinner = Dish::factory()->dinner()->create(['date' => '2026-12-24']);

    ($this->assertRejected)(['total' => 1]);
    ($this->assertRejected)(['time' => '12:07']);
    ($this->assertRejected)(['date' => '2026-12-23']);
    ($this->assertRejected)(['date' => '2027-01-20']);
    ($this->assertRejected)(['dish_id' => $dinner->id]);
    ($this->assertRejected)(['dish_id' => null], 'dish_id');
});

test('closed days and past times are rejected', function (): void {
    DB::table('closed_days')->insert(['date' => '2026-12-24']);
    ($this->assertRejected)();
    DB::table('closed_days')->delete();

    $this->travelTo('2026-12-24 12:00:00');
    ($this->assertRejected)(['total' => 3000]);
});

test('each customer has one reservation per meal', function (): void {
    ($this->reserve)()->assertSessionHasNoErrors();
    ($this->assertRejected)(['time' => '12:30']);
});

test('seats and balance are never exceeded', function (): void {
    TimeSlot::query()->where('time', '12:00')->update(['seats' => 1]);
    Reservation::factory()->create(['date' => '2026-12-24']);
    ($this->assertRejected)();

    $this->actingAs(User::factory()->withBalance(2199)->create());
    ($this->assertRejected)(['time' => '12:30'], 'balance');
    $this->get(route('reservations.index'))->assertInertia(fn(Assert $page) => $page->where('meals.0.slots.1.left', 0));
});
