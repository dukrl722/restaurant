<?php

declare(strict_types = 1);

namespace App\Notifications;

use App\Models\User;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public string $reservation, public int $refundCents, public string $reason) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return new MailMessage()
            ->subject(__('Your reservation was cancelled'))
            ->line(__('The restaurant had to cancel this reservation:'))
            ->line($this->reservation)
            ->line(__('Reason: :reason', ['reason' => $this->reason]))
            ->line(__('R$ :amount is already back in your balance.', ['amount' => Money::toReais($this->refundCents)]))
            ->action(__('See history'), route('history.index'));
    }
}
