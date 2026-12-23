<?php

namespace App\Http\Controllers;

use App\Enums\EntryType;
use App\Models\BalanceEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $type = EntryType::tryFrom($request->string('tipo')->toString());

        return Inertia::render('History', [
            'type' => $type?->value,
            'types' => collect(EntryType::cases())->map(fn (EntryType $t) => ['key' => $t->value, 'name' => $t->label().'s']),
            'entries' => $request->user()->balanceEntries()
                ->when($type, fn ($query) => $query->where('type', $type))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (BalanceEntry $entry) => $entry->toRow()),
        ]);
    }
}
