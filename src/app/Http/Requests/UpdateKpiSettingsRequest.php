<?php

namespace App\Http\Requests;

use App\Enums\KpiDirection;
use App\Services\KpiSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class UpdateKpiSettingsRequest extends FormRequest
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
        $definitions = app(KpiSettingsService::class)->definitions();
        $rules = [
            'kpis' => ['required', 'array'],
            'operational' => ['required', 'array'],
            'operational.phase_days_warning' => ['required', 'integer', 'min:1', 'max:365'],
            'operational.phase_days_critical' => ['required', 'integer', 'min:2', 'max:730'],
            'operational.schedule_warning_days' => ['required', 'integer', 'min:0', 'max:180'],
        ];

        foreach (array_keys($definitions) as $code) {
            $rules["kpis.{$code}"] = ['required', 'array'];
            $rules["kpis.{$code}.target"] = ['required', 'numeric', 'between:-1000,10000'];
            $rules["kpis.{$code}.green_threshold"] = ['required', 'numeric', 'between:-1000,10000'];
            $rules["kpis.{$code}.amber_threshold"] = ['required', 'numeric', 'between:-1000,10000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kpis.required' => 'Debes enviar la configuración de los indicadores del CMI.',
            'operational.phase_days_warning.min' => 'Los días de alerta en fase deben ser al menos 1.',
            'operational.phase_days_critical.min' => 'Los días críticos en fase deben ser al menos 2.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateKpiCoherence($validator);
            $this->validateOperationalCoherence($validator);
        });
    }

    private function validateKpiCoherence(Validator $validator): void
    {
        $definitions = app(KpiSettingsService::class)->definitions();
        /** @var array<string, array<string, mixed>> $kpis */
        $kpis = (array) $this->input('kpis', []);

        foreach ($definitions as $code => $definition) {
            $greenRaw = $kpis[$code]['green_threshold'] ?? null;
            $amberRaw = $kpis[$code]['amber_threshold'] ?? null;

            if (! is_numeric($greenRaw) || ! is_numeric($amberRaw)) {
                continue;
            }

            $message = $this->coherenceError(
                $definition['name'],
                KpiDirection::from($definition['direction']),
                (float) $greenRaw,
                (float) $amberRaw,
            );

            if ($message !== null) {
                $validator->errors()->add("kpis.{$code}.green_threshold", $message);
            }
        }
    }

    private function coherenceError(string $name, KpiDirection $direction, float $green, float $amber): ?string
    {
        if ($direction === KpiDirection::HigherIsBetter && $green <= $amber) {
            return "En {$name}, el umbral verde debe ser mayor que el umbral ámbar.";
        }

        if ($direction === KpiDirection::LowerIsBetter && $green >= $amber) {
            return "En {$name}, el umbral verde debe ser menor que el umbral ámbar.";
        }

        return null;
    }

    private function validateOperationalCoherence(Validator $validator): void
    {
        $warning = $this->input('operational.phase_days_warning');
        $critical = $this->input('operational.phase_days_critical');
        if (is_numeric($warning) && is_numeric($critical) && (int) $warning >= (int) $critical) {
            $validator->errors()->add(
                'operational.phase_days_warning',
                'Los días de alerta en fase deben ser menores que los días críticos.',
            );
        }
    }
}
