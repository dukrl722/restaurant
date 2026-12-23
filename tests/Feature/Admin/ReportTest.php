<?php

namespace Tests\Feature\Admin;

use App\Enums\EntryType;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/administracao/relatorios';

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 11:00:00');
        $this->customer = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
    }

    /** @param array<string, int> $dishes */
    private function sale(string $date, string $meal, array $dishes, int $price = 2000, int $late = 0, bool $cancelled = false): void
    {
        $quantity = array_sum($dishes);
        $reservation = Reservation::create([
            'user_id' => $this->customer->id, 'date' => $date, 'meal' => $meal, 'time' => '12:00', 'quantity' => $quantity,
            'unit_price_cents' => $price, 'late_fee_cents' => $late, 'total_cents' => ($price + $late) * $quantity, 'cancelled_at' => $cancelled ? now() : null,
        ]);
        foreach ($dishes as $name => $count) {
            $reservation->items()->create(['dish_name' => $name, 'quantity' => $count]);
        }
    }

    public function test_totals_series_and_dishes_respect_the_period_and_ignore_cancellations(): void
    {
        $this->sale('2026-12-01', 'lunch', ['Frango' => 2, 'Peixe' => 1]);
        $this->sale('2026-12-01', 'dinner', ['Sopa' => 1], 2600, 800);
        $this->sale('2026-12-23', 'lunch', ['Peixe' => 3]);
        $this->sale('2026-12-23', 'lunch', ['Frango' => 4], cancelled: true);
        $this->sale('2026-11-30', 'lunch', ['Frango' => 4]);
        $this->sale('2026-12-24', 'lunch', ['Frango' => 4]);

        Reservation::where('date', '2026-12-01')->where('meal', 'dinner')->update(['served_at' => now()]);

        $this->get(self::URL)->assertInertia(fn (Assert $page) => $page->component('Admin/Reports')->where('totals.notCollected', 3)
            ->where('from', '2026-12-01')->where('to', '2026-12-23')->where('grouping', 'day')
            ->where('totals.meals', 7)->where('totals.revenue', 15400)->where('totals.lateFees', 800)->where('totals.cancelled', 4)
            ->has('series', 23)->where('series.0', ['key' => '2026-12-01', 'short' => '01/12', 'label' => 'ter 01/12', 'lunch' => 3, 'dinner' => 1, 'revenue' => 9400])
            ->where('series.1.lunch', 0)->where('series.22.lunch', 3)
            ->where('dishes', [['name' => 'Peixe', 'quantity' => 4], ['name' => 'Frango', 'quantity' => 2], ['name' => 'Sopa', 'quantity' => 1]]));
    }

    public function test_credits_count_on_the_day_they_were_added(): void
    {
        $wallet = app(Wallet::class);
        foreach (['2026-11-30 23:59:59' => 1000, '2026-12-01 00:00:00' => 5000, '2026-12-10 23:59:59' => 3000, '2026-12-11 00:00:00' => 700] as $time => $cents) {
            $this->travelTo($time);
            $wallet->post($this->customer, EntryType::Credit, $cents, 'Créditos adicionados');
        }
        $this->travelTo('2026-12-05 10:00:00');
        $wallet->post($this->customer, EntryType::Adjustment, -200, 'Créditos retirados');
        $wallet->post($this->customer, EntryType::Refund, 400, 'Reserva cancelada');

        $this->get(self::URL.'?de=2026-12-01&ate=2026-12-10')->assertInertia(fn (Assert $page) => $page
            ->where('totals.credits', 8000)->where('totals.creditEntries', 2)->where('totals.withdrawn', 200)->where('totals.openBalance', 9900));
    }

    public function test_long_periods_are_grouped_by_month(): void
    {
        $this->sale('2026-01-31', 'lunch', ['Frango' => 1]);
        $this->sale('2026-02-01', 'dinner', ['Sopa' => 2]);

        $this->get(self::URL.'?de=2026-01-31&ate=2026-04-15')->assertInertia(fn (Assert $page) => $page->where('grouping', 'month')
            ->has('series', 4)->where('series.0.lunch', 1)->where('series.1.dinner', 2)->where('series.1.label', 'fevereiro de 2026')->where('series.3.key', '2026-04'));
    }

    public function test_invalid_periods_and_access(): void
    {
        $this->get(self::URL.'?de=2026-12-10&ate=2026-12-01')->assertSessionHasErrors('ate');
        $this->get(self::URL.'?de=2025-01-01&ate=2026-12-01')->assertSessionHasErrors('ate');
        $this->get(self::URL.'?de=ontem&ate=2026-12-01')->assertSessionHasErrors('de');
        $this->get(self::URL.'?de=2026-12-01')->assertSessionHasErrors('ate');
        $this->get(self::URL.'?de=2026-01-01&ate=2026-12-31')->assertOk();

        $this->actingAs($this->customer)->get(self::URL)->assertForbidden();
    }
}
