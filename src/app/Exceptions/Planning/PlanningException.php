<?php

namespace App\Exceptions\Planning;

use DomainException;

/**
 * Reglas de negocio de la planificación y las líneas base (spec 006). Los controladores las traducen en mensajes de formulario.
 */
abstract class PlanningException extends DomainException {}
