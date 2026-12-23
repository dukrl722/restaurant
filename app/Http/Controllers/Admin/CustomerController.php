<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EntryType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerRequest;
use App\Models\User;
use App\Notifications\AccountCreated;
use App\Services\Wallet;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('busca')->toString());

        return Inertia::render('Admin/Customers', [
            'search' => $search,
            'customers' => User::query()
                ->where('role', Role::Customer)
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->orderBy('name')->orderBy('id')
                ->paginate(20)->withQueryString()
                ->through(fn (User $user) => $user->only('id', 'name', 'email', 'active', 'balance_cents')),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/CustomerForm', ['customer' => null]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        // Senha aleatória: o cliente escolhe a dele pelo convite.
        $customer = User::create([...$request->validated(), 'password' => Str::random(40)]);
        $this->sendInvitation($customer);

        return redirect()->route('admin.customers.index')->with('status', "Cliente cadastrado. O convite chega em instantes para {$customer->email}.");
    }

    public function edit(User $customer): Response
    {
        $this->ensureCustomer($customer);

        return Inertia::render('Admin/CustomerForm', [
            'customer' => [...$customer->only('id', 'name', 'email', 'active'), 'balance' => $customer->balance_cents],
            'entries' => $customer->balanceEntries()->latest('id')->limit(10)->get()->map->toRow(),
        ]);
    }

    public function update(CustomerRequest $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);
        $customer->update($request->validated());

        return redirect()->route('admin.customers.index')->with('status', 'Cliente atualizado.');
    }

    public function setActive(Request $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];
        $customer->forceFill(['active' => $active])->save();

        return back()->with('status', $active ? 'Acesso reativado.' : 'Acesso desativado.');
    }

    public function adjustBalance(Request $request, User $customer, Wallet $wallet): RedirectResponse
    {
        $this->ensureCustomer($customer);
        $data = $request->validate([
            'operation' => ['required', 'in:add,remove'],
            'amount' => ['required', 'string', 'regex:'.Money::PATTERN, 'not_regex:/^0+([.,]0+)?$/'],
            'reason' => ['nullable', 'required_if:operation,remove', 'string', 'max:255'],
        ], [
            'amount.regex' => 'Informe um valor como 50,00.',
            'amount.not_regex' => 'Informe um valor maior que zero.',
            'reason.required_if' => 'Informe o motivo da retirada.',
        ]);

        $cents = Money::toCents($data['amount']);
        $data['operation'] === 'add'
            ? $wallet->post($customer, EntryType::Credit, $cents, 'Créditos adicionados', $data['reason'] ?? null, by: $request->user())
            : $wallet->post($customer, EntryType::Adjustment, -$cents, 'Créditos retirados', $data['reason'], by: $request->user());

        return back()->with('status', 'Saldo atualizado: R$ '.Money::toReais($customer->balance_cents).'.');
    }

    public function invite(User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);
        $this->sendInvitation($customer);

        return back()->with('status', "Um novo convite chega em instantes para {$customer->email}.");
    }

    private function sendInvitation(User $customer): void
    {
        $customer->notify(new AccountCreated(Password::broker('invitations')->createToken($customer)));
    }

    /** Contas da equipe não são alteradas por esta tela. */
    private function ensureCustomer(User $user): void
    {
        abort_unless($user->isCustomer(), 404);
    }
}
