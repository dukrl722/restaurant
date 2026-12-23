<?php

declare(strict_types = 1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->change = fn(array $changes = []): TestResponse => $this->put(route('account.password.update'), ['current_password' => 'password', 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1', ...$changes]);
});

test('password is changed and who changed it stays connected', function (): void {
    ($this->change)()->assertSessionHasNoErrors();

    expect(Hash::check('nova-senha-1', $this->user->fresh()->password))->toBeTrue();
    $this->get(route('account.edit'))->assertOk();
});

test('wrong, short, unconfirmed and repeated passwords are rejected', function (): void {
    ($this->change)(['current_password' => 'errada'])->assertSessionHasErrors('current_password');
    ($this->change)(['password' => 'curta', 'password_confirmation' => 'curta'])->assertSessionHasErrors('password');
    ($this->change)(['password_confirmation' => 'outra-senha'])->assertSessionHasErrors('password');
    ($this->change)(['password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');

    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();
});
