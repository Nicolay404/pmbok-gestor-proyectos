<?php

namespace App\Http\Requests;

use App\Enums\IncidentStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de estado de un incidente (FR-011; data-model.md, `Incident.status` y `Incident.resolution`).
 */
class ChangeIncidentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('manage', [Task::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(IncidentStatus::class)],
            'resolution' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn (): bool => $this->input('status') === IncidentStatus::Resolved->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Elige el nuevo estado.',
            'status.Illuminate\Validation\Rules\Enum' => 'Elige un estado de la lista: abierto, en resolución o resuelto.',
            'resolution.required' => 'Escribe cómo se resolvió el incidente para marcarlo como resuelto.',
            'resolution.max' => 'La resolución admite hasta 2000 caracteres.',
        ];
    }
}
