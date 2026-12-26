<?php

declare(strict_types = 1);

namespace App\Notifications;

use App\Models\User;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CreditsAdded extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public int $amountCents, public int $balanceCents) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function shouldSend(User $user, string $channel): bool
    {
        return $user->active;
    }

    public function toMail(User $user): MailMessage
    {
        return new MailMessage()
            ->subject(__('Your credits were added'))
            ->line(__('The restaurant added R$ :amount to your balance.', ['amount' => Money::toReais($this->amountCents)]))
            ->line(__('Your balance is now R$ :amount.', ['amount' => Money::toReais($this->balanceCents)]))
            ->action(__('Reserve'), route('reservations.index'));
    }
}
