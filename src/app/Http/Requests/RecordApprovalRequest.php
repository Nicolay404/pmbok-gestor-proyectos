<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Aprobación del paso de fase (FR-011). Reglas de data-model.md: PhaseTransition.approver,
 * PhaseTransition.approved_on, PhaseTransition.comment y PhaseTransition.attachment
 * (tipos y tamaño de research R6).
 */
class RecordApprovalRequest extends FormRequest
{
    public const ATTACHMENT_RULES = ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,docx,xlsx', 'max:10240'];

    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('work', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:approved,rejected'],
            'approver_name' => ['required', 'string', 'max:120'],
            'approver_role' => ['required', 'string', 'max:120'],
            'approved_on' => ['required', 'date', 'before_or_equal:today'],
            'comment' => ['required', 'string', 'max:2000'],
            'attachment' => self::ATTACHMENT_RULES,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Indica si la decisión fue aprobada o rechazada.',
            'decision.in' => 'La decisión debe ser aprobada o rechazada.',
            'approver_name.required' => 'Indica el nombre de la persona que aprueba.',
            'approver_role.required' => 'Indica el rol de la persona que aprueba (por ejemplo, Sponsor).',
            'approved_on.required' => 'Indica la fecha de la decisión.',
            'approved_on.before_or_equal' => 'La fecha de la decisión no puede ser posterior a hoy.',
            'comment.required' => 'El comentario de la aprobación es obligatorio.',
            'attachment.mimes' => 'El adjunto debe ser PDF, PNG, JPG, DOCX o XLSX.',
            'attachment.max' => 'El adjunto no puede superar 10 MB.',
        ];
    }
}
