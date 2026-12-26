<?php

declare(strict_types = 1);

use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-23 13:00:00');
    $this->customer = User::factory()->create();
    $this->actingAs($this->customer);
    $this->item = fn(array $changes = []): ReservationItem => ReservationItem::factory()
        ->for(Reservation::factory()->served()->for($this->customer)->create(['date' => '2026-12-23', ...$changes]))->create();
});

test('customer rates and changes the rating for seven days', function (): void {
    $item = ($this->item)();
    $url  = route('ratings.update', $item);
    $this->get(route('history.index'))->assertInertia(fn(Assert $page) => $page->has('ratings', 1)->where('ratings.0.id', $item->id));

    $this->put($url, ['rating' => 5, 'comment' => 'Muito bom', 'dish_name' => 'Outro'])->assertSessionHasNoErrors();
    $this->travel(7)->days();
    $this->put($url, ['rating' => 2])->assertSessionHasNoErrors();
    expect($item->fresh()->only('dish_name', 'rating', 'comment'))->toBe(['dish_name' => $item->dish_name, 'rating' => 2, 'comment' => null]);

    $this->travel(1)->seconds();
    $this->put($url, ['rating' => 4])->assertSessionHasErrors('rating');
    $this->get(route('history.index'))->assertInertia(fn(Assert $page) => $page->has('ratings', 0));
    expect($item->fresh()->rating)->toBe(2);
});

test('meals not served or cancelled cannot be rated', function (): void {
    foreach ([['served_at' => null], ['cancelled_at' => now()]] as $changes) {
        $this->put(route('ratings.update', ($this->item)($changes)), ['rating' => 5])->assertSessionHasErrors('rating');
    }
});

test('invalid ratings are rejected', function (): void {
    $url = route('ratings.update', ($this->item)());

    foreach ([null, 0, 6, 3.5, 'ótimo'] as $rating) {
        $this->put($url, ['rating' => $rating])->assertSessionHasErrors('rating');
    }

    $this->put($url, ['rating' => 5, 'comment' => str_repeat('a', 501)])->assertSessionHasErrors('comment');
});

test('nobody rates the meal of someone else', function (): void {
    $item = ($this->item)();

    $this->flushSession()->actingAs(User::factory()->create())->put(route('ratings.update', $item), ['rating' => 1])->assertNotFound();
    expect($item->fresh()->rating)->toBeNull();
});
