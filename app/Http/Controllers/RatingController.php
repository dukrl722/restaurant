<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Reservations\RateReservationItem;
use App\Http\Requests\UpdateRatingRequest;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class RatingController extends Controller
{
    public function update(UpdateRatingRequest $request, #[CurrentUser] User $user, ReservationItem $item, RateReservationItem $rateReservationItem): RedirectResponse
    {
        $rateReservationItem->handle($user, $item, $request->integer('rating'), $request->validated('comment'));

        return back()->with('status', __('Rating for :dish saved. Thank you!', ['dish' => $item->dish_name]));
    }
}
