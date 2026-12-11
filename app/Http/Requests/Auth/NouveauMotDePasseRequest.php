<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class NouveauMotDePasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'mot_de_passe_actuel' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:mot_de_passe_actuel', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return ['mot_de_passe_actuel' => 'mot de passe actuel', 'password' => 'nouveau mot de passe'];
    }

    public function messages(): array
    {
        return ['password.different' => 'Le nouveau mot de passe doit être différent du mot de passe provisoire.'];
    }
}
