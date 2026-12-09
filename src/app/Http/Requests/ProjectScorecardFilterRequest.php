<?php

namespace App\Http\Requests;

use App\Enums\BscPerspective;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectScorecardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'corte' => ['nullable', 'date', 'before_or_equal:today'],
            'desde' => ['nullable', 'date', 'before_or_equal:today'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde', 'before_or_equal:today'],
            'perspectiva' => ['nullable', 'string', Rule::in(BscPerspective::values())],
            'vista' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'corte.before_or_equal' => 'La fecha de corte no puede ser futura.',
            'desde.before_or_equal' => 'La fecha inicial no puede ser futura.',
            'hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'hasta.before_or_equal' => 'La fecha final no puede ser futura.',
            'perspectiva.in' => 'Selecciona una perspectiva válida del cuadro de mando.',
        ];
    }
}
