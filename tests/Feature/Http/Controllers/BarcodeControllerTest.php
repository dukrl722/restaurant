<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('people see their own code and only their active reservations of the day', function (): void {
    $this->travelTo('2026-12-24 12:00:00');
    $customer = User::factory()->create(['registration' => 'TC-10']);
    $today    = Reservation::factory()->for($customer)->create(['date' => '2026-12-24']);
    Reservation::factory()->for($customer)->cancelled()->create(['date' => '2026-12-24']);
    Reservation::factory()->for($customer)->create(['date' => '2026-12-25']);
    Reservation::factory()->create(['date' => '2026-12-24']);

    $this->actingAs($customer)->get(route('barcode.show'))->assertInertia(fn(Assert $page) => $page
        ->where('code', 'TC-10')->has('reservations', 1)->where('reservations.0.id', $today->id));
});
