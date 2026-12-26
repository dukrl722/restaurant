<?php

declare(strict_types = 1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountCreated extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public string $token) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $days = intdiv(config()->integer('auth.passwords.invitations.expire'), 60 * 24);

        return new MailMessage()
            ->subject(__('Your access to :app', ['app' => config()->string('app.name')]))
            ->line(__('Your account has been created. Choose a password to get started.'))
            ->action(__('Create password'), route('invitation.create', ['token' => $this->token, 'email' => $user->email]))
            ->line(__('The link is valid for :days days.', ['days' => $days]));
    }
}
