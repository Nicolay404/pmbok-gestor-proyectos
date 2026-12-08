# Feature Specification: Seguimiento, control y cambios

**Feature Branch**: `008-seguimiento-control`

**Created**: 2026-12-08

**Status**: Draft

**Input**: User description: "Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado (valor planificado, valor ganado, costo real, variaciones, índices de desempeño de costo y cronograma y estimaciones a la conclusión) en una fecha de corte, con semáforos según umbrales. Cualquier cambio en alcance, cronograma o costo debe tramitarse como una solicitud de cambio con descripción, justificación y análisis de impacto; al aprobarse genera una nueva versión de la línea base y se conserva el historial de versiones. El gerente también actualiza el estado de los riesgos y registra lecciones aprendidas a medida que surgen."

## Clarifications

### Session 2026-12-08

- Q: ¿Cómo se registra quién aprueba o rechaza una solicitud de cambio dado que el sistema solo tiene roles Superadmin y Administrador? → A: Siguiendo ADR-002 (D1), las decisiones formales de solicitudes de cambio se registran como evidencia por el gerente asignado, seleccionando un interesado activo del proyecto como aprobador, junto con la fecha de decisión, el comentario y un adjunto opcional; el sistema registra además qué usuario cargó la decisión y cuándo.
- Q: ¿Cómo se calculan PV, EV y AC a una fecha de corte concreta a partir de las líneas base y la ejecución existentes? → A: BAC es la suma del presupuesto de la línea base de costo vigente; PV prorratea linealmente el presupuesto de cada actividad de la línea base de cronograma vigente según los días transcurridos hasta la fecha de corte (0 % antes del inicio, 100 % desde el fin y en hitos 100 % desde su fecha); EV suma para cada actividad su presupuesto planificado multiplicado por el porcentaje real de avance de sus tareas vinculadas; AC suma los costos reales registrados en el proyecto con fecha igual o anterior a la fecha de corte (incluidas tareas no vinculadas a actividad).
- Q: ¿Qué umbrales determinan los semáforos de desempeño de CPI y SPI? → A: Umbrales predeterminados PMBOK centralizados para reutilización futura en el CMI completo (spec 010): Verde ("En curso") si el índice es >= 0,95; Ámbar ("En riesgo") si está entre 0,85 y 0,9499; Rojo ("Crítico") si es < 0,85; e informativo ("Sin datos") cuando el divisor es cero y el índice no es calculable.
- Q: ¿Cómo se completan automáticamente los tres entregables obligatorios de la fase de Seguimiento y control (`earned_value_report`, `change_log` y `risk_followup`)? → A: `earned_value_report` se completa al guardar al menos un corte formal de valor ganado; `change_log` se completa cuando no quedan solicitudes de cambio pendientes y existe al menos una solicitud decidida o una declaración explícita de "Sin solicitudes de cambio pendientes"; `risk_followup` se completa cuando existe al menos un registro de seguimiento sobre un riesgo del proyecto y al menos una lección aprendida registrada.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Seguimiento mediante valor ganado (EVM) a una fecha de corte (Priority: P1)

El gerente de proyecto necesita consultar y guardar el desempeño de su proyecto frente a sus líneas base vigentes de cronograma y costo en una fecha de corte concreta, viendo los 10 indicadores de valor ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC), el presupuesto total (BAC) y el desglose por actividad para tomar decisiones basadas en datos del dominio de desempeño de Medición (PMBOK 7).

**Why this priority**: Es el núcleo cuantitativo de la fase de Seguimiento y control y provee los cálculos verificados que también consumirán el cierre (spec 009) y el CMI completo (spec 010).

**Independent Test**: Se puede probar de forma independiente sobre un proyecto con líneas base de cronograma y costo congeladas y datos reales de ejecución (tareas y registros de trabajo), verificando los 10 valores EVM contra casos numéricos conocidos en fechas de corte antes del inicio, a mitad del cronograma, al final y con bordes de división por cero.

**Acceptance Scenarios**:

1. **Given** un proyecto activo con líneas base de cronograma y costo congeladas, tareas con avance registrado y registros de trabajo con costos reales en distintas fechas, **When** el gerente consulta el informe de valor ganado para una fecha de corte dada, **Then** el sistema calcula y muestra BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC coincidiendo exactamente con las fórmulas estándar y considerando solo los costos reales hasta la fecha de corte.
2. **Given** un proyecto donde aún no existen costos reales (AC = 0) o donde la fecha de corte es anterior al inicio de todas las actividades (PV = 0), **When** el gerente consulta el valor ganado, **Then** el sistema evita errores de división por cero, muestra "Sin datos" en los índices o estimaciones no calculables (CPI, SPI, EAC, ETC, VAC según corresponda) y explica el motivo en español.
3. **Given** un proyecto activo en la fase de Seguimiento y control con líneas base congeladas, **When** el gerente guarda un corte formal de valor ganado con la fecha de corte y un comentario de análisis, **Then** el corte queda persistido en el historial de mediciones, se registra en la bitácora de auditoría y se marca como completo el entregable obligatorio "Informe de valor ganado".
4. **Given** un proyecto que todavía no tiene líneas base congeladas, **When** el usuario abre la sección de valor ganado, **Then** el sistema muestra un estado vacío claro indicando que se requieren las líneas base congeladas de Planificación para calcular el valor ganado.

---

### User Story 2 - Semáforos de desempeño frente a la línea base (Priority: P1)

El gerente y la PMO necesitan identificar de un vistazo si el proyecto está en curso, en riesgo o en estado crítico respecto a costo (CPI) y cronograma (SPI), sin depender únicamente del color y con los umbrales visibles.

**Why this priority**: Traduce los índices numéricos de EVM en señales accionables y coherentes con el sistema de diseño y la accesibilidad WCAG 2.2 AA.

**Independent Test**: Se puede probar de forma independiente validando que valores de CPI y SPI por encima, dentro y por debajo de los umbrales predeterminados (0,95 y 0,85) producen la etiqueta, el icono y el estado esperado, así como el estado general combinado y el caso sin datos.

**Acceptance Scenarios**:

1. **Given** un cálculo de valor ganado con CPI >= 0,95 y SPI >= 0,95, **When** se evalúan los semáforos, **Then** ambos indicadores y la salud general de desempeño muestran estado Verde con la etiqueta "En curso" e icono de verificación.
2. **Given** un cálculo con CPI = 0,90 y SPI = 1,02, **When** se evalúan los semáforos, **Then** CPI muestra estado Ámbar ("En riesgo"), SPI muestra Verde ("En curso") y la salud general adopta Ámbar ("En riesgo").
3. **Given** un cálculo con SPI = 0,80 o CPI = 0,78, **When** se evalúan los semáforos, **Then** el indicador afectado y la salud general muestran estado Rojo ("Crítico") con icono de alerta y texto explícito.
4. **Given** un cálculo donde CPI o SPI no son calculables por divisor cero, **When** se muestra el panel de semáforos, **Then** ese indicador muestra un estado neutro "Sin datos" sin generar falsas alarmas rojas.

---

### User Story 3 - Control integrado de cambios y versionado de líneas base (Priority: P1)

El gerente necesita tramitar cualquier ajuste al alcance, cronograma o presupuesto aprobado mediante una solicitud formal de cambio con descripción, justificación, análisis de impacto y propuesta concreta de modificación. Al aprobarse con evidencia de un interesado, el sistema genera una nueva versión de la línea base afectada y conserva intacto todo el historial de versiones anteriores; al rechazarse, las líneas base no se alteran.

**Why this priority**: Garantiza el principio constitucional III (las líneas base nunca se editan directamente, solo mediante solicitudes de cambio aprobadas con trazabilidad) y cumple el contrato pendiente con la spec 006 (ADR-006).

**Independent Test**: Se puede probar creando una solicitud de cambio sobre un proyecto con línea base v1, verificando que al rechazarla la línea base permanece en v1, y que al aprobarla otra solicitud se crea la versión v2 en el historial, se conserva v1 sin cambios, el plan vigente refleja el ajuste, el EVM recalcula sobre v2 y todo queda en la bitácora de auditoría.

**Acceptance Scenarios**:

1. **Given** un proyecto activo con líneas base congeladas, **When** el gerente registra una solicitud de cambio con título, descripción, justificación, análisis de impacto (alcance, cronograma y costo) y los ajustes propuestos sobre una o más líneas base, **Then** la solicitud queda registrada en estado "Pendiente" con un código correlativo por proyecto, queda en auditoría y las líneas base vigentes no cambian todavía.
2. **Given** una solicitud de cambio en estado "Pendiente", **When** el gerente registra su aprobación seleccionando un interesado activo aprobador, la fecha de decisión y un comentario (y adjunto opcional), **Then** la solicitud pasa a "Aprobada", se aplica el ajuste al plan vigente, se genera una nueva versión (`n + 1`) por cada línea base afectada vinculada a la solicitud, se conservan todas las versiones anteriores intactas y la acción queda registrada en la bitácora de auditoría.
3. **Given** una solicitud de cambio en estado "Pendiente", **When** el gerente registra su rechazo con interesado aprobador, fecha y motivo obligatorio, **Then** la solicitud pasa a "Rechazada", se conserva quién y cuándo decidió, y ninguna línea base ni el plan vigente se modifican.
4. **Given** una solicitud de cambio ya "Aprobada" o "Rechazada", **When** alguien intenta modificarla o decidirla nuevamente, **Then** el sistema rechaza la operación preservando la inmutabilidad del registro.
5. **Given** un proyecto con varias versiones de línea base, **When** el gerente o el Superadmin consulta el historial de versiones, **Then** ve todas las versiones ordenadas de la más reciente a la inicial, con su fecha de congelación, quién aprobó y el enlace o referencia a la solicitud de cambio (o aprobación de Planificación) que la originó.
6. **Given** un proyecto activo en Seguimiento y control sin solicitudes de cambio pendientes y con al menos una solicitud decidida o una declaración "Sin solicitudes de cambio pendientes", **When** se sincronizan los entregables de fase, **Then** el entregable obligatorio "Registro de solicitudes de cambio" se marca como completo; si se registra una nueva solicitud pendiente, vuelve a estado pendiente hasta decidirse.

---

### User Story 4 - Seguimiento de riesgos del proyecto (Priority: P2)

El gerente necesita hacer seguimiento continuo de los riesgos registrados en la planificación (dominio de desempeño de Incertidumbre, PMBOK 7): actualizar su estado, documentar disparadores, registrar cuando un riesgo se materializa (con fecha y acciones tomadas) y revisar el historial de seguimiento sin duplicar el registro de riesgos.

**Why this priority**: Permite cerrar el ciclo de gestión de riesgos entre Planificación y Seguimiento, manteniendo una única fuente de verdad reutilizable por el CMI completo (spec 010) y el cierre (spec 009).

**Independent Test**: Se puede probar sobre un proyecto que ya tiene riesgos creados en Planificación, registrando actualizaciones de estado, disparadores y la materialización de un riesgo, comprobando que el riesgo original conserva su identidad, recalcula severidad si cambian probabilidad o impacto, conserva el historial de seguimientos y registra auditoría.

**Acceptance Scenarios**:

1. **Given** un proyecto con riesgos registrados en Planificación, **When** el gerente accede al seguimiento de riesgos, **Then** visualiza todos los riesgos existentes con su severidad, nivel, estrategia, responsable, estado actual (por defecto "Identificado"), disparadores y marca de materialización.
2. **Given** un riesgo activo del proyecto, **When** el gerente registra una actualización de seguimiento cambiando su estado (Identificado, En seguimiento, Mitigado, Materializado o Cerrado), documentando disparadores y notas (y opcionalmente reevaluando probabilidad e impacto), **Then** el riesgo se actualiza con su nuevo estado y severidad, añade una entrada al historial de seguimientos con fecha y usuario, y se audita el cambio.
3. **Given** un riesgo que se materializa, **When** el gerente lo marca con estado "Materializado", **Then** el sistema exige la fecha de materialización y la descripción del impacto o acción de respuesta ejecutada, destacando visualmente el riesgo materializado con etiqueta e icono.

---

### User Story 5 - Registro de lecciones aprendidas en curso (Priority: P2)

El gerente necesita registrar y consultar lecciones aprendidas del proyecto a medida que surgen durante el seguimiento y control, clasificándolas por dominio de desempeño PMBOK 7, fase y tipo (práctica positiva u oportunidad de mejora), conservando su relación con el proyecto para su consolidación en Cierre (spec 009) y medición en CMI (spec 010).

**Why this priority**: Asegura la captura oportuna del aprendizaje organizacional exigida por PMBOK 7 y por los criterios de la fase de Seguimiento y control.

**Independent Test**: Se puede probar creando, editando y eliminando lecciones aprendidas en un proyecto activo, filtrándolas por dominio o tipo, comprobando su auditoría y verificando que junto con el seguimiento de riesgos completa el entregable obligatorio "Seguimiento de riesgos y lecciones".

**Acceptance Scenarios**:

1. **Given** un proyecto activo, **When** el gerente registra una lección aprendida con título, dominio de desempeño PMBOK 7, fase, tipo (lo que funcionó bien u oportunidad de mejora), situación observada, recomendación y fecha, **Then** la lección queda guardada vinculada al proyecto y se registra en la bitácora de auditoría.
2. **Given** varias lecciones aprendidas registradas en un proyecto, **When** el gerente o el Superadmin filtra por dominio PMBOK 7 o por tipo, **Then** la lista muestra solo las lecciones coincidentes manteniendo el conteo total visible.
3. **Given** un proyecto activo en Seguimiento y control con al menos un seguimiento de riesgo registrado y al menos una lección aprendida registrada, **When** se sincronizan los entregables, **Then** el entregable obligatorio "Seguimiento de riesgos y lecciones" queda completo.

---

### User Story 6 - Seguridad, aislamiento por proyecto y auditoría (Priority: P1)

El sistema debe garantizar que cada Administrador (gerente) solo vea y gestione el seguimiento, las solicitudes de cambio, los riesgos y las lecciones aprendidas de sus proyectos asignados, que el Superadmin (PMO) pueda consultar cualquier proyecto en modo solo lectura sin mutarlo, y que toda acción relevante quede en la bitácora de auditoría.

**Why this priority**: El aislamiento por proyecto y la trazabilidad son principios constitucionales no negociables (II y III) y criterios de aceptación obligatorios del proyecto.

**Independent Test**: Se puede probar verificando respuestas de acceso denegado (403) cuando un gerente intenta leer o escribir en cualquier ruta de seguimiento de un proyecto ajeno, acceso denegado (403) cuando el Superadmin intenta mutar datos de seguimiento, acceso no encontrado (404) cuando se combina un recurso hijo con un proyecto distinto, modo solo lectura en proyectos no activos y presencia de entradas en la bitácora tras cada operación.

**Acceptance Scenarios**:

1. **Given** un Administrador autenticado y un proyecto asignado a otro gerente, **When** intenta ver o enviar formularios en valor ganado, solicitudes de cambio, seguimiento de riesgos o lecciones de ese proyecto ajeno, **Then** el sistema rechaza todas las solicitudes con acceso denegado (HTTP 403 en español).
2. **Given** un Superadmin autenticado, **When** consulta valor ganado, solicitudes de cambio, historial de líneas base, seguimiento de riesgos y lecciones aprendidas de cualquier proyecto, **Then** puede ver toda la información en modo lectura, pero recibe acceso denegado (HTTP 403) si intenta guardar cortes, crear o decidir cambios, registrar seguimientos o crear/editar lecciones.
3. **Given** un proyecto en estado En pausa, Cerrado o Cancelado, **When** su gerente asignado abre las pantallas de seguimiento, **Then** puede consultar toda la información histórica pero los formularios de escritura están deshabilitados y cualquier envío directo es rechazado.
4. **Given** una solicitud de cambio o una lección aprendida perteneciente al proyecto A, **When** un usuario intenta acceder o modificarla usando la URL del proyecto B, **Then** el sistema responde con recurso no encontrado (HTTP 404).

---

### Edge Cases

- **División por cero en EVM**: cuando `PV = 0` (fecha de corte anterior al inicio planificado), `SPI` es no calculable (`null`). Cuando `AC = 0` (sin costos reales hasta la fecha de corte), `CPI`, `EAC`, `ETC` y `VAC` son no calculables (`null`). Cuando `EV = 0` y `AC > 0`, `CPI = 0` y `EAC`, `ETC` y `VAC` son no calculables (`null`, ya que `BAC / 0` es indefinido).
- **Actividades hito (`start == end`) con presupuesto**: si la fecha de corte es anterior a la fecha del hito, el porcentaje planificado es 0 %; si es igual o posterior, es 100 %.
- **Tareas sin actividad vinculada**: sus costos reales (`work_logs` hasta la fecha de corte) siempre se suman en `AC` y se muestran aparte en el desglose para que el gerente vea el costo no asignado a actividad; no inflan `EV` artificialmente.
- **Múltiples partidas presupuestarias para una misma actividad**: se suman para obtener el presupuesto planificado (`BAC_actividad`) de esa actividad antes de calcular su `PV` y su `EV`.
- **Cambio aprobado concurrente sobre el plan**: la aplicación del cambio aprobado usa control optimista de versión sobre el plan congelado; si ocurre un conflicto concurrente, se rechaza de forma segura sin corromper `plan_baselines` ni `project_plans`.
- **Validaciones de integridad al proponer cambios**:
  - En cronograma, un cambio que deje fecha de fin anterior al inicio o introduzca dependencias inválidas/cíclicas es rechazado antes de crear la nueva versión.
  - En costo, un monto <= 0 o una actividad inexistente es rechazado.
  - En alcance, un elemento de tipo no permitido por el enfoque del proyecto es rechazado.
- **Proyecto con líneas base aún no congeladas**: las pantallas de valor ganado y solicitudes de cambio informan con claridad que el proyecto debe aprobar y congelar primero su planificación; no permiten crear solicitudes de cambio sin líneas base congeladas.
- **Riesgos heredados de Planificación (sin campos de seguimiento)**: se muestran automáticamente con estado "Identificado", sin disparadores ni historial previo, y sin requerir migración destructiva de documentos existentes.
- **Proyecto que retrocede desde Seguimiento y control**: los registros históricos (cortes EVM, solicitudes de cambio, seguimientos y lecciones) se conservan intactos; la sincronización automática de entregables de Seguimiento solo actúa mientras el proyecto está Activo en la fase de Seguimiento y control.

## Requirements *(mandatory)*

### Functional Requirements

#### Valor ganado (EVM) y semáforos

- **FR-001**: El sistema DEBE calcular para un proyecto con líneas base congeladas y una fecha de corte dada (por defecto la fecha actual) los indicadores: BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC.
- **FR-002**: El cálculo de PV DEBE obtenerse a partir de las partidas de la línea base de costo vigente cruzadas con las fechas de la línea base de cronograma vigente mediante el identificador de actividad, prorrateando linealmente cada actividad según los días calendario transcurridos entre su inicio y su fin inclusive hasta la fecha de corte (0 % antes del inicio, 100 % desde el fin en adelante; hitos 0 % antes de su fecha y 100 % desde su fecha).
- **FR-003**: El cálculo de EV DEBE multiplicar el presupuesto planificado vigente de cada actividad por el porcentaje real de avance de las tareas vinculadas a dicha actividad (proveniente del servicio de avance de Ejecución; 0 % si la actividad no tiene tareas vinculadas).
- **FR-004**: El cálculo de AC DEBE sumar los costos reales registrados en los registros de trabajo del proyecto cuya fecha de trabajo sea igual o anterior a la fecha de corte, incluyendo las tareas sin vínculo a actividad.
- **FR-005**: Las fórmulas derivadas DEBEN cumplir exactamente: `CV = EV - AC`, `SV = EV - PV`, `CPI = EV / AC` (nulo si `AC = 0`), `SPI = EV / PV` (nulo si `PV = 0`), `EAC = BAC / CPI` (nulo si `CPI` es nulo o `<= 0`), `ETC = EAC - AC` (nulo si `EAC` es nulo) y `VAC = BAC - EAC` (nulo si `EAC` es nulo).
- **FR-006**: El sistema DEBE evaluar un semáforo de desempeño para CPI, para SPI y un semáforo general combinado usando los umbrales predeterminados centralizados: Verde ("En curso") si `>= 0,95`, Ámbar ("En riesgo") si `>= 0,85` y `< 0,95`, Rojo ("Crítico") si `< 0,85`, y estado neutro ("Sin datos") si el índice no es calculable. Ningún semáforo debe comunicarse solo con color.
- **FR-007**: El gerente asignado (con el proyecto Activo y con líneas base congeladas) DEBE poder guardar cortes formales de valor ganado (fecha de corte, nota de análisis, valores calculados y versión de líneas base consultadas) que se conservan en un historial cronológico auditable.
- **FR-008**: La vista de valor ganado DEBE mostrar el resumen de los 10 indicadores, sus semáforos con leyenda de umbrales, el desglose por actividad (BAC, PV, avance %, EV, AC) y los cortes históricos guardados.

#### Solicitudes de cambio y versionado de líneas base

- **FR-009**: El gerente asignado (con el proyecto Activo y con líneas base congeladas) DEBE poder crear solicitudes de cambio indicando: título, descripción, justificación, tipo(s) de línea base afectada (`scope`, `schedule` o `cost`), análisis de impacto en alcance, análisis de impacto en cronograma, análisis de impacto en costo y el conjunto estructurado de modificaciones propuestas sobre la(s) línea(s) base afectada(s).
- **FR-010**: Toda solicitud de cambio nueva DEBE recibir un código correlativo único dentro del proyecto (por ejemplo `SC-001`, `SC-002`), iniciar en estado "Pendiente" y no modificar ninguna línea base ni el plan vigente mientras permanezca pendiente.
- **FR-011**: El gerente asignado DEBE poder registrar la decisión sobre una solicitud de cambio pendiente ("Aprobada" o "Rechazada"), indicando un interesado activo del proyecto como aprobador, la fecha de decisión, un comentario (obligatorio al rechazar) y un adjunto de evidencia opcional (validado por tipo y tamaño, descargable solo con autorización de lectura del proyecto).
- **FR-012**: Al aprobarse una solicitud de cambio, el sistema DEBE aplicar las modificaciones estructuradas al plan vigente respetando las reglas de integridad de alcance, cronograma y presupuesto, generar una nueva versión (`n + 1`) de cada línea base afectada conservando intactas todas las versiones anteriores (`1..n`), registrar en la nueva versión la referencia a la solicitud aprobada y guardar en la solicitud las versiones generadas.
- **FR-013**: Al rechazarse una solicitud de cambio, el sistema DEBE conservar intactas las líneas base y el plan vigente, dejando trazabilidad de quién decidió, cuándo y el motivo del rechazo.
- **FR-014**: Una solicitud de cambio ya decidida ("Aprobada" o "Rechazada") NO DEBE poder editarse ni volver a decidirse. Las líneas base congeladas NO DEBEN poder modificarse directamente fuera del flujo de solicitudes de cambio aprobadas.
- **FR-015**: El sistema DEBE permitir consultar el historial completo de versiones de las líneas base de alcance, cronograma y costo, diferenciando la versión vigente de las versiones anteriores y mostrando su origen (aprobación de Planificación o solicitud de cambio aprobada).
- **FR-016**: El gerente asignado DEBE poder registrar o retirar una declaración de "Sin solicitudes de cambio pendientes" cuando no existan solicitudes pendientes ni decididas, para poder completar el entregable de control de cambios si el proyecto no requirió cambios.

#### Seguimiento de riesgos

- **FR-017**: El sistema DEBE reutilizar el registro de riesgos existente del proyecto sin duplicar documentos, añadiendo seguimiento de estado (`identified`, `monitoring`, `mitigated`, `materialized`, `closed`), disparadores, datos de materialización (fecha y notas obligatorias cuando el estado es `materialized`) e historial de revisiones.
- **FR-018**: El gerente asignado (con el proyecto Activo) DEBE poder registrar actualizaciones de seguimiento sobre cualquier riesgo del proyecto, pudiendo actualizar estado, disparadores, notas de revisión y, opcionalmente, reevaluar probabilidad e impacto (recalculando severidad).

#### Lecciones aprendidas en curso

- **FR-019**: El gerente asignado (con el proyecto Activo) DEBE poder registrar, editar y eliminar lecciones aprendidas del proyecto indicando: título, dominio de desempeño PMBOK 7, fase, tipo (práctica positiva u oportunidad de mejora), situación, recomendación y fecha de registro.
- **FR-020**: El sistema DEBE permitir consultar y filtrar las lecciones aprendidas del proyecto por dominio PMBOK 7 y por tipo, preservando su asociación al proyecto para el Cierre (spec 009) y el CMI completo (spec 010).

#### Integración con el motor de fases, seguridad, auditoría y datos de demostración

- **FR-021**: Los tres entregables obligatorios de la fase de Seguimiento y control (`earned_value_report`, `change_log` y `risk_followup`) DEBEN ser entregables gestionados por sus artefactos y sincronizarse automáticamente de forma idempotente mientras el proyecto esté Activo en la fase de Seguimiento y control:
  - `earned_value_report`: completo cuando existe al menos un corte formal de valor ganado guardado.
  - `change_log`: completo cuando no existen solicitudes de cambio pendientes y existe al menos una solicitud decidida o la declaración "Sin solicitudes de cambio pendientes".
  - `risk_followup`: completo cuando existe al menos un seguimiento registrado en los riesgos del proyecto y al menos una lección aprendida registrada.
- **FR-022**: Toda vista y acción de Seguimiento, control y cambios DEBE autorizarse por proyecto mediante Policies dedicadas: el Administrador solo consulta y gestiona sus proyectos asignados (en estado Activo para mutaciones); el Superadmin consulta todos los proyectos en modo lectura y no puede mutar artefactos de seguimiento; cualquier recurso hijo en una URL debe pertenecer al proyecto de la ruta (404 en caso contrario).
- **FR-023**: Toda operación de escritura relevante (guardar corte EVM, crear solicitud de cambio, aprobar o rechazar solicitud, crear nueva versión de línea base, declarar sin cambios, registrar seguimiento o materialización de riesgo, crear/editar/eliminar lección aprendida) DEBE registrarse en la bitácora de auditoría con actor, entidad, valor anterior y valor nuevo.
- **FR-024**: El sistema DEBE incluir datos semilla de demostración idempotentes para los proyectos en fase de Seguimiento y control y Cierre que muestren cortes EVM calculados, solicitudes de cambio aprobadas (con línea base v2 y v1 conservada) y rechazadas, riesgos con seguimiento y al menos un riesgo materializado, y lecciones aprendidas.
- **FR-025**: Todas las vistas DEBEN estar en español, seguir la guía de diseño del proyecto (tokens AA, metáfora de carpetas, tipografía monoespaciada en cifras y fechas, semáforo con texto e icono), ser responsive y accesibles según WCAG 2.2 AA.

### Key Entities *(include if feature involves data)*

- **Corte de valor ganado (EVM Snapshot)**: medición guardada del desempeño del proyecto en una fecha de corte, con `BAC`, `PV`, `EV`, `AC`, `CV`, `SV`, `CPI`, `SPI`, `EAC`, `ETC`, `VAC`, semáforos calculados, versiones de línea base consultadas, desglose por actividad, nota de análisis y autor.
- **Solicitud de cambio (Change Request)**: petición formal de modificación sobre alcance, cronograma o costo de un proyecto con líneas base congeladas. Contiene código correlativo, título, descripción, justificación, tipos de línea base afectados, análisis de impacto en alcance/cronograma/costo, detalle estructurado del cambio propuesto, estado (`pending`, `approved`, `rejected`), evidencia de decisión (interesado aprobador, fecha, comentario, adjunto opcional, usuario y marca de tiempo) y referencias a las versiones de línea base creadas al aprobarse.
- **Declaración de sin cambios (Change Declaration)**: constancia explícita del gerente de que no existen solicitudes de cambio pendientes para el cierre de la fase de Seguimiento y control cuando el proyecto no requirió cambios.
- **Versión de línea base (Plan Baseline, entidad existente de spec 006)**: fotografía inmutable y versionada (`1, 2, ...`) de alcance, cronograma o costo vinculada a su origen (aprobación de Planificación o solicitud de cambio aprobada).
- **Riesgo con seguimiento (Risk, entidad existente de spec 006 ampliada)**: riesgo del proyecto enriquecido con estado de seguimiento, disparadores, fecha y notas de materialización e historial de revisiones.
- **Lección aprendida (Lesson Learned)**: aprendizaje registrado durante el proyecto, con título, dominio de desempeño PMBOK 7, fase, categoría (positiva o mejora), situación, recomendación, fecha y vínculo al proyecto.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Los 10 indicadores de valor ganado (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) y BAC coinciden al 100 % con casos numéricos conocidos en pruebas automatizadas, cubriendo escenarios en curso, sobrecosto, atraso, adelanto, hitos, costos no vinculados y divisiones por cero.
- **SC-002**: El 100 % de las solicitudes de cambio aprobadas generan la versión `n + 1` de cada línea base afectada conservando intactas todas las versiones `1..n` y actualizando los cálculos EVM posteriores; el 100 % de las solicitudes rechazadas dejan las líneas base sin cambios.
- **SC-003**: El 100 % de las rutas de lectura y escritura de Seguimiento, control y cambios bloquean el acceso de un gerente a proyectos ajenos (HTTP 403), bloquean escrituras del Superadmin (HTTP 403) y rechazan recursos cruzados entre proyectos (HTTP 404).
- **SC-004**: El 100 % de las acciones de escritura generan su entrada correspondiente en la bitácora de auditoría con valores anterior y nuevo, y los 3 entregables obligatorios de Seguimiento y control se sincronizan automáticamente sin edición manual.
- **SC-005**: La cobertura de pruebas en los nuevos servicios y políticas de Seguimiento, control y cambios alcanza al menos el 80 %, sin regresiones en las funcionalidades previas (specs 001 a 007).
- **SC-006**: Al ejecutar los datos de demostración, el proyecto en fase de Seguimiento y control muestra de inmediato un informe EVM con semáforos, al menos una solicitud aprobada con línea base v2 e historial v1, una solicitud rechazada, riesgos en seguimiento/materializados y lecciones aprendidas sin carga manual.

## Assumptions

- Los proyectos deben haber completado y congelado sus líneas base en la fase de Planificación (spec 006) para calcular EVM y tramitar solicitudes de cambio.
- Los costos reales y el porcentaje de avance de las tareas provienen exclusivamente de la fase de Ejecución (spec 007) mediante `ExecutionProgress` y los registros de trabajo (`work_logs`), sin duplicar su captura.
- Los umbrales predeterminados de CPI y SPI (`0,95` y `0,85`) quedan centralizados en configuración del proyecto para que la spec 010 (CMI completo) pueda sobreescribirlos por configuración del Superadmin sin cambiar la lógica de evaluación.
- Los aprobadores de solicitudes de cambio son interesados activos del proyecto (spec 004) conforme a ADR-002 D1; no se crean roles adicionales.
- Las funcionalidades de la fase de Cierre (spec 009) y las cuatro perspectivas del Balanced Scorecard, personalización de tablero y exportación PDF/Excel (spec 010) están explícitamente fuera del alcance de esta especificación.
