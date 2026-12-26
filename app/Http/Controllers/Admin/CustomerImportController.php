<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Customers\ImportCustomers;
use App\Actions\Customers\ReadCustomerSheet;
use App\Enums\CustomerCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCustomersRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CustomerImportController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Admin/CustomerImport', ['categories' => CustomerCategory::options(), 'maxPeople' => ReadCustomerSheet::MAX_PEOPLE]);
    }

    public function store(ImportCustomersRequest $request, ImportCustomers $importCustomers): RedirectResponse
    {
        ['created' => $created, 'skipped' => $skipped] = $importCustomers->handle($request->file('file')->getPathname());

        $messages = [
            $created === 0 ? __('No one new in the file.') : trans_choice(':count person added. The invitation will arrive by email.|:count people added. The invitations will arrive by email.', $created),
            $skipped === 0 ? '' : trans_choice(':count person was already registered and stayed as they were.|:count people were already registered and stayed as they were.', $skipped),
        ];

        return to_route('admin.customers.index')->with('status', trim(implode(' ', $messages)));
    }
}
