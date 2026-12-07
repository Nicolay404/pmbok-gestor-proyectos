# Especificación de la funcionalidad: CMI básico de proyecto y de portafolio

**Rama de la funcionalidad**: `005-cmi-basico`

**Creada**: 2026-12-07

**Estado**: Completa para planificación

**Entrada**: "Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual, el tiempo que lleva en ella, los entregables completos y pendientes y un semáforo de salud. El Superadmin necesita un cuadro de mando del portafolio con un resumen gerencial de todos los proyectos: distribución por fase y por gerente, proyectos con alertas y acceso al cuadro de mando de cada proyecto. Cada usuario solo ve los cuadros de mando que le corresponden según su rol. Los indicadores se presentan como bloques independientes para que más adelante cada usuario pueda personalizar su tablero."

## Clarifications

### Session 2026-12-07

Revisión de cobertura y consistencia con la constitución, el dominio de Medición del PMBOK 7.ª edición, `ADR-002`, `ADR-004`, la guía de diseño y las specs 002 a 004:

- Q: ¿Cómo se calculan los días que lleva un proyecto en su fase actual? → A: Se cuentan los días calendario transcurridos desde la fecha de la última transición de cambio de fase hacia la fase actual (avance o retroceso; los rechazos no reinician el conteo), o desde la fecha de creación del proyecto si permanece en Inicio sin transiciones previas. En proyectos cerrados o cancelados el conteo se congela en la fecha de cierre o cancelación y nunca es negativo.
- Q: ¿Qué reglas y umbrales por defecto determinan el semáforo de salud general en la spec 005? → A: Se evalúan reglas deterministas sobre datos reales con umbrales por defecto (15 días de advertencia y 30 días críticos en fase con obligatorios pendientes, y 7 días de aviso antes de la fecha fin planificada): **Rojo (Crítico)** si el proyecto activo superó su fecha fin planificada, lleva 30 o más días en su fase con entregables obligatorios pendientes, tiene gerente desactivado o inexistente, o está cancelado; **Ámbar (En riesgo)** si está en pausa, lleva entre 15 y 29 días en fase con obligatorios pendientes, tiene 7 días o menos hasta su fecha fin planificada, o su última aprobación en la fase actual fue rechazada; **Verde (En curso)** en los demás casos (incluidos proyectos cerrados formalmente). Cada estado Ámbar o Rojo explica el motivo concreto de la alerta.
- Q: ¿Cómo se organiza el acceso a los cuadros de mando por rol? → A: El Superadmin consulta el CMI consolidado del portafolio y puede abrir en modo lectura el CMI de cualquier proyecto. El Administrador (gerente) accede a una vista de cuadros de mando limitada exclusivamente a sus proyectos asignados y puede abrir el CMI de cada proyecto propio; si intenta abrir el CMI del portafolio o el CMI de un proyecto ajeno recibe acceso denegado.
- Q: ¿Qué queda explícitamente fuera de esta spec para la spec 010? → A: Las cuatro perspectivas completas del Balanced Scorecard con métricas de valor ganado (EVM), la edición de umbrales desde pantalla, la personalización interactiva del tablero (ocultar, reordenar, redimensionar y guardar vistas) y la exportación a PDF o Excel.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Cuadro de mando integral por proyecto (Prioridad: P1)

Un gerente de proyecto (o el Superadmin en modo lectura) abre el cuadro de mando de un proyecto y conoce de inmediato su fase actual en el ciclo de vida PMBOK 7, cuántos días lleva en esa fase, cuántos entregables están completos y pendientes (con detalle de los obligatorios que faltan para avanzar) y su semáforo de salud general con los motivos de alerta cuando corresponda.

**Por qué esta prioridad**: entrega visibilidad ejecutiva inmediata del desempeño de cada proyecto (dominio de Medición del PMBOK 7) cerrando el flujo principal del MVP.

**Prueba independiente**: abrir el cuadro de mando de proyectos en distintos estados (en curso, en pausa, con atraso y cerrado) y verificar que la fase actual, los días en fase, el conteo de entregables completos y pendientes y el semáforo coinciden exactamente con los registros del proyecto.

**Escenarios de aceptación**:

1. **Dado** un proyecto activo en cualquier fase del ciclo de vida, **cuando** el usuario autorizado abre su CMI, **entonces** visualiza la fase actual (nombre, posición en el ciclo de 5 fases y estado administrativo), el número exacto de días en la fase actual, el conteo de entregables completos y pendientes (obligatorios y totales) y el semáforo de salud con texto e icono.
2. **Dado** un proyecto con entregables obligatorios pendientes en su fase actual, **cuando** se consulta su CMI, **entonces** se listan los entregables pendientes con su dominio PMBOK 7 y un enlace directo a la fase para completarlos; si todos los obligatorios están completos, se indica claramente que está listo para solicitar aprobación de paso.
3. **Dado** un proyecto que avanzó o retrocedió de fase en una fecha conocida, **cuando** se consulta su CMI, **entonces** los días en la fase actual se calculan desde esa última transición de cambio de fase (sin reiniciarse por aprobaciones rechazadas).
4. **Dado** un proyecto que cumple una condición de riesgo o crítica (por ejemplo, en pausa, fecha fin vencida, rechazo reciente o permanencia prolongada en fase con pendientes), **cuando** se consulta su CMI, **entonces** el semáforo muestra "En riesgo" (ámbar) o "Crítico" (rojo) junto con la descripción clara de cada alerta activa.
5. **Dado** un proyecto cerrado formalmente, **cuando** se consulta su CMI, **entonces** muestra su estado cerrado con el conteo de días congelado al cierre, sin alertas falsas y en modo de solo lectura.

---

### Historia 2 - Cuadro de mando integral del portafolio (Prioridad: P1)

El Superadmin (líder de la PMO) accede al cuadro de mando consolidado del portafolio para supervisar todos los proyectos de la organización desde una sola vista: totales por salud, distribución de proyectos por fase, distribución de proyectos por gerente, listado priorizado de proyectos con alertas y acceso directo al CMI de cada proyecto.

**Por qué esta prioridad**: permite a la PMO detectar rápidamente cuellos de botella por fase, carga de trabajo por gerente y proyectos que requieren intervención.

**Prueba independiente**: iniciar sesión como Superadmin con proyectos sembrados en varias fases, gerentes y estados de salud, abrir el CMI del portafolio y comprobar que las sumas por fase, por gerente y por salud coinciden con el total real de proyectos y que cada enlace abre el CMI del proyecto correspondiente.

**Escenarios de aceptación**:

1. **Dado** un portafolio con proyectos en distintas fases y estados, **cuando** el Superadmin abre el CMI del portafolio, **entonces** ve la franja superior de indicadores totales (total de proyectos y conteo en verde, ámbar y rojo) que coincide con la base de datos.
2. **Dado** un Superadmin en el CMI del portafolio, **cuando** revisa la distribución por fase y por gerente, **entonces** ve el desglose visual y tabular de proyectos en las 5 fases del ciclo de vida y por cada gerente asignado (indicando si algún gerente está desactivado).
3. **Dado** que existen proyectos en estado crítico o en riesgo, **cuando** el Superadmin consulta el bloque de proyectos con alertas, **entonces** aparecen primero los proyectos críticos (rojo) y luego los en riesgo (ámbar), indicando el motivo de cada alerta y un acceso directo al CMI del proyecto.
4. **Dado** un Superadmin en el CMI del portafolio, **cuando** selecciona abrir el detalle de cualquier proyecto desde las alertas o la tabla resumen, **entonces** accede directamente al CMI de ese proyecto.
5. **Dado** un portafolio sin proyectos o sin proyectos con alertas, **cuando** el Superadmin abre el CMI del portafolio, **entonces** se muestran estados vacíos claros que explican la situación sin errores ni divisiones por cero.

---

### Historia 3 - Control de acceso y aislamiento por rol en los CMI (Prioridad: P1)

Cada usuario accede únicamente a los cuadros de mando permitidos para su rol: el Superadmin consulta el CMI del portafolio y el CMI de cualquier proyecto en modo lectura, mientras que el Administrador (gerente) solo consulta el resumen de sus propios cuadros de mando y el CMI de sus proyectos asignados, recibiendo acceso denegado ante el CMI del portafolio o cualquier proyecto ajeno.

**Por qué esta prioridad**: el aislamiento por proyecto y el principio de mínimo privilegio son requisitos no negociables de la constitución.

**Prueba independiente**: probar con un Superadmin y dos Administradores distintos que el gerente A ve su proyecto A, recibe acceso denegado al CMI del proyecto B y al CMI del portafolio, y que el Superadmin accede al CMI del portafolio y a los CMI de ambos proyectos.

**Escenarios de aceptación**:

1. **Dado** un Administrador asignado solo al proyecto A, **cuando** entra a la sección de Cuadro de mando, **entonces** ve únicamente sus proyectos asignados con sus indicadores y acceso a sus CMI, sin información de proyectos de otros gerentes.
2. **Dado** un Administrador, **cuando** intenta acceder directamente al CMI del portafolio por URL, **entonces** recibe una respuesta de acceso denegado en español.
3. **Dado** un Administrador asignado al proyecto A, **cuando** intenta abrir directamente el CMI del proyecto B (asignado a otro gerente), **entonces** recibe una respuesta de acceso denegado en español.
4. **Dado** un Superadmin activo, **cuando** accede al CMI del portafolio y al CMI de cualquier proyecto, **entonces** ambos cargan correctamente en modo consulta.
5. **Dado** un visitante no autenticado o un usuario desactivado, **cuando** intenta abrir cualquier CMI, **entonces** es redirigido al inicio de sesión sin exponer indicadores.

---

### Historia 4 - Exactitud de indicadores, umbrales por defecto y bloques independientes (Prioridad: P2)

Los indicadores de proyecto y portafolio se calculan directamente a partir de los registros vigentes del sistema (proyectos, fases, transiciones, entregables y gerentes) usando los umbrales predeterminados y se presentan como bloques (widgets) independientes en una cuadrícula coherente con la guía de diseño y accesible conforme a WCAG 2.2 AA.

**Por qué esta prioridad**: garantiza confianza en las cifras del CMI y prepara la arquitectura modular de widgets para que la spec 010 incorpore personalización sin rehacer los indicadores.

**Prueba independiente**: comprobar mediante pruebas numéricas con casos límite (0 entregables, 0 días en fase, umbrales exactos 14/15/29/30 días, fecha fin vencida hoy vs mañana, portafolio vacío) que los cálculos son exactos, que al completar un entregable o cambiar el estado de un proyecto el CMI refleja el cambio de inmediato y que los bloques mantienen accesibilidad y diseño responsivo.

**Escenarios de aceptación**:

1. **Dado** un proyecto al que se le completa un entregable obligatorio o se le cambia el estado administrativo, **cuando** se recarga el CMI del proyecto y del portafolio, **entonces** los conteos de entregables, el porcentaje de avance y el semáforo reflejan inmediatamente el nuevo estado sin datos obsoletos.
2. **Dado** un proyecto cuya fase actual tiene cero entregables obligatorios, **cuando** se calcula el porcentaje de avance, **entonces** el sistema evita divisiones por cero y muestra 100 % de obligatorios cubiertos.
3. **Dado** un usuario que navega por el CMI en escritorio o tableta (incluido solo con teclado), **cuando** revisa los indicadores y gráficos, **entonces** cada indicador se presenta en su propio bloque independiente con encabezados claros, cifras alineadas, semáforos acompañados de texto e icono y una representación textual o tabular accesible junto a cada gráfico.

---

### Casos límite

- ¿Qué pasa si un proyecto tiene 0 entregables obligatorios en su fase actual? El avance de obligatorios se reporta como 100 % (0 de 0 pendientes) sin división por cero.
- ¿Qué pasa si un proyecto fue creado hoy o acaba de avanzar de fase hoy? Los días en la fase actual se muestran como `0` días (nunca un valor negativo aunque existan diferencias horarias).
- ¿Qué pasa si una aprobación de paso fue rechazada en la fase actual? El rechazo no cambia la fase ni reinicia el contador de días en la fase, y genera una alerta de riesgo (ámbar) mientras no exista un avance posterior.
- ¿Qué pasa si un proyecto retrocede a una fase anterior? El contador de días en la fase actual se calcula a partir de la fecha en que el proyecto ingresó de nuevo a esa fase mediante el retroceso.
- ¿Qué pasa si un gerente no tiene ningún proyecto asignado al abrir Cuadro de mando? Se muestra un estado vacío claro explicando que aún no tiene proyectos asignados por la PMO.
- ¿Qué pasa si el portafolio no tiene ningún proyecto registrado? El CMI del portafolio muestra contadores en `0`, distribución en cero por cada fase y un estado vacío orientador sin errores.
- ¿Qué pasa si todos los proyectos están en estado saludable (verde)? El bloque de proyectos con alertas muestra una confirmación positiva indicando que no hay alertas activas.
- ¿Qué pasa si el gerente asignado a un proyecto activo fue desactivado? El proyecto aparece en estado crítico (rojo) con la alerta correspondiente tanto en su CMI como en el CMI del portafolio, indicando "(desactivado)" junto al nombre del gerente.
- ¿Qué pasa si en el CMI del portafolio se aplica un filtro con valor inválido en la URL? Los filtros inválidos se validan o ignoran de forma segura sin producir errores de servidor ni exponer proyectos no autorizados.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El sistema DEBE ofrecer un cuadro de mando integral por proyecto accesible desde la navegación del proyecto y desde el resumen de cuadros de mando.
- **FR-002**: El CMI de proyecto DEBE mostrar la fase actual del ciclo de vida PMBOK 7 (nombre, orden de 1 a 5, avance del ciclo y estado administrativo del proyecto).
- **FR-003**: El CMI de proyecto DEBE calcular y mostrar la cantidad de días transcurridos en la fase actual a partir de la última transición de cambio de fase (avance o retroceso) hacia dicha fase, o desde la creación del proyecto si no existen transiciones de ingreso; en proyectos cerrados o cancelados el cálculo DEBE congelarse en la fecha de finalización y nunca ser negativo.
- **FR-004**: El CMI de proyecto DEBE mostrar los entregables completos y pendientes de la fase actual (distinguiendo obligatorios y opcionales), el porcentaje de cumplimiento de obligatorios sin divisiones por cero, el total de entregables del proyecto, la lista de entregables pendientes con su dominio PMBOK 7 y si el proyecto cumple las condiciones para solicitar paso de fase.
- **FR-005**: El CMI de proyecto DEBE calcular y mostrar un semáforo de salud general (**En curso** / verde, **En riesgo** / ámbar, **Crítico** / rojo) aplicando los umbrales predeterminados sobre datos reales, acompañado siempre de texto, icono y el listado de alertas activas que explican el estado.
- **FR-006**: El sistema DEBE definir umbrales por defecto centralizados para la evaluación de salud: advertencia a los 15 días y estado crítico a los 30 días en la misma fase con obligatorios pendientes, aviso a los 7 días de la fecha fin planificada, estado crítico ante fecha fin vencida, gerente desactivado o proyecto cancelado, y estado en riesgo ante proyecto en pausa o rechazo de aprobación vigente.
- **FR-007**: El sistema DEBE ofrecer un cuadro de mando integral del portafolio exclusivo para el Superadmin con: resumen numérico por salud (total, en curso, en riesgo, crítico), distribución de proyectos por cada una de las 5 fases, distribución de proyectos por gerente, bloque priorizado de proyectos con alertas (críticos primero, luego en riesgo) y tabla gerencial con enlace directo al CMI de cada proyecto.
- **FR-008**: El CMI del portafolio DEBE incluir representaciones gráficas de la distribución por fase y por gerente (y el CMI de proyecto una representación gráfica de entregables completos frente a pendientes), acompañadas siempre de datos tabulares o textuales accesibles para lectores de pantalla y usuarios sin color.
- **FR-009**: El CMI del portafolio DEBE permitir al Superadmin filtrar la tabla resumen por estado de salud y por fase para enfocar la revisión en los proyectos que requieren atención.
- **FR-010**: El sistema DEBE autorizar el acceso a todos los cuadros de mando mediante reglas de autorización explícitas por rol y por proyecto: el Superadmin accede al CMI del portafolio y al CMI de cualquier proyecto en modo lectura; el Administrador accede solo al listado de cuadros de mando de sus proyectos asignados y al CMI de sus propios proyectos, recibiendo acceso denegado ante el CMI del portafolio o cualquier proyecto ajeno.
- **FR-011**: Los indicadores de ambos CMI DEBEN calcularse directamente sobre los registros vigentes del sistema reutilizando los servicios y métodos existentes del motor de fases, entregables y acta de constitución, sin duplicar reglas de dominio ni almacenar totales redundantes desincronizados.
- **FR-012**: Los indicadores de ambos CMI DEBEN estructurarse como bloques (widgets) independientes declarados en un catálogo centralizado con posición y tamaño en cuadrícula, preparando la personalización de la spec 010 sin habilitar aún dicha personalización.
- **FR-013**: La barra lateral de navegación DEBE incorporar el acceso "Cuadro de mando" (conduciendo al CMI del portafolio para el Superadmin y a "Mis cuadros de mando" para el Administrador) y la navegación interna del proyecto DEBE incorporar el enlace al CMI del proyecto.
- **FR-014**: Todas las vistas del CMI DEBEN estar completamente en español, respetar los tokens de `context/design/design-guidelines.md` (acento morado, pasteles por fase, semáforo exclusivo para salud con contraste AA y fuente monoespaciada para cifras), ser responsivas en escritorio y tableta y cumplir WCAG 2.2 nivel AA.
- **FR-015**: El CMI de proyecto DEBE mostrar, cuando exista un acta de constitución registrada (spec 004), un resumen informativo en solo lectura con el estado del acta, el sponsor y el presupuesto preliminar; si no existe, mostrar un aviso neutro sin error.

### Entidades clave

- **Resumen de salud del proyecto**: evaluación calculada en tiempo real compuesta por el nivel de semáforo (`green`, `amber`, `red`), su etiqueta e icono obligatorios y la lista de alertas activas (severidad y mensaje descriptivo).
- **Cuadro de mando de proyecto (CMI de proyecto)**: conjunto calculado de indicadores de un proyecto específico (fase actual, días en fase, resumen y detalle de entregables, salud, alertas y resumen del acta si existe) reutilizando las entidades `Project`, `ProjectStatusSetting`, `ProjectCharter` y `User`.
- **Cuadro de mando de portafolio (CMI de portafolio)**: consolidación gerencial de todos los proyectos para la PMO (contadores de salud, distribución por fase, distribución por gerente, lista priorizada de proyectos con alertas y filas de acceso al CMI de cada proyecto).
- **Definición de bloque (Widget de CMI)**: descriptor inmutable en catálogo con identificador único, título, alcance (`project` o `portfolio`), tamaño en columnas y orden por defecto, que desacopla la composición del tablero para la futura personalización de la spec 010.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El 100 % de las pruebas de autorización confirman que un Administrador accede únicamente al CMI de sus proyectos asignados y recibe acceso denegado en el 100 % de los intentos sobre el CMI del portafolio o el CMI de proyectos ajenos, mientras que el Superadmin accede al CMI del portafolio y al de cualquier proyecto.
- **SC-002**: El 100 % de las pruebas unitarias de cálculo (días en fase, entregables completos y pendientes, porcentaje de avance con cero obligatorios, semáforo con umbrales 14/15/29/30 días y agregación por fase y gerente) coinciden exactamente con los resultados esperados en casos normales y casos límite.
- **SC-003**: Cualquier cambio real en un proyecto (completar un entregable, pausar el proyecto, avanzar de fase o desactivar a su gerente) se refleja en el CMI de proyecto y en el CMI de portafolio en la siguiente consulta (0 % de divergencia frente a los registros).
- **SC-004**: El CMI de proyecto y el CMI de portafolio muestran todos sus indicadores en bloques independientes definidos en un catálogo reutilizable y cargan con los 5 proyectos de demostración en menos de 2 segundos.
- **SC-005**: Todas las vistas y gráficos del CMI cumplen WCAG 2.2 nivel AA (contraste verificado, foco visible, navegación por teclado, semáforos con texto e icono y tablas/textos accesibles equivalentes a cada gráfico) sin provocar regresiones en las funcionalidades de las specs 001 a 004.

## Supuestos y alcance

### Supuestos

- Los 5 proyectos sembrados por `DemoProjectSeeder` e `InitiationDemoSeeder` (specs 003 y 004) ya representan distintas fases y estados administrativos (incluyendo activos, en pausa y cerrado), por lo que la spec 005 funciona directamente sobre los datos semilla existentes sin necesidad de duplicar seeders.
- Los umbrales de salud de la spec 005 se mantienen como valores predeterminados de configuración hasta que la spec 010 habilite su edición por pantalla para el Superadmin.
- Los cálculos de valor ganado (PV, EV, AC, CPI, SPI, EAC) todavía no existen porque dependen de planificación y ejecución (specs 006 a 008), por lo que el semáforo básico de la spec 005 se apoya exclusivamente en los datos disponibles: fase, tiempo en fase, entregables, calendario preliminar, estado administrativo, aprobaciones y estado del gerente.

### Fuera de alcance

- Las cuatro perspectivas completas del Balanced Scorecard y sus KPIs de EVM, satisfacción, capacitación o rotación (specs 006 a 010).
- Personalización interactiva del tablero (mostrar, ocultar, reordenar, redimensionar widgets y guardar vistas), reservada para la spec 010.
- Configuración interactiva de umbrales de KPI por el Superadmin (spec 010).
- Exportación de cuadros de mando a PDF o Excel (spec 010).
- Funcionalidades de planificación, ejecución, control de cambios o cierre (specs 006 a 009).
