<?php

declare(strict_types = 1);

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Notifications\DeadlineReminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    $this->travelTo('2026-12-24 09:00:00');
    Dish::factory()->create(['date' => '2026-12-24']);
    $this->target = User::factory()->wantingReminder()->create();
    $this->remind = fn() => $this->artisan('reservations:remind')->assertSuccessful();
});

test('reminder goes once and only to active customers who asked and have not booked', function (): void {
    $others = [
        User::factory()->create(),
        User::factory()->wantingReminder()->inactive()->create(),
        User::factory()->wantingReminder()->admin()->create(),
        Reservation::factory()->for(User::factory()->wantingReminder())->create(['date' => '2026-12-24'])->user,
        Reservation::factory()->cancelled()->for(User::factory()->wantingReminder())->create(['date' => '2026-12-24'])->user,
    ];

    ($this->remind)();
    ($this->remind)();

    Notification::assertSentToTimes($this->target, DeadlineReminder::class, 1);
    Notification::assertNotSentTo($others, DeadlineReminder::class);
});

test('reminder is not sent outside the window', function (): void {
    foreach (['07:59:00', '10:00:00', '15:00:00'] as $time) {
        $this->travelTo("2026-12-24 {$time}");
        ($this->remind)();
    }

    Notification::assertNothingSent();
});

test('reminder is not sent when the day is closed', function (): void {
    DB::table('closed_days')->insert(['date' => '2026-12-24']);
    ($this->remind)();
    Notification::assertNothingSent();
});

test('reminder is not sent when there are no seats or no menu', function (): void {
    TimeSlot::query()->where('meal', 'lunch')->update(['seats' => 0]);
    ($this->remind)();
    $this->travelTo('2026-12-25 09:00:00');
    ($this->remind)();
    Notification::assertNothingSent();
});

test('a delayed reminder is dropped after the deadline', function (): void {
    $reminder = new DeadlineReminder('2026-12-24', Meal::Lunch);
    expect($reminder->shouldSend($this->target, 'mail'))->toBeTrue();

    $this->travelTo('2026-12-24 10:01:00');
    expect($reminder->shouldSend($this->target, 'mail'))->toBeFalse();
});
