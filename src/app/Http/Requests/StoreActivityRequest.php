<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectPlan;
use App\Services\Planning\ScopeTree;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de una actividad o un hito del cronograma (FR-007; data-model.md, `Activity.name`,
 * `Activity.is_milestone`, `Activity.start`, `Activity.end`, `Activity.scope_item_id` y `Activity.predecessor_ids`).
 */
class StoreActivityRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:160'],
            'is_milestone' => ['nullable', 'boolean'],
            'start' => ['required', 'date'],
            'end' => ['exclude_if:is_milestone,1', 'required', 'date', 'after_or_equal:start'],
            'scope_item_id' => ['nullable', 'string', $this->scopeRule()],
            'predecessor_ids' => ['nullable', 'array'],
            'predecessor_ids.*' => ['string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre de la actividad.',
            'name.max' => 'El nombre admite hasta 160 caracteres.',
            'start.required' => 'Indica la fecha de inicio.',
            'start.date' => 'Ingresa una fecha de inicio válida.',
            'end.required' => 'Indica la fecha de fin.',
            'end.date' => 'Ingresa una fecha de fin válida.',
            'end.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }

    private function scopeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $plan = $project instanceof Project
                ? ProjectPlan::query()->where('project_id', $project->getProjectId())->first()
                : null;

            if ($plan === null || ScopeTree::find($plan->scope_items, (string) $value) === null) {
                $fail('Elige un elemento de alcance de este proyecto o deja el campo vacío.');
            }
        };
    }
}
