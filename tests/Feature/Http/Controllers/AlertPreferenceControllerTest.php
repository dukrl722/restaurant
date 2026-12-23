<?php

declare(strict_types = 1);

use App\Models\User;

test('customer changes only their own alert preferences', function (): void {
    $customer = User::factory()->create();

    $this->actingAs($customer)->put(route('account.alerts.update'), ['low_balance_alert' => false, 'deadline_reminder' => true, 'balance_cents' => 999])->assertSessionHasNoErrors();
    expect($customer->fresh()->only('low_balance_alert', 'deadline_reminder', 'balance_cents'))
        ->toBe(['low_balance_alert' => false, 'deadline_reminder' => true, 'balance_cents' => 0]);

    $this->put(route('account.alerts.update'), ['low_balance_alert' => 'talvez'])->assertSessionHasErrors(['low_balance_alert', 'deadline_reminder']);
});
