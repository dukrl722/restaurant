<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportPeriodRequest;
use App\Models\Reservation;
use App\Support\Csv;
use App\Support\DateLabel;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesExportController extends Controller
{
    public function index(ReportPeriodRequest $request): StreamedResponse
    {
        $period = $request->toData();
        $today  = CarbonImmutable::today();

        $rows = Reservation::query()->with('user:id,name', 'items')
            ->whereBetween('date', $period->dates())
            ->orderBy('date')->orderBy('time')->orderBy('id')->lazy(500)
            ->map(fn(Reservation $r) => [
                DateLabel::format($r->date, 'file_date'),
                $r->meal->label(),
                $r->time,
                $r->user->name,
                $r->summary(),
                $r->quantity,
                Money::toReais((int) round(array_sum($r->mealPrices()) / $r->quantity)),
                Money::toReais($r->late_fee_cents * $r->quantity),
                Money::toReais($r->total_cents),
                match (true) {
                    $r->cancelled_at !== null  => __('Cancelled'),
                    $r->served_at !== null     => __('Served'),
                    $r->date->isBefore($today) => __('Not collected'),
                    default                    => __('Reserved'),
                },
            ]);

        return Csv::download($period->filename(__('sales')), [__('Date'), __('Meal'), __('Time'), __('Customer'), __('Dishes'), __('Quantity'), __('Average price per meal (R$)'), __('Total late fee (R$)'), __('Total amount (R$)'), __('Status')], $rows);
    }
}
