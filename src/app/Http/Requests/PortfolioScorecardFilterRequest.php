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
        ];
    }
}
