<?php

declare(strict_types = 1);

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 09:00:00');
    [$this->fish, $this->soup] = Dish::factory(2)->sequence(['name' => 'Peixe'], ['name' => 'Sopa'])->create(['date' => '2026-12-24']);
    $this->customer            = User::factory()->withBalance(7800)->create();
    $this->reservation         = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24']);
    ReservationItem::factory()->for($this->reservation)->create(['dish_id' => $this->fish->id, 'dish_name' => 'Peixe']);
    $this->actingAs($this->customer);

    $this->change         = fn(Dish $dish, array $changes = []): TestResponse => $this->put(route('reservations.update', $this->reservation), ['time' => '12:00', 'notes' => null, 'dish_id' => $dish->id, ...$changes]);
    $this->assertRejected = function (TestResponse $response, string $key = 'reservation'): void {
        $response->assertSessionHasErrors($key);
        $current = $this->reservation->fresh();
        expect($current->only('time', 'quantity', 'total_cents'))->toBe(['time' => '12:00', 'quantity' => 1, 'total_cents' => 2200])
            ->and($current->items()->sole()->dish_id)->toBe($this->fish->id)
            ->and($this->customer->fresh()->balance_cents)->toBe(7800)
            ->and(BalanceEntry::query()->count())->toBe(0);
    };
});

test('dish, time and notes change without touching the balance', function (): void {
    ($this->change)($this->soup, ['time' => '12:30', 'notes' => 'sem sal'])->assertSessionHasNoErrors();

    $current = $this->reservation->fresh();
    expect($current->only('time', 'quantity', 'notes'))->toBe(['time' => '12:30', 'quantity' => 1, 'notes' => 'sem sal'])
        ->and($current->items()->sole()->dish_id)->toBe($this->soup->id)
        ->and($this->customer->fresh()->balance_cents)->toBe(7800)
        ->and(BalanceEntry::query()->count())->toBe(0);
});

test('changing keeps the price paid even when the price goes up', function (): void {
    MealSetting::query()->where('meal', 'lunch')->update(['prices_cents->student' => 3000]);
    ($this->change)($this->soup)->assertSessionHasNoErrors();

    expect($this->reservation->fresh()->total_cents)->toBe(2200)->and($this->customer->fresh()->balance_cents)->toBe(7800);
});

test('an older reservation with several meals becomes one and refunds the rest', function (): void {
    $this->reservation->update(['quantity' => 3, 'total_cents' => 7700, 'meal_prices' => [2200, 2500, 3000]]);
    $this->reservation->items()->update(['quantity' => 3]);
    ($this->change)($this->fish)->assertSessionHasNoErrors();

    $current = $this->reservation->fresh();
    expect($current->only('quantity', 'total_cents'))->toBe(['quantity' => 1, 'total_cents' => 2200])
        ->and($current->items()->sole()->quantity)->toBe(1)
        ->and(BalanceEntry::query()->sole()->only('type', 'amount_cents'))->toBe(['type' => EntryType::Refund, 'amount_cents' => 5500])
        ->and($this->customer->fresh()->balance_cents)->toBe(13300);
});

test('seats are checked without counting your own', function (): void {
    TimeSlot::query()->where('time', '12:00')->update(['seats' => 0]);
    TimeSlot::query()->where('time', '12:30')->update(['seats' => 0]);
    ($this->change)($this->fish)->assertSessionHasNoErrors();
    ($this->assertRejected)(($this->change)($this->fish, ['time' => '12:30']));
    ($this->assertRejected)(($this->change)($this->fish, ['time' => '15:00']));
});

test('who is already in a removed time still changes the dish', function (): void {
    TimeSlot::query()->where('time', '12:00')->delete();
    ($this->change)($this->soup)->assertSessionHasNoErrors();
});

test('invalid changes keep the original', function (): void {
    $other = Dish::factory()->dinner()->create(['date' => '2026-12-24']);
    ($this->assertRejected)(($this->change)($this->fish, ['dish_id' => null]), 'dish_id');
    ($this->assertRejected)(($this->change)($other));
    DB::table('closed_days')->insert(['date' => '2026-12-24']);
    ($this->assertRejected)(($this->change)($this->soup));
});

test('served or late reservations no longer change', function (): void {
    $this->reservation->update(['served_at' => now()]);
    ($this->assertRejected)(($this->change)($this->soup));
    $this->reservation->update(['served_at' => null]);

    $this->travelTo('2026-12-24 10:01:00');
    ($this->assertRejected)(($this->change)($this->soup));
    $this->get(route('reservations.edit', $this->reservation))->assertSessionHasErrors('reservation');
});

test('only the owner opens and changes the reservation', function (): void {
    $this->get(route('reservations.edit', $this->reservation))->assertInertia(fn(Assert $page) => $page->where('reservation.price', 2200)->where('meal.key', 'lunch')->has('meal.dishes', 2));

    $this->flushSession()->actingAs(User::factory()->create());
    $this->get(route('reservations.edit', $this->reservation))->assertNotFound();
    ($this->change)($this->soup)->assertNotFound();
});
