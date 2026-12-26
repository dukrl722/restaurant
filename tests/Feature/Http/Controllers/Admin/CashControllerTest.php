<?php

declare(strict_types = 1);

use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Models\BalanceEntry;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-23 18:00:00');
    $this->actingAs(User::factory()->admin()->create());
});

test('the day adds up by payment method, less what was withdrawn', function (): void {
    foreach ([[PaymentMethod::Cash, 5000], [PaymentMethod::Cash, 3000], [PaymentMethod::Pix, 2000], [PaymentMethod::None, 700], [null, 900]] as [$method, $amount]) {
        BalanceEntry::factory()->create(['payment_method' => $method, 'amount_cents' => $amount]);
    }

    BalanceEntry::factory()->withdrawal()->create(['payment_method' => PaymentMethod::Cash, 'amount_cents' => -1000]);
    BalanceEntry::factory()->create(['type' => EntryType::Refund, 'amount_cents' => 2200]);
    BalanceEntry::factory()->create(['type' => EntryType::Reservation, 'amount_cents' => -2200]);
    BalanceEntry::factory()->create(['payment_method' => PaymentMethod::Card, 'created_at' => '2026-12-22 23:59:59']);

    $this->get(route('admin.cash.show'))->assertInertia(fn(Assert $page) => $page
        ->where('methods', fn($methods): bool => collect($methods)->pluck('net', 'key')->all() === ['pix' => 2000, 'cash' => 7000, 'card' => 0])
        ->where('methods.1.added', 8000)->where('methods.1.withdrawn', -1000)
        ->where('total.net', 9000)
        ->where('outside', fn($rows): bool => collect($rows)->pluck('net', 'key')->all() === ['none' => 700, 'unknown' => 900])
        ->has('entries', 6));

    $this->get(route('admin.cash.show', ['date' => '2026-12-22']))->assertInertia(fn(Assert $page) => $page
        ->where('total.net', 5000)->has('entries', 1)->has('outside', 0));
});

test('attendants do not see the cash', function (): void {
    $this->actingAs(User::factory()->attendant()->create())->get(route('admin.cash.show'))->assertForbidden();
});
