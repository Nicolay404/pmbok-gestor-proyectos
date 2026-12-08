<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de columna de una tarea con "Mover a" o con el arrastre (FR-002; data-model.md, `Task.status` y `Task.progress`).
 */
class MoveTaskRequest extends FormRequest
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
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'progress' => ['nullable', 'integer', $this->progressRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Elige la columna de destino.',
            'status.Illuminate\Validation\Rules\Enum' => 'Elige una de las columnas del tablero.',
            'progress.integer' => 'El avance debe ser un número entero.',
        ];
    }

    /**
     * En "En curso" y "En revisión" el avance va de 0 a 99; en las otras columnas se ignora.
     */
    private function progressRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $status = TaskStatus::tryFrom((string) $this->input('status', ''));

            if (in_array($status, [TaskStatus::InProgress, TaskStatus::InReview], true) && ((int) $value < 0 || (int) $value > 99)) {
                $fail('En esta columna el avance va de 0 a 99.');
            }
        };
    }
}
