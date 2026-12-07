<?php

namespace App\Http\Requests;

use App\Enums\CommunicationFrequency;
use App\Enums\CommunicationMedium;
use App\Enums\StakeholderStatus;
use App\Models\Communication;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\Stakeholder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de una comunicación del plan (FR-021; data-model.md, `Communication.information`,
 * `Communication.stakeholder_ids`, `Communication.frequency`, `Communication.medium` y `Communication.owner`).
 */
class StoreCommunicationRequest extends FormRequest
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
            'information' => ['required', 'string', 'max:500'],
            'stakeholder_ids' => ['required', 'array', 'min:1'],
            'stakeholder_ids.*' => ['string', $this->audienceRule()],
            'frequency' => ['required', 'string', Rule::in(CommunicationFrequency::values())],
            'medium' => ['required', 'string', Rule::in(CommunicationMedium::values())],
            'owner' => ['required', 'string', 'regex:/^(team_member|stakeholder):.+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'information.required' => 'Describe qué se comunica.',
            'information.max' => 'La información admite hasta 500 caracteres.',
            'stakeholder_ids.required' => 'Elige al menos un destinatario.',
            'stakeholder_ids.min' => 'Elige al menos un destinatario.',
            'frequency.required' => 'Elige la frecuencia.',
            'frequency.in' => 'Elige una de las frecuencias de la lista.',
            'medium.required' => 'Elige el medio.',
            'medium.in' => 'Elige uno de los medios de la lista.',
            'owner.required' => 'Elige al responsable de la comunicación.',
            'owner.regex' => 'Elige al responsable de la lista.',
        ];
    }

    /**
     * Cada destinatario debe ser un interesado activo del proyecto; los que ya estaban se conservan aunque se hayan desactivado.
     */
    private function audienceRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $communication = $this->route('communication');
            $kept = $communication instanceof Communication && in_array((string) $value, $communication->stakeholder_ids, true);

            $active = $project instanceof Project && Stakeholder::query()
                ->where('project_id', $project->getProjectId())
                ->where('status', StakeholderStatus::Active->value)
                ->where('_id', (string) $value)
                ->exists();

            if (! $active && ! $kept) {
                $fail('Elige destinatarios entre los interesados activos de este proyecto.');
            }
        };
    }
}
