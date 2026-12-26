<?php

declare(strict_types = 1);

use App\Enums\Role;
use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
});

test('new customer is invited and never gets another role', function (): void {
    Notification::fake();
    $this->post(route('admin.customers.store'), ['name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'admin'])->assertSessionHasNoErrors();

    $customer = User::query()->firstWhere('email', 'ana@example.com');
    expect($customer->role)->toBe(Role::Customer);
    Notification::assertSentTo($customer, AccountCreated::class);
});

test('email must be unique except for the same customer', function (): void {
    [$customer, $other] = User::factory(2)->create();
    $url                = route('admin.customers.update', $customer);

    $this->post(route('admin.customers.store'), ['name' => 'X', 'email' => $customer->email])->assertSessionHasErrors('email');
    $this->put($url, ['name' => 'Novo nome', 'email' => $other->email])->assertSessionHasErrors('email');
    $this->put($url, ['name' => 'Novo nome', 'email' => $customer->email])->assertSessionHasNoErrors();
    expect($customer->fresh()->name)->toBe('Novo nome');
});

test('search lists only matching customers', function (): void {
    $match = User::factory()->create(['name' => 'Beatriz Lima', 'email' => 'bia@example.com']);
    User::factory()->create(['name' => 'Carlos', 'email' => 'carlos@example.com']);

    $this->get(route('admin.customers.index', ['search' => 'lima']))->assertInertia(fn(Assert $page) => $page->has('customers.data', 1)->where('customers.data.0.id', $match->id));
    $this->get(route('admin.customers.index'))->assertInertia(fn(Assert $page) => $page->has('customers.data', 2));
    $this->get(route('admin.customers.index', ['search' => '%']))->assertInertia(fn(Assert $page) => $page->has('customers.data', 0));
});

test('staff accounts are not managed as customers', function (): void {
    $attendant = User::factory()->attendant()->create();

    $this->get(route('admin.customers.edit', $attendant))->assertNotFound();
    $this->post(route('admin.customers.deactivation.store', $attendant))->assertNotFound();
    $this->post(route('admin.customers.balance-entries.store', $attendant), ['operation' => 'add', 'amount' => '10'])->assertNotFound();
    expect($attendant->fresh()->active)->toBeTrue();
});
