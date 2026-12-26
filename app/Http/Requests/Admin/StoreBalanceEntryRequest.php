<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class StoreBalanceEntryRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'operation' => ['required', 'in:add,remove'],
            'amount'    => ['required', 'string', 'regex:' . Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'],
            'reason'    => ['nullable', 'required_if:operation,remove', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.regex'       => 'Informe um valor como 50,00.',
            'amount.not_regex'   => 'Informe um valor maior que zero.',
            'reason.required_if' => 'Informe o motivo da retirada.',
        ];
    }
}
