# Contrato de rutas web de la spec 007

Mismas convenciones que los contratos de rutas de las specs [003](../../003-portafolio-fases/contracts/rutas.md), [004](../../004-fase-inicio/contracts/rutas.md) y [006](../../006-fase-planificacion/contracts/rutas.md):

- Todas las rutas están en `routes/web.php`, dentro del middleware `['auth', 'active']`, y devuelven HTML (Blade).
- Las escrituras usan formularios con CSRF y responden con redirección y mensaje flash. Los errores de validación vuelven al formulario con el error junto a cada campo.
- Los campos usan los nombres en inglés del [modelo de datos](../data-model.md).
- Los formularios dentro de un diálogo envían `_dialog`, para reabrirlo si vuelven con errores.
- No hay `version`: los registros son de última escritura (research R1).

**Leyenda de permisos:** SA = Superadmin (solo lectura); G = gerente asignado al proyecto. Cualquier otro caso responde **403**. Un proyecto o un recurso inexistente, o de otro proyecto, responde **404**.

**Condiciones de estado:**

- **"Activo"**: el proyecto está en estado `active`.
- **"Ejecución o Seguimiento"**: la fase actual es `execution` o `monitoring_control`. En otra fase las escrituras responden 403 y la vista no muestra los botones.

## PR 1: tablero y registro de horas y costos

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos/{project}/ejecucion` | `execution.show` | SA, G | Resumen: estado de los cuatro entregables de Ejecución con enlace a cada artefacto, totales de horas, costo real y avance, y el siguiente paso. Antes de Ejecución, el mensaje de que la sección se habilita en esa fase. |
| `GET /proyectos/{project}/ejecucion/tablero` | `tasks.index` | SA, G | Tablero con las cuatro columnas, el aviso de actividades y elementos de backlog sin tarea (con "Crear tarea" que abre el diálogo con los datos propuestos) y las tareas sin vínculo marcadas. Parámetros: `tarea={id}` abre el diálogo de edición y eliminación; `crear=actividad:{id}` o `crear=backlog:{id}` abre el diálogo de alta con el nombre y las fechas propuestos. |
| `POST /proyectos/{project}/ejecucion/tareas` | `tasks.store` | G, Activo, Ejecución o Seguimiento | `name`, `description`, `assignee_id` (miembro activo), `planned_start`, `planned_end`, `activity_id` o `backlog_item_id` (opcionales, excluyentes). Estado inicial `todo` con avance 0. |
| `PUT /proyectos/{project}/ejecucion/tareas/{task}` | `tasks.update` | G, Activo, Ejecución o Seguimiento | Mismos campos que el alta, más `status` y `progress` (coherentes entre sí). Rechaza cambiar el estado si el entregable de la tarea está aceptado. |
| `PATCH /proyectos/{project}/ejecucion/tareas/{task}/estado` | `tasks.move` | G, Activo, Ejecución o Seguimiento | `status` y, para `in_progress` o `in_review`, `progress` opcional. Es la acción de "Mover a" y la del arrastre. |
| `DELETE /proyectos/{project}/ejecucion/tareas/{task}` | `tasks.destroy` | G, Activo, Ejecución o Seguimiento | Rechaza si la tarea tiene registros de trabajo o incidentes. Pide confirmación antes. |
| `GET /proyectos/{project}/ejecucion/registros` | `worklogs.index` | SA, G | Registros de trabajo, el más reciente primero, con filtro por tarea (`tarea={id}`), horas y costo por tarea y el total del proyecto. Parámetro `registro={id}` abre el diálogo de edición y eliminación. |
| `POST /proyectos/{project}/ejecucion/tareas/{task}/registros` | `worklogs.store` | G, Activo, Ejecución o Seguimiento | `worked_on`, `member_id`, `hours`, `amount` (importe con hasta 2 decimales, puede ser 0 si hay horas) y `note`. |
| `PUT /proyectos/{project}/ejecucion/registros/{log}` | `worklogs.update` | G, Activo, Ejecución o Seguimiento | Mismos campos que el alta. |
| `DELETE /proyectos/{project}/ejecucion/registros/{log}` | `worklogs.destroy` | G, Activo, Ejecución o Seguimiento | Pide confirmación. |

## PR 2: incidentes y aceptación del cliente

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos/{project}/ejecucion/incidentes` | `incidents.index` | SA, G | Lista de incidentes. Parámetros: `estado`, `prioridad` (filtros) e `incidente={id}` (diálogo de edición). Muestra "Sin incidentes por ahora" si procede. |
| `POST /proyectos/{project}/ejecucion/incidentes` | `incidents.store` | G, Activo, Ejecución o Seguimiento | `title`, `description`, `priority`, `assignee_id`, `reported_on` y `task_id` opcional. Elimina la declaración "sin incidentes" si existía. |
| `PUT /proyectos/{project}/ejecucion/incidentes/{incident}` | `incidents.update` | G, Activo, Ejecución o Seguimiento | Mismos campos que el alta. |
| `PATCH /proyectos/{project}/ejecucion/incidentes/{incident}/estado` | `incidents.status` | G, Activo, Ejecución o Seguimiento | `status` (`open`, `resolving` o `resolved`) y `resolution` (obligatoria al resolver). |
| `DELETE /proyectos/{project}/ejecucion/incidentes/{incident}` | `incidents.destroy` | G, Activo, Ejecución o Seguimiento | Pide confirmación. |
| `POST /proyectos/{project}/ejecucion/incidentes/sin-incidentes` | `incidents.none` | G, Activo, Ejecución o Seguimiento | Declara "Sin incidentes por ahora". Rechaza si hay incidentes sin resolver, con el número. |
| `GET /proyectos/{project}/ejecucion/entregas` | `deliveries.index` | SA, G | Vista y menú titulados "Entregables". Entregables con su estado, las tareas que faltan, los criterios de calidad y de aceptación y su historial de decisiones. `entrega={id}` abre el diálogo de decisión. |
| `POST /proyectos/{project}/ejecucion/entregas/{delivery}/presentar` | `deliveries.present` | G, Activo, Ejecución o Seguimiento | Presenta el entregable. Rechaza con las tareas que faltan si alguna no está "Hecha". |
| `POST /proyectos/{project}/ejecucion/entregas/{delivery}/decision` | `deliveries.decide` | G, Activo, Ejecución o Seguimiento | `decision` (`accepted` o `rejected`), `stakeholder_id` (interesado activo del proyecto), `decided_on` (no futura) y `reason` (obligatorio si se rechaza). |

`{delivery}` es el id del elemento de alcance (paquete de trabajo o elemento de backlog). La vinculación de rutas responde 404 si no es un entregable del proyecto, es decir, si no tiene tareas.

## Reglas comunes de error

- Cambiar el estado, reabrir, añadir o eliminar una tarea de un entregable presentado lo devuelve a "En trabajo" y anota el motivo en su historial. Eliminar una tarea de un entregable aceptado responde con el mismo error que moverla.
- Una acción sobre un entregable aceptado que mueva una de sus tareas responde con "Ese entregable ya fue aceptado por el cliente: no se pueden mover sus tareas." y no cambia nada.
- Un responsable dado de baja responde 422 con el error junto al campo.
- Un id de actividad, elemento, tarea o interesado que no pertenece al proyecto responde 404.
