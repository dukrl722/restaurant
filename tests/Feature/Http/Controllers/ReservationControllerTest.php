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
    [$this->beef, $this->veggie] = Dish::factory(2)->sequence(['name' => 'Carne'], ['name' => 'Moqueca'])->create(['date' => '2026-12-24']);
    $this->customer              = User::factory()->withBalance(10000)->create();
    $this->actingAs($this->customer);

    $this->reserve = fn(array $changes = []): TestResponse => $this->post(route('reservations.store'), [
        'date'  => '2026-12-24', 'meal' => 'lunch', 'time' => '12:00', 'notes' => 'sem lactose', 'total' => 4400,
        'items' => [['dish_id' => $this->beef->id, 'quantity' => 1], ['dish_id' => $this->veggie->id, 'quantity' => 1]], ...$changes,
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

    expect($this->customer->fresh()->balance_cents)->toBe(5600);
    $this->get(route('history.index', ['type' => 'reservation']))->assertInertia(fn(Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.amount', -4400)->where('entries.data.0.balance', 5600));
    $this->get(route('history.index', ['type' => 'credit']))->assertInertia(fn(Assert $page) => $page->has('entries.data', 0));
    $this->get(route('reservations.index', ['date' => '2026-12-24']))->assertInertia(fn(Assert $page) => $page
        ->where('date', '2026-12-24')->where('auth.user.balance', 5600)->where('meals.0.reserved', true)->where('meals.0.slots.1.left', 28)->where('upcoming.0.canCancel', true)->where('upcoming.0.total', 4400));
});

test('price is normal exactly at the deadline and higher right after it', function (): void {
    $this->travelTo('2026-12-24 10:00:01');
    ($this->assertRejected)();
    $this->travelTo('2026-12-24 10:00:00');
    ($this->reserve)()->assertSessionHasNoErrors();
});

test('late reservation costs more', function (): void {
    $this->travelTo('2026-12-24 10:00:01');
    ($this->reserve)(['total' => 6000])->assertSessionHasNoErrors();

    expect(Reservation::query()->sole()->late_fee_cents)->toBe(800)->and($this->customer->fresh()->balance_cents)->toBe(4000);
});

test('each category sees and pays its own price', function (): void {
    MealSetting::query()->where('meal', 'lunch')->firstOrFail()->update(['prices_cents' => ['student' => 500, 'employee' => 1200, 'visitor' => 2200]]);

    foreach (['student' => 500, 'employee' => 1200, 'visitor' => 2200] as $category => $price) {
        $customer = User::factory()->withBalance(10000)->create(['category' => $category]);
        $this->flushSession()->actingAs($customer);

        $this->get(route('reservations.index', ['date' => '2026-12-24']))->assertInertia(fn(Assert $page) => $page->where('meals.0.price', $price));
        $this->get(route('reservations.week.create'))->assertInertia(fn(Assert $page) => $page->where('days.0.meals.0.price', $price));
        ($this->reserve)(['total' => $price * 2 + 1])->assertSessionHasErrors('reservation');
        ($this->reserve)(['total' => $price * 2])->assertSessionHasNoErrors();
        expect($customer->fresh()->balance_cents)->toBe(10000 - $price * 2);
    }
});

test('invalid reservations change nothing', function (): void {
    $dinner = Dish::factory()->dinner()->create(['date' => '2026-12-24']);

    ($this->assertRejected)(['total' => 1]);
    ($this->assertRejected)(['time' => '12:07']);
    ($this->assertRejected)(['date' => '2026-12-23']);
    ($this->assertRejected)(['date' => '2027-01-20']);
    ($this->assertRejected)(['total' => 2200, 'items' => [['dish_id' => $dinner->id, 'quantity' => 1]]]);
    ($this->assertRejected)(['total' => 11000, 'items' => [['dish_id' => $this->beef->id, 'quantity' => 3], ['dish_id' => $this->veggie->id, 'quantity' => 2]]]);
    ($this->assertRejected)(['items' => []], 'items');
    ($this->assertRejected)(['items' => [['dish_id' => $this->beef->id, 'quantity' => -1]]], 'items.0.quantity');
});

test('closed days and past times are rejected', function (): void {
    DB::table('closed_days')->insert(['date' => '2026-12-24']);
    ($this->assertRejected)();
    DB::table('closed_days')->delete();

    $this->travelTo('2026-12-24 12:00:00');
    ($this->assertRejected)(['total' => 6000]);
});

test('each customer has one reservation per meal', function (): void {
    ($this->reserve)()->assertSessionHasNoErrors();
    ($this->assertRejected)(['time' => '12:30']);
});

test('seats and balance are never exceeded', function (): void {
    TimeSlot::query()->where('time', '12:00')->update(['seats' => 3]);
    Reservation::factory()->create(['date' => '2026-12-24', 'quantity' => 2]);
    ($this->assertRejected)();

    $this->actingAs(User::factory()->withBalance(3000)->create());
    ($this->assertRejected)(['time' => '12:30'], 'balance');
    ($this->reserve)(['total' => 2200, 'items' => [['dish_id' => $this->beef->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
    $this->get(route('reservations.index'))->assertInertia(fn(Assert $page) => $page->where('meals.0.slots.1.left', 0));
});
