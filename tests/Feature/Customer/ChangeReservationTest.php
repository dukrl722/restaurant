<?php

namespace Tests\Feature\Customer;

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChangeReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Dish $fish;

    private Dish $soup;

    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 09:00:00');
        $this->fish = Dish::create(['date' => '2026-12-24', 'meal' => 'lunch', 'name' => 'Peixe']);
        $this->soup = Dish::create(['date' => '2026-12-24', 'meal' => 'lunch', 'name' => 'Sopa']);
        $this->customer = User::factory()->create();
        app(Wallet::class)->post($this->customer, EntryType::Credit, 10000, 'Créditos adicionados');
        $this->actingAs($this->customer)->post('/reservas', ['date' => '2026-12-24', 'meal' => 'lunch', 'time' => '12:00', 'total' => 2200, 'items' => [['dish_id' => $this->fish->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->reservation = Reservation::sole();
    }

    private function change(int $fish, int $soup, int $total, array $changes = [])
    {
        $items = collect([$this->fish->id => $fish, $this->soup->id => $soup])->filter()->map(fn (int $q, int $id) => ['dish_id' => $id, 'quantity' => $q])->values()->all();

        return $this->put("/reservas/{$this->reservation->id}", [...['time' => '12:00', 'notes' => null, 'total' => $total, 'items' => $items], ...$changes]);
    }

    private function balance(): int
    {
        return $this->customer->fresh()->balance_cents;
    }

    /** @return array<int, mixed> */
    private function state(): array
    {
        $r = $this->reservation->fresh();

        return [$r->time, $r->quantity, $r->total_cents, $r->summary(), $this->balance(), BalanceEntry::count()];
    }

    private function assertRejected($response, string $key = 'reservation'): void
    {
        $response->assertSessionHasErrors($key);
        $this->assertSame(['12:00', 1, 2200, '1× Peixe', 7800, 2], $this->state());
    }

    public function test_dish_time_and_notes_change_without_touching_the_balance(): void
    {
        $this->change(0, 1, 2200, ['time' => '12:30', 'notes' => 'sem sal'])->assertRedirect('/reservar/2026-12-24')->assertSessionHas('status', 'Reserva alterada.');
        $this->assertSame(['12:30', 1, 2200, '1× Sopa', 7800, 2], $this->state());
        $this->assertSame('sem sal', $this->reservation->fresh()->notes);
    }

    public function test_only_added_meals_pay_the_new_price_and_leave_first(): void
    {
        MealSetting::where('meal', 'lunch')->update(['price_cents' => 2500]);
        $this->change(1, 1, 4400)->assertSessionHasErrors('reservation');
        $this->change(1, 1, 4700)->assertSessionHas('status', 'Reserva alterada. Descontamos R$ 25,00 do seu saldo.');
        MealSetting::where('meal', 'lunch')->update(['price_cents' => 3000]);
        $this->change(2, 1, 7700)->assertSessionHasNoErrors();
        $this->assertSame([2300, [2200, 2500, 3000]], [$this->balance(), $this->reservation->fresh()->mealPrices()]);

        $this->change(0, 1, 2200)->assertSessionHas('status', 'Reserva alterada. Devolvemos R$ 55,00 ao seu saldo.');
        $entry = BalanceEntry::latest('id')->first();
        $this->assertSame([EntryType::Refund, 5500, 'Reserva alterada', 'Almoço, qui 24/12 às 12:00: 1× Sopa'], [$entry->type, $entry->amount_cents, $entry->title, $entry->detail]);

        $this->delete("/reservas/{$this->reservation->id}")->assertSessionHasNoErrors();
        $this->assertSame([10000, 10000], [$this->balance(), (int) BalanceEntry::sum('amount_cents')]);
    }

    public function test_seats_are_checked_without_counting_your_own(): void
    {
        TimeSlot::where('meal', 'lunch')->where('time', '12:00')->update(['seats' => 1]);
        TimeSlot::where('meal', 'lunch')->where('time', '12:30')->update(['seats' => 0]);
        $this->assertRejected($this->change(2, 0, 4400));
        $this->assertRejected($this->change(1, 0, 2200, ['time' => '12:30']));
        $this->assertRejected($this->change(1, 0, 2200, ['time' => '15:00']));

        // Horário retirado da lista: quem já está nele ainda troca o prato.
        TimeSlot::where('meal', 'lunch')->where('time', '12:00')->delete();
        $this->change(0, 1, 2200)->assertSessionHasNoErrors();
    }

    public function test_invalid_changes_keep_the_original(): void
    {
        $other = Dish::create(['date' => '2026-12-24', 'meal' => 'dinner', 'name' => 'Outro']);
        $this->assertRejected($this->change(0, 0, 0), 'items');
        $this->assertRejected($this->change(3, 2, 11000));
        $this->assertRejected($this->change(1, 0, 2200, ['items' => [['dish_id' => $other->id, 'quantity' => 1]]]));
        MealSetting::where('meal', 'lunch')->update(['price_cents' => 9000]);
        $this->assertRejected($this->change(2, 0, 11200), 'balance');
        DB::table('closed_days')->insert(['date' => '2026-12-24']);
        $this->assertRejected($this->change(0, 1, 2200));
    }

    public function test_deadline_status_and_owner_are_respected(): void
    {
        $url = "/reservas/{$this->reservation->id}/alterar";
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('ReservationEdit')->where('reservation.prices', [2200])->where('meal.key', 'lunch')->has('meal.dishes', 2));

        $this->reservation->update(['served_at' => now()]);
        $this->assertRejected($this->change(0, 1, 2200));
        $this->reservation->update(['served_at' => null]);

        $this->travelTo('2026-12-24 10:01:00');
        $this->assertRejected($this->change(0, 1, 2200));
        $this->get($url)->assertRedirect('/reservar')->assertSessionHasErrors('reservation');

        $this->travelTo('2026-12-24 09:00:00');
        $this->flushSession()->actingAs(User::factory()->create());
        $this->get($url)->assertNotFound();
        $this->change(0, 1, 2200)->assertNotFound();
    }
}
