<?php

namespace App\Http\Requests;

use App\Data\CharterData;
use App\Enums\StakeholderStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

/**
 * Borrador del acta (FR-009, FR-010; data-model.md, colección `project_charters`). Todos los campos son opcionales.
 */
class SaveCharterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('edit', [ProjectCharter::class, $project]) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'business_justification' => ['nullable', 'string', 'max:4000'],
            'high_level_scope' => ['nullable', 'string', 'max:4000'],
            'preliminary_budget' => ['nullable', 'string', $this->budgetRule()],
            'preliminary_start' => ['nullable', 'date'],
            'preliminary_end' => ['nullable', 'date', 'after_or_equal:preliminary_start'],
            'sponsor_id' => ['nullable', 'string', $this->sponsorRule()],
            'assumptions' => ['nullable', 'string', $this->linesRule('supuestos')],
            'constraints' => ['nullable', 'string', $this->linesRule('restricciones')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'objective.max' => 'El objetivo admite hasta 2000 caracteres.',
            'business_justification.max' => 'La justificación admite hasta 4000 caracteres.',
            'high_level_scope.max' => 'El alcance admite hasta 4000 caracteres.',
            'preliminary_start.date' => 'Ingresa una fecha de inicio válida.',
            'preliminary_end.date' => 'Ingresa una fecha de fin válida.',
            'preliminary_end.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ];
    }

    private function budgetRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            try {
                CharterData::budgetToCents((string) $value);
            } catch (InvalidArgumentException) {
                $fail('Ingresa un importe en dólares mayor que 0, con hasta 2 decimales (por ejemplo 12500,50).');
            }
        };
    }

    private function sponsorRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $project = $this->route('project');
            $exists = $project instanceof Project && Stakeholder::query()
                ->where('project_id', $project->getProjectId())
                ->where('status', StakeholderStatus::Active->value)
                ->where('_id', (string) $value)
                ->exists();

            if (! $exists) {
                $fail('Elige como sponsor a un interesado activo de este proyecto.');
            }
        };
    }

    private function linesRule(string $label): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($label): void {
            $lines = CharterData::lines((string) $value);

            if (count($lines) > CharterData::MAX_LIST_ITEMS) {
                $fail('Escribe como máximo '.CharterData::MAX_LIST_ITEMS." {$label}, uno por línea.");
            }

            foreach ($lines as $line) {
                if (mb_strlen($line) > CharterData::MAX_ITEM_LENGTH) {
                    $fail('Cada línea de '.$label.' admite hasta '.CharterData::MAX_ITEM_LENGTH.' caracteres.');

                    return;
                }
            }
        };
    }
}
