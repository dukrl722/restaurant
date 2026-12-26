<?php

declare(strict_types = 1);

use App\Enums\CreditRequestStatus;
use App\Models\BalanceEntry;
use App\Models\CreditRequest;
use App\Models\User;
use App\Notifications\CreditRequestDecided;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Notification::fake();
    $this->customer = User::factory()->create();
    $this->admin    = User::factory()->admin()->create();
});

test('balance changes only when the payment is confirmed, and only once', function (): void {
    $this->actingAs($this->customer)->post(route('credits.store'), ['amount' => '50,00', 'status' => 'approved'])->assertSessionHasNoErrors();
    $credit = CreditRequest::query()->sole();
    expect($credit->amount_cents)->toBe(5000)
        ->and($credit->status)->toBe(CreditRequestStatus::Pending)
        ->and($this->customer->fresh()->balance_cents)->toBe(0);

    $this->flushSession()->actingAs($this->admin)->get(route('admin.credits.index'))
        ->assertInertia(fn(Assert $page) => $page->has('pending', 1)->where('auth.user.pendingCredits', 1));
    $this->post(route('admin.credits.approval.store', $credit))->assertSessionHasNoErrors();
    $this->post(route('admin.credits.approval.store', $credit))->assertSessionHasErrors('request');
    $this->post(route('admin.credits.rejection.store', $credit), ['reason' => 'x'])->assertSessionHasErrors('request');

    expect($this->customer->fresh()->balance_cents)->toBe(5000)
        ->and(BalanceEntry::query()->sole()->created_by)->toBe($this->admin->id);
    Notification::assertSentToTimes($this->customer, CreditRequestDecided::class, 1);
    $this->get(route('admin.credits.index'))->assertInertia(fn(Assert $page) => $page->has('pending', 0)->has('closed.data', 1)->where('auth.user.pendingCredits', 0));
});

test('rejection needs a reason, keeps the balance and tells the customer', function (): void {
    $credit = CreditRequest::factory()->for($this->customer)->create();
    $url    = route('admin.credits.rejection.store', $credit);
    $this->actingAs($this->admin)->post($url)->assertSessionHasErrors('reason');
    $this->post($url, ['reason' => 'Pix não encontrado'])->assertSessionHasNoErrors();

    expect(BalanceEntry::query()->count())->toBe(0)->and($credit->fresh()->reason)->toBe('Pix não encontrado');
    Notification::assertSentTo($this->customer, fn(CreditRequestDecided $mail): bool => $mail->rejectionReason === 'Pix não encontrado');
});

test('invalid amounts and a second open request are rejected', function (): void {
    $this->actingAs($this->customer);

    foreach (['', '0', '-5', 'abc'] as $amount) {
        $this->post(route('credits.store'), ['amount' => $amount])->assertSessionHasErrors('amount');
    }

    $this->post(route('credits.store'), ['amount' => '20'])->assertSessionHasNoErrors();
    $this->post(route('credits.store'), ['amount' => '30'])->assertSessionHasErrors('request');
});

test('customer cancels only their own request, which can no longer be approved', function (): void {
    $credit = CreditRequest::factory()->for($this->customer)->create();
    $url    = route('credits.cancellation.store', $credit);

    $this->actingAs(User::factory()->create())->post($url)->assertNotFound();
    $this->flushSession()->actingAs($this->customer)->post($url)->assertSessionHasNoErrors();
    $this->flushSession()->actingAs($this->admin)->post(route('admin.credits.approval.store', $credit))->assertSessionHasErrors('request');

    expect($this->customer->fresh()->balance_cents)->toBe(0);
    Notification::assertNothingSent();
});

test('instructions saved by the admin reach the customer', function (): void {
    $this->actingAs($this->admin)->put(route('admin.credits.instructions.update'), ['instructions' => 'Pix: loja@example.com'])->assertSessionHasNoErrors();
    $this->put(route('admin.credits.instructions.update'), ['instructions' => str_repeat('a', 1001)])->assertSessionHasErrors('instructions');

    $this->flushSession()->actingAs($this->customer)->get(route('credits.index'))
        ->assertInertia(fn(Assert $page) => $page->where('instructions', 'Pix: loja@example.com')->missing('auth.user.pendingCredits'));
});
