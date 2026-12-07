<?php

namespace App\Enums;

/**
 * Tipo de elemento de alcance: nodo de la EDT o elemento del backlog (research R6).
 */
enum ScopeItemKind: string
{
    case Wbs = 'wbs';
    case Backlog = 'backlog';

    public function label(): string
    {
        return match ($this) {
            self::Wbs => 'Elemento de la EDT',
            self::Backlog => 'Elemento del backlog',
        };
    }
}
