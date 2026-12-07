# Plan de implementación: Portafolio de proyectos y motor de fases

**Rama**: `003-portafolio-fases` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/003-portafolio-fases/spec.md` (con 5 clarificaciones del 2026-12-06).

## Resumen

El Superadmin registra proyectos, les asigna un gerente y consulta el portafolio con filtros. Cada proyecto recorre las 5 fases de PMBOK 7 con entregables obligatorios copiados de una plantilla configurable, y solo avanza cuando están completos (con evidencia) y hay una aprobación registrada. El proyecto se modela como un **documento agregado** en MongoDB (entregables e historial embebidos) para que verificar, avanzar y registrar sean una sola escritura atómica con control optimista de versión ([ADR-004](../../docs/decisions/ADR-004-proyecto-documento-agregado.md)). La lógica vive en Services (`PhaseEngine`, `DeliverableService`, `ProjectService`, `PortfolioQuery`), la autorización en Policies y las vistas en Blade con la metáfora de carpetas. Detalle de decisiones en [research.md](research.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.4; Node.js 22 LTS (solo para compilar activos).

**Dependencias principales**: Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4 con Vite. Nuevas de frontend: `@fontsource-variable/inter` y `@fontsource/jetbrains-mono` (research R10). Desarrollo: Pest, Larastan, Pint.

**Almacenamiento**: MongoDB 8.0 (servidor único). Colecciones nuevas: `projects`, `deliverable_templates`, `project_statuses` ([data-model.md](data-model.md)). Archivos de evidencia en el disco privado de Laravel.

**Pruebas**: Pest. Unit para enums y `PhaseEngine`; Feature para Policies, controladores, Form Requests, seeders y concurrencia, contra la base `pmbok_test`.

**Plataforma**: contenedores Linux (Docker Compose) en local y en GitHub Actions.

**Tipo de proyecto**: aplicación web monolítica (MVC, renderizado en servidor con Blade).

**Objetivos de rendimiento**: portafolio con cualquier combinación de filtros en menos de 2 s con los datos de demostración (SC-005); carpeta del proyecto en una sola lectura del documento.

**Restricciones**: sin transacciones multi-documento (R1); adjuntos de hasta 10 MB en tipos permitidos y sin ruta pública (R6); colores solo de los tokens de la guía (R5); WCAG 2.2 AA.

**Escala/alcance**: decenas de proyectos, unos 20 a 40 entregables por proyecto; 3 colecciones, 4 Services, 3 Policies, unas 22 rutas, unas 8 vistas.

**Dependencia de otra spec**: usuarios, roles, autenticación, auditoría y la base de aislamiento (`ProjectScoped`, `ProjectScopePolicy`) vienen de la spec 002, integrada en `main` (PR #10) y verificada contra [contracts/contrato-002.md](contracts/contrato-002.md).

## Constitution Check

*Puerta: debe pasar antes de la fase 0 y se revisa después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | Las 5 fases en orden fijo (enum `Phase`), entregables con dominios de desempeño (`PerformanceDomain`), sin avance con obligatorios pendientes y con aprobación registrada (invariantes del [data-model.md](data-model.md)). | Cumple |
| II. Aislamiento | `Project` implementa `ProjectScoped` de la 002 y `ProjectPolicy` delega en `ProjectScopePolicy` ver y gestionar, con matriz explícita ([rutas.md](contracts/rutas.md)); el portafolio filtra por `manager_id` en la consulta, no en la vista; tests de acceso permitido y denegado, incluido gerente sobre proyecto ajeno. | Cumple |
| III. Trazabilidad | Historial de fases embebido de solo anexado; cada acción escribe en la bitácora de la 002 con valor anterior y nuevo. Riesgo de entrada faltante documentado (R8, ADR-004). Las líneas base son de la 008. | Cumple |
| IV. Test-first | `tasks.md` pondrá los tests antes de cada implementación; casos numéricos de la regla de avance en las 5 fases; cobertura ≥ 80 % en Services y Policies. | Cumple |
| V. Calidad continua | Pipeline de la 001 sin cambios. | Cumple |
| VI. Usabilidad y accesibilidad | Estados de fase y de proyecto con texto e icono; `<dialog>` nativo con foco gestionado; errores junto al campo; banner "Te faltan N de M"; estado vacío del portafolio. | Cumple |
| VII. MVC simple | Controllers delgados, Form Requests, Policies y Services. Sin repositorios ni buses. Única dependencia nueva: fuentes (justificada abajo y en ADR-004). | Cumple con justificación |
| VIII. Specs pequeñas | Dos PR posibles: (1) motor, proyectos y plantilla (historias 1, 2, 3 y 5); (2) portafolio con filtros, estados y datos de demostración (historia 4). Datos semilla incluidos. | Cumple |
| IX. ADR-002 | Dos roles; la aprobación es evidencia registrada por el gerente con nombre y rol, preparada para enlazar con un interesado en la 004 (D1). | Cumple |
| X. Diseño | Carpeta = proyecto, pestañas = fases, archivos = entregables; tokens de fase de la guía; semáforo no se usa (es de la 005); colores de estado de una lista cerrada de tokens. | Cumple |
| XI. Modelo de datos | [data-model.md](data-model.md) explica embebido, referenciado e índices con su motivo. | Cumple |
| XII. Seguridad | Form Request en cada escritura; adjuntos validados por tipo y tamaño, en disco privado y descargados con Policy; CSRF. | Cumple |
| XIII. Entorno reproducible | Todo con `docker compose`; migraciones y seeders con `artisan`. | Cumple |
| XIV. SDD | Ciclo completo; sin marcas abiertas; ADR-004 para la decisión de arquitectura. | Cumple |
| XV. Idioma | Interfaz y documentación en español; código en inglés; rutas en español por ser visibles al usuario. | Cumple |

**Resultado:** sin violaciones. Revisión posterior al diseño: sin cambios; la dependencia de fuentes queda en la tabla de complejidad.

## Arquitectura

```mermaid
flowchart LR
  U[Usuario autenticado<br/>spec 002] --> R[routes/web.php<br/>middleware auth]
  R --> C[Controllers delgados]
  C --> FR[Form Requests]
  C --> P[Policies<br/>ProjectPolicy, DeliverableTemplatePolicy,<br/>ProjectStatusSettingPolicy]
  C --> S[Services]
  subgraph S[Services]
    PE[PhaseEngine]
    DS[DeliverableService]
    PS[ProjectService]
    PQ[PortfolioQuery]
  end
  S --> M[(projects<br/>deliverable_templates<br/>project_statuses)]
  S --> A[AuditLogger<br/>spec 002]
  DS --> F[[Disco privado<br/>evidencias]]
  C --> V[Vistas Blade<br/>carpeta, pestañas, portafolio]
```

**Flujo del avance de fase:** `POST /proyectos/{project}/aprobaciones` → `RecordApprovalRequest` (valida datos y adjunto) → `ProjectPolicy::work` → `PhaseEngine::recordApproval()` → una actualización condicional sobre `projects` (versión, fase, estado y ningún obligatorio pendiente) con `$set`, `$inc` y `$push` → si modifica 0 documentos, relee y decide entre `MandatoryDeliverablesPending`, `ProjectNotActive` o `StaleProject` → `AuditLogger::record()` → redirección a la nueva pestaña de fase.

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/003-portafolio-fases/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── contrato-002.md   # lo que la 003 necesita de la 002
│   ├── motor-fases.md    # lo que las specs 004 a 009 pueden usar
│   └── rutas.md          # rutas web y matriz de la ProjectPolicy
├── checklists/requirements.md
└── tasks.md              # lo crea speckit-tasks
```

### Código fuente (`src/`)

```text
src/
├── app/
│   ├── Enums/
│   │   ├── Phase.php
│   │   ├── ProjectStatus.php
│   │   ├── PerformanceDomain.php
│   │   └── TransitionType.php
│   ├── Models/
│   │   ├── Project.php
│   │   ├── DeliverableTemplate.php
│   │   └── ProjectStatusSetting.php      # colección project_statuses
│   ├── Data/                              # objetos de valor simples (readonly)
│   │   ├── ApprovalData.php
│   │   ├── DeliverableData.php
│   │   └── Evidence.php
│   ├── Exceptions/Phases/                 # excepciones de dominio del motor
│   ├── Services/
│   │   ├── PhaseEngine.php
│   │   ├── DeliverableService.php
│   │   ├── ProjectService.php
│   │   └── PortfolioQuery.php
│   ├── Policies/
│   │   ├── ProjectPolicy.php
│   │   ├── DeliverableTemplatePolicy.php
│   │   └── ProjectStatusSettingPolicy.php
│   └── Http/
│       ├── Controllers/
│       │   ├── ProjectController.php
│       │   ├── ProjectPhaseController.php
│       │   ├── ProjectStatusController.php
│       │   ├── DeliverableController.php
│       │   ├── PhaseApprovalController.php
│       │   ├── PhaseRetreatController.php
│       │   ├── EvidenceDownloadController.php
│       │   ├── DeliverableTemplateController.php
│       │   └── ProjectStatusSettingController.php
│       └── Requests/                      # un Form Request por acción de escritura
├── database/
│   ├── migrations/                        # índices de las 3 colecciones
│   ├── factories/ProjectFactory.php, DeliverableTemplateFactory.php
│   └── seeders/DeliverableTemplateSeeder.php, ProjectStatusSeeder.php, DemoProjectSeeder.php
├── resources/
│   ├── css/app.css                        # tokens de fase y de estado, fuentes
│   └── views/
│       ├── components/phase-stepper.blade.php, phase-tabs.blade.php,
│       │   deliverable-table.blade.php, filter-chips.blade.php, status-badge.blade.php
│       ├── projects/index.blade.php, create.blade.php, edit.blade.php, phase.blade.php
│       └── settings/templates/index.blade.php, form.blade.php; settings/statuses/index.blade.php
├── routes/web.php
└── tests/
    ├── Unit/PhaseTest.php, PhaseEngineTest.php
    └── Feature/
        ├── Policies/ProjectPolicyTest.php, DeliverableTemplatePolicyTest.php
        ├── Projects/CreateProjectTest.php, IsolationTest.php, PortfolioTest.php, ProjectStatusTest.php
        ├── Phases/ApprovalTest.php, RetreatTest.php, ConcurrentAdvanceTest.php
        ├── Deliverables/CompleteDeliverableTest.php, OptionalDeliverableTest.php, EvidenceDownloadTest.php
        ├── Settings/TemplateTest.php, StatusCatalogTest.php
        └── Seeders/DemoProjectSeederTest.php
```

**Decisión de estructura:** monolito Laravel en `src/` ([ADR-003](../../docs/decisions/ADR-003-codigo-en-src.md)), con la organización estándar por tipo (Models, Services, Policies, Requests). `app/Enums`, `app/Data` y `app/Exceptions/Phases` son carpetas de apoyo, no capas: no añaden indirección entre controlador y servicio.

## Cambios en archivos compartidos

- `src/routes/web.php`: grupo nuevo de rutas dentro de `['auth', 'active']` (sin tocar las de la 002).
- `src/database/seeders/DatabaseSeeder.php`: llamar a los seeders de la 003 después de los de la 002.
- Layout autenticado de la 002: entradas de menú "Portafolio" y "Configuración".
- `src/resources/css/app.css`: tokens de fase y de estado, y fuentes.
- `src/package.json`: dos paquetes de fuentes.
- `src/config/database.php`: `rename_embedded_id_field => false` en la conexión `mongodb` (ver "Desviaciones durante la implementación").
- `src/resources/js/app.js`: reabrir al cargar el diálogo cuyo formulario volvió con errores.
- `src/tests/Pest.php` y `src/tests/Concerns/CleansMongoCollections.php`: ayudas de tests de la 003.
- `docs/decisions/ADR-004-proyecto-documento-agregado.md`: nuevo.
- `AGENTS.md` §1: actualizar el "Estado actual" al integrar (en el PR de implementación).

## Desviaciones durante la implementación

- **Identificadores embebidos:** `laravel-mongodb` renombra por defecto `id` a `_id` dentro de los subdocumentos al guardar con Eloquent, y las actualizaciones atómicas (`$elemMatch`, operador posicional) buscan `id`. Se desactiva con la opción oficial `rename_embedded_id_field => false` de la conexión.
- **Nombres de campos de formulario en inglés** (contracts/rutas.md), iguales a los del modelo de datos.
- **`manager_id` y los ids embebidos se guardan como cadenas** (ObjectId en texto); `_id` del proyecto sigue siendo ObjectId.
- **Guardado de evidencias** en `App\Data\Evidence::storeFile` (sin servicio aparte).
- **Enum `StatusColor`** para la lista cerrada de colores del catálogo de estados.
- **Policy del catálogo:** `ProjectStatusSettingPolicy` (en lugar de `ProjectStatusCatalogPolicy`) para que Laravel la descubra por el nombre del modelo `ProjectStatusSetting`; su controlador es `ProjectStatusSettingController`.
- **Un solo PR:** el núcleo y la parte P2 se entregan juntos.

## Plan de entrega

1. **PR 1 (núcleo, P1 + historia 5):** enums, modelos, plantilla y su seeder, `ProjectService` (alta, edición, reasignación), `PhaseEngine`, `DeliverableService`, Policies, carpeta del proyecto con indicador y pestañas, configuración de la plantilla.
2. **PR 2 (P2):** `PortfolioQuery` con filtros y contadores, catálogo de estados y cambios de estado, aviso de proyectos con gerente desactivado, `DemoProjectSeeder`.

Si el PR 1 resulta pequeño, ambos van en uno solo.

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Cambios futuros en la superficie de la 002 | Contrato verificado contra el código integrado (sección inicial de [contrato-002.md](contracts/contrato-002.md)); cualquier cambio de la 002 se avisa en su PR. |
| Una entrada de auditoría se pierde si MongoDB cae entre escrituras | Historial embebido como fuente de verdad (R8, ADR-004). |
| Las specs 004 a 009 escriben directamente en los campos del motor | [motor-fases.md](contracts/motor-fases.md) lo prohíbe; `analyze` de cada spec lo verifica. |
| Actualizaciones con operadores (`$push` condicionado) poco documentadas en `laravel-mongodb` | Usar el query builder con operadores explícitos (`update(['$set' => …, '$push' => …, '$inc' => …])`) y cubrirlo con `ConcurrentAdvanceTest`. |

## Complexity Tracking

| Desviación | Por qué hace falta | Alternativa más simple descartada |
|---|---|---|
| Dependencias npm `@fontsource-variable/inter` y `@fontsource/jetbrains-mono` | La guía de diseño pide Inter y una monoespaciada, y que se fijen en la primera spec con vistas. Servirlas desde la app evita llamadas a terceros (privacidad) y funciona sin conexión en el entorno efímero. | Fuentes del sistema: no cumplen la guía. Google Fonts por CDN: dependencia externa en tiempo de ejecución. |
