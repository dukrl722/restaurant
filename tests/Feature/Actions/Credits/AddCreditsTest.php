<?php

declare(strict_types = 1);

use App\Actions\Credits\AddCredits;
use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Models\BalanceEntry;
use App\Models\User;
use App\Notifications\CreditsAdded;
use Illuminate\Support\Facades\Notification;

test('adding credits records who did it and tells the customer', function (): void {
    Notification::fake();
    $customer = User::factory()->withBalance(1000)->create();
    $admin    = User::factory()->admin()->create();

    resolve(AddCredits::class)->handle($customer, 5000, PaymentMethod::Cash, 'Envelope 3', $admin);

    $entry = BalanceEntry::query()->sole();
    expect($customer->fresh()->balance_cents)->toBe(6000)
        ->and($entry->type)->toBe(EntryType::Credit)
        ->and($entry->created_by)->toBe($admin->id)
        ->and($entry->detail)->toBe('Envelope 3');
    Notification::assertSentTo($customer, fn(CreditsAdded $mail): bool => $mail->amountCents === 5000 && $mail->balanceCents === 6000);
});

test('a deactivated customer gets the credits but no email', function (): void {
    $customer = User::factory()->inactive()->create();

    expect(new CreditsAdded(5000, 5000)->shouldSend($customer, 'mail'))->toBeFalse();
});
