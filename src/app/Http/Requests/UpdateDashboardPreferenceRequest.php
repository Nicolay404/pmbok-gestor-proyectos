<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\CmiWidgetCatalog;
use App\Services\DashboardLayoutService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateDashboardPreferenceRequest extends FormRequest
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
            'widgets' => ['required', 'array', 'min:1'],
            'widgets.*.id' => ['required', 'string', Rule::in($allowedIds)],
            'widgets.*.visible' => ['required', 'boolean'],
            'widgets.*.span' => ['required', 'integer', Rule::in([1, 2, 4])],
            'widgets.*.order' => ['required', 'integer', 'min:1'],
            'return_url' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var User|null $user */
            $user = $this->user();
            if ($user === null) {
                return;
            }

            $scope = (string) $this->route('scope');
            $mandatoryIds = app(DashboardLayoutService::class)
                ->defaultFor($scope, $user->role)
                ->mandatory_widget_ids ?? [];

            /** @var list<array<string, mixed>> $widgets */
            $widgets = (array) $this->input('widgets', []);

            foreach ($widgets as $item) {
                $id = (string) ($item['id'] ?? '');
                $visible = filter_var($item['visible'] ?? true, FILTER_VALIDATE_BOOLEAN);

                if (in_array($id, $mandatoryIds, true) && ! $visible) {
                    $validator->errors()->add(
                        'widgets',
                        'No puedes ocultar un indicador marcado como obligatorio por el Superadmin.',
                    );
                }
            }
        });
    }
}
