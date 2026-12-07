<?php

namespace App\Exceptions\Initiation;

/**
 * La versión del acta no coincide: otra escritura se adelantó (research R2).
 */
class StaleCharter extends InitiationException
{
    public function __construct(string $message = 'El acta cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.')
    {
        parent::__construct($message);
    }
}
