<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AccountCreated;
use App\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_answer_whether_or_not_the_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        foreach ([$user->email, 'ninguem@example.com'] as $email) {
            $this->from('/recuperar-senha')->post('/recuperar-senha', ['email' => $email])
                ->assertRedirect('/recuperar-senha')->assertSessionHas('status', 'link-sent')->assertSessionHasNoErrors();
        }

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user) {
            $html = $mail->toMail($user)->render()->toHtml();

            return str_contains($html, '/nova-senha/'.$mail->token) && str_contains($html, 'Criar nova senha');
        });
        Notification::assertCount(1);
    }

    public function test_password_is_changed_with_a_valid_link_only_once(): void
    {
        $user = User::factory()->create();
        $data = ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1'];

        $this->get('/nova-senha/'.$data['token'].'?email='.$user->email)->assertOk();
        $this->post('/nova-senha', $data)->assertRedirect('/entrar')->assertSessionHas('status', 'password-reset');
        $this->assertTrue(Hash::check('nova-senha-1', $user->fresh()->password));

        $this->post('/nova-senha', $data)->assertSessionHasErrors('email');
    }

    public function test_invalid_link_and_short_password_are_rejected(): void
    {
        $user = User::factory()->create();
        $data = ['token' => 'invalido', 'email' => $user->email, 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1'];

        $this->post('/nova-senha', $data)->assertSessionHasErrors('email');
        $this->post('/nova-senha', [...$data, 'password' => 'curta', 'password_confirmation' => 'curta'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_emails_wait_in_an_encrypted_queue(): void
    {
        config(['queue.default' => 'database']);
        $user = User::factory()->create();

        $this->post('/recuperar-senha', ['email' => $user->email])->assertSessionHasNoErrors();
        $user->notify(new AccountCreated('token-do-convite'));

        $payloads = DB::table('jobs')->pluck('payload');
        $this->assertCount(2, $payloads);
        $this->assertStringNotContainsString('token-do-convite', $payloads->implode(''));
        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();
        $this->assertCount(2, app('mailer')->getSymfonyTransport()->messages());
    }

    public function test_mail_test_command(): void
    {
        $this->artisan('mail:test', ['email' => 'errado'])->assertFailed();
        $this->artisan('mail:test', ['email' => 'alguem@example.com'])->assertSuccessful();
        $this->assertCount(1, app('mailer')->getSymfonyTransport()->messages());

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->artisan('mail:test', ['email' => 'alguem@example.com'])->expectsOutputToContain('O envio falhou')->assertFailed();
    }
}
