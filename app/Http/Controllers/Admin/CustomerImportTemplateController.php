<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerImportTemplateController extends Controller
{
    public function show(): StreamedResponse
    {
        return Csv::download(__('customers') . '.csv', [__('Name'), __('Email'), __('Category'), __('Registration number')], []);
    }
}
