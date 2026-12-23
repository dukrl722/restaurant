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
            ->subject('Sua reserva foi cancelada')
            ->line('O restaurante precisou cancelar esta reserva:')
            ->line($this->reservation)
            ->line("Motivo: {$this->reason}")
            ->line('O valor de R$ ' . Money::toReais($this->refundCents) . ' já voltou para o seu saldo.')
            ->action('Ver histórico', route('history.index'));
    }
}
