<?php

namespace App\Notifications;

use App\Models\AlertSetting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** O saldo é lido na hora do envio, para valer o total depois de várias reservas juntas. */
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
        return (new MailMessage)
            ->subject('Seu saldo está baixo')
            ->line('Seu saldo atual é de R$ '.Money::toReais($user->balance_cents).'.')
            ->line('Para adicionar créditos, fale com a administração do restaurante.')
            ->action('Ver histórico', route('history'))
            ->line('Para não receber mais este aviso, desligue em "Minha conta".');
    }
}
