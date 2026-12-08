# Feature Specification: Fase de Cierre

**Feature Branch**: `009-fase-cierre`

**Created**: 2026-12-08

**Status**: Draft

**Input**: User description: "Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados y que no quedan solicitudes de cambio pendientes, generar un informe final que compare el resultado real con las líneas base de alcance, cronograma, costo y calidad, y consolidar las lecciones aprendidas. Tras la aprobación del cierre, el proyecto queda archivado en modo de solo lectura, se puede consultar y sus lecciones aprendidas quedan disponibles para otros proyectos del portafolio."

## Clarifications

### Session 2026-12-08

- Q: ¿Los incidentes abiertos bloquean la aprobación del cierre? → A: No, solo se muestran como advertencia en la verificación; el cierre se bloquea únicamente por entregas no aceptadas y solicitudes de cambio pendientes.
- Q: ¿Quién puede consultar la biblioteca de lecciones de proyectos cerrados? → A: Todo usuario autenticado; se comparte solo la lección y su proyecto de origen, sin exponer otros datos del proyecto.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Verificación de condiciones de cierre (Priority: P1)

El gerente de un proyecto que llegó a la fase de Cierre necesita ver, en un solo lugar, si el proyecto cumple las condiciones para cerrarse: todos los entregables aceptados por el cliente, ninguna solicitud de cambio pendiente y ningún incidente abierto bloqueante. Cada condición muestra su estado y, si no se cumple, qué falta y dónde resolverlo.

**Why this priority**: Es la regla central del cierre: un proyecto no puede cerrarse con entregables sin aceptar ni cambios pendientes. Sin esta verificación no hay cierre confiable.

**Independent Test**: Se prueba con un proyecto en fase de Cierre con entregables aceptados y sin cambios pendientes (todas las condiciones en verde) y con variantes que incumplen cada condición por separado, comprobando que el sistema lo indica con el detalle de lo pendiente.

**Acceptance Scenarios**:

1. **Given** un proyecto activo en la fase de Cierre con todas las entregas aceptadas y sin solicitudes de cambio pendientes, **When** el gerente abre la verificación de cierre, **Then** ve cada condición como cumplida y puede continuar con el informe final.
2. **Given** un proyecto con una entrega sin aceptar o rechazada, **When** el gerente abre la verificación, **Then** la condición de entregables aparece como no cumplida, lista las entregas pendientes con enlace a su pantalla de aceptación y el cierre no puede aprobarse.
3. **Given** un proyecto con al menos una solicitud de cambio en estado Pendiente, **When** el gerente abre la verificación, **Then** la condición de cambios aparece como no cumplida con la lista de solicitudes pendientes y el cierre no puede aprobarse.
4. **Given** un proyecto que deja de cumplir una condición después de haberla cumplido (por ejemplo, se registra una nueva solicitud de cambio), **When** se vuelve a consultar, **Then** el estado se recalcula y refleja la situación actual.

---

### User Story 2 - Informe final contra las líneas base (Priority: P1)

El gerente necesita generar un informe final que compare el resultado real del proyecto con sus líneas base de alcance, cronograma, costo y calidad, para evaluar qué tan bien se cumplió lo acordado y documentar las desviaciones finales con una conclusión redactada por el gerente.

**Why this priority**: Es el producto principal de la fase y el insumo de la aprobación del cierre y del portafolio (dominio de Medición).

**Independent Test**: Se prueba sobre un proyecto con líneas base congeladas y datos de ejecución conocidos, verificando cada comparación (planificado frente a real y su desviación) con valores calculados a mano, y que el informe guardado conserva sus cifras aunque los datos cambien después.

**Acceptance Scenarios**:

1. **Given** un proyecto con líneas base congeladas y datos de ejecución, **When** el gerente genera el informe final, **Then** el sistema muestra por cada dimensión (alcance, cronograma, costo, calidad) lo planificado según la línea base vigente, lo real y la desviación, con el estado de cada una.
2. **Given** un informe final generado, **When** el gerente redacta la conclusión y lo guarda, **Then** el informe queda registrado con fecha, autor y cifras congeladas al momento de guardarlo, y se registra en la bitácora de auditoría.
3. **Given** un proyecto sin datos suficientes en alguna dimensión (por ejemplo, sin criterios de calidad), **When** se genera el informe, **Then** esa dimensión muestra un estado "Sin datos" con explicación en español en lugar de un error o un valor engañoso.
4. **Given** un informe final ya guardado, **When** el gerente intenta modificar las cifras, **Then** solo puede generar una nueva versión del informe mientras el cierre no esté aprobado; las versiones anteriores se conservan.

---

### User Story 3 - Consolidación de lecciones aprendidas (Priority: P1)

El gerente necesita revisar las lecciones aprendidas registradas durante el proyecto, completar las que falten y consolidarlas en un conjunto final, para que el conocimiento del proyecto quede ordenado antes de archivarlo.

**Why this priority**: Es parte del dominio de Medición y la razón de que el cierre aporte valor a futuros proyectos.

**Independent Test**: Se prueba con un proyecto con lecciones registradas en Seguimiento y control, verificando que se muestran agrupadas, que se pueden añadir nuevas durante el cierre y que la consolidación queda registrada.

**Acceptance Scenarios**:

1. **Given** un proyecto en Cierre con lecciones aprendidas registradas en fases anteriores, **When** el gerente abre la consolidación, **Then** ve todas las lecciones agrupadas por dominio de desempeño y categoría.
2. **Given** la pantalla de consolidación, **When** el gerente registra una lección nueva con su dominio, categoría, descripción y recomendación, **Then** queda guardada y auditada como parte del mismo conjunto.
3. **Given** un conjunto de lecciones revisado, **When** el gerente confirma la consolidación, **Then** queda registrada con fecha y autor, y se marca como cumplido el entregable correspondiente.
4. **Given** un proyecto sin ninguna lección aprendida, **When** el gerente intenta confirmar la consolidación, **Then** el sistema exige registrar al menos una lección.

---

### User Story 4 - Aprobación del cierre y archivo de solo lectura (Priority: P1)

El gerente, con el aval de un interesado aprobador, aprueba el cierre del proyecto cuando todas las condiciones se cumplen, el informe final está guardado y las lecciones están consolidadas. Tras la aprobación el proyecto pasa a estado Cerrado y queda archivado: se puede consultar por completo, pero no se puede modificar nada.

**Why this priority**: Es el hito que da por terminado el proyecto y protege su historial.

**Independent Test**: Se prueba aprobando el cierre de un proyecto completo y comprobando que cambia a Cerrado, que toda operación de escritura posterior es rechazada y que todas las pantallas de consulta siguen disponibles.

**Acceptance Scenarios**:

1. **Given** un proyecto con condiciones cumplidas, informe final guardado y lecciones consolidadas, **When** el gerente registra la aprobación del cierre con un interesado activo, fecha y comentario, **Then** el proyecto pasa a Cerrado, se conserva quién aprobó y cuándo, y queda en la bitácora de auditoría.
2. **Given** un proyecto al que le falta alguna condición, el informe final o la consolidación, **When** se intenta aprobar el cierre, **Then** el sistema lo impide e indica qué falta.
3. **Given** un proyecto Cerrado, **When** cualquier usuario intenta crear, editar o eliminar información del proyecto (tareas, registros, riesgos, cambios, entregas, etc.), **Then** el sistema rechaza la operación con un mensaje claro de que el proyecto está cerrado.
4. **Given** un proyecto Cerrado, **When** un usuario con acceso lo abre, **Then** puede consultar todas sus fases, líneas base, informe final y lecciones, con una indicación visible de que está archivado en modo de solo lectura.
5. **Given** un cierre rechazado por el interesado, **When** se registra el rechazo con su motivo, **Then** el proyecto permanece en Cierre, el rechazo queda registrado y puede volver a intentarse tras corregir lo señalado.

---

### User Story 5 - Lecciones aprendidas disponibles para otros proyectos (Priority: P2)

El gerente de otro proyecto del portafolio necesita consultar las lecciones aprendidas de proyectos cerrados, filtrándolas por dominio de desempeño, categoría y texto, para aprovechar la experiencia previa al planificar o ejecutar.

**Why this priority**: Es el valor a largo plazo del cierre, pero depende de que las historias anteriores existan.

**Independent Test**: Se prueba con dos proyectos cerrados con lecciones distintas y un tercero activo, verificando que el tercero ve las lecciones de los cerrados según su alcance de acceso y que los filtros funcionan.

**Acceptance Scenarios**:

1. **Given** proyectos cerrados con lecciones consolidadas, **When** un usuario consulta la biblioteca de lecciones, **Then** ve las lecciones con el proyecto de origen, dominio, categoría, descripción y recomendación.
2. **Given** la biblioteca, **When** filtra por dominio, categoría o texto, **Then** solo ve las lecciones que coinciden.
3. **Given** un proyecto aún no cerrado, **When** se consulta la biblioteca, **Then** sus lecciones no aparecen para otros proyectos hasta que se apruebe su cierre.
4. **Given** un usuario sin acceso a un proyecto cerrado, **When** consulta la biblioteca, **Then** no se le expone información del proyecto más allá de lo definido como compartible (la lección en sí).

---

### User Story 6 - Seguridad, aislamiento por proyecto y auditoría (Priority: P1)

El sistema debe respetar el aislamiento por proyecto y el mínimo privilegio en toda la fase de Cierre y dejar traza de cada acción relevante.

**Why this priority**: Es un principio constitucional transversal y el cierre es irreversible.

**Independent Test**: Se prueba con usuarios sin acceso al proyecto, con acceso de solo lectura y con rol de gestión, verificando permisos en cada pantalla y acción, y que cada acción de cierre queda en la bitácora.

**Acceptance Scenarios**:

1. **Given** un usuario sin acceso al proyecto, **When** intenta abrir cualquier pantalla de Cierre, **Then** recibe el mismo resultado que un recurso inexistente.
2. **Given** un proyecto que no está en la fase de Cierre, **When** se intenta guardar un informe, consolidar lecciones o aprobar el cierre, **Then** el sistema lo rechaza.
3. **Given** cualquier acción de cierre (informe guardado, consolidación, aprobación o rechazo), **When** se completa, **Then** la bitácora registra quién, cuándo y qué.

---

### Edge Cases

- **Proyecto sin líneas base congeladas**: no debería llegar a Cierre; si ocurre, el informe muestra estado vacío explicando el motivo y el cierre no puede aprobarse.
- **Entregas rechazadas**: una entrega rechazada cuenta como no aceptada y bloquea el cierre hasta que se corrija y se acepte.
- **Incidentes abiertos**: se informan en la verificación; solo advierten y no bloquean el cierre.
- **Cambio en las condiciones después de guardar el informe**: el informe guardado conserva sus cifras, pero la aprobación exige que las condiciones se cumplan en el momento de aprobar.
- **Aprobación concurrente**: si dos usuarios intentan aprobar el cierre a la vez, solo una aprobación prevalece y la otra recibe un mensaje claro.
- **Retroceso desde Cierre**: mientras el proyecto no esté Cerrado, los registros del informe y la consolidación se conservan intactos si el proyecto vuelve a una fase anterior.
- **Proyecto Cerrado y reapertura**: el sistema no ofrece reapertura; cualquier reapertura queda fuera de alcance (ver asunciones).
- **Presupuesto cero o sin tareas**: las comparaciones no producen errores; muestran "Sin datos" cuando no son calculables.

## Requirements *(mandatory)*

### Functional Requirements

#### Verificación de condiciones

- **FR-001**: El sistema DEBE mostrar, para un proyecto en la fase de Cierre, el estado de cada condición de cierre: entregas aceptadas, solicitudes de cambio pendientes y entregables obligatorios de la fase.
- **FR-002**: Cuando una condición no se cumple, el sistema DEBE listar los elementos pendientes con un enlace a la pantalla donde se resuelven.
- **FR-003**: El estado de las condiciones DEBE recalcularse en cada consulta a partir de los datos vigentes, sin depender de valores guardados.

#### Informe final

- **FR-004**: El sistema DEBE generar un informe final que compare, para alcance, cronograma, costo y calidad, lo planificado según la línea base vigente con el resultado real y su desviación.
- **FR-005**: El informe DEBE incluir los indicadores finales de valor ganado calculados a la fecha de cierre, usando el cálculo ya existente de Seguimiento y control.
- **FR-006**: El informe DEBE permitir al gerente registrar una conclusión redactada y guardarlo con fecha y autor.
- **FR-007**: Al guardarse, el informe DEBE conservar las cifras vigentes en ese momento; guardar de nuevo genera una nueva versión y las anteriores se conservan.
- **FR-008**: Las dimensiones sin datos suficientes DEBEN mostrarse como "Sin datos" con una explicación, sin errores.

#### Lecciones aprendidas

- **FR-009**: El sistema DEBE mostrar las lecciones aprendidas del proyecto agrupadas por dominio de desempeño y categoría y permitir registrar nuevas durante el cierre.
- **FR-010**: El gerente DEBE poder confirmar la consolidación, que exige al menos una lección y queda registrada con fecha y autor.
- **FR-011**: Las lecciones de un proyecto DEBEN ser visibles para otros proyectos solo después de la aprobación de su cierre.

#### Aprobación, archivo y solo lectura

- **FR-012**: El sistema DEBE permitir aprobar o rechazar el cierre registrando un interesado activo del proyecto como aprobador, la fecha y un comentario, reutilizando el mecanismo de aprobaciones por fase existente.
- **FR-013**: El sistema NO DEBE permitir aprobar el cierre si alguna condición no se cumple, si no existe un informe final guardado o si la consolidación de lecciones no fue confirmada.
- **FR-014**: Al aprobarse el cierre, el proyecto DEBE pasar a estado Cerrado conservando quién aprobó y cuándo.
- **FR-015**: Un proyecto Cerrado DEBE rechazar toda operación de creación, edición o eliminación, en todas las fases, con un mensaje claro en español.
- **FR-016**: Un proyecto Cerrado DEBE seguir siendo consultable por los usuarios con acceso y mostrar una indicación visible de modo de solo lectura.

#### Biblioteca de lecciones

- **FR-017**: El sistema DEBE ofrecer una consulta de lecciones aprendidas de proyectos cerrados con filtros por dominio, categoría y texto.
- **FR-018**: La consulta DEBE respetar los permisos de acceso: expone la lección y su proyecto de origen, sin exponer otros datos de proyectos a los que el usuario no tiene acceso.

#### Integración, seguridad y auditoría

- **FR-019**: Las pantallas y acciones de Cierre DEBEN estar disponibles solo con el proyecto Activo y en la fase de Cierre, con excepción de la consulta, que sigue disponible tras el cierre.
- **FR-020**: Toda acción de la fase (informe, consolidación, aprobación, rechazo) DEBE registrarse en la bitácora de auditoría.
- **FR-021**: Los entregables obligatorios de la fase de Cierre DEBEN completarse automáticamente según el avance real (informe final guardado, lecciones consolidadas).
- **FR-022**: El sistema DEBE proveer datos de demostración que permitan recorrer el cierre completo.
- **FR-023**: Las pantallas DEBEN cumplir el sistema de diseño y la accesibilidad definidos en el proyecto, sin comunicar estados solo con color.

### Key Entities *(include if feature involves data)*

- **Informe final de cierre**: versión numerada del informe de un proyecto, con las comparaciones planificado, real y desviación por dimensión, los indicadores de valor ganado finales, la conclusión del gerente, el autor y la fecha.
- **Consolidación de lecciones**: registro de que las lecciones del proyecto fueron revisadas y confirmadas, con autor, fecha y cantidad de lecciones.
- **Aprobación de cierre**: decisión del interesado sobre el cierre (aprobada o rechazada), con fecha, comentario y quién la cargó; es la aprobación de la fase de Cierre del motor de fases existente.
- **Lección aprendida**: registro ya existente (dominio, categoría, descripción, recomendación); se reutiliza y se consulta entre proyectos cerrados.
- **Proyecto**: pasa al estado Cerrado y se vuelve de solo lectura.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El gerente puede saber en menos de 1 minuto desde que abre la verificación si el proyecto puede cerrarse y qué le falta.
- **SC-002**: En el 100 % de los intentos de cierre con entregas sin aceptar o cambios pendientes, el sistema impide la aprobación e indica qué falta.
- **SC-003**: Las cifras del informe final coinciden con cálculos de referencia en el 100 % de los casos de prueba, incluidos los bordes sin datos.
- **SC-004**: En un proyecto Cerrado, el 100 % de las operaciones de escritura son rechazadas y el 100 % de las pantallas de consulta siguen disponibles.
- **SC-005**: Un gerente encuentra una lección relevante de otros proyectos cerrados en menos de 2 minutos usando los filtros.
- **SC-006**: Todas las acciones de cierre quedan en la bitácora con autor y fecha.
- **SC-007**: Las pantallas de Cierre cumplen la accesibilidad WCAG 2.2 AA en las pruebas automáticas y manuales del proyecto.

## Assumptions

- La fase de Cierre se alcanza ya desde el motor de fases existente (spec 003); esta spec añade su contenido, las condiciones y el archivo, no el motor.
- La aprobación del cierre reutiliza el registro de aprobaciones por interesado (ADR-002 y spec 003); el proyecto pasa a Cerrado al aprobarse.
- El cálculo de valor ganado, las solicitudes de cambio y las lecciones aprendidas vienen de la spec 008; las entregas, incidentes y avance vienen de la spec 007.
- Los incidentes abiertos se informan en la verificación como advertencia y no bloquean el cierre; la regla de bloqueo es solo para entregas no aceptadas y cambios pendientes (confirmado en la aclaración).
- La calidad se compara con los criterios de calidad definidos en Planificación y su cumplimiento registrado en Ejecución; la forma exacta de medirlo se define en el plan.
- Las lecciones de un proyecto cerrado son visibles para todo usuario autenticado; se comparte solo la lección y su proyecto de origen (confirmado en la aclaración).
- La reapertura de un proyecto cerrado queda fuera de alcance de esta spec.
- Que el proyecto cerrado cuente en el CMI del portafolio es parte de la spec 010; aquí solo se garantiza que sus datos permanecen consultables.
