<?php

namespace Tests\Feature;

use App\Enums\CreditRequestStatus;
use App\Models\BalanceEntry;
use App\Models\CreditRequest;
use App\Models\User;
use App\Notifications\CreditRequestDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CreditRequestTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_URL = '/administracao/creditos';

    private User $customer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->customer = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
    }

    private function as(User $user): static
    {
        return $this->flushSession()->actingAs($user);
    }

    private function request(int $cents = 5000): CreditRequest
    {
        return CreditRequest::create(['user_id' => $this->customer->id, 'amount_cents' => $cents]);
    }

    public function test_balance_only_changes_when_the_payment_is_confirmed_and_only_once(): void
    {
        $this->as($this->customer)->post('/creditos', ['amount' => '50,00', 'status' => 'approved'])->assertSessionHasNoErrors();
        $request = CreditRequest::sole();
        $this->assertSame([5000, CreditRequestStatus::Pending, 0], [$request->amount_cents, $request->status, $this->customer->fresh()->balance_cents]);

        $this->as($this->admin)->get(self::ADMIN_URL)->assertInertia(fn (Assert $page) => $page->has('pending', 1)->where('pending.0.customer', $this->customer->name)->where('auth.user.pendingCredits', 1));
        $this->post(self::ADMIN_URL."/{$request->id}/confirmar")->assertSessionHasNoErrors();
        $this->post(self::ADMIN_URL."/{$request->id}/confirmar")->assertSessionHasErrors('request');
        $this->post(self::ADMIN_URL."/{$request->id}/recusar", ['reason' => 'x'])->assertSessionHasErrors('request');

        $this->assertSame(5000, $this->customer->fresh()->balance_cents);
        $this->assertSame([$this->admin->id, "Pedido nº {$request->id}"], array_values(BalanceEntry::sole()->only('created_by', 'detail')));
        Notification::assertSentToTimes($this->customer, CreditRequestDecided::class, 1);
        $this->get(self::ADMIN_URL)->assertInertia(fn (Assert $page) => $page->has('pending', 0)->has('closed.data', 1)->where('auth.user.pendingCredits', 0));
    }

    public function test_rejection_needs_a_reason_and_keeps_the_balance(): void
    {
        $request = $this->request();
        $this->as($this->admin)->post(self::ADMIN_URL."/{$request->id}/recusar")->assertSessionHasErrors('reason');
        $this->post(self::ADMIN_URL."/{$request->id}/recusar", ['reason' => 'Pix não encontrado'])->assertSessionHasNoErrors();

        $this->assertSame(0, BalanceEntry::count());
        Notification::assertSentTo($this->customer, CreditRequestDecided::class, fn (CreditRequestDecided $mail) => str_contains($mail->toMail($this->customer)->render()->toHtml(), 'Pix não encontrado'));
        $this->as($this->customer)->get('/creditos')->assertInertia(fn (Assert $page) => $page->where('requests.0.reason', 'Pix não encontrado'));
    }

    public function test_customer_has_one_open_request_and_can_cancel_only_their_own(): void
    {
        $this->as($this->customer);
        foreach (['', '0', '-5', 'abc'] as $amount) {
            $this->post('/creditos', ['amount' => $amount])->assertSessionHasErrors('amount');
        }
        $this->post('/creditos', ['amount' => '20'])->assertSessionHasNoErrors();
        $this->post('/creditos', ['amount' => '30'])->assertSessionHasErrors('request');
        $request = CreditRequest::sole();

        $this->as(User::factory()->create())->delete("/creditos/{$request->id}")->assertNotFound();
        $this->get('/creditos')->assertInertia(fn (Assert $page) => $page->has('requests', 0));

        $this->as($this->customer)->delete("/creditos/{$request->id}")->assertSessionHasNoErrors();
        $this->as($this->admin)->post(self::ADMIN_URL."/{$request->id}/confirmar")->assertSessionHasErrors('request');
        $this->assertSame(0, $this->customer->fresh()->balance_cents);
        Notification::assertNothingSent();
        $this->as($this->customer)->post('/creditos', ['amount' => '30'])->assertSessionHasNoErrors();
    }

    public function test_instructions_are_saved_by_admin_and_shown_to_customer(): void
    {
        $this->as($this->admin)->put(self::ADMIN_URL.'/instrucoes', ['instructions' => "Pix: loja@example.com\nRestaurante"])->assertSessionHasNoErrors();
        $this->put(self::ADMIN_URL.'/instrucoes', ['instructions' => str_repeat('a', 1001)])->assertSessionHasErrors('instructions');
        $this->as($this->customer)->get('/creditos')->assertInertia(fn (Assert $page) => $page->where('instructions', "Pix: loja@example.com\nRestaurante")->missing('auth.user.pendingCredits'));
        $this->post(self::ADMIN_URL.'/'.$this->request()->id.'/confirmar')->assertForbidden();
    }
}
