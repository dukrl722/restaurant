<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportPeriodRequest;
use App\Models\Reservation;
use App\Support\Csv;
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
                    $r->cancelled_at !== null  => 'Cancelada',
                    $r->served_at !== null     => 'Servida',
                    $r->date->isBefore($today) => 'Não retirada',
                    default                    => 'Reservada',
                },
            ]);

        return Csv::download($period->filename('vendas'), ['Data', 'Refeição', 'Horário', 'Cliente', 'Pratos', 'Quantidade', 'Preço médio por refeição (R$)', 'Acréscimo total (R$)', 'Valor total (R$)', 'Situação'], $rows);
    }
}
