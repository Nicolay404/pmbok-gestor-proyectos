<?php

return [
    /*
     * Umbrales predeterminados del semáforo de salud básico (spec 005, ADR-005).
     * La spec 010 podrá sobreescribirlos por configuración del Superadmin manteniendo estos valores por defecto.
     */
    'thresholds' => [
        'phase_days_warning' => 15,
        'phase_days_critical' => 30,
        'schedule_warning_days' => 7,
    ],
];
