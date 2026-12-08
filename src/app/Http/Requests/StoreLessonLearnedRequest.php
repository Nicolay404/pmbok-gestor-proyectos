<?php

namespace App\Http\Requests;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonLearnedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('monitoring.manage-lessons', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $domains = array_map(static fn (PerformanceDomain $domain): string => $domain->value, PerformanceDomain::cases());

        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'domain' => ['required', 'string', Rule::in($domains)],
            'phase' => ['required', 'string', Rule::in(Phase::values())],
            'category' => ['required', 'string', Rule::in(LessonCategory::values())],
            'situation' => ['required', 'string', 'min:10', 'max:2000'],
            'recommendation' => ['required', 'string', 'min:10', 'max:2000'],
            'recorded_on' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Indica un título breve para la lección aprendida.',
            'domain.required' => 'Selecciona el dominio de desempeño PMBOK 7 relacionado.',
            'phase.required' => 'Selecciona la fase del proyecto donde surgió la lección.',
            'category.required' => 'Selecciona si corresponde a algo que funcionó bien o a una oportunidad de mejora.',
            'situation.required' => 'Describe la situación o contexto observado.',
            'recommendation.required' => 'Describe la recomendación para futuros cortes o proyectos.',
            'recorded_on.required' => 'Indica la fecha de registro de la lección.',
        ];
    }
}
