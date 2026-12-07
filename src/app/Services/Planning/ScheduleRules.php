<?php

namespace App\Services\Planning;

use App\Exceptions\Planning\InvalidSchedule;
use Illuminate\Support\Carbon;

/**
 * Reglas del cronograma (research R7): fechas, hitos y dependencias de fin a inicio sin ciclos.
 * Las actividades llegan como filas con `start` y `end` ya en Carbon (`ProjectPlan::activityRows()`).
 */
final class ScheduleRules
{
    /**
     * Valida una actividad nueva o editada frente a las demás del cronograma.
     *
     * @param  list<array<string, mixed>>  $others  Las demás actividades, sin la candidata.
     * @param  array<string, mixed>  $candidate
     *
     * @throws InvalidSchedule
     */
    public static function validate(array $others, array $candidate): void
    {
        $name = (string) $candidate['name'];
        /** @var Carbon $start */
        $start = $candidate['start'];
        /** @var Carbon $end */
        $end = $candidate['end'];

        if ($end->lt($start)) {
            throw new InvalidSchedule("La fecha de fin de «{$name}» no puede ser anterior a la de inicio.");
        }

        if (($candidate['is_milestone'] ?? false) && ! $start->isSameDay($end)) {
            throw new InvalidSchedule("«{$name}» es un hito: tiene una sola fecha, así que el inicio y el fin deben coincidir.");
        }

        $byId = [];
        foreach ($others as $other) {
            $byId[(string) $other['id']] = $other;
        }

        $predecessorIds = array_values($candidate['predecessor_ids'] ?? []);

        if (count($predecessorIds) !== count(array_unique($predecessorIds))) {
            throw new InvalidSchedule("«{$name}» tiene una predecesora repetida.");
        }

        foreach ($predecessorIds as $predecessorId) {
            if ($predecessorId === $candidate['id']) {
                throw new InvalidSchedule("«{$name}» no puede depender de sí misma.");
            }

            if (! isset($byId[$predecessorId])) {
                throw new InvalidSchedule("Una de las predecesoras de «{$name}» no existe.");
            }
        }

        foreach ($predecessorIds as $predecessorId) {
            if (self::reaches($byId, $predecessorId, (string) $candidate['id'])) {
                throw new InvalidSchedule("La dependencia de «{$name}» con «{$byId[$predecessorId]['name']}» formaría un ciclo.");
            }
        }

        foreach ($predecessorIds as $predecessorId) {
            /** @var Carbon $predecessorEnd */
            $predecessorEnd = $byId[$predecessorId]['end'];

            if ($start->lt($predecessorEnd)) {
                throw new InvalidSchedule(
                    "«{$name}» no puede empezar antes de que termine «{$byId[$predecessorId]['name']}» (fin: {$predecessorEnd->format('d/m/Y')}).",
                );
            }
        }

        foreach (self::successorsOf($others, (string) $candidate['id']) as $successor) {
            /** @var Carbon $successorStart */
            $successorStart = $successor['start'];

            if ($successorStart->lt($end)) {
                throw new InvalidSchedule(
                    "«{$successor['name']}» empieza el {$successorStart->format('d/m/Y')}, antes de que termine «{$name}» ({$end->format('d/m/Y')}). Ajusta primero esa actividad.",
                );
            }
        }
    }

    /**
     * Actividades que dependen de la indicada.
     *
     * @param  list<array<string, mixed>>  $activities
     * @return list<array<string, mixed>>
     */
    public static function successorsOf(array $activities, string $id): array
    {
        return array_values(array_filter(
            $activities,
            static fn (array $activity): bool => in_array($id, $activity['predecessor_ids'] ?? [], true),
        ));
    }

    /**
     * Avisos que no impiden guardar: fechas fuera del proyecto y actividades sin elemento de alcance (FR-007, FR-010).
     *
     * @param  list<array<string, mixed>>  $activities
     * @return list<array{activity_id: string, type: string, message: string}>
     */
    public static function warnings(array $activities, ?Carbon $projectStart, ?Carbon $projectEnd): array
    {
        $warnings = [];

        foreach ($activities as $activity) {
            $name = (string) $activity['name'];
            /** @var Carbon $start */
            $start = $activity['start'];
            /** @var Carbon $end */
            $end = $activity['end'];

            if (($projectStart !== null && $start->lt($projectStart->copy()->startOfDay())) || ($projectEnd !== null && $end->gt($projectEnd->copy()->endOfDay()))) {
                $warnings[] = [
                    'activity_id' => (string) $activity['id'],
                    'type' => 'out_of_range',
                    'message' => "«{$name}» queda fuera de las fechas planificadas del proyecto.",
                ];
            }

            if (($activity['scope_item_id'] ?? null) === null) {
                $warnings[] = [
                    'activity_id' => (string) $activity['id'],
                    'type' => 'no_scope',
                    'message' => "«{$name}» no tiene elemento de alcance asociado.",
                ];
            }
        }

        return $warnings;
    }

    /**
     * ¿Siguiendo las predecesoras desde `$from` se llega a `$target`? Búsqueda en profundidad sobre las demás actividades.
     *
     * @param  array<string, array<string, mixed>>  $byId
     */
    private static function reaches(array $byId, string $from, string $target): bool
    {
        $pending = [$from];
        $seen = [];

        while ($pending !== []) {
            $current = array_pop($pending);

            if ($current === $target) {
                return true;
            }

            if (isset($seen[$current]) || ! isset($byId[$current])) {
                continue;
            }

            $seen[$current] = true;

            foreach ($byId[$current]['predecessor_ids'] ?? [] as $next) {
                $pending[] = (string) $next;
            }
        }

        return false;
    }
}
