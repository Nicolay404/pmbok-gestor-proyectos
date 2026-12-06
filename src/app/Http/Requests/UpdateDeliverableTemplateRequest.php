<?php

namespace App\Http\Requests;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\DeliverableTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edición de un entregable tipo (data-model.md, colección `deliverable_templates`). La `key` no se edita.
 */
class UpdateDeliverableTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        return $template instanceof DeliverableTemplate && $this->user()?->can('update', $template) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phase' => ['required', Rule::in(Phase::values())],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'domains' => ['required', 'array', 'min:1'],
            'domains.*' => ['string', Rule::in(array_map(static fn (PerformanceDomain $domain): string => $domain->value, PerformanceDomain::cases()))],
            'mandatory' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phase.required' => 'Selecciona la fase.',
            'phase.in' => 'La fase no es válida.',
            'name.required' => 'Ingresa el nombre del entregable.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre no puede superar 120 caracteres.',
            'description.max' => 'La descripción no puede superar 1000 caracteres.',
            'domains.required' => 'Elige al menos un dominio de desempeño PMBOK 7.',
            'domains.min' => 'Elige al menos un dominio de desempeño PMBOK 7.',
            'domains.*.in' => 'Uno de los dominios no es válido.',
        ];
    }

    /**
     * @return array{phase: string, name: string, description: string|null, domains: list<string>, mandatory: bool}
     */
    public function templateData(): array
    {
        /** @var list<string> $domains */
        $domains = array_values((array) $this->input('domains', []));

        return [
            'phase' => (string) $this->input('phase'),
            'name' => (string) $this->input('name'),
            'description' => $this->filled('description') ? (string) $this->input('description') : null,
            'domains' => $domains,
            'mandatory' => $this->boolean('mandatory'),
        ];
    }
}
