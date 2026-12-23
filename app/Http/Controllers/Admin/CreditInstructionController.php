<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCreditInstructionsRequest;
use App\Models\CreditSetting;
use Illuminate\Http\RedirectResponse;

class CreditInstructionController extends Controller
{
    public function update(UpdateCreditInstructionsRequest $request): RedirectResponse
    {
        CreditSetting::current()->update($request->validated());

        return back()->with('status', 'Instruções de pagamento salvas.');
    }
}
