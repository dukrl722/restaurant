<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditRequest;
use App\Models\CreditSetting;
use App\Services\CreditRequests;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreditRequestController extends Controller
{
    public function index(): Response
    {
        $row = fn (CreditRequest $r) => [...$r->toRow(), 'customer' => $r->user->name, 'email' => $r->user->email, 'decider' => $r->decider?->name];

        return Inertia::render('Admin/Credits', [
            'instructions' => CreditSetting::current()->instructions,
            'pending' => CreditRequest::pending()->with('user', 'decider')->oldest('id')->get()->map($row),
            'closed' => CreditRequest::whereNotNull('decided_at')->with('user', 'decider')->latest('decided_at')->latest('id')->paginate(20)->through($row),
        ]);
    }

    public function approve(Request $request, CreditRequest $credit, CreditRequests $credits): RedirectResponse
    {
        $credits->approve($credit, $request->user());

        return back()->with('status', 'Pagamento confirmado: R$ '.Money::toReais($credit->amount_cents)." no saldo de {$credit->user->name}.");
    }

    public function reject(Request $request, CreditRequest $credit, CreditRequests $credits): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'motivo']);
        $credits->reject($credit, $request->user(), $data['reason']);

        return back()->with('status', "Pedido de {$credit->user->name} recusado.");
    }

    public function updateInstructions(Request $request): RedirectResponse
    {
        CreditSetting::current()->update($request->validate(['instructions' => ['nullable', 'string', 'max:1000']], [], ['instructions' => 'instruções']));

        return back()->with('status', 'Instruções de pagamento salvas.');
    }
}
