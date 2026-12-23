<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EntryType;
use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Refeições contam no dia em que são servidas; créditos, no dia em que foram lançados. */
class ReportController extends Controller
{
    private const MAX_DAYS = 366;

    private const MAX_COMMENTS = 50;

    /** Acima disso, o gráfico agrupa por mês. */
    private const MAX_DAILY = 62;

    public function __invoke(Request $request): Response
    {
        [$from, $to] = $this->period($request);
        $range = [$from->toDateString(), $to->toDateString()];

        $sold = Reservation::active()->whereBetween('date', $range)
            ->selectRaw('date, meal, sum(quantity) as meals, sum(total_cents) as revenue, sum(late_fee_cents * quantity) as late_fees')
            ->groupBy('date', 'meal')->toBase()->get();

        $entries = BalanceEntry::whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereIn('type', [EntryType::Credit, EntryType::Adjustment])
            ->selectRaw('type, count(*) as entries, sum(amount_cents) as amount')
            ->groupBy('type')->toBase()->get()->keyBy('type');

        $rated = ReservationItem::whereNotNull('rating')
            ->whereHas('reservation', fn ($query) => $query->active()->whereNotNull('served_at')->whereBetween('date', $range));

        return Inertia::render('Admin/Reports', [
            'ratings' => (clone $rated)->selectRaw('dish_name as name, avg(rating) as average, count(*) as count')
                ->groupBy('dish_name')->orderByDesc('average')->orderByDesc('count')->orderBy('name')->toBase()->get()
                ->map(fn ($dish) => ['name' => $dish->name, 'average' => round((float) $dish->average, 1), 'count' => (int) $dish->count]),
            // Sem nome nem data. Não é anonimato total: um período de um dia, cruzado com as reservas, ainda pode indicar o autor.
            'comments' => (clone $rated)->whereNotNull('comment')->latest('id')->limit(self::MAX_COMMENTS)->get()
                ->map(fn (ReservationItem $item) => ['dish' => $item->dish_name, ...$item->only('rating', 'comment')]),
            'from' => $range[0],
            'to' => $range[1],
            'presets' => $this->presets(),
            'totals' => [
                'meals' => (int) $sold->sum('meals'),
                'revenue' => (int) $sold->sum('revenue'),
                'lateFees' => (int) $sold->sum('late_fees'),
                'credits' => (int) ($entries->get(EntryType::Credit->value)?->amount ?? 0),
                'creditEntries' => (int) ($entries->get(EntryType::Credit->value)?->entries ?? 0),
                'withdrawn' => -(int) ($entries->get(EntryType::Adjustment->value)?->amount ?? 0),
                'cancelled' => (int) Reservation::whereNotNull('cancelled_at')->whereBetween('date', $range)->sum('quantity'),
                // O dia de hoje fica de fora: ainda pode haver gente para chegar.
                'notCollected' => (int) Reservation::active()->whereNull('served_at')->whereBetween('date', $range)
                    ->where('date', '<', CarbonImmutable::today()->toDateString())->sum('quantity'),
                'openBalance' => (int) User::sum('balance_cents'),
            ],
            'grouping' => $this->isDaily($from, $to) ? 'day' : 'month',
            'series' => $this->series($sold, $from, $to),
            'dishes' => ReservationItem::join('reservations', 'reservations.id', '=', 'reservation_items.reservation_id')
                ->whereNull('reservations.cancelled_at')->whereBetween('reservations.date', $range)
                ->selectRaw('dish_name as name, sum(reservation_items.quantity) as quantity')
                ->groupBy('dish_name')->orderByDesc('quantity')->orderBy('name')->limit(10)->toBase()->get()
                ->map(fn ($dish) => ['name' => $dish->name, 'quantity' => (int) $dish->quantity]),
        ]);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function period(Request $request): array
    {
        $data = $request->validate([
            'de' => ['nullable', 'required_with:ate', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'required_with:de', 'date_format:Y-m-d', 'after_or_equal:de'],
        ], [
            'required_with' => 'Informe as duas datas.',
            'date_format' => 'Data inválida.',
            'after_or_equal' => 'A data final não pode ser anterior à inicial.',
        ]);

        if (! isset($data['de'])) {
            return [CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today()];
        }

        [$from, $to] = [CarbonImmutable::parse($data['de']), CarbonImmutable::parse($data['ate'])];
        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['ate' => 'Escolha um período de até um ano.']);
        }

        return [$from, $to];
    }

    /** @return list<array{label: string, from: string, to: string}> */
    private function presets(): array
    {
        $today = CarbonImmutable::today();
        $lastMonth = $today->startOfMonth()->subMonth();

        return array_map(fn (array $p) => ['label' => $p[0], 'from' => $p[1]->toDateString(), 'to' => $p[2]->toDateString()], [
            ['Últimos 7 dias', $today->subDays(6), $today],
            ['Este mês', $today->startOfMonth(), $today],
            ['Mês passado', $lastMonth, $lastMonth->endOfMonth()],
            ['Este ano', $today->startOfYear(), $today],
        ]);
    }

    private function isDaily(CarbonImmutable $from, CarbonImmutable $to): bool
    {
        return $from->diffInDays($to) < self::MAX_DAILY;
    }

    /** Um item por dia ou mês do período, inclusive os sem vendas. */
    private function series(Collection $sold, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $daily = $this->isDaily($from, $to);
        $length = $daily ? 10 : 7;
        $groups = $sold->groupBy(fn ($row) => substr($row->date, 0, $length));

        $series = [];
        for ($day = $daily ? $from : $from->startOfMonth(); $day->lessThanOrEqualTo($to); $day = $daily ? $day->addDay() : $day->addMonth()) {
            $key = substr($day->toDateString(), 0, $length);
            $rows = $groups->get($key, collect());
            $local = $day->locale('pt_BR');
            $series[] = [
                'key' => $key,
                'short' => $daily ? $day->format('d/m') : rtrim($local->isoFormat('MMM'), '.'),
                'label' => $daily ? rtrim($local->isoFormat('ddd'), '.').' '.$day->format('d/m') : $local->isoFormat('MMMM [de] YYYY'),
                'lunch' => (int) $rows->where('meal', Meal::Lunch->value)->sum('meals'),
                'dinner' => (int) $rows->where('meal', Meal::Dinner->value)->sum('meals'),
                'revenue' => (int) $rows->sum('revenue'),
            ];
        }

        return $series;
    }
}
