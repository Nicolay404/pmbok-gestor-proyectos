<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\Task;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Decisión del cliente sobre un entregable presentado (FR-015 y FR-016; data-model.md, `DeliveryEvent.kind`,
 * `DeliveryEvent.stakeholder`, `DeliveryEvent.on` y `DeliveryEvent.reason`).
 */
class DecideDeliveryRequest extends FormRequest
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
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'stakeholder_id' => ['required', 'string', $this->stakeholderRule()],
            'decided_on' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:1000', Rule::requiredIf(fn (): bool => $this->input('decision') === 'rejected')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Elige si el cliente acepta o rechaza el entregable.',
            'decision.in' => 'Elige aceptar o rechazar.',
            'stakeholder_id.required' => 'Elige el interesado que decide.',
            'decided_on.required' => 'Indica la fecha de la decisión.',
            'decided_on.date' => 'La fecha de la decisión no es válida.',
            'decided_on.before_or_equal' => 'La fecha de la decisión no puede ser futura.',
            'reason.required' => 'Escribe el motivo del rechazo.',
            'reason.max' => 'El motivo admite hasta 1000 caracteres.',
        ];
    }

    private function stakeholderRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $stakeholder = $project instanceof Project ? Stakeholder::query()->where('project_id', $project->getProjectId())->find((string) $value) : null;

            if ($stakeholder === null || ! $stakeholder->isActive()) {
                $fail('Elige un interesado activo de este proyecto.');
            }
        };
    }
}
