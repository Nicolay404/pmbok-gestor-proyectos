<?php

/*
| Parámetros de la fase de Ejecución (spec 007, data-model.md y research R4).
*/

return [
    // Topes duros por proyecto, para acotar el volumen de cada colección.
    'limits' => [
        'tasks' => 500,
        'work_logs' => 10000,
        'incidents' => 500,
    ],

    // Horas máximas de un registro de trabajo (múltiplos de 0,25).
    'max_hours' => 24,
];
