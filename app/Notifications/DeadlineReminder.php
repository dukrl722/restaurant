<?php

namespace App\Notifications;

use App\Enums\Meal;
use App\Models\MealSetting;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DeadlineReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public string $date, public Meal $meal) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    /** Se o envio atrasar, o aviso só sai se ainda for útil. */
    public function shouldSend(User $user, string $channel): bool
    {
        return $user->active && $user->deadline_reminder
            && ! $this->setting()->isLateFor(CarbonImmutable::parse($this->date))
            && $user->reservations()->where('date', $this->date)->where('meal', $this->meal)->doesntExist();
    }

    public function toMail(User $user): MailMessage
    {
        $setting = $this->setting();
        $meal = mb_strtolower($this->meal->label());
        $late = $setting->late_fee_cents > 0
            ? 'Depois desse horário, a refeição custa R$ '.Money::toReais($setting->late_fee_cents).' a mais e a reserva não pode ser cancelada.'
            : 'Depois desse horário, a reserva não pode ser cancelada.';

        $mail = (new MailMessage)
            ->subject("Reserve {$this->article()} {$meal} de hoje até as {$setting->deadline}")
            ->line("Você ainda não reservou {$this->article()} {$meal} de hoje. O prazo vai até as {$setting->deadline}.")
            ->line($late);

        if ($user->balance_cents < $setting->price_cents) {
            $mail->line('Atenção: seu saldo é de R$ '.Money::toReais($user->balance_cents).', e a refeição custa R$ '.Money::toReais($setting->price_cents).'. Fale com a administração para adicionar créditos.');
        }

        return $mail
            ->action('Reservar', route('reservations', ['date' => $this->date]))
            ->line('Para não receber mais este lembrete, desligue em "Minha conta".');
    }

    private function setting(): MealSetting
    {
        return MealSetting::where('meal', $this->meal)->firstOrFail();
    }

    private function article(): string
    {
        return $this->meal === Meal::Lunch ? 'o' : 'a';
    }
}
