<?php

declare(strict_types = 1);

use App\Models\User;

test('admin adjusts the balance but never below zero', function (): void {
    $customer = User::factory()->withBalance(10000)->create();
    $admin    = User::factory()->admin()->create();
    $url      = route('admin.customers.balance-entries.store', $customer);

    $this->actingAs($admin)->post($url, ['operation' => 'add', 'amount' => '50,50'])->assertSessionHasNoErrors();
    $this->post($url, ['operation' => 'remove', 'amount' => '10'])->assertSessionHasErrors('reason');
    $this->post($url, ['operation' => 'remove', 'amount' => '200', 'reason' => 'Erro'])->assertSessionHasErrors('balance');
    $this->post($url, ['operation' => 'remove', 'amount' => '0,50', 'reason' => 'Erro'])->assertSessionHasNoErrors();

    expect($customer->fresh()->balance_cents)->toBe(15000);
    $this->assertDatabaseHas('balance_entries', ['type' => 'adjustment', 'amount_cents' => -50, 'created_by' => $admin->id, 'detail' => 'Erro']);
});
