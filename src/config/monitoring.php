<?php

return [
    /*
     * Umbrales predeterminados del semáforo de desempeño EVM (spec 008, research R2).
     * La spec 010 podrá sobreescribirlos por configuración del Superadmin manteniendo estos valores por defecto.
     */
    'evm_thresholds' => [
        'green_min' => 0.95,
        'amber_min' => 0.85,
    ],

    /*
     * Límites para adjuntos de evidencia en decisiones de solicitudes de cambio (Constitución XII).
     */
    'attachment_max_kb' => 5120,
    'attachment_mimes' => ['pdf', 'png', 'jpg', 'jpeg', 'webp'],
];
