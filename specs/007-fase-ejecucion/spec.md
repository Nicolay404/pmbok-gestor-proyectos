# Especificación de la funcionalidad: Fase de Ejecución

**Rama de la funcionalidad**: `007-fase-ejecucion`

**Creada**: 2026-12-07

**Estado**: Borrador

**Entrada**: En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban con responsable, estado, porcentaje de avance y fechas. Se registran las horas trabajadas y los costos reales por tarea, y los incidentes con su prioridad, responsable y resolución. Los entregables terminados se presentan al cliente, que los acepta o rechaza con un motivo; un entregable rechazado vuelve a trabajo. El avance y los costos reales deben quedar disponibles para medir el desempeño frente a las líneas base.

## Clarifications

### Session 2026-12-07

- Q: ¿Cómo se calcula el costo real (AC) de una tarea? → A: Cada registro de trabajo lleva sus horas y un monto en dinero que escribe quien lo registra. El costo real es la suma de los montos. No hay tarifa por hora ni cambios en el equipo de la spec 006.
- Q: ¿Quién es "el cliente" que acepta o rechaza un entregable? → A: Un interesado registrado del proyecto (spec 004). El gerente registra la decisión eligiendo qué interesado la tomó, como en las aprobaciones de paso. No hay un rol de usuario nuevo.
- Q: ¿Cómo se entrega una spec de este tamaño? → A: Una sola spec con dos entregas: la primera (P1) cubre el tablero Kanban y el registro de horas y costos reales; la segunda (P2) cubre los incidentes y la aceptación del cliente (constitución VIII).
- Q: ¿En qué fases se pueden crear y editar tareas, registros, incidentes y decisiones? → A: En Ejecución y en Seguimiento y control, con el proyecto Activo, porque el trabajo continúa mientras se mide. En Cierre quedan de solo lectura.
- Q: ¿Cuándo se considera completo el entregable "Registro de incidentes"? → A: Cuando todos los incidentes están resueltos y hay al menos uno o el gerente usó "Sin incidentes por ahora", que deja de valer al registrar un incidente nuevo.
- Q: ¿Qué pasa con las tareas de un entregable rechazado? → A: Las tareas "Hechas" vuelven a "En curso" con un avance máximo de 99 %, conservando horas y costos, y el avance se refleja en el valor ganado.
- Q: ¿Qué pasa con un entregable presentado cuando cambian sus tareas? (análisis) → A: Si se cambia el estado, se reabre, se añade o se elimina una de sus tareas, el entregable vuelve a "En trabajo" y se anota el motivo en su historial. Eliminar una tarea de un entregable aceptado se rechaza.
- Q: ¿Cambian los entregables de Ejecución mientras el proyecto está en Seguimiento y control? (análisis) → A: No. Pertenecen a una fase ya superada: se siguen editando las tareas, los registros, los incidentes y las entregas, pero los cuatro entregables conservan su estado.
- Q: ¿Qué cuenta como entregable para la aceptación del cliente? → A: Los paquetes de trabajo y los elementos del backlog que tienen al menos una tarea. Lo que aún no tiene tareas solo genera un aviso, sin bloquear la fase.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Gestionar las tareas en un tablero Kanban (Prioridad: P1)

El gerente convierte el trabajo planificado en tareas y las sigue en un tablero con las columnas "Por hacer", "En curso", "En revisión" y "Hecha". Cada tarea tiene un nombre, una descripción opcional, un responsable (un miembro activo del equipo), un estado, un porcentaje de avance, fechas previstas de inicio y de fin, y, opcionalmente, el vínculo con una actividad del cronograma o con un elemento del backlog. Al crear una tarea desde una actividad o un elemento del backlog, el formulario propone su nombre y sus fechas. El tablero avisa, sin bloquear, de las actividades y los elementos del backlog que aún no tienen tarea. Al guardar la primera tarea, el entregable "Tareas con responsable y avance" queda completo.

**Por qué esta prioridad**: es el trabajo diario de la Ejecución (PMBOK 7, dominio de Trabajo del proyecto y de Equipo) y el avance de las tareas es la base del valor ganado de la spec 008.

**Prueba independiente**: en un proyecto en Ejecución, crear una tarea desde una actividad, asignarla a un miembro, moverla de "Por hacer" a "Hecha" y comprobar que el avance llega a 100 % y que el entregable "Tareas con responsable y avance" queda completo.

**Escenarios de aceptación**:

1. **Dado** un proyecto Activo en Ejecución, **cuando** el gerente crea una tarea eligiendo una actividad del cronograma, **entonces** el formulario propone el nombre y las fechas de la actividad, la tarea queda en "Por hacer" con avance 0 % y el cambio queda en la auditoría.
2. **Dado** una tarea en el tablero, **cuando** el gerente la mueve a otra columna, **entonces** el estado cambia y el avance se ajusta: "Por hacer" vuelve a 0 %, "Hecha" pone 100 % y las demás columnas conservan el avance, con un máximo de 99 %.
3. **Dado** una tarea, **cuando** el gerente cambia su estado desde su formulario o desde un control "Mover a" con el teclado, **entonces** el resultado es el mismo que arrastrando la tarjeta; ninguna acción obliga a arrastrar.
4. **Dado** una tarea que pasa a "En curso" por primera vez, **cuando** se guarda, **entonces** la fecha real de inicio queda registrada con la fecha de ese día; al pasar a "Hecha", queda la fecha real de fin.
5. **Dado** un miembro del equipo dado de baja, **cuando** el gerente asigna una tarea nueva, **entonces** ese miembro no aparece entre los responsables posibles; las tareas que ya tenía se mantienen con su nombre y el tablero las marca como "sin responsable activo" hasta reasignarlas.
6. **Dado** una tarea con horas o costos registrados, **cuando** el gerente intenta eliminarla, **entonces** el sistema lo impide y le indica que debe corregir antes sus registros; lo mismo ocurre si tiene incidentes asociados.
7. **Dado** una actividad o un elemento del backlog sin tareas, **cuando** el gerente abre el tablero, **entonces** ve el aviso con la lista de lo que falta y puede crear la tarea desde ese mismo aviso.
8. **Dado** un proyecto que todavía está en Inicio o en Planificación, **cuando** el gerente abre el tablero, **entonces** ve un mensaje que explica que se habilita al llegar a Ejecución; en Cierre el tablero queda de solo lectura.
9. **Dado** el Superadmin o un gerente de otro proyecto, **cuando** intenta crear o mover una tarea, **entonces** el sistema lo impide; el Superadmin ve el tablero en modo lectura.

---

### Historia 2 - Registrar horas y costos reales (Prioridad: P1)

El gerente registra el trabajo real de cada tarea: la fecha, el miembro que trabajó, las horas, el monto en dinero y una nota opcional. Una tarea muestra sus horas y su costo real acumulados, y el proyecto muestra el total. Los registros se pueden corregir o eliminar, y cada cambio queda en la auditoría. Al guardar el primer registro, el entregable "Registro de horas y costos reales" queda completo. El avance de las tareas y el costo real quedan disponibles, por tarea y por actividad del cronograma, para que la spec 008 los use en el valor ganado.

**Por qué esta prioridad**: el costo real (AC) y el avance son los datos que faltan para medir el desempeño frente a las líneas base (PMBOK 7, dominio de Medición).

**Prueba independiente**: en una tarea, registrar 6 horas con un monto de 120 y otro registro de 2 horas con 40 y comprobar que la tarea muestra 8 horas y 160 de costo real, igual que el total del proyecto.

**Escenarios de aceptación**:

1. **Dado** una tarea de un proyecto en Ejecución, **cuando** el gerente registra la fecha, el miembro, las horas y el monto, **entonces** el registro queda guardado, los acumulados de la tarea y del proyecto se actualizan y el cambio queda en la auditoría.
2. **Dado** un registro, **cuando** el gerente lo corrige o lo elimina, **entonces** los acumulados se recalculan y la auditoría guarda el valor anterior y el nuevo.
3. **Dado** un registro sin horas y sin monto, o con valores negativos, **cuando** el gerente intenta guardarlo, **entonces** el sistema lo rechaza con un mensaje junto al campo; un registro de solo costo (por ejemplo, una licencia) con horas en cero es válido si el monto es mayor que cero.
4. **Dado** un registro con una fecha futura, **cuando** el gerente intenta guardarlo, **entonces** el sistema lo rechaza: solo se registra trabajo ya realizado.
5. **Dado** un miembro dado de baja, **cuando** el gerente registra un trabajo nuevo, **entonces** ese miembro no aparece como quien trabajó, salvo que la fecha del registro sea anterior a su baja.
6. **Dado** tareas vinculadas a actividades del cronograma, **cuando** otra spec consulta el avance y el costo real de una actividad, **entonces** recibe el costo real acumulado y el avance de sus tareas, con sus ids estables.
7. **Dado** el Superadmin o un gerente de otro proyecto, **cuando** intenta registrar horas o costos, **entonces** el sistema lo impide; el Superadmin los ve en modo lectura.

---

### Historia 3 - Registrar y resolver incidentes (Prioridad: P2)

El gerente registra los incidentes que afectan al proyecto: título, descripción, prioridad (baja, media, alta o crítica), responsable (un miembro activo del equipo), fecha de reporte y, opcionalmente, la tarea afectada. Un incidente pasa por los estados "Abierto", "En resolución" y "Resuelto"; para resolverlo hay que escribir cómo se resolvió, y queda la fecha de resolución. Un proyecto sin incidentes puede declararlo con la acción "Sin incidentes por ahora". El entregable "Registro de incidentes" queda completo cuando todos los incidentes están resueltos y hay al menos un incidente o la declaración de que no hay.

**Por qué esta prioridad**: da trazabilidad a los problemas de la Ejecución, pero el tablero y los costos reales funcionan sin él; por eso va en la segunda entrega.

**Prueba independiente**: registrar un incidente de prioridad alta con responsable, pasarlo a "Resuelto" escribiendo su resolución y comprobar que el entregable "Registro de incidentes" queda completo.

**Escenarios de aceptación**:

1. **Dado** un proyecto Activo en Ejecución, **cuando** el gerente registra un incidente con título, prioridad y responsable, **entonces** queda en "Abierto" con la fecha de reporte del día y el cambio queda en la auditoría.
2. **Dado** un incidente abierto, **cuando** el gerente intenta marcarlo como "Resuelto" sin escribir la resolución, **entonces** el sistema lo rechaza indicando que la resolución es obligatoria.
3. **Dado** un incidente resuelto, **cuando** el gerente lo reabre, **entonces** vuelve a "En resolución", conserva su historial en la auditoría y el entregable deja de estar completo.
4. **Dado** que existe al menos un incidente sin resolver, **cuando** el gerente declara "Sin incidentes por ahora", **entonces** el sistema no completa el entregable y le indica cuántos incidentes quedan abiertos.
5. **Dado** un proyecto sin incidentes, **cuando** el gerente usa "Sin incidentes por ahora", **entonces** el entregable queda completo; si luego registra un incidente, la declaración deja de valer y el entregable depende de que se resuelva.
6. **Dado** la lista de incidentes, **cuando** el gerente la filtra por estado o por prioridad, **entonces** ve solo los que cumplen el filtro, con la prioridad indicada con texto y no solo con color.
7. **Dado** el Superadmin o un gerente de otro proyecto, **cuando** intenta registrar o cambiar un incidente, **entonces** el sistema lo impide; el Superadmin los ve en modo lectura.

---

### Historia 4 - Presentar entregables y registrar la aceptación del cliente (Prioridad: P2)

Un entregable es un paquete de trabajo de la EDT o un elemento del backlog que tiene tareas. Cuando todas sus tareas están en "Hecha", el gerente lo presenta al cliente. El cliente lo acepta o lo rechaza: el gerente registra la decisión eligiendo el interesado que la tomó, la fecha y, si es un rechazo, el motivo obligatorio. Al presentar un entregable, el sistema muestra sus criterios de calidad y de aceptación de la planificación. Un entregable rechazado vuelve a "En trabajo": sus tareas terminadas pasan a "En curso" (con avance de 99 % como máximo, conservando horas y costos) y el motivo queda visible. El entregable "Entregables con aceptación del cliente" queda completo cuando hay al menos un entregable y todos están aceptados.

**Por qué esta prioridad**: cierra el ciclo de la Entrega (PMBOK 7, dominio de Entrega), pero necesita el tablero de la historia 1.

**Prueba independiente**: con un entregable cuyas tareas están todas "Hechas", presentarlo, rechazarlo con un motivo y comprobar que vuelve a trabajo; volver a terminarlo, presentarlo y aceptarlo, y comprobar que el entregable "Entregables con aceptación del cliente" queda completo.

**Escenarios de aceptación**:

1. **Dado** un entregable con todas sus tareas en "Hecha", **cuando** el gerente lo presenta, **entonces** queda en "Presentado" con la fecha del día, se muestran sus criterios de calidad y de aceptación y el cambio queda en la auditoría.
2. **Dado** un entregable con alguna tarea sin terminar, **cuando** el gerente intenta presentarlo, **entonces** el sistema lo impide y le indica qué tareas faltan.
3. **Dado** un entregable presentado, **cuando** el gerente registra la aceptación eligiendo al interesado que decidió, **entonces** queda "Aceptado" con esa persona y esa fecha.
4. **Dado** un entregable presentado, **cuando** el gerente registra el rechazo sin motivo, **entonces** el sistema lo rechaza; con motivo, el entregable vuelve a "En trabajo", sus tareas terminadas pasan a "En curso" y el motivo queda en su historial.
5. **Dado** un entregable aceptado, **cuando** el gerente intenta cambiar su tarea a otra columna, **entonces** el sistema lo impide y le indica que el entregable ya fue aceptado.
6. **Dado** que solo se puede elegir como cliente a un interesado registrado del proyecto, **cuando** el gerente abre el formulario de decisión, **entonces** ve la lista de interesados activos con su nombre y su rol.
7. **Dado** un proyecto en Ejecución en el que todos los entregables están aceptados, **cuando** se registra la última aceptación, **entonces** el entregable "Entregables con aceptación del cliente" queda completo; si un entregable vuelve a trabajo, deja de estarlo.
8. **Dado** el Superadmin o un gerente de otro proyecto, **cuando** intenta presentar o decidir un entregable, **entonces** el sistema lo impide; el Superadmin los ve en modo lectura.

---

### Casos límite

- Un miembro del equipo se da de baja con tareas abiertas: sus tareas siguen visibles con su nombre y se marcan como "sin responsable activo" hasta que el gerente las reasigne.
- Dos personas mueven la misma tarjeta casi a la vez: prevalece la última escritura y ambas quedan en la auditoría con el valor anterior y el nuevo.
- Una tarea sin vínculo con una actividad ni con un elemento del backlog: es válida, pero su costo real y su avance no entran en el valor ganado de ninguna actividad y el tablero lo indica.
- Un entregable cuyas tareas se eliminan, se reabren o se añaden después de presentarlo: vuelve a "En trabajo" y se anota el motivo en su historial (FR-025).
- Un entregable sin ninguna tarea: no aparece como entregable presentable; el tablero avisa de los paquetes de trabajo y elementos del backlog sin tareas.
- Un proyecto de demostración que pasó por Ejecución antes de esta spec y tiene los cuatro entregables completados a mano: sus datos de demostración se completan sin duplicarse.
- Un proyecto con 200 tareas: el tablero y las listas se muestran de forma fluida y sin que nada se pierda.
- Un monto muy grande o unas horas fuera de rango: el sistema las rechaza con un mensaje claro junto al campo.
- Un proyecto que pasa a Seguimiento y control: las tareas y los registros siguen editables, pero los cuatro entregables de Ejecución conservan su estado; en Cierre quedan de solo lectura.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El sistema DEBE permitir al gerente asignado crear, editar y eliminar tareas de su proyecto Activo en las fases de Ejecución y de Seguimiento y control, con nombre, descripción opcional, responsable, estado, porcentaje de avance, fechas previstas de inicio y de fin y vínculo opcional con una actividad del cronograma o con un elemento del backlog.
- **FR-002**: El sistema DEBE mostrar las tareas en un tablero con las columnas "Por hacer", "En curso", "En revisión" y "Hecha", y DEBE ofrecer una alternativa sin arrastre para cambiar el estado, con control de teclado y etiquetas.
- **FR-003**: El sistema DEBE mantener coherentes el estado y el avance: "Por hacer" implica 0 %, "Hecha" implica 100 % y "En curso" y "En revisión" admiten de 0 % a 99 %.
- **FR-004**: El sistema DEBE registrar la fecha real de inicio al pasar una tarea a "En curso" por primera vez y la fecha real de fin al pasar a "Hecha".
- **FR-005**: El sistema DEBE permitir como responsable de una tarea solo a miembros activos del equipo de la spec 006. Las tareas de un miembro dado de baja DEBEN conservar su nombre y marcarse "sin responsable activo".
- **FR-006**: El sistema DEBE avisar, sin bloquear, de las actividades y los elementos del backlog sin tareas y permitir crear la tarea desde el aviso, con el nombre y las fechas propuestos.
- **FR-007**: El sistema DEBE impedir eliminar una tarea con horas o costos registrados o con incidentes asociados, indicando qué hacer.
- **FR-008**: El sistema DEBE permitir registrar, corregir y eliminar registros de trabajo por tarea, con fecha, miembro, horas, monto en dinero y nota opcional. Un registro DEBE tener horas o monto mayores que cero, ningún valor negativo, fecha que no sea futura y horas de 0 a 24 por registro, en múltiplos de 0,25.
- **FR-009**: El sistema DEBE calcular las horas y el costo real acumulados por tarea y por proyecto como la suma exacta de los registros, y recalcularlos al corregir o eliminar un registro.
- **FR-010**: El sistema DEBE exponer a otras specs, mediante un servicio de lectura, el avance y el costo real por tarea y por actividad del cronograma, unidos por los ids estables de la spec 006, y el total del proyecto.
- **FR-011**: El sistema DEBE permitir registrar incidentes con título, descripción, prioridad (baja, media, alta, crítica), responsable (miembro activo del equipo), fecha de reporte, tarea afectada opcional y estado ("Abierto", "En resolución", "Resuelto"). Para resolver, DEBE exigir un texto de resolución y registrar la fecha de resolución.
- **FR-012**: El sistema DEBE permitir reabrir un incidente resuelto y DEBE ofrecer la acción "Sin incidentes por ahora", que no vale mientras haya incidentes sin resolver y deja de valer al registrarse uno nuevo.
- **FR-013**: El sistema DEBE permitir filtrar los incidentes por estado y por prioridad, mostrando la prioridad con texto y no solo con color.
- **FR-014**: El sistema DEBE identificar como entregables los paquetes de trabajo de la EDT y los elementos del backlog que tienen tareas, y DEBE permitir presentarlos solo cuando todas sus tareas están en "Hecha".
- **FR-015**: El sistema DEBE permitir registrar la decisión del cliente sobre un entregable presentado: aceptado o rechazado, el interesado activo del proyecto que decidió, la fecha y, en un rechazo, un motivo obligatorio. Al presentarlo, DEBE mostrar sus criterios de calidad y de aceptación de la planificación.
- **FR-016**: El sistema DEBE devolver un entregable rechazado a "En trabajo", pasar sus tareas "Hechas" a "En curso" con un avance máximo de 99 % conservando sus horas y costos, y conservar el historial de decisiones y motivos. Un entregable aceptado DEBE impedir mover sus tareas.
- **FR-017**: El sistema DEBE completar y reabrir los entregables "Tareas con responsable y avance", "Registro de horas y costos reales", "Registro de incidentes" y "Entregables con aceptación del cliente" a partir de sus artefactos, mediante el contrato del motor de fases. Las cuatro claves (`task_board`, `actuals_log`, `issue_log` y `client_acceptance`) DEJAN de completarse a mano, y la tabla de entregables enlaza a cada artefacto.
- **FR-018**: El sistema DEBE completar `task_board` con al menos una tarea, `actuals_log` con al menos un registro, `issue_log` cuando todos los incidentes estén resueltos y exista al menos uno o la declaración "Sin incidentes por ahora", y `client_acceptance` cuando exista al menos un entregable y todos estén aceptados. Cuando una condición deja de cumplirse, el entregable DEBE volver a pendiente. En Seguimiento y control, los cuatro entregables de Ejecución DEBEN conservar su estado aunque se sigan editando sus artefactos.
- **FR-019**: El sistema DEBE ofrecer las secciones de Ejecución en la carpeta del proyecto: antes de Ejecución, con un mensaje de que se habilitan al llegar a esa fase; en Ejecución y en Seguimiento y control, editables; en Cierre, de solo lectura.
- **FR-020**: Solo el gerente asignado al proyecto DEBE poder crear, editar, mover o eliminar tareas, registros, incidentes y decisiones. El Superadmin DEBE tener acceso de lectura. Un gerente de otro proyecto DEBE recibir una denegación sin ver datos. Cada acción DEBE validarse en el servidor con una Policy.
- **FR-021**: El sistema DEBE guardar en la bitácora de auditoría cada creación, cambio, movimiento, eliminación, presentación y decisión, con quién, cuándo y los valores anterior y nuevo.
- **FR-022**: Los datos de demostración DEBEN incluir tareas, registros de horas y costos, incidentes y entregables presentados, aceptados y rechazados para los proyectos que ya pasaron por Ejecución, y tareas y registros parciales para el que está en Ejecución. DEBEN poder aplicarse sobre bases ya sembradas sin duplicarse.
- **FR-023**: El sistema DEBE reabrir, mediante una migración, los entregables de Ejecución que se hubieran completado a mano en proyectos que siguen en Ejecución, para que se completen desde sus artefactos, sin modificar los de proyectos que ya salieron de esa fase.
- **FR-024**: Todas las vistas DEBEN cumplir WCAG 2.2 AA: contraste, foco visible, teclado, etiquetas en los controles, y ningún estado ni prioridad comunicado solo con color. Las vistas DEBEN ser responsive y estar en español.
- **FR-025**: El sistema DEBE devolver un entregable presentado a "En trabajo", anotando el motivo en su historial, cuando se cambia el estado, se reabre, se añade o se elimina una de sus tareas, y DEBE impedir eliminar una tarea de un entregable aceptado.

### Entidades clave

- **Tarea**: unidad de trabajo del proyecto en Ejecución, con nombre, responsable (miembro del equipo, con el nombre copiado), estado, avance, fechas previstas y reales y un vínculo opcional con una actividad o un elemento del backlog por su id.
- **Registro de trabajo**: horas y monto en dinero de una tarea, con fecha, miembro que trabajó y nota. Su suma es el costo real de la tarea.
- **Incidente**: problema del proyecto con prioridad, responsable, estado, fecha de reporte, resolución y tarea afectada opcional.
- **Declaración de "sin incidentes"**: marca del proyecto, con quién y cuándo, que vale mientras no haya incidentes sin resolver.
- **Entregable**: paquete de trabajo o elemento del backlog con tareas, con estado ("En trabajo", "Presentado", "Aceptado") y su historial de presentaciones y decisiones.
- **Decisión del cliente**: aceptación o rechazo de un entregable, con el interesado que decidió, la fecha y el motivo en un rechazo.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un gerente crea una tarea desde una actividad y la lleva de "Por hacer" a "Hecha" en menos de 1 minuto, con el mouse o solo con el teclado.
- **SC-002**: Un gerente registra las horas y el costo de un día de trabajo de una tarea en menos de 1 minuto.
- **SC-003**: El tablero de un proyecto con 200 tareas y las listas de registros se muestran en menos de 2 segundos.
- **SC-004**: En el 100 % de los casos de prueba, las horas y el costo real acumulados coinciden con la suma de los registros, incluido tras corregir o eliminar.
- **SC-005**: El 100 % de las altas, cambios, movimientos, eliminaciones, presentaciones y decisiones quedan en la bitácora con el valor anterior y el nuevo.
- **SC-006**: Todas las operaciones del tablero (crear, mover, editar y eliminar) se pueden completar sin arrastrar.
- **SC-007**: En el 100 % de los casos de prueba, un entregable rechazado vuelve a trabajo con su motivo visible y un entregable con tareas sin terminar no se puede presentar.
- **SC-008**: Un proyecto de demostración en Ejecución, en una base ya sembrada, queda con los cuatro entregables de Ejecución derivados de sus artefactos después de sembrar, sin duplicar datos al repetirlo.

## Supuestos

- **Dependencia de la spec 006:** las tareas leen las actividades, los elementos de alcance y del backlog con su `id` estable, el equipo activo (`TeamService`) y los criterios de calidad (`QualityService`). La spec 007 no escribe en el plan ni en las líneas base: si el trabajo real exige un cambio de alcance, cronograma o costo, se tramita con la spec 008.
- **Dependencia de la spec 004:** el "cliente" es un interesado registrado del proyecto; el gerente registra su decisión, como en las aprobaciones de paso. No se crean usuarios nuevos ni se cambia el modelo de roles.
- **Fases en las que se edita:** las tareas, los registros, los incidentes y las decisiones se editan en Ejecución y en Seguimiento y control (el trabajo continúa mientras se mide), siempre con el proyecto Activo; en Cierre quedan de solo lectura.
- **Costo real:** se escribe en dinero en cada registro. Las horas son un dato propio del registro y no generan costo por sí solas. No hay tarifas por hora.
- **Vínculo de las tareas:** el vínculo con una actividad o con un elemento del backlog es opcional, igual que el de las actividades con el alcance en la spec 006. Sin vínculo, la tarea no alimenta el valor ganado de ninguna actividad.
- **Las tareas de un entregable** son las vinculadas directamente a su elemento del backlog o, en un paquete de trabajo, a las actividades que lo tienen como alcance.
- **Estados fijos:** las columnas del tablero, las prioridades y los estados de incidente son listas fijas y no se configuran.
- **Última escritura:** los registros de la Ejecución no usan control de versión; prevalece la última escritura y la auditoría guarda el historial.
- **Fuera de alcance:** el cálculo de valor ganado, los semáforos y el seguimiento de riesgos (spec 008), las solicitudes de cambio, los informes finales y los KPI del cierre (spec 009), y los widgets del CMI. Esta spec solo deja disponibles el avance y el costo real.
- **Estados demo:** los proyectos de demostración que ya pasaron por Ejecución reciben tareas, registros, incidentes y entregables aceptados; el que está en Ejecución recibe datos parciales.
- **Entrega en dos PR:** PR 1 con las historias 1 y 2 y la gestión de `task_board` y `actuals_log`; PR 2 con las historias 3 y 4 y la gestión de `issue_log` y `client_acceptance`. Hasta el PR 2, esas dos claves se completan a mano.
