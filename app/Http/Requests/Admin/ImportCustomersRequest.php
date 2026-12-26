<?php

declare(strict_types = 1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportCustomersRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['file' => ['bail', 'required', 'file', 'extensions:csv,txt', 'max:2048']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required'   => __('Choose the file.'),
            'file.file'       => __('Choose the file.'),
            'file.uploaded'   => __('The file did not arrive. Try again.'),
            'file.extensions' => __('Send a CSV file. In Excel or Google Sheets, save or download the spreadsheet as CSV.'),
            'file.max'        => __('The file is larger than 2 MB. Split it into smaller files.'),
        ];
    }
}
