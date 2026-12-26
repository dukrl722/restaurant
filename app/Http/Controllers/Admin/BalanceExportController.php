<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportPeriodRequest;
use App\Models\BalanceEntry;
use App\Support\Csv;
use App\Support\DateLabel;
use App\Support\Money;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BalanceExportController extends Controller
{
    public function index(ReportPeriodRequest $request): StreamedResponse
    {
        $period = $request->toData();
        $rows   = BalanceEntry::query()->with('user:id,name', 'author:id,name')
            ->whereBetween('created_at', $period->moments())
            ->lazyById(500)
            ->map(fn(BalanceEntry $entry) => [
                DateLabel::format($entry->created_at, 'file_date_time'),
                $entry->user->name,
                $entry->type->label(),
                __($entry->title),
                $entry->detail,
                Money::toReais($entry->amount_cents),
                Money::toReais($entry->balance_after_cents),
                $entry->author?->name,
                $entry->payment_method?->label(),
            ]);

        return Csv::download($period->filename(__('balance')), [__('Date and time'), __('Customer'), __('Type'), __('Description'), __('Detail'), __('Amount (R$)'), __('Balance after (R$)'), __('Entered by'), __('Payment method')], $rows);
    }
}
