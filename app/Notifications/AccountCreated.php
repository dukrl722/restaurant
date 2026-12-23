<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountCreated extends Notification
{
    public function __construct(public string $token) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $days = intdiv(config('auth.passwords.invitations.expire'), 60 * 24);

        return (new MailMessage)
            ->subject('Seu acesso ao '.config('app.name'))
            ->line('Sua conta foi criada. Escolha uma senha para começar a usar.')
            ->action('Criar senha', route('invitation.show', ['token' => $this->token, 'email' => $user->email]))
            ->line("O link vale por {$days} dias.");
    }
}
