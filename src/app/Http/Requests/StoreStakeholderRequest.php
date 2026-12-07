<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Stakeholder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de un interesado (FR-001, FR-002; data-model.md, colección `stakeholders`).
 */
class StoreStakeholderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $stakeholder = $this->route('stakeholder');

        if ($stakeholder instanceof Stakeholder) {
            return $user?->can('update', $stakeholder) ?? false;
        }

        $project = $this->route('project');

        return $project instanceof Project && ($user?->can('create', [Stakeholder::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:254'],
            'power' => ['required', 'integer', 'between:1,5'],
            'interest' => ['required', 'integer', 'between:1,5'],
            'engagement_strategy' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre del interesado.',
            'name.max' => 'El nombre admite hasta 120 caracteres.',
            'role.required' => 'Ingresa el rol del interesado en el proyecto.',
            'role.max' => 'El rol admite hasta 120 caracteres.',
            'organization.max' => 'La organización admite hasta 120 caracteres.',
            'email.email' => 'Ingresa un correo válido, por ejemplo nombre@empresa.com.',
            'email.max' => 'El correo admite hasta 254 caracteres.',
            'power.required' => 'Elige el nivel de poder, de 1 a 5.',
            'power.integer' => 'El poder es un número entero de 1 a 5.',
            'power.between' => 'El poder va de 1 a 5.',
            'interest.required' => 'Elige el nivel de interés, de 1 a 5.',
            'interest.integer' => 'El interés es un número entero de 1 a 5.',
            'interest.between' => 'El interés va de 1 a 5.',
            'engagement_strategy.required' => 'Describe la estrategia de involucramiento.',
            'engagement_strategy.max' => 'La estrategia admite hasta 1000 caracteres.',
        ];
    }
}
