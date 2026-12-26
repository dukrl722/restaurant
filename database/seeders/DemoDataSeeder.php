<?php

declare(strict_types = 1);

namespace Database\Seeders;

use App\Actions\Balance\PostBalanceEntry;
use App\Actions\Credits\AddCredits;
use App\Actions\Menus\CloseDay;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CancelReservationsByRestaurant;
use App\Actions\Reservations\RateReservationItem;
use App\Actions\Reservations\ReserveMeal;
use App\Actions\Reservations\ServeReservation;
use App\Enums\CustomerCategory;
use App\Enums\EntryType;
use App\Enums\Meal;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\BalanceEntry;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class DemoDataSeeder extends Seeder
{
    private const array CUSTOMERS = [
        'Ana Souza', 'Bruno Lima', 'Carla Mendes', 'Diego Rocha', 'Elisa Martins',
        'Fábio Nunes', 'Gabriela Alves', 'Henrique Dias', 'Isabela Castro', 'João Pereira',
    ];

    private const array CATEGORIES = [
        CustomerCategory::Student, CustomerCategory::Student, CustomerCategory::Employee, CustomerCategory::Student, CustomerCategory::Visitor,
        CustomerCategory::Student, CustomerCategory::Student, CustomerCategory::Employee, CustomerCategory::Student, CustomerCategory::Visitor,
    ];

    private const array NOTES = ['Alergia a amendoim', 'Sem cebola, por favor', 'Intolerância a lactose', 'Pouco sal'];

    private const array PAYMENTS = [PaymentMethod::Cash, PaymentMethod::Pix, PaymentMethod::Card];

    private const array REVIEWS = [
        [5, 'Muito bom, bem temperado.'], [4, null], [5, null], [3, 'Chegou um pouco frio.'],
        [4, 'Porção na medida certa.'], [2, 'Achei salgado.'], [5, 'O melhor da semana!'], [4, null],
    ];

    private const array TIMES = ['lunch' => ['11:30', '12:00', '12:30', '13:00'], 'dinner' => ['18:30', '19:00', '19:30', '20:00']];

    public function __construct(
        private readonly PostBalanceEntry $postBalanceEntry,
        private readonly AddCredits $addCredits,
        private readonly ReserveMeal $reserveMeal,
        private readonly CancelReservation $cancelReservation,
        private readonly CancelReservationsByRestaurant $cancelByRestaurant,
        private readonly ServeReservation $serveReservation,
        private readonly RateReservationItem $rateReservationItem,
        private readonly CloseDay $closeDay,
    ) {}

    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            $this->command?->warn('Demo data is only created in the local environment.');

            return;
        }

        $tester = User::query()->firstWhere('email', 'cliente@example.com');
        $admin  = User::query()->firstWhere('email', 'admin@example.com');

        if (!$tester || !$admin || Reservation::query()->exists() || User::query()->where('role', Role::Customer)->count() > 1) {
            $this->command?->warn('Demo data needs the test accounts and no reservations or other customers.');

            return;
        }

        $locale = App::getLocale();
        Notification::fake();
        App::setLocale('pt_BR');

        try {
            DB::transaction(fn() => $this->simulate($tester, $admin));
        } finally {
            Date::setTestNow();
            App::setLocale($locale);
        }
    }

    private function simulate(User $tester, User $admin): void
    {
        $today = CarbonImmutable::today();
        $start = $today->subWeeks(6)->startOfWeek();
        $this->callSilent(DemoMenuSeeder::class, ['from' => $start, 'days' => 40]);
        $this->addMissingMenu($today);

        BalanceEntry::query()->where('user_id', $tester->id)->update(['created_at' => $start->setTime(8, 0)]);
        $customers = [$tester, ...$this->createCustomers()];

        for ($day = $start, $n = 0; $day->isBefore($today); $day = $day->addDay()) {
            if ($day->isWeekday()) {
                $this->simulateDay($day, $n++, $customers, $admin, $day->isAfter($today->subDays(9)));
            }
        }

        $this->prepareToday($today, $customers, $admin);
        $this->prepareAccounts($today, $customers, $admin);
    }

    private function addMissingMenu(CarbonImmutable $day): void
    {
        foreach (['lunch' => ['Frango grelhado', 'Lasanha de berinjela'], 'dinner' => ['Escondidinho de carne', 'Risoto de abóbora']] as $meal => $names) {
            if (Dish::query()->where('date', $day->toDateString())->where('meal', $meal)->doesntExist()) {
                foreach ($names as $position => $name) {
                    Dish::query()->create(['date' => $day->toDateString(), 'meal' => $meal, 'name' => $name, 'position' => $position]);
                }
            }
        }
    }

    /** @return list<User> */
    private function createCustomers(): array
    {
        return array_map(function (string $name, CustomerCategory $category, int $number): User {
            $email = str($name)->ascii()->lower()->replace(' ', '.')->append('@example.com')->toString();

            return User::factory()->create(['name' => $name, 'email' => $email, 'locale' => 'pt_BR', 'category' => $category, 'registration' => $category === CustomerCategory::Visitor ? null : '2026' . str_pad((string) $number, 4, '0', STR_PAD_LEFT)]);
        }, self::CUSTOMERS, self::CATEGORIES, range(1, count(self::CUSTOMERS)));
    }

    /** @param  list<User>  $customers */
    private function simulateDay(CarbonImmutable $day, int $n, array $customers, User $admin, bool $isRecent): void
    {
        $reservations = [];

        foreach ($customers as $i => $customer) {
            Date::setTestNow($day->setTime(8, $i));
            $this->topUp($customer, $admin, 12000, 10000 + ($i % 3) * 5000);

            if (($i + $n) % 3 !== 0) {
                $isLate = ($i + $n) % 13 === 0;
                Date::setTestNow($day->setTime($isLate ? 10 : 9, 5 + $i));
                $reservations[] = $this->reserve($customer, $day, Meal::Lunch, $i + $n);
            }

            if (($i + $n) % 4 === 0) {
                Date::setTestNow($day->setTime(9, 30 + $i));
                $reservations[] = $this->reserve($customer, $day, Meal::Dinner, $i + $n);
            }
        }

        foreach ($reservations as $k => $reservation) {
            $isLunch = $reservation->meal === Meal::Lunch;

            if (!$isLunch && ($k + $n) % 6 === 0) {
                Date::setTestNow($day->setTime(14, $k));
                $this->cancelReservation->handle($reservation);
            } elseif ($isLunch && $n % 14 === 9 && $k < 3) {
                Date::setTestNow($day->setTime(10, 45));
                $this->cancelByRestaurant->handle([$reservation->id], 'Faltou energia na cozinha', $admin);
            } elseif (($k + $n) % 12 !== 0) {
                Date::setTestNow($day->setTimeFromTimeString($reservation->time)->addMinutes(5 + $k % 20));
                $this->serveReservation->handle($reservation);

                if (!$isRecent || $reservation->user_id !== $customers[0]->id) {
                    $this->review($reservation, $day, $k + $n);
                }
            }
        }
    }

    private function review(Reservation $reservation, CarbonImmutable $day, int $seed): void
    {
        if ($seed % 3 === 0) {
            return;
        }

        Date::setTestNow($day->setTime(21, 0));
        [$rating, $comment] = self::REVIEWS[$seed % count(self::REVIEWS)];

        foreach ($reservation->items as $item) {
            $this->rateReservationItem->handle($reservation->user, $item, $rating, $comment);
        }
    }

    /** @param  list<User>  $customers */
    private function prepareToday(CarbonImmutable $today, array $customers, User $admin): void
    {
        Date::setTestNow($today->setTime(8, 0));

        foreach ($customers as $customer) {
            $this->topUp($customer, $admin, 25000, 25000);
        }

        foreach (array_slice($customers, 1, 7) as $i => $customer) {
            $this->reserve($customer, $today, $i % 2 ? Meal::Lunch : Meal::Dinner, $i);
        }

        $next = $today->nextWeekday();

        foreach (array_slice($customers, 1, 8) as $customer) {
            $this->reserve($customer, $next, Meal::Lunch, 1);
        }

        $after = $next->nextWeekday();
        $this->reserve($customers[0], $after, Meal::Lunch, 2);
        $this->reserve($customers[0], $after, Meal::Dinner, 1);

        foreach (array_slice($customers, 1, 5) as $i => $customer) {
            $this->reserve($customer, $after, $i % 2 ? Meal::Lunch : Meal::Dinner, $i);
        }

        $last = $today->addDays(Reservation::MAX_DAYS_AHEAD);
        $this->closeDay->handle(($last->isWeekend() ? $last->previousWeekday() : $last)->toDateString());
    }

    /** @param  list<User>  $customers */
    private function prepareAccounts(CarbonImmutable $today, array $customers, User $admin): void
    {
        Date::setTestNow($today->setTime(8, 30));
        [, , , , , , , $lowBalance, , $noBalance, $inactive] = $customers;

        foreach ([[$lowBalance, 1500], [$noBalance, 0], [$inactive, 0]] as [$customer, $target]) {
            $balance = $customer->refresh()->balance_cents;
            $this->postBalanceEntry->handle($customer, EntryType::Adjustment, $target - $balance, 'Credits removed', 'Ajuste de teste', author: $admin, paymentMethod: PaymentMethod::None);
        }

        $inactive->forceFill(['active' => false])->save();
    }

    private function topUp(User $customer, User $admin, int $minimum, int $amount): void
    {
        if ($customer->refresh()->balance_cents < $minimum) {
            $this->addCredits->handle($customer, $amount, self::PAYMENTS[$customer->id % count(self::PAYMENTS)], null, $admin);
            $customer->refresh();
        }
    }

    private function reserve(User $customer, CarbonImmutable $day, Meal $meal, int $seed): Reservation
    {
        $setting = MealSetting::query()->where('meal', $meal)->firstOrFail();
        $dishes  = Dish::query()->where('date', $day->toDateString())->where('meal', $meal)->orderBy('position')->pluck('id');
        $price   = $setting->priceFor($customer->category) + ($setting->isLateFor($day) ? $setting->lateFeeFor($customer->category) : 0);
        $notes   = $seed % 9 === 0 ? self::NOTES[$seed % count(self::NOTES)] : null;

        return $this->reserveMeal->handle($customer, $day, $meal, self::TIMES[$meal->value][$seed % 4], $dishes[$seed % $dishes->count()], $notes, $price);
    }
}
