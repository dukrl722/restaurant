<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Enums\EntryType;
use App\Enums\Meal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportPeriodRequest;
use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

class ReportController extends Controller
{
    private const int MAX_COMMENTS = 50;

    private const int MAX_DAILY = 62;

    public function index(ReportPeriodRequest $request): Response
    {
        $period = $request->toData();
        $range  = $period->dates();

        $sold = Reservation::query()->active()->whereBetween('date', $range)
            ->selectRaw('date, meal, sum(quantity) as meals, sum(total_cents) as revenue, sum(late_fee_cents * quantity) as late_fees')
            ->groupBy('date', 'meal')->toBase()->get();

        $entries = BalanceEntry::query()->whereBetween('created_at', $period->moments())
            ->whereIn('type', [EntryType::Credit, EntryType::Adjustment])
            ->selectRaw('type, count(*) as entries, sum(amount_cents) as amount')
            ->groupBy('type')->toBase()->get()->keyBy('type');

        $rated = ReservationItem::query()->whereNotNull('rating')
            ->whereHas('reservation', fn($query) => $query->active()->whereNotNull('served_at')->whereBetween('date', $range));

        return Inertia::render('Admin/Reports', [
            'ratings' => (clone $rated)->selectRaw('dish_name as name, avg(rating) as average, count(*) as count')
                ->groupBy('dish_name')->orderByDesc('average')->orderByDesc('count')->orderBy('name')->toBase()->get()
                ->map(fn($dish) => ['name' => $dish->name, 'average' => round((float) $dish->average, 1), 'count' => (int) $dish->count]),
            'comments' => (clone $rated)->whereNotNull('comment')->latest('id')->limit(self::MAX_COMMENTS)->get()
                ->map(fn(ReservationItem $item) => ['dish' => $item->dish_name, ...$item->only('rating', 'comment')]),
            'from'    => $range[0],
            'to'      => $range[1],
            'presets' => $this->presets(),
            'totals'  => [
                'meals'         => (int) $sold->sum('meals'),
                'revenue'       => (int) $sold->sum('revenue'),
                'lateFees'      => (int) $sold->sum('late_fees'),
                'credits'       => (int) ($entries->get(EntryType::Credit->value)->amount ?? 0),
                'creditEntries' => (int) ($entries->get(EntryType::Credit->value)->entries ?? 0),
                'withdrawn'     => -(int) ($entries->get(EntryType::Adjustment->value)->amount ?? 0),
                'cancelled'     => (int) Reservation::query()->whereNotNull('cancelled_at')->whereBetween('date', $range)->sum('quantity'),
                'notCollected'  => (int) Reservation::query()->active()->whereNull('served_at')->whereBetween('date', $range)
                    ->where('date', '<', CarbonImmutable::today()->toDateString())->sum('quantity'),
                'openBalance' => (int) User::query()->sum('balance_cents'),
            ],
            'grouping' => $this->isDaily($period) ? 'day' : 'month',
            'series'   => $this->series($sold, $period),
            'dishes'   => ReservationItem::query()->join('reservations', 'reservations.id', '=', 'reservation_items.reservation_id')
                ->whereNull('reservations.cancelled_at')->whereBetween('reservations.date', $range)
                ->selectRaw('dish_name as name, sum(reservation_items.quantity) as quantity')
                ->groupBy('dish_name')->orderByDesc('quantity')->orderBy('name')->limit(10)->toBase()->get()
                ->map(fn($dish) => ['name' => $dish->name, 'quantity' => (int) $dish->quantity]),
        ]);
    }

    /** @return list<array{label: string, from: string, to: string}> */
    private function presets(): array
    {
        $today     = CarbonImmutable::today();
        $lastMonth = $today->startOfMonth()->subMonth();

        return array_map(fn(array $p) => ['label' => $p[0], 'from' => $p[1]->toDateString(), 'to' => $p[2]->toDateString()], [
            ['Últimos 7 dias', $today->subDays(6), $today],
            ['Este mês', $today->startOfMonth(), $today],
            ['Mês passado', $lastMonth, $lastMonth->endOfMonth()],
            ['Este ano', $today->startOfYear(), $today],
        ]);
    }

    private function isDaily(Period $period): bool
    {
        return $period->from->diffInDays($period->to) < self::MAX_DAILY;
    }

    /**
     * @param  Collection<int, stdClass>  $sold
     * @return list<array{key: string, short: string, label: string, lunch: int, dinner: int, revenue: int}>
     */
    private function series(Collection $sold, Period $period): array
    {
        $daily  = $this->isDaily($period);
        $length = $daily ? 10 : 7;
        $groups = $sold->groupBy(fn($row) => substr($row->date, 0, $length));

        $series = [];

        for ($day = $daily ? $period->from : $period->from->startOfMonth(); $day->lessThanOrEqualTo($period->to); $day = $daily ? $day->addDay() : $day->addMonth()) {
            $key      = substr($day->toDateString(), 0, $length);
            $rows     = $groups->get($key, collect());
            $series[] = [
                'key'     => $key,
                'short'   => $daily ? $day->format('d/m') : rtrim($day->isoFormat('MMM'), '.'),
                'label'   => $daily ? rtrim($day->isoFormat('ddd'), '.') . ' ' . $day->format('d/m') : $day->isoFormat('MMMM [de] YYYY'),
                'lunch'   => (int) $rows->where('meal', Meal::Lunch->value)->sum('meals'),
                'dinner'  => (int) $rows->where('meal', Meal::Dinner->value)->sum('meals'),
                'revenue' => (int) $rows->sum('revenue'),
            ];
        }

        return $series;
    }
}
