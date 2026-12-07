<?php

namespace App\Http\Requests;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Entregable opcional del gerente (FR-008a; data-model.md, ProjectDeliverable.name,
 * ProjectDeliverable.description, ProjectDeliverable.domains y ProjectDeliverable.phase).
 */
class StoreOptionalDeliverableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('work', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'phase' => ['required', Rule::in(Phase::values())],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'domains' => ['required', 'array', 'min:1'],
            'domains.*' => ['string', Rule::in(PerformanceDomain::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phase.required' => 'Selecciona la fase del entregable.',
            'name.required' => 'Ingresa el nombre del entregable.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'domains.required' => 'Selecciona al menos un dominio de desempeño PMBOK 7.',
            'domains.min' => 'Selecciona al menos un dominio de desempeño PMBOK 7.',
        ];
    }
}
