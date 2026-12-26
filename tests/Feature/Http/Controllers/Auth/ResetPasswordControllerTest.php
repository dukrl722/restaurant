<?php

declare(strict_types = 1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->user  = User::factory()->create();
    $this->reset = fn(array $changes = []): TestResponse => $this->post(route('password.update'), [
        'token' => 'invalido', 'email' => $this->user->email, 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1', ...$changes,
    ]);
});

test('password is changed with a valid link only once', function (): void {
    $token = Password::createToken($this->user);

    ($this->reset)(['token' => $token])->assertSessionHasNoErrors();
    expect(Hash::check('nova-senha-1', $this->user->fresh()->password))->toBeTrue();
    ($this->reset)(['token' => $token])->assertSessionHasErrors('email');
});

test('invalid link and short password are rejected', function (): void {
    ($this->reset)()->assertSessionHasErrors('email');
    ($this->reset)(['password' => 'curta', 'password_confirmation' => 'curta'])->assertSessionHasErrors('password');
    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();
});
