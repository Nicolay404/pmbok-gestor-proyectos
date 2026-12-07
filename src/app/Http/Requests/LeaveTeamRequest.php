<?php

namespace App\Http\Requests;

use App\Models\ProjectPlan;
use App\Models\TeamMember;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Baja de un miembro del equipo (FR-017; data-model.md, `TeamMember.left_on`: no anterior al alta ni futura).
 */
class LeaveTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof TeamMember
            && $member->project !== null
            && ($this->user()?->can('manageRegisters', [ProjectPlan::class, $member->project]) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $member = $this->route('member');
        $joined = $member instanceof TeamMember ? $member->joined_on->toDateString() : 'today';

        return [
            'left_on' => ['required', 'date', 'after_or_equal:'.$joined, 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'left_on.required' => 'Indica la fecha de baja.',
            'left_on.date' => 'Ingresa una fecha de baja válida.',
            'left_on.after_or_equal' => 'La fecha de baja no puede ser anterior a la de alta.',
            'left_on.before_or_equal' => 'La fecha de baja no puede ser futura.',
        ];
    }
}
