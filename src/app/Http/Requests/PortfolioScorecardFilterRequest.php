<?php

namespace App\Http\Requests;

use App\Enums\HealthStatus;
use App\Enums\Phase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortfolioScorecardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cmi.view-portfolio') ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'salud' => ['nullable', 'string', Rule::in(HealthStatus::values())],
            'fase' => ['nullable', 'string', Rule::in(Phase::values())],
            'gerente' => ['nullable', 'string', 'max:64'],
            'corte' => ['nullable', 'date', 'before_or_equal:today'],
            'orden' => ['nullable', 'string', Rule::in(['best_first', 'critical_first'])],
            'vista' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'salud.in' => 'El filtro de salud seleccionado no es válido.',
            'fase.in' => 'El filtro de fase seleccionado no es válido.',
            'corte.before_or_equal' => 'La fecha de corte no puede ser futura.',
            'orden.in' => 'El criterio de ordenación del ranking no es válido.',
        ];
    }
}
