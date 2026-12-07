# Investigación y decisiones: Fase de Planificación y líneas base

Decisiones técnicas de la spec 006 con su motivo y las alternativas descartadas. Parten del código integrado de las specs 002 a 005 (`main` en `f8eddce`), del [contrato del motor de fases](../003-portafolio-fases/contracts/motor-fases.md) y de [ADR-004](../../docs/decisions/ADR-004-proyecto-documento-agregado.md). La decisión más delicada (R3) tiene su propio [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md).

## R1. Alcance, cronograma y presupuesto viven juntos en un documento `project_plans`

- **Decisión:** una colección `project_plans` con un documento por proyecto (índice único en `project_id`). Embebe tres listas: `scope_items[]` (EDT y backlog), `activities[]` (actividades e hitos) y `budget_lines[]` (partidas). Guarda además el enfoque, la declaración de alcance, el estado de las líneas base y una `version`.
- **Motivo:** las tres listas se referencian entre sí (la actividad apunta a un elemento de alcance y a predecesoras; la partida apunta a una actividad) y las reglas de la spec cruzan esas referencias: no borrar un elemento con actividades (FR-006), no borrar una actividad con partidas (FR-013), no admitir ciclos (FR-008). Con un solo documento, cada regla se valida y se escribe en una operación atómica condicionada por `version`, sin transacciones. Es la misma lógica de ADR-004 aplicada a otro agregado.
- **Tamaño:** con los volúmenes de la spec (100 elementos, 200 actividades, 500 partidas) el documento ronda los 250 KB y ocupa menos del 2 % del límite de 16 MB. Topes duros en `config/planning.php` (300, 500 y 1000) para que nunca crezca sin control.
- **Alternativas:** una colección por lista (las reglas cruzadas quedarían en varias escrituras con ventanas de carrera); embeber en `projects` (viola la regla 3 del contrato del motor y hace crecer el agregado de fases).

## R2. Toda escritura del plan es "leer, calcular, reemplazar la lista" condicionada por versión

- **Decisión:** cada operación carga el plan, aplica el cambio sobre una copia de la lista afectada con funciones puras, valida las reglas y escribe la lista completa con `$set` y `$inc: {version: 1}`, filtrando por `_id`, `version` y `status: open`. Si no modifica ningún documento, relee el plan y lanza `StalePlan` (la versión cambió) o `PlanFrozen` (ya no está abierto).
- **Motivo:** las reglas dependen de otros elementos de la misma lista (fechas de predecesoras, ciclos, hijos). Las operaciones posicionales (`$`, `arrayFilters`) solo ven un elemento y no pueden garantizar esas invariantes. Con la versión en el filtro, dos pestañas no se pisan.
- **Costo aceptado:** reescribir una lista de hasta 500 elementos por cada cambio. Son unos 100 KB por escritura en local, sin impacto medible para un solo gerente por proyecto.
- **Alternativas:** operaciones posicionales por elemento (sin invariantes entre elementos); un `rev` por elemento (complejidad sin beneficio con un solo escritor).

## R3. Congelación de líneas base sin transacciones: bloquear, aprobar con el motor, finalizar

- **Decisión:** [ADR-006](../../docs/decisions/ADR-006-congelacion-de-lineas-base.md). La aprobación favorable del paso de Planificación pasa por `BaselineService::freezeWith()`:
  1. **Bloquear:** una actualización condicional pasa el plan de `open` a `freezing`. Desde ese instante cualquier escritura del plan se rechaza porque el filtro exige `status: open`.
  2. **Aprobar:** ejecuta `PhaseEngine::recordApproval()` (una sola escritura atómica del proyecto, spec 003). Si falla por cualquier causa, devuelve el plan a `open`.
  3. **Finalizar:** inserta las tres líneas base versión 1 en `plan_baselines` (índice único por proyecto, tipo y versión, así que es idempotente) y pasa el plan a `frozen`.
- **Recuperación:** `BaselineService::reconcile()` corrige un fallo a medias. Si el plan está en `freezing` y el proyecto ya tiene la aprobación favorable de Planificación, finaliza; si no la tiene y el bloqueo es más viejo que `freeze_lock_seconds` (120), lo libera. Se llama al leer el plan, al aprobar y desde el seeder.
- **Motivo:** el orden "bloquear primero" es el único conservador. Aprobar primero y congelar después dejaría una ventana en la que una edición ya autorizada cambia el plan después de aprobarlo. Con el bloqueo, el peor fallo posible deja el plan bloqueado de más, nunca editable de más.
- **Alternativas:** aprobar y congelar en dos pasos independientes (ventana de edición, descartada); convertir MongoDB en réplica de un nodo para usar transacciones (cambia el entorno de las specs 001 y 011; ADR-004 lo deja como último recurso).

## R4. Líneas base como documentos versionados en `plan_baselines`

- **Decisión:** colección `plan_baselines`, un documento por proyecto, tipo (`scope`, `schedule`, `cost`) y versión, con la copia congelada (`snapshot`), el origen (la aprobación de fase o, desde la spec 008, la solicitud de cambio), la fecha y el autor. Índice único `{project_id, kind, version}`.
- **Motivo:** la spec 008 crea una versión nueva por cada solicitud de cambio aprobada y debe conservar las anteriores (constitución III). Un documento por versión hace que el historial sea de solo anexado y que la versión 1 de esta spec sea idéntica en forma a la versión n de la 008. Cada tipo tiene su propia numeración porque un cambio puede afectar solo al costo.
- **Contrato para la 008:** el plan guarda `baseline_version` (la versión vigente de las tres). Esta spec solo escribe la versión 1; la 008 define cómo se aplican los cambios al plan vivo ([contrato](contracts/planificacion-y-motor.md)).
- **Alternativas:** embeber las versiones en el plan (el documento crecería con cada cambio y duplicaría los datos); guardar una sola copia (se perdería el historial).

## R5. Entregables de Planificación gestionados por sus artefactos, y entrega en dos PR

- **Decisión:** `PlanningDeliverableSync::sync(Project, User)`, idempotente y gemelo de `InitiationDeliverableSync`, deriva los entregables de las claves `development_approach`, `scope_wbs`, `schedule`, `cost_baseline` (PR 1) y `raci_matrix`, `risk_register`, `communications_plan`, `quality_criteria` (PR 2). Usa `completeByKey()` y `reopenByKey()` con un enlace interno como evidencia, y solo actúa con el proyecto Activo y en Planificación. Cada PR añade a `config/deliverables.php` solo las claves que ya tienen artefacto.
- **Motivo:** los ocho entregables son obligatorios. Si el PR 1 bloqueara los ocho sin tener todavía los cuatro artefactos del PR 2, ningún proyecto podría salir de Planificación hasta fusionar el PR 2. Gestionando por etapas, `main` queda coherente después de cada PR: lo que aún no tiene artefacto se sigue completando a mano.
- **Condiciones de completitud:** `development_approach`: hay enfoque. `scope_wbs`: hay declaración de alcance con "incluye" y al menos un paquete de trabajo o un elemento de backlog. `schedule`: al menos una actividad y un hito. `cost_baseline`: al menos una partida. `raci_matrix`: al menos un miembro, una fila y ninguna fila incompleta. `risk_register`, `communications_plan`, `quality_criteria`: al menos un registro.
- **Migraciones:** una por PR reabre los entregables completados a mano de los proyectos Activos en Planificación (FR-024a), con `reopenByKey()` y actor nulo, igual que la spec 004.
- **Alternativas:** bloquear los ocho de una vez (deja la fase sin salida entre los dos PR); dividir en dos specs con número nuevo (la constitución VIII prohíbe crear números).

## R6. EDT y backlog en una sola lista con código calculado

- **Decisión:** `scope_items[]` con `kind` (`wbs` o `backlog`), `parent_id` (solo EDT), `position` y los campos propios de cada tipo. El código jerárquico de la EDT (1, 1.1, 1.1.2) no se guarda: se calcula al leer ordenando por `position` dentro de cada padre. Profundidad máxima de 6 niveles. Un elemento de la EDT sin hijos es un paquete de trabajo.
- **Reordenar y mover:** botones "Subir", "Bajar" y "Mover a…" que envían formularios, operables con teclado y lector de pantalla (FR-004). Moverlo bajo uno de sus propios descendientes se rechaza.
- **Motivo:** guardar el código obligaría a renumerar al insertar y mover. Una lista única hace que RACI, actividades y criterios apunten a un solo tipo de referencia (`scope_item_id`).
- **Enfoque:** el enfoque decide qué listas se ofrecen en la interfaz, pero cambiarlo no borra nada (FR-002). Cambiar de enfoque con datos del otro tipo muestra una advertencia.
- **Alternativas:** dos listas separadas (duplica reglas de referencia); guardar el código (renumeración en cada cambio).

## R7. Reglas del cronograma

- **Decisión:** las dependencias son de fin a inicio. La fecha de inicio de la sucesora no puede ser anterior a la fecha de fin de la predecesora (mismo día permitido, porque las fechas son de calendario y no hay horas). Un hito es una actividad con `is_milestone` y una sola fecha (`start` igual a `end`). Los ciclos se detectan con una búsqueda en profundidad sobre las predecesoras antes de escribir. Fechas fuera de las del proyecto: aviso, no bloqueo (FR-010). Actividades sin elemento de alcance: aviso (FR-007).
- **Ágil:** las actividades representan iteraciones y los hitos, entregas; el modelo es el mismo, solo cambian los textos de ayuda.
- **Edición de fechas con sucesoras:** si mover una actividad rompe la dependencia de una sucesora, se rechaza y se nombra la sucesora afectada. No hay reprogramación automática (fuera de alcance).
- **Motivo:** reglas simples, deterministas y comprobables con tests. La ruta crítica queda para una spec posterior.
- **Alternativas:** reprogramar sucesoras automáticamente (cambios silenciosos en una línea base candidata); admitir otros tipos de dependencia (sin necesidad en el enunciado).

## R8. Diagrama de Gantt sin librería, con tabla alternativa

- **Decisión:** un `GanttBuilder` puro calcula en el servidor el rango de fechas, las marcas del eje (semanas o meses según la duración) y, por cada fila, su posición y ancho en porcentaje. La vista dibuja una lista ordenada de filas con CSS grid (nombre, fechas en texto y barra) y un SVG superpuesto, oculto para tecnologías de apoyo, con las conexiones de dependencia. El hito es un rombo con su etiqueta. La tabla alternativa (`vista=tabla`) trae las mismas columnas más "Predecesoras", así que no se pierde información sin ver el dibujo.
- **Motivo:** ADR-005 solo aprobó `chart.js` para los gráficos del CMI, y un Gantt no es un gráfico de esa librería. El plan de la spec dice "sin dependencias nuevas"; con 200 filas el HTML generado es pequeño. Cada fila es texto legible y la barra no es la única pista de las fechas (constitución VI).
- **Rendimiento:** una lectura del plan y un cálculo lineal; meta de menos de 2 s con 200 actividades (SC-004), verificada con un test de volumen.
- **Alternativas:** una librería de Gantt (dependencia nueva con ADR, difícil de hacer accesible); canvas (no accesible); arrastre de barras (descartado en clarificación 1).

## R9. Presupuesto en centavos de dólar y categorías fijas

- **Decisión:** `amount_cents` entero (USD), igual que `preliminary_budget_cents` del acta (spec 004, R7). Mismo formato de entrada, `CharterData::budgetToCents()` reutilizado: más de 0, hasta dos decimales. Categorías fijas en un enum `BudgetCategory`: personal, software y licencias, equipos, servicios y otros (clarificación 4). El total, los subtotales por categoría y por actividad y la diferencia frente al presupuesto preliminar se calculan al leer.
- **Motivo:** sin errores de coma flotante y con el mismo criterio que el resto del producto. La spec 008 compara con el BAC en la misma unidad.
- **Tope por partida:** 99 999 999 999 centavos, como el acta.
- **Alternativas:** `float` o `Decimal128` (descartados por la spec 004, R7); categorías editables (descartado en clarificación 4).

## R10. Riesgos: severidad guardada, niveles y categorías de un catálogo

- **Decisión:** colección `risks` con `probability` e `impact` (1 a 5) y `severity` guardada (producto, 1 a 25) para poder ordenar con un índice. Nivel: bajo de 1 a 4, medio de 5 a 12, alto de 15 a 25 (los productos posibles son 1, 2, 3, 4, 5, 6, 8, 9, 10, 12, 15, 16, 20 y 25, así que no hay hueco). El nivel se calcula con un enum `RiskLevel` y se muestra con texto e icono. Estrategia de respuesta: evitar, mitigar, transferir, aceptar o escalar. Responsable: un miembro del equipo o un interesado, con su nombre copiado para el historial.
- **Catálogo:** colección `risk_categories` (nombre único, activa, orden) que mantiene el Superadmin; se siembra con siete categorías. Una categoría desactivada no se ofrece en riesgos nuevos pero se conserva en los existentes, porque el riesgo guarda el id y una copia del nombre.
- **Motivo:** el enunciado da al Superadmin el catálogo de tipos de riesgo. Guardar la severidad evita ordenar en memoria y deja un valor listo para el KPI de riesgos altos abiertos (spec 010).
- **Alternativas:** calcular la severidad solo al leer (sin índice de orden); un catálogo fijo en código (contradice el enunciado).

## R11. Equipo y matriz RACI

- **Decisión:** `team_members` (datos del proyecto, no usuarios; ADR-002 D2) con fecha de alta y de baja opcional. `raci_assignments` guarda una fila por celda con letra (R, A, C o I), con índice único `{project_id, scope_item_id, member_id}`. La matriz se guarda de una vez con una operación en lote que inserta, actualiza o borra solo las celdas que cambiaron. Una fila está completa con exactamente una A y al menos una R. Un miembro con baja no recibe asignaciones nuevas y las que ya tiene se conservan marcadas. Un miembro solo se elimina si ningún RACI, riesgo ni comunicación lo referencia; si no, se da de baja.
- **Motivo:** la fecha de alta y de baja es lo que usará el KPI de rotación (ADR-002 D2). Una colección propia permite editar la matriz después de congelar las líneas base (FR-023), cosa que no sería posible dentro del plan.
- **Elementos eliminados:** al borrar un elemento de alcance (solo posible con el plan abierto) se borran sus celdas RACI; las celdas huérfanas que quedaran por un fallo se ignoran al leer.
- **Alternativas:** RACI embebido en el plan (quedaría bloqueado al congelar); una celda por documento con matriz completa (más escrituras).

## R12. Plan de comunicaciones y criterios de calidad

- **Decisión:** colecciones `communications` y `quality_criteria`, con `project_id` indexado. La comunicación guarda `stakeholder_ids[]` (destinatarios del registro de la spec 004), frecuencia (diaria, semanal, quincenal, mensual, por hito o a demanda), medio (correo, reunión, informe, chat u otro) y responsable. El criterio guarda `scope_item_id` (opcional, vacío si es general), descripción, métrica y método de verificación.
- **Destinatarios inactivos:** se muestran marcados; no se ofrecen en comunicaciones nuevas.
- **Motivo:** documentos vivos y editables en cualquier fase (FR-023). La spec 007 leerá los criterios al presentar un entregable al cliente.
- **Alternativas:** embeberlos en el plan (quedarían bloqueados al congelar).

## R13. Datos de demostración y bases ya sembradas

- **Decisión:** `DemoProjectSeeder` construye la planificación con los servicios de la 006 antes de aprobar el paso (con los entregables gestionados ya no se pueden completar a mano). Un `PlanningDemoSeeder` completa los proyectos de demostración ya sembrados, escribiendo con los modelos para los proyectos En pausa o Cerrados, y es idempotente por proyecto. Otro seeder, `RiskCategorySeeder`, es idempotente por nombre. En el proyecto que está en Planificación (En pausa) queda una planificación parcial: enfoque, alcance y algunas actividades, sin líneas base.
- **Motivo:** igual que en la spec 004 (R11): la demostración debe ser coherente sin cargar nada a mano (constitución VIII).
- **Alternativas:** borrar y volver a sembrar (pierde datos locales).

## R14. Autorización y alcance de las rutas

- **Decisión:** `ProjectPlanPolicy` con dos habilidades sobre un proyecto: `editBaselines` (`ProjectPolicy::work` y fase `planning`, para enfoque, alcance, cronograma y presupuesto) y `manageRegisters` (`ProjectPolicy::work`, para equipo, RACI, riesgos, comunicaciones y calidad). Ver usa `ProjectPolicy::view`. El estado `frozen` o `freezing` lo hace cumplir el servicio de forma atómica (R2) y las vistas ocultan los botones. `RiskCategoryPolicy` solo permite al Superadmin activo. Los recursos hijo con modelo propio (miembro, riesgo, comunicación, criterio) se enlazan con `Route::bind` limitado a su proyecto, como en la spec 004; los elementos embebidos del plan se buscan por id y responden 404 si no existen.
- **Motivo:** constitución II. La Policy impide la acción antes de llegar al servicio; el filtro atómico impide la carrera.
- **Alternativas:** que la Policy lea el plan para saber si está congelado (una lectura más y la misma carrera).

## R15. Concurrencia en los formularios

- **Decisión:** cada formulario del plan lleva la `version` del plan como campo oculto. Si no coincide, responde con "La planificación cambió mientras la editabas. Revisa la versión actual y vuelve a intentarlo." y conserva lo escrito. Los registros de la parte P2 son documentos independientes y usan escritura simple con timestamps, sin control de versión.
- **Motivo:** hay un solo gerente por proyecto y el riesgo es de dos pestañas del mismo usuario. La versión resuelve ese caso con el mismo patrón del acta (spec 004, R2).
- **Registros de la parte P2:** el equipo, la matriz RACI, los riesgos, las comunicaciones y los criterios de calidad no llevan versión: prevalece la última escritura y cada cambio se audita. Cada registro es un documento independiente y no hay reglas cruzadas que proteger.
- **Alternativas:** versión por elemento (más campos sin beneficio con un solo escritor).
