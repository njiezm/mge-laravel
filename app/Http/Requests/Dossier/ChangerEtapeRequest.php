<?php

namespace App\Http\Requests\Dossier;

use App\Enums\EtapeWorkflow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangerEtapeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('dossier'));
    }

    public function rules(): array
    {
        return ['etape_workflow' => ['required', Rule::enum(EtapeWorkflow::class)]];
    }
}
