<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->get('/reservar')->assertRedirect('/entrar');
        $this->get('/entrar')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login')->where('auth.user', null));
    }

    public function test_customer_and_admin_land_on_their_own_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/reservar');
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertRedirect('/administracao/cardapio');
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/entrar', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/sair')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_then_throttled(): void
    {
        $user = User::factory()->create();
        $wrong = ['email' => $user->email, 'password' => 'errada'];

        foreach (range(1, 5) as $ignored) {
            $this->post('/entrar', $wrong)->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        // Mesmo com a senha certa, o bloqueio temporário vale.
        $this->post('/entrar', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_only_admin_opens_the_admin_area(): void
    {
        $this->actingAs(User::factory()->create())->get('/administracao/cardapio')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/administracao/cardapio')->assertOk();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();
        $user->fill(['role' => 'admin'])->save();

        $this->assertFalse($user->fresh()->isAdmin());
    }
}
