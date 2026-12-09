<?php

namespace App\Http\Requests;

use App\Services\CmiWidgetCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateDashboardDefaultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('cmi.configure-defaults');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $scope = (string) $this->route('scope');
        $allowedIds = app(CmiWidgetCatalog::class)->idsForScope($scope);

        return [
            'widgets' => ['required', 'array', 'min:1'],
            'widgets.*.id' => ['required', 'string', Rule::in($allowedIds)],
            'widgets.*.visible' => ['required', 'boolean'],
            'widgets.*.span' => ['required', 'integer', Rule::in([1, 2, 4])],
            'widgets.*.order' => ['required', 'integer', 'min:1'],
            'mandatory_widget_ids' => ['nullable', 'array'],
            'mandatory_widget_ids.*' => ['string', Rule::in($allowedIds)],
        ];
    }
}
