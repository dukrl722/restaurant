<?php

declare(strict_types = 1);

use App\Models\CreditRequest;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-24 12:00:00');
    $this->assertBlocked = function (User $user, string $area): void {
        $item       = ReservationItem::factory()->for(Reservation::factory()->create(['date' => '2026-12-24']))->create();
        $parameters = [
            '{date}'   => '2026-12-24', '{date?}' => '2026-12-24', '{meal}' => 'lunch', '{meal?}' => 'lunch', '{item}' => $item->id, '{reservation}' => $item->reservation_id,
            '{credit}' => CreditRequest::factory()->create()->id, '{customer}' => $item->reservation->user_id, '{member}' => User::factory()->admin()->create()->id,
        ];
        $routes = collect(Route::getRoutes())->filter(fn($route): bool => in_array($area, $route->middleware(), true));
        expect($routes)->not->toBeEmpty();
        $this->actingAs($user);

        foreach ($routes as $route) {
            $this->call($route->methods()[0], '/' . strtr($route->uri(), $parameters))->assertForbidden();
        }
    };
});

test('attendant is blocked from every admin route', fn() => ($this->assertBlocked)(User::factory()->attendant()->create(), 'admin'));

test('customer is blocked from every admin route', fn() => ($this->assertBlocked)(User::factory()->create(), 'admin'));

test('customer is blocked from every staff route', fn() => ($this->assertBlocked)(User::factory()->create(), 'staff'));

test('staff is blocked from every customer route', fn() => ($this->assertBlocked)(User::factory()->admin()->create(), 'customer'));

test('attendant opens the reservations without money', function (): void {
    Reservation::factory()->create(['date' => '2026-12-24']);

    $this->actingAs(User::factory()->attendant()->create())->get(route('admin.reservations.index'))
        ->assertInertia(fn(Assert $page) => $page->where('canServe', true)->where('canCancel', false)->where('meals.0.total', 1)->where('meals.0.refund', null)->where('meals.0.reservations.0.refund', null));
});
