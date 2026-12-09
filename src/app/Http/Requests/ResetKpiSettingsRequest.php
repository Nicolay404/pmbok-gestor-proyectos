<?php

namespace App\Http\Requests;

use App\Services\KpiSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ResetKpiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('cmi.configure-kpis');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowed = array_merge(
            array_keys(app(KpiSettingsService::class)->definitions()),
            [KpiSettingsService::OPERATIONAL_CODE],
        );

        return [
            'code' => ['nullable', 'string', Rule::in($allowed)],
        ];
    }
}
