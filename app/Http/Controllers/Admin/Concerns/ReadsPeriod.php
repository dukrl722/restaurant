<?php

namespace App\Http\Controllers\Admin\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Período "de" e "ate" da tela de relatórios; sem datas, o mês atual. */
trait ReadsPeriod
{
    /** @return array{CarbonImmutable, CarbonImmutable} */
    protected function period(Request $request): array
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
        if ($from->diffInDays($to) >= 366) {
            throw ValidationException::withMessages(['ate' => 'Escolha um período de até um ano.']);
        }

        return [$from, $to];
    }
}
