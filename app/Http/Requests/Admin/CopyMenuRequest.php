<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CopyMenuRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'scope' => ['required', 'in:day,week'],
            'from'  => ['required', 'date_format:Y-m-d'],
        ];
    }
}
