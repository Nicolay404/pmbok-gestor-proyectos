<?php

namespace App\Http\Requests;

use App\Enums\DevelopmentApproach;
use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Enfoque de desarrollo con su justificación (FR-001; data-model.md, `ProjectPlan.approach` y
 * `ProjectPlan.approach_rationale`). `version` es la del plan que vio quien edita (research R15).
 */
class SetApproachRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('editBaselines', [ProjectPlan::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'approach' => ['required', 'string', Rule::in(DevelopmentApproach::values())],
            'approach_rationale' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.required' => 'Falta la versión de la planificación; recarga la página.',
            'approach.required' => 'Elige el enfoque de desarrollo.',
            'approach.in' => 'Elige uno de los enfoques: predictivo, ágil o híbrido.',
            'approach_rationale.required' => 'Explica brevemente por qué elegiste ese enfoque.',
            'approach_rationale.max' => 'La justificación admite hasta 2000 caracteres.',
        ];
    }
}
