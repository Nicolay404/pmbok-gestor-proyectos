# Contrato de rutas web de la spec 006

Mismas convenciones que los contratos de rutas de las specs [003](../../003-portafolio-fases/contracts/rutas.md) y [004](../../004-fase-inicio/contracts/rutas.md):

- Todas las rutas están en `routes/web.php`, dentro del middleware `['auth', 'active']`, y devuelven HTML (Blade).
- Las escrituras usan formularios con CSRF y responden con redirección y mensaje flash. Los errores de validación vuelven al formulario con el error junto a cada campo.
- Los campos de los formularios usan los nombres en inglés del [modelo de datos](../data-model.md).
- Los formularios dentro de un diálogo envían `_dialog`, para reabrir el diálogo si vuelven con errores.
- Los formularios de las partes P1 (enfoque, alcance, cronograma y presupuesto) envían la `version` del plan. Si no coincide, la acción no se aplica y vuelve con "La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo.", conservando el texto.

**Leyenda de permisos:** SA = Superadmin (solo lectura); G = gerente asignado al proyecto. Cualquier otro caso responde **403**. Un proyecto, un elemento o un recurso inexistente, o uno de otro proyecto, responde **404**.

**Condiciones de estado:**

- **"Activo"**: el proyecto está en estado `active`. Si no lo está, la acción responde 403 y la vista no muestra el botón.
- **"Planificación"**: la fase actual es `planning`.
- **"Abierto"**: el plan no está congelado (`status = open`). Si está en `freezing` o `frozen`, la acción responde con el error "La planificación está congelada: los cambios se tramitan como solicitud de cambio." y no cambia nada.

## Parte P1: enfoque, alcance, cronograma, presupuesto y líneas base

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos/{project}/planificacion` | `planning.show` | SA, G | Resumen: enfoque elegido, estado de los ocho entregables con enlace a cada artefacto, estado de las líneas base (abiertas o versión vigente) y el siguiente paso. |
| `PUT /proyectos/{project}/planificacion/enfoque` | `planning.approach` | G, Activo, Planificación, Abierto | `version`, `approach` (`predictive`, `agile`, `hybrid`) y `approach_rationale`. Si ya hay datos del otro modelo, el formulario avisa antes de guardar; el cambio no borra nada. |
| `GET /proyectos/{project}/planificacion/alcance` | `scope.index` | SA, G | Declaración de alcance y, según el enfoque, la EDT con sus códigos, el backlog en orden de prioridad o ambos. Estado vacío con la acción siguiente. |
| `PUT /proyectos/{project}/planificacion/alcance/declaracion` | `scope.statement` | G, Activo, Planificación, Abierto | `version`, `included`, `excluded`. |
| `POST /proyectos/{project}/planificacion/alcance/elementos` | `scope.items.store` | G, Activo, Planificación, Abierto | `version`, `kind`, `parent_id` (solo EDT), `name`, `description`, `acceptance_criterion` y `estimate` (solo backlog). Rechaza un `kind` que el enfoque no admite (también si aún no se eligió enfoque). |
| `PUT /proyectos/{project}/planificacion/alcance/elementos/{item}` | `scope.items.update` | G, Activo, Planificación, Abierto | Mismos campos que el alta, sin `kind`. |
| `POST /proyectos/{project}/planificacion/alcance/elementos/{item}/mover` | `scope.items.move` | G, Activo, Planificación, Abierto | `version` y `direction` (`up` o `down`) o `parent_id` (EDT: cambia de padre). Rechaza mover un elemento bajo uno de sus descendientes. |
| `DELETE /proyectos/{project}/planificacion/alcance/elementos/{item}` | `scope.items.destroy` | G, Activo, Planificación, Abierto | Rechaza con el motivo si tiene hijos o actividades asociadas (FR-006). Pide confirmación antes. |
| `GET /proyectos/{project}/planificacion/cronograma` | `schedule.index` | SA, G | Cronograma. Parámetro `vista` (`gantt` o `tabla`). El Gantt es de consulta; la tabla trae las mismas columnas más "Predecesoras". Muestra avisos de fechas fuera del proyecto y de actividades sin alcance. |
| `POST /proyectos/{project}/planificacion/cronograma/actividades` | `schedule.activities.store` | G, Activo, Planificación, Abierto | `version`, `name`, `is_milestone`, `start`, `end` (omitido en un hito), `scope_item_id` (opcional) y `predecessor_ids[]`. Rechaza ciclos y dependencias no cumplidas con la actividad que lo impide. |
| `PUT /proyectos/{project}/planificacion/cronograma/actividades/{activity}` | `schedule.activities.update` | G, Activo, Planificación, Abierto | Mismos campos que el alta. Si el cambio rompe la dependencia de una sucesora, la nombra en el error. |
| `DELETE /proyectos/{project}/planificacion/cronograma/actividades/{activity}` | `schedule.activities.destroy` | G, Activo, Planificación, Abierto | Rechaza con el motivo si tiene partidas o es predecesora de otra actividad (FR-013). Pide confirmación. |
| `GET /proyectos/{project}/planificacion/presupuesto` | `budget.index` | SA, G | Partidas, total, subtotales por categoría y por actividad, y la diferencia frente al presupuesto preliminar del acta. |
| `POST /proyectos/{project}/planificacion/presupuesto/partidas` | `budget.lines.store` | G, Activo, Planificación, Abierto | `version`, `activity_id`, `category`, `description` y `amount` (importe con hasta 2 decimales, mayor que 0). |
| `PUT /proyectos/{project}/planificacion/presupuesto/partidas/{line}` | `budget.lines.update` | G, Activo, Planificación, Abierto | Mismos campos que el alta. |
| `DELETE /proyectos/{project}/planificacion/presupuesto/partidas/{line}` | `budget.lines.destroy` | G, Activo, Planificación, Abierto | Pide confirmación. |
| `GET /proyectos/{project}/planificacion/lineas-base` | `baselines.index` | SA, G | Versión vigente de cada línea base con su fecha, la aprobación que la originó y el detalle congelado. Si el proyecto no tiene líneas base, muestra "Sin línea base registrada". |

## Parte P2: equipo, RACI, riesgos, comunicaciones y calidad

Estas rutas exigen G y proyecto Activo, en **cualquier fase**, aunque las líneas base estén congeladas (FR-023).

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos/{project}/planificacion/equipo` | `team.index` | SA, G | Equipo con su dedicación, alta y baja. Parámetro `bajas=1` para incluir a quienes ya salieron. |
| `POST /proyectos/{project}/planificacion/equipo` | `team.store` | G, Activo | `name`, `role`, `email`, `allocation` (1 a 100) y `joined_on`. |
| `PUT /proyectos/{project}/planificacion/equipo/{member}` | `team.update` | G, Activo | Mismos campos que el alta. |
| `PATCH /proyectos/{project}/planificacion/equipo/{member}/baja` | `team.leave` | G, Activo | `left_on` (no anterior al alta ni futura). Las asignaciones existentes se conservan marcadas. |
| `DELETE /proyectos/{project}/planificacion/equipo/{member}` | `team.destroy` | G, Activo | Solo si ninguna asignación, riesgo o comunicación lo referencia; si no, vuelve con la sugerencia de darlo de baja. |
| `GET /proyectos/{project}/planificacion/raci` | `raci.index` | SA, G | Matriz con una fila por paquete de trabajo y elemento de backlog, y una columna por miembro. Marca las filas incompletas con el motivo (sin A, más de una A o sin R). |
| `PUT /proyectos/{project}/planificacion/raci` | `raci.update` | G, Activo | `raci[{item}][{member}]` con `R`, `A`, `C`, `I` o vacío. Solo guarda las celdas que cambiaron. Rechaza asignar a un miembro con baja. |
| `GET /proyectos/{project}/planificacion/riesgos` | `risks.index` | SA, G | Registro ordenado por severidad, con nivel en texto e icono. |
| `POST /proyectos/{project}/planificacion/riesgos` | `risks.store` | G, Activo | `description`, `category_id`, `probability`, `impact`, `response_strategy`, `response_plan` y `owner` (`team_member:{id}` o `stakeholder:{id}`). |
| `PUT /proyectos/{project}/planificacion/riesgos/{risk}` | `risks.update` | G, Activo | Mismos campos que el alta. Recalcula la severidad. |
| `DELETE /proyectos/{project}/planificacion/riesgos/{risk}` | `risks.destroy` | G, Activo | Pide confirmación. |
| `GET /proyectos/{project}/planificacion/comunicaciones` | `communications.index` | SA, G | Plan de comunicaciones. |
| `POST /proyectos/{project}/planificacion/comunicaciones` | `communications.store` | G, Activo | `information`, `stakeholder_ids[]` (al menos uno), `frequency`, `medium` y `owner`. |
| `PUT /proyectos/{project}/planificacion/comunicaciones/{communication}` | `communications.update` | G, Activo | Mismos campos que el alta. |
| `DELETE /proyectos/{project}/planificacion/comunicaciones/{communication}` | `communications.destroy` | G, Activo | Pide confirmación. |
| `GET /proyectos/{project}/planificacion/calidad` | `quality.index` | SA, G | Criterios de calidad y de aceptación. |
| `POST /proyectos/{project}/planificacion/calidad` | `quality.store` | G, Activo | `scope_item_id` (opcional), `description`, `metric` y `verification_method`. |
| `PUT /proyectos/{project}/planificacion/calidad/{criterion}` | `quality.update` | G, Activo | Mismos campos que el alta. |
| `DELETE /proyectos/{project}/planificacion/calidad/{criterion}` | `quality.destroy` | G, Activo | Pide confirmación. |

## Configuración del Superadmin (parte P2)

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /configuracion/categorias-riesgo` | `risk-categories.index` | SA | Catálogo con el nombre, el estado y el orden. |
| `POST /configuracion/categorias-riesgo` | `risk-categories.store` | SA | `name`. Rechaza un nombre repetido sin distinguir mayúsculas ni tildes. |
| `PUT /configuracion/categorias-riesgo/{category}` | `risk-categories.update` | SA | `name`. Los riesgos existentes conservan su copia del nombre. |
| `PATCH /configuracion/categorias-riesgo/{category}/desactivar` | `risk-categories.deactivate` | SA | La categoría deja de ofrecerse en riesgos nuevos. |
| `PATCH /configuracion/categorias-riesgo/{category}/reactivar` | `risk-categories.reactivate` | SA | Vuelve a ofrecerse. |

## Cambios en rutas de otras specs

| Ruta | Cambio |
|---|---|
| `POST /proyectos/{project}/aprobaciones` (`phases.approve`, specs 003 y 004) | En la fase de Planificación, una aprobación favorable congela las líneas base en el mismo acto (protocolo de [ADR-006](../../../docs/decisions/ADR-006-congelacion-de-lineas-base.md)). Si el plan está bloqueándose responde con "La planificación se está congelando; vuelve a intentarlo en unos segundos." Una aprobación rechazada no cambia nada. |
| `POST /proyectos/{project}/entregables/{deliverable}/completar` y `.../reabrir` | Para las claves gestionadas por la 006 vuelven con el error "Este entregable se completa desde {artefacto}" (FR-024), igual que en la spec 004. |
| Navegación de la carpeta del proyecto (`project-nav`) | Nueva sección "Planificación", con subsecciones: Resumen, Alcance, Cronograma, Presupuesto, Líneas base y, en el PR 2, Equipo, RACI, Riesgos, Comunicaciones y Calidad. |
| Menú lateral (Configuración, solo SA, PR 2) | Nuevo enlace "Categorías de riesgo". |

## Matriz de permisos

| Habilidad | Policy | SA | G asignado | G ajeno |
|---|---|---|---|---|
| Ver cualquier parte de la planificación y las líneas base | `ProjectPolicy::view` | Sí | Sí | No |
| Enfoque, alcance, cronograma y presupuesto | `ProjectPlanPolicy::editBaselines` sobre `ProjectPolicy::work` y fase Planificación (más plan abierto, atómico en el servicio) | No | Sí, si Activo, en Planificación y abierto | No |
| Equipo, RACI, riesgos, comunicaciones y calidad | `ProjectPlanPolicy::manageRegisters` sobre `ProjectPolicy::work` | No | Sí, si Activo, en cualquier fase | No |
| Categorías de riesgo | `RiskCategoryPolicy` | Sí, activo | No | No |

## Conflicto de versión y plan bloqueado

- **Versión:** si la `version` del plan no coincide, la acción no se aplica y vuelve a la misma pantalla con "La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo." El texto del formulario se conserva.
- **Plan congelado o bloqueándose:** responde 403 en las rutas protegidas por la Policy (fase distinta de Planificación) y con el error de formulario en las demás. Nunca modifica datos.
