<?php

namespace App\Http\Requests;

use App\Data\CharterData;
use App\Enums\BaselineKind;
use App\Enums\BudgetCategory;
use App\Enums\ScopeItemKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class StoreChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('monitoring.manage-changes', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $kinds = array_map(static fn (BaselineKind $kind): string => $kind->value, BaselineKind::cases());

        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'justification' => ['required', 'string', 'min:10', 'max:2000'],
            'affected_baselines' => ['required', 'array', 'min:1'],
            'affected_baselines.*' => ['string', Rule::in($kinds)],
            'impact_scope' => ['required', 'string', 'min:3', 'max:1000'],
            'impact_schedule' => ['required', 'string', 'min:3', 'max:1000'],
            'impact_cost' => ['required', 'string', 'min:3', 'max:1000'],

            'scope_action' => ['nullable', 'string', Rule::in(['add_item', 'update_item', 'update_statement'])],
            'scope_kind' => ['nullable', 'string', Rule::in(array_map(static fn (ScopeItemKind $k): string => $k->value, ScopeItemKind::cases()))],
            'scope_item_id' => ['nullable', 'string', 'max:64'],
            'scope_name' => ['nullable', 'string', 'max:160'],
            'scope_description' => ['nullable', 'string', 'max:1000'],
            'scope_included' => ['nullable', 'string', 'max:2000'],
            'scope_excluded' => ['nullable', 'string', 'max:2000'],

            'schedule_action' => ['nullable', 'string', Rule::in(['add_activity', 'update_activity'])],
            'schedule_activity_id' => ['nullable', 'string', 'max:64'],
            'schedule_name' => ['nullable', 'string', 'max:160'],
            'schedule_start' => ['nullable', 'date'],
            'schedule_end' => ['nullable', 'date'],
            'schedule_is_milestone' => ['nullable', 'boolean'],

            'cost_action' => ['nullable', 'string', Rule::in(['add_line', 'update_line'])],
            'cost_line_id' => ['nullable', 'string', 'max:64'],
            'cost_activity_id' => ['nullable', 'string', 'max:64'],
            'cost_category' => ['nullable', 'string', Rule::in(BudgetCategory::values())],
            'cost_description' => ['nullable', 'string', 'max:200'],
            'cost_amount' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Indica un título claro para la solicitud de cambio.',
            'description.required' => 'Describe en qué consiste el cambio solicitado.',
            'justification.required' => 'Explica la justificación de negocio o técnica del cambio.',
            'affected_baselines.required' => 'Selecciona al menos una línea base afectada.',
            'impact_scope.required' => 'Indica el análisis de impacto en el alcance.',
            'impact_schedule.required' => 'Indica el análisis de impacto en el cronograma.',
            'impact_cost.required' => 'Indica el análisis de impacto en el costo.',
        ];
    }

    /**
     * Convierte los campos validados del formulario al formato estructurado de `ChangeRequestService::create()`.
     *
     * @return array<string, mixed>
     */
    public function toServicePayload(): array
    {
        /** @var list<string> $affected */
        $affected = array_values(array_unique(array_map('strval', (array) $this->validated('affected_baselines'))));
        $proposed = [];

        if (in_array(BaselineKind::Scope->value, $affected, true)) {
            $proposed['scope'] = $this->scopeProposal();
        }

        if (in_array(BaselineKind::Schedule->value, $affected, true)) {
            $proposed['schedule'] = $this->scheduleProposal();
        }

        if (in_array(BaselineKind::Cost->value, $affected, true)) {
            $proposed['cost'] = $this->costProposal();
        }

        return [
            'title' => (string) $this->validated('title'),
            'description' => (string) $this->validated('description'),
            'justification' => (string) $this->validated('justification'),
            'affected_baselines' => $affected,
            'impact' => [
                'scope' => (string) $this->validated('impact_scope'),
                'schedule' => (string) $this->validated('impact_schedule'),
                'cost' => (string) $this->validated('impact_cost'),
            ],
            'proposed_changes' => $proposed,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function scopeProposal(): array
    {
        return array_filter([
            'action' => $this->input('scope_action'),
            'kind' => $this->input('scope_kind'),
            'item_id' => $this->input('scope_item_id'),
            'name' => $this->input('scope_name'),
            'description' => $this->input('scope_description'),
            'included' => $this->input('scope_included'),
            'excluded' => $this->input('scope_excluded'),
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduleProposal(): array
    {
        return array_filter([
            'action' => $this->input('schedule_action'),
            'activity_id' => $this->input('schedule_activity_id'),
            'name' => $this->input('schedule_name'),
            'start' => $this->input('schedule_start'),
            'end' => $this->input('schedule_end'),
            'is_milestone' => $this->boolean('schedule_is_milestone'),
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function costProposal(): array
    {
        $amountCents = 0;
        $rawAmount = (string) ($this->input('cost_amount') ?? '');
        if (trim($rawAmount) !== '') {
            try {
                $amountCents = CharterData::budgetToCents($rawAmount);
            } catch (InvalidArgumentException) {
                $amountCents = 0;
            }
        }

        return array_filter([
            'action' => $this->input('cost_action'),
            'line_id' => $this->input('cost_line_id'),
            'activity_id' => $this->input('cost_activity_id'),
            'category' => $this->input('cost_category'),
            'description' => $this->input('cost_description'),
            'amount_cents' => $amountCents,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
