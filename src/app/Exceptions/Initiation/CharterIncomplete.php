<?php

namespace App\Exceptions\Initiation;

/**
 * No se puede registrar la decisión del sponsor: faltan campos obligatorios del acta (FR-011).
 */
class CharterIncomplete extends InitiationException
{
    /**
     * @param  list<string>  $missing  Etiquetas de los campos que faltan.
     */
    public function __construct(public readonly array $missing)
    {
        parent::__construct('Completa el acta antes de registrar la decisión. Falta: '.implode(', ', $missing).'.');
    }
}
