# Especificación de la funcionalidad: Fase de Planificación y líneas base

**Rama de la funcionalidad**: `006-fase-planificacion`

**Creada**: 2026-12-07

**Estado**: Borrador

**Entrada**: En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido) y, según el enfoque, descomponer el alcance en una estructura de desglose del trabajo o en un backlog priorizado. Debe construir el cronograma con actividades, dependencias e hitos en vista de diagrama de Gantt, estimar el presupuesto por partidas, definir la matriz RACI del equipo, registrar los riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable, definir el plan de comunicaciones y los criterios de calidad y aceptación. Al aprobar la planificación se congelan las líneas base de alcance, cronograma y costo, que solo podrán cambiar más adelante mediante solicitudes de cambio aprobadas.

## Clarifications

### Session 2026-12-07

- Q: ¿En qué momento se congelan las líneas base de alcance, cronograma y costo? → A: En la misma aprobación favorable del paso de Planificación a Ejecución que registra el gerente eligiendo a un interesado (spec 004). No hay un flujo de aprobación aparte para las líneas base.
- Q: ¿Cómo se relaciona el presupuesto con el cronograma? → A: Cada partida del presupuesto se asigna a una actividad del cronograma. Así el valor planificado se puede repartir en el tiempo según las fechas de cada actividad, como necesita el valor ganado de la spec 008.
- Q: ¿Cómo se entrega una spec de este tamaño? → A: Una sola spec con dos entregas: la primera (P1) cubre enfoque, alcance, cronograma, presupuesto y congelación de las líneas base; la segunda (P2) cubre equipo y matriz RACI, riesgos, plan de comunicaciones y criterios de calidad (constitución VIII).
- Q: ¿El diagrama de Gantt es solo de consulta o se edita arrastrando las barras? → A: Solo de consulta. Las actividades se crean y editan con formularios; el Gantt las muestra y la tabla alternativa tiene la misma información. No hay edición por arrastre en esta spec.
- Q: ¿El equipo, los riesgos, las comunicaciones y los criterios de calidad siguen editables al pasar a Ejecución? → A: Sí, en cualquier fase mientras el proyecto esté Activo. Son documentos vivos que no forman parte de las líneas base.
- Q: ¿Toda actividad debe estar ligada a un elemento de alcance? → A: No, el vínculo es opcional. El sistema avisa, sin bloquear, de las actividades sin alcance asociado.
- Q: ¿De dónde salen las categorías del presupuesto y de los riesgos? → A: Las de riesgo las gestiona el Superadmin en un catálogo sembrado (técnico, de cronograma, de costo, de alcance, de calidad, organizacional y externo). Las del presupuesto son una lista fija (personal, software y licencias, equipos, servicios y otros).
- Q: ¿Qué filas lleva la matriz RACI? → A: Una por cada paquete de trabajo de la EDT y cada elemento del backlog; la tabla de la matriz tiene desplazamiento horizontal y encabezados fijos para proyectos grandes.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Elegir el enfoque de desarrollo (Prioridad: P1)

El gerente elige el enfoque de desarrollo del proyecto: predictivo, ágil o híbrido, con una justificación breve. El enfoque decide cómo se describe el alcance: con una estructura de desglose del trabajo (EDT), con un backlog priorizado o con ambos. Al guardar el enfoque, el entregable "Enfoque de desarrollo" queda completo.

**Por qué esta prioridad**: es la primera decisión de la Planificación (PMBOK 7, dominio de Enfoque de desarrollo y ciclo de vida) y condiciona cómo se construyen el alcance y el cronograma.

**Prueba independiente**: en un proyecto en Planificación, elegir "Ágil" con una justificación y comprobar que el entregable "Enfoque de desarrollo" pasa a completo y que la sección de alcance ofrece el backlog.

**Escenarios de aceptación**:

1. **Dado** un proyecto Activo en Planificación, **cuando** el gerente elige un enfoque y escribe su justificación, **entonces** el enfoque queda guardado, el entregable "Enfoque de desarrollo" queda completo con un enlace a la planificación como evidencia y el cambio queda en la auditoría.
2. **Dado** un enfoque predictivo, **cuando** el gerente abre el alcance, **entonces** trabaja con una EDT; con un enfoque ágil, con un backlog; con un enfoque híbrido, puede usar ambos.
3. **Dado** un proyecto con alcance ya registrado, **cuando** el gerente cambia el enfoque antes de congelar las líneas base, **entonces** el sistema le advierte qué parte del alcance deja de usarse, conserva los datos y el cambio queda en la auditoría.
4. **Dado** el Superadmin o un gerente de otro proyecto, **cuando** intenta cambiar el enfoque, **entonces** el sistema lo impide; el Superadmin lo ve en modo lectura.

---

### Historia 2 - Descomponer el alcance en una EDT o un backlog (Prioridad: P1)

Con enfoque predictivo, el gerente construye la EDT: una jerarquía de elementos con código (1, 1.1, 1.1.2…), nombre y descripción, donde los elementos sin hijos son paquetes de trabajo. Con enfoque ágil, construye un backlog: elementos con título, descripción, criterio de aceptación breve, estimación opcional y un orden de prioridad que puede cambiar. Con enfoque híbrido, puede usar ambos. Además escribe la declaración del alcance (qué incluye y qué queda fuera). Cuando hay declaración de alcance y al menos un paquete de trabajo o elemento de backlog, el entregable "Alcance y EDT o backlog" queda completo.

**Por qué esta prioridad**: el alcance es la primera de las tres líneas base y la base del cronograma y del presupuesto.

**Prueba independiente**: en un proyecto predictivo, crear una EDT de dos niveles con la declaración de alcance y comprobar que se muestran los códigos jerárquicos y que el entregable queda completo.

**Escenarios de aceptación**:

1. **Dado** un proyecto predictivo en Planificación, **cuando** el gerente añade elementos y subelementos a la EDT, **entonces** cada uno recibe un código según su posición y los elementos sin hijos se identifican como paquetes de trabajo.
2. **Dado** un elemento de la EDT con hijos, **cuando** el gerente intenta eliminarlo, **entonces** el sistema le pide eliminar o mover antes sus hijos.
3. **Dado** un proyecto ágil, **cuando** el gerente añade elementos al backlog y cambia su orden, **entonces** el backlog se muestra en el nuevo orden de prioridad, también usando solo el teclado.
4. **Dado** un paquete de trabajo o elemento de backlog con actividades del cronograma asociadas, **cuando** el gerente intenta eliminarlo, **entonces** el sistema lo impide y le indica qué actividades lo usan.
5. **Dado** la declaración de alcance y al menos un paquete de trabajo o elemento de backlog, **cuando** se guarda el último de ellos, **entonces** el entregable "Alcance y EDT o backlog" queda completo; si después deja de cumplirse, vuelve a pendiente.
6. **Dado** un proyecto con enfoque predictivo (o ágil) o sin enfoque elegido, **cuando** el gerente intenta crear un elemento de backlog (o de EDT) que ese enfoque no admite, **entonces** el sistema lo rechaza indicando el motivo; con enfoque híbrido admite ambos.

---

### Historia 3 - Construir el cronograma en vista de Gantt (Prioridad: P1)

El gerente crea actividades con nombre, fechas de inicio y fin, el paquete de trabajo o elemento de backlog al que pertenecen (opcional), y sus predecesoras (dependencias de fin a inicio). Marca como hitos los puntos de control sin duración (por ejemplo, "Entrega del MVP"). En un proyecto ágil, las actividades representan las iteraciones y los hitos las entregas. El cronograma se ve como un diagrama de Gantt, con una alternativa en tabla con la misma información. Con al menos una actividad y un hito, el entregable "Cronograma con hitos" queda completo.

**Por qué esta prioridad**: el cronograma es la segunda línea base y la referencia del valor planificado en el tiempo.

**Prueba independiente**: crear tres actividades encadenadas y un hito, y comprobar que el diagrama de Gantt las muestra en sus fechas, con sus dependencias y el hito, y que la tabla alternativa tiene los mismos datos.

**Escenarios de aceptación**:

1. **Dado** un proyecto con alcance, **cuando** el gerente crea una actividad con fechas y, opcionalmente, un elemento de alcance, **entonces** aparece en el Gantt y en la tabla, y el cambio queda en la auditoría.
2. **Dado** una actividad con una predecesora, **cuando** su fecha de inicio es anterior al fin de la predecesora, **entonces** el sistema rechaza el cambio y explica la dependencia que no se cumple.
3. **Dado** un conjunto de actividades, **cuando** el gerente añade una dependencia que formaría un ciclo, **entonces** el sistema la rechaza.
4. **Dado** un hito, **cuando** se guarda, **entonces** tiene una sola fecha y se muestra como hito, no como barra.
5. **Dado** una actividad con fin anterior a su inicio, **cuando** se envía, **entonces** se rechaza indicando el error junto al campo.
6. **Dado** un cronograma cuyas fechas exceden las fechas planificadas del proyecto, **cuando** el gerente lo ve, **entonces** el sistema muestra un aviso, sin impedir guardar.
7. **Dado** un usuario de teclado o de lector de pantalla, **cuando** consulta el cronograma, **entonces** puede obtener toda la información del Gantt desde la tabla alternativa.
8. **Dado** actividades sin elemento de alcance asociado, **cuando** el gerente ve el cronograma, **entonces** el sistema las marca con un aviso, sin impedir guardar.
9. **Dado** el diagrama de Gantt, **cuando** el gerente quiere cambiar una actividad, **entonces** lo hace desde el formulario de la actividad; las barras no se arrastran.

---

### Historia 4 - Estimar el presupuesto por partidas (Prioridad: P1)

El gerente registra partidas de presupuesto, cada una asignada a una actividad del cronograma, con una categoría (personal, software y licencias, equipos, servicios, otros), una descripción y un monto en dólares. El sistema calcula el presupuesto total (presupuesto a la conclusión) y el total por categoría y por actividad, y lo compara con el presupuesto preliminar del acta de constitución. Con al menos una partida, el entregable "Presupuesto y línea base de costos" queda completo.

**Por qué esta prioridad**: el presupuesto es la tercera línea base y la referencia de costo del valor ganado (spec 008).

**Prueba independiente**: registrar tres partidas en dos actividades y comprobar el total, los subtotales por categoría y por actividad y la diferencia frente al presupuesto preliminar del acta.

**Escenarios de aceptación**:

1. **Dado** un cronograma con actividades, **cuando** el gerente registra una partida con actividad, categoría, descripción y monto, **entonces** se suma al total y el cambio queda en la auditoría.
2. **Dado** una partida con monto cero, negativo o con más de dos decimales, **cuando** se envía, **entonces** se rechaza indicando el error.
3. **Dado** un presupuesto total que supera el presupuesto preliminar del acta, **cuando** el gerente lo consulta, **entonces** ve la diferencia en valor y en porcentaje como aviso, sin impedir guardar.
4. **Dado** una actividad con partidas asignadas, **cuando** el gerente intenta eliminarla, **entonces** el sistema lo impide y le indica que antes debe reasignar o eliminar las partidas.

---

### Historia 5 - Congelar las líneas base al aprobar la planificación (Prioridad: P1)

Cuando todos los entregables obligatorios de Planificación están completos, el gerente registra la aprobación del paso a Ejecución eligiendo a un interesado (spec 004). Si la aprobación es favorable, el sistema congela en ese mismo acto las líneas base de alcance (declaración de alcance y EDT o backlog), cronograma (actividades, dependencias e hitos) y costo (partidas y total). Desde entonces esas líneas base no se pueden editar directamente: cualquier cambio deberá tramitarse como solicitud de cambio (spec 008). La planificación congelada se puede consultar con su fecha de aprobación y la persona que aprobó.

**Por qué esta prioridad**: es el resultado de la fase y la condición para medir el desempeño (constitución III). Sin líneas base congeladas no hay control de cambios ni valor ganado.

**Prueba independiente**: con la planificación completa, aprobar el paso a Ejecución y comprobar que las tres líneas base quedan congeladas como versión 1 y que intentar editar una actividad se rechaza.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Planificación con entregables obligatorios pendientes, **cuando** el gerente registra una aprobación favorable, **entonces** el sistema la rechaza y lista lo que falta.
2. **Dado** un proyecto con la planificación completa, **cuando** el gerente registra la aprobación favorable del paso eligiendo a un interesado activo, **entonces** el proyecto pasa a Ejecución y las líneas base de alcance, cronograma y costo quedan congeladas como versión 1, con fecha y aprobación de origen, y en la auditoría.
3. **Dado** líneas base congeladas, **cuando** el gerente o cualquier usuario intenta crear, editar o eliminar elementos de alcance, actividades, dependencias, hitos o partidas, **entonces** el sistema lo impide y explica que los cambios se tramitan como solicitud de cambio.
4. **Dado** una aprobación rechazada, **cuando** se registra, **entonces** el proyecto sigue en Planificación y nada se congela.
5. **Dado** líneas base congeladas, **cuando** cualquier usuario autorizado consulta la planificación, **entonces** ve la versión vigente, su fecha de aprobación y quién la aprobó.

---

### Historia 6 - Definir el equipo y la matriz RACI (Prioridad: P2)

El gerente registra a los miembros del equipo del proyecto (nombre, rol, correo opcional, dedicación en porcentaje y fecha de alta) y, si alguien deja el proyecto, su fecha de baja. Los miembros son datos del proyecto, no usuarios del sistema (ADR-002 D2). Luego completa la matriz RACI: una fila por paquete de trabajo o elemento de backlog y una columna por miembro, con R (responsable), A (aprueba y rinde cuentas), C (consultado) o I (informado). Cuando hay al menos un miembro y una fila, y cada fila tiene exactamente un A y al menos un R, el entregable "Matriz RACI" queda completo.

**Por qué esta prioridad**: cubre el dominio de Equipo y deja capturada la fecha de alta y baja que la spec 010 usará para la rotación. No bloquea las líneas base.

**Prueba independiente**: registrar tres miembros, asignar roles RACI a dos paquetes de trabajo y comprobar que el sistema marca una fila sin A como incompleta y que, al corregirla, el entregable queda completo.

**Escenarios de aceptación**:

1. **Dado** un proyecto Activo, **cuando** el gerente registra un miembro con nombre, rol, dedicación y fecha de alta, **entonces** aparece en el equipo y en las columnas de la matriz.
2. **Dado** una fila de la matriz con dos A o sin R, **cuando** el gerente la consulta, **entonces** el sistema la marca como incompleta y explica por qué.
3. **Dado** un miembro que deja el proyecto, **cuando** el gerente registra su fecha de baja, **entonces** deja de poder recibir nuevas asignaciones, sus asignaciones existentes se conservan marcadas y el cambio queda en la auditoría.
4. **Dado** una dedicación fuera de 1 a 100 % o una fecha de baja anterior a la de alta o futura, **cuando** se envía, **entonces** se rechaza indicando el error.

---

### Historia 7 - Registrar los riesgos (Prioridad: P2)

El gerente registra los riesgos del proyecto: descripción, categoría (del catálogo que define el Superadmin), probabilidad e impacto en una escala de 1 a 5, estrategia de respuesta (evitar, mitigar, transferir, aceptar o escalar), plan de respuesta y responsable (un miembro del equipo o un interesado). El sistema calcula la severidad como probabilidad por impacto (1 a 25) y la clasifica en baja, media o alta. El registro se ordena por severidad. Con al menos un riesgo con respuesta y responsable, el entregable "Registro de riesgos" queda completo.

**Por qué esta prioridad**: cubre el dominio de Incertidumbre y alimenta el seguimiento de riesgos de la spec 008 y el KPI de riesgos altos abiertos.

**Prueba independiente**: registrar un riesgo con probabilidad 4 e impacto 5 y comprobar que su severidad es 20, clasificada como alta, y que aparece primero en el registro.

**Escenarios de aceptación**:

1. **Dado** un proyecto Activo, **cuando** el gerente registra un riesgo con probabilidad 3 e impacto 4, **entonces** la severidad calculada es 12 y se muestra con su nivel en texto, no solo con color.
2. **Dado** un riesgo registrado, **cuando** el gerente cambia su probabilidad o impacto, **entonces** la severidad se recalcula y el cambio queda en la auditoría con el valor anterior y el nuevo.
3. **Dado** una probabilidad o impacto fuera de 1 a 5, o un riesgo sin descripción, **cuando** se envía, **entonces** se rechaza indicando el error.
4. **Dado** el Superadmin, **cuando** gestiona el catálogo de categorías de riesgo, **entonces** puede añadir, renombrar y desactivar categorías; una categoría desactivada no se ofrece para riesgos nuevos pero se conserva en los existentes.

---

### Historia 8 - Definir el plan de comunicaciones y los criterios de calidad (Prioridad: P2)

El gerente define el plan de comunicaciones: para cada comunicación, qué información se comunica, a qué interesados (del registro de la spec 004), con qué frecuencia, por qué medio y quién es responsable. También define los criterios de calidad y de aceptación: para cada criterio, el entregable o elemento de alcance al que aplica, la descripción, la métrica u objetivo y cómo se verificará. Con al menos una comunicación, el entregable "Plan de comunicaciones" queda completo; con al menos un criterio, "Criterios de calidad y de aceptación".

**Por qué esta prioridad**: completa los entregables obligatorios de la fase. La spec 007 usará los criterios de aceptación al presentar entregables al cliente.

**Prueba independiente**: registrar una comunicación dirigida a dos interesados y un criterio de aceptación para un paquete de trabajo, y comprobar que ambos entregables quedan completos.

**Escenarios de aceptación**:

1. **Dado** interesados activos, **cuando** el gerente registra una comunicación con información, destinatarios, frecuencia, medio y responsable, **entonces** queda en el plan y el entregable "Plan de comunicaciones" queda completo.
2. **Dado** un criterio de calidad, **cuando** el gerente lo registra con el elemento al que aplica, la métrica y el método de verificación, **entonces** queda en la lista y el entregable "Criterios de calidad y de aceptación" queda completo.
3. **Dado** una comunicación sin destinatarios o sin frecuencia, **cuando** se envía, **entonces** se rechaza indicando el error.

---

### Casos límite

- ¿Qué pasa si el Superadmin retrocede el proyecto de Ejecución a Planificación? Las líneas base siguen congeladas: el retroceso no las descongela. Los cambios en alcance, cronograma o costo se tramitan como solicitud de cambio (spec 008). El equipo, los riesgos, las comunicaciones y los criterios siguen editables.
- ¿Qué pasa con los entregables de Planificación que se completaron a mano antes de esta spec? En los proyectos Activos que están en Planificación vuelven a pendiente (con registro en la auditoría) y desde entonces se completan solo desde sus artefactos, igual que en la spec 004. Las fases ya superadas no se modifican.
- ¿Qué pasa con los proyectos que ya pasaron de Planificación antes de esta spec? No tienen líneas base congeladas. Los datos de demostración se completan para que las tengan; en otros proyectos la planificación se muestra como "sin línea base registrada".
- ¿Qué pasa si el gerente intenta marcar a mano como completo un entregable de Planificación? El sistema lo impide y enlaza con el artefacto correspondiente (igual que en la spec 004).
- ¿Qué pasa si un miembro del equipo que es responsable de riesgos o comunicaciones se da de baja? Sus asignaciones se conservan y se marcan para que el gerente las reasigne.
- ¿Qué pasa si el proyecto está En pausa, Cerrado o Cancelado? Toda la planificación es de solo lectura.
- ¿Qué pasa si dos sesiones editan el cronograma a la vez? La segunda escritura que se base en datos desactualizados se rechaza con un aviso, sin perder lo escrito en el formulario.
- ¿Qué pasa con un cronograma o un presupuesto muy grande? La spec supone hasta unas 200 actividades y 500 partidas por proyecto; el Gantt debe seguir siendo usable con ese volumen.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Enfoque y alcance (P1)**

- **FR-001**: El gerente asignado DEBE poder elegir el enfoque de desarrollo (predictivo, ágil o híbrido) con una justificación, mientras el proyecto esté Activo en Planificación y las líneas base no estén congeladas.
- **FR-002**: El sistema DEBE ofrecer EDT con enfoque predictivo, backlog con enfoque ágil y ambos con enfoque híbrido, y conservar los datos del otro modelo si el enfoque cambia. El sistema DEBE rechazar crear un elemento de un tipo que el enfoque elegido no admite (backlog con enfoque predictivo, EDT con enfoque ágil; el híbrido admite ambos) y no admitir ninguno mientras no se haya elegido el enfoque.
- **FR-003**: El sistema DEBE permitir crear, editar, mover y eliminar elementos de la EDT con código jerárquico calculado, e identificar como paquetes de trabajo a los elementos sin hijos.
- **FR-004**: El sistema DEBE permitir crear, editar, eliminar y reordenar elementos del backlog (título, descripción, criterio de aceptación breve, estimación opcional), con un orden de prioridad operable también con teclado.
- **FR-005**: El sistema DEBE permitir registrar la declaración del alcance (incluido y excluido).
- **FR-006**: El sistema DEBE impedir eliminar un elemento de alcance que tenga hijos o actividades asociadas, indicando el motivo.

**Cronograma (P1)**

- **FR-007**: El sistema DEBE permitir crear, editar y eliminar actividades con nombre, fechas de inicio y fin, y elemento de alcance asociado opcional, e hitos con una sola fecha, y avisar de las actividades sin alcance asociado.
- **FR-008**: El sistema DEBE permitir dependencias de fin a inicio entre actividades e hitos, y rechazar las que formen ciclos o que no se cumplan con las fechas registradas.
- **FR-009**: El sistema DEBE mostrar el cronograma como diagrama de Gantt de consulta (barras para actividades, marcas para hitos, dependencias visibles) y como tabla alternativa con la misma información. La edición se hace con formularios, no arrastrando las barras.
- **FR-010**: El sistema DEBE avisar, sin impedir guardar, cuando el cronograma excede las fechas planificadas del proyecto.

**Presupuesto (P1)**

- **FR-011**: El sistema DEBE permitir registrar partidas de presupuesto asignadas a una actividad, con categoría, descripción y monto en dólares (mayor que 0, hasta dos decimales).
- **FR-012**: El sistema DEBE calcular el presupuesto total y los subtotales por categoría y por actividad, y mostrar la diferencia frente al presupuesto preliminar del acta (spec 004).
- **FR-013**: El sistema DEBE impedir eliminar una actividad con partidas asignadas.

**Líneas base (P1)**

- **FR-014**: Al registrarse la aprobación favorable del paso de Planificación a Ejecución, el sistema DEBE congelar en el mismo acto las líneas base de alcance, cronograma y costo como versión 1, con su fecha y la aprobación que las originó.
- **FR-015**: Con las líneas base congeladas, el sistema DEBE impedir cualquier creación, edición o eliminación directa de elementos de alcance, actividades, dependencias, hitos y partidas, incluso si el proyecto vuelve a Planificación por un retroceso.
- **FR-016**: El sistema DEBE ofrecer la consulta de la versión vigente de cada línea base y dejar preparado el modelo para que la spec 008 registre versiones nuevas a partir de solicitudes de cambio aprobadas, conservando las anteriores.

**Equipo, riesgos, comunicaciones y calidad (P2)**

- **FR-017**: El sistema DEBE permitir registrar miembros del equipo como datos del proyecto (nombre, rol, correo opcional, dedicación de 1 a 100 %, fecha de alta y fecha de baja opcional, no anterior a la de alta ni futura).
- **FR-018**: El sistema DEBE ofrecer una matriz RACI con una fila por cada paquete de trabajo de la EDT y cada elemento del backlog, y una columna por miembro (con desplazamiento horizontal y encabezados fijos), y señalar las filas que no tienen exactamente un A y al menos un R.
- **FR-019**: El sistema DEBE permitir registrar riesgos con descripción, categoría, probabilidad e impacto de 1 a 5, estrategia de respuesta, plan de respuesta y responsable (miembro del equipo o interesado), y calcular la severidad como probabilidad por impacto con nivel bajo (1 a 4), medio (5 a 12) o alto (15 a 25), mostrado con texto e icono además del color.
- **FR-020**: El Superadmin DEBE poder gestionar el catálogo de categorías de riesgo (añadir, renombrar, desactivar), con un catálogo inicial sembrado (técnico, de cronograma, de costo, de alcance, de calidad, organizacional y externo). Las categorías de las partidas de presupuesto son una lista fija.
- **FR-021**: El sistema DEBE permitir registrar el plan de comunicaciones (información, destinatarios del registro de interesados, frecuencia, medio y responsable).
- **FR-022**: El sistema DEBE permitir registrar criterios de calidad y de aceptación (elemento de alcance o entregable al que aplican, descripción, métrica u objetivo y método de verificación).
- **FR-023**: El equipo, los riesgos, el plan de comunicaciones y los criterios de calidad NO forman parte de las líneas base: DEBEN seguir editables en cualquier fase mientras el proyecto esté Activo.

**Entregables de la fase y reglas comunes**

- **FR-024**: Los ocho entregables obligatorios de Planificación DEBEN completarse y reabrirse solo desde su artefacto, según sus condiciones (enfoque elegido; declaración de alcance y al menos un paquete de trabajo o elemento de backlog; al menos una actividad y un hito; al menos una partida; matriz RACI con al menos un miembro, al menos una fila y ninguna fila incompleta; al menos un riesgo con respuesta y responsable; al menos una comunicación; al menos un criterio), con un enlace al artefacto como evidencia. El sistema DEBE impedir completarlos o reabrirlos a mano.
- **FR-024a**: Al incorporar esta spec, los entregables de Planificación completados a mano en proyectos Activos que estén en Planificación DEBEN volver a pendiente, con registro en la auditoría.
- **FR-025**: Solo el gerente asignado DEBE poder modificar la planificación, con el proyecto Activo; el Superadmin la consulta en modo lectura y un gerente de otro proyecto no puede verla (constitución II).
- **FR-026**: Toda creación, modificación, eliminación y congelación DEBE quedar en la bitácora de auditoría con el valor anterior y el nuevo (constitución III).
- **FR-027**: Las escrituras simultáneas sobre el enfoque, el alcance, el cronograma y el presupuesto NO DEBEN perder datos: una escritura basada en datos desactualizados se rechaza con un aviso y conserva lo escrito. El equipo, la matriz RACI, los riesgos, las comunicaciones y los criterios de calidad son registros independientes: prevalece la última escritura y cada cambio queda en la auditoría.
- **FR-028**: Los datos de demostración DEBEN incluir una planificación completa con líneas base congeladas en cada proyecto que ya pasó de Planificación, y una planificación parcial en el proyecto que está en Planificación.

### Entidades clave

- **Planificación del proyecto**: enfoque de desarrollo, justificación, declaración de alcance y estado de las líneas base de un proyecto.
- **Elemento de la EDT**: nodo jerárquico con código, nombre y descripción; los que no tienen hijos son paquetes de trabajo.
- **Elemento del backlog**: título, descripción, criterio de aceptación breve, estimación opcional y posición de prioridad.
- **Actividad**: nombre, fechas, elemento de alcance asociado y predecesoras; un hito es una actividad sin duración. En ágil representa una iteración o una entrega.
- **Partida de presupuesto**: actividad, categoría, descripción y monto.
- **Línea base**: copia congelada y versionada del alcance, del cronograma o del costo, con su fecha y la aprobación (o, desde la spec 008, la solicitud de cambio) que la originó.
- **Miembro del equipo**: nombre, rol, correo, dedicación, fecha de alta y de baja. No es un usuario del sistema.
- **Asignación RACI**: miembro, elemento de alcance y letra (R, A, C o I).
- **Riesgo**: descripción, categoría, probabilidad, impacto, severidad calculada, estrategia, plan de respuesta y responsable.
- **Categoría de riesgo**: catálogo que mantiene el Superadmin.
- **Comunicación**: información, destinatarios, frecuencia, medio y responsable.
- **Criterio de calidad**: elemento al que aplica, descripción, métrica y método de verificación.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un gerente puede completar la planificación mínima de un proyecto (enfoque, alcance con 5 elementos, cronograma con 5 actividades y 1 hito, presupuesto con 5 partidas) y aprobar el paso a Ejecución en menos de 30 minutos.
- **SC-002**: Después de congelar las líneas base, el 100 % de los intentos de editar alcance, cronograma o costo directamente se rechazan, y todos los intentos quedan sin efecto sobre los datos.
- **SC-003**: La severidad de los riesgos coincide con probabilidad por impacto en el 100 % de los casos, y el nivel (bajo, medio, alto) coincide con los rangos definidos.
- **SC-004**: El diagrama de Gantt y su tabla alternativa muestran la misma información para un cronograma de 200 actividades, y la vista carga en menos de 2 segundos.
- **SC-005**: Ningún gerente puede ver ni modificar la planificación de un proyecto que no tiene asignado (0 accesos indebidos en las pruebas de aislamiento).
- **SC-006**: Los tres proyectos de demostración que ya pasaron de Planificación muestran sus líneas base congeladas, y el proyecto en Planificación muestra una planificación parcial, sin cargar nada a mano.

## Supuestos

- Moneda única en dólares, con dos decimales, como el presupuesto preliminar del acta (spec 004).
- Las fechas son días de calendario; no se manejan calendarios laborales, feriados ni nivelación de recursos.
- Solo dependencias de fin a inicio, sin adelantos ni retrasos; no se calcula la ruta crítica en esta spec.
- La escala de probabilidad e impacto es de 1 a 5, igual que la de poder e interés de la spec 004.
- Los riesgos de esta spec son amenazas; las oportunidades y el seguimiento del estado del riesgo (disparadores, materializados) llegan en la spec 008.
- Los miembros del equipo son datos del proyecto, no usuarios con acceso (ADR-002 D2); un mismo nombre puede repetirse en proyectos distintos.
- El valor planificado se repartirá en el tiempo según las fechas de la actividad de cada partida; el cálculo lo hace la spec 008.
- Volumen esperado: hasta unas 200 actividades, 500 partidas, 100 elementos de alcance y 50 riesgos por proyecto.

## Fuera del alcance

- Solicitudes de cambio, nuevas versiones de las líneas base y valor ganado (spec 008).
- Tareas, tablero Kanban, horas y costos reales (spec 007).
- Ruta crítica, holguras, calendarios laborales y asignación de recursos al cronograma.
- Importar o exportar cronogramas desde herramientas externas.
- Acceso de los miembros del equipo al sistema.
