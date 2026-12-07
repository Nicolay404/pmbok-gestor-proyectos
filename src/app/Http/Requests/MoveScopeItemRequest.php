<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectPlan;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Subir, bajar o cambiar de padre un elemento de alcance (FR-003, FR-004). `parent_id` vale `root` para llevarlo a la raíz.
 */
class MoveScopeItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('editBaselines', [ProjectPlan::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'direction' => ['nullable', 'in:up,down', 'required_without:parent_id'],
            'parent_id' => ['nullable', 'string', 'required_without:direction'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'direction.required_without' => 'Indica si sube, baja o a qué padre se mueve.',
            'direction.in' => 'La dirección debe ser subir o bajar.',
            'parent_id.required_without' => 'Indica si sube, baja o a qué padre se mueve.',
        ];
    }
}
