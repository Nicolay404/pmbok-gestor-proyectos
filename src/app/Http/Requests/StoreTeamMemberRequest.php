<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y edición de un miembro del equipo (FR-017; data-model.md, `TeamMember.name`, `TeamMember.role`,
 * `TeamMember.email`, `TeamMember.allocation` y `TeamMember.joined_on`).
 */
class StoreTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('manageRegisters', [ProjectPlan::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:254'],
            'allocation' => ['required', 'integer', 'between:1,100'],
            'joined_on' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre del miembro.',
            'name.max' => 'El nombre admite hasta 120 caracteres.',
            'role.required' => 'Ingresa el rol del miembro en el proyecto.',
            'role.max' => 'El rol admite hasta 120 caracteres.',
            'email.email' => 'Ingresa un correo válido, por ejemplo nombre@empresa.com.',
            'email.max' => 'El correo admite hasta 254 caracteres.',
            'allocation.required' => 'Indica la dedicación, de 1 a 100 %.',
            'allocation.integer' => 'La dedicación es un número entero de 1 a 100.',
            'allocation.between' => 'La dedicación va de 1 a 100 %.',
            'joined_on.required' => 'Indica la fecha de alta.',
            'joined_on.date' => 'Ingresa una fecha de alta válida.',
        ];
    }
}
