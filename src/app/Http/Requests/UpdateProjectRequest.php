<?php

namespace App\Http\Requests;

use App\Models\Project;

/**
 * Edición y reasignación de proyecto (FR-002). Añade Project.version para el control optimista.
 */
class UpdateProjectRequest extends StoreProjectRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('update', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'version' => ['required', 'integer', 'min:1'],
        ]);
    }
}
