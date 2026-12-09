# Especificación de la funcionalidad: CMI completo (Balanced Scorecard)

**Rama de la funcionalidad**: `010-cmi-completo`

**Creada**: 2026-12-09

**Estado**: Planificada (Fase 1: especificación y planificación)

**Entrada**: Descripción del usuario (roadmap §4, spec 010): "Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral: financiera (índice de desempeño de costo, desviación del presupuesto, estimación a la conclusión frente al presupuesto), cliente e interesados (entregables aceptados, satisfacción del sponsor, incidentes del cliente), procesos internos (índice de desempeño del cronograma, hitos cumplidos, cambios aprobados y rechazados, riesgos altos abiertos) y aprendizaje y crecimiento (lecciones aprendidas, capacitación, rotación del equipo). Cada indicador tiene una meta y umbrales de semáforo configurables por el Superadmin y muestra su tendencia en el tiempo. El cuadro del portafolio incluye un ranking de salud de los proyectos y el presupuesto total frente al ejecutado. Ambos cuadros se pueden exportar a PDF y a Excel. Cada usuario puede personalizar sus cuadros de mando: mostrar, ocultar, reordenar (también con teclado) y cambiar el tamaño de los indicadores, guardar vistas con filtros y restablecer el diseño; el Superadmin define el diseño por defecto de cada rol y puede fijar indicadores que no se pueden ocultar."

## Clarifications

### Session 2026-12-09

Decisiones de negocio derivadas del enunciado (`prompt.md` §4), `ADR-002` (D2), `ADR-005`, la guía de diseño (`context/design/design-guidelines.md` §6) y la inspección del estado real integrado en `main` (specs 005, 006, 007, 008 y 009):

- **Q1 (Satisfacción del sponsor frente a la spec 007):** ADR-002 D2 asignó inicialmente la captura de satisfacción del sponsor (1 a 5) a la spec 007, pero la implementación integrada en `main` no incluyó ese campo en la aceptación de entregables. ¿Cómo la cubre la spec 010 sin alterar la spec 007?
  **A:** La spec 010 incorpora su propio registro de evaluaciones de satisfacción del sponsor por proyecto (escala entera de 1 a 5, interesado activo evaluador, fecha, hito o entregable de referencia y comentario opcional) accesible desde el CMI del proyecto mientras el proyecto esté activo. El KPI calcula el promedio aritmético del período consultado sin modificar los artefactos ni esquemas de la spec 007.
- **Q2 (Incidentes del cliente frente a los incidentes de la spec 007):** El registro de incidentes integrado en la spec 007 no distingue un campo de origen interno o externo. ¿Cómo calcula la spec 010 el indicador "Incidentes del cliente"?
  **A:** Sin alterar el esquema de la spec 007, el indicador mide el conteo de incidentes sin resolver (abiertos o en resolución) del proyecto como indicador de impacto en la entrega al cliente, y muestra como contexto informativo los incidentes resueltos y la cantidad de rechazos de entregables registrados por el cliente en el historial de entregas.
- **Q3 (Capacitación y rotación del equipo según ADR-002 D2):** ¿Qué captura la spec 010 y qué reutiliza de la spec 006?
  **A:** Tal como establece ADR-002 D2, la spec 010 incorpora el registro de sesiones de capacitación por miembro del equipo (tema, horas, fecha y nota opcional) para calcular las horas promedio de capacitación por miembro activo; para la rotación del equipo reutiliza las fechas de ingreso y baja del registro de equipo de la spec 006 sin duplicarlas.
- **Q4 (Tendencia histórica de los 13 indicadores):** Los cortes formales de valor ganado de la spec 008 solo guardan métricas EVM. ¿Cómo se guarda la tendencia temporal del resto de indicadores?
  **A:** Los indicadores financieros y de cronograma (CPI, desviación del presupuesto, EAC frente a presupuesto y SPI) reutilizan directamente la serie cronológica de cortes EVM guardados de la spec 008; además, la spec 010 permite capturar cortes periódicos consolidados del CMI del proyecto (de forma manual por el gerente o el Superadmin y automáticamente al guardar un corte EVM o al cambiar el cierre) para conservar la evolución histórica de los 13 indicadores, complementada con las fechas reales de las colecciones de origen (evaluaciones de satisfacción, sesiones de capacitación, lecciones aprendidas y decisiones de cambio).
- **Q5 (Relación entre umbrales configurables y semáforos):** ¿Qué ocurre cuando el Superadmin modifica la meta o los umbrales de un indicador?
  **A:** Los cambios aplican de inmediato a todos los cálculos y vistas del CMI de proyecto, del CMI de portafolio y de las exportaciones generadas a partir de ese momento. Los cortes históricos guardados conservan sus valores numéricos originales y se reevalúan con claridad respecto a las metas vigentes, pudiendo el Superadmin restablecer los umbrales predeterminados del sistema en cualquier momento.
- **Q6 (Criterio de ranking de salud del portafolio):** ¿Cómo se ordenan los proyectos en el ranking de salud del portafolio, incluyendo proyectos en fases tempranas que aún no tienen líneas base congeladas?
  **A:** Cada proyecto recibe un índice compuesto determinista de 0 a 100 puntos calculado como el promedio de las puntuaciones de todos los indicadores evaluables (Verde = 100, Ámbar = 50, Rojo = 0), combinando el semáforo operativo base de la spec 005 con los KPIs del Balanced Scorecard que dispongan de datos. El ranking ordena por defecto de mayor a menor puntaje (con opción de invertir a críticos primero), desempatando por semáforo general, menor cantidad de KPIs en rojo y nombre del proyecto.
- **Q7 (Presupuesto total del portafolio frente al ejecutado):** ¿Qué presupuesto cuenta para proyectos que todavía no congelaron su línea base de costo?
  **A:** Para cada proyecto incluido en el filtro activo se toma la línea base de costo vigente si está congelada; si el plan está abierto se usa la suma de sus partidas presupuestarias; y si todavía no existe plan se usa el presupuesto preliminar del acta de constitución. El bloque muestra el total consolidado, el total ejecutado (suma de costos reales registrados), el porcentaje de ejecución, el saldo disponible y una nota transparente de cuántos proyectos cuentan con línea base congelada frente a presupuesto preliminar.
- **Q8 (Fidelidad de las exportaciones PDF y Excel):** ¿Qué debe coincidir entre pantalla y archivo exportado?
  **A:** Los archivos PDF y Excel se generan a partir del mismo cálculo en tiempo real que alimenta la vista web, aplicando exactamente los mismos filtros activos (fase, estado de salud, gerente, perspectiva, rango de fechas o fecha de corte), los umbrales configurados vigentes y la selección/orden de indicadores visibles del usuario actual (incluyendo siempre los indicadores obligatorios).
- **Q9 (Alcance de personalización y rol del Superadmin):** ¿Cómo interactúan las vistas personales con el diseño predeterminado por rol y los indicadores obligatorios?
  **A:** Cada usuario puede personalizar su tablero de proyecto (y, en el caso del Superadmin, su tablero de portafolio): ocultar indicadores opcionales, reordenar bloques (con puntero o teclado), elegir tamaño en columnas (1, 2 o 4), guardar vistas con nombre y sus filtros activos, y restablecer al diseño predeterminado de su rol. Cuando el Superadmin marca un indicador como obligatorio para un rol, ese bloque permanece visible en las vistas existentes y futuras de los usuarios de ese rol sin poder ocultarse, aunque conserva el orden elegido por el usuario si ya tenía personalización.
- **Q10 (Proyectos cerrados o cancelados):** ¿Cómo se comportan en el CMI completo?
  **A:** Permanecen consultables, visibles en el CMI del portafolio, incluidos en el ranking y exportables a PDF y Excel, en estricto modo de solo lectura (no admiten nuevos registros de satisfacción del sponsor, capacitación ni nuevos cortes manuales de CMI).

## Límites de alcance y reutilización

- **Reutiliza sin duplicar ni modificar contratos previos:**
  - **Spec 005 (CMI básico):** semáforo operativo base, fase actual, días en fase, avance de entregables de fase, distribución por fase y por gerente, proyectos con alertas, catálogo base de bloques y política de acceso por rol y proyecto.
  - **Spec 006 (Planificación):** actividades e hitos del cronograma, partidas de presupuesto, líneas base congeladas y registro de equipo con fechas de ingreso y baja.
  - **Spec 007 (Ejecución):** entregables derivados y su estado de aceptación, avance de tareas, costos reales registrados e incidentes del proyecto.
  - **Spec 008 (Seguimiento, control y cambios):** cálculos de valor ganado (BAC, PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC), cortes históricos de EVM, conteo de solicitudes de cambio aprobadas y rechazadas, resumen de riesgos altos abiertos y registro de lecciones aprendidas.
  - **Spec 009 (Cierre):** condición de solo lectura de proyectos cerrados y su participación en las métricas del portafolio.
- **Funcionalidades nuevas exclusivas de la Spec 010:**
  - Organización completa en las 4 perspectivas del Balanced Scorecard (13 KPIs con fórmula, fuente, meta, umbrales, semáforo y tendencia histórica).
  - Captura de evaluaciones de satisfacción del sponsor (1 a 5) y registro de capacitación del equipo (horas por miembro), más cortes históricos consolidados del CMI.
  - Administración de metas, umbrales, diseño predeterminado por rol e indicadores obligatorios por el Superadmin.
  - Ranking de salud del portafolio, presupuesto planificado frente a ejecutado y consolidado de perspectivas del portafolio.
  - Exportación a PDF y Excel de ambos cuadros de mando fiel a filtros y personalización.
  - Personalización de tableros por usuario (visibilidad, orden por puntero y teclado, tamaño de bloques, vistas guardadas con filtros y restablecimiento).
- **Fuera de alcance (pertenecen a Specs 011 y 012):**
  - Métricas de observabilidad de aplicación, Prometheus, Grafana y pruebas de carga en CI/CD (Spec 011).
  - Auditoría integral final de UX/accesibilidad de toda la aplicación, manuales de usuario globales y paquete de entrega final (Spec 012).

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Consultar el CMI completo del proyecto en cuatro perspectivas (Prioridad: P1)

Como Administrador (gerente del proyecto) o Superadmin (PMO), necesito consultar el cuadro de mando integral de un proyecto organizado en las cuatro perspectivas del Balanced Scorecard (financiera, cliente e interesados, procesos internos, y aprendizaje y crecimiento), viendo para cada uno de sus 13 indicadores el valor actual, la fórmula resumida, la fuente de datos, la meta vigente, el semáforo de desempeño y su tendencia histórica en el tiempo, así como registrar las mediciones de satisfacción del sponsor y capacitación del equipo necesarias para completar las perspectivas de cliente y aprendizaje.

**Por qué esta prioridad**: Constituye el núcleo funcional de la spec 010 y completa el dominio de desempeño de Medición del PMBOK 7.ª edición integrando los datos reales de planificación, ejecución y seguimiento en una sola vista estratégica.

**Prueba independiente**: Abrir el CMI de un proyecto con líneas base congeladas, tareas, costos reales, entregables aceptados, solicitudes de cambio, riesgos altos, lecciones aprendidas, evaluaciones de satisfacción del sponsor y sesiones de capacitación; verificar que las 4 perspectivas muestran exactamente los 13 indicadores con valores numéricos consistentes con los registros de origen, sus semáforos con texto e icono y sus gráficos y tablas de tendencia.

**Escenarios de aceptación**:

1. **Dado** un proyecto con líneas base congeladas y avance registrado en ejecución, **cuando** el gerente o el Superadmin abre el CMI del proyecto, **entonces** la perspectiva financiera muestra CPI, desviación del presupuesto (CV% y monto CV) y EAC frente a presupuesto (porcentaje y montos EAC, BAC y VAC) con valores idénticos a los del seguimiento EVM de la spec 008.
2. **Dado** un proyecto con entregables en ejecución, incidentes y evaluaciones de satisfacción del sponsor, **cuando** se consulta la perspectiva de cliente e interesados, **entonces** muestra el porcentaje y conteo de entregables aceptados, el promedio de satisfacción del sponsor (escala 1 a 5) y la cantidad de incidentes abiertos (con contexto de incidentes resueltos y rechazos de cliente).
3. **Dado** un proyecto con cronograma, hitos, solicitudes de cambio y riesgos registrados, **cuando** se consulta la perspectiva de procesos internos, **entonces** muestra SPI, porcentaje y fracción de hitos cumplidos, cantidad de cambios aprobados y rechazados (junto a pendientes y tasa de aprobación) y cantidad de riesgos altos abiertos.
4. **Dado** un proyecto con lecciones aprendidas, miembros del equipo (con fechas de ingreso y baja) y sesiones de capacitación registradas, **cuando** se consulta la perspectiva de aprendizaje y crecimiento, **entonces** muestra la cantidad de lecciones aprendidas, las horas promedio de capacitación por miembro activo y el porcentaje de rotación del equipo.
5. **Dado** un proyecto activo, **cuando** el gerente registra una evaluación de satisfacción del sponsor (interesado activo, puntuación 1 a 5, fecha, referencia y comentario opcional) o una sesión de capacitación (miembro del equipo, tema, horas mayores a cero y fecha), **entonces** el registro se guarda, queda auditado y el KPI correspondiente del CMI se recalcula de inmediato.
6. **Dado** un proyecto que aún no tiene líneas base congeladas o no posee registros para algún indicador (por ejemplo, sin evaluaciones de satisfacción o sin hitos definidos), **cuando** se abre su CMI, **entonces** esos indicadores muestran claramente "Sin datos" con la explicación del requisito faltante, sin errores ni divisiones por cero, mientras los demás indicadores con datos se calculan con normalidad.
7. **Dado** un proyecto con dos o más cortes históricos (cortes EVM de la spec 008 o cortes del CMI de la spec 010), **cuando** el usuario consulta la tendencia de un indicador, **entonces** visualiza la serie temporal en un gráfico de tendencia y en una tabla de datos accesible con fechas y valores exactos, y puede filtrar por rango de fechas o fecha de corte.

---

### Historia de usuario 2 - Configurar metas y umbrales de semáforo por el Superadmin (Prioridad: P1)

Como Superadmin (PMO), necesito configurar la meta y los umbrales de semáforo (verde, ámbar y rojo) de cada uno de los 13 indicadores del Balanced Scorecard y de los umbrales operativos base, así como restablecer los valores predeterminados cuando sea necesario, para adaptar los criterios de control a las políticas de la organización y ver el efecto inmediato en todos los cuadros de mando.

**Por qué esta prioridad**: El enunciado y el roadmap exigen que metas y umbrales sean configurables por el Superadmin y que todo cambio se refleje de forma inmediata y verificable en los semáforos.

**Prueba independiente**: Iniciar sesión como Superadmin, modificar el umbral verde del CPI (por ejemplo, de 0.95 a 0.98) y verificar que un proyecto con CPI de 0.96 pasa de semáforo "En curso" (verde) a "En riesgo" (ámbar) tanto en su CMI de proyecto como en el CMI del portafolio, y que el cambio queda registrado en la auditoría.

**Escenarios de aceptación**:

1. **Dado** un Superadmin autenticado, **cuando** accede a la configuración de metas y umbrales del CMI, **entonces** visualiza los 13 indicadores agrupados por perspectiva con su dirección de evaluación (mayor es mejor o menor es mejor), meta actual, umbral verde, umbral ámbar y descripción de la fórmula.
2. **Dado** un indicador de dirección "mayor o igual es mejor" (por ejemplo CPI, SPI, entregables aceptados o satisfacción del sponsor), **cuando** el Superadmin guarda nuevos valores donde umbral verde es mayor que umbral ámbar, **entonces** la configuración se persiste, se registra en auditoría con valores anteriores y nuevos, y todos los semáforos se recalculan de inmediato.
3. **Dado** un indicador de dirección "menor o igual es mejor" (por ejemplo EAC frente a presupuesto, incidentes abiertos, riesgos altos abiertos o rotación), **cuando** el Superadmin intenta guardar un umbral verde mayor que el umbral ámbar (inconsistente), **entonces** el sistema rechaza el cambio con un mensaje claro en español junto al campo y conserva la configuración vigente.
4. **Dado** un Superadmin que modificó metas o umbrales, **cuando** ejecuta la acción "Restablecer valores predeterminados" (para un indicador o para todo el catálogo), **entonces** se restauran los valores de fábrica documentados, se audita la restauración y los semáforos reflejan nuevamente los criterios predeterminados.
5. **Dado** un usuario con rol Administrador, **cuando** intenta acceder a la pantalla o enviar cambios a la configuración de metas y umbrales, **entonces** el sistema deniega el acceso (respuesta 403) y no altera ningún umbral.

---

### Historia de usuario 3 - Consultar el CMI completo del portafolio (ranking de salud y presupuesto) (Prioridad: P2)

Como Superadmin (PMO), necesito consultar en el cuadro de mando del portafolio un ranking de salud de todos los proyectos, la comparación entre el presupuesto total planificado y el presupuesto ejecutado, y los indicadores generales consolidados del portafolio, conservando los bloques del CMI básico de la spec 005 y pudiendo filtrar por fase, estado de salud, gerente y período.

**Por qué esta prioridad**: Permite a la PMO priorizar intervenciones sobre los proyectos críticos y controlar la ejecución financiera agregada de todo el portafolio de desarrollo de software.

**Prueba independiente**: Con al menos cinco proyectos en distintas fases y estados de salud, abrir el CMI del portafolio como Superadmin y comprobar que el ranking ordena los proyectos según su índice compuesto de salud (0 a 100), que el total planificado y el total ejecutado coinciden con la suma exacta de cada proyecto y que aplicar filtros actualiza consistentemente las vistas y gráficos.

**Escenarios de aceptación**:

1. **Dado** varios proyectos en el portafolio en distintas fases y niveles de salud, **cuando** el Superadmin abre el CMI del portafolio, **entonces** visualiza el ranking de salud con posición, nombre con enlace directo al CMI del proyecto, fase, gerente, puntaje compuesto (0 a 100), semáforo (texto, icono y color), conteo de KPIs en verde/ámbar/rojo, CPI y SPI.
2. **Dado** el ranking de salud del portafolio, **cuando** el Superadmin alterna el criterio de ordenación entre "Mejor salud primero" y "Más críticos primero", **entonces** el ranking se reordena de manera determinista respetando las reglas de desempate documentadas.
3. **Dado** proyectos con líneas base de costo congeladas, planes abiertos o presupuestos preliminares del acta y costos reales registrados, **cuando** el Superadmin consulta el bloque de presupuesto del portafolio, **entonces** ve el presupuesto planificado total, el presupuesto ejecutado total, el porcentaje de ejecución, el saldo restante, el gráfico comparativo por proyecto, una tabla accesible con las cifras exactas y la indicación de cuántos proyectos tienen línea base congelada frente a presupuesto preliminar.
4. **Dado** el CMI del portafolio, **cuando** el Superadmin consulta los indicadores generales consolidados, **entonces** visualiza los agregados de las cuatro perspectivas (CPI y SPI ponderados del portafolio, porcentaje global de entregables aceptados, satisfacción promedio de sponsors, total de incidentes abiertos, total de riesgos altos abiertos, total de lecciones aprendidas, horas promedio de capacitación y rotación global).
5. **Dado** filtros activos en el CMI del portafolio (por salud, fase, gerente o fecha de corte), **cuando** se aplican, **entonces** el ranking, el comparativo presupuestario y la tabla de proyectos reflejan exactamente el subconjunto filtrado, manteniendo los enlaces al detalle de cada proyecto.

---

### Historia de usuario 4 - Exportar cuadros de mando a PDF y Excel con fidelidad exacta (Prioridad: P2)

Como Superadmin o Administrador, necesito exportar a PDF y a Excel el cuadro de mando del proyecto (y, como Superadmin, el cuadro de mando del portafolio) obteniendo un documento profesional con exactamente los mismos indicadores, valores, semáforos, filtros aplicados y configuración visible que se muestran en pantalla.

**Por qué esta prioridad**: Permite compartir informes ejecutivos con sponsors, comités de dirección y auditorías sin transcripción manual ni discrepancias numéricas.

**Prueba independiente**: Aplicar un filtro específico en el CMI del portafolio (por ejemplo, fase "Seguimiento y control") o una fecha de corte en el CMI de un proyecto, exportar a PDF y a Excel, y verificar que ambos archivos se descargan con tipo de contenido válido, incluyen la marca temporal, los filtros aplicados y los mismos valores exactos de cada KPI y proyecto visibles en pantalla.

**Escenarios de aceptación**:

1. **Dado** el CMI de un proyecto consultado con una fecha de corte o rango de fechas y la personalización activa del usuario, **cuando** el usuario exporta a PDF, **entonces** se descarga un archivo PDF legible que incluye los datos generales del proyecto, la fecha de generación, los filtros aplicados y las perspectivas e indicadores visibles con sus valores, metas, umbrales, semáforos en texto y resumen de tendencia.
2. **Dado** el CMI de un proyecto, **cuando** el usuario exporta a Excel, **entonces** se descarga un libro `.xlsx` válido con hojas estructuradas (resumen y KPIs por perspectiva, y serie histórica de tendencias) cuyas cifras numéricas coinciden exactamente con los valores mostrados en pantalla.
3. **Dado** el CMI del portafolio con filtros activos (por ejemplo, `salud=red` o `fase=execution` o un gerente concreto), **cuando** el Superadmin exporta a PDF o a Excel, **entonces** el archivo contiene únicamente los proyectos del filtro aplicado, sus puntajes de ranking, el resumen de presupuesto planificado frente a ejecutado y los indicadores generales correspondientes a esos mismos parámetros.
4. **Dado** un usuario con rol Administrador, **cuando** intenta exportar el CMI del portafolio o el CMI de un proyecto que no le pertenece, **entonces** el sistema bloquea la exportación con respuesta 403 y no genera ni entrega archivo alguno.
5. **Dado** cualquier exportación realizada (PDF o Excel), **cuando** se completa, **entonces** queda registrada en la bitácora de auditoría con usuario, tipo de cuadro (proyecto o portafolio), formato, proyecto (si aplica) y filtros empleados.

---

### Historia de usuario 5 - Personalizar cuadros de mando por usuario y definir diseños por rol (Prioridad: P3)

Como usuario autenticado (Superadmin o Administrador), necesito personalizar mis cuadros de mando mostrando u ocultando indicadores opcionales, reordenando bloques mediante puntero o mediante teclado, cambiando su tamaño en la cuadrícula, guardando vistas personalizadas con filtros y restableciendo el diseño predeterminado; y como Superadmin, necesito definir el diseño predeterminado para cada rol y fijar indicadores obligatorios que nadie pueda ocultar.

**Por qué esta prioridad**: Cumple con el requisito de tableros adaptables del enunciado y de `context/design/design-guidelines.md` §6, asegurando al mismo tiempo que la PMO garantice la visibilidad de indicadores críticos de gobierno y que toda interacción sea accesible por teclado (WCAG 2.2 AA).

**Prueba independiente**: Como Superadmin, fijar "Índice de desempeño de costo (CPI)" como obligatorio y definir un orden por defecto para el rol Administrador; luego iniciar sesión como Administrador, ocultar un bloque opcional, mover otro bloque usando únicamente teclado ("Mover antes" / "Mover después"), cambiar un bloque de tamaño 1 a 2 columnas, guardar una vista con filtros, recargar la página para verificar persistencia, comprobar que el bloque obligatorio no puede ocultarse y finalmente restablecer el diseño por defecto.

**Escenarios de aceptación**:

1. **Dado** un usuario en su CMI de proyecto (o Superadmin en su CMI de portafolio), **cuando** abre el panel de personalización y oculta un indicador opcional o cambia su tamaño entre 1, 2 o 4 columnas, **entonces** la preferencia se persiste para ese usuario y se mantiene al recargar o iniciar una nueva sesión.
2. **Dado** un usuario que navega únicamente con teclado, **cuando** utiliza los controles "Mover antes" y "Mover después" de un indicador en el panel o en la cabecera del bloque, **entonces** el bloque cambia de posición de forma idéntica al arrastre con puntero, el foco se conserva de forma predecible y una región anunciadora accesible comunica la nueva posición (por ejemplo, "Bloque movido a la posición 2 de 8").
3. **Dado** un usuario con filtros activos y una distribución personalizada de bloques, **cuando** guarda una vista personalizada con un nombre descriptivo (por ejemplo, "Seguimiento financiero mensual"), **entonces** la vista queda disponible en su selector de vistas guardadas, puede cargarla en un clic aplicando simultáneamente diseño y filtros, y puede eliminar vistas guardadas que ya no necesite.
4. **Dado** un usuario que ha personalizado su tablero, **cuando** pulsa "Restablecer diseño", **entonces** se elimina su distribución personalizada para ese tablero y el CMI vuelve inmediatamente al diseño predeterminado vigente para su rol (conservando sus vistas guardadas solo si así lo elige o dejando la vista activa en el diseño base).
5. **Dado** un Superadmin en la administración de diseños por rol, **cuando** define el orden, tamaños predeterminados e indicadores obligatorios para el rol "Administrador" o para el rol "Superadmin", **entonces** todos los usuarios de ese rol sin personalización ven el nuevo diseño y los indicadores marcados como obligatorios aparecen bloqueados (no ocultables) incluso en usuarios que ya tenían personalizaciones previas.
6. **Dado** un Administrador que intenta enviar una petición manipulada para ocultar un indicador marcado como obligatorio por el Superadmin, **entonces** el sistema rechaza la ocultación manteniendo visible el indicador obligatorio.

---

### Historia de usuario 6 - Garantizar aislamiento por proyecto, permisos por rol y auditoría (Prioridad: P3)

Como responsable de seguridad y gobierno PMO, necesito que todas las capacidades nuevas del CMI completo (captura de satisfacción y capacitación, cortes históricos, configuración de umbrales y diseños por rol, personalización y exportaciones) respeten estrictamente el aislamiento por proyecto, el principio de mínimo privilegio y la trazabilidad en la bitácora de auditoría.

**Por qué esta prioridad**: Constituye un principio no negociable de la constitución del proyecto (Principio II y Principio XII) y protege la confidencialidad entre gerentes de distintos proyectos.

**Prueba independiente**: Verificar con una matriz de pruebas de autorización que un Administrador nunca puede ver, exportar ni registrar satisfacción/capacitación/cortes en proyectos ajenos, nunca puede acceder a `/cmi/portafolio` ni a la configuración de umbrales o diseños por rol, y que los proyectos cerrados o cancelados solo admiten lectura y exportación.

**Escenarios de aceptación**:

1. **Dado** un Administrador asignado al Proyecto A, **cuando** intenta consultar, exportar o registrar satisfacción del sponsor, capacitación o cortes de CMI en el Proyecto B (asignado a otro gerente), **entonces** el sistema responde 403 sin revelar datos del Proyecto B.
2. **Dado** un proyecto en estado "Cerrado" o "Cancelado", **cuando** el gerente asignado o el Superadmin abre su CMI, **entonces** puede consultar todos los KPIs, las tendencias y exportar a PDF y Excel, pero no puede registrar nuevas evaluaciones de satisfacción, sesiones de capacitación ni cortes manuales (acciones deshabilitadas en vista y bloqueadas en el servidor).
3. **Dado** un Superadmin, **cuando** consulta el CMI de cualquier proyecto del portafolio, **entonces** puede visualizarlo, exportarlo y personalizar su propia vista del tablero, respetando las reglas de solo lectura operativa sobre la ejecución del gerente y manteniendo exclusividad sobre la configuración global de metas, umbrales y diseños predeterminados.
4. **Dado** un usuario desactivado o sin autenticar, **cuando** intenta acceder a cualquier ruta de consulta, configuración, personalización o exportación del CMI, **entonces** el sistema bloquea el acceso y redirige al inicio de sesión.

---

### Casos límite

- **División por cero o ausencia de datos base:** cuando `AC = 0` (CPI indefinido), `PV = 0` (SPI indefinido), `EV = 0` (CV% indefinido), `BAC = 0` o `EAC = null` (EAC vs. BAC indefinido), `total_entregables = 0`, `total_hitos = 0`, cero evaluaciones de satisfacción o cero miembros de equipo, el indicador devuelve estado "Sin datos" (sin semáforo coloreado ni error 500) y no penaliza el puntaje compuesto del ranking.
- **Proyecto en fase temprana (Inicio o Planificación sin líneas base congeladas):** los indicadores EVM muestran "Sin datos (requiere líneas base congeladas)", mientras los indicadores disponibles (por ejemplo, salud operativa base, equipo, riesgos altos abiertos, lecciones aprendidas, satisfacción o capacitación) se muestran normalmente.
- **Portafolio vacío o filtro sin coincidencias:** el ranking, el comparativo de presupuesto y la exportación muestran un estado vacío claro en español con totales en cero y sin fallos en gráficos ni en generadores PDF/Excel.
- **Cambio de umbrales con valores límite exactos:** en indicadores "mayor o igual es mejor", si `valor == umbral_verde` el semáforo es Verde y si `valor == umbral_ambar` el semáforo es Ámbar; en indicadores "menor o igual es mejor", si `valor == umbral_verde` es Verde y si `valor == umbral_ambar` es Ámbar.
- **Indicador obligatorio en vistas guardadas antiguas:** si un usuario guardó una vista personalizada antes de que el Superadmin marcara un indicador como obligatorio, al cargar esa vista el indicador obligatorio se muestra igualmente (agregado al final si estaba ausente en la vista guardada).
- **Límite de vistas guardadas y longitud de textos:** un usuario puede guardar hasta 10 vistas personalizadas por tipo de tablero con nombres únicos y claros; si intenta superar el límite o usar caracteres inválidos, recibe un mensaje de validación comprensible.
- **Rotación del equipo con incorporaciones recientes:** si el conteo de miembros activos al inicio del período es cero pero hubo incorporaciones durante el período, el promedio del período usa `(0 + activos_fin) / 2` cuando `activos_fin > 0` o el total de miembros incorporados en el período si todos causaron baja, evitando división por cero.
- **Exportación con nombres de archivo seguros y acentos:** los archivos PDF y Excel descargados usan nombres sanitizados con fecha (`cmi-proyecto-<slug>-YYYY-MM-DD.pdf/.xlsx` y `cmi-portafolio-YYYY-MM-DD.pdf/.xlsx`) y codificación UTF-8 correcta para tildes y eñes.

## Requisitos *(obligatorio)*

### Catálogo maestro de los 13 indicadores del Balanced Scorecard

Cada indicador del CMI de proyecto pertenece exactamente a una de las cuatro perspectivas y se evalúa según esta definición normativa:

| Código | Perspectiva | Dominio PMBOK 7 | Nombre | Fórmula de cálculo | Fuente de datos | Dirección | Meta por defecto | Verde | Ámbar | Rojo | Tendencia histórica |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `cpi` | Financiera | Medición | Índice de desempeño de costo (CPI) | `EV / AC` | Spec 008 (cálculo EVM) | `>=` | `1.00` | `>= 0.95` | `>= 0.85` | `< 0.85` | Cortes EVM (Spec 008) y cortes CMI (Spec 010) |
| `budget_deviation` | Financiera | Medición | Desviación del presupuesto (CV%) | `((EV - AC) / EV) * 100` (junto a `CV = EV - AC`) | Spec 008 (cálculo EVM) | `>=` | `0.0 %` | `>= -5.0 %` | `>= -15.0 %` | `< -15.0 %` | Cortes EVM (Spec 008) y cortes CMI (Spec 010) |
| `eac_vs_bac` | Financiera | Medición | Estimación a la conclusión frente al presupuesto | `(EAC / BAC) * 100` (junto a `EAC`, `BAC` y `VAC`) | Spec 008 (cálculo EVM) | `<=` | `100.0 %` | `<= 105.0 %` | `<= 115.0 %` | `> 115.0 %` | Cortes EVM (Spec 008) y cortes CMI (Spec 010) |
| `accepted_deliverables` | Cliente e interesados | Entrega | Entregables aceptados | `(entregables aceptados / entregables totales derivados) * 100` | Spec 007 (entregables y aceptación) | `>=` | `100.0 %` | `>= 90.0 %` | `>= 70.0 %` | `< 70.0 %` | Cortes CMI (Spec 010) e historial de aceptación |
| `sponsor_satisfaction` | Cliente e interesados | Interesados | Satisfacción del sponsor | `SUM(puntuacion) / COUNT(evaluaciones)` (escala 1 a 5) | Spec 010 (evaluaciones de satisfacción) | `>=` | `4.5` | `>= 4.0` | `>= 3.0` | `< 3.0` | Evaluaciones por fecha y cortes CMI |
| `client_incidents` | Cliente e interesados | Entrega | Incidentes del cliente | Cantidad de incidentes sin resolver (abiertos o en resolución); muestra resueltos y rechazos de entrega como contexto | Spec 007 (incidentes y entregas) | `<=` | `0` | `<= 1` | `<= 3` | `> 3` | Cortes CMI e historial de incidentes |
| `spi` | Procesos internos | Medición | Índice de desempeño del cronograma (SPI) | `EV / PV` | Spec 008 (cálculo EVM) | `>=` | `1.00` | `>= 0.95` | `>= 0.85` | `< 0.85` | Cortes EVM (Spec 008) y cortes CMI (Spec 010) |
| `milestones_completed` | Procesos internos | Planificación y Entrega | Hitos cumplidos | `(hitos con 100 % de avance en sus tareas / total de hitos del cronograma) * 100` | Spec 006 (cronograma/línea base) y Spec 007 (avance) | `>=` | `100.0 %` | `>= 90.0 %` | `>= 75.0 %` | `< 75.0 %` | Cortes CMI (Spec 010) |
| `changes_ratio` | Procesos internos | Trabajo del proyecto | Cambios aprobados y rechazados | Conteo de cambios aprobados (semáforo de estabilidad); muestra aprobados, rechazados, pendientes y tasa de aprobación `%` | Spec 008 (solicitudes de cambio) | `<=` | `2` | `<= 3` | `<= 6` | `> 6` | Decisiones por fecha y cortes CMI |
| `high_open_risks` | Procesos internos | Incertidumbre | Riesgos altos abiertos | Cantidad de riesgos con nivel alto en estado abierto, en seguimiento o materializado | Spec 008 (seguimiento de riesgos) | `<=` | `0` | `<= 1` | `<= 3` | `> 3` | Cortes CMI y revisiones de riesgos |
| `lessons_learned` | Aprendizaje y crecimiento | Trabajo del proyecto | Lecciones aprendidas | Cantidad de lecciones aprendidas registradas en el proyecto | Spec 008 (lecciones aprendidas) | `>=` | `5` | `>= 4` | `>= 2` | `< 2` | Lecciones por fecha y cortes CMI |
| `team_training` | Aprendizaje y crecimiento | Equipo | Capacitación del equipo | `SUM(horas_capacitacion) / miembros_activos_del_equipo` | Spec 010 (capacitación) y Spec 006 (equipo) | `>=` | `16.0 h` | `>= 12.0 h` | `>= 6.0 h` | `< 6.0 h` | Sesiones por fecha y cortes CMI |
| `team_rotation` | Aprendizaje y crecimiento | Equipo | Rotación del equipo | `(bajas_en_periodo / promedio_miembros_periodo) * 100` | Spec 006 (altas y bajas del equipo) | `<=` | `5.0 %` | `<= 10.0 %` | `<= 20.0 %` | `> 20.0 %` | Cortes CMI y fechas de baja |

### Requisitos funcionales

- **FR-001 (Cuatro perspectivas del CMI de proyecto):** El sistema DEBE organizar el cuadro de mando integral de cada proyecto en las cuatro perspectivas del Balanced Scorecard (Financiera, Cliente e interesados, Procesos internos, y Aprendizaje y crecimiento), mostrando los 13 indicadores definidos en el catálogo maestro junto con los bloques operativos reutilizados de la spec 005.
- **FR-002 (Ficha completa de cada indicador):** Cada indicador DEBE exponer su nombre, descripción breve, fórmula de cálculo, fuente de datos, valor actual formateado, unidad o datos auxiliares, meta vigente, umbrales vigentes, semáforo de desempeño (con color, icono y etiqueta textual accesible: "En curso", "En riesgo", "Crítico" o "Sin datos") y evolución histórica.
- **FR-003 (Coincidencia exacta con Spec 008 y reutilización):** Los indicadores `cpi`, `budget_deviation`, `eac_vs_bac`, `spi`, `changes_ratio`, `high_open_risks` y `lessons_learned` DEBEN calcularse reutilizando los servicios y fuentes de datos existentes de la spec 008, sin duplicar fórmulas de valor ganado ni desviar sus resultados.
- **FR-004 (Captura de satisfacción del sponsor):** El sistema DEBE permitir registrar, listar y eliminar evaluaciones de satisfacción del sponsor en proyectos activos (interesado activo del proyecto, puntuación entera de 1 a 5, fecha no futura, referencia al hito o entregable y comentario opcional), auditando cada acción y actualizando de inmediato el indicador `sponsor_satisfaction`.
- **FR-005 (Captura de capacitación del equipo):** El sistema DEBE permitir registrar, listar y eliminar registros de capacitación en proyectos activos vinculados a un miembro del equipo del proyecto (tema, horas mayores a cero y hasta 200 por registro, fecha no futura y notas opcionales), auditando cada acción y actualizando de inmediato el indicador `team_training`.
- **FR-006 (Cálculo de rotación del equipo):** El sistema DEBE calcular la rotación del equipo (`team_rotation`) leyendo directamente las fechas de incorporación y baja del registro de equipo de la spec 006 para el período analizado, sin crear un catálogo paralelo de miembros.
- **FR-007 (Tendencias históricas y cortes de CMI):** El sistema DEBE almacenar y consultar series históricas de los 13 indicadores combinando los cortes EVM de la spec 008 con cortes consolidados del CMI por proyecto, permitiendo registrar un corte formal del CMI a una fecha de corte en proyectos activos y filtrar la tendencia por rango de fechas; cada gráfico de tendencia DEBE acompañarse de una tabla HTML accesible con las mismas fechas y valores.
- **FR-008 (Configuración de metas y umbrales por Superadmin):** El sistema DEBE permitir exclusivamente al Superadmin editar la meta, el umbral verde y el umbral ámbar de cada uno de los 13 indicadores (y los umbrales operativos base de la spec 005), validando la coherencia según la dirección del indicador (`verde > ámbar` cuando mayor es mejor; `verde < ámbar` cuando menor es mejor) y permitiendo restablecer los valores predeterminados.
- **FR-009 (Recálculo inmediato de semáforos y auditoría de umbrales):** Toda actualización o restauración de metas y umbrales DEBE reflejarse inmediatamente en el CMI de proyecto, en el CMI de portafolio y en cualquier exportación posterior, dejando constancia en la bitácora de auditoría del valor anterior y del valor nuevo.
- **FR-010 (Ranking de salud del portafolio):** El CMI del portafolio DEBE incluir un ranking determinista de salud de los proyectos basado en un índice compuesto (0 a 100 puntos) que combina el semáforo operativo base de la spec 005 con los KPIs del Balanced Scorecard que dispongan de datos, mostrando posición, puntaje, semáforo, conteo de KPIs por estado, CPI, SPI y enlace al CMI del proyecto, con opción de ordenar de mejor salud a más crítico o viceversa.
- **FR-011 (Presupuesto planificado frente a ejecutado del portafolio):** El CMI del portafolio DEBE mostrar el presupuesto total planificado, el presupuesto total ejecutado (costos reales acumulados), el porcentaje de ejecución, el saldo restante, el detalle comparativo por proyecto (gráfico y tabla accesible) y la cobertura de origen presupuestario (línea base congelada frente a plan abierto o presupuesto preliminar del acta).
- **FR-012 (Indicadores generales y filtros del portafolio):** El CMI del portafolio DEBE mostrar el consolidado general de las cuatro perspectivas y soportar filtros combinables por estado de salud, fase, gerente y fecha de corte, aplicando dichos filtros de forma coherente al ranking, al comparativo de presupuesto y a la tabla de proyectos.
- **FR-013 (Exportación a PDF):** El sistema DEBE permitir exportar a PDF el CMI de un proyecto y el CMI del portafolio, generando un informe estructurado con membrete, fecha y hora de emisión, filtros y fecha de corte activos, resumen de salud y los indicadores visibles en pantalla con sus metas, umbrales, semáforos textuales y resumen de tendencias.
- **FR-014 (Exportación a Excel):** El sistema DEBE permitir exportar a formato Excel (`.xlsx`) el CMI de un proyecto y el CMI del portafolio, con hojas organizadas (resumen e indicadores, tendencias históricas y, en portafolio, ranking y presupuesto por proyecto) manteniendo formato numérico limpio y exacta coincidencia con los datos visibles en pantalla.
- **FR-015 (Personalización de tableros por usuario):** Cada usuario autenticado DEBE poder personalizar su tablero de proyecto (y el Superadmin también su tablero de portafolio): mostrar u ocultar bloques no obligatorios, reordenar bloques, ajustar el tamaño de cada bloque entre 1, 2 o 4 columnas y restablecer el tablero al diseño predeterminado de su rol.
- **FR-016 (Reordenamiento accesible mediante teclado):** El sistema DEBE proporcionar controles operables exclusivamente con teclado ("Mover antes" y "Mover después", además de selector de tamaño y casilla de visibilidad) para todos los bloques del tablero, sin depender de arrastrar y soltar, anunciando los cambios de posición mediante una región de estado accesible conforme a WCAG 2.2 AA (criterio 2.5.7).
- **FR-017 (Vistas personalizadas guardadas con filtros):** Cada usuario DEBE poder guardar hasta 10 vistas personalizadas con nombre por tipo de tablero, almacenando tanto su distribución/visibilidad/tamaño de bloques como los filtros activos (perspectiva, rango de fechas o filtros de portafolio), cargarlas en una acción y eliminarlas.
- **FR-018 (Diseños predeterminados por rol e indicadores obligatorios):** El Superadmin DEBE poder configurar el diseño predeterminado (orden, visibilidad inicial y tamaño de bloques) para cada rol (`Superadmin` y `Administrador`) y designar indicadores obligatorios que ningún usuario de ese rol pueda ocultar, validando esa restricción tanto en la interfaz como en el servidor.
- **FR-019 (Autorización, aislamiento y modo solo lectura):** El acceso a consultas, capturas, configuraciones, personalizaciones y exportaciones DEBE respetar estrictamente las políticas de rol y aislamiento por proyecto: el Administrador solo opera sobre sus proyectos asignados y nunca accede al portafolio ni a configuraciones globales; proyectos cerrados o cancelados son estrictamente de solo lectura para capturas y cortes; toda acción de configuración, captura y exportación DEBE quedar registrada en la bitácora de auditoría.

### Entidades clave

- **Configuración de indicador (KPI Setting):** define por código de indicador su perspectiva, nombre, fórmula, fuente, unidad, dirección de evaluación, meta vigente, umbral verde, umbral ámbar y valores predeterminados de fábrica, además de quién y cuándo la modificó.
- **Evaluación de satisfacción del sponsor:** registro vinculado a un proyecto y a un interesado activo que almacena puntuación entera (1 a 5), fecha de evaluación, contexto o entregable evaluado, comentario opcional y autor del registro.
- **Registro de capacitación del equipo:** registro vinculado a un proyecto y a un miembro del equipo que almacena tema, horas impartidas, fecha de realización, notas opcionales y autor del registro.
- **Corte histórico del CMI (KPI Snapshot):** fotografía temporal por proyecto y fecha de corte con los valores numéricos y conteos calculados para los 13 indicadores en ese momento, permitiendo graficar y exportar tendencias confiables.
- **Diseño predeterminado por rol (Dashboard Default):** configuración global gestionada por el Superadmin para cada combinación de alcance (`project` o `portfolio`) y rol (`superadmin` o `manager`), que define el orden, visibilidad inicial, tamaño en columnas y lista de indicadores obligatorios no ocultables.
- **Preferencias de tablero del usuario (User Dashboard Preferences):** configuración personal asociada a cada usuario por alcance (`project` o `portfolio`) que almacena su disposición activa (visibilidad, orden y tamaño de bloques) y su colección de vistas guardadas con nombre y filtros.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001 (Exactitud de cálculo):** El 100 % de los 13 indicadores del CMI de proyecto y los consolidados del portafolio producen valores idénticos (tolerancia 0 en conteos y hasta 2 decimales en razones y porcentajes) a los cálculos de referencia sobre los datos reales de las specs 005, 006, 007 y 008 en casos de prueba deterministas.
- **SC-002 (Reacción inmediata ante cambios de umbrales):** Al actualizar un umbral por el Superadmin, el 100 % de los semáforos afectados en el CMI de proyecto, el CMI de portafolio y las exportaciones reflejan el nuevo estado en la siguiente carga sin intervención manual ni procesos diferidos.
- **SC-003 (Fidelidad de exportación):** Al exportar un tablero (proyecto o portafolio) con filtros activos a PDF y a Excel, el 100 % de las cifras, estados de semáforo y proyectos incluidos coinciden exactamente con los mostrados en pantalla bajo los mismos parámetros.
- **SC-004 (Accesibilidad de personalización):** Un usuario puede mostrar/ocultar bloques opcionales, reordenar cualquier indicador, cambiar su tamaño, guardar una vista y restablecer el diseño completando el 100 % del flujo utilizando únicamente el teclado, sin errores críticos de accesibilidad WCAG 2.2 AA.
- **SC-005 (Cumplimiento de aislamiento y gobierno):** El 100 % de los intentos de un Administrador por ver o exportar proyectos ajenos, acceder al CMI del portafolio, modificar umbrales globales u ocultar indicadores obligatorios son rechazados por el servidor (HTTP 403 o error de validación) y no filtran información.
- **SC-006 (Calidad de ingeniería):** La cobertura automatizada de los nuevos servicios y políticas alcanza al menos el 80 %, todas las pruebas existentes de las specs 001 a 009 continúan pasando sin regresiones y el análisis estático y de estilo completan sin errores.

## Supuestos

- Todas las dependencias directas e indirectas (Specs 001 a 009) ya se encuentran integradas en la rama `main` del repositorio, tal como se verificó antes de redactar esta especificación.
- Los proyectos existentes en la base de datos y los proyectos de demostración pueden carecer inicialmente de evaluaciones de satisfacción del sponsor, sesiones de capacitación o cortes históricos consolidados; la interfaz gestiona con claridad el estado "Sin datos" y la fase de implementación ampliará el sembrado de demostración de manera idempotente para exhibir las cuatro perspectivas y tendencias.
- Los montos monetarios se almacenan internamente en centavos enteros (siguiendo la convención de las specs 004, 006, 007, 008 y 009) para evitar errores de precisión en punto flotante en comparaciones presupuestarias y exportaciones.
- Los gráficos de tendencia en PDF se presentan mediante resúmenes visuales compatibles con generación en servidor sin requerir un navegador headless en el contenedor, manteniendo los mismos valores exactos que la vista interactiva en navegador.
