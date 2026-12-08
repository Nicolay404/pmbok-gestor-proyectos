<?php

namespace App\Enums;

/**
 * Estado de una tarea, que es también su columna en el tablero (data-model.md, `Task.status`).
 */
enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Done = 'done';

    /**
     * Valores en el orden de las columnas del tablero.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'Por hacer',
            self::InProgress => 'En curso',
            self::InReview => 'En revisión',
            self::Done => 'Hecha',
        };
    }

    /**
     * Posición de la columna en el tablero, empezando en 1.
     */
    public function column(): int
    {
        return match ($this) {
            self::Todo => 1,
            self::InProgress => 2,
            self::InReview => 3,
            self::Done => 4,
        };
    }

    /**
     * Una tarea abierta es la que aún no está hecha.
     */
    public function isOpen(): bool
    {
        return $this !== self::Done;
    }
}
