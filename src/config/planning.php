<?php

/*
| Parámetros de la planificación (spec 006, research R1, R3 y R6).
*/

return [
    // Niveles máximos de la EDT.
    'max_wbs_depth' => 6,

    // Topes duros de las listas embebidas en el plan, para acotar el tamaño del documento (research R1).
    'limits' => [
        'scope_items' => 300,
        'activities' => 500,
        'budget_lines' => 1000,
    ],

    // Segundos tras los que un bloqueo de congelación sin aprobación se libera (ADR-006).
    'freeze_lock_seconds' => 120,
];
