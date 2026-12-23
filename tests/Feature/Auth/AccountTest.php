<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/minha-conta/senha';

    private function payload(array $changes = []): array
    {
        return [...['current_password' => 'password', 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1'], ...$changes];
    }

    public function test_customer_and_admin_change_their_own_password(): void
    {
        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->flushSession();
            $this->actingAs($user)->get('/minha-conta')->assertInertia(fn (Assert $page) => $page->component('Account')->where('email', $user->email)->missing('password'));
            $this->put(self::URL, $this->payload())->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('nova-senha-1', $user->fresh()->password));
            // Quem trocou a senha continua conectado.
            $this->get('/minha-conta')->assertOk();
        }
    }

    public function test_invalid_changes_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put(self::URL, $this->payload(['current_password' => 'errada']))->assertSessionHasErrors('current_password');
        $this->put(self::URL, $this->payload(['password' => 'curta', 'password_confirmation' => 'curta']))->assertSessionHasErrors('password');
        $this->put(self::URL, $this->payload(['password_confirmation' => 'outra-senha']))->assertSessionHasErrors('password');
        $this->put(self::URL, $this->payload(['password' => 'password', 'password_confirmation' => 'password']))->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guests_are_sent_to_login_and_attempts_are_limited(): void
    {
        $this->get('/minha-conta')->assertRedirect('/entrar');
        $this->put(self::URL, $this->payload())->assertRedirect('/entrar');

        $this->actingAs(User::factory()->create());
        foreach (range(1, 6) as $_) {
            $this->put(self::URL, $this->payload(['current_password' => 'errada']));
        }
        $this->put(self::URL, $this->payload())->assertTooManyRequests();
    }

    public function test_sessions_opened_with_the_old_password_end(): void
    {
        $user = User::factory()->create();
        $this->post('/entrar', ['email' => $user->email, 'password' => 'password']);
        $this->get('/minha-conta')->assertOk();

        // Troca feita em outro aparelho, pelo link do e-mail.
        $user->fresh()->forceFill(['password' => 'senha-de-outro-aparelho'])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/minha-conta')->assertRedirect('/entrar');
        $this->assertGuest();
    }
}
