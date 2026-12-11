<?php

namespace App\Http\Requests\Dossier;

use App\Enums\RoleDossier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReaffecterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('piloter', $this->route('dossier'));
    }

    public function rules(): array
    {
        return [
            'role_dossier' => ['required', Rule::enum(RoleDossier::class)],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('actif', true)],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => 'intervenant'];
    }
}
