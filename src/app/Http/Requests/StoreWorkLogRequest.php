<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Alta y corrección de un registro de trabajo (FR-008; data-model.md, `WorkLog.worked_on`, `WorkLog.member`,
 * `WorkLog.hours`, `WorkLog.amount_cents` y `WorkLog.note`).
 */
class StoreWorkLogRequest extends FormRequest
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
            'worked_on' => ['required', 'date', 'before_or_equal:today'],
            'member_id' => ['required', 'string', $this->memberRule()],
            'hours' => ['nullable', 'regex:/^\d{1,2}(?:[.,]\d{1,2})?$/', $this->hoursRule()],
            'amount' => ['nullable', 'regex:/^\d{1,9}(?:[.,]\d{1,2})?$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'worked_on.required' => 'Indica la fecha del trabajo.',
            'worked_on.date' => 'La fecha del trabajo no es válida.',
            'worked_on.before_or_equal' => 'La fecha del trabajo no puede ser futura.',
            'member_id.required' => 'Elige quién hizo el trabajo.',
            'hours.regex' => 'Las horas deben ser un número positivo, por ejemplo 1,25.',
            'amount.regex' => 'El monto debe ser positivo y con hasta 2 decimales, por ejemplo 120,50.',
            'note.max' => 'La nota admite hasta 500 caracteres.',
        ];
    }

    private function number(string $field): float
    {
        $value = trim((string) $this->input($field, ''));

        return $value === '' ? 0.0 : (float) str_replace(',', '.', $value);
    }

    private function hoursRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $hours = $this->number('hours');
            $max = (int) config('execution.max_hours');

            if ($hours > $max || fmod($hours * 4, 1.0) !== 0.0) {
                $fail("Las horas van de 0 a {$max} en múltiplos de 0,25.");
            }
        };
    }

    /**
     * Debe haber horas o monto mayores que cero; el error se muestra junto a las horas.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $validator->errors()->hasAny(['hours', 'amount']) && $this->number('hours') <= 0 && $this->number('amount') <= 0) {
                $validator->errors()->add('hours', 'Indica horas o un monto mayor que cero.');
            }
        });
    }

    private function memberRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $member = $project instanceof Project ? TeamMember::query()->where('project_id', $project->getProjectId())->find((string) $value) : null;

            if ($member === null) {
                $fail('Elige un miembro del equipo de este proyecto.');

                return;
            }

            $date = strtotime((string) $this->input('worked_on', ''));

            if ($member->left_on !== null && $date !== false && ! Carbon::createFromTimestamp($date)->startOfDay()->lt($member->left_on)) {
                $fail('Ese miembro ya estaba dado de baja en la fecha del trabajo.');
            }
        };
    }
}
