<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreSponsorSatisfactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && Gate::allows('cmi.record-measurements', $project);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stakeholder_id' => ['required', 'string'],
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'evaluated_on' => ['required', 'date', 'before_or_equal:today'],
            'context' => ['required', 'string', 'max:160'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stakeholder_id.required' => 'Selecciona el sponsor o interesado evaluador.',
            'score.min' => 'La calificación de satisfacción debe estar entre 1 y 5.',
            'score.max' => 'La calificación de satisfacción debe estar entre 1 y 5.',
            'evaluated_on.before_or_equal' => 'La fecha de evaluación no puede ser futura.',
            'context.required' => 'Indica el hito o entregable evaluado.',
        ];
    }
}
