<?php

namespace App\Http\Controllers;

use App\Models\ReservationItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RatingController extends Controller
{
    public function update(Request $request, ReservationItem $item): RedirectResponse
    {
        abort_unless($item->reservation->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['rating.*' => 'Escolha uma nota de 1 a 5.'], ['comment' => 'comentário']);

        if (ReservationItem::rateableBy($request->user())->whereKey($item->id)->doesntExist()) {
            throw ValidationException::withMessages(['rating' => 'Este prato não pode mais ser avaliado.']);
        }

        $item->update(['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]);

        return back()->with('status', "Avaliação de {$item->dish_name} salva. Obrigado!");
    }
}
