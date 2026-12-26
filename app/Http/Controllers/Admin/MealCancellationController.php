<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Reservations\CancelReservationsByRestaurant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelMealRequest;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class MealCancellationController extends Controller
{
    public function store(CancelMealRequest $request, #[CurrentUser] User $user, CancelReservationsByRestaurant $cancelReservationsByRestaurant): RedirectResponse
    {
        $reservations = Reservation::query()->active()->where($request->safe(['date', 'meal']))->get('id');
        $count        = $cancelReservationsByRestaurant->handle(array_values($reservations->modelKeys()), $request->string('reason')->toString(), $user);

        return back()->with('status', match ($count) {
            0       => __('No reservations to cancel: they were already cancelled or served.'),
            1       => __('Reservation cancelled. The amount is back in the customer\'s balance, and they will be notified by email.'),
            default => __('Reservations cancelled: :count. The amounts are back in the customers\' balances, and they will be notified by email.', ['count' => $count]),
        });
    }
}
