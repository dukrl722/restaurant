<?php

namespace Tests\Feature\Customer;

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Notifications\ReservationCancelled;
use App\Services\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Dish $beef;

    private Dish $veggie;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 09:00:00');
        $this->beef = Dish::create(['date' => '2026-12-24', 'meal' => 'lunch', 'name' => 'Carne de panela']);
        $this->veggie = Dish::create(['date' => '2026-12-24', 'meal' => 'lunch', 'name' => 'Moqueca']);
        $this->customer = $this->customerWith(10000);
        $this->actingAs($this->customer);
    }

    private function customerWith(int $cents): User
    {
        $user = User::factory()->create();
        app(Wallet::class)->post($user, EntryType::Credit, $cents, 'Créditos adicionados');

        return $user;
    }

    private function payload(array $changes = []): array
    {
        return [...['date' => '2026-12-24', 'meal' => 'lunch', 'time' => '12:00', 'notes' => 'sem lactose', 'total' => 4400, 'items' => [
            ['dish_id' => $this->beef->id, 'quantity' => 1], ['dish_id' => $this->veggie->id, 'quantity' => 1],
        ]], ...$changes];
    }

    private function assertRejected(array $payload, string $key = 'reservation'): void
    {
        $before = [$this->customer->fresh()->balance_cents, Reservation::count(), BalanceEntry::count()];
        $this->post('/reservas', $payload)->assertSessionHasErrors($key);
        $this->assertSame($before, [$this->customer->fresh()->balance_cents, Reservation::count(), BalanceEntry::count()]);
    }

    public function test_reservation_charges_right_away_and_shows_in_the_history(): void
    {
        $this->post('/reservas', $this->payload())->assertRedirect('/reservar/2026-12-24')->assertSessionHasNoErrors();

        $this->assertSame(5600, $this->customer->fresh()->balance_cents);
        $this->get('/historico')->assertInertia(fn (Assert $page) => $page->has('entries.data', 2)
            ->where('entries.data.0.title', 'Almoço, qui 24/12 às 12:00')->where('entries.data.0.detail', '1× Carne de panela, 1× Moqueca')
            ->where('entries.data.0.amount', -4400)->where('entries.data.0.balance', 5600));
        $this->get('/historico?tipo=credit')->assertInertia(fn (Assert $page) => $page->has('entries.data', 1));
        $this->get('/reservar/2026-12-24')->assertInertia(fn (Assert $page) => $page->where('auth.user.balance', 5600)
            ->where('meals.0.reserved', true)->where('meals.0.slots.1.left', 28)->where('upcoming.0.canCancel', true));
    }

    public function test_late_reservation_costs_more_and_cannot_be_cancelled(): void
    {
        $this->travelTo('2026-12-24 10:00:01');

        $this->assertRejected($this->payload());
        $this->post('/reservas', $this->payload(['total' => 6000]))->assertSessionHasNoErrors();
        $reservation = Reservation::sole();
        $this->assertSame([4000, 800], [$this->customer->fresh()->balance_cents, $reservation->late_fee_cents]);

        $this->delete("/reservas/{$reservation->id}")->assertSessionHasErrors('reservation');
        $this->assertSame(4000, $this->customer->fresh()->balance_cents);
    }

    public function test_price_is_normal_exactly_at_the_deadline(): void
    {
        $this->travelTo('2026-12-24 10:00:00');
        $this->post('/reservas', $this->payload())->assertSessionHasNoErrors();
    }

    public function test_cancelling_in_time_refunds_once_and_frees_the_meal(): void
    {
        $this->post('/reservas', $this->payload());
        $reservation = Reservation::sole();

        $this->delete("/reservas/{$reservation->id}")->assertSessionHasNoErrors();
        $this->delete("/reservas/{$reservation->id}")->assertSessionHasErrors('reservation');
        $this->assertSame(10000, $this->customer->fresh()->balance_cents);
        $this->assertSame(10000, (int) BalanceEntry::sum('amount_cents'));

        $this->post('/reservas', $this->payload())->assertSessionHasNoErrors();
    }

    public function test_cannot_cancel_after_the_deadline_or_for_someone_else(): void
    {
        $this->post('/reservas', $this->payload());
        $reservation = Reservation::sole();

        $this->actingAs($this->customerWith(0 + 100))->delete("/reservas/{$reservation->id}")->assertNotFound();
        $this->travelTo('2026-12-24 10:30:00');
        $this->actingAs($this->customer->fresh())->delete("/reservas/{$reservation->id}")->assertSessionHasErrors('reservation');
        $this->assertNull($reservation->fresh()->cancelled_at);
    }

    public function test_invalid_reservations_change_nothing(): void
    {
        $dinner = Dish::create(['date' => '2026-12-24', 'meal' => 'dinner', 'name' => 'Sopa']);

        $this->assertRejected($this->payload(['total' => 1]));
        $this->assertRejected($this->payload(['time' => '12:07']));
        $this->assertRejected($this->payload(['date' => '2026-12-23']));
        $this->assertRejected($this->payload(['date' => '2027-01-20']));
        $this->assertRejected($this->payload(['total' => 2200, 'items' => [['dish_id' => $dinner->id, 'quantity' => 1]]]));
        $this->assertRejected($this->payload(['total' => 11000, 'items' => [['dish_id' => $this->beef->id, 'quantity' => 3], ['dish_id' => $this->veggie->id, 'quantity' => 2]]]));
        $this->assertRejected($this->payload(['items' => []]), 'items');
        $this->assertRejected($this->payload(['items' => [['dish_id' => $this->beef->id, 'quantity' => -1]]]), 'items.0.quantity');

        DB::table('closed_days')->insert(['date' => '2026-12-24']);
        $this->assertRejected($this->payload());
        DB::table('closed_days')->delete();

        $this->travelTo('2026-12-24 12:00:00');
        $this->assertRejected($this->payload(['total' => 6000]));
    }

    public function test_balance_seats_and_one_reservation_per_meal(): void
    {
        TimeSlot::where('time', '12:00')->update(['seats' => 3]);
        $this->post('/reservas', $this->payload())->assertSessionHasNoErrors();
        $this->assertRejected($this->payload(['time' => '12:30']));

        $this->customer = $this->customerWith(3000);
        $this->actingAs($this->customer);
        $this->assertRejected($this->payload());
        $this->assertRejected($this->payload(['time' => '12:30']), 'balance');
        $this->post('/reservas', $this->payload(['total' => 2200, 'items' => [['dish_id' => $this->beef->id, 'quantity' => 1]]]))->assertSessionHasNoErrors();
        $this->get('/reservar/2026-12-24')->assertInertia(fn (Assert $page) => $page->where('meals.0.slots.1.left', 0));
    }

    public function test_admin_sees_the_list_and_cannot_break_existing_reservations(): void
    {
        $this->post('/reservas', $this->payload());
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/reservar')->assertForbidden();
        $this->get('/administracao/reservas')->assertInertia(fn (Assert $page) => $page->where('meals.0.total', 2)->has('meals.0.dishes', 2)
            ->where('meals.0.reservations.0.notes', 'sem lactose')->where('meals.1.total', 0));

        $this->put('/administracao/dias/2026-12-24', ['closed' => true])->assertSessionHasErrors('day');
        $menu = '/administracao/cardapio/2026-12-24/lunch';
        $this->put($menu, ['dishes' => [['id' => $this->beef->id, 'name' => 'Carne de panela']]])->assertSessionHasErrors('dishes');
        $this->put($menu, ['dishes' => [['id' => $this->beef->id, 'name' => 'Outro prato'], ['id' => $this->veggie->id, 'name' => 'Moqueca']]])->assertSessionHasErrors('dishes');
        $this->put($menu, ['dishes' => [['id' => $this->beef->id, 'name' => 'Carne de panela', 'description' => 'Com arroz'], ['id' => $this->veggie->id, 'name' => 'Moqueca']]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('dishes', 2);
    }

    public function test_admin_adjusts_balance_but_never_below_zero(): void
    {
        $this->post("/administracao/clientes/{$this->customer->id}/saldo", ['operation' => 'add', 'amount' => '50'])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $url = "/administracao/clientes/{$this->customer->id}/saldo";
        $this->actingAs($admin)->post($url, ['operation' => 'add', 'amount' => '50,50'])->assertSessionHas('status', 'Saldo atualizado: R$ 150,50.');
        $this->post($url, ['operation' => 'remove', 'amount' => '10'])->assertSessionHasErrors('reason');
        $this->post($url, ['operation' => 'remove', 'amount' => '200', 'reason' => 'Erro'])->assertSessionHasErrors('balance');
        $this->post($url, ['operation' => 'remove', 'amount' => '0,50', 'reason' => 'Erro'])->assertSessionHasNoErrors();

        $this->assertSame(15000, $this->customer->fresh()->balance_cents);
        $this->assertDatabaseHas('balance_entries', ['type' => 'adjustment', 'amount_cents' => -50, 'created_by' => $admin->id, 'detail' => 'Erro']);
    }

    public function test_admin_cancels_one_reservation_even_after_the_deadline(): void
    {
        Notification::fake();
        $this->travelTo('2026-12-24 10:30:00');
        $this->post('/reservas', $this->payload(['total' => 6000]));
        $url = '/administracao/reservas/'.Reservation::sole()->id.'/cancelar';
        $this->post($url, ['reason' => 'x'])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame(4000, $this->customer->fresh()->balance_cents);

        $this->post($url, ['reason' => 'Falta de energia'])->assertSessionHasNoErrors();
        $this->post($url, ['reason' => 'De novo'])->assertSessionHas('status', 'Nenhuma reserva para cancelar: já estavam canceladas ou servidas.');

        $this->assertSame(10000, $this->customer->fresh()->balance_cents);
        $this->assertDatabaseHas('balance_entries', ['type' => 'refund', 'amount_cents' => 6000, 'created_by' => $admin->id, 'detail' => 'Almoço, qui 24/12 às 12:00. Motivo: Falta de energia']);
        Notification::assertSentToTimes($this->customer, ReservationCancelled::class, 1);
        $mail = (new ReservationCancelled('Almoço, qui 24/12 às 12:00', 6000, 'Falta de energia'))->toMail($this->customer)->render();
        $this->assertStringContainsString('Motivo: Falta de energia', $mail);
        $this->assertStringContainsString('R$ 60,00', $mail);
    }

    public function test_admin_cancels_a_whole_meal_and_only_that_meal(): void
    {
        Notification::fake();
        $soup = Dish::create(['date' => '2026-12-24', 'meal' => 'dinner', 'name' => 'Sopa']);
        $this->post('/reservas', $this->payload());
        $other = $this->customerWith(10000);
        $this->actingAs($other)->post('/reservas', $this->payload());
        $this->post('/reservas', $this->payload(['meal' => 'dinner', 'time' => '19:00', 'total' => 2600, 'items' => [['dish_id' => $soup->id, 'quantity' => 1]]]))->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->admin()->create());
        $data = ['date' => '2026-12-24', 'meal' => 'lunch', 'reason' => 'Falta de gás'];
        $this->post('/administracao/reservas/cancelar', ['meal' => 'brunch'] + $data)->assertSessionHasErrors('meal');
        $this->post('/administracao/reservas/cancelar', $data)->assertSessionHasNoErrors();

        $this->assertSame([10000, 7400], [$this->customer->fresh()->balance_cents, $other->fresh()->balance_cents]);
        $this->assertSame(['dinner'], Reservation::active()->get()->pluck('meal.value')->all());
        Notification::assertCount(2);
        $this->put('/administracao/cardapio/2026-12-24/lunch', ['dishes' => []])->assertSessionHasNoErrors();

        $this->travelTo('2026-12-25 08:00:00');
        $this->post('/administracao/reservas/cancelar', ['meal' => 'dinner'] + $data)->assertForbidden();
        $this->post('/administracao/reservas/'.Reservation::active()->sole()->id.'/cancelar', $data)->assertForbidden();
    }

    public function test_serving_a_reservation_once_and_undoing(): void
    {
        Notification::fake();
        $this->post('/reservas', $this->payload());
        $reservation = Reservation::sole();
        $url = "/administracao/reservas/{$reservation->id}/servida";
        $this->put($url, ['served' => true])->assertForbidden();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->put($url, ['served' => true])->assertSessionHasNoErrors();
        $this->travelTo('2026-12-24 09:05:00');

        $this->put($url, ['served' => true])->assertSessionHasErrors(['reservation' => "Atenção: a reserva de {$this->customer->name} já foi servida às 09:00."]);
        $this->get('/administracao/reservas')->assertInertia(fn (Assert $page) => $page->where('canServe', true)->where('meals.0.served', 2)->where('meals.0.refund', 0)->where('meals.0.reservations.0.served', '09:00'));

        // Servida não pode ser cancelada por ninguém, mesmo dentro do prazo.
        $this->post("/administracao/reservas/{$reservation->id}/cancelar", ['reason' => 'x']);
        $this->post('/administracao/reservas/cancelar', ['date' => '2026-12-24', 'meal' => 'lunch', 'reason' => 'x']);
        $this->actingAs($this->customer->fresh())->delete("/reservas/{$reservation->id}")->assertSessionHasErrors('reservation');
        $this->assertSame(5600, $this->customer->fresh()->balance_cents);
        Notification::assertNothingSent();

        $this->actingAs($admin)->put($url, ['served' => false])->assertSessionHasNoErrors();
        $this->assertNull($reservation->fresh()->served_at);
        $this->post("/administracao/reservas/{$reservation->id}/cancelar", ['reason' => 'x'])->assertSessionHasNoErrors();
        $this->put($url, ['served' => true])->assertSessionHasErrors('reservation');
        $this->put($url, ['served' => 'talvez'])->assertSessionHasErrors('served');
    }

    public function test_future_reservations_cannot_be_served(): void
    {
        $dish = Dish::create(['date' => '2026-12-25', 'meal' => 'lunch', 'name' => 'Peixe']);
        $this->post('/reservas', $this->payload(['date' => '2026-12-25', 'total' => 2200, 'items' => [['dish_id' => $dish->id, 'quantity' => 1]]]))->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/administracao/reservas/'.Reservation::sole()->id.'/servida', ['served' => true])->assertForbidden();
        $this->get('/administracao/reservas?data=2026-12-25')->assertInertia(fn (Assert $page) => $page->where('canServe', false));
    }
}
