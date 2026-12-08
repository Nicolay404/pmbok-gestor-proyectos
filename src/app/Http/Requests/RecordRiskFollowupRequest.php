<?php

namespace App\Http\Requests;

use App\Enums\RiskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordRiskFollowupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('monitoring.manage-risks', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(RiskStatus::values())],
            'triggers' => ['nullable', 'string', 'max:1000'],
            'note' => ['required', 'string', 'min:3', 'max:1000'],
            'probability' => ['nullable', 'integer', 'between:1,5'],
            'impact' => ['nullable', 'integer', 'between:1,5'],
            'materialized_on' => ['nullable', 'required_if:status,materialized', 'date'],
            'materialization_notes' => ['nullable', 'required_if:status,materialized', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Selecciona el nuevo estado del riesgo.',
            'note.required' => 'Describe el resultado de la revisión de seguimiento.',
            'materialized_on.required_if' => 'Indica la fecha en que se materializó el riesgo.',
            'materialization_notes.required_if' => 'Describe el impacto y la respuesta aplicada al materializarse el riesgo.',
            'materialization_notes.min' => 'Las notas de materialización deben tener al menos 10 caracteres.',
        ];
    }
}
