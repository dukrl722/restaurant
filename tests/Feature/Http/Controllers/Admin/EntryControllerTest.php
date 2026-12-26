<?php

declare(strict_types = 1);

use App\Enums\Meal;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 12:00:00');
    $this->actingAs(User::factory()->attendant()->create());
    $this->customer = User::factory()->create(['registration' => 'TC-10']);
    $this->read     = fn(string $code, string $meal = 'lunch'): TestResponse => $this->post(route('admin.entries.store'), ['code' => $code, 'meal' => $meal]);
});

test('reading the code serves the reservation of that meal today', function (): void {
    $lunch    = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24', 'meal' => Meal::Lunch]);
    $dinner   = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24', 'meal' => Meal::Dinner]);
    $tomorrow = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-25', 'meal' => Meal::Lunch]);

    $this->followingRedirects();
    ($this->read)('TC-10')->assertInertia(fn(Assert $page) => $page->where('served.id', $lunch->id));

    expect($lunch->fresh()->served_at)->not->toBeNull()
        ->and($dinner->fresh()->served_at)->toBeNull()
        ->and($tomorrow->fresh()->served_at)->toBeNull();
});

test('people without a registration number are found by their own code', function (): void {
    $visitor     = User::factory()->create(['registration' => null]);
    $reservation = Reservation::factory()->for($visitor)->create(['date' => '2026-12-24', 'meal' => Meal::Lunch]);

    ($this->read)($visitor->entryCode())->assertSessionHasNoErrors();
    expect($reservation->fresh()->served_at)->not->toBeNull();
});

test('the same code is not served twice', function (): void {
    $reservation = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24', 'meal' => Meal::Lunch]);

    ($this->read)('TC-10')->assertSessionHasNoErrors();
    $this->travel(5)->minutes();
    ($this->read)('TC-10')->assertSessionHasErrors('reservation');
    expect($reservation->fresh()->served_at->format('H:i'))->toBe('12:00');
});

test('codes without a reservation for the meal are refused', function (): void {
    $dinner = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24', 'meal' => Meal::Dinner]);
    Reservation::factory()->for($this->customer)->cancelled()->create(['date' => '2026-12-24', 'meal' => Meal::Lunch]);

    foreach (['TC-10', 'TC-1', '10', '#0', '#', User::factory()->create()->entryCode()] as $code) {
        ($this->read)($code)->assertSessionHasErrors('code');
    }

    expect($dinner->fresh()->served_at)->toBeNull();
});

test('customers cannot serve themselves', function (): void {
    $reservation = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24', 'meal' => Meal::Lunch]);

    $this->actingAs($this->customer);
    ($this->read)('TC-10')->assertForbidden();
    expect($reservation->fresh()->served_at)->toBeNull();
});
