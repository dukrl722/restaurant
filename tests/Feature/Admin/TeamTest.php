<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\CreditRequest;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/administracao/equipe';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-24 12:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    private function reservation(): Reservation
    {
        $reservation = Reservation::create(['user_id' => User::factory()->create()->id, 'date' => '2026-12-24', 'meal' => 'lunch', 'time' => '12:30', 'quantity' => 1, 'unit_price_cents' => 2200, 'late_fee_cents' => 0, 'total_cents' => 2200]);
        $reservation->items()->create(['dish_name' => 'Peixe', 'quantity' => 1]);

        return $reservation;
    }

    public function test_attendant_sees_and_serves_reservations_without_money(): void
    {
        $reservation = $this->reservation();
        $this->flushSession()->actingAs(User::factory()->attendant()->create());

        $this->get('/')->assertRedirect('/administracao/reservas');
        $this->get('/administracao/reservas')->assertInertia(fn (Assert $page) => $page->where('canServe', true)->where('canCancel', false)
            ->where('meals.0.refund', null)->where('meals.0.reservations.0.refund', null)->where('auth.user.role', 'attendant'));
        $this->put("/administracao/reservas/{$reservation->id}/servida", ['served' => true])->assertSessionHasNoErrors();
        $this->assertNotNull($reservation->fresh()->served_at);
        $this->get('/minha-conta')->assertOk();
    }

    public function test_attendant_is_blocked_from_every_other_restricted_route(): void
    {
        $allowed = ['admin.reservations', 'admin.reservations.serve'];
        $restricted = collect(Route::getRoutes())->filter(fn ($route) => array_intersect(['admin', 'customer'], $route->middleware()));
        $this->assertGreaterThan(25, $restricted->count());
        $this->flushSession()->actingAs(User::factory()->attendant()->create());

        $reservation = $this->reservation();
        foreach ($restricted as $route) {
            $this->assertNotContains($route->getName(), $allowed);
            $url = strtr($route->uri(), ['{date}' => '2026-12-24', '{date?}' => '2026-12-24', '{meal}' => 'lunch', '{meal?}' => 'lunch', '{reservation}' => $reservation->id, '{credit}' => CreditRequest::firstOrCreate(['user_id' => $reservation->user_id, 'amount_cents' => 100])->id, '{customer}' => $reservation->user_id, '{item}' => $reservation->items()->value('id'), '{member}' => $this->admin->id]);
            $this->call($route->methods()[0], '/'.$url)->assertForbidden();
        }
    }

    public function test_admin_invites_staff_with_the_chosen_role(): void
    {
        Notification::fake();
        $this->post(self::URL, ['name' => 'Rita', 'email' => 'rita@example.com', 'role' => 'attendant'])->assertRedirect(self::URL)->assertSessionHasNoErrors();
        $this->post(self::URL, ['name' => 'Davi', 'email' => 'davi@example.com', 'role' => 'admin'])->assertSessionHasNoErrors();
        foreach (['customer', 'dono', null] as $role) {
            $this->post(self::URL, ['name' => 'X', 'email' => 'x@example.com', 'role' => $role])->assertSessionHasErrors('role');
        }

        $rita = User::firstWhere('email', 'rita@example.com');
        $this->assertSame([Role::Attendant, Role::Admin], [$rita->role, User::firstWhere('email', 'davi@example.com')->role]);
        Notification::assertSentTo($rita, AccountCreated::class);
        $this->get(self::URL)->assertInertia(fn (Assert $page) => $page->component('Admin/Team')->has('members', 3));
        $this->get('/administracao/clientes')->assertInertia(fn (Assert $page) => $page->has('customers.data', 0));
    }

    public function test_role_and_access_can_change_except_for_yourself(): void
    {
        $member = User::factory()->attendant()->create();
        $data = fn (User $user, string $role) => ['name' => 'Novo nome', 'email' => $user->email, 'role' => $role];

        $this->put(self::URL."/{$member->id}", $data($member, 'admin'))->assertSessionHasNoErrors();
        $this->assertSame(['Novo nome', Role::Admin], [$member->fresh()->name, $member->fresh()->role]);
        $this->put(self::URL."/{$member->id}/acesso", ['active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->active);

        $this->put(self::URL."/{$this->admin->id}", $data($this->admin, 'attendant'))->assertSessionHasErrors('role');
        $this->put(self::URL."/{$this->admin->id}/acesso", ['active' => false])->assertSessionHasErrors('active');
        $this->put(self::URL."/{$this->admin->id}", $data($this->admin, 'admin'))->assertSessionHasNoErrors();
        $this->assertTrue($this->admin->fresh()->isAdmin() && $this->admin->fresh()->active);
    }

    public function test_customers_and_staff_are_managed_in_separate_screens(): void
    {
        $customer = User::factory()->create();
        $attendant = User::factory()->attendant()->create();

        $this->get(self::URL."/{$customer->id}")->assertNotFound();
        $this->put(self::URL."/{$customer->id}", ['name' => 'X', 'email' => $customer->email, 'role' => 'admin'])->assertNotFound();
        $this->get("/administracao/clientes/{$attendant->id}")->assertNotFound();
        $this->post("/administracao/clientes/{$attendant->id}/saldo", ['operation' => 'add', 'amount' => '10'])->assertNotFound();
        $this->assertTrue($customer->fresh()->isCustomer());
    }
}
