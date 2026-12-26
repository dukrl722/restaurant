<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShowCashRequest;
use App\Models\BalanceEntry;
use App\Support\DateLabel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CashController extends Controller
{
    public function show(ShowCashRequest $request): Response
    {
        $day     = $request->filled('date') ? CarbonImmutable::parse($request->string('date')->toString()) : CarbonImmutable::today();
        $entries = BalanceEntry::query()->with('user:id,name', 'author:id,name')
            ->whereIn('type', [EntryType::Credit, EntryType::Adjustment])
            ->whereBetween('created_at', [$day->startOfDay(), $day->endOfDay()])
            ->orderBy('id')->get();

        $paid    = $entries->whereIn('payment_method', [PaymentMethod::Pix, PaymentMethod::Cash, PaymentMethod::Card]);
        $unknown = $entries->whereNull('payment_method');

        return Inertia::render('Admin/Cash', [
            'date'      => $day->toDateString(),
            'dateLabel' => DateLabel::format($day, 'long'),
            'methods'   => array_map(
                fn(PaymentMethod $method): array => $this->sumRow($method->value, $method->label(), $entries->where('payment_method', $method)),
                [PaymentMethod::Pix, PaymentMethod::Cash, PaymentMethod::Card],
            ),
            'total'   => $this->sumRow('total', __('Total received'), $paid),
            'outside' => array_values(array_filter([
                $this->sumRow('none', PaymentMethod::None->label(), $entries->where('payment_method', PaymentMethod::None)),
                $this->sumRow('unknown', __('Not informed'), $unknown),
            ], fn(array $row): bool => $row['count'] > 0)),
            'entries' => $entries->map(fn(BalanceEntry $entry): array => [
                'id'       => $entry->id,
                'time'     => $entry->created_at->format('H:i'),
                'customer' => $entry->user->name,
                'payment'  => $entry->payment_method?->label() ?? __('Not informed'),
                'detail'   => $entry->detail,
                'author'   => $entry->author?->name,
                'amount'   => $entry->amount_cents,
            ]),
        ]);
    }

    /**
     * @param  Collection<int, BalanceEntry>  $entries
     * @return array{key: string, name: string, count: int, added: int, withdrawn: int, net: int}
     */
    private function sumRow(string $key, string $name, Collection $entries): array
    {
        $amounts = $entries->toBase()->map(fn(BalanceEntry $entry): int => $entry->amount_cents);

        return [
            'key'       => $key,
            'name'      => $name,
            'count'     => $amounts->count(),
            'added'     => (int) $amounts->filter(fn(int $amount): bool => $amount > 0)->sum(),
            'withdrawn' => (int) $amounts->filter(fn(int $amount): bool => $amount < 0)->sum(),
            'net'       => (int) $amounts->sum(),
        ];
    }
}
