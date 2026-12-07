<?php

namespace App\Http\Requests;

use App\Data\CharterData;
use App\Enums\BudgetCategory;
use App\Models\Project;
use App\Models\ProjectPlan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Alta y edición de una partida del presupuesto (FR-011; data-model.md, `BudgetLine.activity_id`, `BudgetLine.category`,
 * `BudgetLine.description` y `BudgetLine.amount_cents`). El importe llega en dólares como `amount`.
 */
class StoreBudgetLineRequest extends FormRequest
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
            'activity_id' => ['required', 'string', $this->activityRule()],
            'category' => ['required', 'string', Rule::in(BudgetCategory::values())],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'string', $this->amountRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity_id.required' => 'Elige la actividad a la que pertenece la partida.',
            'category.required' => 'Elige la categoría de la partida.',
            'category.in' => 'Elige una de las categorías de la lista.',
            'description.required' => 'Describe la partida.',
            'description.max' => 'La descripción admite hasta 200 caracteres.',
            'amount.required' => 'Ingresa el monto de la partida.',
        ];
    }

    private function amountRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            try {
                CharterData::budgetToCents((string) $value);
            } catch (InvalidArgumentException) {
                $fail('Ingresa un importe en dólares mayor que 0, con hasta 2 decimales (por ejemplo 12500,50).');
            }
        };
    }

    private function activityRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $plan = $project instanceof Project
                ? ProjectPlan::query()->where('project_id', $project->getProjectId())->first()
                : null;

            if ($plan === null || ! collect($plan->activities)->contains('id', (string) $value)) {
                $fail('Elige una actividad del cronograma de este proyecto.');
            }
        };
    }
}
