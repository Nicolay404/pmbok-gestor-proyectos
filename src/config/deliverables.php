<?php

/*
| Entregables que se completan y reabren solo desde su artefacto (research R4 de la spec 004).
| `DeliverableService::complete()` y `reopen()` los rechazan; la vía es `completeByKey()` y `reopenByKey()`.
| Cada spec que complete un entregable desde su artefacto añade aquí su clave (contrato del motor de fases).
|
| Formato: clave => [nombre del artefacto en la frase "se completa desde ...", ruta del artefacto, texto del enlace].
*/

return [
    'managed_keys' => [
        'project_charter' => ['artifact' => 'el acta de constitución', 'route' => 'charter.show', 'link' => 'Ir al acta'],
        'stakeholder_register' => ['artifact' => 'el registro de interesados', 'route' => 'stakeholders.index', 'link' => 'Ir al registro'],
        'sponsor_approval' => ['artifact' => 'el acta de constitución', 'route' => 'charter.show', 'link' => 'Ir al acta'],
    ],
];
