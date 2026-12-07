<?php

namespace App\Services\Planning;

/**
 * Totales del presupuesto (research R9): total, subtotales por categoría y por actividad, y la diferencia
 * frente al presupuesto preliminar del acta. Todo en centavos de dólar.
 */
final class BudgetSummary
{
    /**
     * @param  list<array<string, mixed>>  $lines  Partidas (`BudgetLine`).
     */
    public function __construct(
        private readonly array $lines,
        private readonly ?int $preliminaryCents,
    ) {}

    public function total(): int
    {
        return array_sum(array_map(static fn (array $line): int => (int) $line['amount_cents'], $this->lines));
    }

    /**
     * @return array<string, int>
     */
    public function byCategory(): array
    {
        return $this->groupBy('category');
    }

    /**
     * @return array<string, int>
     */
    public function byActivity(): array
    {
        return $this->groupBy('activity_id');
    }

    public function preliminary(): ?int
    {
        return $this->preliminaryCents;
    }

    /**
     * Total menos el presupuesto preliminar; positivo si lo supera. Null si el acta no tiene presupuesto.
     */
    public function difference(): ?int
    {
        return $this->preliminaryCents === null ? null : $this->total() - $this->preliminaryCents;
    }

    public function differencePercent(): ?float
    {
        $difference = $this->difference();

        if ($difference === null || $this->preliminaryCents === 0) {
            return null;
        }

        return round($difference / (int) $this->preliminaryCents * 100, 2);
    }

    public function exceedsPreliminary(): bool
    {
        return $this->preliminaryCents !== null && $this->total() > $this->preliminaryCents;
    }

    /**
     * @return array<string, int>
     */
    private function groupBy(string $key): array
    {
        $groups = [];

        foreach ($this->lines as $line) {
            $group = (string) $line[$key];
            $groups[$group] = ($groups[$group] ?? 0) + (int) $line['amount_cents'];
        }

        return $groups;
    }
}
