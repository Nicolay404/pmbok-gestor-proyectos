# Investigación (fase 0): Portafolio de proyectos y motor de fases

**Spec**: [spec.md](spec.md) | **Plan**: [plan.md](plan.md) | **Fecha**: 2026-12-06

El contexto técnico no dejó marcas abiertas: el stack está fijado por la constitución y ADR-002 D6. Esta investigación resuelve cómo aplicar ese stack a los requisitos de la spec.

## R1. Atomicidad del paso de fase sin transacciones

- **Decisión:** los entregables del proyecto y el historial de pasos de fase se **embeben** en el documento del proyecto. Un avance, rechazo o retroceso es **una sola actualización condicional** sobre ese documento (filtro por `_id`, `version`, `current_phase`, `status` y, en el avance, "ningún obligatorio pendiente en la fase actual"), con `$set`, `$inc` y `$push` en la misma operación.
- **Por qué:** MongoDB solo es atómico a nivel de documento salvo que se usen transacciones, y estas exigen un *replica set*. El `compose.yaml` de la spec 001 levanta MongoDB 8.0 como servidor único. Con todo en un documento, "verificar entregables + cambiar fase + registrar el paso" no puede quedar a medias (FR-012, FR-013, FR-015) y no hace falta tocar la infraestructura.
- **Alternativas descartadas:**
  - Colecciones separadas con transacciones multi-documento: obliga a convertir MongoDB en *replica set* de un nodo en local, en CI y en el entorno efímero de la 011. Es más infraestructura para un volumen de decenas de proyectos.
  - Colecciones separadas sin transacción: un fallo entre escrituras deja un proyecto en otra fase sin su registro, lo que viola FR-015.

## R2. Concurrencia (dos avances casi a la vez)

- **Decisión:** control optimista con un entero `version` en el proyecto. Los formularios que cambian la fase, el estado o los datos del proyecto (aprobación, retroceso, edición, cambio de estado) envían la `version` que vio el usuario; la actualización condicional solo aplica si coincide e incrementa `version`. Si no aplica (0 documentos modificados), el servicio relee el proyecto y responde con un error de conflicto: "El proyecto cambió mientras lo veías. Revisa su fase actual y vuelve a intentarlo."
- **Entregables:** completar, reabrir, añadir y quitar no envían `version`; su actualización se condiciona a que el proyecto siga `active` y a que el entregable esté en la fase permitida, para no rechazar trabajo en paralelo sobre entregables distintos.
- **Por qué:** cubre el caso límite de la spec ("solo una debe tener efecto") y también el de reasignación concurrente, sin bloqueos.
- **Alternativa descartada:** bloqueos pesimistas con un campo `locked_until`. Añade estados colgados si el proceso cae.

## R3. Plantilla y copia al crear (FR-007, FR-008)

- **Decisión:** colección `deliverable_templates` (un documento por entregable tipo). Al crear un proyecto se copian los entregables **activos** de la plantilla a `projects.deliverables`, con su `key` y el `template_id` de origen. Los cambios posteriores en la plantilla no tocan los proyectos (clarificación 2).
- **Por qué:** la copia congela lo que se exigió a cada proyecto (trazabilidad) y permite el tailoring por proyecto (FR-008a) sin afectar a otros.
- **Clave estable:** cada entregable de plantilla tiene un `key` en inglés (`project_charter`, `stakeholder_register`, `sponsor_approval`, …). Las specs 004 a 009 usan ese `key` para completar automáticamente su entregable cuando su artefacto esté listo (ver [contracts/motor-fases.md](contracts/motor-fases.md)).

## R4. Plantilla inicial (FR-009)

- **Decisión:** un seeder `DeliverableTemplateSeeder` idempotente (inserta solo si la colección está vacía) con los entregables mínimos del enunciado §3, todos obligatorios:

| Fase | `key` | Nombre | Dominios PMBOK 7 |
|---|---|---|---|
| Inicio | `project_charter` | Acta de constitución | Enfoque de desarrollo y ciclo de vida |
| Inicio | `stakeholder_register` | Registro de interesados | Interesados |
| Inicio | `sponsor_approval` | Aprobación del sponsor | Interesados |
| Planificación | `development_approach` | Enfoque de desarrollo | Enfoque de desarrollo y ciclo de vida |
| Planificación | `scope_wbs` | Alcance y EDT o backlog | Planificación |
| Planificación | `schedule` | Cronograma con hitos | Planificación |
| Planificación | `cost_baseline` | Presupuesto y línea base de costos | Planificación |
| Planificación | `raci_matrix` | Matriz RACI | Equipo |
| Planificación | `risk_register` | Registro de riesgos | Incertidumbre |
| Planificación | `communications_plan` | Plan de comunicaciones | Interesados |
| Planificación | `quality_criteria` | Criterios de calidad y de aceptación | Entrega |
| Ejecución | `task_board` | Tareas con responsable y avance | Trabajo del proyecto |
| Ejecución | `actuals_log` | Registro de horas y costos reales | Medición |
| Ejecución | `issue_log` | Registro de incidentes | Trabajo del proyecto |
| Ejecución | `client_acceptance` | Entregables con aceptación del cliente | Entrega |
| Seguimiento y control | `earned_value_report` | Informe de valor ganado | Medición |
| Seguimiento y control | `change_log` | Registro de solicitudes de cambio | Planificación |
| Seguimiento y control | `risk_followup` | Seguimiento de riesgos y lecciones | Incertidumbre |
| Cierre | `formal_acceptance` | Aceptación formal de los entregables | Entrega |
| Cierre | `final_report` | Informe final | Medición |
| Cierre | `lessons_learned` | Lecciones aprendidas | Equipo |

- **Por qué:** cumple FR-009 y da a las specs 004 a 009 una clave fija que reconocer. El Superadmin puede editarla después (historia 5).

## R5. Catálogo de estados (FR-019, FR-019a)

- **Decisión:** el comportamiento vive en un enum PHP `ProjectStatus` (`active`, `paused`, `closed`, `cancelled`). La presentación editable (nombre visible, descripción, color) vive en la colección `project_statuses`, con un documento por `key`, sembrado al instalar. El color no es libre: el Superadmin elige un **par de tokens** de la tabla "Estados de proyecto" de la guía de diseño (`primary`, `primary-strong`, `neutral`, `dark`, `outline`), con contraste AA verificado. Esos pares usan el morado y los neutros de la base: no se reutilizan los pasteles de fase (identifican la fase) ni los colores del semáforo (reservados para la salud).
- **Por qué:** FR-019a pide contraste suficiente y el principio X prohíbe colores fuera de los tokens. Una lista cerrada lo garantiza sin calcular contrastes en tiempo de ejecución.
- **Transiciones de estado:** `active ⇄ paused`, `active → cancelled`, `paused → cancelled`, y `active → closed` solo por la aprobación de Cierre (FR-014). "Reactivar" se aplica solo a En pausa; Cancelado y Cerrado son finales (confirmado y registrado en las clarificaciones de la spec).

## R6. Evidencias y adjuntos (FR-010, FR-011)

- **Decisión:** disco `local` privado de Laravel (`storage/app/private/evidence/{project_id}/…`), nunca `public`. La descarga pasa por una ruta con Policy `view` del proyecto. Validación con Form Request: tipos `pdf, png, jpg, jpeg, docx, xlsx`, tamaño máximo 5 MB (la regla S5693 de SonarCloud marca como vulnerabilidad cualquier límite por encima de 8.000.000 bytes; 8 MB de Laravel son 8.388.608 bytes y también la activaba). Un enlace es una URL `http` o `https` de hasta 2048 caracteres.
- **Por qué:** cumple el principio XII (adjuntos validados por tipo y tamaño y sin ruta pública) sin dependencias nuevas.
- **Alternativas descartadas:** GridFS (más complejidad para archivos pequeños) y almacenamiento en la nube (costo, fuera de alcance).

## R7. Portafolio con filtros y contadores (FR-018, SC-005)

- **Decisión:** un servicio `PortfolioQuery` ejecuta una agregación con `$match` (visibilidad: todos para el Superadmin, `manager_id` para el gerente) y `$facet`: una rama con la lista filtrada y ordenada por `updated_at` descendente, y una rama por filtro que cuenta las opciones aplicando los **otros** filtros (así cada chip muestra cuántos proyectos tendría al elegirlo). Los nombres de los gerentes se resuelven con una consulta aparte a `users` por los `manager_id` de la página.
- **Por qué:** una sola ida a la base para lista y contadores; con decenas de proyectos está muy por debajo de los 2 s de SC-005. Sin paginación avanzada (supuesto de la spec); se pagina simple de 25 en 25.

## R8. Auditoría sin transacción

- **Decisión:** cada servicio llama al servicio de auditoría de la spec 002 **después** de que la escritura principal tuvo éxito, con el valor anterior y el nuevo. Si la auditoría falla, se registra el error en el log de la aplicación y la acción no se revierte.
- **Por qué:** sin transacciones no se puede garantizar ambas escrituras a la vez. El historial de fases ya queda dentro del proyecto (R1), así que la evidencia central de FR-015 nunca se pierde; la bitácora es la vista transversal.
- **Riesgo aceptado:** una entrada de auditoría podría faltar si MongoDB cae justo entre las dos escrituras. Se documenta en el ADR-004.

## R9. Autorización y dependencia de la spec 002

- **Decisión:** `ProjectPolicy`, `DeliverableTemplatePolicy` y `ProjectStatusSettingPolicy` usan solo la superficie de usuario descrita en [contracts/contrato-002.md](contracts/contrato-002.md) (`isSuperadmin()`, `isManager()`, `active`, `_id`). Las comprobaciones de estado del proyecto (Cerrado, En pausa, Cancelado) también están en la Policy, para que ninguna acción de escritura dependa de lo que muestra la vista.
- **Por qué:** principio II. Además, reducir la dependencia a una superficie pequeña y escrita limita el retrabajo si la 002 se diseña distinto.

## R10. Interfaz

- **Decisión:** vistas Blade con componentes propios (`x-phase-stepper`, `x-phase-tabs`, `x-deliverable-table`, `x-filter-chips`, `x-status-badge`). Los formularios de acción usan `<dialog>` nativo con un formulario normal dentro (funcionan sin JavaScript como página aparte). Sin librería de gráficos en esta spec.
- **Por qué:** sigue la guía de diseño (carpeta = proyecto, pestañas = fases, archivos = entregables) y WCAG 2.2 AA con HTML nativo. La skill `modern-web-guidance` se consulta durante `implement` para diálogos, tablas y formularios.
- **Tipografía:** la guía deja la elección para la primera spec con vistas. Se fija **Inter** (interfaz) y **JetBrains Mono** (fechas y cifras), servidas desde el propio proyecto con `@fontsource` vía npm, sin llamadas a terceros. Es una dependencia de frontend y se justifica en la tabla de complejidad del plan.
