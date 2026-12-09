<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreTeamTrainingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && Gate::allows('cmi.record-measurements', $project);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'team_member_id' => ['required', 'string'],
            'topic' => ['required', 'string', 'max:180'],
            'hours' => ['required', 'numeric', 'gt:0', 'max:200'],
            'trained_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'team_member_id.required' => 'Selecciona el miembro del equipo capacitado.',
            'topic.required' => 'Escribe el tema de la capacitación.',
            'hours.gt' => 'Las horas de capacitación deben ser mayores a cero.',
            'hours.max' => 'El máximo por registro es de 200 horas.',
            'trained_on.before_or_equal' => 'La fecha de capacitación no puede ser futura.',
        ];
    }
}
