<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    public function rules(): array
    {
        return ['fichier' => ['required', 'file', 'max:10240', 'mimes:xlsx,xls,csv,txt']];
    }

    public function messages(): array
    {
        return ['fichier.mimes' => 'Formats acceptés : Excel (.xlsx, .xls) ou CSV.'];
    }
}
