<?php

namespace App\Http\Requests\Dossier;

use App\Enums\StatutDossier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangerStatutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        return ['statut' => ['required', Rule::enum(StatutDossier::class)]];
    }
}
