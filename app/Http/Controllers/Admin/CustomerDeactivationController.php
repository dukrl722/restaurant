<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class CustomerDeactivationController extends Controller
{
    public function store(User $customer): RedirectResponse
    {
        $customer->forceFill(['active' => false])->save();

        return back()->with('status', __('Access deactivated.'));
    }
}
