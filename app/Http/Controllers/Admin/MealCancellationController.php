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
            0       => 'Nenhuma reserva para cancelar: já estavam canceladas ou servidas.',
            1       => 'Reserva cancelada. O valor voltou para o saldo do cliente, que será avisado por e-mail.',
            default => "{$count} reservas canceladas. Os valores voltaram para o saldo dos clientes, que serão avisados por e-mail.",
        });
    }
}
