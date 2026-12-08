<?php

namespace App\Http\Requests;

use App\Enums\IncidentPriority;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un incidente (FR-011; data-model.md, `Incident.title`, `Incident.description`, `Incident.priority`,
 * `Incident.assignee`, `Incident.reported_on` y `Incident.task_id`).
 */
class StoreIncidentRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', Rule::enum(IncidentPriority::class)],
            'assignee_id' => ['required', 'string', $this->assigneeRule()],
            'reported_on' => ['required', 'date', 'before_or_equal:today'],
            'task_id' => ['nullable', 'string', $this->taskRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Escribe el título del incidente.',
            'title.max' => 'El título admite hasta 160 caracteres.',
            'description.max' => 'La descripción admite hasta 2000 caracteres.',
            'priority.required' => 'Elige la prioridad.',
            'priority.Illuminate\Validation\Rules\Enum' => 'Elige una prioridad de la lista: baja, media, alta o crítica.',
            'assignee_id.required' => 'Elige quién será el responsable del incidente.',
            'reported_on.required' => 'Indica la fecha de reporte.',
            'reported_on.date' => 'La fecha de reporte no es válida.',
            'reported_on.before_or_equal' => 'La fecha de reporte no puede ser futura.',
        ];
    }

    private function project(): ?Project
    {
        $project = $this->route('project');

        return $project instanceof Project ? $project : null;
    }

    private function assigneeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->project();
            $member = $project !== null ? TeamMember::query()->where('project_id', $project->getProjectId())->find((string) $value) : null;

            if ($member === null || $member->hasLeft()) {
                $fail('Elige un miembro activo del equipo de este proyecto.');
            }
        };
    }

    private function taskRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->project();

            if ($project === null || Task::query()->where('project_id', $project->getProjectId())->find((string) $value) === null) {
                $fail('Elige una tarea de este proyecto, o deja el campo vacío.');
            }
        };
    }
}
