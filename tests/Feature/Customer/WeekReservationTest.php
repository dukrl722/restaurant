<?php

namespace Tests\Feature\Customer;

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeekReservationTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/reservas/semana';

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 09:00:00');
        foreach (['2026-12-24', '2026-12-28', '2026-12-29'] as $date) {
            Dish::create(['date' => $date, 'meal' => 'lunch', 'name' => "Almoço {$date}"]);
            Dish::create(['date' => $date, 'meal' => 'dinner', 'name' => "Janta {$date}"]);
        }
        $this->customer = $this->customerWith(10000);
        $this->actingAs($this->customer);
    }

    private function customerWith(int $cents): User
    {
        $user = User::factory()->create();
        app(Wallet::class)->post($user, EntryType::Credit, $cents, 'Créditos adicionados');

        return $user;
    }

    private function order(string $date, string $meal = 'lunch', array $changes = []): array
    {
        return [...['date' => $date, 'meal' => $meal, 'time' => $meal === 'lunch' ? '12:00' : '19:00', 'dish_id' => Dish::where('date', $date)->where('meal', $meal)->value('id')], ...$changes];
    }

    /** @param array<int, array<string, mixed>> $orders */
    private function assertRejected(array $orders, int $total, array $keys): void
    {
        $before = [$this->customer->fresh()->balance_cents, Reservation::count(), BalanceEntry::count()];
        $this->post(self::URL, ['orders' => $orders, 'total' => $total])->assertSessionHasErrors($keys);
        $this->assertSame($before, [$this->customer->fresh()->balance_cents, Reservation::count(), BalanceEntry::count()]);
    }

    public function test_several_days_and_meals_are_booked_together(): void
    {
        $this->post(self::URL, ['orders' => [$this->order('2026-12-28', 'dinner'), $this->order('2026-12-24'), $this->order('2026-12-28')], 'total' => 7000, 'notes' => 'sem lactose'])
            ->assertRedirect('/reservar')->assertSessionHas('status', '3 reservas confirmadas. O valor foi descontado do seu saldo.');

        $this->assertSame(3000, $this->customer->fresh()->balance_cents);
        $this->assertSame([-2600, -2200, -2200], BalanceEntry::where('type', 'reservation')->orderBy('id')->pluck('amount_cents')->all());
        $this->assertSame([7400, 5200, 3000], BalanceEntry::where('type', 'reservation')->orderBy('id')->pluck('balance_after_cents')->all());
        $this->assertSame(3, Reservation::where('notes', 'sem lactose')->count());

        // Cada dia é uma reserva independente.
        $this->delete('/reservas/'.Reservation::where('date', '2026-12-24')->value('id'))->assertSessionHasNoErrors();
        $this->assertSame([5200, 2], [$this->customer->fresh()->balance_cents, Reservation::active()->count()]);
    }

    public function test_late_days_cost_more_only_for_themselves(): void
    {
        $this->travelTo('2026-12-24 10:30:00');
        $orders = [$this->order('2026-12-24'), $this->order('2026-12-28')];

        $this->assertRejected($orders, 4400, ['reservation']);
        $this->post(self::URL, ['orders' => $orders, 'total' => 5200])->assertSessionHasNoErrors();
        $this->assertSame([800, 0], Reservation::orderBy('date')->pluck('late_fee_cents')->all());
    }

    public function test_one_problem_blocks_everything_and_points_to_the_day(): void
    {
        TimeSlot::where('meal', 'lunch')->where('time', '12:00')->update(['seats' => 1]);
        $this->actingAs($this->customerWith(5000))->post(self::URL, ['orders' => [$this->order('2026-12-28')], 'total' => 2200])->assertSessionHasNoErrors();
        DB::table('closed_days')->insert(['date' => '2026-12-29']);
        $this->actingAs($this->customer);

        $orders = [$this->order('2026-12-24'), $this->order('2026-12-28'), $this->order('2026-12-29')];
        $this->assertRejected($orders, 6600, ['orders.1' => 'Não há vagas suficientes neste horário.', 'orders.2' => 'O restaurante está fechado neste dia.']);
    }

    public function test_other_rejections_change_nothing(): void
    {
        $this->assertRejected([$this->order('2026-12-24'), $this->order('2026-12-24', changes: ['time' => '12:30'])], 4400, ['orders.1']);
        $this->assertRejected([$this->order('2026-12-24', changes: ['dish_id' => Dish::where('date', '2026-12-28')->value('id')])], 2200, ['orders.0']);
        $this->assertRejected([], 0, ['orders']);

        $all = collect(['2026-12-24', '2026-12-28', '2026-12-29'])->flatMap(fn (string $d) => [$this->order($d), $this->order($d, 'dinner')])->all();
        $this->assertRejected($all, 14400, ['balance' => 'Saldo insuficiente. Faltam R$ 44,00.']);

        $this->post(self::URL, ['orders' => [$this->order('2026-12-24')], 'total' => 2200])->assertSessionHas('status', 'Reserva confirmada. O valor foi descontado do seu saldo.');
        $this->assertRejected([$this->order('2026-12-28'), $this->order('2026-12-24')], 4400, ['orders.1' => 'Você já tem reserva para esta refeição.']);
    }

    public function test_page_lists_open_days_only_for_customers(): void
    {
        DB::table('closed_days')->insert(['date' => '2026-12-28']);
        $this->post(self::URL, ['orders' => [$this->order('2026-12-24')], 'total' => 2200]);

        $this->get('/reservar/semana')->assertInertia(fn (Assert $page) => $page->component('ReservationsWeek')->has('days', 2)
            ->where('days.0.label', 'qui 24/12')->where('days.0.meals.0.reserved', true)->where('days.0.meals.0.slots.1.left', 29)
            ->where('days.1.date', '2026-12-29')->where('days.1.meals.0.reserved', false));
        $this->actingAs(User::factory()->admin()->create())->get('/reservar/semana')->assertForbidden();
    }
}
