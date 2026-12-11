<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('utilisateur')?->id;

        return [
            'nom' => ['required', 'string', 'max:120'],
            'prenom' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'code')->ignore($id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($id)],
            'role' => ['required', Rule::enum(Role::class)],
            'temps_travail' => ['required', 'integer', 'min:10', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->code)),
            'email' => mb_strtolower(trim((string) $this->email)),
            'temps_travail' => $this->temps_travail ?? 100,
        ]);
    }

    public function attributes(): array
    {
        return ['prenom' => 'prénom', 'email' => 'e-mail', 'role' => 'rôle', 'temps_travail' => 'temps de travail'];
    }
}
