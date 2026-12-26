<?php

declare(strict_types = 1);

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

    public function shouldSend(User $user, string $channel): bool
    {
        return $user->active && $user->deadline_reminder
            && !$this->setting()->isLateFor(CarbonImmutable::parse($this->date))
            && $user->reservations()->where('date', $this->date)->where('meal', $this->meal)->doesntExist();
    }

    public function toMail(User $user): MailMessage
    {
        $setting = $this->setting();
        $price   = $setting->priceFor($user->category);
        $lunch   = $this->meal === Meal::Lunch;
        $time    = ['time' => $setting->deadline];
        $late    = $setting->lateFeeFor($user->category) > 0
            ? __('After that time, the meal costs R$ :fee more and the reservation cannot be cancelled.', ['fee' => Money::toReais($setting->lateFeeFor($user->category))])
            : __('After that time, the reservation cannot be cancelled.');

        $mail = new MailMessage()
            ->subject($lunch ? __('Reserve today\'s lunch by :time', $time) : __('Reserve today\'s dinner by :time', $time))
            ->line($lunch ? __('You have not reserved today\'s lunch yet. The deadline is :time.', $time) : __('You have not reserved today\'s dinner yet. The deadline is :time.', $time))
            ->line($late);

        if ($user->balance_cents < $price) {
            $mail->line(__('Attention: your balance is R$ :balance, and the meal costs R$ :price. Contact the administration to add credits before reserving.', ['balance' => Money::toReais($user->balance_cents), 'price' => Money::toReais($price)]));
        }

        return $mail
            ->action(__('Reserve'), route('reservations.index', ['date' => $this->date]))
            ->line(__('To stop receiving this reminder, turn it off in “My account”.'));
    }

    private function setting(): MealSetting
    {
        return MealSetting::query()->where('meal', $this->meal)->firstOrFail();
    }
}
