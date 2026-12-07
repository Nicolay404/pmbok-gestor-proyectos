<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectCharter;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reapertura del acta aprobada con motivo (FR-014; data-model.md, `CharterEvent.comment` del evento `reopened`).
 */
class ReopenCharterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('reopen', [ProjectCharter::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'comment' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Indica el motivo de la reapertura.',
            'comment.max' => 'El motivo admite hasta 2000 caracteres.',
        ];
    }
}
