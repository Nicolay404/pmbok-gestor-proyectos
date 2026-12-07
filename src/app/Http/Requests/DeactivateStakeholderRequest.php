<?php

namespace App\Http\Requests;

use App\Models\Stakeholder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Desactivación de un interesado con fecha y motivo (FR-003; data-model.md, `deactivated_on` y `deactivation_reason`).
 */
class DeactivateStakeholderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stakeholder = $this->route('stakeholder');

        return $stakeholder instanceof Stakeholder && ($this->user()?->can('deactivate', $stakeholder) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'deactivated_on' => ['required', 'date', 'before_or_equal:today'],
            'deactivation_reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'deactivated_on.required' => 'Indica desde cuándo deja de participar.',
            'deactivated_on.date' => 'Ingresa una fecha válida.',
            'deactivated_on.before_or_equal' => 'La fecha no puede ser futura.',
            'deactivation_reason.required' => 'Indica el motivo de la desactivación.',
            'deactivation_reason.max' => 'El motivo admite hasta 500 caracteres.',
        ];
    }
}
