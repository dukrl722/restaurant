<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sem motivo, o pedido foi confirmado; com motivo, recusado. */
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
        $amount = 'R$ '.Money::toReais($this->amountCents);

        return $this->rejectionReason === null
            ? (new MailMessage)
                ->subject('Seus créditos foram adicionados')
                ->line("O pagamento foi confirmado, e {$amount} entraram no seu saldo.")
                ->action('Reservar', route('reservations'))
            : (new MailMessage)
                ->subject('Seu pedido de créditos foi recusado')
                ->line("O restaurante recusou o seu pedido de {$amount}.")
                ->line("Motivo: {$this->rejectionReason}")
                ->line('Nada foi adicionado ao seu saldo. Em caso de dúvida, fale com a administração.')
                ->action('Ver meus pedidos', route('credits'));
    }
}
