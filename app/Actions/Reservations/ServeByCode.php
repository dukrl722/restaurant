<?php

declare(strict_types = 1);

namespace App\Actions\Reservations;

use App\Enums\Meal;
use App\Enums\Role;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class ServeByCode
{
    public function __construct(private readonly ServeReservation $serveReservation) {}

    public function handle(string $code, Meal $meal): Reservation
    {
        $customer = User::query()->where('role', Role::Customer)
            ->when(
                str_starts_with($code, '#'),
                fn($query) => $query->whereKey((int) substr($code, 1)),
                fn($query) => $query->where('registration', $code),
            )->first();

        if ($customer === null) {
            $this->fail(__('No customer has the code :code.', ['code' => $code]));
        }

        $reservations = Reservation::query()->active()->whereBelongsTo($customer)->where('date', CarbonImmutable::today()->toDateString())->get();
        $reservation  = $reservations->firstWhere('meal', $meal);

        if ($reservation === null) {
            $other = $reservations->first();

            $this->fail($other === null
                ? __(':name has no reservation for today.', ['name' => $customer->name])
                : __(':name has no reservation for this meal, only for :meal at :time.', ['name' => $customer->name, 'meal' => mb_strtolower($other->meal->label()), 'time' => $other->time]));
        }

        $this->serveReservation->handle($reservation);

        return $reservation;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['code' => $message]);
    }
}
