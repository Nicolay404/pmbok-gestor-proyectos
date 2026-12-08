# Guía de validación: Fase de Ejecución

Recorrido para comprobar de principio a fin que la spec 007 funciona. Los detalles de los campos y las rutas están en el [modelo de datos](data-model.md) y en el [contrato de rutas](contracts/rutas.md). Los escenarios 1 a 8 corresponden al PR 1 (P1); los escenarios 9 a 14, al PR 2 (P2).

## Preparación

Desde `src/` y con Docker (AGENTS.md §3):

```bash
cp .env.example .env            # solo la primera vez
docker compose up -d            # la primera vez tarda unos minutos
docker compose exec app php artisan migrate --seed
```

`migrate` crea los índices de la 007 y reabre los entregables de Ejecución completados a mano en proyectos que siguen en Ejecución (FR-023). `--seed` añade tareas, registros, incidentes y entregas de demostración. Contraseña de los usuarios de demostración: `Pmbok2026!`.

**Proyectos de demostración que usa esta guía** (de la spec 003):

| Proyecto | Fase y estado | Qué muestra de la 007 |
|---|---|---|
| Sistema de tutorías académicas (`gerente3@pmbok.local`) | Ejecución | Datos parciales: algunas tareas terminadas, otras en curso, registros de horas y costos, un incidente abierto y entregables sin aceptar. |
| Migración del ERP financiero (`gerente1@pmbok.local`) | Seguimiento y control | Ejecución completa: todas las tareas "Hechas", incidentes resueltos y entregables aceptados. Sigue editable. |
| Repositorio de tesis digitales (`gerente2@pmbok.local`) | Cierre, Cerrado | Ejecución completa, solo lectura. |
| App móvil de biblioteca (`gerente2@pmbok.local`) | Planificación | La sección "Ejecución" explica que se habilita al llegar a esa fase. |

## Verificaciones automáticas

```bash
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test:coverage
```

Resultado esperado: todo en verde y cobertura de al menos 80 % en `TaskService`, `WorkLogService`, `ExecutionProgress`, `ExecutionDeliverableSync`, `ExecutionPolicy` y, en el PR 2, `IncidentService` y `DeliveryService`.

## Escenarios manuales

| # | Pasos | Resultado esperado | Requisitos |
|---|---|---|---|
| 1 | (PR 1) Como `gerente3@pmbok.local`, abre "Sistema de tutorías académicas" y ve a **Ejecución**. | Resumen con los cuatro entregables, sus enlaces, los totales de horas, costo real y avance. | FR-017, FR-019 |
| 2 | (PR 1) Abre el **Tablero**. En el aviso de actividades sin tarea elige **Crear tarea**, asígnala a un miembro y guárdala. | La tarea queda en "Por hacer" con avance 0 %, con el nombre y las fechas de la actividad propuestos, y desaparece del aviso. | FR-001, FR-006, historia 1 |
| 3 | (PR 1) En la tarjeta usa **Mover a** con el teclado: "En curso", luego "En revisión" y "Hecha". | El avance llega a 100 % al terminar, las fechas reales quedan registradas y "Por hacer" lo devuelve a 0 %. | FR-002, FR-003, FR-004 |
| 4 | (PR 1) Edita la tarea y asígnala a un miembro dado de baja. Después da de baja a su responsable desde Equipo y vuelve al tablero. | El miembro con baja no aparece como responsable posible; la tarea muestra "sin responsable activo". | FR-005 |
| 5 | (PR 1) En **Registros**, registra 6 horas con un monto de 120 y otro de 2 horas con 40 en la misma tarea. | La tarea muestra 8 horas y 160 de costo real, igual que el total del proyecto. Un registro sin horas ni monto, con fecha futura o negativo se rechaza junto al campo. | FR-008, FR-009, historia 2 |
| 6 | (PR 1) Corrige un registro y elimina otro. Intenta eliminar la tarea con registros. | Los totales se recalculan; la tarea no se puede eliminar y el mensaje indica cómo. | FR-007, FR-009 |
| 7 | (PR 1) En el **Resumen**, comprueba los entregables `task_board` y `actuals_log` y, como `pmo@pmbok.local`, el tablero. | Ambos entregables quedan completos con un enlace a su artefacto; el Superadmin lo ve en solo lectura. | FR-017, FR-018, FR-020 |
| 8 | (PR 1) Con 200 tareas (test de volumen o datos de prueba), abre el tablero y las listas. | Se muestran en menos de 2 segundos. | SC-003 |
| 9 | (PR 2) Abre **Incidentes** y registra uno de prioridad alta con responsable. Intenta pasarlo a "Resuelto" sin resolución. | El incidente queda "Abierto"; sin resolución, el sistema lo rechaza. Con resolución, queda "Resuelto" con su fecha. | FR-011, historia 3 |
| 10 | (PR 2) Con un incidente sin resolver, usa **Sin incidentes por ahora**. | El sistema lo rechaza e indica cuántos quedan abiertos. Con todos resueltos, la declaración se acepta. | FR-012 |
| 11 | (PR 2) Filtra los incidentes por estado y por prioridad. | Solo se ven los que cumplen; la prioridad se lee con texto y no solo con color. | FR-013 |
| 12 | (PR 2) Abre **Entregas**. Intenta presentar un entregable con una tarea sin terminar; luego termina todas sus tareas y preséntalo. | Primero el sistema indica las tareas que faltan; después queda "Presentado" con sus criterios de calidad a la vista. | FR-014, FR-015, historia 4 |
| 13 | (PR 2) Rechaza el entregable con un motivo; observa su tarea en el tablero. Termina las tareas, preséntalo y acéptalo con un interesado. | Con el rechazo vuelve a "En trabajo", sus tareas pasan a "En curso" con 99 % y el motivo queda en el historial. Al aceptarlo, no se pueden mover sus tareas. | FR-016, SC-007 |
| 14 | (PR 2) Acepta todos los entregables y revisa el Resumen. Luego rechaza uno. | `client_acceptance` queda completo al aceptar el último y vuelve a pendiente al rechazar. `issue_log` queda completo con los incidentes resueltos. | FR-017, FR-018 |

## Accesibilidad

Con el teclado y un lector de pantalla (por ejemplo NVDA):

- El tablero se recorre columna por columna como listas con encabezados; cada tarjeta anuncia su nombre, responsable, estado y avance.
- **Mover a** y los botones de cada tarjeta son alcanzables con Tab y se activan con Enter; ninguna acción exige arrastrar.
- El estado, la prioridad y el aviso de "sin responsable activo" llevan texto e icono, no solo color.
- Los diálogos se cierran con Esc y devuelven el foco; los errores aparecen junto al campo.
- Las tablas de registros e incidentes tienen encabezados y se desplazan con el teclado.

## Base ya sembrada

Con una base sembrada antes de la 007, `migrate --seed` debe reabrir los entregables de Ejecución completados a mano en el proyecto que sigue en Ejecución, completar con `ExecutionDemoSeeder` los datos de los demás proyectos sin duplicar nada y dejar los entregables completos donde corresponda. Ejecutarlo dos veces no cambia nada.
