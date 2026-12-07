<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectPlan;
use App\Services\Planning\ScopeTree;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de un criterio de calidad y de aceptación (FR-022; data-model.md, `QualityCriterion.scope_item_id`,
 * `QualityCriterion.description`, `QualityCriterion.metric` y `QualityCriterion.verification_method`).
 */
class StoreQualityCriterionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('manageRegisters', [ProjectPlan::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'scope_item_id' => ['nullable', 'string', $this->scopeRule()],
            'description' => ['required', 'string', 'max:500'],
            'metric' => ['required', 'string', 'max:300'],
            'verification_method' => ['required', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Describe el criterio.',
            'description.max' => 'La descripción admite hasta 500 caracteres.',
            'metric.required' => 'Indica la métrica u objetivo.',
            'metric.max' => 'La métrica admite hasta 300 caracteres.',
            'verification_method.required' => 'Indica cómo se verificará.',
            'verification_method.max' => 'El método de verificación admite hasta 300 caracteres.',
        ];
    }

    private function scopeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $plan = $project instanceof Project ? ProjectPlan::query()->where('project_id', $project->getProjectId())->first() : null;

            if ($plan === null || ScopeTree::find($plan->scope_items, (string) $value) === null) {
                $fail('Elige un elemento de alcance de este proyecto o deja el campo vacío.');
            }
        };
    }
}
