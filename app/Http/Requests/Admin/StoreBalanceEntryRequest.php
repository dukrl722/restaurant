<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBalanceEntryRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'operation'      => ['required', 'in:add,remove'],
            'amount'         => ['required', 'string', 'regex:' . Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'reason'         => ['nullable', 'required_if:operation,remove', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.regex'            => __('Enter an amount like 50,00.'),
            'amount.not_regex'        => __('Enter an amount greater than zero.'),
            'payment_method.required' => __('Choose the payment method.'),
            'reason.required_if'      => __('Enter the reason for the withdrawal.'),
        ];
    }
}
