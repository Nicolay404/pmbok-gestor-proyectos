# Plan de implementación: Fase de Planificación y líneas base

**Rama**: `006-fase-planificacion` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/006-fase-planificacion/spec.md`, con 8 clarificaciones del 2026-12-07 (3 de la especificación y 5 de `clarify`).

## Resumen

El gerente elige el enfoque de desarrollo, descompone el alcance en una EDT o un backlog, construye el cronograma con actividades, dependencias e hitos (con un Gantt de consulta y una tabla equivalente) y estima el presupuesto por partidas ligadas a actividades. Al registrar la aprobación favorable del paso a Ejecución, el sistema congela las líneas base de alcance, cronograma y costo. Además define el equipo y la matriz RACI, los riesgos con su severidad, el plan de comunicaciones y los criterios de calidad.

El alcance, el cronograma y el presupuesto viven juntos en un documento `project_plans` por proyecto, para validar sus referencias cruzadas y bloquearlos de una vez con escrituras atómicas por versión, sin transacciones (research R1 y R2). La congelación sigue un protocolo de tres pasos (bloquear, aprobar con el motor, finalizar) con reconciliación ([ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md)) y guarda versiones de solo anexado en `plan_baselines`, que la spec 008 ampliará. Los ocho entregables obligatorios ya no se completan a mano: `PlanningDeliverableSync` los deriva de sus artefactos, igual que la spec 004 hizo con los de Inicio. La entrega es en dos PR: el primero (P1) cubre las historias 1 a 5 y el segundo (P2), las historias 6 a 8 y el catálogo de categorías de riesgo. Las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje y versión**: PHP 8.4. Node.js 22 LTS solo para compilar activos.

**Dependencias principales**: las de las specs 003 a 005 (Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4 con Vite, `chart.js` solo para el CMI). **Sin dependencias nuevas**: el Gantt se dibuja con HTML, CSS y un SVG calculado en el servidor (research R8).

**Almacenamiento**: MongoDB 8.0 en servidor único.
- Colecciones nuevas: `project_plans`, `plan_baselines`, `team_members`, `raci_assignments`, `risks`, `risk_categories`, `communications` y `quality_criteria` ([data-model.md](data-model.md)).
- Sin archivos adjuntos en esta spec.

**Pruebas**: Pest.
- **Unit:** `ScopeTree` (códigos, movimientos y ciclos), `ScheduleRules` (dependencias, ciclos e hitos), `BudgetSummary` (totales y diferencia), `GanttBuilder` (posiciones y ejes), severidad y nivel de riesgo, completitud de la RACI y `PlanningDeliverableSync`.
- **Feature:** Policies, controladores, Form Requests, servicios contra la base `pmbok_test`, el protocolo de congelación (incluidos el fallo del motor y la reconciliación), las migraciones y los seeders.

**Plataforma**: contenedores Linux con Docker Compose, en local y en GitHub Actions.

**Tipo de proyecto**: aplicación web monolítica (MVC con Blade).

**Objetivos de rendimiento**: cada página del plan hace una lectura indexada por proyecto. Con 200 actividades, el Gantt y su tabla se generan en menos de 2 s (SC-004), comprobado con un test de volumen.

**Restricciones**:
- Sin transacciones multidocumento (ADR-004 y ADR-006): cada escritura del plan es atómica por versión y la congelación sigue el protocolo de tres pasos.
- No se escribe en los campos del motor salvo a través de sus servicios.
- Topes duros en `config/planning.php` (300 elementos de alcance, 500 actividades, 1000 partidas) para acotar el documento.
- Los registros de la parte P2 son de última escritura, con auditoría (research R15).
- Interfaz en español y WCAG 2.2 AA; el Gantt no se edita arrastrando.

**Escala y alcance**: 8 colecciones, unos 11 servicios y 4 ayudantes puros nuevos, 2 Policies nuevas, unas 45 rutas nuevas, unas 12 vistas principales y sus parciales. Cambios acotados en 8 archivos de las specs 003 y 004 y de la plantilla.

**Dependencias de otras specs**:
- La 004 está integrada en `main` (PR #15, #16 y #17) y la 005, en el PR #18.
- Se usan `PhaseEngine`, `DeliverableService`, `PhaseApprovalService`, `StakeholderService`, `ProjectCharter`, `ProjectPolicy`, `AuditLogger` y la vista de la carpeta del proyecto, y `CharterData::budgetToCents()` para los importes.

## Constitution Check

*Puerta: debe pasar antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | Cubre los dominios de Planificación (alcance, cronograma, presupuesto), Equipo (equipo y RACI), Incertidumbre (riesgos) y Enfoque de desarrollo y ciclo de vida (elección del enfoque), con adaptación (tailoring) según el enfoque. Terminología de la 7.ª edición (declaración de alcance, EDT, backlog, línea base, respuesta a riesgos). No se estructura por procesos ni áreas de la 6.ª. | Cumple |
| II. Aislamiento | `ProjectPlanPolicy` y `RiskCategoryPolicy` se apoyan en `ProjectPolicy::view` y `work`. Toda consulta filtra por `project_id`; la vinculación de rutas rechaza un recurso de otro proyecto (404). Hay tests de SA en lectura, de gerente asignado y de gerente ajeno en cada ruta. | Cumple |
| III. Trazabilidad | Auditoría de cada creación, edición, movimiento y eliminación de elementos, de la congelación y de los registros del equipo, riesgos, comunicaciones y calidad, con el valor anterior y el nuevo. Las líneas base son de solo anexado y solo cambian por una solicitud de cambio (spec 008); el plan congelado rechaza toda edición directa de forma atómica ([ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md)). | Cumple |
| IV. Test-first | `tasks.md` pondrá los tests antes de cada implementación. Casos de borde: ciclos de dependencia, fin anterior a inicio, hito, mover bajo un descendiente, fila RACI sin A o con dos A, productos de severidad de 1 a 25, fallo del motor durante la congelación, bloqueo vencido y reconciliación, versión desactualizada y plan congelado con retroceso. Cobertura de al menos 80 % en los servicios y Policies nuevos. | Cumple |
| V. Calidad continua | Pipeline de la 001 sin cambios. El diseño evita los hallazgos que tumbaron el PR #16 (ids duplicados en bucles Blade, `tabindex` en contenedores no interactivos y `autofocus`). | Cumple |
| VI. Usabilidad y accesibilidad | El Gantt es una lista de filas con texto, con las conexiones en un SVG decorativo y la tabla equivalente. Los estados, avisos y niveles de riesgo llevan texto e icono. Reordenar y mover se hace con botones, sin arrastrar. Errores junto al campo, confirmación antes de eliminar, estados vacíos con la acción siguiente y diálogos nativos como en la 003. | Cumple |
| VII. MVC simple | Controllers delgados, Form Requests, Policies y Services. Los ayudantes puros (`ScopeTree`, `ScheduleRules`, `BudgetSummary`, `GanttBuilder`) son clases de cálculo sin estado, no capas ni repositorios. Sin dependencias nuevas. | Cumple |
| VIII. Specs pequeñas | Una spec con dos PR (P1 y P2), cada uno con valor propio y datos de demostración. Si el PR 1 supera los 70 archivos, se divide en alcance y cronograma por un lado, y presupuesto y líneas base por otro. | Cumple |
| IX. ADR-002 | Los miembros del equipo son datos del proyecto, con alta y baja para la rotación (D2). La aprobación del paso sigue siendo evidencia que registra el gerente con un interesado (D1). | Cumple |
| X. Diseño | Pestaña de Planificación con su pastel. Subnavegación de la carpeta del proyecto con `aria-current`. Barras del Gantt con el acento de fase, no con el semáforo (reservado para la salud). | Cumple |
| XI. Modelo de datos | [data-model.md](data-model.md) explica qué se embebe, qué se referencia y los índices, con su motivo. | Cumple |
| XII. Seguridad | Un Form Request en cada escritura. CSRF en todos los formularios. Sin archivos subidos. Validación de que toda referencia (`scope_item_id`, `activity_id`, `stakeholder_ids`, `owner`) pertenece al mismo proyecto. | Cumple |
| XIII. Entorno reproducible | Migraciones y seeders con `artisan` dentro de `docker compose`. | Cumple |
| XIV. SDD | Ciclo completo, sin marcas abiertas. El contrato del motor de la 003 y el de la 004 se actualizan en el PR que corresponde. Una decisión transversal nueva queda en el ADR-006. | Cumple |
| XV. Idioma | Interfaz y documentos en español; código en inglés; rutas en español porque las ve el usuario. | Cumple |

**Resultado:** sin violaciones. En la revisión posterior al diseño no hubo cambios.

## Arquitectura

```mermaid
flowchart LR
  U[Gerente o Superadmin] --> R[routes/web.php<br/>auth, active]
  R --> C[Controllers<br/>PlanningController, ScopeController<br/>ScheduleController, BudgetController<br/>BaselineController<br/>PhaseApprovalController 003]
  C --> FR[Form Requests]
  C --> P[Policies<br/>ProjectPlanPolicy<br/>sobre ProjectPolicy 003]
  C --> S
  subgraph S[Services 006]
    PS[PlanningService]
    SS[ScopeService]
    SC[ScheduleService]
    BS[BudgetService]
    BL[BaselineService]
    SY[PlanningDeliverableSync]
  end
  subgraph H[Ayudantes puros]
    ST[ScopeTree]
    SR[ScheduleRules]
    BU[BudgetSummary]
    GB[GanttBuilder]
  end
  SS --> ST
  SC --> SR
  BS --> BU
  C --> GB
  SS --> PS
  SC --> PS
  BS --> PS
  PS --> PL[(project_plans)]
  BL --> PB[(plan_baselines)]
  BL --> PL
  SS --> SY
  SC --> SY
  BS --> SY
  PS --> SY
  SY --> DS[DeliverableService 003<br/>completeByKey, reopenByKey]
  PA[PhaseApprovalService 004] --> BL
  BL --> PE[PhaseEngine 003]
  DS --> PR[(projects)]
  PE --> PR
  S --> A[AuditLogger 002]
```

La parte P2 (equipo, RACI, riesgos, comunicaciones y calidad) añade `TeamService`, `RaciService`, `RiskService`, `CommunicationService`, `QualityService` y `RiskCategoryService`, cada uno con su colección, y también llama a `PlanningDeliverableSync` después de escribir.

**Flujo de un cambio del plan** (por ejemplo, crear una actividad):

1. `POST /proyectos/{project}/planificacion/cronograma/actividades` pasa por `StoreActivityRequest`, que valida los campos y la `version`.
2. `ProjectPlanPolicy::editBaselines` autoriza (gerente asignado, proyecto Activo y en Planificación).
3. `ScheduleService::addActivity()` carga el plan y copia la lista `activities`.
4. `ScheduleRules` valida: fechas, hito, predecesoras que existen, sin ciclos y fechas compatibles con las predecesoras.
5. Escribe la lista completa con `$set` y `$inc: {version: 1}`, filtrando por `_id`, `version` y `status = open`.
6. Si no modifica ningún documento, relee el plan y lanza `StalePlan` (la versión cambió) o `PlanFrozen` (el plan ya no está abierto).
7. Escribe en la auditoría con `AuditLogger::record()`.
8. `PlanningDeliverableSync::sync()` completa o reabre `schedule`.
9. Redirige al cronograma con un mensaje.

**Flujo de la congelación:**

1. `POST /proyectos/{project}/aprobaciones` pasa por `RecordApprovalRequest` y `PhaseApprovalService::record()`, que valida al interesado como en la spec 004.
2. Si la fase actual es Planificación y la decisión es favorable, `PhaseApprovalService` llama a `BaselineService::freezeWith()` con el cierre que ejecuta `PhaseEngine::recordApproval()`.
3. `BaselineService` reconcilia primero cualquier bloqueo viejo y pasa el plan de `open` a `freezing` con una actualización condicional por `version`.
4. Ejecuta el cierre. Si el motor lanza una excepción (entregables pendientes, versión del proyecto desactualizada, proyecto no activo), devuelve el plan a `open` y relanza la excepción.
5. Con la aprobación hecha, inserta las líneas base versión 1 (`scope`, `schedule`, `cost`) en `plan_baselines`, con el id del paso como origen. El índice único las hace idempotentes.
6. Pasa el plan a `frozen` con `baseline_version: 1`, `frozen_at` y `frozen_by_transition_id`.
7. Escribe `baseline.frozen` en la auditoría y redirige a Ejecución.

Si el proceso muere entre los pasos 3 y 6, `BaselineService::reconcile()` termina la congelación (si el motor ya aprobó) o libera el plan (si el bloqueo venció sin aprobación). Entretanto el plan está bloqueado, nunca editable.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/006-fase-planificacion/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── rutas.md                      # rutas web y matriz de permisos
│   └── planificacion-y-motor.md      # lo que ofrece la 006 y lo que cambia del motor
├── checklists/requirements.md
└── tasks.md                          # lo crea speckit-tasks
docs/decisions/ADR-006-congelacion-de-lineas-base.md
```

### Código fuente (`src/`)

```text
src/
├── app/
│   ├── Enums/
│   │   ├── DevelopmentApproach.php          # predictive, agile, hybrid
│   │   ├── ScopeItemKind.php                # wbs, backlog
│   │   ├── BudgetCategory.php               # 5 categorías fijas con etiqueta
│   │   ├── PlanStatus.php                   # open, freezing, frozen
│   │   ├── BaselineKind.php                 # scope, schedule, cost
│   │   ├── RaciRole.php                     # R, A, C, I                       (PR 2)
│   │   ├── RiskResponseStrategy.php         # avoid, mitigate, transfer, ...   (PR 2)
│   │   ├── RiskLevel.php                    # low, medium, high; fromSeverity   (PR 2)
│   │   ├── CommunicationFrequency.php       #                                   (PR 2)
│   │   ├── CommunicationMedium.php          #                                   (PR 2)
│   │   └── OwnerType.php                    # team_member, stakeholder          (PR 2)
│   ├── Models/
│   │   ├── ProjectPlan.php                  # implementa ProjectScoped
│   │   ├── PlanBaseline.php                 # implementa ProjectScoped
│   │   ├── TeamMember.php, RaciAssignment.php, Risk.php, RiskCategory.php,
│   │   │   Communication.php, QualityCriterion.php   # PR 2
│   ├── Services/
│   │   ├── PlanningService.php              # plan, enfoque, declaración, lectura y escritura atómica
│   │   ├── ScopeService.php                 # EDT y backlog
│   │   ├── ScheduleService.php              # actividades, hitos y dependencias
│   │   ├── BudgetService.php                # partidas
│   │   ├── BaselineService.php              # congelación, reconciliación, versiones
│   │   ├── PlanningDeliverableSync.php
│   │   ├── Planning/
│   │   │   ├── ScopeTree.php                # códigos, árbol, movimientos (puro)
│   │   │   ├── ScheduleRules.php            # validaciones de fechas y dependencias (puro)
│   │   │   ├── BudgetSummary.php            # totales y diferencia (puro)
│   │   │   └── GanttBuilder.php             # posiciones y ejes (puro)
│   │   └── TeamService.php, RaciService.php, RiskService.php, RiskCategoryService.php,
│   │       CommunicationService.php, QualityService.php   # PR 2
│   ├── Exceptions/Planning/                 # PlanningException (base), PlanFrozen, PlanFreezing,
│   │                                        # StalePlan, PlanLimitReached, ScopeItemInUse,
│   │                                        # InvalidScopeMove, ScopeKindNotAllowed, ActivityInUse, InvalidSchedule,
│   │                                        # MemberInUse, MemberHasLeft              (PR 2)
│   ├── Policies/
│   │   ├── ProjectPlanPolicy.php            # editBaselines, manageRegisters
│   │   └── RiskCategoryPolicy.php           # PR 2
│   └── Http/
│       ├── Controllers/
│       │   ├── PlanningController.php       # resumen y enfoque
│       │   ├── ScopeController.php
│       │   ├── ScheduleController.php
│       │   ├── BudgetController.php
│       │   ├── BaselineController.php
│       │   └── TeamController.php, RaciController.php, RiskController.php,
│       │       CommunicationController.php, QualityController.php,
│       │       RiskCategoryController.php   # PR 2
│       └── Requests/
│           ├── SetApproachRequest.php, SaveScopeStatementRequest.php,
│           │   StoreScopeItemRequest.php, MoveScopeItemRequest.php,
│           │   StoreActivityRequest.php, StoreBudgetLineRequest.php
│           └── StoreTeamMemberRequest.php, LeaveTeamRequest.php, UpdateRaciRequest.php,
│               StoreRiskRequest.php, StoreCommunicationRequest.php,
│               StoreQualityCriterionRequest.php, StoreRiskCategoryRequest.php   # PR 2
├── config/
│   ├── planning.php                         # topes, profundidad de la EDT, vigencia del bloqueo
│   └── deliverables.php                     # (cambia) 4 claves en el PR 1 y 4 en el PR 2
├── database/
│   ├── migrations/2026_12_09_000001_create_spec006_mongodb_indexes.php
│   ├── migrations/2026_12_09_000002_reopen_spec006_planning_deliverables.php
│   ├── migrations/2026_12_09_000003_create_spec006_register_indexes.php          # PR 2
│   ├── migrations/2026_12_09_000004_reopen_spec006_register_deliverables.php     # PR 2
│   ├── factories/ProjectPlanFactory.php, PlanBaselineFactory.php; y las del PR 2
│   └── seeders/PlanningDemoSeeder.php, RiskCategorySeeder.php                    # el segundo, PR 2
├── resources/views/
│   ├── components/planning-nav.blade.php    # Resumen, Alcance, Cronograma, Presupuesto, Líneas base...
│   ├── components/gantt-chart.blade.php
│   ├── projects/planning/
│   │   ├── show.blade.php                   # resumen
│   │   ├── scope/index.blade.php + parciales
│   │   ├── schedule/index.blade.php + parciales (gantt, tabla, diálogos)
│   │   ├── budget/index.blade.php + parciales
│   │   ├── baselines/index.blade.php
│   │   └── team/, raci/, risks/, communications/, quality/   # PR 2
│   └── settings/risk-categories/index.blade.php             # PR 2
├── routes/web.php                           # (cambia) rutas de la 006
└── tests/
    ├── Unit/        # ScopeTree, ScheduleRules, BudgetSummary, GanttBuilder, RiskLevel, ...
    └── Feature/Planning/                    # y Feature/Policies, Feature/Seeders
```

### Cambios en archivos compartidos o de otras specs

Se mantienen mínimos y se avisan en el PR (regla 9 de Git):

| Archivo | PR | Cambio |
|---|---|---|
| `src/routes/web.php` | 1 y 2 | Rutas de la 006 y los enlaces de ruta de los recursos hijo, con 404 para otro proyecto. |
| `src/config/deliverables.php` (spec 004) | 1 y 2 | Cuatro claves nuevas en cada PR. |
| `src/app/Services/PhaseApprovalService.php` (spec 004) | 1 | En Planificación y con decisión favorable, delega en `BaselineService::freezeWith()`. Misma firma. |
| `src/database/seeders/DemoProjectSeeder.php` (spec 003) y `DatabaseSeeder.php` | 1 y 2 | Construye la planificación con los servicios y llama a los seeders nuevos. |
| `src/resources/views/components/project-nav.blade.php` (spec 004) | 1 | Nueva sección "Planificación". |
| `src/resources/views/layouts/app.blade.php` | 2 | Enlace "Categorías de riesgo" en Configuración (solo SA). |
| `src/resources/views/components/icon.blade.php` | 1 | Algún icono nuevo si hace falta (por ejemplo, flecha arriba y abajo). |
| `specs/003-portafolio-fases/contracts/motor-fases.md` y `specs/004-fase-inicio/contracts/interesados-y-motor.md` | 1 | Anotan `managed_keys` de la 006 y el nuevo comportamiento de `PhaseApprovalService`. |
| `AGENTS.md` §1 y `README.md` | 2 | Solo la línea de estado actual (como hicieron la 003 y la 004), en el PR 2. |

## Desviaciones durante la implementación

Se anotan aquí los cambios respecto de este plan, con su motivo. **PR 1:**

- **`BaselineService::freezeWith(Project, User, Closure)`** recibe además el usuario que registra la aprobación (el plan decía `freezeWith(Project, Closure)`): se guarda como `frozen_by` de cada línea base y como actor de la auditoría `baseline.frozen`. El contrato de la 006 se ajustó.
- **Edición y eliminación con un solo diálogo.** Con 200 actividades, un diálogo por fila hacía que el Gantt tardara unos 2 s. Ahora "Editar o eliminar" abre la misma página con `?actividad={id}` (o `?partida={id}` en el presupuesto) y un único diálogo, que incluye la eliminación con su confirmación; el Gantt y la tabla se generan en 0,15 a 0,32 s. Para eso `x-dialog` (componente de la spec 003) recibió la propiedad `open`.
- **Las filas del Gantt y de la tabla no llevan iconos** `x-icon` en sus acciones (cientos de componentes Blade por página); el hito se marca con el rombo "◆" y el texto "Hito".
- **`Activity.order` es derivado:** cada escritura del cronograma renumera las actividades por fecha de inicio. No hay orden manual (data-model.md ya decía que por defecto sigue la fecha).
- **Excepciones añadidas** a las del plan: `PlanItemNotFound` (los controladores la traducen en 404), `InvalidBudgetLine` y `ScopeKindNotAllowed` (decisión del análisis I5).
- **Validación de referencias en los Form Requests.** `StoreActivityRequest` y `StoreBudgetLineRequest` comprueban que el elemento de alcance o la actividad existan en el plan, para que el error aparezca junto al campo; los servicios repiten la comprobación como defensa.
- **Orden de las comprobaciones de `commit()`:** un plan no abierto y una versión desactualizada tienen prioridad sobre los topes. Además, `planForWrite()` rechaza un plan bloqueándose o congelado antes de aplicar las reglas propias de cada servicio, para que el mensaje sea siempre el de la congelación.
- **`PlanningService::scopeTree()`** se implementó tal como lo prometía el contrato de la 006 para las specs 007 y 008.
- **Datos de demostración con modelos, no con servicios:** `PlanningDemoSeeder::planFor()` crea el plan completo o parcial con el modelo y lo usan tanto `DemoProjectSeeder` (bases nuevas) como `PlanningDemoSeeder::run()` (bases ya sembradas). Por eso los cambios del plan de demostración no generan entradas de auditoría. En las bases ya sembradas, las líneas base se finalizan con `BaselineService::reconcile()` a partir de la aprobación que ya figura en el historial del proyecto.
- **Trait `HandlesPlanningActions`** (`app/Http/Controllers/Concerns/`) para ejecutar la acción, traducir las excepciones de dominio y volver con el texto del formulario, compartido por los controladores de la planificación.
- **Cambio en un test de la spec 003:** `CompleteDeliverableTest` completaba a mano un entregable con la clave `schedule`, que ahora gestiona la planificación. Su fixture usa la clave `manual_schedule`, que ninguna spec gestionará.

**PR 2:**

- **Registros P2 de última escritura.** Equipo, RACI, riesgos, comunicaciones y criterios no usan control de versión: cada escritura queda en la bitácora con el valor anterior y el nuevo (FR-023). Solo el plan de P1 usa `version`.
- **`RaciMatrix`, `OwnerResolver` y `ScopeTree::labels()`** son clases de apoyo no previstas: las filas del RACI, la resolución del responsable (miembro o interesado) y las etiquetas del alcance se comparten entre servicios y vistas. `ScheduleController` se refactorizó para usar `ScopeTree::labels()`.
- **Excepciones añadidas:** `MemberInUse`, `MemberHasLeft`, `DuplicateRiskCategory` e `InvalidOwner`.
- **Eliminar un elemento de alcance** también borra sus asignaciones RACI y desvincula los criterios de calidad (`ScopeService::deleteItem`).
- **Edición con un solo diálogo** (`?miembro=`, `?riesgo=`, `?comunicacion=`, `?criterio=`), igual que en el PR 1.
- **Datos de demostración:** `PlanningDemoSeeder::registersFor()` crea los registros completos o parciales, y `run()` los añade a bases con plan pero sin equipo. La migración `2026_12_09_000004` reabre las cuatro claves completadas a mano.

## Plan de entrega

Dos PR de implementación, después de este PR de especificación:

1. **PR 1 (P1, historias 1 a 5):** enfoque, alcance, cronograma con Gantt, presupuesto, congelación de líneas base, `PlanningDeliverableSync` para las cuatro claves, migraciones, datos de demostración con planificación completa y parcial, y la sección "Planificación" de la carpeta del proyecto.
2. **PR 2 (P2, historias 6 a 8):** equipo y RACI, riesgos con su catálogo, comunicaciones, calidad, las cuatro claves restantes, sus migraciones y semillas, y la actualización del estado en `AGENTS.md` y `README.md`.

Después del PR 1, `main` es coherente: los proyectos pueden pasar de Planificación a Ejecución completando a mano las cuatro claves que todavía no tienen artefacto (research R5). Si el PR 1 supera unos 70 archivos o se complica la revisión, se divide en (a) enfoque, alcance y cronograma, y (b) presupuesto y líneas base.

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Fallo entre bloquear el plan, aprobar con el motor y finalizar las líneas base | El orden bloquear, aprobar y finalizar solo puede dejar el plan bloqueado de más. `reconcile()` lo corrige y hay tests con fallo del motor y con bloqueo vencido (ADR-006). |
| El documento del plan crece más de lo esperado | Topes duros en `config/planning.php` con un mensaje claro y un test de volumen. Si no alcanzan, se divide el plan con un ADR. |
| Las reglas de dependencias y ciclos tienen casos de borde difíciles | Se aíslan en `ScheduleRules`, una clase pura con tests unitarios de ciclos, hitos, mismo día y predecesoras múltiples. |
| El Gantt sin librería no es suficientemente claro o accesible | Es una lista de filas con texto y una tabla equivalente. Se revisa con teclado y lector de pantalla en la guía de validación. |
| Los hallazgos de SonarCloud del PR #16 se repiten (ids duplicados en bucles, `tabindex`, `autofocus`, `role="status"`) | Ids únicos con el índice del bucle, `section` sin `tabindex`, sin `autofocus` y `output` o `aria-live` en lugar de `role="status"` cuando proceda. Se revisa antes de subir. |
| El PR 1 deja cuatro claves aún manuales y confunde a quien lo prueba | Los textos de ayuda de la página de planificación indican qué entregables se completan desde sus artefactos y cuáles, por ahora, a mano. |
| La spec 008 (rafapalacios5) versionará las líneas base y la 007 enlazará tareas con las actividades | El contrato [planificacion-y-motor.md](contracts/planificacion-y-motor.md) fija ids estables, servicios de lectura y la firma de `applyApprovedChange()` que la 008 implementará. Se avisa a rafapalacios5 en el PR, porque el [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md) condiciona cómo escribe la 008. |
| Bases locales del equipo con proyectos de demostración ya sembrados | `PlanningDemoSeeder` los completa sin borrarlos (R13) y las migraciones reabren lo completado a mano. |

## Complexity Tracking

| Aspecto | Por qué hace falta | Alternativa más simple descartada |
|---|---|---|
| 8 colecciones nuevas | Alcance, cronograma y presupuesto comparten un documento por sus reglas cruzadas; las líneas base son un historial de solo anexado; los cinco registros del PR 2 son documentos vivos que se editan con el plan congelado. | Todo en una colección: bloquearía los registros al congelar o haría crecer el plan sin necesidad. |
| Protocolo de tres pasos para congelar y un reconciliador | Es la única forma conservadora de congelar en el mismo acto que la aprobación sin transacciones ([ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md)). | Congelar después de aprobar (ventana de edición) o transacciones (cambio de infraestructura). |
