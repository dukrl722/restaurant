<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportPeriodRequest;
use App\Models\BalanceEntry;
use App\Support\Csv;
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
                $entry->created_at->format('d/m/Y H:i'),
                $entry->user->name,
                $entry->type->label(),
                $entry->title,
                $entry->detail,
                Money::toReais($entry->amount_cents),
                Money::toReais($entry->balance_after_cents),
                $entry->author?->name,
            ]);

        return Csv::download($period->filename('saldo'), ['Data e hora', 'Cliente', 'Tipo', 'Descrição', 'Detalhe', 'Valor (R$)', 'Saldo depois (R$)', 'Lançado por'], $rows);
    }
}
