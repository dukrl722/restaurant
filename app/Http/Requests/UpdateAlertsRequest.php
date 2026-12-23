<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAlertsRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'low_balance_alert' => ['required', 'boolean'],
            'deadline_reminder' => ['required', 'boolean'],
        ];
    }
}
