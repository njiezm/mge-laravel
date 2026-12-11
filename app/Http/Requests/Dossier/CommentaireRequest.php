<?php

namespace App\Http\Requests\Dossier;

use Illuminate\Foundation\Http\FormRequest;

class CommentaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        return [
            'affectation_id' => ['required', 'integer'],
            'commentaire' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
