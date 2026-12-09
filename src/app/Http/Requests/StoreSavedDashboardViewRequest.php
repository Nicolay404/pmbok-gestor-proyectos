<?php

namespace App\Http\Requests;

use App\Services\CmiWidgetCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreSavedDashboardViewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $scope = (string) $this->route('scope');

        return Gate::allows('cmi.personalize', $scope);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $scope = (string) $this->route('scope');
        $allowedIds = app(CmiWidgetCatalog::class)->idsForScope($scope);

        return [
            'name' => ['required', 'string', 'max:60'],
            'filters' => ['nullable', 'array'],
            'widgets' => ['required', 'array', 'min:1'],
            'widgets.*.id' => ['required', 'string', Rule::in($allowedIds)],
            'widgets.*.visible' => ['required', 'boolean'],
            'widgets.*.span' => ['required', 'integer', Rule::in([1, 2, 4])],
            'widgets.*.order' => ['required', 'integer', 'min:1'],
            'return_url' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Escribe un nombre para identificar la vista guardada.',
            'name.max' => 'El nombre de la vista no puede superar los 60 caracteres.',
        ];
    }
}
