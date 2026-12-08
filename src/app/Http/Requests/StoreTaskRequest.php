<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use App\Exceptions\Execution\InvalidTaskTransition;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Task;
use App\Models\TeamMember;
use App\Services\Execution\TaskRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una tarea (FR-001; data-model.md, `Task.name`, `Task.description`, `Task.assignee`, `Task.planned_start`,
 * `Task.planned_end`, `Task.activity_id`, `Task.backlog_item_id`, `Task.status` y `Task.progress`).
 */
class StoreTaskRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'assignee_id' => ['required', 'string', $this->assigneeRule()],
            'planned_start' => ['required', 'date'],
            'planned_end' => ['required', 'date', 'after_or_equal:planned_start'],
            'activity_id' => ['nullable', 'string', $this->activityRule()],
            'backlog_item_id' => ['nullable', 'string', $this->backlogRule()],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'progress' => ['nullable', 'integer', 'between:0,100', $this->coherenceRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre de la tarea.',
            'name.max' => 'El nombre admite hasta 120 caracteres.',
            'description.max' => 'La descripción admite hasta 1000 caracteres.',
            'assignee_id.required' => 'Elige quién será el responsable de la tarea.',
            'planned_start.required' => 'Indica la fecha de inicio prevista.',
            'planned_start.date' => 'La fecha de inicio no es válida.',
            'planned_end.required' => 'Indica la fecha de fin prevista.',
            'planned_end.date' => 'La fecha de fin no es válida.',
            'planned_end.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'status.Illuminate\Validation\Rules\Enum' => 'Elige una de las columnas del tablero.',
            'progress.integer' => 'El avance debe ser un número entero.',
            'progress.between' => 'El avance va de 0 a 100.',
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

    private function activityRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->filled('backlog_item_id')) {
                $fail('Vincula la tarea a una actividad o a un elemento del backlog, no a ambos.');

                return;
            }

            $plan = $this->plan();
            $activity = $plan !== null ? collect($plan->activities)->first(fn (array $row): bool => (string) $row['id'] === (string) $value) : null;

            if ($activity === null || ($activity['is_milestone'] ?? false)) {
                $fail('Elige una actividad de este proyecto que no sea un hito, o deja el campo vacío.');
            }
        };
    }

    private function backlogRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $plan = $this->plan();
            $item = $plan !== null ? collect($plan->scope_items)->first(fn (array $row): bool => (string) $row['id'] === (string) $value) : null;

            if ($item === null || $item['kind'] !== 'backlog') {
                $fail('Elige un elemento del backlog de este proyecto, o deja el campo vacío.');
            }
        };
    }

    /**
     * Con estado y avance a la vez, deben ser coherentes (FR-003).
     */
    private function coherenceRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $status = TaskStatus::tryFrom((string) $this->input('status', ''));

            if ($status === null || $value === null || $value === '') {
                return;
            }

            try {
                TaskRules::validateCoherence($status, (int) $value);
            } catch (InvalidTaskTransition $exception) {
                $fail($exception->getMessage());
            }
        };
    }

    private function plan(): ?ProjectPlan
    {
        $project = $this->project();

        return $project !== null ? ProjectPlan::query()->where('project_id', $project->getProjectId())->first() : null;
    }
}
