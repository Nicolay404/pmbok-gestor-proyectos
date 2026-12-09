<?php

namespace App\Services;

use App\Enums\HealthStatus;
use App\Enums\KpiDirection;
use App\Models\KpiSetting;
use App\Models\User;
use InvalidArgumentException;

/**
 * Gestiona metas y umbrales de semáforo de los 13 KPIs del Balanced Scorecard y umbrales operativos base (spec 010).
 * Combina las sobrescrituras en MongoDB (`kpi_settings`) con los valores predeterminados en `config/cmi.php`.
 */
class KpiSettingsService
{
    public const string OPERATIONAL_CODE = 'operational_health';

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Catálogo de definiciones base desde `config/cmi.php`.
     *
     * @return array<string, array{
     *     perspective: string,
     *     name: string,
     *     description: string,
     *     formula: string,
     *     source: string,
     *     unit: string,
     *     direction: string,
     *     target: float,
     *     green_threshold: float,
     *     amber_threshold: float
     * }>
     */
    public function definitions(): array
    {
        /** @var array<string, array{perspective: string, name: string, description: string, formula: string, source: string, unit: string, direction: string, target: float, green_threshold: float, amber_threshold: float}> $kpis */
        $kpis = config('cmi.kpis', []);

        return $kpis;
    }

    /**
     * Configuración vigente de los 13 KPIs del Balanced Scorecard.
     *
     * @return array<string, KpiSetting>
     */
    public function all(): array
    {
        $definitions = $this->definitions();
        $stored = KpiSetting::query()
            ->whereIn('code', array_keys($definitions))
            ->get()
            ->keyBy('code');

        $result = [];

        foreach ($definitions as $code => $definition) {
            $existing = $stored->get($code);
            $result[$code] = $existing instanceof KpiSetting
                ? $existing
                : $this->defaultModel($code, $definition);
        }

        return $result;
    }

    public function forCode(string $code): KpiSetting
    {
        $definitions = $this->definitions();
        if (! array_key_exists($code, $definitions)) {
            throw new InvalidArgumentException("El código de indicador '{$code}' no pertenece al catálogo del CMI.");
        }

        $stored = KpiSetting::query()->where('code', $code)->first();

        return $stored instanceof KpiSetting
            ? $stored
            : $this->defaultModel($code, $definitions[$code]);
    }

    /**
     * Umbrales operativos base para `ProjectHealthEvaluator` (spec 005 + sobrescritura spec 010).
     *
     * @return array{phase_days_warning: int, phase_days_critical: int, schedule_warning_days: int}
     */
    public function operationalThresholds(): array
    {
        $defaults = [
            'phase_days_warning' => (int) config('cmi.thresholds.phase_days_warning', 15),
            'phase_days_critical' => (int) config('cmi.thresholds.phase_days_critical', 30),
            'schedule_warning_days' => (int) config('cmi.thresholds.schedule_warning_days', 7),
        ];

        $stored = KpiSetting::query()->where('code', self::OPERATIONAL_CODE)->first();
        if (! $stored instanceof KpiSetting) {
            return $defaults;
        }

        return [
            'phase_days_warning' => max(1, (int) round($stored->green_threshold)),
            'phase_days_critical' => max(2, (int) round($stored->amber_threshold)),
            'schedule_warning_days' => max(0, (int) round($stored->target)),
        ];
    }

    /**
     * Evalúa un valor numérico frente a los umbrales vigentes de un KPI.
     */
    public function evaluate(string $code, ?float $value, ?KpiSetting $setting = null): ?HealthStatus
    {
        if ($value === null) {
            return null;
        }

        $resolved = $setting ?? $this->forCode($code);
        $direction = KpiDirection::from($resolved->direction);

        if ($direction === KpiDirection::HigherIsBetter) {
            if ($value >= $resolved->green_threshold) {
                return HealthStatus::Green;
            }

            return $value >= $resolved->amber_threshold ? HealthStatus::Amber : HealthStatus::Red;
        }

        if ($value <= $resolved->green_threshold) {
            return HealthStatus::Green;
        }

        return $value <= $resolved->amber_threshold ? HealthStatus::Amber : HealthStatus::Red;
    }

    /**
     * Actualiza metas y umbrales de KPIs y umbrales operativos, dejando constancia en auditoría.
     *
     * @param  array<string, array{target: float|int|string, green_threshold: float|int|string, amber_threshold: float|int|string}>  $kpis
     * @param  array{phase_days_warning: int|string, phase_days_critical: int|string, schedule_warning_days: int|string}|null  $operational
     * @return array<string, KpiSetting>
     */
    public function updateAll(array $kpis, ?array $operational, User $actor): array
    {
        $definitions = $this->definitions();
        $before = $this->snapshotState();

        foreach ($kpis as $code => $values) {
            if (! array_key_exists($code, $definitions)) {
                continue;
            }

            $definition = $definitions[$code];
            $target = (float) $values['target'];
            $green = (float) $values['green_threshold'];
            $amber = (float) $values['amber_threshold'];

            $this->assertCoherent($code, KpiDirection::from($definition['direction']), $green, $amber);

            KpiSetting::query()->updateOrCreate(
                ['code' => $code],
                [
                    'perspective' => $definition['perspective'],
                    'direction' => $definition['direction'],
                    'target' => $target,
                    'green_threshold' => $green,
                    'amber_threshold' => $amber,
                    'updated_by' => (string) $actor->getKey(),
                ],
            );
        }

        if ($operational !== null) {
            $warning = (int) $operational['phase_days_warning'];
            $critical = (int) $operational['phase_days_critical'];
            $scheduleDays = (int) $operational['schedule_warning_days'];

            if ($warning >= $critical) {
                throw new InvalidArgumentException('Los días de alerta en fase deben ser menores que los días críticos.');
            }

            KpiSetting::query()->updateOrCreate(
                ['code' => self::OPERATIONAL_CODE],
                [
                    'perspective' => 'operational',
                    'direction' => KpiDirection::LowerIsBetter->value,
                    'target' => (float) $scheduleDays,
                    'green_threshold' => (float) $warning,
                    'amber_threshold' => (float) $critical,
                    'updated_by' => (string) $actor->getKey(),
                ],
            );
        }

        $after = $this->snapshotState();
        $this->audit->record('kpi_settings.updated', 'kpi_setting', 'catalog', $before, $after, $actor);

        return $this->all();
    }

    /**
     * Restaura un indicador específico o todo el catálogo a los valores predeterminados.
     */
    public function resetDefaults(?string $code, User $actor): void
    {
        $before = $this->snapshotState();

        if ($code !== null && $code !== '') {
            if ($code !== self::OPERATIONAL_CODE && ! array_key_exists($code, $this->definitions())) {
                throw new InvalidArgumentException("El código de indicador '{$code}' no existe.");
            }

            KpiSetting::query()->where('code', $code)->delete();
            $entityId = $code;
        } else {
            KpiSetting::query()->delete();
            $entityId = 'catalog';
        }

        $after = $this->snapshotState();
        $this->audit->record('kpi_settings.reset', 'kpi_setting', $entityId, $before, $after, $actor);
    }

    /**
     * @param  array{perspective: string, direction: string, target: float, green_threshold: float, amber_threshold: float}  $definition
     */
    private function defaultModel(string $code, array $definition): KpiSetting
    {
        return new KpiSetting([
            'code' => $code,
            'perspective' => $definition['perspective'],
            'direction' => $definition['direction'],
            'target' => (float) $definition['target'],
            'green_threshold' => (float) $definition['green_threshold'],
            'amber_threshold' => (float) $definition['amber_threshold'],
            'updated_by' => null,
        ]);
    }

    private function assertCoherent(string $code, KpiDirection $direction, float $green, float $amber): void
    {
        if ($direction === KpiDirection::HigherIsBetter && $green <= $amber) {
            throw new InvalidArgumentException("El umbral verde de {$code} debe ser mayor que el umbral ámbar.");
        }

        if ($direction === KpiDirection::LowerIsBetter && $green >= $amber) {
            throw new InvalidArgumentException("El umbral verde de {$code} debe ser menor que el umbral ámbar.");
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotState(): array
    {
        $state = ['operational' => $this->operationalThresholds()];

        foreach ($this->all() as $code => $setting) {
            $state[$code] = [
                'target' => $setting->target,
                'green_threshold' => $setting->green_threshold,
                'amber_threshold' => $setting->amber_threshold,
            ];
        }

        return $state;
    }
}
