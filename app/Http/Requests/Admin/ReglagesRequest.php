<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReglagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->estAdmin();
    }

    public function rules(): array
    {
        return [
            'cabinet_nom' => ['required', 'string', 'max:120'],
            'saison_debut' => ['required', 'date'],
            'saison_fin' => ['required', 'date', 'after:saison_debut'],
            'mois_ventilation' => ['nullable', 'array'],
            'mois_ventilation.*' => ['string', 'regex:/^\d{4}-\d{2}$/'],
            'part_chef' => ['required', 'numeric', 'min:0', 'max:60'],
            'part_associe' => ['required', 'numeric', 'min:0', 'max:60'],
            'heures_par_jour' => ['required', 'numeric', 'min:1', 'max:12'],
            'seuil_echeance_jours' => ['required', 'integer', 'min:1', 'max:60'],
            'seuil_justification_ventilation' => ['required', 'numeric', 'min:1', 'max:200'],
            'seuil_risque_depassement' => ['required', 'numeric', 'min:50', 'max:100'],
            'sla_heures_defaut' => ['required', 'integer', 'min:1', 'max:720'],
            'types_dossier' => ['nullable', 'string', 'max:2000'],
            'portefeuilles' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function ($v) {
            if ((float) $this->part_chef + (float) $this->part_associe >= 100) {
                $v->errors()->add('part_chef', 'Les parts chef et associé doivent laisser une part au collaborateur.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'saison_debut' => 'début de saison', 'saison_fin' => 'fin de saison',
            'part_chef' => 'part du chef de mission', 'part_associe' => 'part de l\'associé',
            'heures_par_jour' => 'heures par jour',
        ];
    }
}
