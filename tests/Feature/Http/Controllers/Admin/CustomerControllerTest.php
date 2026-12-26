<?php

declare(strict_types = 1);

use App\Enums\CustomerCategory;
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
    $this->post(route('admin.customers.store'), ['name' => 'Ana', 'email' => 'ana@example.com', 'category' => 'visitor', 'role' => 'admin'])->assertSessionHasNoErrors();

    $customer = User::query()->firstWhere('email', 'ana@example.com');
    expect($customer->role)->toBe(Role::Customer)->and($customer->category)->toBe(CustomerCategory::Visitor);
    Notification::assertSentTo($customer, AccountCreated::class);
});

test('email must be unique except for the same customer', function (): void {
    [$customer, $other] = User::factory(2)->create();
    $url                = route('admin.customers.update', $customer);

    $this->post(route('admin.customers.store'), ['name' => 'X', 'email' => $customer->email, 'category' => 'student'])->assertSessionHasErrors('email');
    $this->put($url, ['name' => 'Novo nome', 'email' => $other->email, 'category' => 'student'])->assertSessionHasErrors('email');
    $this->put($url, ['name' => 'Novo nome', 'email' => $customer->email, 'category' => 'employee', 'registration' => 'S-10'])->assertSessionHasNoErrors();
    expect($customer->fresh()->only('name', 'category'))->toBe(['name' => 'Novo nome', 'category' => CustomerCategory::Employee]);
});

test('category must be one of the known ones', function (): void {
    foreach ([[], ['category' => 'director']] as $category) {
        $this->post(route('admin.customers.store'), ['name' => 'Ana', 'email' => 'ana@example.com', ...$category])->assertSessionHasErrors('category');
    }
});

test('registration number is unique and only visitors go without it', function (): void {
    $taken = User::factory()->create(['registration' => '20260001']);
    $data  = ['name' => 'Ana', 'email' => 'ana@example.com', 'category' => 'student'];

    foreach ([null, '20260001', '2026 0002', str_repeat('1', 31)] as $registration) {
        $this->post(route('admin.customers.store'), [...$data, 'registration' => $registration])->assertSessionHasErrors('registration');
    }

    $this->post(route('admin.customers.store'), [...$data, 'registration' => '0012/26-A'])->assertSessionHasNoErrors();
    expect(User::query()->firstWhere('email', 'ana@example.com')->registration)->toBe('0012/26-A');

    foreach (['bia@example.com', 'caio@example.com'] as $email) {
        $this->post(route('admin.customers.store'), ['name' => 'Visita', 'email' => $email, 'category' => 'visitor'])->assertSessionHasNoErrors();
    }

    $this->put(route('admin.customers.update', $taken), ['name' => 'Novo nome', 'email' => $taken->email, 'category' => 'student', 'registration' => '20260001'])->assertSessionHasNoErrors();
});

test('search lists only matching customers', function (): void {
    $match = User::factory()->create(['name' => 'Beatriz Lima', 'email' => 'bia@example.com', 'registration' => '20260077']);
    User::factory()->create(['name' => 'Carlos', 'email' => 'carlos@example.com']);

    foreach (['lima', '0077'] as $search) {
        $this->get(route('admin.customers.index', ['search' => $search]))->assertInertia(fn(Assert $page) => $page->has('customers.data', 1)->where('customers.data.0.id', $match->id));
    }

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
