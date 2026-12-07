<?php

namespace App\Http\Requests;

use App\Enums\StakeholderStatus;
use App\Models\Project;
use App\Models\Stakeholder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Aprobación del paso de fase (FR-011). Desde la spec 004, la persona que aprueba es un interesado activo
 * del proyecto (`stakeholder_id`, FR-017). Reglas de data-model.md: PhaseTransition.approver,
 * PhaseTransition.approved_on, PhaseTransition.comment y PhaseTransition.attachment
 * (tipos y tamaño de research R6).
 */
class RecordApprovalRequest extends FormRequest
{
    public const ATTACHMENT_RULES = ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,docx,xlsx', 'max:5120'];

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
            'stakeholder_id' => ['required', 'string', $this->activeStakeholderRule()],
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
            'stakeholder_id.required' => 'Elige a la persona que aprueba entre los interesados activos del proyecto.',
            'approved_on.required' => 'Indica la fecha de la decisión.',
            'approved_on.before_or_equal' => 'La fecha de la decisión no puede ser posterior a hoy.',
            'comment.required' => 'El comentario de la aprobación es obligatorio.',
            'attachment.mimes' => 'El adjunto debe ser PDF, PNG, JPG, DOCX o XLSX.',
            'attachment.max' => 'El adjunto no puede superar 5 MB.',
        ];
    }

    private function activeStakeholderRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $exists = $project instanceof Project && Stakeholder::query()
                ->where('project_id', $project->getProjectId())
                ->where('status', StakeholderStatus::Active->value)
                ->where('_id', (string) $value)
                ->exists();

            if (! $exists) {
                $fail('Elige a un interesado activo de este proyecto como persona que aprueba.');
            }
        };
    }
}
