<?php

namespace App\Exceptions\Monitoring;

use RuntimeException;

class PendingChangesExist extends RuntimeException
{
    public function __construct(string $message = 'No puedes declarar que no hay cambios mientras existan solicitudes de cambio pendientes.')
    {
        parent::__construct($message);
    }
}
