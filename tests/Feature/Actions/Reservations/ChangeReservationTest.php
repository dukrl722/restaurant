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

    $this->change = function (int $fish, int $soup, int $total, array $changes = []): TestResponse {
        $items = collect([$this->fish->id => $fish, $this->soup->id => $soup])->filter()->map(fn(int $quantity, int $id): array => ['dish_id' => $id, 'quantity' => $quantity])->values()->all();

        return $this->put(route('reservations.update', $this->reservation), ['time' => '12:00', 'notes' => null, 'total' => $total, 'items' => $items, ...$changes]);
    };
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
    ($this->change)(0, 1, 2200, ['time' => '12:30', 'notes' => 'sem sal'])->assertSessionHasNoErrors();

    $current = $this->reservation->fresh();
    expect($current->only('time', 'quantity', 'notes'))->toBe(['time' => '12:30', 'quantity' => 1, 'notes' => 'sem sal'])
        ->and($current->items()->sole()->dish_id)->toBe($this->soup->id)
        ->and($this->customer->fresh()->balance_cents)->toBe(7800)
        ->and(BalanceEntry::query()->count())->toBe(0);
});

test('only added meals pay the new price, and they leave first', function (): void {
    MealSetting::query()->where('meal', 'lunch')->update(['prices_cents->student' => 2500]);
    ($this->change)(1, 1, 4400)->assertSessionHasErrors('reservation');
    ($this->change)(1, 1, 4700)->assertSessionHasNoErrors();
    MealSetting::query()->where('meal', 'lunch')->update(['prices_cents->student' => 3000]);
    ($this->change)(2, 1, 7700)->assertSessionHasNoErrors();
    expect($this->reservation->fresh()->mealPrices())->toBe([2200, 2500, 3000])->and($this->customer->fresh()->balance_cents)->toBe(2300);

    ($this->change)(0, 1, 2200)->assertSessionHasNoErrors();
    expect(BalanceEntry::query()->oldest('id')->pluck('amount_cents')->all())->toBe([-2500, -3000, 5500])
        ->and(BalanceEntry::query()->latest('id')->first()->type)->toBe(EntryType::Refund)
        ->and($this->customer->fresh()->balance_cents)->toBe(7800);
});

test('seats are checked without counting your own', function (): void {
    TimeSlot::query()->where('time', '12:00')->update(['seats' => 1]);
    TimeSlot::query()->where('time', '12:30')->update(['seats' => 0]);
    ($this->assertRejected)(($this->change)(2, 0, 4400));
    ($this->assertRejected)(($this->change)(1, 0, 2200, ['time' => '12:30']));
    ($this->assertRejected)(($this->change)(1, 0, 2200, ['time' => '15:00']));
});

test('who is already in a removed time still changes the dish', function (): void {
    TimeSlot::query()->where('time', '12:00')->delete();
    ($this->change)(0, 1, 2200)->assertSessionHasNoErrors();
});

test('invalid changes keep the original', function (): void {
    $other = Dish::factory()->dinner()->create(['date' => '2026-12-24']);
    ($this->assertRejected)(($this->change)(0, 0, 0), 'items');
    ($this->assertRejected)(($this->change)(3, 2, 11000));
    ($this->assertRejected)(($this->change)(1, 0, 2200, ['items' => [['dish_id' => $other->id, 'quantity' => 1]]]));
    MealSetting::query()->where('meal', 'lunch')->update(['prices_cents->student' => 9000]);
    ($this->assertRejected)(($this->change)(2, 0, 11200), 'balance');
    DB::table('closed_days')->insert(['date' => '2026-12-24']);
    ($this->assertRejected)(($this->change)(0, 1, 2200));
});

test('served or late reservations no longer change', function (): void {
    $this->reservation->update(['served_at' => now()]);
    ($this->assertRejected)(($this->change)(0, 1, 2200));
    $this->reservation->update(['served_at' => null]);

    $this->travelTo('2026-12-24 10:01:00');
    ($this->assertRejected)(($this->change)(0, 1, 2200));
    $this->get(route('reservations.edit', $this->reservation))->assertSessionHasErrors('reservation');
});

test('only the owner opens and changes the reservation', function (): void {
    $this->get(route('reservations.edit', $this->reservation))->assertInertia(fn(Assert $page) => $page->where('reservation.prices', [2200])->where('meal.key', 'lunch')->has('meal.dishes', 2));

    $this->flushSession()->actingAs(User::factory()->create());
    $this->get(route('reservations.edit', $this->reservation))->assertNotFound();
    ($this->change)(0, 1, 2200)->assertNotFound();
});
