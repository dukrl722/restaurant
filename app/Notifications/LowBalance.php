<?php

declare(strict_types = 1);

namespace App\Notifications;

use App\Models\AlertSetting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowBalance extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function shouldSend(User $user, string $channel): bool
    {
        return $user->active && $user->low_balance_alert && $user->balance_cents < AlertSetting::current()->low_balance_cents;
    }

    public function toMail(User $user): MailMessage
    {
        return new MailMessage()
            ->subject(__('Your balance is low'))
            ->line(__('Your current balance is R$ :amount.', ['amount' => Money::toReais($user->balance_cents)]))
            ->line(__('To add credits, contact the restaurant administration.'))
            ->action(__('See history'), route('history.index'))
            ->line(__('To stop receiving this alert, turn it off in “My account”.'));
    }
}
