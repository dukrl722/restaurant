<?php

namespace Tests\Feature\Admin;

use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 11:00:00');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_menu_is_published_reordered_and_trimmed_keeping_ids(): void
    {
        $url = '/administracao/cardapio/2026-12-24/lunch';
        $this->put($url, ['dishes' => [['id' => null, 'name' => 'Frango', 'description' => 'Com arroz'], ['id' => null, 'name' => 'Lasanha', 'description' => null]]])->assertSessionHasNoErrors();
        [$chicken, $lasagna] = Dish::orderBy('position')->get();

        $this->put($url, ['dishes' => [['id' => $lasagna->id, 'name' => 'Lasanha de berinjela', 'description' => null], ['id' => null, 'name' => 'Peixe', 'description' => null]]])->assertSessionHasNoErrors();

        $this->assertModelMissing($chicken);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('Admin/Menu')
            ->has('dishes', 2)->where('dishes.0.id', $lasagna->id)->where('dishes.0.name', 'Lasanha de berinjela')->where('dishes.1.name', 'Peixe')
            ->has('days', 7)->where('days.0.date', '2026-12-21')->where('days.3.tag', 'Com cardápio')->where('editable', true));
        $this->get('/administracao/cardapio/2026-12-24/dinner')->assertInertia(fn (Assert $page) => $page->has('dishes', 0));
    }

    public function test_invalid_dishes_are_rejected(): void
    {
        $other = Dish::create(['date' => '2026-12-28', 'meal' => 'dinner', 'name' => 'Sopa']);
        $url = '/administracao/cardapio/2026-12-24/lunch';

        $this->put($url, ['dishes' => [['id' => null, 'name' => '']]])->assertSessionHasErrors('dishes.0.name');
        $this->put($url, ['dishes' => [['name' => 'Frango'], ['name' => 'frango']]])->assertSessionHasErrors('dishes.0.name');
        $this->put($url, ['dishes' => [['id' => $other->id, 'name' => 'Sopa']]])->assertSessionHasErrors('dishes.0.id');
        $this->assertDatabaseCount('dishes', 1);
    }

    public function test_copying_a_day_fills_only_empty_meals(): void
    {
        $dish = fn (string $date, string $meal, string $name, int $position = 0) => Dish::create(['date' => $date, 'meal' => $meal, 'name' => $name, 'description' => 'Com arroz', 'position' => $position]);
        $dish('2026-12-16', 'lunch', 'Peixe', 1);
        $dish('2026-12-16', 'lunch', 'Frango', 0);
        $dish('2026-12-16', 'dinner', 'Sopa');
        $dish('2026-12-24', 'dinner', 'Risoto');
        $url = '/administracao/cardapio/2026-12-24/copiar';

        $this->post($url, ['scope' => 'day', 'from' => '2026-12-16'])->assertSessionHas('status', 'Cardápio copiado para 1 refeição.');
        $this->assertSame(['Frango', 'Peixe'], Dish::where('date', '2026-12-24')->where('meal', 'lunch')->orderBy('position')->pluck('name')->all());
        $this->assertSame(['Risoto'], Dish::where('date', '2026-12-24')->where('meal', 'dinner')->pluck('name')->all());
        $this->assertDatabaseHas('dishes', ['date' => '2026-12-24', 'name' => 'Frango', 'description' => 'Com arroz']);

        foreach (['2026-12-16', '2026-12-24', '2026-12-01', 'errado'] as $from) {
            $this->post($url, ['scope' => 'day', 'from' => $from])->assertSessionHasErrors('from');
        }
        $this->post($url, ['scope' => 'tudo', 'from' => '2026-12-16'])->assertSessionHasErrors('scope');
        $this->post('/administracao/cardapio/2026-12-22/copiar', ['scope' => 'day', 'from' => '2026-12-16'])->assertForbidden();
        $this->assertDatabaseCount('dishes', 6);

        $this->actingAs(User::factory()->create())->post($url, ['scope' => 'day', 'from' => '2026-12-16'])->assertForbidden();
    }

    public function test_copying_a_week_skips_past_and_closed_days(): void
    {
        // Semana de origem: segunda 14/12 a domingo 20/12.
        foreach (['2026-12-14', '2026-12-17', '2026-12-18', '2026-12-20', '2026-12-21'] as $date) {
            Dish::create(['date' => $date, 'meal' => 'lunch', 'name' => "Prato {$date}"]);
        }
        $this->put('/administracao/dias/2026-12-25', ['closed' => true]);

        $this->post('/administracao/cardapio/2026-12-23/copiar', ['scope' => 'week', 'from' => '2026-12-16'])->assertSessionHas('status', 'Cardápio copiado para 2 refeições.');
        $this->assertSame(
            ['2026-12-24' => 'Prato 2026-12-17', '2026-12-27' => 'Prato 2026-12-20'],
            Dish::where('date', '>=', '2026-12-22')->orderBy('date')->get()->mapWithKeys(fn (Dish $d) => [$d->date->toDateString() => $d->name])->all(),
        );

        $this->post('/administracao/cardapio/2026-12-23/copiar', ['scope' => 'week', 'from' => '2026-12-21'])->assertSessionHasErrors('from');
    }

    public function test_past_and_impossible_dates(): void
    {
        $this->get('/administracao/cardapio/2026-12-22/lunch')->assertInertia(fn (Assert $page) => $page->where('editable', false));
        $this->put('/administracao/cardapio/2026-12-22/lunch', ['dishes' => []])->assertForbidden();
        $this->put('/administracao/dias/2026-12-22', ['closed' => true])->assertForbidden();
        $this->get('/administracao/cardapio/2026-02-31/lunch')->assertNotFound();
        $this->get('/administracao/cardapio/2026-12-24/breakfast')->assertNotFound();
        $this->get('/administracao/cardapio')->assertInertia(fn (Assert $page) => $page->where('date', '2026-12-23'));
    }

    public function test_day_can_be_closed_and_reopened(): void
    {
        foreach ([true, true, false] as $closed) {
            $this->put('/administracao/dias/2026-12-25', ['closed' => $closed])->assertSessionHasNoErrors();
            $this->get('/administracao/cardapio/2026-12-25/lunch')->assertInertia(fn (Assert $page) => $page->where('closed', $closed));
        }
    }

    public function test_prices_deadlines_and_late_fee_are_saved(): void
    {
        $slots = [['time' => '12:00', 'seats' => 10], ['time' => '12:45', 'seats' => 5]];
        $data = ['alerts' => ['low_balance' => '40', 'reminder_hours' => 3], 'meals' => ['lunch' => ['price' => '23,90', 'deadline' => '09:30', 'late_fee' => '0', 'slots' => $slots], 'dinner' => ['price' => '28', 'deadline' => '15:00', 'late_fee' => '7,5', 'slots' => [['time' => '19:00', 'seats' => 8]]]]];
        $this->put('/administracao/precos', $data)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('meal_settings', ['meal' => 'lunch', 'price_cents' => 2390, 'deadline' => '09:30', 'late_fee_cents' => 0]);
        $this->assertDatabaseHas('alert_settings', ['low_balance_cents' => 4000, 'reminder_hours' => 3]);
        $this->assertDatabaseHas('meal_settings', ['meal' => 'dinner', 'price_cents' => 2800, 'late_fee_cents' => 750]);
        $this->get('/administracao/precos')->assertInertia(fn (Assert $page) => $page->where('meals.0.price', '23,90')->where('meals.1.late_fee', '7,50'));

        $this->assertSame(['12:00' => 10, '12:45' => 5], TimeSlot::where('meal', 'lunch')->orderBy('time')->pluck('seats', 'time')->all());

        foreach (['slots' => [], 'price' => '0,00', 'deadline' => '25:00', 'late_fee' => '-1'] as $field => $value) {
            $bad = $data;
            $bad['meals']['lunch'][$field] = $value;
            $this->put('/administracao/precos', $bad)->assertSessionHasErrors("meals.lunch.{$field}");
        }
        $this->assertSame(2390, MealSetting::firstWhere('meal', 'lunch')->price_cents);
    }
}
