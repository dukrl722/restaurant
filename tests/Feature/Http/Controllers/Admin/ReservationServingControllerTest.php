<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\User;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 12:00:00');
    $this->actingAs(User::factory()->attendant()->create());
});

test('reservation is served once and can be undone', function (): void {
    $reservation = Reservation::factory()->create(['date' => '2026-12-24']);

    $this->post(route('admin.reservations.serving.store', $reservation))->assertSessionHasNoErrors();
    $this->travel(5)->minutes();
    $this->post(route('admin.reservations.serving.store', $reservation))->assertSessionHasErrors('reservation');
    expect($reservation->fresh()->served_at->format('H:i'))->toBe('12:00');

    $this->post(route('admin.reservations.serving-reversal.store', $reservation))->assertSessionHasNoErrors();
    expect($reservation->fresh()->served_at)->toBeNull();
});

test('cancelled and future reservations cannot be served', function (): void {
    $cancelled = Reservation::factory()->cancelled()->create(['date' => '2026-12-24']);
    $future    = Reservation::factory()->create(['date' => '2026-12-25']);

    $this->post(route('admin.reservations.serving.store', $cancelled))->assertSessionHasErrors('reservation');
    $this->post(route('admin.reservations.serving.store', $future))->assertForbidden();
});
