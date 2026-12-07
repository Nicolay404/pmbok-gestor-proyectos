# Guía de validación: Fase de Planificación y líneas base

Recorrido para comprobar de principio a fin que la spec 006 funciona. Los detalles de los campos y las rutas están en el [modelo de datos](data-model.md) y en el [contrato de rutas](contracts/rutas.md). Los escenarios 1 a 13 corresponden al PR 1 (P1); los escenarios 14 a 17, al PR 2 (P2).

## Preparación

Desde `src/` y con Docker (AGENTS.md §3):

```bash
cp .env.example .env            # solo la primera vez
docker compose up -d            # la primera vez tarda unos minutos
docker compose exec app php artisan migrate --seed
```

`migrate` crea los índices de la 006 y reabre los entregables de Planificación completados a mano (FR-024a). `--seed` añade la planificación de los proyectos de demostración y las categorías de riesgo. Contraseña de los usuarios de demostración: `Pmbok2026!`.

**Proyectos de demostración que usa esta guía** (de la spec 003):

| Proyecto | Fase y estado | Qué muestra de la 006 |
|---|---|---|
| App móvil de biblioteca (`gerente2@pmbok.local`) | Planificación, En pausa | Planificación parcial: enfoque, alcance y algunas actividades, sin líneas base. Se reactiva en el escenario 1. |
| Sistema de tutorías académicas (`gerente3@pmbok.local`) | Ejecución | Planificación completa con las líneas base versión 1 congeladas. |
| Migración del ERP financiero (`gerente1@pmbok.local`) | Seguimiento y control | Planificación completa y congelada. |
| Repositorio de tesis digitales (`gerente2@pmbok.local`) | Cierre, Cerrado | Planificación completa y congelada, solo lectura. |

## Verificaciones automáticas

```bash
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test:coverage
```

Resultado esperado: todo en verde y cobertura de al menos 80 % en `PlanningService`, `ScopeService`, `ScheduleService`, `BudgetService`, `BaselineService`, `PlanningDeliverableSync`, `ProjectPlanPolicy` y, en el PR 2, `TeamService`, `RaciService`, `RiskService`, `CommunicationService`, `QualityService`, `RiskCategoryService` y `RiskCategoryPolicy`. Los tests incluyen un caso de volumen (200 actividades) que comprueba que el Gantt y su tabla se generan en menos de 2 segundos.

## Escenarios manuales

| # | Pasos | Resultado esperado | Requisitos |
|---|---|---|---|
| 1 | Como `pmo@pmbok.local`, abre "App móvil de biblioteca" y usa **Cambiar estado** para reactivarlo. Sal e ingresa como `gerente2@pmbok.local`. Abre el proyecto y ve a **Planificación**. | Resumen con el enfoque, los ocho entregables con su estado y enlace, y las líneas base "Abiertas". Como SA, antes de reactivar, la planificación se ve en solo lectura. | FR-025, historia 5 |
| 2 | En el resumen elige el enfoque **Ágil** con una justificación. | El entregable "Enfoque de desarrollo" queda completo con un enlace a la planificación. La sección **Alcance** ofrece el backlog. | FR-001, historia 1 |
| 3 | Cambia el enfoque a **Híbrido**. | Aviso de lo que cambia, sin borrar datos. Alcance ofrece EDT y backlog. | FR-002, historia 1, esc. 3 |
| 4 | En **Alcance** escribe la declaración (incluye y excluye) y crea en la EDT "Plataforma" con dos hijos. | Códigos 1, 1.1 y 1.2; los dos hijos son paquetes de trabajo. Intenta eliminar "Plataforma": se rechaza porque tiene hijos. | FR-003, FR-005, FR-006 |
| 5 | En el backlog crea tres elementos y usa **Subir** y **Bajar** solo con el teclado. | El orden de prioridad cambia y se anuncia con el mensaje de confirmación. El entregable "Alcance y EDT o backlog" queda completo. | FR-004, historia 2, esc. 3 y 5 |
| 6 | En **Cronograma** crea dos actividades encadenadas y un hito. Cambia entre **Gantt** y **Tabla**. | Las barras y el hito aparecen en sus fechas con las conexiones de dependencia. La tabla trae los mismos datos más "Predecesoras". El entregable "Cronograma con hitos" queda completo. | FR-007, FR-009, historia 3 |
| 7 | Intenta crear una actividad que empiece antes de que termine su predecesora y una dependencia que forme un ciclo. | Ambas se rechazan, la primera nombrando la dependencia que no se cumple; no se guarda nada. | FR-008, historia 3, esc. 2 y 3 |
| 8 | Crea una actividad con fechas fuera de las del proyecto y otra sin elemento de alcance. | Se guardan con avisos visibles en el cronograma; el Gantt y la tabla marcan los avisos con texto, no solo con color. | FR-010, FR-007, historia 3, esc. 6 y 8 |
| 9 | En **Presupuesto** registra tres partidas en dos actividades. Prueba un monto 0 y uno con 3 decimales. | Total, subtotales por categoría y por actividad, y la diferencia frente al presupuesto preliminar del acta. Los montos inválidos se rechazan. "Presupuesto y línea base de costos" queda completo. Intenta eliminar una actividad con partidas: se rechaza. | FR-011, FR-012, FR-013, historia 4 |
| 10 | En la pestaña Planificación del proyecto intenta marcar a mano uno de los cuatro entregables. | No hay botón; la fila enlaza con su artefacto. Si se fuerza la petición, responde "Este entregable se completa desde …". | FR-024 |
| 11 | Con entregables obligatorios pendientes, registra la aprobación del paso eligiendo a un interesado. | Se rechaza y lista lo que falta. | Historia 5, esc. 1 |
| 12 | Con todo completo, registra la aprobación favorable. | El proyecto pasa a Ejecución y las tres líneas base quedan congeladas como versión 1, con fecha y aprobación de origen, visibles en **Líneas base**. El cambio queda en la auditoría. | FR-014, FR-016, historia 5, esc. 2 y 5 |
| 13 | Intenta crear, editar o eliminar un elemento de alcance, una actividad o una partida en el proyecto congelado (también con una petición forzada). Como SA, retrocede el proyecto a Planificación y repite. | Todo se rechaza con "La planificación está congelada…", sin cambios de datos. El retroceso no descongela. Como `gerente1@pmbok.local`, el proyecto de otro gerente da 403. | FR-015, SC-002, SC-005 |
| 14 | (PR 2) Registra tres miembros del equipo, asigna R y A en una fila del RACI y deja otra sin A. | La fila sin A se marca incompleta con el motivo. Al corregirla, "Matriz RACI" queda completo. Da de baja a un miembro: no recibe asignaciones nuevas y las existentes quedan marcadas. | FR-017, FR-018, historia 6 |
| 15 | (PR 2) Registra un riesgo con probabilidad 4 e impacto 5. Luego cambia el impacto a 2. | Severidad 20, nivel Alto con texto e icono, primero en el registro; después, 8 y nivel Medio, con el valor anterior y el nuevo en la auditoría. | FR-019, SC-003, historia 7 |
| 16 | (PR 2) Como SA, desactiva una categoría de riesgo y vuelve a registrar un riesgo. | La categoría desactivada no se ofrece, pero se conserva en los riesgos existentes. | FR-020, historia 7, esc. 4 |
| 17 | (PR 2) Registra una comunicación para dos interesados y un criterio de aceptación para un paquete de trabajo. Con las líneas base congeladas, edítalos. | Ambos entregables quedan completos y las ediciones se permiten aunque el plan esté congelado. | FR-021, FR-022, FR-023, historia 8 |

## Accesibilidad

Con el teclado y un lector de pantalla (por ejemplo NVDA):

- El Gantt se recorre fila por fila como una lista, con nombre, fechas y avisos en texto; el hito se anuncia como hito. Las conexiones de dependencia son un adorno y la información está en la tabla alternativa.
- Los botones "Subir", "Bajar" y "Mover a…" son alcanzables con Tab y se activan con Enter, sin arrastrar.
- Los niveles de riesgo, los avisos y el estado de las líneas base llevan texto e icono, no solo color.
- La matriz RACI usa encabezados de fila y de columna, y la tabla con muchas columnas se desplaza con el teclado.
- Los diálogos de alta y edición se cierran con Esc y devuelven el foco; los errores aparecen junto al campo.

## Base ya sembrada

Con una base sembrada antes de la 006, `migrate --seed` debe reabrir los entregables completados a mano de los proyectos en Planificación, completar con `PlanningDemoSeeder` la planificación de los demás proyectos sin duplicar nada y dejar las líneas base congeladas donde corresponda. Ejecutarlo dos veces no cambia nada.
