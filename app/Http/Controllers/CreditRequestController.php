<?php

namespace App\Http\Controllers;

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
    public function index(Request $request): Response
    {
        return Inertia::render('Credits', [
            'instructions' => CreditSetting::current()->instructions,
            'requests' => CreditRequest::where('user_id', $request->user()->id)->latest('id')->limit(10)->get()->map->toRow(),
        ]);
    }

    public function store(Request $request, CreditRequests $credits): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'regex:'.Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'],
        ], ['amount.regex' => 'Informe um valor como 50,00.', 'amount.not_regex' => 'Informe um valor maior que zero.'], ['amount' => 'valor']);
        $credits->create($request->user(), Money::toCents($data['amount']));

        return back()->with('status', 'Pedido enviado. O saldo entra quando o restaurante confirmar o pagamento.');
    }

    public function destroy(Request $request, CreditRequest $credit, CreditRequests $credits): RedirectResponse
    {
        abort_unless($credit->user_id === $request->user()->id, 404);
        $credits->cancel($credit);

        return back()->with('status', 'Pedido cancelado.');
    }
}
