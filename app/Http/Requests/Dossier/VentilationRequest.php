<?php

namespace App\Http\Requests\Dossier;

use Illuminate\Foundation\Http\FormRequest;

class VentilationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('piloter', $this->route('dossier'));
    }

    public function rules(): array
    {
        return [
            'ventilation' => ['required', 'array'],
            'ventilation.*' => ['array'],
            'ventilation.*.*' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'justification' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $v = $this->input('ventilation', []);
        if (is_array($v)) {
            array_walk_recursive($v, function (&$x) {
                $x = is_string($x) ? str_replace(',', '.', trim($x)) : $x;
            });
            $this->merge(['ventilation' => $v]);
        }
    }
}
