<?php

declare(strict_types = 1);

use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Models\User;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 09:00:00');
    $this->customer    = User::factory()->withBalance(7800)->create();
    $this->reservation = Reservation::factory()->for($this->customer)->create(['date' => '2026-12-24']);
    $this->actingAs($this->customer);
    $this->url = route('reservations.cancellation.store', $this->reservation);
});

test('cancelling in time refunds only once', function (): void {
    $this->post($this->url)->assertSessionHasNoErrors();
    $this->post($this->url)->assertSessionHasErrors('reservation');

    expect($this->customer->fresh()->balance_cents)->toBe(10000)->and(BalanceEntry::query()->sole()->amount_cents)->toBe(2200);
});

test('late, served and expired reservations cannot be cancelled', function (): void {
    $this->reservation->update(['late_fee_cents' => 800]);
    $this->post($this->url)->assertSessionHasErrors('reservation');
    $this->reservation->update(['late_fee_cents' => 0, 'served_at' => now()]);
    $this->post($this->url)->assertSessionHasErrors('reservation');
    $this->reservation->update(['served_at' => null]);
    $this->travelTo('2026-12-24 10:30:00');
    $this->post($this->url)->assertSessionHasErrors('reservation');

    expect($this->customer->fresh()->balance_cents)->toBe(7800);
});

test('nobody cancels the reservation of someone else', function (): void {
    $this->flushSession()->actingAs(User::factory()->create())->post($this->url)->assertNotFound();
    expect($this->reservation->fresh()->cancelled_at)->toBeNull();
});
