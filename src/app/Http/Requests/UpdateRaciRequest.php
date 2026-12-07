<?php

namespace App\Http\Requests;

use App\Enums\RaciRole;
use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Guardado de la matriz RACI (FR-018; data-model.md, `RaciAssignment.role`). `raci[elemento][miembro]` lleva R, A, C, I o vacío.
 */
class UpdateRaciRequest extends FormRequest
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
            'raci' => ['nullable', 'array'],
            'raci.*' => ['array'],
            'raci.*.*' => ['nullable', 'string', Rule::in(RaciRole::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'raci.*.*.in' => 'Cada celda admite R, A, C, I o vacío.',
        ];
    }
}
