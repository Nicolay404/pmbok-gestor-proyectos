# Contrato con el motor de fases y las specs vecinas

## Que consume la spec 009
- `DeliveryService::items(Project)`: entregas con estado (`DeliveryStatus`) e historial.
- `ChangeRequestService::hasPending(Project)` y `forProject()`.
- `IncidentService`: incidentes abiertos y resueltos del proyecto.
- `EarnedValueService::calculate(Project, ?CarbonInterface): ?EvmReport`.
- `LessonLearnedService::forProject(Project, ?domain, ?category)`.
- `QualityService::forProject(Project)`.
- `PhaseApprovalService::record(...)` y `PhaseEngine::recordApproval()` para aprobar o rechazar el Cierre.

## Que ofrece
- `ClosingDeliverableSync::sync(Project, User)`: completa o reabre `formal_acceptance`, `final_report` y `lessons_learned`; solo actúa con el proyecto Activo en la fase de Cierre.
- `ClosingConditions::forProject(Project)`: estado de cada condición con sus elementos pendientes y enlace.
- `LessonLibraryService::search(?domain, ?category, ?text)`: lecciones de proyectos Cerrados para la spec 010 y para la consulta transversal.
- `ClosingReportService::latest(Project)`: informe vigente para el CMI de la spec 010.

## Cambio en archivo compartido
`PhaseApprovalService::record()`: antes de registrar una aprobación favorable con el proyecto en Cierre se llama a `ClosingDeliverableSync::sync()`. Es un cambio mínimo y se señala en el PR.
