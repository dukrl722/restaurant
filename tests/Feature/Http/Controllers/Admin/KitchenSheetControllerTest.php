<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 09:00:00');
    $this->actingAs(User::factory()->attendant()->create());
    $this->url = route('admin.kitchen-sheet.show', ['2026-12-24', 'lunch']);
});

test('sheet adds portions by time and lists notes', function (): void {
    $reserve = function (string $time, array $dishes, array $changes = []): void {
        $reservation = Reservation::factory()->create(['date' => '2026-12-24', 'time' => $time, 'quantity' => array_sum($dishes), ...$changes]);

        foreach ($dishes as $name => $quantity) {
            ReservationItem::factory()->for($reservation)->create(['dish_name' => $name, 'quantity' => $quantity]);
        }
    };
    $reserve('12:30', ['Peixe' => 1], ['notes' => 'sem lactose']);
    $reserve('12:00', ['Peixe' => 1, 'Carne' => 2], ['served_at' => now()]);
    $reserve('12:00', ['Peixe' => 1]);
    $reserve('12:00', ['Peixe' => 4], ['cancelled_at' => now(), 'notes' => 'cancelada']);
    $reserve('19:00', ['Peixe' => 4], ['meal' => 'dinner']);
    $reserve('12:00', ['Peixe' => 4], ['date' => '2026-12-25']);

    $this->get($this->url)->assertInertia(fn(Assert $page) => $page->where('total', 5)
        ->where('times', [['time' => '12:00', 'total' => 4], ['time' => '12:30', 'total' => 1]])
        ->where('dishes', [['name' => 'Carne', 'quantities' => [2, 0], 'total' => 2], ['name' => 'Peixe', 'quantities' => [2, 1], 'total' => 3]])
        ->has('notes', 1)->where('notes.0.notes', 'sem lactose'));
});

test('warning disappears after the last seating', function (): void {
    $this->get($this->url)->assertInertia(fn(Assert $page) => $page->whereNot('warning', null));
    $this->travelTo('2026-12-24 14:00:00');
    $this->get($this->url)->assertInertia(fn(Assert $page) => $page->where('warning', null));
});
