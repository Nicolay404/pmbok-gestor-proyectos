# Especificación de la funcionalidad: Portafolio de proyectos y motor de fases

**Rama de la funcionalidad**: `003-portafolio-fases`

**Creada**: 2026-12-06

**Estado**: Borrador

**Entrada**: El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar.

## Clarifications

### Session 2026-12-06

- Q: ¿Se puede volver a una fase anterior de un proyecto? → A: Sí, solo el Superadmin, solo a la fase inmediatamente anterior y con motivo obligatorio que queda en el historial de fases. Las aprobaciones anteriores se conservan y los entregables de la fase a la que vuelve quedan editables otra vez.
- Q: ¿Un cambio en la plantilla de entregables afecta a los proyectos existentes? → A: No. Cada proyecto recibe una copia de la plantilla vigente al crearse; los cambios posteriores solo afectan a los proyectos nuevos.
- Q: ¿Los estados del proyecto son una lista fija o un catálogo que administra el Superadmin? → A: Los 4 estados (Activo, En pausa, Cerrado, Cancelado) son fijos en su comportamiento; el Superadmin puede cambiar su nombre visible, descripción y color, pero no crear ni borrar estados.
- Q: ¿Puede el gerente adaptar la lista de entregables de su proyecto? → A: Sí, solo añadiendo entregables opcionales a fases no completadas de su proyecto; no puede quitar ni volver opcional un entregable obligatorio.
- Q: ¿Completar un entregable exige evidencia? → A: Los obligatorios exigen evidencia (archivo adjunto o enlace); los opcionales se completan solo con comentario opcional.
- Q: ¿Un proyecto Cancelado se puede reactivar? → A: No. Cancelado y Cerrado son estados finales; "reactivar" solo aplica a un proyecto En pausa.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Registrar proyectos y asignarles un gerente (Prioridad: P1)

El Superadmin (líder de la PMO) da de alta un proyecto con sus datos básicos y le asigna un gerente. El proyecto empieza en la fase Inicio. Más adelante puede editar sus datos o cambiar el gerente asignado.

**Por qué esta prioridad**: sin proyectos no existe nada que gestionar; es la base de todas las specs siguientes.

**Prueba independiente**: con un Superadmin y dos gerentes existentes, crear un proyecto, asignarlo a un gerente y comprobar que ese gerente lo ve y el otro no.

**Escenarios de aceptación**:

1. **Dado** un Superadmin, **cuando** registra un proyecto con nombre, descripción, fechas previstas de inicio y fin y un gerente, **entonces** el proyecto queda creado en la fase Inicio, en estado Activo, con sus entregables obligatorios de Inicio pendientes.
2. **Dado** un proyecto existente, **cuando** el Superadmin cambia el gerente asignado, **entonces** el nuevo gerente obtiene acceso, el anterior lo pierde y el cambio queda en la bitácora de auditoría con el valor anterior y el nuevo.
3. **Dado** un gerente, **cuando** intenta crear un proyecto o reasignar uno, **entonces** el sistema lo impide.
4. **Dado** un formulario de proyecto con datos inválidos (nombre vacío, fecha de fin anterior a la de inicio, gerente inexistente o que no tiene el rol de gerente), **cuando** se envía, **entonces** se rechaza indicando el error junto a cada campo.

---

### Historia 2 - Avanzar de fase con entregables completos y aprobación registrada (Prioridad: P1)

El gerente de un proyecto marca como completos los entregables obligatorios de la fase actual. Cuando todos lo están, registra la aprobación del paso (quién aprueba, fecha, decisión y comentario) y el proyecto pasa a la fase siguiente. Si falta algún entregable obligatorio, el paso no es posible y el sistema dice cuáles faltan.

**Por qué esta prioridad**: es el criterio de aceptación central del enunciado ("no se puede avanzar de fase sin los entregables obligatorios y la aprobación registrada") y el mecanismo que reutilizan las specs 004 a 009.

**Prueba independiente**: con un proyecto en Inicio, intentar avanzar con un entregable pendiente (debe fallar), completarlo, registrar la aprobación y comprobar que el proyecto queda en Planificación con el registro guardado.

**Escenarios de aceptación**:

1. **Dado** un proyecto con algún entregable obligatorio pendiente en la fase actual, **cuando** el gerente intenta avanzar, **entonces** el sistema lo impide y lista los entregables que faltan.
2. **Dado** un proyecto con todos los entregables obligatorios de la fase actual completos, **cuando** el gerente registra una aprobación favorable con la persona que aprueba, la fecha y un comentario, **entonces** el proyecto pasa a la fase siguiente y el paso queda registrado.
3. **Dado** un registro de aprobación con decisión "rechazado", **cuando** se guarda, **entonces** el proyecto permanece en la fase actual y el rechazo queda registrado con su comentario.
4. **Dado** un proyecto, **cuando** se intenta pasar a una fase que no es la inmediatamente siguiente (saltar fases), **entonces** el sistema lo impide.
5. **Dado** un proyecto en Cierre con todos sus entregables obligatorios completos y la aprobación registrada, **cuando** se cierra, **entonces** el proyecto pasa a estado Cerrado y queda en solo lectura.
6. **Dado** un gerente, **cuando** intenta completar entregables o avanzar de fase en un proyecto que no tiene asignado, **entonces** el sistema lo impide.
7. **Dado** un Superadmin, **cuando** consulta un proyecto, **entonces** ve su fase, sus entregables y su historial de aprobaciones en modo lectura, sin poder completar entregables ni avanzar de fase.
8. **Dado** un proyecto Activo que no está en Inicio, **cuando** el Superadmin lo retrocede a la fase inmediatamente anterior indicando un motivo, **entonces** el proyecto vuelve a esa fase, el retroceso queda en el historial de fases, las aprobaciones anteriores se conservan y los entregables de esa fase vuelven a ser editables por el gerente.
9. **Dado** un gerente, **cuando** intenta retroceder de fase, **entonces** el sistema lo impide.

---

### Historia 3 - Ver en qué fase está el proyecto y qué falta para avanzar (Prioridad: P1)

Al abrir un proyecto, cualquier usuario con acceso ve el indicador de progreso del ciclo de vida (las 5 fases, cuál es la actual, cuáles están completadas y cuáles bloqueadas) y la lista de entregables de la fase actual con su estado, más un aviso de cuántos entregables obligatorios faltan para avanzar.

**Por qué esta prioridad**: el enunciado exige navegación guiada por fases y un indicador que muestre qué falta para avanzar.

**Prueba independiente**: abrir un proyecto en Planificación con 2 de 4 entregables obligatorios completos y comprobar que el indicador marca Inicio como completada, Planificación como actual, las demás como bloqueadas, y que se avisa que faltan 2 entregables.

**Escenarios de aceptación**:

1. **Dado** un proyecto, **cuando** se abre, **entonces** el indicador muestra las 5 fases en orden, distingue con texto (no solo con color) la completada, la actual y las bloqueadas, y nombra la fase actual.
2. **Dado** un proyecto con entregables obligatorios pendientes, **cuando** se abre la fase actual, **entonces** se muestra "Te faltan N de M entregables obligatorios para avanzar" con la lista de los pendientes.
3. **Dado** un proyecto con todo completo en su fase, **cuando** se abre, **entonces** se indica que ya puede registrar la aprobación para avanzar.
4. **Dado** una fase anterior ya completada, **cuando** se consulta, **entonces** se ven sus entregables y el registro de su aprobación en solo lectura.

---

### Historia 4 - Consultar el portafolio con filtros (Prioridad: P2)

El Superadmin ve todos los proyectos de la organización en un listado con nombre, gerente, fase actual, estado y fecha de última modificación, y puede filtrarlos por fase, gerente y estado. El gerente ve el mismo listado limitado a sus proyectos.

**Por qué esta prioridad**: da la visión consolidada que necesita la PMO, pero depende de que existan proyectos (historia 1).

**Prueba independiente**: con 5 proyectos en distintas fases y gerentes, filtrar por fase "Ejecución" y por un gerente y comprobar que solo aparecen los proyectos que cumplen ambos filtros.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** abre el portafolio, **entonces** ve todos los proyectos con nombre, gerente, fase actual, estado y última modificación.
2. **Dado** el portafolio, **cuando** se combinan filtros por fase, gerente y estado, **entonces** solo aparecen los proyectos que cumplen todos los filtros, y cada filtro muestra cuántos proyectos tiene cada opción.
3. **Dado** un gerente, **cuando** abre el portafolio, **entonces** solo ve los proyectos que tiene asignados y no puede filtrar por otros gerentes.
4. **Dado** que ningún proyecto cumple los filtros, **cuando** se aplica la búsqueda, **entonces** se muestra un estado vacío que explica qué hacer (por ejemplo, quitar filtros).

---

### Historia 5 - Configurar los entregables obligatorios de cada fase (Prioridad: P2)

El Superadmin define, para cada una de las 5 fases, la lista de entregables: nombre, descripción, dominio de desempeño del PMBOK 7 al que contribuye y si es obligatorio. Esa lista es la plantilla que reciben los proyectos.

**Por qué esta prioridad**: permite adaptar el proceso (tailoring de PMBOK 7) sin cambiar el sistema; existe un catálogo inicial, así que el resto de historias funciona sin configurarlo.

**Prueba independiente**: añadir un entregable obligatorio a la plantilla de Planificación y comprobar que un proyecto nuevo lo recibe.

**Escenarios de aceptación**:

1. **Dado** el Superadmin, **cuando** añade, edita o desactiva un entregable de la plantilla de una fase, **entonces** el cambio queda guardado y en la bitácora de auditoría.
2. **Dado** un entregable de plantilla, **cuando** se guarda sin dominio de desempeño PMBOK 7, **entonces** se rechaza: todo entregable indica al menos un dominio.
3. **Dado** un proyecto nuevo, **cuando** se crea, **entonces** recibe una copia de la plantilla vigente de cada fase.
4. **Dado** un gerente, **cuando** intenta modificar la plantilla, **entonces** el sistema lo impide.

---

### Casos límite

- ¿Qué pasa si el Superadmin reasigna un proyecto mientras el gerente anterior lo tiene abierto? La siguiente acción del gerente anterior sobre ese proyecto debe rechazarse por falta de permiso.
- ¿Qué pasa si se cambia la plantilla de una fase después de crear proyectos? Los proyectos existentes conservan su lista; solo los nuevos reciben la plantilla modificada.
- ¿Qué pasa si el gerente intenta quitar un entregable obligatorio o volverlo opcional? El sistema lo impide; solo puede añadir entregables opcionales y quitar los que él añadió.
- ¿Qué pasa si el gerente intenta completar un entregable obligatorio sin adjunto ni enlace? Se rechaza e indica que falta la evidencia.
- ¿Qué pasa si una fase de la plantilla no tiene ningún entregable obligatorio? Se puede avanzar solo con la aprobación registrada.
- ¿Qué pasa si se intenta registrar la aprobación con fecha futura? Se rechaza; la fecha de aprobación no puede ser posterior a hoy.
- ¿Qué pasa si dos acciones de avance se envían casi a la vez para el mismo proyecto? Solo una debe tener efecto; la otra se rechaza porque la fase ya cambió.
- ¿Qué pasa con un proyecto Cerrado? Nadie puede modificarlo: solo lectura para todos.
- ¿Qué pasa si un gerente asignado es desactivado? Sus proyectos siguen existiendo y el Superadmin ve un aviso para reasignarlos.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El Superadmin DEBE poder registrar un proyecto con nombre, descripción, fechas previstas de inicio y fin y un gerente asignado; el proyecto empieza en la fase Inicio y en estado Activo.
- **FR-002**: El Superadmin DEBE poder editar los datos de un proyecto y cambiar su gerente asignado mientras el proyecto no esté Cerrado ni Cancelado.
- **FR-003**: Solo un usuario con rol de gerente (Administrador) y activo puede ser asignado a un proyecto; un proyecto tiene exactamente un gerente.
- **FR-004**: Un gerente DEBE ver y gestionar únicamente los proyectos que tiene asignados; cualquier intento sobre otro proyecto DEBE rechazarse.
- **FR-005**: El Superadmin DEBE ver todos los proyectos en modo lectura (fase, entregables y aprobaciones) sin poder completar entregables ni avanzar de fase.
- **FR-006**: Cada proyecto DEBE recorrer las fases en este orden fijo: Inicio, Planificación, Ejecución, Seguimiento y control, Cierre. No se puede saltar fases.
- **FR-006a**: Solo el Superadmin DEBE poder retroceder un proyecto Activo a la fase inmediatamente anterior, con un motivo obligatorio. El retroceso queda en el historial de fases (fase de origen y destino, motivo, quién y cuándo), conserva las aprobaciones anteriores y vuelve editables los entregables de la fase destino. No se puede retroceder desde Inicio ni en un proyecto Cerrado.
- **FR-007**: El Superadmin DEBE poder configurar, para cada fase, una plantilla de entregables con nombre, descripción, uno o más dominios de desempeño del PMBOK 7 y si el entregable es obligatorio.
- **FR-008**: Al crear un proyecto, el sistema DEBE copiarle la plantilla vigente de entregables de cada fase; los cambios posteriores a la plantilla no modifican proyectos existentes.
- **FR-008a**: El gerente DEBE poder añadir entregables opcionales (nombre, descripción y al menos un dominio de desempeño PMBOK 7) a la fase actual o a fases futuras de su proyecto, y quitar los opcionales que él añadió mientras sigan pendientes. No DEBE poder quitar entregables copiados de la plantilla ni cambiar si un entregable es obligatorio. Los entregables añadidos no cuentan para la regla de avance (FR-012).
- **FR-009**: El sistema DEBE incluir una plantilla inicial con al menos un entregable obligatorio por fase, alineada con los entregables mínimos del enunciado (por ejemplo, Acta de constitución, Registro de interesados y Aprobación del sponsor en Inicio).
- **FR-010**: El gerente DEBE poder marcar como completo o volver a pendiente un entregable de la fase actual de su proyecto, con un comentario opcional; el sistema guarda quién y cuándo lo hizo. Para marcar como completo un entregable obligatorio DEBE indicar evidencia: un archivo adjunto o un enlace al documento. Los opcionales no exigen evidencia. Al volver a pendiente, la evidencia anterior se conserva en la auditoría.
- **FR-011**: El gerente DEBE poder registrar la aprobación del paso de fase con: persona que aprueba (nombre y rol), fecha, decisión (aprobado o rechazado), comentario obligatorio y un adjunto opcional como evidencia.
- **FR-012**: El sistema DEBE impedir registrar una aprobación favorable si algún entregable obligatorio de la fase actual está pendiente, y DEBE informar cuáles faltan.
- **FR-013**: Una aprobación favorable DEBE mover el proyecto a la fase siguiente en la misma operación; una aprobación rechazada lo deja en la fase actual.
- **FR-014**: La aprobación favorable de la fase Cierre DEBE dejar el proyecto en estado Cerrado y en solo lectura para todos los usuarios.
- **FR-015**: Cada paso de fase (avance o retroceso) DEBE quedar registrado de forma permanente: fase de origen y destino, decisión, persona que aprueba, fecha de aprobación, comentario, adjunto, quién lo registró y cuándo. Los registros no se pueden editar ni borrar.
- **FR-016**: La vista de un proyecto DEBE mostrar el indicador de progreso del ciclo de vida con las 5 fases, distinguiendo con texto e icono la fase completada, la actual y las bloqueadas.
- **FR-017**: La vista de la fase actual DEBE indicar cuántos entregables obligatorios faltan y cuáles son, o que ya puede registrar la aprobación.
- **FR-018**: El portafolio DEBE listar los proyectos visibles para el usuario con nombre, gerente, fase actual, estado y fecha de última modificación, y DEBE permitir filtrar por fase, gerente (solo Superadmin) y estado, mostrando cuántos proyectos tiene cada opción de filtro.
- **FR-019**: El estado de un proyecto DEBE ser uno de: Activo, En pausa, Cerrado o Cancelado. El Superadmin puede poner un proyecto En pausa, reactivarlo o Cancelarlo con un motivo; Cerrado solo se alcanza por FR-014. Reactivar solo aplica a un proyecto En pausa: Cancelado y Cerrado son estados finales. Un proyecto En pausa, Cerrado o Cancelado no admite cambios de entregables ni de fase.
- **FR-019a**: El Superadmin DEBE poder editar el catálogo de estados: nombre visible, descripción y color de cada uno de los 4 estados. No se pueden crear ni borrar estados, y su comportamiento (FR-019) no cambia. El color elegido DEBE mantener contraste suficiente con el texto y el estado se muestra siempre con su nombre, no solo con el color.
- **FR-020**: Toda acción de esta spec que cree o modifique datos (proyecto, asignación, plantilla, entregable (incluidos los añadidos por el gerente), aprobación, estado, catálogo de estados) DEBE quedar en la bitácora de auditoría con quién, qué, cuándo, valor anterior y nuevo.
- **FR-021**: Los datos de demostración DEBEN incluir 5 proyectos en distintas fases y estados, repartidos entre los gerentes de demostración, con su historial de aprobaciones coherente con la fase en que están.
- **FR-022**: Las vistas de esta spec DEBEN estar en español, seguir la guía de diseño del proyecto (carpetas por proyecto, pestañas por fase) y cumplir WCAG 2.2 AA.

### Entidades clave

- **Proyecto**: nombre, descripción, fechas previstas de inicio y fin, gerente asignado, fase actual, estado, fecha de creación y de última modificación.
- **Fase**: una de las 5 fases del ciclo de vida, con su orden fijo.
- **Plantilla de entregable**: entregable tipo de una fase con nombre, descripción, dominios de desempeño PMBOK 7, si es obligatorio y si está activo.
- **Estado de proyecto**: uno de los 4 estados fijos, con nombre visible, descripción y color editables por el Superadmin.
- **Entregable del proyecto**: copia de un entregable de plantilla dentro de un proyecto, o entregable opcional añadido por el gerente (con su origen: plantilla o proyecto), con su estado (pendiente o completo), evidencia (archivo o enlace, obligatoria para completar los obligatorios), comentario, quién lo completó y cuándo.
- **Registro de paso de fase**: evidencia permanente de un avance o retroceso: tipo (avance o retroceso), fase de origen y destino, decisión o motivo, persona que aprueba (nombre y rol), fecha, comentario, adjunto opcional, quién lo registró y cuándo.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: En el 100 % de los intentos, un proyecto con algún entregable obligatorio pendiente no puede pasar de fase (comprobado con tests para las 5 fases).
- **SC-002**: En el 100 % de los intentos, un gerente no puede ver ni modificar un proyecto que no tiene asignado (comprobado con tests).
- **SC-003**: El Superadmin registra un proyecto y le asigna gerente en menos de 2 minutos.
- **SC-004**: Al abrir un proyecto, un usuario identifica la fase actual y qué le falta para avanzar en menos de 10 segundos, sin ayuda.
- **SC-005**: Con los datos de demostración, cualquier combinación de filtros del portafolio muestra el resultado en menos de 2 segundos.
- **SC-006**: Cada paso de fase de los datos de demostración tiene su registro de aprobación completo (fecha, persona que aprueba, decisión y comentario).

## Supuestos

- Los usuarios, los roles (Superadmin y Administrador), la autenticación y la bitácora de auditoría vienen de la spec 002; esta spec los usa y no los redefine.
- Por ADR-002 D1, no existe un rol de aprobador: la aprobación del paso la registra el gerente como evidencia de la decisión de otra persona (sponsor u otro interesado). Mientras no exista el registro de interesados (spec 004), la persona que aprueba se registra con nombre y rol; la spec 004 la vinculará con el registro de interesados.
- En esta spec los entregables se marcan como completos de forma manual, con evidencia en los obligatorios. Las specs 004 a 009 construyen el contenido real de cada entregable (acta, cronograma, etc.) y pueden completarlos automáticamente cuando su artefacto esté listo.
- El estado de salud (semáforo verde, ámbar, rojo) y los KPIs se calculan en la spec 005; esta spec solo maneja la fase y el estado administrativo del proyecto.
- El tamaño esperado es de decenas de proyectos (entorno académico); el portafolio no necesita paginación avanzada, pero sí ordenar por última modificación.
- Los adjuntos de evidencia (de entregables y de aprobaciones) son archivos comunes (PDF, imagen) de tamaño moderado; los límites concretos se fijan en el plan.
