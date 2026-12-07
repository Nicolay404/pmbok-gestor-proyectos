# Contrato de rutas web

Todas las rutas están en `routes/web.php`, dentro del middleware `['auth', 'active']` (spec 002), y devuelven HTML (Blade). Las acciones de escritura usan formularios con CSRF y responden con redirección y mensaje flash; los errores de validación vuelven al formulario con el error junto a cada campo.

**Nombres de campos:** los formularios usan nombres en inglés (los mismos que el modelo de datos); los parámetros de la URL del portafolio siguen en español porque los ve la persona usuaria. Los formularios dentro de un diálogo envían además `_dialog` con el id del diálogo, para reabrirlo si vuelven con errores.

**Leyenda de permisos:** SA = Superadmin; G = gerente asignado al proyecto; G* = cualquier gerente (ve solo lo suyo). Cualquier otro caso responde **403**. Un proyecto inexistente responde **404**.

## Portafolio y proyectos

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos` | `projects.index` | SA, G* | Portafolio. Parámetros: `fase`, `gerente` (ignorado para G*), `estado`, `page`. Contadores por opción de filtro (FR-018). Estado vacío con "Quitar filtros". |
| `GET /proyectos/crear` | `projects.create` | SA | Formulario de alta. |
| `POST /proyectos` | `projects.store` | SA | Crea en `initiation` y `active` con copia de la plantilla (FR-001, FR-008). |
| `GET /proyectos/{project}` | `projects.show` | SA, G | Redirige a la pestaña de la fase actual. |
| `GET /proyectos/{project}/fases/{phase}` | `projects.phase` | SA, G | Carpeta del proyecto: indicador de las 5 fases, pestañas, banner "Te faltan N de M", tabla de entregables e historial de la fase. Una fase futura muestra "Bloqueada hasta aprobar {fase}" (FR-016, FR-017). |
| `GET /proyectos/{project}/editar` | `projects.edit` | SA | Datos y gerente. No disponible si `closed` o `cancelled`. |
| `PUT /proyectos/{project}` | `projects.update` | SA | Edita datos y reasigna gerente (FR-002). Exige `version`. |
| `POST /proyectos/{project}/estado` | `projects.status` | SA | `version`, `status` (`paused`, `active`, `cancelled`) y `reason` obligatorio. Cerrado no se elige aquí (FR-014). |

## Entregables

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `POST /proyectos/{project}/entregables/{deliverable}/completar` | `deliverables.complete` | G | `evidence_type` (`file` o `link`), `evidence_file` o `evidence_url`, `comment`. Evidencia obligatoria si el entregable es obligatorio (FR-010). |
| `POST /proyectos/{project}/entregables/{deliverable}/reabrir` | `deliverables.reopen` | G | Vuelve a pendiente. |
| `POST /proyectos/{project}/entregables` | `deliverables.store` | G | Añade un opcional: `phase`, `name`, `description`, `domains[]` (FR-008a). |
| `DELETE /proyectos/{project}/entregables/{deliverable}` | `deliverables.destroy` | G | Quita un opcional añadido por el gerente y pendiente. |
| `GET /proyectos/{project}/entregables/{deliverable}/evidencia` | `deliverables.evidence` | SA, G | Descarga del archivo de evidencia desde el disco privado. |

## Fases

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `POST /proyectos/{project}/aprobaciones` | `phases.approve` | G | `version`, `decision` (`approved` o `rejected`), `approver_name`, `approver_role`, `approved_on` (no futura), `comment` (obligatorio), `attachment` (opcional). Si hay obligatorios pendientes y la decisión es `approved`, vuelve con la lista de faltantes (FR-012). |
| `POST /proyectos/{project}/retroceso` | `phases.retreat` | SA | `version`, `reason` obligatorio (FR-006a). |
| `GET /proyectos/{project}/pasos/{transition}/adjunto` | `phases.attachment` | SA, G | Descarga del adjunto de una aprobación. |

**Conflicto de versión:** si `version` no coincide, la acción no se aplica y se vuelve a la carpeta del proyecto con el mensaje "El proyecto cambió mientras lo veías. Revisa su fase actual y vuelve a intentarlo." (research R2).

## Configuración (solo Superadmin)

| Método y ruta | Nombre | Descripción |
|---|---|---|
| `GET /configuracion/plantilla` | `templates.index` | Plantilla agrupada por fase. |
| `GET /configuracion/plantilla/crear` | `templates.create` | |
| `POST /configuracion/plantilla` | `templates.store` | `phase`, `key`, `name`, `description`, `domains[]` (al menos uno), `mandatory`. |
| `GET /configuracion/plantilla/{template}/editar` | `templates.edit` | La `clave` no se puede cambiar. |
| `PUT /configuracion/plantilla/{template}` | `templates.update` | Incluye `active` (desactivar en lugar de borrar). |
| `GET /configuracion/estados` | `statuses.index` | Los 4 estados con vista previa de la insignia. |
| `PUT /configuracion/estados/{status}` | `statuses.update` | `{status}` es la clave del estado; `label`, `description`, `color_token` (de la lista cerrada de tokens, FR-019a). Una clave inexistente responde 404. |

## Matriz de la `ProjectPolicy`

| Habilidad | SA | G (asignado) | G (otro) | Además exige |
|---|---|---|---|---|
| `viewAny` (portafolio) | sí | sí (filtrado) | sí (filtrado) | |
| `view` | sí | sí | no | |
| `create` | sí | no | no | |
| `update` (datos y gerente) | sí | no | no | estado no `closed` ni `cancelled` |
| `changeStatus` | sí | no | no | estado no final |
| `work` (entregables y aprobación) | no | sí | no | estado `active` |
| `retreat` | sí | no | no | estado `active` y fase no `initiation` |
| `downloadEvidence` | sí | sí | no | |
