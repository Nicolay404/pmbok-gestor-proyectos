<?php

namespace App\Services\Planning;

use Illuminate\Support\Carbon;

/**
 * Calcula en el servidor lo que necesita el diagrama de Gantt (research R8): rango de fechas, marcas del eje y la
 * posición y el ancho de cada fila en porcentaje. No dibuja nada: la vista pinta el resultado con HTML, CSS y un SVG.
 */
final class GanttBuilder
{
    private const array MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /**
     * Más de estos días de rango, el eje pasa de semanas a meses.
     */
    private const int WEEKLY_SCALE_MAX_DAYS = 120;

    /**
     * @param  list<array<string, mixed>>  $activities  Actividades con `start` y `end` en Carbon.
     * @return array{
     *     start: Carbon|null,
     *     end: Carbon|null,
     *     days: int,
     *     scale: string,
     *     ticks: list<array{label: string, left: float}>,
     *     rows: list<array<string, mixed>>,
     *     links: list<array{from: int, to: int}>
     * }
     */
    public static function build(array $activities): array
    {
        if ($activities === []) {
            return ['start' => null, 'end' => null, 'days' => 0, 'scale' => 'week', 'ticks' => [], 'rows' => [], 'links' => []];
        }

        usort($activities, static function (array $a, array $b): int {
            return [(int) ($a['order'] ?? 0), $a['start']->getTimestamp()] <=> [(int) ($b['order'] ?? 0), $b['start']->getTimestamp()];
        });

        $start = $activities[0]['start']->copy();
        $end = $activities[0]['end']->copy();

        foreach ($activities as $activity) {
            $start = $activity['start']->lt($start) ? $activity['start']->copy() : $start;
            $end = $activity['end']->gt($end) ? $activity['end']->copy() : $end;
        }

        $start = $start->startOfDay()->subDay();
        $end = $end->startOfDay()->addDay();
        $days = (int) $start->diffInDays($end) + 1;

        $names = [];
        $indexById = [];
        foreach ($activities as $index => $activity) {
            $names[(string) $activity['id']] = (string) $activity['name'];
            $indexById[(string) $activity['id']] = $index;
        }

        $rows = [];
        $links = [];

        foreach ($activities as $index => $activity) {
            $milestone = (bool) ($activity['is_milestone'] ?? false);
            $offset = (int) $start->diffInDays($activity['start']->copy()->startOfDay());
            $length = (int) $activity['start']->copy()->startOfDay()->diffInDays($activity['end']->copy()->startOfDay()) + 1;

            $predecessors = [];
            foreach ($activity['predecessor_ids'] ?? [] as $predecessorId) {
                if (isset($indexById[$predecessorId])) {
                    $predecessors[] = $names[$predecessorId];
                    $links[] = ['from' => $indexById[$predecessorId], 'to' => $index];
                }
            }

            $rows[] = [
                'id' => (string) $activity['id'],
                'name' => (string) $activity['name'],
                'is_milestone' => $milestone,
                'start' => $activity['start'],
                'end' => $activity['end'],
                'duration' => $milestone ? 0 : $length,
                'left' => round(($offset + ($milestone ? 0.5 : 0)) / $days * 100, 2),
                'width' => $milestone ? 0.0 : round($length / $days * 100, 2),
                'predecessors' => $predecessors,
                'scope_item_id' => $activity['scope_item_id'] ?? null,
            ];
        }

        $scale = $days <= self::WEEKLY_SCALE_MAX_DAYS ? 'week' : 'month';

        return [
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'scale' => $scale,
            'ticks' => $scale === 'week' ? self::weekTicks($start, $days) : self::monthTicks($start, $end, $days),
            'rows' => $rows,
            'links' => $links,
        ];
    }

    /**
     * @return list<array{label: string, left: float}>
     */
    private static function weekTicks(Carbon $start, int $days): array
    {
        $ticks = [];

        for ($offset = 0; $offset < $days; $offset += 7) {
            $ticks[] = ['label' => $start->copy()->addDays($offset)->format('d/m'), 'left' => round($offset / $days * 100, 2)];
        }

        return $ticks;
    }

    /**
     * @return list<array{label: string, left: float}>
     */
    private static function monthTicks(Carbon $start, Carbon $end, int $days): array
    {
        $ticks = [];
        $cursor = $start->copy()->addMonthNoOverflow()->startOfMonth();

        while ($cursor->lte($end)) {
            $ticks[] = [
                'label' => self::MONTHS[$cursor->month - 1].' '.$cursor->year,
                'left' => round($start->diffInDays($cursor) / $days * 100, 2),
            ];
            $cursor = $cursor->copy()->addMonthNoOverflow()->startOfMonth();
        }

        return $ticks;
    }
}
