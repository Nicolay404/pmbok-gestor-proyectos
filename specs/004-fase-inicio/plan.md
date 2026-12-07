# Plan de implementación: Fase de Inicio

**Rama**: `004-fase-inicio` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/004-fase-inicio/spec.md`, con 7 clarificaciones del 2026-12-06.

## Resumen

El gerente registra a los interesados del proyecto (poder e interés de 1 a 5, estrategia de involucramiento) y los ve en una tabla y en una matriz de poder e interés de cuatro cuadrantes. También redacta el acta de constitución y registra la decisión del sponsor. El acta y los interesados viven en colecciones propias (`project_charters` y `stakeholders`), fuera del documento del proyecto, como pide el [contrato del motor](../003-portafolio-fases/contracts/motor-fases.md). Los tres entregables obligatorios de Inicio ya no se completan a mano: un servicio idempotente, `InitiationDeliverableSync`, los deriva del estado del acta y del registro mediante `completeByKey()` y `reopenByKey()`. Desde esta spec, cada aprobación de paso de fase se liga a un interesado activo y guarda una copia de su nombre y rol. Las decisiones están en [research.md](research.md).

## Contexto técnico

**Lenguaje y versión**: PHP 8.4. Node.js 22 LTS solo para compilar activos.

**Dependencias principales**: las de la spec 003 (Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4 con Vite). **Sin dependencias nuevas**: la matriz se hace con HTML y CSS (research R8).

**Almacenamiento**: MongoDB 8.0 en servidor único.
- Colecciones nuevas: `stakeholders` y `project_charters` ([data-model.md](data-model.md)).
- Adjuntos en el disco privado, con los mismos tipos y límites que la 003 (R12).

**Pruebas**: Pest.
- **Unit:** cálculo del cuadrante, `InitiationDeliverableSync` y conversión de importes.
- **Feature:** Policies, controladores, Form Requests, servicios contra la base `pmbok_test`, la migración de FR-016a y los seeders.

**Plataforma**: contenedores Linux con Docker Compose, en local y en GitHub Actions.

**Tipo de proyecto**: aplicación web monolítica (MVC con Blade).

**Objetivos de rendimiento**: el registro, la matriz y el acta cargan con una consulta indexada por proyecto cada uno. Con 30 interesados, la página responde en menos de 1 s en local.

**Restricciones**:
- Sin transacciones multidocumento (ADR-004): cada escritura del acta es atómica y la sincronización de entregables es idempotente (R2, R3).
- No se escribe en los campos del motor salvo a través de sus servicios.
- Interfaz en español y WCAG 2.2 AA.

**Escala y alcance**: 2 colecciones, 4 servicios nuevos, 2 Policies nuevas, 11 rutas nuevas, 3 vistas nuevas y unos 6 parciales. Cambios acotados en 6 archivos de la spec 003.

**Dependencias de otras specs**:
- La 003 está integrada en `main` (PR #13 y #14).
- Se usan `PhaseEngine`, `DeliverableService`, `ProjectPolicy`, `Evidence`, `AuditLogger` (spec 002) y la vista de la carpeta del proyecto.

## Constitution Check

*Puerta: debe pasar antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | Acta e interesados son los artefactos de Inicio (dominios Interesados y Enfoque de desarrollo y ciclo de vida). No se avanza sin el acta aprobada y sin interesados, porque los tres entregables obligatorios dependen de esos artefactos y el motor sigue bloqueando el avance. Terminología de la 7.ª edición (matriz de poder e interés, estrategia de involucramiento). | Cumple |
| II. Aislamiento | `StakeholderPolicy` y `ProjectCharterPolicy` se apoyan en `ProjectPolicy::view` y `work`. Toda consulta filtra por `project_id` y la vinculación de rutas rechaza un interesado de otro proyecto (404). Hay tests de SA en lectura, de gerente asignado y de gerente ajeno en cada ruta. | Cumple |
| III. Trazabilidad | Auditoría de cada alta, edición, desactivación, reactivación y eliminación, de cada guardado, decisión y reapertura del acta, y de cada cambio de entregable. El historial del acta es de solo anexado. La migración de FR-016a también deja entradas. | Cumple |
| IV. Test-first | `tasks.md` pondrá los tests antes de cada implementación. Casos de borde: poder y interés en 3 y 4 (umbral), acta incompleta, versión desactualizada, último interesado activo y sponsor inactivo. Cobertura de al menos 80 % en los servicios y Policies nuevos. | Cumple |
| V. Calidad continua | Pipeline de la 001 sin cambios. | Cumple |
| VI. Usabilidad y accesibilidad | La matriz se arma con encabezados y listas, sin depender de la posición ni del color. Los estados llevan texto e icono. Los errores aparecen junto al campo, con la lista de campos que faltan para aprobar. Hay confirmación antes de reabrir el acta y antes de eliminar o desactivar, estados vacíos con la acción siguiente y diálogos nativos como en la 003. | Cumple |
| VII. MVC simple | Controllers delgados, Form Requests, Policies y Services. Sin repositorios ni buses. `InitiationDeliverableSync` es un servicio, no una capa. Sin dependencias nuevas. | Cumple |
| VIII. Specs pequeñas | Un solo PR de implementación (antes, un PR solo con la especificación). Datos de demostración incluidos. Si el PR crece, se divide en interesados y paso ligado (historias 1, 3 y 4) y acta (historia 2). | Cumple |
| IX. ADR-002 | El sponsor y quien aprueba son interesados, no usuarios (D1). La aprobación es evidencia registrada por el gerente con adjunto opcional. | Cumple |
| X. Diseño | Pestaña de Inicio con su pastel. Navegación de la carpeta del proyecto: Fases, Interesados y Acta. Tokens de la guía; los cuadrantes usan el fondo neutro y el acento de fase, no el semáforo. | Cumple |
| XI. Modelo de datos | [data-model.md](data-model.md) explica qué se embebe, qué se referencia y los índices, con su motivo. | Cumple |
| XII. Seguridad | Un Form Request en cada escritura. Adjuntos validados por tipo y tamaño, guardados en el disco privado y descargados con Policy. CSRF en todos los formularios. | Cumple |
| XIII. Entorno reproducible | Migraciones y seeders con `artisan` dentro de `docker compose`. | Cumple |
| XIV. SDD | Ciclo completo, sin marcas abiertas. El contrato del motor de la 003 se actualiza en el mismo PR. | Cumple |
| XV. Idioma | Interfaz y documentos en español; código en inglés; rutas en español porque las ve el usuario. | Cumple |

**Resultado:** sin violaciones. En la revisión posterior al diseño no hubo cambios y la tabla de complejidad queda vacía.

## Arquitectura

```mermaid
flowchart LR
  U[Gerente o Superadmin] --> R[routes/web.php<br/>auth, active]
  R --> C[Controllers<br/>StakeholderController<br/>ProjectCharterController<br/>PhaseApprovalController 003]
  C --> FR[Form Requests]
  C --> P[Policies<br/>StakeholderPolicy, ProjectCharterPolicy<br/>sobre ProjectPolicy 003]
  C --> S
  subgraph S[Services 004]
    SS[StakeholderService]
    CS[ProjectCharterService]
    SY[InitiationDeliverableSync]
    PA[PhaseApprovalService]
  end
  SS --> SY
  CS --> SY
  SY --> DS[DeliverableService 003<br/>completeByKey, reopenByKey]
  PA --> PE[PhaseEngine 003]
  SS --> DB[(stakeholders)]
  CS --> DB2[(project_charters)]
  DS --> PR[(projects)]
  PE --> PR
  S --> A[AuditLogger 002]
```

**Flujo de la aprobación del acta:**

1. `POST /proyectos/{project}/acta/decision` pasa por `RecordCharterDecisionRequest`, que valida la decisión, la fecha, el comentario y el adjunto.
2. `ProjectCharterPolicy::decide` autoriza la acción.
3. `ProjectCharterService::recordDecision()` comprueba que el acta está completa y que el sponsor sigue activo; si no, lanza `CharterIncomplete` con la lista de campos que faltan.
4. Hace una sola actualización condicional sobre `project_charters`, filtrada por `version` y `status = draft`, con `$set status`, `$push history` y `$inc version`.
5. Marca al sponsor como usado con `StakeholderService::markUsed()`.
6. Escribe en la auditoría con `AuditLogger::record()`.
7. `InitiationDeliverableSync::sync()` completa `project_charter` y `sponsor_approval` con `completeByKey()`.
8. Redirige al acta con un mensaje.

Si la actualización del paso 4 no modifica ningún documento, el servicio relee el acta y decide entre `StaleCharter` (la versión cambió) y `CharterNotEditable` (el acta no está en borrador).

**Flujo del paso de fase:**

1. `POST /proyectos/{project}/aprobaciones` pasa por `RecordApprovalRequest`, que ahora exige un `stakeholder_id` activo del proyecto.
2. `PhaseApprovalService::record()` arma `ApprovalData` con la copia del nombre y el rol del interesado.
3. Llama a `PhaseEngine::recordApproval()`, que no cambia de lógica.
4. Marca al interesado como usado con `markUsed()`.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/004-fase-inicio/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── rutas.md                 # rutas web y matriz de permisos
│   └── interesados-y-motor.md   # lo que ofrece la 004 y lo que cambia del motor
├── checklists/requirements.md
└── tasks.md                     # lo crea speckit-tasks
```

### Código fuente (`src/`)

```text
src/
├── app/
│   ├── Enums/
│   │   ├── StakeholderStatus.php            # active, inactive
│   │   ├── StakeholderQuadrant.php          # 4 cuadrantes con etiqueta y sugerencia; from(power, interest)
│   │   ├── CharterStatus.php                # draft, approved
│   │   └── CharterEventType.php             # approved, rejected, reopened
│   ├── Models/
│   │   ├── Stakeholder.php                  # implementa ProjectScoped
│   │   └── ProjectCharter.php               # implementa ProjectScoped
│   ├── Data/CharterData.php                 # campos del borrador ya normalizados
│   ├── Exceptions/Initiation/               # StakeholderInUse, SponsorCannotBeDeactivated,
│   │                                        # StakeholderInactive, CharterIncomplete,
│   │                                        # CharterNotEditable, StaleCharter
│   ├── Exceptions/Phases/DeliverableManagedByArtifact.php
│   ├── Services/
│   │   ├── StakeholderService.php
│   │   ├── ProjectCharterService.php
│   │   ├── InitiationDeliverableSync.php
│   │   └── PhaseApprovalService.php
│   ├── Policies/
│   │   ├── StakeholderPolicy.php
│   │   └── ProjectCharterPolicy.php
│   └── Http/
│       ├── Controllers/
│       │   ├── StakeholderController.php
│       │   ├── ProjectCharterController.php
│       │   └── CharterAttachmentController.php
│       └── Requests/
│           ├── StoreStakeholderRequest.php  # también para editar
│           ├── DeactivateStakeholderRequest.php
│           ├── SaveCharterRequest.php
│           ├── RecordCharterDecisionRequest.php
│           └── ReopenCharterRequest.php
├── config/deliverables.php                  # managed_keys (research R4)
├── database/
│   ├── migrations/2026_12_08_000001_create_spec004_mongodb_indexes.php
│   ├── migrations/2026_12_08_000002_reopen_spec004_initiation_deliverables.php
│   ├── factories/StakeholderFactory.php, ProjectCharterFactory.php
│   └── seeders/InitiationDemoSeeder.php
├── resources/views/
│   ├── components/project-nav.blade.php     # Fases · Interesados · Acta
│   ├── components/stakeholder-matrix.blade.php
│   ├── projects/stakeholders/index.blade.php (+ parciales: form-dialog, deactivate-dialog)
│   └── projects/charter/show.blade.php (+ parciales: form, decision-dialog, reopen-dialog, history)
└── tests/
    ├── Unit/StakeholderQuadrantTest.php, InitiationDeliverableSyncTest.php, CharterBudgetTest.php
    └── Feature/
        ├── Initiation/StakeholderRegisterTest.php, StakeholderLifecycleTest.php,
        │   CharterDraftTest.php, CharterDecisionTest.php, CharterReopenTest.php,
        │   InitiationAdvanceTest.php, ManagedDeliverablesTest.php, ReopenManualMigrationTest.php
        ├── Policies/StakeholderPolicyTest.php, ProjectCharterPolicyTest.php
        ├── Phases/ApprovalWithStakeholderTest.php
        └── Seeders/InitiationDemoSeederTest.php
```

**Decisión de estructura:** se sigue la organización por tipo de la 003. `Exceptions/Initiation` agrupa las excepciones de dominio de esta fase, igual que `Exceptions/Phases`.

## Cambios en archivos compartidos (se avisan en el PR)

| Archivo (spec de origen) | Cambio | Motivo |
|---|---|---|
| `src/routes/web.php` | Grupo nuevo de 11 rutas dentro de `['auth', 'active']`. | Rutas de la 004. |
| `src/app/Data/ApprovalData.php` (003) | Parámetro opcional `stakeholderId` al final. | R5. Compatible con las llamadas existentes. |
| `src/app/Services/PhaseEngine.php` (003) | Añade `stakeholder_id` a `approver` cuando viene informado. | R5. |
| `src/app/Services/DeliverableService.php` (003) | `reopenByKey()` nuevo y bloqueo de las claves gestionadas en `complete()` y `reopen()`. | R3, R4. |
| `src/app/Http/Requests/RecordApprovalRequest.php` y `PhaseApprovalController.php` (003) | `stakeholder_id` en lugar de nombre y rol; delega en `PhaseApprovalService`. | FR-017. |
| Vistas de la 003: `projects/partials/approval-dialog`, `components/deliverable-table`, `projects/phase` | Selector de interesados; enlace al artefacto en las filas gestionadas; navegación `project-nav`; el historial muestra el interesado. | FR-016, FR-017. |
| `src/database/seeders/DemoProjectSeeder.php` y `DatabaseSeeder.php` (003) | Inicio se construye con interesados y acta; las aprobaciones usan un interesado; llamada a `InitiationDemoSeeder`. | R11, FR-021. |
| `specs/003-portafolio-fases/contracts/motor-fases.md` | Se actualiza con [interesados-y-motor.md](contracts/interesados-y-motor.md). | Constitución XIV. |
| Tests existentes de la 003 que envían `approver_name` y `approver_role` (`ApprovalTest`, `ConcurrentAdvanceTest`, `RetreatTest`) o completan a mano entregables de Inicio | Se ajustan a `stakeholder_id` y a la sincronización. | Cambio de contrato acordado. |
| `AGENTS.md` §1 y `README.md` | "Estado actual" al integrar. | DoD. |

## Plan de entrega

1. **PR de especificación** (recomendado por el flujo del equipo): `spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md` y `tasks.md`, para que el equipo revise pronto, en especial los cambios al motor de la 003 (revisor sugerido: Nicolay).
2. **PR de implementación:** todo el código y los tests de las 4 historias. Si supera unos 40 archivos cambiados o se complica la revisión, se divide en (a) interesados, matriz y paso ligado, y (b) acta y sincronización.

## Desviaciones durante la implementación

- **`StakeholderQuadrant::fromLevels()`** en lugar de `from(power, interest)`: `from()` ya existe en todo enum respaldado (`BackedEnum::from(string)`) y no se puede redefinir. Se añade `matrixOrder()` con el orden de lectura de la matriz (fila de poder alto arriba).
- **Trait `AppliesAtomicUpdates`** (`app/Models/Concerns/`) para `Stakeholder` y `ProjectCharter`, con el mismo código que `Project::applyAtomicUpdate()`. `Project` no se toca para no ampliar el cambio sobre la 003.
- **`InitiationDeliverableSync::sync(Project, User)`** con actor obligatorio (research R3 decía `?User`): `completeByKey()` exige un usuario y la sincronización siempre la dispara un gerente.
- **`reopenByKey()` devuelve `false`** también si el proyecto no está Activo, en lugar de lanzar `ProjectNotActive`: es una operación de sincronización y no debe interrumpir a quien la llama.
- **Evidencia de los entregables sincronizados** con `url('/proyectos/{id}/interesados')` y `url('/proyectos/{id}/acta')`, sin depender de que las rutas con nombre estén registradas.
- **T040 solo cambia `ApprovalTest`:** `ConcurrentAdvanceTest` llama al motor con `ApprovalData`, cuyo parámetro nuevo es opcional, y `RetreatTest` no usa persona que aprueba; ambos siguen válidos sin cambios. `ApprovalTest` pasa `approvalPayload()` a recibir el proyecto para elegir un interesado.
- **`managed_keys` es un mapa**, no una lista: cada clave trae el nombre del artefacto (para el mensaje "Este entregable se completa desde ..."), la ruta y el texto del enlace de la tabla. Así las specs 006 a 009 añaden su clave sin tocar la vista.
- **La migración de FR-016a no guarda el motivo "spec 004"** en la auditoría: usa `reopenByKey()`, que audita igual que una reapertura manual, con actor nulo (sistema).
- **`InitiationDemoSeeder` escribe con los modelos**, no con los servicios: los proyectos de demostración En pausa o Cerrados no admiten cambios por los servicios. Comparte con `DemoProjectSeeder` la lista de interesados y el contenido del acta.

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Fallo entre la escritura del acta y la de los entregables | La sincronización es idempotente y se repite en cada acción; el fallo es conservador, porque bloquea el avance y no lo permite (R3). |
| Los tests de la 003 rompen al cambiar `approver_name` por `stakeholder_id` | Se ajustan en el mismo PR. Las factories crean un interesado por proyecto para los tests del motor. |
| Conflictos con la spec 005 (rafapalacios5), que puede tocar la carpeta del proyecto y el menú a la vez | Cambios mínimos en `projects/phase.blade.php`. La navegación nueva va en un componente propio (`project-nav`). Se avisa en el PR. |
| Bases locales del equipo con proyectos de demostración ya sembrados | `InitiationDemoSeeder` completa los existentes sin borrarlos (R11). La migración de FR-016a reabre lo completado a mano. |
| Desactivar al sponsor en Inicio mientras otra petición aprueba el acta | Ventana mínima aceptada; la decisión exige un sponsor activo en su propia comprobación y el siguiente guardado lo detecta (data-model, invariantes). |

## Complexity Tracking

Sin desviaciones de la constitución que justificar.
