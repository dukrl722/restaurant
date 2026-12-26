<?php

declare(strict_types = 1);

use App\Actions\Balance\PostBalanceEntry;
use App\Enums\EntryType;
use App\Models\AlertSetting;
use App\Models\BalanceEntry;
use App\Models\User;
use App\Notifications\LowBalance;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    $this->customer = User::factory()->create();
    $this->post     = fn(EntryType $type, int $cents): BalanceEntry => resolve(PostBalanceEntry::class)->handle($this->customer, $type, $cents, 'x');
});

test('low balance is notified once until new credits arrive', function (): void {
    ($this->post)(EntryType::Credit, 5000);
    ($this->post)(EntryType::Adjustment, -2500);
    ($this->post)(EntryType::Refund, 1000);
    ($this->post)(EntryType::Adjustment, -1000);
    Notification::assertSentToTimes($this->customer, LowBalance::class, 1);

    ($this->post)(EntryType::Credit, 5000);
    ($this->post)(EntryType::Adjustment, -5000);
    Notification::assertSentToTimes($this->customer, LowBalance::class, 2);
});

test('low balance is silent at the limit, for who opted out, for inactive users and when disabled', function (): void {
    ($this->post)(EntryType::Credit, 5200);
    ($this->post)(EntryType::Adjustment, -2200);

    $this->customer->forceFill(['low_balance_alert' => false])->save();
    ($this->post)(EntryType::Adjustment, -100);
    $this->customer->forceFill(['low_balance_alert' => true, 'active' => false])->save();
    ($this->post)(EntryType::Adjustment, -100);
    AlertSetting::current()->update(['low_balance_cents' => 0]);
    $this->customer->forceFill(['active' => true])->save();
    ($this->post)(EntryType::Adjustment, -2800);

    Notification::assertNothingSent();
});
