<?php

namespace App\Exceptions\Phases;

use DomainException;

/**
 * Error de dominio del motor de fases. El mensaje está en español y se muestra al usuario.
 */
abstract class PhaseException extends DomainException {}
