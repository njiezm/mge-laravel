<?php

namespace App\Http\Requests\Dossier;

use Illuminate\Foundation\Http\FormRequest;

class SaisirTempsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'before_or_equal:today'],
            'heures' => ['required', 'numeric', 'min:0.25', 'max:24'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'commentaire' => ['nullable', 'string', 'max:250'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->heures)) {
            $this->merge(['heures' => str_replace(',', '.', $this->heures)]);
        }
    }
}
