<?php

declare(strict_types = 1);

namespace App\Notifications;

use App\Models\User;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CreditRequestDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public int $amountCents, public ?string $rejectionReason = null) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $amount = Money::toReais($this->amountCents);

        return $this->rejectionReason === null
            ? new MailMessage()
                ->subject(__('Your credits were added'))
                ->line(__('The payment was confirmed, and R$ :amount was added to your balance.', ['amount' => $amount]))
                ->action(__('Reserve'), route('reservations.index'))
            : new MailMessage()
                ->subject(__('Your credit request was declined'))
                ->line(__('The restaurant declined your request for R$ :amount.', ['amount' => $amount]))
                ->line(__('Reason: :reason', ['reason' => $this->rejectionReason]))
                ->line(__('Nothing was added to your balance. If you have questions, contact the administration.'))
                ->action(__('See my requests'), route('credits.index'));
    }
}
