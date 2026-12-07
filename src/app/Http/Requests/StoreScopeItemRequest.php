<?php

namespace App\Http\Requests;

use App\Enums\ScopeItemKind;
use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un elemento de alcance (FR-003, FR-004; data-model.md, `ScopeItem.kind`, `ScopeItem.parent_id`,
 * `ScopeItem.name`, `ScopeItem.description`, `ScopeItem.acceptance_criterion` y `ScopeItem.estimate`).
 */
class StoreScopeItemRequest extends FormRequest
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
            'kind' => [$this->route('item') === null ? 'required' : 'nullable', 'string', Rule::in(array_column(ScopeItemKind::cases(), 'value'))],
            'parent_id' => ['nullable', 'string'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'acceptance_criterion' => ['nullable', 'string', 'max:500'],
            'estimate' => ['nullable', 'integer', 'between:1,999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'Elige si es un elemento de la EDT o del backlog.',
            'kind.in' => 'El tipo debe ser EDT o backlog.',
            'name.required' => 'Ingresa el nombre del elemento.',
            'name.max' => 'El nombre admite hasta 160 caracteres.',
            'description.max' => 'La descripción admite hasta 1000 caracteres.',
            'acceptance_criterion.max' => 'El criterio de aceptación admite hasta 500 caracteres.',
            'estimate.integer' => 'La estimación son puntos de historia: un número entero.',
            'estimate.between' => 'La estimación va de 1 a 999 puntos.',
        ];
    }
}
