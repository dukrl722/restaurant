<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Team\SendInvitation;
use App\Enums\CustomerCategory;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Models\BalanceEntry;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('Admin/Customers', [
            'search'    => $search,
            'customers' => User::query()
                ->where('role', Role::Customer)
                ->when($search !== '', fn($query) => $query->whereAny(['name', 'email', 'registration'], 'like', '%' . addcslashes($search, '%_\\') . '%'))
                ->orderBy('name')->orderBy('id')
                ->paginate(20)->withQueryString()
                ->through(fn(User $user): array => [...$user->only('id', 'name', 'email', 'registration', 'active', 'balance_cents'), 'category' => $user->category->label()]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/CustomerForm', ['customer' => null, 'categories' => CustomerCategory::options()]);
    }

    public function store(StoreCustomerRequest $request, SendInvitation $sendInvitation): RedirectResponse
    {
        $customer = User::query()->create([...$request->validated(), 'password' => Str::random(40)]);
        $sendInvitation->handle($customer);

        return to_route('admin.customers.index')->with('status', __('Customer added. The invitation will reach :email shortly.', ['email' => $customer->email]));
    }

    public function edit(User $customer): Response
    {
        return Inertia::render('Admin/CustomerForm', [
            'customer'       => [...$customer->only('id', 'name', 'email', 'active', 'category', 'registration'), 'balance' => $customer->balance_cents],
            'categories'     => CustomerCategory::options(),
            'paymentMethods' => PaymentMethod::options(),
            'entries'        => $customer->balanceEntries()->latest('id')->limit(10)->get()->map(fn(BalanceEntry $entry): array => $entry->toRow()),
        ]);
    }

    public function update(UpdateCustomerRequest $request, User $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return to_route('admin.customers.index')->with('status', __('Customer updated.'));
    }
}
