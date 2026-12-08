# Investigación de la fase de Ejecución

Decisiones técnicas de la spec 007, con su motivo y las alternativas descartadas. Cada una resuelve una pregunta que dejó abierta la spec o que surge al leer el código de las specs 003 a 006.

## R1. Registros propios de última escritura, sin control de versión

**Decisión:** tareas, registros de trabajo, incidentes, declaraciones y entregas viven en colecciones propias (`tasks`, `work_logs`, `incidents`, `incident_declarations`, `delivery_items`), con un documento por registro. No llevan `version`: prevalece la última escritura y la auditoría guarda el valor anterior y el nuevo, como los registros de la parte P2 de la 006 (R15).

**Motivo:** el plan de la 006 usa una versión porque valida referencias cruzadas entre tres listas y las congela de una vez. Aquí cada registro es independiente y se valida contra datos que no cambian durante la Ejecución (el plan está congelado). Un documento por registro permite índices, consultas por tarea y escrituras de un solo documento, sin transacciones (ADR-004).

**Alternativas descartadas:**
- *Embeber las tareas en `project_plans`:* mezclaría datos vivos con las líneas base, haría crecer el documento y obligaría a respetar su bloqueo atómico, que es justo lo que la 007 no debe tocar.
- *Una versión por registro:* añade formularios con "cambió mientras editabas" sin un riesgo real que lo justifique.
- *Un ADR nuevo:* no hace falta; la decisión es consecuencia del ADR-004 y del patrón ya aceptado en la 006.

## R2. Vínculo de la tarea con el plan

**Decisión:** una tarea tiene dos campos opcionales y excluyentes: `activity_id` (actividad del cronograma) y `backlog_item_id` (elemento de backlog). Ambos son ids estables en texto del plan de la 006. El servicio comprueba que existan en el plan del mismo proyecto y que la actividad no sea un hito; el Form Request lo repite para mostrar el error junto al campo.

**Motivo:** el valor ganado de la 008 une el costo y el avance con las partidas y las fechas por `activity_id` (contrato de la 006, regla 3). Con dos campos, cada vínculo se consulta con un índice y la consulta "tareas de una actividad" no necesita interpretar un valor compuesto.

**Alternativas descartadas:**
- *Un solo campo `link` con tipo e id:* obliga a descomponerlo en cada consulta.
- *Vínculo obligatorio:* la spec lo deja opcional, igual que las actividades con el alcance en la 006.
- *Vincular también a paquetes de trabajo:* un paquete de trabajo ya se alcanza por las actividades que lo tienen como alcance (R5).

## R3. Reglas de estado, avance y fechas en `TaskRules`

**Decisión:** una clase pura `TaskRules::transition(array $task, TaskStatus $to, ?int $progress, CarbonInterface $today): array` aplica las reglas de la spec y devuelve el documento resultante o lanza `InvalidTaskTransition`:
- "Por hacer" fija avance 0 y borra las fechas reales.
- "Hecha" fija avance 100, y la fecha real de fin es hoy.
- "En curso" y "En revisión" admiten de 0 a 99; sin `progress`, conservan el actual (con tope 99).
- La fecha real de inicio se fija al pasar por primera vez a cualquier estado distinto de "Por hacer" y no se sobrescribe.
- Salir de "Hecha" borra la fecha real de fin.

**Motivo:** son reglas con muchos bordes (99 y 100, regreso a "Por hacer", saltar de "Por hacer" a "Hecha") y el avance alimenta el valor ganado, por lo que se prueban en unitario con casos numéricos (constitución IV).

**Alternativa descartada:** poner las reglas en el controlador o en el modelo: se repetirían en el movimiento, la edición y el rechazo del entregable, que reutiliza la misma transición.

## R4. Horas y costo real exactos

**Decisión:** el monto se guarda en centavos enteros y las horas en múltiplos de 0,25 (de 0 a 24 por registro, configurable). Ambos suman sin error de redondeo. El monto se convierte con `CharterData::budgetToCents()`, salvo el valor vacío o cero, que se acepta cuando hay horas y se guarda como 0 (el método existente rechaza el cero). Un registro exige horas o monto mayores que cero y una fecha que no sea futura. El costo real de una tarea o del proyecto es la suma de los montos de sus registros, calculada al leer.

**Motivo:** la clarificación fijó el costo como monto por registro y sin tarifa por hora. Los múltiplos de 0,25 se representan exactamente en coma flotante, así que la suma coincide siempre con la de los registros (SC-004). Calcular al leer evita guardar totales que se desincronicen al corregir o eliminar.

**Alternativas descartadas:**
- *Guardar totales en la tarea:* hay que mantenerlos al corregir y eliminar, sin transacciones.
- *Horas en minutos enteros:* también exactas, pero obligan a convertir en todas las vistas; los cuartos de hora son la granularidad habitual de un registro de horas.
- *Tarifa por hora del miembro:* descartada por el usuario en la clarificación.

## R5. Entregables derivados del plan y rechazo idempotente

**Decisión:** un entregable no se guarda hasta que se presenta. `DeliveryItems::derive()` lo calcula leyendo el plan y las tareas: es todo paquete de trabajo de la EDT (`ScopeTree::isWorkPackage`) o elemento de backlog que tiene al menos una tarea, donde una tarea pertenece a un elemento si tiene `backlog_item_id` igual a su id o su actividad tiene `scope_item_id` igual a su id. El estado "En trabajo" es el predeterminado; `delivery_items` guarda solo los presentados, con su historial de presentaciones y decisiones embebido, y tiene un índice único por proyecto y elemento.

El rechazo escribe el evento en el historial (con el id del evento fijado por el servicio) y luego devuelve cada tarea "Hecha" a "En curso" con avance 99, una escritura por tarea. Sin transacciones, repetir la acción tras un fallo no duplica el evento y termina de reabrir las tareas que quedaron "Hechas".

Un cambio de estado, una reapertura, un alta o una eliminación de una tarea de un entregable presentado lo devuelve a "En trabajo" con un evento `returned` en el historial (FR-025); en un entregable aceptado, mover o eliminar sus tareas se rechaza con `DeliveryAccepted`. `TaskService` lo resuelve con `DeliveryService`, de modo que la regla vive en un solo lugar.

**Motivo:** el plan está congelado en la Ejecución, así que el conjunto de elementos no cambia y derivar es suficiente; solo el estado de la entrega es dato nuevo. El historial va embebido porque se lee siempre junto al entregable y crece poco.

**Alternativas descartadas:**
- *Crear un documento por cada elemento al entrar en Ejecución:* habría que mantenerlo sincronizado con las tareas y sembrar al congelar, tocando la 006.
- *Hacer los cambios de tarea en una transacción:* MongoDB 8.0 en servidor único del proyecto no las usa (ADR-004).

## R6. Tablero HTML con "Mover a" y arrastre como mejora progresiva

**Decisión:** el tablero es una página con una sección por columna y una lista de tarjetas. Cada tarjeta tiene un formulario "Mover a" (un `select` con las columnas y un botón) que envía `PATCH .../estado`. "Editar" abre la misma página con `?tarea={id}` y un único diálogo, igual que en la 006. Un archivo `resources/js/kanban.js`, sin librerías, añade el arrastre HTML5 entre columnas enviando ese mismo formulario; sin JavaScript, todo funciona igual.

**Motivo:** la constitución VI exige una alternativa al arrastre (criterio 2.5.7), y en la 006 un diálogo por fila llevó el Gantt a 2 s con 200 actividades. Construir primero la versión sin arrastre garantiza que cada acción se pruebe con Pest.

**Alternativas descartadas:**
- *Librería de arrastre (SortableJS u otra):* una dependencia nueva que habría que justificar en un ADR, para una mejora secundaria.
- *Sin arrastre:* funcional y accesible, pero un Kanban sin arrastre se siente incompleto para quien lo usa; por eso se añade como mejora, retirable.

## R7. Entregables de Ejecución gestionados por sus artefactos

**Decisión:** `ExecutionDeliverableSync::sync(Project, User)` sigue el patrón de `PlanningDeliverableSync` (006 R5) y de `InitiationDeliverableSync` (004). Solo actúa con el proyecto Activo y en la fase de Ejecución y escribe únicamente lo que cambia, con `completeByKey()` y `reopenByKey()`:

| Clave | Completo cuando | PR |
|---|---|---|
| `task_board` | existe al menos una tarea | 1 |
| `actuals_log` | existe al menos un registro de trabajo | 1 |
| `issue_log` | no hay incidentes sin resolver y existe al menos uno o la declaración "sin incidentes" | 2 |
| `client_acceptance` | existe al menos un entregable y todos están aceptados | 2 |

En Seguimiento y control las ediciones siguen permitidas pero no cambian los entregables (FR-018), porque los de Ejecución ya forman parte de una fase superada. Las cuatro claves se añaden a `managed_keys` de `config/deliverables.php`, dos en cada PR.

**Motivo:** reutiliza el contrato del motor sin cambiarlo (la 003 no se modifica) y deja la evidencia como un enlace a la sección correspondiente.

**Alternativa descartada:** completar los entregables al cambiar de fase: el motor exige entregables completos para aprobar el paso, así que deben estar al día antes.

## R8. Incidentes y la declaración "Sin incidentes por ahora"

**Decisión:** `incidents` guarda un documento por incidente con prioridad, estado, responsable `{type, id, name}` y resolución. La declaración es un documento en `incident_declarations`, único por proyecto, con quién y cuándo. `IncidentService::create()` la elimina al registrar un incidente, y `declareNone()` se rechaza si hay incidentes sin resolver. Para resolver se exige la resolución; reabrir devuelve el incidente a "En resolución" y limpia la fecha de resolución, conservando el valor anterior en la auditoría.

**Motivo:** modelar la declaración como documento propio evita añadir campos al proyecto (archivo compartido de la 003) y deja su autoría y fecha consultables.

**Alternativas descartadas:**
- *Un campo `no_incidents` en el proyecto:* toca el modelo base de la 003.
- *Un incidente "sintético" de tipo declaración:* contaminaría las listas y los filtros.

## R9. Autorización y fases en que se edita

**Decisión:** `TaskPolicy::manage(User, Project)` es verdadera si `ProjectPolicy::work` lo es (gerente asignado con el proyecto Activo) y la fase actual es Ejecución o Seguimiento y control. Ver usa `ProjectPolicy::view`. Se autoriza como en la 006, con `Gate::authorize('manage', [Task::class, $project])`; la Policy se descubre sola por el nombre del modelo `Task`, así que no hace falta tocar `AppServiceProvider` (archivo compartido). La vinculación de rutas rechaza con 404 un recurso de otro proyecto. Antes de Ejecución, la página explica que la sección se habilita en esa fase; en Cierre es de solo lectura.

**Motivo:** coincide con la clarificación del 2026-12-07 y con el patrón de `ProjectPlanPolicy`.

**Alternativa descartada:** permitir editar en cualquier fase como los registros P2 de la 006: en Cierre permitiría cambiar datos que ya alimentaron el informe final de la 009.

## R10. Lectura del avance y del costo real para la 008

**Decisión:** `ExecutionProgress::forProject(Project): array` devuelve, sin escribir, tres estructuras: por tarea (avance, horas, costo real en centavos, `activity_id` y `backlog_item_id`), por actividad (costo real total, horas, avance de sus tareas como promedio simple y número de tareas) y los totales del proyecto, con un apartado propio para las tareas sin vínculo. Las claves son los ids estables de la 006.

**Motivo:** la 008 calculará el valor ganado y necesita los datos ya agrupados por `activity_id`. Dejar el promedio simple como regla documentada evita que cada spec invente una ponderación; la 008 puede recalcular otra con las tareas por tarea.

**Alternativa descartada:** calcular el valor ganado aquí: es el alcance de la 008 y la constitución IV pide sus casos numéricos allí.

## R11. Datos de demostración, bases ya sembradas y retroceso de fase

**Decisión:** `ExecutionDemoSeeder` crea las tareas, los registros, los incidentes y las entregas con los modelos y se ejecuta después de `PlanningDemoSeeder`. Los proyectos que ya pasaron por Ejecución reciben datos completos (tareas "Hechas", incidentes resueltos y entregas aceptadas); el que está en Ejecución, datos parciales; los de Inicio y Planificación, nada. Si un proyecto ya tiene tareas, el seeder no duplica. `DemoProjectSeeder` deja de completar a mano las claves gestionadas. Las migraciones reabren, en proyectos que siguen en Ejecución, las claves completadas a mano.

Si el Superadmin retrocede un proyecto de Ejecución a Planificación (spec 003), las tareas y los registros se conservan con sus ids; la sección vuelve a mostrar el mensaje de "se habilita en Ejecución" y la sincronización no actúa hasta volver.

**Motivo:** mismo patrón que la 006 (R13) y garantiza que las bases locales del equipo reciban los datos sin borrar nada.
