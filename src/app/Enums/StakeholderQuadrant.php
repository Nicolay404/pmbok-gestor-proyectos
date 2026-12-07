<?php

namespace App\Enums;

/**
 * Cuadrante de la matriz de poder e interés (FR-002). Los niveles 4 y 5 cuentan como altos.
 */
enum StakeholderQuadrant: string
{
    case ManageClosely = 'manage_closely';
    case KeepSatisfied = 'keep_satisfied';
    case KeepInformed = 'keep_informed';
    case Monitor = 'monitor';

    public const int HIGH_THRESHOLD = 4;

    public static function fromLevels(int $power, int $interest): self
    {
        $highPower = $power >= self::HIGH_THRESHOLD;
        $highInterest = $interest >= self::HIGH_THRESHOLD;

        return match (true) {
            $highPower && $highInterest => self::ManageClosely,
            $highPower => self::KeepSatisfied,
            $highInterest => self::KeepInformed,
            default => self::Monitor,
        };
    }

    /**
     * Orden de lectura de la matriz: fila de poder alto arriba, interés bajo a la izquierda.
     *
     * @return list<self>
     */
    public static function matrixOrder(): array
    {
        return [self::KeepSatisfied, self::ManageClosely, self::Monitor, self::KeepInformed];
    }

    public function label(): string
    {
        return match ($this) {
            self::ManageClosely => 'Gestionar de cerca',
            self::KeepSatisfied => 'Mantener satisfecho',
            self::KeepInformed => 'Mantener informado',
            self::Monitor => 'Monitorear',
        };
    }

    public function suggestion(): string
    {
        return match ($this) {
            self::ManageClosely => 'Involucrar en las decisiones clave.',
            self::KeepSatisfied => 'Consultar y atender sus necesidades.',
            self::KeepInformed => 'Informar con regularidad.',
            self::Monitor => 'Seguimiento con esfuerzo mínimo.',
        };
    }
}
