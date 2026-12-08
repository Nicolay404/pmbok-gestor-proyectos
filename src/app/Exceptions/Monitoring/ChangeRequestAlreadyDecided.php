<?php

namespace App\Exceptions\Monitoring;

use RuntimeException;

class ChangeRequestAlreadyDecided extends RuntimeException
{
    public function __construct(string $message = 'Esta solicitud de cambio ya fue decidida y no puede modificarse.')
    {
        parent::__construct($message);
    }
}
