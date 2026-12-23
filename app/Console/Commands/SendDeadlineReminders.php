<?php

namespace App\Console\Commands;

use App\Enums\Meal;
use App\Enums\Role;
use App\Models\AlertSetting;
use App\Models\MealSetting;
use App\Models\User;
use App\Notifications\DeadlineReminder;
use App\Services\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Pode rodar quantas vezes for: cada cliente recebe no máximo um lembrete por refeição do dia. */
class SendDeadlineReminders extends Command
{
    protected $signature = 'reservations:remind';

    protected $description = 'Lembra os clientes que ainda não reservaram a refeição de hoje';

    public function handle(Availability $availability): int
    {
        $now = CarbonImmutable::now();
        $today = $now->startOfDay();
        $date = $today->toDateString();
        DB::table('deadline_reminders')->where('date', '<', $today->subDays(30)->toDateString())->delete();

        if (DB::table('closed_days')->where('date', $date)->exists()) {
            return self::SUCCESS;
        }

        $hours = AlertSetting::current()->reminder_hours;
        $settings = MealSetting::all()->keyBy(fn (MealSetting $setting) => $setting->meal->value);

        foreach ($availability->meals($today, $settings, collect()) as $meal) {
            $deadline = $today->setTimeFromTimeString($meal['deadline']);
            $open = $now->isBefore($deadline) && ! $now->isBefore($deadline->subHours($hours));

            if ($open && count($meal['dishes']) > 0 && collect($meal['slots'])->max('left') > 0) {
                $this->remind($date, Meal::from($meal['key']));
            }
        }

        return self::SUCCESS;
    }

    private function remind(string $date, Meal $meal): void
    {
        // Quem reservou e cancelou já decidiu, por isso as canceladas também contam.
        User::where('role', Role::Customer)->where('active', true)->where('deadline_reminder', true)
            ->whereDoesntHave('reservations', fn ($query) => $query->where('date', $date)->where('meal', $meal))
            ->chunkById(200, fn ($users) => $users->each(fn (User $user) => DB::transaction(function () use ($user, $date, $meal): void {
                if (DB::table('deadline_reminders')->insertOrIgnore(['user_id' => $user->id, 'date' => $date, 'meal' => $meal->value])) {
                    $user->notify(new DeadlineReminder($date, $meal));
                }
            }, attempts: 3)));
    }
}
