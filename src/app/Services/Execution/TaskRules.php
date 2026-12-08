<?php

namespace App\Services\Execution;

use App\Enums\TaskStatus;
use App\Exceptions\Execution\InvalidTaskTransition;
use Carbon\CarbonInterface;

/**
 * Reglas puras de una tarea: coherencia entre estado y avance y fechas reales (research R3).
 * Las usan el movimiento, la edición y el rechazo de un entregable.
 */
final class TaskRules
{
    /**
     * Aplica el paso de la tarea a otro estado y devuelve su estado, avance y fechas reales resultantes.
     *
     * @param  array<string, mixed>  $task  `status`, `progress`, `actual_start` y `actual_end`; el resto de claves se conserva.
     * @return array<string, mixed>
     *
     * @throws InvalidTaskTransition si el avance no cabe en el estado de destino.
     */
    public static function transition(array $task, TaskStatus $to, ?int $progress, CarbonInterface $today): array
    {
        $day = $today->copy()->startOfDay();
        $current = (int) ($task['progress'] ?? 0);
        $start = $task['actual_start'] ?? null;

        switch ($to) {
            case TaskStatus::Todo:
                return array_merge($task, ['status' => $to, 'progress' => 0, 'actual_start' => null, 'actual_end' => null]);

            case TaskStatus::Done:
                return array_merge($task, ['status' => $to, 'progress' => 100, 'actual_start' => $start ?? $day, 'actual_end' => $day]);

            default:
                $value = $progress ?? min($current, 99);
                self::validateCoherence($to, $value);

                return array_merge($task, ['status' => $to, 'progress' => $value, 'actual_start' => $start ?? $day, 'actual_end' => null]);
        }
    }

    /**
     * "Por hacer" es 0 %, "Hecha" es 100 % y "En curso" y "En revisión" van de 0 % a 99 % (FR-003).
     *
     * @throws InvalidTaskTransition
     */
    public static function validateCoherence(TaskStatus $status, int $progress): void
    {
        $valid = match ($status) {
            TaskStatus::Todo => $progress === 0,
            TaskStatus::Done => $progress === 100,
            TaskStatus::InProgress, TaskStatus::InReview => $progress >= 0 && $progress <= 99,
        };

        if (! $valid) {
            throw new InvalidTaskTransition;
        }
    }
}
