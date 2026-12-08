<?php

namespace App\Exceptions\Monitoring;

use RuntimeException;

class BaselineNotFrozen extends RuntimeException
{
    public function __construct(string $message = 'Las líneas base del proyecto deben estar congeladas antes de realizar esta operación.')
    {
        parent::__construct($message);
    }
}
