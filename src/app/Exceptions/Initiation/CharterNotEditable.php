<?php

namespace App\Exceptions\Initiation;

/**
 * El acta aprobada no se edita ni recibe decisiones hasta reabrirla (FR-014).
 */
class CharterNotEditable extends InitiationException
{
    public function __construct(string $message = 'Reabre el acta para modificarla.')
    {
        parent::__construct($message);
    }
}
