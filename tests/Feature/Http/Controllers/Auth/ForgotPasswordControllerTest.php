<?php

declare(strict_types = 1);

use App\Models\User;
use App\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('the answer is the same whether or not the account exists', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $answers = array_map(function (string $email): mixed {
        $this->post(route('password.email'), ['email' => $email])->assertSessionHasNoErrors();

        return session('status');
    }, [$user->email, 'ninguem@example.com']);

    expect($answers[0])->toBe($answers[1]);
    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});
