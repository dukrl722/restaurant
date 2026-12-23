<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\User;

beforeEach(function (): void {
    $this->travelTo('2026-12-23 11:00:00');
    $this->actingAs(User::factory()->admin()->create());
});

test('day is closed and reopened, and repeating is harmless', function (): void {
    $this->post(route('admin.days.closing.store', '2026-12-25'))->assertSessionHasNoErrors();
    $this->post(route('admin.days.closing.store', '2026-12-25'))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('closed_days', 1);

    $this->post(route('admin.days.reopening.store', '2026-12-25'))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('closed_days', 0);
});

test('days with reservations and past days cannot be closed', function (): void {
    Reservation::factory()->create(['date' => '2026-12-25']);

    $this->post(route('admin.days.closing.store', '2026-12-25'))->assertSessionHasErrors('day');
    $this->post(route('admin.days.closing.store', '2026-12-22'))->assertForbidden();
    $this->assertDatabaseCount('closed_days', 0);
});
