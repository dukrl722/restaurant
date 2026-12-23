<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\Dish;
use App\Models\MealSetting;
use App\Models\Reservation;
use App\Models\ReservationItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function edit(?string $date = null, Meal $meal = Meal::Lunch): Response
    {
        $day = $date ? $this->parseDate($date) : CarbonImmutable::today();
        $monday = $day->startOfWeek(CarbonImmutable::MONDAY);
        $week = [$monday->toDateString(), $monday->addDays(6)->toDateString()];

        $closed = DB::table('closed_days')->whereBetween('date', $week)->pluck('date')->flip();
        $filled = Dish::whereBetween('date', $week)->distinct()->pluck('date')->map->toDateString()->flip();

        return Inertia::render('Admin/Menu', [
            'date' => $day->toDateString(),
            'dateLabel' => $day->locale('pt_BR')->isoFormat('dddd, D [de] MMMM'),
            'meal' => $meal->value,
            'meals' => collect(Meal::cases())->map(fn (Meal $m) => ['key' => $m->value, 'name' => $m->label()]),
            'previousWeek' => $monday->subWeek()->toDateString(),
            'nextWeek' => $monday->addWeek()->toDateString(),
            'days' => collect(range(0, 6))->map(function (int $i) use ($monday, $closed, $filled) {
                $d = $monday->addDays($i);
                $key = $d->toDateString();

                return [
                    'date' => $key,
                    'week' => ucfirst(rtrim($d->locale('pt_BR')->isoFormat('ddd'), '.')),
                    'number' => $d->format('d'),
                    'tag' => $closed->has($key) ? 'Fechado' : ($filled->has($key) ? 'Com cardápio' : 'Sem cardápio'),
                ];
            }),
            'closed' => $closed->has($day->toDateString()),
            'editable' => ! $day->isBefore(CarbonImmutable::today()),
            'dishes' => Dish::where('date', $day->toDateString())->where('meal', $meal)
                ->orderBy('position')->orderBy('id')->get(['id', 'name', 'description'])
                ->map(fn (Dish $dish) => [...$dish->only('id', 'name', 'description'), 'reserved' => $this->reservedCount($dish->id)]),
            'dayReserved' => $this->dayReserved($day->toDateString()),
        ]);
    }

    public function update(Request $request, string $date, Meal $meal): RedirectResponse
    {
        $day = $this->editableDate($date);
        $scope = ['date' => $day->toDateString(), 'meal' => $meal->value];

        $dishes = $request->validate([
            'dishes' => ['present', 'array', 'max:20'],
            'dishes.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('dishes', 'id')->where('date', $scope['date'])->where('meal', $scope['meal'])],
            'dishes.*.name' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'dishes.*.description' => ['nullable', 'string', 'max:255'],
        ])['dishes'];

        DB::transaction(function () use ($dishes, $scope, $meal): void {
            // Mesma trava usada ao reservar: nenhuma reserva entra durante a troca do cardápio.
            MealSetting::where('meal', $meal)->lockForUpdate()->firstOrFail();

            $names = array_column($dishes, 'name', 'id');
            foreach (Dish::where($scope)->get() as $dish) {
                if (($names[$dish->id] ?? null) !== $dish->name && $this->reservedCount($dish->id) > 0) {
                    throw ValidationException::withMessages(['dishes' => "\"{$dish->name}\" tem reservas. Não pode ser removido nem mudar de nome."]);
                }
            }

            Dish::where($scope)->whereNotIn('id', array_filter(array_column($dishes, 'id')))->delete();

            foreach (array_values($dishes) as $position => $dish) {
                Dish::updateOrCreate(['id' => $dish['id'] ?? null, ...$scope], [
                    'name' => $dish['name'],
                    'description' => $dish['description'] ?? null,
                    'position' => $position,
                ]);
            }
        });

        return back()->with('status', 'Cardápio publicado.');
    }

    public function setClosed(Request $request, string $date): RedirectResponse
    {
        $key = $this->editableDate($date)->toDateString();
        $closed = $request->validate(['closed' => ['required', 'boolean']])['closed'];

        if ($closed) {
            DB::transaction(function () use ($key): void {
                MealSetting::orderBy('id')->lockForUpdate()->get();
                if ($this->dayReserved($key) > 0) {
                    throw ValidationException::withMessages(['day' => 'Este dia tem reservas e não pode ser fechado.']);
                }
                DB::table('closed_days')->insertOrIgnore(['date' => $key, 'created_at' => now()]);
            });
        } else {
            DB::table('closed_days')->where('date', $key)->delete();
        }

        return back()->with('status', $closed ? 'Dia fechado.' : 'Dia aberto.');
    }

    private function reservedCount(int $dishId): int
    {
        return (int) ReservationItem::where('dish_id', $dishId)
            ->whereIn('reservation_id', Reservation::active()->select('id'))->sum('quantity');
    }

    private function dayReserved(string $date): int
    {
        return (int) Reservation::active()->where('date', $date)->sum('quantity');
    }

    private function parseDate(string $date): CarbonImmutable
    {
        abort_unless(checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)), 404);

        return CarbonImmutable::parse($date);
    }

    private function editableDate(string $date): CarbonImmutable
    {
        $day = $this->parseDate($date);
        abort_if($day->isBefore(CarbonImmutable::today()), 403, 'Dias passados não podem ser alterados.');

        return $day;
    }
}
