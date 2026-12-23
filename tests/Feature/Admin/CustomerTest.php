<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_new_customer_gets_an_invitation_and_chooses_the_password(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)->post('/administracao/clientes', ['name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'admin'])
            ->assertRedirect('/administracao/clientes')->assertSessionHasNoErrors();

        $customer = User::firstWhere('email', 'ana@example.com');
        $this->assertFalse($customer->isAdmin());

        $token = null;
        Notification::assertSentTo($customer, AccountCreated::class, function (AccountCreated $mail) use (&$token, $customer) {
            $token = $mail->token;

            return str_contains($mail->toMail($customer)->render()->toHtml(), '/convite/'.$token);
        });

        $this->post('/sair');
        $this->travel(6)->days();
        $data = ['token' => $token, 'email' => $customer->email, 'password' => 'senha-da-ana', 'password_confirmation' => 'senha-da-ana'];
        $this->get('/convite/'.$token)->assertOk();
        // Um convite não serve na troca de senha comum.
        $this->post('/nova-senha', $data)->assertSessionHasErrors('email');
        $this->post('/convite', $data)->assertRedirect('/entrar')->assertSessionHasNoErrors();
        $this->post('/entrar', ['email' => $customer->email, 'password' => 'senha-da-ana'])->assertRedirect('/');
        $this->assertAuthenticatedAs($customer);
    }

    public function test_expired_invitation_is_rejected(): void
    {
        $customer = User::factory()->create();
        $token = Password::broker('invitations')->createToken($customer);
        $this->travel(8)->days();

        $this->post('/convite', ['token' => $token, 'email' => $customer->email, 'password' => 'senha-nova', 'password_confirmation' => 'senha-nova'])
            ->assertSessionHasErrors('email');
    }

    public function test_email_must_be_unique_except_for_the_same_customer(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($this->admin);

        $this->post('/administracao/clientes', ['name' => 'X', 'email' => $customer->email])->assertSessionHasErrors('email');
        $this->put("/administracao/clientes/{$customer->id}", ['name' => 'Novo nome', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->put("/administracao/clientes/{$customer->id}", ['name' => 'Novo nome', 'email' => $customer->email])->assertSessionHasNoErrors();
        $this->assertSame('Novo nome', $customer->fresh()->name);
    }

    public function test_search_lists_only_matching_customers(): void
    {
        User::factory()->create(['name' => 'Beatriz Lima', 'email' => 'bia@example.com']);
        User::factory()->create(['name' => 'Carlos', 'email' => 'carlos@example.com']);

        $this->actingAs($this->admin)->get('/administracao/clientes?busca=lima')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers')->has('customers.data', 1)->where('customers.data.0.name', 'Beatriz Lima'));
        $this->get('/administracao/clientes')->assertInertia(fn (Assert $page) => $page->has('customers.data', 2));
        $this->get('/administracao/clientes?busca=%25')->assertInertia(fn (Assert $page) => $page->has('customers.data', 0));
    }

    public function test_deactivated_customer_is_logged_out_and_cannot_log_in(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($this->admin)->put("/administracao/clientes/{$customer->id}/acesso", ['active' => false])->assertSessionHasNoErrors();

        $this->actingAs($customer->fresh())->get('/reservar')->assertRedirect('/entrar');
        $this->assertGuest();
        $this->post('/entrar', ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_admin_accounts_and_non_admins_are_kept_out(): void
    {
        $this->actingAs($this->admin)->put("/administracao/clientes/{$this->admin->id}/acesso", ['active' => false])->assertNotFound();
        $this->assertTrue($this->admin->fresh()->active);

        $this->actingAs(User::factory()->create());
        $this->get('/administracao/clientes')->assertForbidden();
        $this->post('/administracao/clientes', ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->put('/administracao/precos', [])->assertForbidden();
        $this->put('/administracao/dias/2030-01-01', ['closed' => true])->assertForbidden();
    }
}
