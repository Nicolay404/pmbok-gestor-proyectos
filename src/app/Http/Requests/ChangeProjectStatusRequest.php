<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio manual de estado por el Superadmin: En pausa, Activo o Cancelado, con motivo (FR-019; data-model.md, Project.status y Project.status_reason).
 * Cerrado no se elige aquí: solo se alcanza con la aprobación de Cierre (FR-014).
 */
class ChangeProjectStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('changeStatus', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in([ProjectStatus::Active->value, ProjectStatus::Paused->value, ProjectStatus::Cancelled->value])],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Elige el nuevo estado.',
            'status.in' => 'Ese estado no se puede elegir a mano. Cerrado se alcanza al aprobar la fase de Cierre.',
            'reason.required' => 'Explica el motivo del cambio de estado.',
            'reason.min' => 'El motivo debe tener al menos 5 caracteres.',
            'reason.max' => 'El motivo no puede superar 1000 caracteres.',
        ];
    }

    public function target(): ProjectStatus
    {
        return ProjectStatus::from((string) $this->input('status'));
    }
}
