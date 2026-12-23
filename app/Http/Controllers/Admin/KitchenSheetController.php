<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\TimeSlot;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/** Folha para a cozinha: porções por horário e observações. Inclui as já servidas, para o total do dia não encolher. */
class KitchenSheetController extends Controller
{
    public function __invoke(string $date, Meal $meal): Response
    {
        $day = CarbonImmutable::parse($date);
        // 31 de fevereiro viraria 3 de março.
        abort_unless($day->toDateString() === $date, 404);
        $reservations = Reservation::active()->with(['items', 'user:id,name'])->where('date', $date)->where('meal', $meal)->orderBy('time')->orderBy('id')->get();
        $times = $reservations->pluck('time')->unique()->values();

        return Inertia::render('Admin/KitchenSheet', [
            'date' => $date,
            'title' => $meal->label().', '.$day->locale('pt_BR')->isoFormat('dddd, D [de] MMMM'),
            'printedAt' => now()->format('d/m/Y, H:i'),
            'warning' => $this->warning($day, $meal),
            'times' => $times->map(fn (string $time) => ['time' => $time, 'total' => $reservations->where('time', $time)->sum('quantity')]),
            'total' => $reservations->sum('quantity'),
            'dishes' => $reservations->flatMap(fn (Reservation $r) => $r->items->map(fn (ReservationItem $item) => ['name' => $item->dish_name, 'time' => $r->time, 'quantity' => $item->quantity]))
                ->groupBy('name')->sortKeys()->map(fn ($items, string $name) => [
                    'name' => $name,
                    'quantities' => $times->map(fn (string $time) => $items->where('time', $time)->sum('quantity')),
                    'total' => $items->sum('quantity'),
                ])->values(),
            'notes' => $reservations->filter(fn (Reservation $r) => filled($r->notes))
                ->map(fn (Reservation $r) => ['id' => $r->id, 'time' => $r->time, 'customer' => $r->user->name, 'items' => $r->summary(), 'notes' => $r->notes])->values(),
        ]);
    }

    private function warning(CarbonImmutable $day, Meal $meal): ?string
    {
        $setting = MealSetting::where('meal', $meal)->firstOrFail();
        if (! $setting->isLateFor($day)) {
            return "Os números ainda podem mudar: o prazo vai até as {$setting->deadline} do dia.";
        }

        $last = TimeSlot::where('meal', $meal)->max('time');

        return $last && $day->setTimeFromTimeString($last)->isFuture()
            ? 'O prazo já passou, mas ainda podem entrar reservas fora do prazo.'
            : null;
    }
}
