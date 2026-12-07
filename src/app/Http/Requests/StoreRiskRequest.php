<?php

namespace App\Http\Requests;

use App\Enums\RiskResponseStrategy;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Risk;
use App\Models\RiskCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un riesgo (FR-019; data-model.md, `Risk.description`, `Risk.category_id`, `Risk.probability`,
 * `Risk.impact`, `Risk.response_strategy`, `Risk.response_plan` y `Risk.owner`).
 */
class StoreRiskRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:1000'],
            'category_id' => ['required', 'string', $this->categoryRule()],
            'probability' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'response_strategy' => ['required', 'string', Rule::in(RiskResponseStrategy::values())],
            'response_plan' => ['required', 'string', 'max:1000'],
            'owner' => ['required', 'string', 'regex:/^(team_member|stakeholder):.+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Describe el riesgo.',
            'description.max' => 'La descripción admite hasta 1000 caracteres.',
            'category_id.required' => 'Elige la categoría del riesgo.',
            'probability.required' => 'Indica la probabilidad, de 1 a 5.',
            'probability.integer' => 'La probabilidad es un número entero de 1 a 5.',
            'probability.between' => 'La probabilidad va de 1 a 5.',
            'impact.required' => 'Indica el impacto, de 1 a 5.',
            'impact.integer' => 'El impacto es un número entero de 1 a 5.',
            'impact.between' => 'El impacto va de 1 a 5.',
            'response_strategy.required' => 'Elige la estrategia de respuesta.',
            'response_strategy.in' => 'Elige una de las estrategias de la lista.',
            'response_plan.required' => 'Describe el plan de respuesta.',
            'response_plan.max' => 'El plan de respuesta admite hasta 1000 caracteres.',
            'owner.required' => 'Elige al responsable del riesgo.',
            'owner.regex' => 'Elige al responsable de la lista.',
        ];
    }

    /**
     * La categoría debe existir y estar activa; si el riesgo ya la tenía, se conserva aunque se haya desactivado (FR-020).
     */
    private function categoryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $risk = $this->route('risk');
            $unchanged = $risk instanceof Risk && $risk->category_id === (string) $value;
            $category = RiskCategory::query()->find((string) $value);

            if ($category === null || (! $category->active && ! $unchanged)) {
                $fail('Elige una categoría activa de la lista.');
            }
        };
    }
}
