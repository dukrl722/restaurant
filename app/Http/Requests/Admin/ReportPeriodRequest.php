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
            'de'  => ['nullable', 'required_with:ate', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'required_with:de', 'date_format:Y-m-d', 'after_or_equal:de', new WithinOneYearOf($this->string('de')->toString())],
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
        if (!$this->filled('de')) {
            return new Period(CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today());
        }

        return new Period(CarbonImmutable::parse($this->string('de')->toString()), CarbonImmutable::parse($this->string('ate')->toString()));
    }
}
