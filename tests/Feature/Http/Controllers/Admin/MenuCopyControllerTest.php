<?php

declare(strict_types = 1);

use App\Models\Dish;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->travelTo('2026-12-23 11:00:00');
    $this->actingAs(User::factory()->admin()->create());
});

test('copying a day fills only empty meals', function (): void {
    Dish::factory()->create(['date' => '2026-12-16', 'name' => 'Peixe', 'position' => 1]);
    Dish::factory()->create(['date' => '2026-12-16', 'name' => 'Frango', 'description' => 'Com arroz', 'position' => 0]);
    Dish::factory()->dinner()->create(['date' => '2026-12-16', 'name' => 'Sopa']);
    Dish::factory()->dinner()->create(['date' => '2026-12-24', 'name' => 'Risoto']);

    $this->post(route('admin.menu.copies.store', '2026-12-24'), ['scope' => 'day', 'from' => '2026-12-16'])->assertSessionHasNoErrors();

    $copied = Dish::query()->where('date', '2026-12-24')->orderBy('meal')->orderBy('position')->get();
    expect($copied->pluck('name')->sort()->values()->all())->toBe(['Frango', 'Peixe', 'Risoto'])
        ->and($copied->firstWhere('name', 'Frango')->description)->toBe('Com arroz')
        ->and($copied->firstWhere('name', 'Peixe')->position)->toBe(1);
});

test('nothing to copy, the same day, invalid input and past days are rejected', function (): void {
    Dish::factory()->create(['date' => '2026-12-16']);
    Dish::factory()->create(['date' => '2026-12-24']);
    $url = route('admin.menu.copies.store', '2026-12-24');

    foreach (['2026-12-16', '2026-12-24', '2026-12-01', 'errado'] as $from) {
        $this->post($url, ['scope' => 'day', 'from' => $from])->assertSessionHasErrors('from');
    }

    $this->post($url, ['scope' => 'tudo', 'from' => '2026-12-16'])->assertSessionHasErrors('scope');
    $this->post(route('admin.menu.copies.store', '2026-12-22'), ['scope' => 'day', 'from' => '2026-12-16'])->assertForbidden();
    $this->assertDatabaseCount('dishes', 2);
});

test('copying a week skips past, closed and filled days', function (): void {
    foreach (['2026-12-14', '2026-12-17', '2026-12-18', '2026-12-20', '2026-12-21'] as $date) {
        Dish::factory()->create(['date' => $date, 'name' => "Prato {$date}"]);
    }

    DB::table('closed_days')->insert(['date' => '2026-12-25']);
    $this->post(route('admin.menu.copies.store', '2026-12-23'), ['scope' => 'week', 'from' => '2026-12-16'])->assertSessionHasNoErrors();

    expect(Dish::query()->where('date', '>=', '2026-12-22')->orderBy('date')->get()->mapWithKeys(fn(Dish $dish): array => [$dish->date->toDateString() => $dish->name])->all())
        ->toBe(['2026-12-24' => 'Prato 2026-12-17', '2026-12-27' => 'Prato 2026-12-20']);
});
