<?php

namespace App\Exceptions\Execution;

use App\Exceptions\Planning\PlanningException;

/**
 * Reglas de negocio de la fase de Ejecución (spec 007). Extiende la excepción de la planificación para que los controladores
 * reutilicen `HandlesPlanningActions` sin cambios.
 */
abstract class ExecutionException extends PlanningException {}
