<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 13:00:00');
        $this->customer = User::factory()->create(['name' => 'Fulana Secreta']);
        $this->actingAs($this->customer);
    }

    private function item(string $dish = 'Peixe', array $changes = [], ?int $rating = null, ?string $comment = null): ReservationItem
    {
        $reservation = Reservation::create([...['user_id' => $this->customer->id, 'date' => '2026-12-23', 'meal' => 'lunch', 'time' => '12:00', 'quantity' => 1, 'unit_price_cents' => 2200, 'late_fee_cents' => 0, 'total_cents' => 2200, 'served_at' => now()], ...$changes]);

        return $reservation->items()->create(['dish_name' => $dish, 'quantity' => 1, 'rating' => $rating, 'comment' => $comment]);
    }

    public function test_customer_rates_and_changes_the_rating_for_seven_days(): void
    {
        $item = $this->item();
        $url = "/avaliacoes/{$item->id}";
        $this->get('/historico')->assertInertia(fn (Assert $page) => $page->has('ratings', 1)->where('ratings.0', ['id' => $item->id, 'dish' => 'Peixe', 'meal' => 'Almoço, qua 23/12 às 12:00', 'rating' => null, 'comment' => null]));

        $this->put($url, ['rating' => 5, 'comment' => 'Muito bom', 'dish_name' => 'Outro'])->assertSessionHasNoErrors();
        $this->travel(7)->days();
        $this->put($url, ['rating' => 2])->assertSessionHasNoErrors();
        $this->assertSame(['Peixe', 2, null], [$item->fresh()->dish_name, $item->fresh()->rating, $item->fresh()->comment]);

        $this->travel(1)->seconds();
        $this->put($url, ['rating' => 4])->assertSessionHasErrors('rating');
        $this->assertSame(2, $item->fresh()->rating);
        $this->get('/historico')->assertInertia(fn (Assert $page) => $page->has('ratings', 0));
    }

    public function test_only_served_meals_of_the_customer_accept_valid_ratings(): void
    {
        foreach ([['served_at' => null], ['cancelled_at' => now()]] as $changes) {
            $this->put('/avaliacoes/'.$this->item(changes: $changes)->id, ['rating' => 5])->assertSessionHasErrors('rating');
        }
        $this->get('/historico')->assertInertia(fn (Assert $page) => $page->has('ratings', 0));

        $item = $this->item();
        foreach ([null, 0, 6, 3.5, 'ótimo'] as $rating) {
            $this->put("/avaliacoes/{$item->id}", ['rating' => $rating])->assertSessionHasErrors('rating');
        }
        $this->put("/avaliacoes/{$item->id}", ['rating' => 5, 'comment' => str_repeat('a', 501)])->assertSessionHasErrors('comment');

        $this->flushSession()->actingAs(User::factory()->create())->put("/avaliacoes/{$item->id}", ['rating' => 1])->assertNotFound();
        $this->assertSame(0, ReservationItem::whereNotNull('rating')->count());
    }

    public function test_report_shows_averages_and_comments_without_names(): void
    {
        $this->item(rating: 5, comment: 'Voltaria a pedir');
        $this->item(rating: 4);
        $this->item('Sopa', rating: 2, comment: 'Fria');
        $this->item('Sopa');
        $this->item('Sopa', ['date' => '2026-11-30'], 5, 'Outro mês');
        $this->item('Sopa', ['cancelled_at' => now()], 5, 'Cancelada');
        $this->item('Sopa', ['served_at' => null], 5, 'Não servida');

        $this->flushSession()->actingAs(User::factory()->admin()->create());
        $response = $this->get('/administracao/relatorios');
        $response->assertInertia(fn (Assert $page) => $page
            ->where('ratings', [['name' => 'Peixe', 'average' => 4.5, 'count' => 2], ['name' => 'Sopa', 'average' => 2, 'count' => 1]])
            ->where('comments', [['dish' => 'Sopa', 'rating' => 2, 'comment' => 'Fria'], ['dish' => 'Peixe', 'rating' => 5, 'comment' => 'Voltaria a pedir']]));
        $response->assertDontSee('Fulana Secreta');
    }
}
