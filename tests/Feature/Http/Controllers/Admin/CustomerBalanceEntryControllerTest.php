<?php

declare(strict_types = 1);

use App\Models\User;

test('admin adjusts the balance but never below zero', function (): void {
    $customer = User::factory()->withBalance(10000)->create();
    $admin    = User::factory()->admin()->create();
    $url      = route('admin.customers.balance-entries.store', $customer);

    $this->actingAs($admin)->post($url, ['operation' => 'add', 'amount' => '50,50', 'payment_method' => 'cash'])->assertSessionHasNoErrors();
    $this->post($url, ['operation' => 'remove', 'amount' => '10', 'payment_method' => 'cash'])->assertSessionHasErrors('reason');
    $this->post($url, ['operation' => 'remove', 'amount' => '200', 'payment_method' => 'cash', 'reason' => 'Erro'])->assertSessionHasErrors('balance');
    $this->post($url, ['operation' => 'remove', 'amount' => '0,50', 'payment_method' => 'cash', 'reason' => 'Erro'])->assertSessionHasNoErrors();

    $this->post($url, ['operation' => 'add', 'amount' => '5'])->assertSessionHasErrors('payment_method');

    expect($customer->fresh()->balance_cents)->toBe(15000);
    $this->assertDatabaseHas('balance_entries', ['type' => 'adjustment', 'payment_method' => 'cash', 'amount_cents' => -50, 'created_by' => $admin->id, 'detail' => 'Erro']);
});
