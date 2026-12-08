# Plan de implementación: Fase de Ejecución

**Rama**: `007-fase-ejecucion` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/007-fase-ejecucion/spec.md`, con 7 clarificaciones del 2026-12-07 (3 de la especificación y 4 de `clarify`).

## Resumen

El gerente convierte el trabajo planificado en tareas y las sigue en un tablero Kanban de cuatro columnas, registra las horas y los costos reales de cada tarea, anota los incidentes con su resolución y presenta los entregables al cliente, que los acepta o rechaza. Los cuatro entregables de Ejecución (`task_board`, `actuals_log`, `issue_log` y `client_acceptance`) pasan a completarse desde esos artefactos, con el mismo patrón que la 004 y la 006. El avance y el costo real quedan disponibles, por tarea y por actividad, para el valor ganado de la spec 008.

La 007 solo lee el plan de la 006 (actividades, elementos de alcance, equipo y criterios de calidad) y nunca lo escribe. Sus datos son registros de última escritura con auditoría, en cinco colecciones propias: no necesitan el control de versión del plan, porque no hay referencias cruzadas que validar de una sola vez ni líneas base que proteger (research R1).

## Contexto técnico

**Lenguaje y versión**: PHP 8.4. Node.js 22 LTS solo para compilar activos.

**Dependencias principales**: las de las specs 003 a 006 (Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4 con Vite). **Sin dependencias nuevas**: el tablero es HTML con formularios; el arrastre es una mejora progresiva en JavaScript sin librerías (research R6).

**Almacenamiento**: MongoDB 8.0 en servidor único.
- Colecciones nuevas: `tasks`, `work_logs` (PR 1), `incidents`, `incident_declarations` y `delivery_items` (PR 2) ([data-model.md](data-model.md)).
- Sin archivos adjuntos.

**Pruebas**: Pest.
- **Unit:** `TaskRules` (coherencia de estado, avance y fechas), `KanbanBoard` (columnas y avisos), `ExecutionProgress` (sumas y promedios), `DeliveryItems` (qué es un entregable y de qué tareas depende) y `ExecutionDeliverableSync`.
- **Feature:** Policy, controladores, Form Requests, servicios contra la base `pmbok_test`, las migraciones y los seeders.

**Plataforma**: contenedores Linux con Docker Compose, en local y en GitHub Actions.

**Tipo de proyecto**: aplicación web monolítica (MVC con Blade).

**Objetivos de rendimiento**: con 200 tareas, el tablero y las listas se generan en menos de 2 s (SC-003), comprobado con un test de volumen. Cada página hace lecturas indexadas por proyecto.

**Restricciones**:
- Sin transacciones multidocumento (ADR-004): cada escritura toca una sola colección o es idempotente. El rechazo de un entregable actualiza varias tareas con una operación por tarea y es reintentable (research R5).
- No se escribe en `project_plans` ni en `plan_baselines`; solo se leen.
- No se escribe en los campos del motor salvo a través de `DeliverableService`.
- Topes duros en `config/execution.php` (500 tareas, 10 000 registros de trabajo y 500 incidentes por proyecto).
- Interfaz en español y WCAG 2.2 AA; ninguna acción obliga a arrastrar.

**Escala y alcance**: 5 colecciones, unos 6 servicios y 3 ayudantes puros nuevos, 1 Policy nueva, unas 25 rutas, unas 6 vistas principales y sus parciales. Cambios acotados en 6 archivos de otras specs.

**Dependencias de otras specs**:
- La 006 está integrada en `main` (PR #19 a #22). Se usan `PlanningService::forProject()`, `ScopeTree` (`isWorkPackage`, `labels`), `TeamService::activeFor()` y `QualityService::forProject()`, con los ids estables del plan.
- Se usan también `DeliverableService` (`completeByKey` y `reopenByKey`), `StakeholderService` (interesados activos para la decisión del cliente), `ProjectPolicy`, `AuditLogger` y `CharterData::budgetToCents()` para los importes.

## Constitution Check

*Puerta: debe pasar antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | Cubre los dominios de Trabajo del proyecto (tareas e incidentes), Entrega (aceptación del cliente), Equipo (responsables) y Medición (avance y costo real para la 008). Terminología de la 7.ª edición. No se estructura por procesos ni áreas de la 6.ª. | Cumple |
| II. Aislamiento | `TaskPolicy` se apoya en `ProjectPolicy::view` y `work`. Toda consulta filtra por `project_id`; la vinculación de rutas rechaza un recurso de otro proyecto (404). Tests de SA en lectura, gerente asignado y gerente ajeno en cada ruta. | Cumple |
| III. Trazabilidad | Auditoría de cada creación, cambio, movimiento, eliminación, presentación y decisión con el valor anterior y el nuevo. La 007 no toca las líneas base; si el trabajo real las desborda, se tramita con la 008. | Cumple |
| IV. Test-first | `tasks.md` pondrá los tests antes de cada implementación. Casos de borde: avance 99 % y 100 %, vuelta a "Por hacer", baja de un miembro, registro solo de costo, fecha futura, rechazo con reapertura de tareas, entregable sin tareas, declaración "sin incidentes" que deja de valer, suma exacta de horas y centavos. Cobertura de al menos 80 % en servicios y Policy. | Cumple |
| V. Calidad continua | Pipeline sin cambios. El diseño evita los hallazgos de SonarCloud de los PR #16 y #21 (ids duplicados en bucles, `tabindex`, `autofocus`, `role="status"`) y repite el diálogo único por query para no pasar de 2 s con 200 tareas. | Cumple |
| VI. Usabilidad y accesibilidad | El tablero es una lista de columnas con texto; cada tarjeta tiene "Mover a" con teclado, así que el arrastre es solo un añadido. Estados y prioridades con texto e icono, errores junto al campo, confirmación antes de eliminar y estados vacíos con la acción siguiente. | Cumple |
| VII. MVC simple | Controllers delgados, Form Requests, Policy y Services. `TaskRules`, `KanbanBoard` y `DeliveryItems` son clases de cálculo sin estado, no capas ni repositorios. Sin dependencias nuevas. | Cumple |
| VIII. Specs pequeñas | Una spec con dos PR, cada uno con valor propio y datos de demostración: PR 1 (tablero y horas y costos) y PR 2 (incidentes y aceptación). | Cumple |
| IX. ADR-002 | El responsable es un miembro del equipo (D2); la decisión del cliente la registra el gerente con un interesado, como las aprobaciones de paso (D1). | Cumple |
| X. Diseño | Sección "Ejecución" en la subnavegación de la carpeta del proyecto con `aria-current`. Columnas con el acento de fase y semáforo reservado para la salud. | Cumple |
| XI. Modelo de datos | [data-model.md](data-model.md) explica qué se embebe, qué se referencia y los índices, con su motivo. | Cumple |
| XII. Seguridad | Un Form Request en cada escritura. CSRF en todos los formularios. Sin archivos subidos. Validación de que toda referencia (`activity_id`, `backlog_item_id`, `task_id`, responsable, interesado) pertenece al mismo proyecto. | Cumple |
| XIII. Entorno reproducible | Migraciones y seeders con `artisan` dentro de `docker compose`. | Cumple |
| XIV. SDD | Ciclo completo, sin marcas abiertas. El contrato del motor de la 003 se actualiza en el PR que corresponde. Ninguna decisión transversal nueva exige un ADR (research R1). | Cumple |
| XV. Idioma | Interfaz y documentos en español; código en inglés; rutas en español porque las ve el usuario. | Cumple |

**Resultado:** sin violaciones.

## Arquitectura

```mermaid
flowchart LR
  U[Gerente o Superadmin] --> R[routes/web.php<br/>auth, active]
  R --> C[Controllers<br/>ExecutionController, TaskController<br/>WorkLogController<br/>IncidentController, DeliveryController]
  C --> FR[Form Requests]
  C --> P[TaskPolicy<br/>sobre ProjectPolicy 003]
  C --> S
  subgraph S[Services 007]
    TS[TaskService]
    WS[WorkLogService]
    IS[IncidentService]
    DS[DeliveryService]
    EP[ExecutionProgress]
    SY[ExecutionDeliverableSync]
  end
  subgraph H[Ayudantes puros]
    TR[TaskRules]
    KB[KanbanBoard]
    DI[DeliveryItems]
  end
  TS --> TR
  C --> KB
  DS --> DI
  EP --> DI
  TS --> T[(tasks)]
  WS --> W[(work_logs)]
  IS --> I[(incidents)]
  IS --> ID[(incident_declarations)]
  DS --> D[(delivery_items)]
  TS --> SY
  WS --> SY
  IS --> SY
  DS --> SY
  SY --> DV[DeliverableService 003<br/>completeByKey, reopenByKey]
  S -. lee .-> PL[(project_plans 006)]
  S -. lee .-> TM[TeamService 006<br/>StakeholderService 004]
  S --> A[AuditLogger 002]
```

**Flujo de un cambio** (por ejemplo, mover una tarea):

1. `PATCH /proyectos/{project}/ejecucion/tareas/{task}/estado` pasa por `MoveTaskRequest`, que valida `status` y, si es de "En curso" o "En revisión", `progress`.
2. `TaskPolicy::manage` autoriza (gerente asignado, proyecto Activo y fase de Ejecución o de Seguimiento y control).
3. `TaskService::move()` carga la tarea, comprueba que su entregable no esté aceptado y aplica `TaskRules::transition()`, que ajusta el avance y las fechas reales.
4. Guarda con una actualización de un solo documento (`tasks`) y escribe la auditoría con `AuditLogger::record()`.
5. `ExecutionDeliverableSync::sync()` completa o reabre `task_board`, `actuals_log`, `issue_log` y `client_acceptance` según el estado de sus artefactos.
6. Redirige al tablero con un mensaje.

**Flujo del rechazo de un entregable** (PR 2): `DeliveryService::decide()` valida que el entregable esté presentado, registra el rechazo en su historial y devuelve cada tarea "Hecha" a "En curso" con avance 99 %, una operación por tarea. Si el proceso se interrumpe a medias, repetir la acción termina el trabajo, porque ya no hay tareas "Hechas" que cambiar y el historial no se duplica (research R5).

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/007-fase-ejecucion/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── rutas.md
│   └── ejecucion-y-motor.md
├── checklists/requirements.md
└── tasks.md          # lo genera speckit-tasks
```

### Código fuente (`src/`)

| Elemento | PR | Contenido |
|---|---|---|
| `app/Enums/{TaskStatus,IncidentPriority,IncidentStatus,DeliveryStatus}.php` | 1 y 2 | Estados y prioridades con su etiqueta en español. |
| `app/Models/{Task,WorkLog}.php` | 1 | Con `BelongsToProject` (006). |
| `app/Models/{Incident,IncidentDeclaration,DeliveryItem}.php` | 2 | Ídem. |
| `config/execution.php` | 1 | Topes por proyecto y rango de horas. |
| `database/migrations/…_create_spec007_task_indexes.php` | 1 | Índices de `tasks` y `work_logs`. |
| `database/migrations/…_reopen_spec007_manual_deliverables.php` | 1 | Reabre `task_board` y `actuals_log` completados a mano en proyectos en Ejecución. |
| `database/migrations/…_create_spec007_incident_indexes.php` | 2 | Índices de `incidents`, `incident_declarations` y `delivery_items`. |
| `database/migrations/…_reopen_spec007_incident_deliverables.php` | 2 | Ídem para `issue_log` y `client_acceptance`. |
| `app/Services/TaskService.php`, `WorkLogService.php` | 1 | Altas, cambios, movimientos y eliminaciones con auditoría. |
| `app/Services/IncidentService.php`, `DeliveryService.php` | 2 | Incidentes y declaración; presentación y decisión. |
| `app/Services/ExecutionProgress.php` | 1 | Lectura para la 008: avance y costo real por tarea, por actividad y total. |
| `app/Services/ExecutionDeliverableSync.php` | 1 y 2 | Deriva los cuatro entregables de sus artefactos (dos por PR). |
| `app/Services/Execution/{TaskRules,KanbanBoard,DeliveryItems}.php` | 1 y 2 | Ayudantes puros. |
| `app/Policies/TaskPolicy.php` | 1 | `manage`. |
| `app/Http/Requests/{StoreTask,MoveTask,StoreWorkLog}Request.php` | 1 | Validación. |
| `app/Http/Requests/{StoreIncident,ChangeIncidentStatus,DecideDelivery}Request.php` | 2 | Validación. |
| `app/Http/Controllers/{Execution,Task,WorkLog}Controller.php` | 1 | Delgados; usan `HandlesPlanningActions`. |
| `app/Http/Controllers/{Incident,Delivery}Controller.php` | 2 | Ídem. |
| `resources/views/projects/execution/{show,board,work-logs}.blade.php` y parciales | 1 | Resumen, tablero y registros. |
| `resources/views/projects/execution/{incidents,deliveries}.blade.php` y parciales | 2 | Incidentes y entregas. |
| `resources/js/kanban.js` | 1 | Mejora progresiva de arrastre, sin dependencias. |
| `database/seeders/ExecutionDemoSeeder.php` | 1 y 2 | Tareas, registros, incidentes y entregas de demostración. |
| `database/factories/{Task,WorkLog,Incident,DeliveryItem}Factory.php` | 1 y 2 | Para los tests. |
| `tests/Unit/…`, `tests/Feature/Execution/…`, `tests/Feature/Policies/TaskPolicyTest.php`, `tests/Feature/Seeders/ExecutionDemoSeederTest.php` | 1 y 2 | Primero los tests. |

### Cambios en archivos compartidos o de otras specs

| Archivo | PR | Cambio |
|---|---|---|
| `src/config/deliverables.php` (spec 003) | 1 y 2 | Cuatro claves en `managed_keys` (dos por PR), con su artefacto, ruta y texto del enlace. |
| `src/routes/web.php` | 1 y 2 | Rutas de ejecución y sus `Route::bind` (`task`, `log`, `incident`, `delivery`). |
| `src/resources/views/components/project-nav.blade.php` (spec 004) | 1 | Sección "Ejecución". |
| `src/resources/views/components/icon.blade.php` | 1 | Algún icono nuevo si hace falta. |
| `src/database/seeders/DemoProjectSeeder.php` (spec 003) y `DatabaseSeeder.php` | 1 y 2 | Siembra ejecución con los servicios nuevos y deja de completar a mano las claves gestionadas. |
| `specs/003-portafolio-fases/contracts/motor-fases.md` | 1 y 2 | Anota las claves gestionadas por la 007. |
| `AGENTS.md` §1 y `README.md` | 2 | Solo la línea de estado actual, en el PR 2. |

## Plan de entrega

1. **PR 1 (P1, historias 1 y 2):** tablero Kanban, registro de horas y costos, `ExecutionProgress`, sincronización de `task_board` y `actuals_log`, migraciones, datos de demostración y la sección "Ejecución" de la carpeta del proyecto. Hasta el PR 2, `issue_log` y `client_acceptance` se siguen completando a mano.
2. **PR 2 (P2, historias 3 y 4):** incidentes con la declaración "sin incidentes", presentación y decisión del cliente, sincronización de `issue_log` y `client_acceptance`, sus migraciones y semillas, y la línea de estado de `AGENTS.md` y `README.md`.

Si el PR 1 supera unos 70 archivos, se divide en tablero por un lado y horas y costos por otro.

## Riesgos

| Riesgo | Mitigación |
|---|---|
| El tablero con muchas tarjetas se vuelve lento (en la 006 el Gantt llegó a 2 s por un diálogo por fila) | Un solo diálogo de edición por query (`?tarea=`), sin `x-icon` por tarjeta y un test de volumen con 200 tareas. |
| El rechazo de un entregable deja tareas a medias por un fallo | Una operación por tarea, idempotente: repetir la acción termina el trabajo sin duplicar el historial. |
| El arrastre añade hallazgos de accesibilidad o de Sonar | Es opcional y secundario: toda acción existe con "Mover a" y teclado. Si trae problemas, se retira sin afectar la funcionalidad. |
| Una tarea sin vínculo no alimenta el valor ganado y confunde a la 008 | El tablero lo avisa en la tarjeta y `ExecutionProgress` separa las tareas sin vínculo en su propio total. |
| Los hallazgos de SonarCloud de PR anteriores se repiten | Ids únicos con el índice del bucle, sin `tabindex`, `autofocus` ni `role="status"`; se revisa antes de subir. |
| Bases locales con proyectos de demostración ya sembrados y completados a mano | `ExecutionDemoSeeder` los completa sin duplicar y las migraciones reabren lo completado a mano en proyectos que siguen en Ejecución. |
| La 008 (rafapalacios5) necesita el avance y el costo real | El contrato [ejecucion-y-motor.md](contracts/ejecucion-y-motor.md) fija el servicio de lectura y sus ids estables. Se le avisa en el PR. |

## Desviaciones del PR 1

| Qué | Previsto | Hecho | Motivo |
|---|---|---|---|
| Arrastre de tarjetas (T027, `resources/js/kanban.js`) | Mejora progresiva opcional | No implementado en el PR 1 | Es opcional y secundario: toda acción existe con «Mover a» y teclado. Se evita el riesgo de hallazgos de accesibilidad y de Sonar; puede añadirse después sin tocar el resto. |
| Alta de un registro de trabajo | Ruta `worklogs.store` por tarea | Igual, y la página de registros abre el diálogo de alta con `?nuevo={id de la tarea}` | El contrato fija el alta por tarea; el parámetro solo abre el diálogo único, como `?registro=` abre el de corrección. |
| Error de horas y monto | Error junto a cada campo | Si faltan ambos, el error "Indica horas o un monto mayor que cero" sale junto a las horas | Evita duplicar el mensaje en dos campos. |
| Excepciones de Ejecución | Familia propia | Extienden `PlanningException` | Reutilizan `HandlesPlanningActions::attempt()` sin tocar la 006. |

## Desviaciones del PR 2

| Qué | Previsto | Hecho | Motivo |
|---|---|---|---|
| Fecha de cada `DeliveryEvent.on` | Fecha | Texto `Y-m-d` | Es más robusto dentro de un subdocumento embebido que una fecha de MongoDB y basta para mostrarla y compararla. |
| Id del evento de decisión | "Lo fija el servicio" | `sha256(elemento, tipo, posición en el historial, contenido)` truncado a 32 caracteres | Una repetición idéntica produce el mismo id; un segundo rechazo igual, tras presentar de nuevo, produce otro. |
| Alta de una tarea en un entregable aceptado | No especificado | Se rechaza con `DeliveryAccepted` y el texto "no se pueden añadir tareas" | Añadir trabajo a un entregable ya aceptado lo dejaría incoherente. |
| Cambios que devuelven un entregable presentado | Estado, reapertura, alta y eliminación | Estado, cambio de vínculo, alta y eliminación; renombrar o cambiar el avance sin cambiar de columna no lo devuelve | Solo lo que cambia el trabajo entregado debe repetir la presentación. |
| `ExecutionDeliverableSync` | Recibe `DeliverableService` | Recibe además `PlanningService` para derivar los entregables | Evita una dependencia circular con `DeliveryService`, que a su vez llama a la sincronización. |
| Resolución al reabrir un incidente | "Conserva el valor anterior en la auditoría" | Se borra `resolved_on`, se conserva el texto de `resolution` y la auditoría guarda ambos valores anteriores | El texto sirve de base al volver a resolver, que lo exige de nuevo. |

## Complexity Tracking

Sin violaciones de la constitución que justificar.
