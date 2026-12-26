<?php

declare(strict_types = 1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

beforeEach(function (): void {
    $this->freezeTime();
    $this->customer = User::factory()->create();
    $this->data     = ['token' => Password::broker('invitations')->createToken($this->customer), 'email' => $this->customer->email, 'password' => 'senha-da-ana', 'password_confirmation' => 'senha-da-ana'];
});

test('invitation sets the password within a week', function (): void {
    $this->travel(6)->days();
    $this->post(route('invitation.store'), $this->data)->assertSessionHasNoErrors();

    expect(Hash::check('senha-da-ana', $this->customer->fresh()->password))->toBeTrue();
});

test('invitation is not valid as a password reset link', function (): void {
    $this->post(route('password.update'), $this->data)->assertSessionHasErrors('email');
});

test('expired invitation is rejected', function (): void {
    $this->travel(8)->days();
    $this->post(route('invitation.store'), $this->data)->assertSessionHasErrors('email');
});
