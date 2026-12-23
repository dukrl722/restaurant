<?php

namespace Tests\Feature\Admin;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KitchenSheetTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/administracao/reservas/2026-12-24/lunch/cozinha';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 09:00:00');
        $this->actingAs(User::factory()->attendant()->create());
    }

    /** @param array<string, int> $dishes */
    private function reservation(string $time, array $dishes, array $changes = []): void
    {
        Reservation::create([...['user_id' => User::factory()->create(['name' => 'Ana'])->id, 'date' => '2026-12-24', 'meal' => 'lunch', 'time' => $time, 'quantity' => array_sum($dishes), 'unit_price_cents' => 2200, 'late_fee_cents' => 0, 'total_cents' => 2200], ...$changes])
            ->items()->createMany(collect($dishes)->map(fn (int $q, string $name) => ['dish_name' => $name, 'quantity' => $q])->values()->all());
    }

    public function test_sheet_adds_portions_by_time_and_lists_notes(): void
    {
        $this->reservation('12:30', ['Peixe' => 1], ['notes' => 'sem lactose']);
        $this->reservation('12:00', ['Peixe' => 1, 'Carne' => 2], ['served_at' => now()]);
        $this->reservation('12:00', ['Peixe' => 1]);
        $this->reservation('12:00', ['Peixe' => 4], ['cancelled_at' => now(), 'notes' => 'cancelada']);
        $this->reservation('19:00', ['Peixe' => 4], ['meal' => 'dinner']);
        $this->reservation('12:00', ['Peixe' => 4], ['date' => '2026-12-25']);

        $this->get(self::URL)->assertInertia(fn (Assert $page) => $page->component('Admin/KitchenSheet')
            ->where('title', 'Almoço, quinta-feira, 24 de dezembro')->where('total', 5)
            ->where('times', [['time' => '12:00', 'total' => 4], ['time' => '12:30', 'total' => 1]])
            ->where('dishes', [['name' => 'Carne', 'quantities' => [2, 0], 'total' => 2], ['name' => 'Peixe', 'quantities' => [2, 1], 'total' => 3]])
            ->has('notes', 1)->where('notes.0.notes', 'sem lactose')->where('notes.0.items', '1× Peixe')->missing('notes.0.total'));
    }

    public function test_warning_follows_the_deadline(): void
    {
        foreach (['09:00' => 'Os números ainda podem mudar: o prazo vai até as 10:00 do dia.', '10:01' => 'O prazo já passou, mas ainda podem entrar reservas fora do prazo.', '14:00' => null] as $time => $warning) {
            $this->travelTo("2026-12-24 {$time}:00");
            $this->get(self::URL)->assertInertia(fn (Assert $page) => $page->where('warning', $warning)->where('total', 0));
        }
    }

    public function test_only_staff_sees_valid_sheets(): void
    {
        $this->get('/administracao/reservas/2026-02-31/lunch/cozinha')->assertNotFound();
        $this->get('/administracao/reservas/2026-12-24/brunch/cozinha')->assertNotFound();
        $this->flushSession()->actingAs(User::factory()->admin()->create())->get(self::URL)->assertOk();
        $this->flushSession()->actingAs(User::factory()->create())->get(self::URL)->assertForbidden();
    }
}
