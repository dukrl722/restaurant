<?php

declare(strict_types = 1);

use App\Models\User;

test('customer deactivated while connected is logged out, and comes back when reactivated', function (): void {
    $customer = User::factory()->create();
    $admin    = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.customers.deactivation.store', $customer))->assertSessionHasNoErrors();
    $this->flushSession()->actingAs($customer->fresh())->get(route('reservations.index'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->flushSession()->actingAs($admin)->post(route('admin.customers.reactivation.store', $customer))->assertSessionHasNoErrors();
    $this->flushSession()->actingAs($customer->fresh())->get(route('reservations.index'))->assertOk();
});
