<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Declaración de alcance: lo que incluye y lo que excluye el proyecto (FR-005; data-model.md, `ProjectPlan.scope_statement`).
 */
class SaveScopeStatementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('editBaselines', [ProjectPlan::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'included' => ['nullable', 'string', 'max:4000'],
            'excluded' => ['nullable', 'string', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'included.max' => 'Lo que incluye el alcance admite hasta 4000 caracteres.',
            'excluded.max' => 'Lo que excluye el alcance admite hasta 4000 caracteres.',
        ];
    }
}
