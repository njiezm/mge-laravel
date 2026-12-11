<?php

namespace App\Http\Requests\Dossier;

use Illuminate\Foundation\Http\FormRequest;

class ModifierDatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        return [
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'echeance' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['date_debut' => 'date de début', 'date_fin' => 'date de fin', 'echeance' => 'échéance'];
    }
}
