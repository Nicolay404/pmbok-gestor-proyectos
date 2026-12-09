# Research: Fase de Cierre

## R1. El motor ya cierra el proyecto
- **Decisión**: reutilizar `PhaseEngine::recordApproval()`: con un voto favorable en la fase de Cierre (`Phase::next() === null`) fija `status = closed` en la misma actualización condicional. No se crea un mecanismo de cierre nuevo.
- **Razón**: ya es atómico, está auditado y exige los obligatorios completos. La spec solo debe completar esos obligatorios y darles contenido.
- **Alternativas**: un `ClosureService` propio (duplicaría la atomicidad y la auditoría).

## R2. Mapeo de entregables obligatorios de Cierre
- `formal_acceptance` se completa cuando todas las entregas están aceptadas y no hay solicitudes de cambio pendientes.
- `final_report` se completa cuando existe al menos una versión guardada del informe final.
- `lessons_learned` se completa cuando existe la consolidación confirmada con al menos una lección.
- Se registran como claves gestionadas en `config/deliverables.php` y se sincronizan con `completeByKey()` y `reopenByKey()`, igual que las specs 004 a 008.

## R3. Evitar cierres con condiciones obsoletas
- **Problema**: en la fase de Cierre aún se podría registrar un cambio pendiente o rechazar una entrega, y un entregable ya completo quedaría desactualizado.
- **Decisión**: `ClosingDeliverableSync::sync()` se llama al abrir la pantalla de cierre y justo antes de registrar una aprobación de Cierre (cambio mínimo en `PhaseApprovalService`). El filtro atómico del motor sigue protegiendo contra obligatorios pendientes.
- **Alternativa descartada**: enganchar la sincronización en cada servicio de escritura de 007 y 008 (acopla muchos archivos compartidos).

## R4. Definición de las cuatro comparaciones del informe
| Dimensión | Planificado | Real | Estado |
|---|---|---|---|
| Alcance | Entregables del plan (`DeliveryService::items()`) | Entregables aceptados, con rechazos del historial | Verde si todos aceptados, Rojo si no |
| Cronograma | Fin de la línea base de cronograma vigente | Mayor `actual_end` de las tareas (o `null`) | Razón duración planificada / duración real, con los umbrales de `config/monitoring.php` |
| Costo | BAC de la línea base de costo vigente | AC final y EAC | CPI final de `EarnedValueService` |
| Calidad | Criterios de calidad definidos | Incidentes resueltos frente a abiertos | Verde sin incidentes abiertos, Ámbar con abiertos, "Sin datos" sin criterios |

Los umbrales son los ya centralizados en `config/monitoring.php`. Un valor no calculable es "Sin datos".

## R5. Versionado del informe sin transacciones
- **Decisión**: cada guardado inserta una versión con número `max + 1`; el índice único `(project_id, version)` rechaza la carrera y el servicio reintenta una vez. Las versiones se conservan; la última es la vigente.
- **Razón**: el mismo patrón de ADR-006, sin transacciones multi-documento.

## R6. Consolidación única por proyecto
- **Decisión**: un documento por proyecto (índice único en `project_id`). Reconfirmar antes del cierre actualiza fecha, autor y cantidad. Registrar o borrar lecciones después de confirmar deja la consolidación desactualizada: el sync compara la cantidad de lecciones con la guardada y reabre el entregable si difiere.

## R7. Publicación a otros proyectos
- **Decisión**: derivada. La biblioteca consulta los proyectos con `status = closed` y las lecciones de esos ids. No se copia ni marca nada.
- **Razón**: una sola fuente de verdad y publicación automática al cerrar. El texto de la consulta usa la búsqueda sobre título, situación y recomendación en memoria tras filtrar por dominio y categoría.
- **Visibilidad**: todo usuario autenticado y activo (clarificación); se expone la lección y su proyecto de origen (id, código y nombre).

## R8. Solo lectura de un proyecto Cerrado
- **Estado**: `ProjectPolicy::work()` y casi todos los servicios ya exigen `allowsWork()` (solo Activo). Falta verificarlo de forma sistemática.
- **Decisión**: una prueba recorre todas las rutas con método distinto de GET, las invoca sobre un proyecto Cerrado como gerente asignado y exige 403 o el mensaje de proyecto cerrado; cualquier hueco se corrige en el servicio o la policy afectada. Se añade un aviso visible en el layout del proyecto cerrado.
