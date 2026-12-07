# Especificación de la funcionalidad: Fase de Inicio

**Rama de la funcionalidad**: `004-fase-inicio`

**Creada**: 2026-12-06

**Estado**: Borrador

**Entrada**: En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto (objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones) y registrar a los interesados con su rol, nivel de poder e interés y estrategia de involucramiento, viéndolos en una matriz de poder e interés. El sponsor debe aprobar el acta y esa aprobación queda registrada. Con el acta aprobada y al menos un interesado registrado, la fase de Inicio se considera completa y el proyecto puede solicitar el paso a Planificación.

## Clarifications

### Session 2026-12-06

- Q: ¿Qué ocurre si el gerente quiere modificar un acta ya aprobada por el sponsor? → A: Debe reabrirla con un motivo: el acta vuelve a Borrador, la aprobación anterior se conserva en el historial, los entregables "Acta de constitución" y "Aprobación del sponsor" vuelven a pendiente y hace falta una nueva aprobación del sponsor. Un acta aprobada no se edita directamente.
- Q: ¿En qué fases se puede modificar el registro de interesados? → A: En cualquier fase mientras el proyecto esté Activo; es un documento vivo (PMBOK 7, dominio de Interesados) que usan las fases siguientes y las aprobaciones de paso. En pausa, Cerrado o Cancelado es de solo lectura.
- Q: ¿Qué escala usan el poder y el interés de cada interesado? → A: Un número entero del 1 al 5; 4 y 5 son nivel alto y 1 a 3 nivel bajo para ubicarlo en el cuadrante. Dentro del cuadrante, el valor permite ver quién es más crítico.
- Q: ¿Qué pasa con un proyecto que está en Inicio y tiene completados a mano (spec 003) los entregables "Acta de constitución", "Registro de interesados" o "Aprobación del sponsor"? → A: Al incorporar esta spec, en los proyectos Activos que están en Inicio esos entregables vuelven a pendiente (con registro en la auditoría) y desde entonces se completan solo con el acta y el registro. Las fases ya superadas no se modifican.
- Q: ¿Cómo se quita a un interesado que deja el proyecto? → A: Se desactiva con fecha y motivo: deja de poder elegirse como sponsor o persona que aprueba y sale de la matriz (se puede ver con un filtro), pero sigue en el registro y en los historiales. Solo se puede eliminar un interesado que nunca se usó (no es ni fue sponsor del acta y no aprobó nada).
- Q: ¿Quién puede figurar como persona que aprueba el paso de Inicio a Planificación? → A: Cualquier interesado activo del proyecto, con la misma regla que en las demás fases; no se exige que sea el sponsor, que ya aprobó el acta.
- Q: ¿Se incluye en el registro el nivel de compromiso actual y deseado de cada interesado? → A: No. El registro se limita a lo que pide el enunciado: poder, interés, cuadrante y estrategia de involucramiento; la evaluación del compromiso queda fuera de esta spec.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Registrar a los interesados del proyecto (Prioridad: P1)

El gerente registra a las personas y grupos que afectan al proyecto o se ven afectados por él: nombre, rol en el proyecto, organización, contacto, nivel de poder, nivel de interés y estrategia de involucramiento. Puede marcar a uno de ellos como sponsor. Al registrar el primer interesado, el entregable "Registro de interesados" de la fase de Inicio queda completo.

**Por qué esta prioridad**: el sponsor que aprueba el acta y las personas que aprueban cada paso de fase son interesados (ADR-002 D1). Sin el registro no se puede elaborar ni aprobar el acta, ni registrar aprobaciones ligadas a una persona.

**Prueba independiente**: en un proyecto en Inicio sin interesados, registrar uno y comprobar que aparece en el registro y que el entregable "Registro de interesados" pasa a completo.

**Escenarios de aceptación**:

1. **Dado** un gerente con un proyecto Activo, en cualquier fase, **cuando** registra un interesado con nombre, rol, poder, interés y estrategia de involucramiento, **entonces** el interesado queda en el registro del proyecto y el cambio queda en la bitácora de auditoría.
2. **Dado** un proyecto en Inicio sin interesados, **cuando** el gerente registra el primero, **entonces** el entregable "Registro de interesados" queda completo con un enlace al registro como evidencia.
3. **Dado** un interesado registrado, **cuando** el gerente edita sus datos, **entonces** el cambio se guarda y queda en la auditoría con el valor anterior y el nuevo.
4. **Dado** un formulario de interesado con datos inválidos (nombre vacío, poder o interés fuera de la escala, correo con formato inválido), **cuando** se envía, **entonces** se rechaza indicando el error junto a cada campo.
5. **Dado** un gerente, **cuando** intenta ver o modificar los interesados de un proyecto que no tiene asignado, **entonces** el sistema lo impide.
6. **Dado** el Superadmin, **cuando** consulta los interesados de cualquier proyecto, **entonces** los ve en modo lectura, sin poder crearlos, editarlos ni eliminarlos.

---

### Historia 2 - Elaborar el acta de constitución y obtener la aprobación del sponsor (Prioridad: P1)

El gerente redacta el acta de constitución: objetivo, justificación de negocio, alcance de alto nivel, presupuesto preliminar, fechas preliminares de inicio y fin, sponsor (elegido del registro de interesados), supuestos y restricciones. Puede guardarla como borrador y completarla en varias sesiones. Cuando está completa, registra la decisión del sponsor (aprobada o rechazada) con fecha, comentario y un adjunto opcional, como evidencia de una decisión que tomó el sponsor fuera del sistema. Si el sponsor la aprueba, los entregables "Acta de constitución" y "Aprobación del sponsor" quedan completos.

**Por qué esta prioridad**: el acta autoriza formalmente el proyecto y es el entregable central de Inicio; sin su aprobación el proyecto no puede pasar a Planificación.

**Prueba independiente**: en un proyecto en Inicio con un interesado marcado como sponsor, redactar el acta, registrar la aprobación del sponsor y comprobar que ambos entregables quedan completos y que la aprobación aparece en el historial del acta.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Inicio, **cuando** el gerente guarda el acta con solo algunos campos, **entonces** queda como borrador y puede seguir editándola.
2. **Dado** un acta en borrador sin todos los campos obligatorios, **cuando** el gerente intenta registrar la decisión del sponsor, **entonces** el sistema lo impide e indica qué campos faltan.
3. **Dado** un acta completa cuyo sponsor es un interesado registrado, **cuando** el gerente registra la aprobación del sponsor con fecha y comentario, **entonces** el acta pasa a Aprobada, los entregables "Acta de constitución" y "Aprobación del sponsor" quedan completos con un enlace al acta como evidencia, y la aprobación queda en el historial del acta y en la auditoría.
4. **Dado** un acta completa, **cuando** el gerente registra que el sponsor la rechazó con un comentario, **entonces** el acta vuelve a borrador, el rechazo queda en el historial y los entregables siguen pendientes.
5. **Dado** el formulario del acta, **cuando** la fecha preliminar de fin es anterior a la de inicio o el presupuesto es negativo, **entonces** se rechaza indicando el error junto al campo.
6. **Dado** un registro de decisión del sponsor con fecha futura, **cuando** se envía, **entonces** se rechaza.
7. **Dado** un acta aprobada en un proyecto que sigue en Inicio, **cuando** el gerente la reabre para modificarla, **entonces** el acta vuelve a Borrador, la aprobación anterior se conserva en el historial, los entregables "Acta de constitución" y "Aprobación del sponsor" vuelven a pendiente y hace falta una nueva aprobación del sponsor.
8. **Dado** un acta aprobada, **cuando** el gerente intenta editar sus campos sin reabrirla, **entonces** el sistema lo impide e indica que debe reabrirla.
9. **Dado** un gerente o el Superadmin, **cuando** intenta modificar el acta de un proyecto que no gestiona, **entonces** el sistema lo impide; el Superadmin la consulta en modo lectura.

---

### Historia 3 - Ver a los interesados en la matriz de poder e interés (Prioridad: P2)

El gerente y el Superadmin ven a los interesados del proyecto ubicados en una matriz de poder e interés de cuatro cuadrantes (gestionar de cerca, mantener satisfecho, mantener informado y monitorear), además de la tabla del registro. Cada cuadrante sugiere el tipo de involucramiento.

**Por qué esta prioridad**: ayuda a decidir cómo involucrar a cada interesado (dominio de Interesados de PMBOK 7), pero depende de que existan interesados (historia 1).

**Prueba independiente**: con cuatro interesados de distintos niveles de poder e interés, abrir la matriz y comprobar que cada uno aparece en el cuadrante correcto y que la misma información está disponible en una lista accesible sin depender de la posición visual.

**Escenarios de aceptación**:

1. **Dado** un proyecto con interesados, **cuando** se abre la matriz, **entonces** cada interesado aparece en el cuadrante que corresponde a su poder e interés (4 y 5 son nivel alto), con su nombre y sus valores visibles; por ejemplo, poder 5 e interés 2 va en "mantener satisfecho".
2. **Dado** la matriz, **cuando** se consulta con un lector de pantalla o con el teclado, **entonces** la misma información (interesado, cuadrante y estrategia) está disponible en texto, no solo por la posición o el color.
3. **Dado** un proyecto sin interesados, **cuando** se abre el registro o la matriz, **entonces** se muestra un estado vacío que explica cómo registrar el primero.
4. **Dado** un interesado al que se le cambia el poder o el interés, **cuando** se vuelve a abrir la matriz, **entonces** aparece en su nuevo cuadrante.

---

### Historia 4 - Avanzar a Planificación con la aprobación ligada a un interesado (Prioridad: P2)

Con los tres entregables obligatorios de Inicio completos, el gerente registra la aprobación del paso de fase eligiendo, del registro de interesados, a la persona que aprueba. El proyecto pasa a Planificación. Desde esta spec, toda aprobación de paso de fase (en cualquier fase) se liga a un interesado registrado, conservando su nombre y rol en el momento de la decisión.

**Por qué esta prioridad**: cierra el flujo de Inicio y cumple ADR-002 D1, pero el mecanismo de paso ya existe (spec 003); esta historia solo lo vincula al registro de interesados.

**Prueba independiente**: en un proyecto en Inicio con el acta aprobada y un interesado, registrar la aprobación del paso eligiendo al sponsor y comprobar que el proyecto queda en Planificación y que el registro del paso guarda el interesado, su nombre y su rol.

**Escenarios de aceptación**:

1. **Dado** un proyecto en Inicio con el acta aprobada y al menos un interesado, **cuando** el gerente registra la aprobación favorable del paso eligiendo a un interesado, **entonces** el proyecto pasa a Planificación y el registro del paso guarda el interesado, su nombre y su rol en ese momento.
2. **Dado** un proyecto en Inicio sin el acta aprobada, **cuando** el gerente intenta registrar la aprobación favorable del paso, **entonces** el sistema lo impide y lista los entregables que faltan.
3. **Dado** un proyecto en cualquier fase, **cuando** el gerente registra una aprobación de paso, **entonces** solo puede elegir como persona que aprueba a un interesado activo de ese proyecto.
4. **Dado** un interesado que aprobó un paso de fase, **cuando** después se edita su nombre o rol, **entonces** el registro del paso conserva el nombre y el rol que tenía al aprobar.

---

### Casos límite

- ¿Qué pasa si el gerente intenta eliminar a un interesado que es o fue sponsor del acta o que aprobó algo? El sistema lo impide y le sugiere desactivarlo; los registros históricos siempre conservan el nombre y el rol de quien aprobó.
- ¿Qué pasa si se desactiva a un interesado que aprobó un paso de fase? El registro del paso no cambia y sigue mostrando su nombre y rol; el interesado aparece como inactivo en el registro.
- ¿Qué pasa si se elimina o desactiva el último interesado activo de un proyecto en Inicio? El entregable "Registro de interesados" vuelve a pendiente.
- ¿Qué pasa si el gerente intenta marcar como sponsor a un segundo interesado? El proyecto solo tiene un sponsor; marcar a otro sustituye al anterior. Si el acta ya está aprobada, primero hay que reabrirla (FR-014).
- ¿Qué pasa con los proyectos de demostración que ya están en fases posteriores? Deben tener un acta aprobada y un registro de interesados coherentes con su historial de pasos de fase.
- ¿Qué pasa si el Superadmin retrocede el proyecto de Planificación a Inicio? El acta y el registro de interesados vuelven a ser editables según las reglas de la fase de Inicio, y su historial de aprobaciones se conserva.
- ¿Qué pasa si el proyecto está En pausa, Cerrado o Cancelado? El acta y el registro de interesados son de solo lectura para todos.
- ¿Qué pasa si dos personas editan el acta casi a la vez? Solo se aplica la primera; la segunda recibe un aviso de que el acta cambió y debe volver a cargarla.
- ¿Qué pasa con los registros de paso de fase creados antes de esta spec, que solo tienen nombre y rol? Se siguen mostrando con su nombre y rol, sin enlace a un interesado.
- ¿Qué pasa con un proyecto en Inicio que ya tenía esos entregables completados a mano antes de esta spec? Vuelven a pendiente al incorporar la spec (FR-016a) y el gerente debe registrar el acta y los interesados para avanzar.
- ¿Qué pasa si el gerente marca como completo a mano el entregable "Acta de constitución", "Registro de interesados" o "Aprobación del sponsor"? No es posible: esos tres entregables se completan solo a partir del acta y del registro.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Registro de interesados**

- **FR-001**: El gerente asignado DEBE poder registrar interesados en su proyecto con: nombre (obligatorio), rol en el proyecto (obligatorio), organización (opcional), correo de contacto (opcional), nivel de poder (obligatorio), nivel de interés (obligatorio) y estrategia de involucramiento (obligatoria, texto libre).
- **FR-002**: El nivel de poder y el de interés DEBEN expresarse con un número entero del 1 (mínimo) al 5 (máximo); 4 y 5 cuentan como nivel alto y 1 a 3 como nivel bajo. El sistema DEBE derivar de ellos el cuadrante de la matriz: gestionar de cerca (poder alto, interés alto), mantener satisfecho (poder alto, interés bajo), mantener informado (poder bajo, interés alto) y monitorear (poder bajo, interés bajo).
- **FR-003**: El gerente DEBE poder editar los datos de un interesado y desactivarlo indicando la fecha y un motivo. Un interesado inactivo sigue en el registro y en los historiales, no puede elegirse como sponsor ni como persona que aprueba, no aparece en la matriz salvo que se active un filtro para verlo, y puede reactivarse.
- **FR-003a**: El gerente DEBE poder eliminar un interesado solo si nunca se usó: no es ni fue sponsor del acta y no registró ninguna decisión del sponsor ni aprobación de paso de fase. En otro caso la eliminación DEBE rechazarse con un mensaje que sugiera desactivarlo.
- **FR-003b**: Mientras el proyecto esté en Inicio, el sponsor del acta NO DEBE poder desactivarse sin antes designar otro sponsor. Fuera de Inicio sí puede desactivarse; el acta conserva la copia de su nombre y rol.
- **FR-004**: El registro de interesados DEBE poder modificarse en cualquier fase mientras el proyecto esté Activo, porque es un documento vivo que usan las fases siguientes y las aprobaciones de paso; si el proyecto está En pausa, Cerrado o Cancelado es de solo lectura.
- **FR-005**: El gerente DEBE poder designar a un único interesado activo del proyecto como sponsor. El sponsor se designa en el acta de constitución, así que solo se cambia mientras el acta es editable (proyecto Activo, en Inicio y con el acta en Borrador); el registro de interesados lo muestra con la insignia "Sponsor".
- **FR-006**: Mientras el proyecto esté en Inicio, el entregable "Registro de interesados" DEBE quedar completo automáticamente cuando el proyecto tenga al menos un interesado activo, y volver a pendiente si deja de tenerlo.
- **FR-007**: El sistema DEBE mostrar los interesados en una tabla y en una matriz de poder e interés de cuatro cuadrantes. La matriz DEBE tener una alternativa en texto accesible (interesado, cuadrante y estrategia) y un estado vacío que explique qué hacer.

**Acta de constitución**

- **FR-008**: Cada proyecto DEBE tener como máximo un acta de constitución con: objetivo, justificación de negocio, alcance de alto nivel, presupuesto preliminar, fecha preliminar de inicio, fecha preliminar de fin, sponsor (un interesado del registro), supuestos y restricciones. Todos son obligatorios para solicitar la aprobación; supuestos y restricciones admiten varios elementos.
- **FR-009**: El gerente DEBE poder guardar el acta como borrador con campos incompletos y editarla en varias sesiones mientras el proyecto esté Activo y en Inicio.
- **FR-010**: El sistema DEBE validar que la fecha preliminar de fin no sea anterior a la de inicio y que el presupuesto preliminar sea un importe mayor que cero.
- **FR-011**: El gerente DEBE poder registrar la decisión del sponsor sobre un acta completa con: decisión (aprobada o rechazada), fecha de la decisión (no futura), comentario (obligatorio) y un adjunto opcional como evidencia (acta firmada, correo). La persona que decide es siempre el sponsor indicado en el acta.
- **FR-012**: Una decisión favorable DEBE dejar el acta en estado Aprobada y completar los entregables "Acta de constitución" y "Aprobación del sponsor" de la fase de Inicio, con un enlace al acta como evidencia. Una decisión de rechazo DEBE devolver el acta a borrador sin completar los entregables.
- **FR-013**: Cada decisión del sponsor DEBE quedar en un historial del acta, permanente y no editable: decisión, sponsor (con su nombre y rol en ese momento), fecha, comentario, adjunto, quién la registró y cuándo.
- **FR-014**: Un acta aprobada NO DEBE poder editarse directamente. Mientras el proyecto esté Activo y en Inicio, el gerente DEBE poder reabrirla indicando un motivo obligatorio: el acta vuelve a Borrador, la reapertura (motivo, quién y cuándo) queda en el historial del acta junto a la aprobación anterior, que se conserva, y los entregables "Acta de constitución" y "Aprobación del sponsor" vuelven a pendiente hasta una nueva aprobación del sponsor.
- **FR-015**: Fuera de la fase de Inicio, el acta DEBE ser de solo lectura y seguir consultable desde el proyecto.
- **FR-016**: Los entregables "Acta de constitución", "Registro de interesados" y "Aprobación del sponsor" NO DEBEN poder completarse ni reabrirse a mano: su estado depende solo del acta y del registro.
- **FR-016a**: Al incorporar esta spec, en los proyectos Activos que están en Inicio, los entregables "Acta de constitución", "Registro de interesados" y "Aprobación del sponsor" que se completaron a mano DEBEN volver a pendiente, con una entrada en la bitácora de auditoría por cada uno, y recalcularse a partir del acta y del registro. Los entregables de fases ya superadas no se modifican.

**Paso de fase ligado a un interesado**

- **FR-017**: Al registrar la aprobación de un paso de fase, en cualquier fase y también en el paso de Inicio a Planificación, el gerente DEBE elegir como persona que aprueba a cualquier interesado activo del proyecto; no se exige que sea el sponsor. El registro del paso DEBE guardar la referencia al interesado y una copia de su nombre y rol en el momento de la decisión.
- **FR-018**: Los registros de paso de fase anteriores a esta spec, que solo tienen nombre y rol, DEBEN seguir mostrándose sin cambios.

**Transversales**

- **FR-019**: Solo el gerente asignado DEBE poder crear o modificar el acta y el registro de interesados de su proyecto, y solo si el proyecto está Activo. El Superadmin DEBE poder consultarlos en modo lectura. Cualquier otro intento DEBE rechazarse.
- **FR-020**: Toda acción de esta spec que cree, modifique, desactive o elimine datos (interesado, sponsor, acta, decisión del sponsor) DEBE quedar en la bitácora de auditoría con quién, qué, cuándo, valor anterior y nuevo.
- **FR-021**: Los proyectos de demostración DEBEN incluir interesados y un acta coherentes con su fase: los que ya pasaron de Inicio tienen el acta aprobada y su sponsor registrado; los que están en Inicio muestran un avance parcial.
- **FR-022**: Las vistas de esta spec DEBEN estar en español, seguir la guía de diseño del proyecto (pestaña de la fase de Inicio dentro de la carpeta del proyecto) y cumplir WCAG 2.2 AA.

### Entidades clave

- **Interesado**: persona o grupo del proyecto con nombre, rol en el proyecto, organización, correo de contacto, nivel de poder, nivel de interés, cuadrante derivado, estrategia de involucramiento, si es el sponsor y estado (Activo o Inactivo, con fecha y motivo de la desactivación). Pertenece a un único proyecto. No es un usuario del sistema.
- **Acta de constitución**: documento único por proyecto con objetivo, justificación de negocio, alcance de alto nivel, presupuesto preliminar, fechas preliminares, sponsor (un interesado), supuestos, restricciones y estado (Borrador o Aprobada).
- **Decisión del sponsor**: registro permanente de una aprobación o un rechazo del acta, con el sponsor (referencia y copia de su nombre y rol), fecha, comentario, adjunto opcional, quién la registró y cuándo.
- **Registro de paso de fase** (de la spec 003): ahora incluye la referencia al interesado que aprueba, además de la copia de su nombre y rol.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: En el 100 % de los intentos, un proyecto en Inicio sin acta aprobada o sin interesados no puede pasar a Planificación (comprobado con tests).
- **SC-002**: En el 100 % de los intentos, un gerente no puede ver ni modificar el acta ni los interesados de un proyecto que no tiene asignado (comprobado con tests).
- **SC-003**: Un gerente registra un interesado en menos de 1 minuto y redacta un acta completa en menos de 10 minutos.
- **SC-004**: Al abrir la matriz, un usuario identifica en qué cuadrante está cada interesado en menos de 10 segundos, sin ayuda.
- **SC-005**: El 100 % de las aprobaciones del acta y de los pasos de fase registrados después de esta spec identifican al interesado que decidió, con su nombre y rol en ese momento.
- **SC-006**: Con los datos de demostración, cada proyecto que ya pasó de Inicio muestra su acta aprobada, su sponsor y al menos un interesado.

## Supuestos

- Los usuarios, roles, aislamiento por proyecto y bitácora de auditoría vienen de la spec 002; el proyecto, sus fases, sus entregables y el registro de pasos de fase vienen de la spec 003. Esta spec los usa a través del contrato del motor de fases y no los redefine.
- La plantilla de entregables de Inicio ya contiene "Acta de constitución", "Registro de interesados" y "Aprobación del sponsor" (spec 003). Si el Superadmin los desactiva en la plantilla, los proyectos nuevos no los tienen y esta spec no los completa.
- Por ADR-002 D1, el sponsor no es un usuario: el gerente registra la decisión que el sponsor tomó fuera del sistema, con evidencia opcional.
- La aprobación del sponsor sobre el acta y la aprobación del paso de Inicio a Planificación son dos registros distintos: la primera completa los entregables y la segunda mueve el proyecto de fase (mecanismo de la spec 003). La persona que aprueba el paso puede ser el sponsor u otro interesado.
- El presupuesto preliminar se expresa en una sola moneda (dólares estadounidenses); no hay conversión de monedas.
- Las fechas preliminares del acta son independientes de las fechas previstas del proyecto que registró el Superadmin: el acta no las modifica. Al crear el acta se proponen las del proyecto como valor inicial.
- Los interesados de un proyecto no se comparten con otros proyectos.
- La evaluación del nivel de compromiso de cada interesado (actual y deseado: desconoce, se resiste, neutral, apoya, lidera) queda fuera de esta spec; la estrategia de involucramiento se registra como texto libre.
- Los criterios de éxito medibles, los riesgos de alto nivel y los hitos resumidos del acta no están en el enunciado y quedan fuera de esta spec; los riesgos y el cronograma se trabajan en la spec 006.
- Los adjuntos de la decisión del sponsor siguen los mismos tipos y límites de tamaño que las evidencias de la spec 003.
