<?php

declare(strict_types = 1);

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-23 11:00:00');
    $this->actingAs(User::factory()->admin()->create());
    $this->sale = function (string $date, string $dish, int $quantity, array $changes = [], array $item = []): void {
        $reservation = Reservation::factory()->create(['date' => $date, 'quantity' => $quantity, 'total_cents' => 2000 * $quantity, ...$changes]);
        ReservationItem::factory()->for($reservation)->create(['dish_name' => $dish, 'quantity' => $quantity, ...$item]);
    };
});

test('totals, series and dishes respect the period and ignore cancellations', function (): void {
    ($this->sale)('2026-12-01', 'Frango', 2);
    ($this->sale)('2026-12-01', 'Sopa', 1, ['meal' => 'dinner', 'late_fee_cents' => 800, 'served_at' => now()]);
    ($this->sale)('2026-12-23', 'Peixe', 3);
    ($this->sale)('2026-12-23', 'Frango', 4, ['cancelled_at' => now()]);
    ($this->sale)('2026-11-30', 'Frango', 4);
    ($this->sale)('2026-12-24', 'Frango', 4);

    $this->get(route('admin.reports.index'))->assertInertia(fn(Assert $page) => $page
        ->where('from', '2026-12-01')->where('to', '2026-12-23')->where('grouping', 'day')
        ->where('totals.meals', 6)->where('totals.revenue', 12000)->where('totals.lateFees', 800)->where('totals.cancelled', 4)->where('totals.notCollected', 2)
        ->has('series', 23)->where('series.0.lunch', 2)->where('series.0.dinner', 1)->where('series.0.revenue', 6000)->where('series.1.lunch', 0)->where('series.22.lunch', 3)
        ->where('dishes', [['name' => 'Peixe', 'quantity' => 3], ['name' => 'Frango', 'quantity' => 2], ['name' => 'Sopa', 'quantity' => 1]]));
});

test('credits count on the day they were added', function (): void {
    foreach (['2026-11-30 23:59:59' => 1000, '2026-12-01 00:00:00' => 5000, '2026-12-10 23:59:59' => 3000, '2026-12-11 00:00:00' => 700] as $time => $cents) {
        BalanceEntry::factory()->create(['amount_cents' => $cents, 'created_at' => $time]);
    }

    BalanceEntry::factory()->withdrawal()->create(['amount_cents' => -200, 'created_at' => '2026-12-05 10:00:00']);
    BalanceEntry::factory()->create(['type' => EntryType::Refund, 'created_at' => '2026-12-05 10:00:00']);

    $this->get(route('admin.reports.index', ['from' => '2026-12-01', 'to' => '2026-12-10']))->assertInertia(fn(Assert $page) => $page
        ->where('totals.credits', 8000)->where('totals.creditEntries', 2)->where('totals.withdrawn', 200));
});

test('long periods are grouped by month', function (): void {
    ($this->sale)('2026-01-31', 'Frango', 1);
    ($this->sale)('2026-02-01', 'Sopa', 2, ['meal' => 'dinner']);

    $this->get(route('admin.reports.index', ['from' => '2026-01-31', 'to' => '2026-04-15']))->assertInertia(fn(Assert $page) => $page
        ->where('grouping', 'month')->has('series', 4)->where('series.0.lunch', 1)->where('series.1.dinner', 2)->where('series.3.key', '2026-04'));
});

test('ratings show averages and comments without names', function (): void {
    $served = ['served_at' => now()];
    ($this->sale)('2026-12-23', 'Peixe', 1, $served, ['rating' => 5, 'comment' => 'Voltaria a pedir']);
    ($this->sale)('2026-12-23', 'Peixe', 1, $served, ['rating' => 4]);
    ($this->sale)('2026-11-30', 'Peixe', 1, $served, ['rating' => 1, 'comment' => 'Outro mês']);
    ($this->sale)('2026-12-23', 'Peixe', 1, ['cancelled_at' => now(), ...$served], ['rating' => 1, 'comment' => 'Cancelada']);

    $this->get(route('admin.reports.index'))->assertInertia(fn(Assert $page) => $page
        ->where('ratings', [['name' => 'Peixe', 'average' => 4.5, 'count' => 2]])
        ->where('comments', [['dish' => 'Peixe', 'rating' => 5, 'comment' => 'Voltaria a pedir']]));
});

test('invalid periods are rejected', function (): void {
    $period = fn(?string $from, ?string $to): TestResponse => $this->get(route('admin.reports.index', array_filter(['from' => $from, 'to' => $to])));

    $period('2026-12-10', '2026-12-01')->assertSessionHasErrors('to');
    $period('2025-01-01', '2026-12-01')->assertSessionHasErrors('to');
    $period('ontem', '2026-12-01')->assertSessionHasErrors('from');
    $period('2026-12-01', null)->assertSessionHasErrors('to');
    $period('2026-01-01', '2026-12-31')->assertSessionHasNoErrors();
});
