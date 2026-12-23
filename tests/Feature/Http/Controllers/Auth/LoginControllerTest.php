<?php

declare(strict_types = 1);

use App\Models\User;

test('each role lands on its own page', function (): void {
    $this->actingAs(User::factory()->create())->get(route('home'))->assertRedirect(route('reservations.index'));
    $this->flushSession()->actingAs(User::factory()->attendant()->create())->get(route('home'))->assertRedirect(route('admin.reservations.index'));
    $this->flushSession()->actingAs(User::factory()->admin()->create())->get(route('home'))->assertRedirect(route('admin.menu.edit'));
});

test('five wrong passwords block even the right one', function (): void {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'errada'])->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('user logs in and out', function (): void {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
    $this->delete(route('logout'));
    $this->assertGuest();
});

test('inactive user cannot log in', function (): void {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});
