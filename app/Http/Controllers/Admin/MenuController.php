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

    /** Só preenche refeições sem pratos: nunca substitui um cardápio nem afeta reservas. */
    public function copy(Request $request, string $date): RedirectResponse
    {
        $target = $this->editableDate($date);
        $data = $request->validate([
            'scope' => ['required', 'in:day,week'],
            'from' => ['required', 'date_format:Y-m-d'],
        ]);
        $source = CarbonImmutable::parse($data['from']);
        $days = 1;

        if ($data['scope'] === 'week') {
            [$source, $target] = [$source->startOfWeek(CarbonImmutable::MONDAY), $target->startOfWeek(CarbonImmutable::MONDAY)];
            $days = 7;
        }
        if ($source->equalTo($target)) {
            throw ValidationException::withMessages(['from' => $days === 1 ? 'Escolha um dia diferente do atual.' : 'Escolha uma semana diferente da atual.']);
        }

        $copied = DB::transaction(function () use ($source, $target, $days): int {
            MealSetting::orderBy('id')->lockForUpdate()->get();

            $range = fn (CarbonImmutable $start) => [$start->toDateString(), $start->addDays($days - 1)->toDateString()];
            $group = fn (Dish $dish) => $dish->date->toDateString().$dish->meal->value;
            $dishes = Dish::whereBetween('date', $range($source))->orderBy('position')->orderBy('id')->get()->groupBy($group);
            $filled = Dish::whereBetween('date', $range($target))->get()->groupBy($group);
            $closed = DB::table('closed_days')->whereBetween('date', $range($target))->pluck('date')->flip();

            if ($dishes->isEmpty()) {
                throw ValidationException::withMessages(['from' => $days === 1 ? 'Esse dia não tem cardápio.' : 'Essa semana não tem cardápio.']);
            }

            $copied = 0;
            foreach (range(0, $days - 1) as $i) {
                $day = $target->addDays($i);
                if ($day->isBefore(CarbonImmutable::today()) || $closed->has($day->toDateString())) {
                    continue;
                }
                foreach (Meal::cases() as $meal) {
                    $menu = $dishes->get($source->addDays($i)->toDateString().$meal->value);
                    if (! $menu || $filled->has($day->toDateString().$meal->value)) {
                        continue;
                    }
                    foreach ($menu as $dish) {
                        Dish::create([...$dish->only('meal', 'name', 'description', 'position'), 'date' => $day->toDateString()]);
                    }
                    $copied++;
                }
            }

            return $copied;
        });

        if ($copied === 0) {
            throw ValidationException::withMessages(['from' => 'Nada foi copiado: as refeições de destino já têm pratos ou os dias estão fechados.']);
        }

        return back()->with('status', $copied === 1 ? 'Cardápio copiado para 1 refeição.' : "Cardápio copiado para {$copied} refeições.");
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
