# ADR-006: Plan embebido y congelación de líneas base sin transacciones

- **Estado:** Propuesta
- **Fecha:** 2026-12-07
- **Spec relacionada:** 006-fase-planificacion (insumo directo para la spec 008-seguimiento-control)
- **Autor/a:** mpguallo

## Contexto y problema

La spec 006 debe congelar las líneas base de alcance, cronograma y costo en el mismo acto en que el gerente registra la aprobación favorable del paso de Planificación a Ejecución (clarificación 1). Desde ese momento ninguna edición directa debe ser posible, ni siquiera una que ya estuviera en curso (constitución III, spec 006 FR-014 y FR-015).

Aprobar el paso escribe en el documento `projects` (motor de fases, [ADR-004](ADR-004-proyecto-documento-agregado.md)); congelar escribe en el plan y en las versiones de línea base. Son documentos distintos y MongoDB está en servidor único, sin transacciones (ADR-004). Además, las reglas del plan cruzan referencias entre elementos (actividad con predecesoras, partida con actividad, elemento de alcance con actividades), y la spec 008 necesitará versionar las líneas base sin perder las anteriores.

## Opciones evaluadas

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. Plan en un documento por proyecto y congelación en tres pasos: bloquear el plan, aprobar con el motor, finalizar las versiones, con reconciliación | Cada paso es atómico por sí solo; el fallo en cualquier punto deja el plan bloqueado de más, nunca editable de más; sin cambios de infraestructura | Un estado intermedio (`freezing`) y un reconciliador que mantener |
| B. Aprobar con el motor y congelar después | Sencillo | Entre ambos pasos una edición ya autorizada puede cambiar el plan después de aprobado: la línea base no refleja lo aprobado |
| C. Embeber el plan y las líneas base dentro de `projects` | Una sola escritura atómica para todo | Viola la regla 3 del contrato del motor y hace crecer el agregado de fases con cientos de KB |
| D. Plan en una colección por lista (alcance, actividades, partidas) | Modelo normalizado | Las reglas cruzadas quedan en varias escrituras con ventanas de carrera; congelar exigiría bloquear tres colecciones |
| E. Convertir MongoDB en réplica de un nodo y usar transacciones | Congelación realmente atómica | Cambia el entorno de las specs 001 y 011 (local, CI y entorno efímero); ADR-004 lo reserva como último recurso |

## Decisión

Opción A.

1. **Un documento por proyecto, `project_plans`,** embebe `scope_items[]`, `activities[]` y `budget_lines[]`, y guarda `status` (`open`, `freezing` o `frozen`), `version` y `baseline_version`. Toda escritura del plan es una actualización condicional por `_id`, `version` y `status: open`, que reemplaza la lista afectada e incrementa `version`.
2. **Protocolo de congelación** (`BaselineService::freezeWith()`):
   1. Una actualización condicional pasa el plan de `open` a `freezing`. Desde ahí cualquier escritura del plan falla por el filtro.
   2. Se ejecuta `PhaseEngine::recordApproval()`. Si falla, el plan vuelve a `open`.
   3. Se insertan las tres versiones 1 en `plan_baselines`, con índice único `{project_id, kind, version}` (idempotente), y el plan pasa a `frozen` con `baseline_version: 1`.
3. **Reconciliación** (`BaselineService::reconcile()`): un plan en `freezing` cuyo proyecto ya tiene la aprobación favorable de Planificación se finaliza; si no la tiene y el bloqueo supera los `freeze_lock_seconds` (120), vuelve a `open`. Se invoca al leer el plan, al aprobar y desde los seeders.
4. **Versiones de línea base** en `plan_baselines`, un documento por proyecto, tipo (`scope`, `schedule`, `cost`) y versión, de solo anexado, con la copia congelada y el origen (aprobación de fase o solicitud de cambio).
5. **Contrato para la spec 008:** una solicitud de cambio aprobada crea una versión `n + 1` del tipo afectado y aplica el cambio al plan vivo con la misma disciplina (escritura condicional por versión). Esta spec solo escribe la versión 1.

## Justificación

- Cumple la constitución III (las líneas base solo cambian por una solicitud de cambio aprobada) y los requisitos FR-014 a FR-016 sin transacciones.
- El orden "bloquear primero" es el único conservador: el peor fallo deja el plan bloqueado de más (y el reconciliador lo corrige), nunca editable después de aprobarse.
- Mantiene el principio VII (sin capas ni infraestructura nuevas) y el XI (embebido y referenciado justificados en el `data-model.md`).
- El tamaño del documento es acotado (unos 250 KB con los volúmenes esperados, topes duros en `config/planning.php`).

## Consecuencias y riesgos

- **Estado `freezing`:** si el proceso muere entre los pasos 1 y 3, el plan queda bloqueado hasta la reconciliación. El efecto es conservador y visible: el gerente no puede editar y el motor tampoco avanza con un plan incoherente.
- **Auditoría sin transacción:** igual que en ADR-004, la entrada `baseline.frozen` se escribe después de finalizar; puede faltar si MongoDB cae justo entre ambas. El historial del plan (`plan_baselines`) no se pierde.
- **Tamaño del documento:** si algún proyecto superara los topes, se rechazan nuevos elementos con un mensaje claro. Si el modelo se queda corto, se divide el plan en colecciones con un ADR nuevo.
- **Spec 008:** debe seguir el mismo protocolo (escritura condicional por versión) y no escribir en `plan_baselines` documentos que no sean versiones nuevas.
- **Reversión:** si más adelante se adopta una réplica de un nodo, el protocolo se reemplaza por una transacción y el modelo de datos sigue siendo válido.
