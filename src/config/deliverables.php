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
        'development_approach' => ['artifact' => 'el enfoque de la planificación', 'route' => 'planning.show', 'link' => 'Elegir el enfoque'],
        'scope_wbs' => ['artifact' => 'el alcance de la planificación', 'route' => 'scope.index', 'link' => 'Ir al alcance'],
        'schedule' => ['artifact' => 'el cronograma de la planificación', 'route' => 'schedule.index', 'link' => 'Ir al cronograma'],
        'cost_baseline' => ['artifact' => 'el presupuesto de la planificación', 'route' => 'budget.index', 'link' => 'Ir al presupuesto'],
        'raci_matrix' => ['artifact' => 'la matriz RACI de la planificación', 'route' => 'raci.index', 'link' => 'Ir a la matriz'],
        'risk_register' => ['artifact' => 'el registro de riesgos de la planificación', 'route' => 'risks.index', 'link' => 'Ir a los riesgos'],
        'communications_plan' => ['artifact' => 'el plan de comunicaciones de la planificación', 'route' => 'communications.index', 'link' => 'Ir al plan'],
        'quality_criteria' => ['artifact' => 'los criterios de calidad de la planificación', 'route' => 'quality.index', 'link' => 'Ir a los criterios'],
        'task_board' => ['artifact' => 'el tablero de la ejecución', 'route' => 'tasks.index', 'link' => 'Ir al tablero'],
        'actuals_log' => ['artifact' => 'los registros de trabajo de la ejecución', 'route' => 'worklogs.index', 'link' => 'Ir a los registros'],
        'issue_log' => ['artifact' => 'el registro de incidentes de la ejecución', 'route' => 'incidents.index', 'link' => 'Ir a los incidentes'],
        'client_acceptance' => ['artifact' => 'los entregables de la ejecución', 'route' => 'deliveries.index', 'link' => 'Ir a los entregables'],
        'earned_value_report' => ['artifact' => 'el informe de valor ganado', 'route' => 'evm.index', 'link' => 'Ir a valor ganado'],
        'change_log' => ['artifact' => 'el registro de solicitudes de cambio', 'route' => 'changes.index', 'link' => 'Ir a cambios'],
        'risk_followup' => ['artifact' => 'el seguimiento de riesgos y lecciones', 'route' => 'risk-tracking.index', 'link' => 'Ir a seguimiento'],
        'formal_acceptance' => ['artifact' => 'la verificación de cierre', 'route' => 'closing.index', 'link' => 'Ir al cierre'],
        'final_report' => ['artifact' => 'el informe final del cierre', 'route' => 'closing.report', 'link' => 'Ir al informe'],
        'lessons_learned' => ['artifact' => 'la consolidación de lecciones del cierre', 'route' => 'closing.lessons', 'link' => 'Ir a las lecciones'],
    ],
];
