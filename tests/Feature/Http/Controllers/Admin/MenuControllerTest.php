<?php

declare(strict_types = 1);

use App\Models\Dish;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo('2026-12-23 11:00:00');
    $this->actingAs(User::factory()->admin()->create());
    $this->url = route('admin.menu.update', ['2026-12-24', 'lunch']);
});

test('menu is published, reordered and trimmed keeping ids', function (): void {
    $this->put($this->url, ['dishes' => [['id' => null, 'name' => 'Frango', 'description' => 'Com arroz'], ['id' => null, 'name' => 'Lasanha', 'description' => null]]])->assertSessionHasNoErrors();
    [$chicken, $lasagna] = Dish::query()->orderBy('position')->get();

    $this->put($this->url, ['dishes' => [['id' => $lasagna->id, 'name' => 'Lasanha de berinjela'], ['id' => null, 'name' => 'Peixe']]])->assertSessionHasNoErrors();

    $this->assertModelMissing($chicken);
    $this->get(route('admin.menu.edit', ['2026-12-24', 'lunch']))->assertInertia(fn(Assert $page) => $page
        ->has('dishes', 2)->where('dishes.0.id', $lasagna->id)->where('dishes.0.name', 'Lasanha de berinjela')->has('days', 7)->where('days.0.date', '2026-12-21')->where('editable', true));
    $this->get(route('admin.menu.edit', ['2026-12-24', 'dinner']))->assertInertia(fn(Assert $page) => $page->has('dishes', 0));
});

test('invalid dishes are rejected', function (): void {
    $other = Dish::factory()->dinner()->create(['date' => '2026-12-28']);

    $this->put($this->url, ['dishes' => [['id' => null, 'name' => '']]])->assertSessionHasErrors('dishes.0.name');
    $this->put($this->url, ['dishes' => [['name' => 'Frango'], ['name' => 'frango']]])->assertSessionHasErrors('dishes.0.name');
    $this->put($this->url, ['dishes' => [['id' => $other->id, 'name' => 'Sopa']]])->assertSessionHasErrors('dishes.0.id');
    $this->assertDatabaseCount('dishes', 1);
});

test('dishes with reservations keep their name and stay on the menu', function (): void {
    $dish = Dish::factory()->create(['date' => '2026-12-24', 'name' => 'Peixe']);
    ReservationItem::factory()->for(Reservation::factory()->create(['date' => '2026-12-24']))->create(['dish_id' => $dish->id]);

    $this->put($this->url, ['dishes' => []])->assertSessionHasErrors('dishes');
    $this->put($this->url, ['dishes' => [['id' => $dish->id, 'name' => 'Outro prato']]])->assertSessionHasErrors('dishes');
    $this->put($this->url, ['dishes' => [['id' => $dish->id, 'name' => 'Peixe', 'description' => 'Com arroz']]])->assertSessionHasNoErrors();
    expect($dish->fresh()->description)->toBe('Com arroz');
});

test('past days are read only and impossible dates do not exist', function (): void {
    $this->get(route('admin.menu.edit', ['2026-12-22', 'lunch']))->assertInertia(fn(Assert $page) => $page->where('editable', false));
    $this->put(route('admin.menu.update', ['2026-12-22', 'lunch']), ['dishes' => []])->assertForbidden();
    $this->get('/administracao/cardapio/2026-02-31/lunch')->assertNotFound();
    $this->get('/administracao/cardapio/amanha/lunch')->assertNotFound();
});
