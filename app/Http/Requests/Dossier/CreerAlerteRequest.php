<?php

namespace App\Http\Requests\Dossier;

use App\Enums\NiveauAlerte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreerAlerteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:1000'],
            'niveau' => ['required', Rule::enum(NiveauAlerte::class)],
        ];
    }
}
