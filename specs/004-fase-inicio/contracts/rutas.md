# Contrato de rutas web de la spec 004

Mismas convenciones que el [contrato de rutas de la spec 003](../../003-portafolio-fases/contracts/rutas.md):

- Todas las rutas están en `routes/web.php`, dentro del middleware `['auth', 'active']`, y devuelven HTML (Blade).
- Las escrituras usan formularios con CSRF y responden con redirección y mensaje flash. Los errores de validación vuelven al formulario con el error junto a cada campo.
- Los campos de los formularios usan los nombres en inglés del [modelo de datos](../data-model.md).
- Los formularios dentro de un diálogo envían `_dialog`, para reabrir el diálogo si vuelven con errores.

**Leyenda de permisos:** SA = Superadmin (solo lectura); G = gerente asignado al proyecto. Cualquier otro caso responde **403**. Un proyecto, interesado o adjunto inexistente, o un interesado de otro proyecto, responde **404**.

**Condiciones de estado:**

- **"Activo"**: el proyecto está en estado `active`. Si no lo está, la acción responde 403 y la vista no muestra el botón.
- **"Inicio"**: la fase actual del proyecto es `initiation`.

## Interesados

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos/{project}/interesados` | `stakeholders.index` | SA, G | Registro (tabla con la columna Cuadrante) y matriz de poder e interés. Parámetros: `vista` (`tabla` o `matriz`) e `inactivos=1` para incluir a los inactivos. Si no hay interesados, muestra un estado vacío con el botón "Registrar interesado" (solo G). |
| `POST /proyectos/{project}/interesados` | `stakeholders.store` | G, Activo | `name`, `role`, `organization`, `email`, `power` (1 a 5), `interest` (1 a 5), `engagement_strategy` (FR-001, FR-002). Luego sincroniza los entregables (FR-006). |
| `PUT /proyectos/{project}/interesados/{stakeholder}` | `stakeholders.update` | G, Activo | Mismos campos que el alta (FR-003). |
| `PATCH /proyectos/{project}/interesados/{stakeholder}/desactivar` | `stakeholders.deactivate` | G, Activo | `deactivated_on` (no futura) y `deactivation_reason` (obligatorio). Si es el sponsor y el proyecto está en Inicio, vuelve con el error "Designa otro sponsor en el acta antes de desactivarlo" (FR-003b). |
| `PATCH /proyectos/{project}/interesados/{stakeholder}/reactivar` | `stakeholders.reactivate` | G, Activo | Vuelve a activo. |
| `DELETE /proyectos/{project}/interesados/{stakeholder}` | `stakeholders.destroy` | G, Activo | Solo si nunca se usó. Si no, vuelve con el error "Este interesado ya participó en el proyecto; desactívalo en lugar de eliminarlo" (FR-003a). Pide confirmación antes. |

## Acta de constitución

| Método y ruta | Nombre | Permiso | Descripción |
|---|---|---|---|
| `GET /proyectos/{project}/acta` | `charter.show` | SA, G | Acta con su estado (Borrador o Aprobada) y su historial. Si G puede editarla, muestra el formulario con los campos que faltan para registrar la decisión; si no, la muestra en solo lectura. Si el acta no existe, muestra un estado vacío con el botón "Redactar el acta" (solo G en Inicio). |
| `PUT /proyectos/{project}/acta` | `charter.update` | G, Activo, Inicio | Guarda el borrador (crea el acta si no existe). `version` (0 si es nueva), `objective`, `business_justification`, `high_level_scope`, `preliminary_budget` (importe con hasta 2 decimales), `preliminary_start`, `preliminary_end`, `sponsor_id`, `assumptions` y `constraints` (texto, uno por línea). Todos son opcionales para guardar el borrador. Si el acta está Aprobada responde con el error "Reabre el acta para modificarla" (FR-014). |
| `POST /proyectos/{project}/acta/decision` | `charter.decide` | G, Activo, Inicio | `version`, `decision` (`approved` o `rejected`), `decided_on` (no futura), `comment` y `attachment` (opcional, research R12). Si el acta está incompleta, vuelve con la lista de campos que faltan (FR-011). |
| `POST /proyectos/{project}/acta/reabrir` | `charter.reopen` | G, Activo, Inicio | `version` y `comment` (motivo obligatorio, hasta 2000 caracteres; se guarda en `CharterEvent.comment` del evento `reopened`). Solo con el acta Aprobada. Pide confirmación antes, porque los entregables vuelven a pendiente (FR-014). |
| `GET /proyectos/{project}/acta/eventos/{event}/adjunto` | `charter.attachment` | SA, G | Descarga el adjunto de una decisión del sponsor desde el disco privado. |

## Cambios en rutas de la spec 003

| Ruta | Cambio |
|---|---|
| `POST /proyectos/{project}/aprobaciones` (`phases.approve`) | Sustituye `approver_name` y `approver_role` por `stakeholder_id`: un interesado activo del proyecto (FR-017). Si el proyecto no tiene interesados activos, el diálogo lo explica y enlaza con el registro. |
| `POST /proyectos/{project}/entregables/{deliverable}/completar` y `.../reabrir` | Si el entregable tiene una clave gestionada por un artefacto (research R4), vuelven con el error "Este entregable se completa desde {artefacto}" (FR-016). |

## Matriz de permisos

| Habilidad | Policy | SA | G asignado | G ajeno |
|---|---|---|---|---|
| Ver registro, matriz y acta; descargar adjuntos | `ProjectPolicy::view`, `downloadEvidence` | Sí | Sí | No |
| Crear, editar, desactivar, reactivar o eliminar interesados | `StakeholderPolicy` (`create`, `update`, `deactivate`, `delete`) sobre `ProjectPolicy::work` | No | Sí, si Activo | No |
| Guardar el acta, registrar decisiones, reabrir | `ProjectCharterPolicy` (`edit`, `decide`, `reopen`) sobre `ProjectPolicy::work` y fase Inicio | No | Sí, si Activo e Inicio | No |

## Conflicto de versión

Si la `version` del acta no coincide, la acción no se aplica y vuelve al acta con el mensaje: "El acta cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo." El texto del formulario se conserva para que no se pierda.
