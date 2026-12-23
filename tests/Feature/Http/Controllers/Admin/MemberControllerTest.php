<?php

declare(strict_types = 1);

use App\Enums\Role;
use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

test('admin invites staff with the chosen role', function (): void {
    Notification::fake();
    $this->post(route('admin.team.store'), ['name' => 'Rita', 'email' => 'rita@example.com', 'role' => 'attendant'])->assertSessionHasNoErrors();

    foreach (['customer', 'dono', null] as $role) {
        $this->post(route('admin.team.store'), ['name' => 'X', 'email' => 'x@example.com', 'role' => $role])->assertSessionHasErrors('role');
    }

    $rita = User::query()->firstWhere('email', 'rita@example.com');
    expect($rita->role)->toBe(Role::Attendant);
    Notification::assertSentTo($rita, AccountCreated::class);
});

test('role and access of others can change', function (): void {
    $member = User::factory()->attendant()->create();

    $this->put(route('admin.team.update', $member), ['name' => 'Novo nome', 'email' => $member->email, 'role' => 'admin'])->assertSessionHasNoErrors();
    $this->post(route('admin.team.deactivation.store', $member))->assertSessionHasNoErrors();
    expect($member->fresh()->only('name', 'role', 'active'))->toBe(['name' => 'Novo nome', 'role' => Role::Admin, 'active' => false]);

    $this->post(route('admin.team.reactivation.store', $member))->assertSessionHasNoErrors();
    expect($member->fresh()->active)->toBeTrue();
});

test('admin cannot change their own role or access, only their data', function (): void {
    $data = ['name' => 'Novo nome', 'email' => $this->admin->email, 'role' => 'attendant'];

    $this->put(route('admin.team.update', $this->admin), $data)->assertSessionHasErrors('role');
    $this->post(route('admin.team.deactivation.store', $this->admin))->assertSessionHasErrors('active');
    $this->put(route('admin.team.update', $this->admin), ['role' => 'admin'] + $data)->assertSessionHasNoErrors();
    expect($this->admin->fresh()->only('name', 'role', 'active'))->toBe(['name' => 'Novo nome', 'role' => Role::Admin, 'active' => true]);
});

test('customers are not managed as staff', function (): void {
    $customer = User::factory()->create();

    $this->get(route('admin.team.edit', $customer))->assertNotFound();
    $this->put(route('admin.team.update', $customer), ['name' => 'X', 'email' => $customer->email, 'role' => 'admin'])->assertNotFound();
    expect($customer->fresh()->isCustomer())->toBeTrue();
});
