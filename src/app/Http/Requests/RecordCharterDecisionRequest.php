<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectCharter;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Decisión del sponsor sobre el acta (FR-011; data-model.md, `CharterEvent.decided_on`, `comment` y `attachment`).
 */
class RecordCharterDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('decide', [ProjectCharter::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:approved,rejected'],
            'decided_on' => ['required', 'date', 'before_or_equal:today'],
            'comment' => ['required', 'string', 'max:2000'],
            'attachment' => RecordApprovalRequest::ATTACHMENT_RULES,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Indica si el sponsor aprobó o rechazó el acta.',
            'decision.in' => 'La decisión debe ser aprobada o rechazada.',
            'decided_on.required' => 'Indica la fecha de la decisión.',
            'decided_on.date' => 'Ingresa una fecha válida.',
            'decided_on.before_or_equal' => 'La fecha de la decisión no puede ser posterior a hoy.',
            'comment.required' => 'El comentario de la decisión es obligatorio.',
            'comment.max' => 'El comentario admite hasta 2000 caracteres.',
            'attachment.mimes' => 'El adjunto debe ser PDF, PNG, JPG, DOCX o XLSX.',
            'attachment.max' => 'El adjunto no puede superar 5 MB.',
        ];
    }
}
