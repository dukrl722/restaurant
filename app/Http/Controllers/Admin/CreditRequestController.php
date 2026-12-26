<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditRequest;
use App\Models\CreditSetting;
use Inertia\Inertia;
use Inertia\Response;

class CreditRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Credits', [
            'instructions' => CreditSetting::current()->instructions,
            'pending'      => CreditRequest::query()->pending()->with('user', 'decider')->oldest('id')->get()->map($this->row(...)),
            'closed'       => CreditRequest::query()->whereNotNull('decided_at')->with('user', 'decider')->latest('decided_at')->latest('id')->paginate(20)->through($this->row(...)),
        ]);
    }

    /** @return array<string, mixed> */
    private function row(CreditRequest $credit): array
    {
        return [...$credit->toRow(), 'customer' => $credit->user->name, 'email' => $credit->user->email, 'decider' => $credit->decider?->name];
    }
}
