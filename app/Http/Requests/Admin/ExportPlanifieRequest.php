<?php

namespace App\Http\Requests\Admin;

use App\Exports\ServiceExport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportPlanifieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:120'],
            'jeu' => ['required', Rule::in(array_keys(ServiceExport::JEUX))],
            'format' => ['required', Rule::in(array_keys(ServiceExport::FORMATS))],
            'frequence' => ['required', Rule::in(['quotidien', 'hebdomadaire', 'mensuel'])],
            'jour' => ['nullable', 'integer', 'min:1', 'max:28'],
            'heure' => ['required', 'date_format:H:i'],
            'destinataires' => ['required', 'string', 'max:500', function ($attr, $valeur, $fail) {
                foreach (array_filter(array_map('trim', preg_split('/[;,\s]+/', (string) $valeur))) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail("Adresse invalide : {$email}");
                    }
                }
            }],
        ];
    }
}
