<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReadsPeriod;
use App\Http\Controllers\Controller;
use App\Models\BalanceEntry;
use App\Models\Reservation;
use App\Support\Csv;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** As avaliações ficam de fora: junto do nome do cliente, revelariam quem escreveu. */
class ReportExportController extends Controller
{
    use ReadsPeriod;

    public function sales(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $today = CarbonImmutable::today();

        $rows = Reservation::with('user:id,name', 'items')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')->orderBy('time')->orderBy('id')->lazy(500)
            ->map(fn (Reservation $r) => [
                $r->date->format('d/m/Y'),
                $r->meal->label(),
                $r->time,
                $r->user->name,
                $r->summary(),
                $r->quantity,
                Money::toReais((int) round(array_sum($r->mealPrices()) / $r->quantity)),
                Money::toReais($r->late_fee_cents * $r->quantity),
                Money::toReais($r->total_cents),
                match (true) {
                    $r->cancelled_at !== null => 'Cancelada',
                    $r->served_at !== null => 'Servida',
                    $r->date->isBefore($today) => 'Não retirada',
                    default => 'Reservada',
                },
            ]);

        return Csv::download($this->filename('vendas', $from, $to), ['Data', 'Refeição', 'Horário', 'Cliente', 'Pratos', 'Quantidade', 'Preço médio por refeição (R$)', 'Acréscimo total (R$)', 'Valor total (R$)', 'Situação'], $rows);
    }

    public function entries(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = BalanceEntry::with('user:id,name', 'author:id,name')
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->lazyById(500)
            ->map(fn (BalanceEntry $entry) => [
                $entry->created_at->format('d/m/Y H:i'),
                $entry->user->name,
                $entry->type->label(),
                $entry->title,
                $entry->detail,
                Money::toReais($entry->amount_cents),
                Money::toReais($entry->balance_after_cents),
                $entry->author?->name,
            ]);

        return Csv::download($this->filename('saldo', $from, $to), ['Data e hora', 'Cliente', 'Tipo', 'Descrição', 'Detalhe', 'Valor (R$)', 'Saldo depois (R$)', 'Lançado por'], $rows);
    }

    private function filename(string $name, CarbonImmutable $from, CarbonImmutable $to): string
    {
        return "{$name}-{$from->toDateString()}-a-{$to->toDateString()}.csv";
    }
}
