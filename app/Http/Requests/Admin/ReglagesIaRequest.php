<?php

namespace App\Http\Requests\Admin;

use App\Ia\ReglagesIa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReglagesIaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['cle_api' => trim((string) $this->input('cle_api')) ?: null]);
    }

    public function rules(): array
    {
        return [
            'active' => ['boolean'],
            // Vide = on garde la clé déjà enregistrée.
            'cle_api' => ['nullable', 'string', 'min:20', 'max:300', 'regex:/^\S+$/'],
            'modele' => ['required', Rule::in(array_keys(ReglagesIa::modeles()))],
            'noms_dossiers' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function ($v) {
            if ($this->boolean('active') && ! $this->filled('cle_api') && ! app(ReglagesIa::class)->aUneCle()) {
                $v->errors()->add('cle_api', 'Saisissez la clé API Anthropic pour activer l\'IA.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'cle_api.regex' => 'La clé API ne doit pas contenir d\'espace.',
            'cle_api.min' => 'Cette clé API semble trop courte : copiez-la en entier depuis la console Anthropic.',
        ];
    }

    public function attributes(): array
    {
        return ['cle_api' => 'clé API', 'modele' => 'modèle'];
    }
}
