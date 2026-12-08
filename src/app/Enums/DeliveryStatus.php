<?php

namespace App\Enums;

/**
 * Estado de un entregable (data-model.md, `DeliveryItem.status`). "En trabajo" es el estado predeterminado y no se guarda
 * hasta que el entregable se presenta por primera vez.
 */
enum DeliveryStatus: string
{
    case InProgress = 'in_progress';
    case Presented = 'presented';
    case Accepted = 'accepted';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'En trabajo',
            self::Presented => 'Presentado',
            self::Accepted => 'Aceptado',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::InProgress => 'play',
            self::Presented => 'clock',
            self::Accepted => 'check-circle',
        };
    }
}
