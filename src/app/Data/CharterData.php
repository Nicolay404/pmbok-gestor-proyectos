<?php

namespace App\Data;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Contenido del acta que guarda el gerente (FR-009). Normaliza el presupuesto a centavos de dólar (research R7)
 * y los supuestos y restricciones, escritos uno por línea, a listas (research R9).
 */
final readonly class CharterData
{
    public const int MAX_BUDGET_CENTS = 99_999_999_999;

    public const int MAX_LIST_ITEMS = 20;

    public const int MAX_ITEM_LENGTH = 300;

    /**
     * @param  list<string>  $assumptions
     * @param  list<string>  $constraints
     */
    public function __construct(
        public ?string $objective,
        public ?string $businessJustification,
        public ?string $highLevelScope,
        public ?int $preliminaryBudgetCents,
        public ?Carbon $preliminaryStart,
        public ?Carbon $preliminaryEnd,
        public ?string $sponsorId,
        public array $assumptions,
        public array $constraints,
    ) {}

    /**
     * @param  array<string, mixed>  $input  Datos ya validados del formulario.
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): ?string => self::nullable($input[$key] ?? null);
        $date = static fn (string $key): ?Carbon => ($value = $text($key)) !== null ? Carbon::parse($value)->startOfDay() : null;
        $budget = $text('preliminary_budget');

        return new self(
            $text('objective'),
            $text('business_justification'),
            $text('high_level_scope'),
            $budget !== null ? self::budgetToCents($budget) : null,
            $date('preliminary_start'),
            $date('preliminary_end'),
            $text('sponsor_id'),
            self::lines(is_string($input['assumptions'] ?? null) ? $input['assumptions'] : null),
            self::lines(is_string($input['constraints'] ?? null) ? $input['constraints'] : null),
        );
    }

    /**
     * Importe con hasta 2 decimales (coma o punto), mayor que 0 y hasta 999 999 999,99.
     *
     * @throws InvalidArgumentException si el importe no es válido.
     */
    public static function budgetToCents(string $amount): int
    {
        if (preg_match('/^(\d{1,9})(?:[.,](\d{1,2}))?$/', trim($amount), $matches) !== 1) {
            throw new InvalidArgumentException('Importe no válido.');
        }

        $cents = ((int) $matches[1]) * 100 + (int) str_pad($matches[2] ?? '0', 2, '0');

        if ($cents <= 0 || $cents > self::MAX_BUDGET_CENTS) {
            throw new InvalidArgumentException('Importe fuera de rango.');
        }

        return $cents;
    }

    public static function formatBudget(int $cents): string
    {
        return 'US$ '.number_format($cents / 100, 2, ',', '.');
    }

    /**
     * Valor del campo del formulario para un importe guardado.
     */
    public static function budgetInput(?int $cents): string
    {
        return $cents === null ? '' : number_format($cents / 100, 2, ',', '');
    }

    /**
     * @return list<string>
     */
    public static function lines(?string $text): array
    {
        if ($text === null) {
            return [];
        }

        $lines = array_map('trim', preg_split('/\R/u', $text) ?: []);

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }

    /**
     * Campos del documento `project_charters` (data-model.md).
     *
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'objective' => $this->objective,
            'business_justification' => $this->businessJustification,
            'high_level_scope' => $this->highLevelScope,
            'preliminary_budget_cents' => $this->preliminaryBudgetCents,
            'preliminary_start' => $this->preliminaryStart,
            'preliminary_end' => $this->preliminaryEnd,
            'sponsor_id' => $this->sponsorId,
            'assumptions' => $this->assumptions,
            'constraints' => $this->constraints,
        ];
    }

    private static function nullable(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
