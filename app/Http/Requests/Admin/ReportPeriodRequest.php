<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Rules\WithinOneYearOf;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class ReportPeriodRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from', new WithinOneYearOf($this->string('from')->toString())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required_with'  => __('Enter both dates.'),
            'date_format'    => __('Invalid date.'),
            'after_or_equal' => __('The end date cannot be before the start date.'),
        ];
    }

    public function toData(): Period
    {
        if (!$this->filled('from')) {
            return new Period(CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today());
        }

        return new Period(CarbonImmutable::parse($this->string('from')->toString()), CarbonImmutable::parse($this->string('to')->toString()));
    }
}
