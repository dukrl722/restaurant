<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $type = $request->enum('type', EntryType::class);

        return Inertia::render('History', [
            'type'    => $type?->value,
            'types'   => array_map(fn(EntryType $t): array => ['key' => $t->value, 'name' => $t->pluralLabel()], EntryType::cases()),
            'ratings' => ReservationItem::query()->rateableBy($user)->with('reservation.items')->get()
                ->sortByDesc(fn(ReservationItem $item) => $item->reservation->served_at)->values()
                ->map(fn(ReservationItem $item): array => [
                    'id'   => $item->id,
                    'dish' => $item->dish_name,
                    'meal' => $item->reservation->title(),
                    ...$item->only('rating', 'comment'),
                ]),
            'entries' => $user->balanceEntries()
                ->when($type, fn($query) => $query->where('type', $type))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn(BalanceEntry $entry): array => $entry->toRow()),
        ]);
    }
}
