# Investigación y decisiones: Fase de Inicio

Decisiones técnicas de la spec 004 con su motivo y las alternativas descartadas. Parten del código integrado de las specs 002 y 003 (`main` en `6129c87`) y del [contrato del motor de fases](../003-portafolio-fases/contracts/motor-fases.md).

## R1. El sponsor se guarda en el acta, no como marca del interesado

- **Decisión:** el acta guarda `sponsor_id` (referencia al interesado). El registro muestra la insignia "Sponsor" leyendo el acta. "Marcar como sponsor" (FR-005) se hace eligiendo al interesado en el acta; si el acta no existe, se crea en borrador con ese sponsor.
- **Motivo:** una sola fuente de verdad. Con una marca `is_sponsor` en cada interesado habría que mantener sincronizados dos documentos sin transacciones (ADR-004) y podrían quedar dos sponsors.
- **Alternativas:** marca booleana en el interesado más copia en el acta (dos escrituras, riesgo de incoherencia); colección aparte de roles del proyecto (capa innecesaria).

## R2. Acta en su propia colección, con las decisiones embebidas y control de versión

- **Decisión:** colección `project_charters`, un documento por proyecto (índice único en `project_id`). Las decisiones del sponsor y las reaperturas se guardan en `history[]` embebido, de solo anexado. Cada escritura es una única actualización condicional por `_id` y `version` que incrementa `version`.
- **Motivo:** el contrato del motor prohíbe embeber artefactos en `projects` (regla 3). Con el historial embebido, cambiar el estado del acta y registrar la decisión ocurren en una sola escritura atómica, igual que el motor (ADR-004). La versión resuelve las ediciones simultáneas (caso límite de la spec).
- **Alternativas:** colección `charter_decisions` separada (dos escrituras sin transacción); embeber el acta en `projects` (viola el contrato y hace crecer el agregado).

## R3. Sincronización idempotente de los entregables de Inicio

- **Decisión:** un servicio `InitiationDeliverableSync::sync(Project, ?User)` calcula el estado deseado de las tres claves y solo escribe lo que cambia:
  - `stakeholder_register`: completo si el proyecto tiene al menos un interesado activo.
  - `project_charter` y `sponsor_approval`: completos si el acta está Aprobada.

  Solo actúa si el proyecto está Activo y en Inicio (FR-006, FR-012). Lo llaman los servicios de interesados y del acta **después** de su propia escritura. Completa con `DeliverableService::completeByKey()` usando como evidencia un enlace interno al registro o al acta, y reabre con el nuevo `reopenByKey()`.
- **Motivo:** el acta y los interesados viven fuera de `projects`, así que no hay escritura atómica posible entre ambos (ADR-004). Una función idempotente que deriva el estado de los artefactos hace que cualquier fallo entre escrituras se corrija en la siguiente acción del gerente, sin estados intermedios permanentes.
- **Riesgo aceptado:** si MongoDB cae justo después de aprobar el acta, los entregables quedan pendientes hasta la siguiente acción sobre el acta o los interesados. El motor nunca avanza con un entregable pendiente, así que el fallo es conservador (bloquea, no deja pasar).
- **Alternativas:** escribir los entregables antes que el artefacto (un fallo dejaría entregables completos sin acta: viola FR-012); sincronizar al abrir la vista (escrituras en un GET).

## R4. Entregables gestionados por artefacto: bloqueo de la edición manual

- **Decisión:** nuevo archivo `config/deliverables.php` con `managed_keys` (`project_charter`, `stakeholder_register`, `sponsor_approval`). `DeliverableService::complete()` y `reopen()` lanzan `DeliverableManagedByArtifact` si el entregable tiene una clave gestionada; `completeByKey()` y `reopenByKey()` las saltan porque son la vía de los artefactos. La tabla de entregables muestra para esas filas un enlace al artefacto ("Ir al acta", "Ir al registro") en lugar de "Completar" o "Reabrir".
- **Motivo:** FR-016 se cumple en el servicio, no solo en la vista (constitución II: no basta con ocultar). Las specs 006 a 009 añaden sus claves en la misma lista sin tocar código del motor.
- **Alternativas:** comprobación en el controlador (se podría saltar llamando al servicio); constante en `DeliverableService` (cada spec editaría el mismo archivo de código).

## R5. Aprobación de paso ligada a un interesado

- **Decisión:** `ApprovalData` añade `?string $stakeholderId`. `PhaseEngine::recordApproval()` guarda `approver: {stakeholder_id, name, role}`, donde `name` y `role` son la copia del interesado en ese momento. `RecordApprovalRequest` sustituye `approver_name` y `approver_role` por `stakeholder_id` (obligatorio, interesado **activo** del mismo proyecto). Un servicio `PhaseApprovalService` resuelve el interesado, arma `ApprovalData`, llama al motor y marca al interesado como usado (R10).
- **Motivo:** cumple FR-017 y la regla 5 del contrato del motor sin que `PhaseEngine` dependa de la spec 004. Los registros anteriores sin `stakeholder_id` se muestran igual (FR-018).
- **Alternativas:** que el motor consulte los interesados (acopla el motor a una spec de fase); guardar solo el id (se perdería el nombre y rol históricos si el interesado se edita).

## R6. Reapertura de entregables completados a mano (FR-016a) con una migración

- **Decisión:** migración `2026_12_08_000002_reopen_spec004_initiation_deliverables.php` que, para cada proyecto Activo en Inicio, reabre con `reopenByKey()` las tres claves si están completas, con una entrada de auditoría por entregable (`deliverable.reopened`, actor nulo = sistema, motivo "spec 004"). Es idempotente: si ya están pendientes no hace nada.
- **Motivo:** se ejecuta sola con el `migrate --seed` que ya usa el equipo, en local, CI y producción, y no hay artefactos previos que puedan completarlas otra vez.
- **Alternativas:** comando artisan manual (alguien puede olvidarlo); sincronizar en caliente al abrir el proyecto (escrituras en un GET).

## R7. Presupuesto preliminar en centavos de dólar

- **Decisión:** `preliminary_budget_cents` entero (USD). El formulario acepta un importe con hasta 2 decimales (mayor que 0 y hasta 999 999 999,99) y la vista lo muestra con formato `US$ 12.500,00`.
- **Motivo:** evita errores de coma flotante y es fácil de comparar más adelante con el presupuesto por partidas de la spec 006 y el BAC de la 008.
- **Alternativas:** `float` (errores de redondeo); `Decimal128` (soporte irregular en los casts de `laravel-mongodb`).

## R8. Matriz de poder e interés sin librería de gráficos

- **Decisión:** cuadrícula de 2 × 2 en HTML y CSS (Tailwind). Cada cuadrante es una sección con encabezado (nombre del cuadrante y su sugerencia) y una lista de interesados con nombre y valores (`P5 · I2`), ordenados de mayor a menor poder + interés. Ejes rotulados en texto. Umbral: 4 y 5 son "alto" (clarificación 3). La tabla del registro incluye también la columna "Cuadrante".
- **Alternativa textual (FR-007):** la vista Tabla del registro, con las columnas Cuadrante y Estrategia, es la alternativa en texto de la matriz; cada interesado de la matriz enlaza con su fila.
- **Motivo:** la información es una clasificación, no una serie numérica; HTML semántico es accesible por sí mismo (listas y encabezados, FR-007) y no añade dependencias (constitución VII). La librería de gráficos del CMI llega con la spec 005.
- **Alternativas:** gráfico de dispersión con librería JS (necesita alternativa textual aparte y una dependencia antes de tiempo); solo tabla (no cumple "verlos en una matriz").

## R9. Supuestos y restricciones como lista, uno por línea

- **Decisión:** en el formulario son un `<textarea>` donde cada línea no vacía es un elemento (máximo 20 elementos de 300 caracteres). Se guardan como arreglos de texto.
- **Motivo:** permite varios elementos (FR-008) sin JavaScript para añadir y quitar filas; la validación reporta la línea con error.
- **Alternativas:** filas dinámicas con JS (más código y más casos de accesibilidad).

## R10. Marca de uso del interesado para decidir si se puede eliminar

- **Decisión:** el interesado tiene `used` (booleano, monotónico). Se pone en `true` cuando se le elige como sponsor del acta, cuando registra una decisión del sponsor o cuando aprueba un paso de fase. La eliminación se condiciona a `used = false` en la propia escritura (FR-003a).
- **Motivo:** evita buscar referencias en `projects.phase_transitions` y en `project_charters` en cada eliminación, y la condición en la escritura cubre la carrera entre "usar" y "eliminar".
- **Alternativas:** calcular las referencias en cada eliminación (consultas a dos colecciones y una ventana de carrera).

## R11. Datos de demostración

- **Decisión:** `DemoProjectSeeder` (spec 003) se ajusta para que, al construir la fase de Inicio, registre 3 o 4 interesados (sponsor incluido, repartidos en los 4 cuadrantes), redacte y apruebe el acta con `ProjectCharterService` y use un interesado en cada aprobación de paso. Un seeder nuevo `InitiationDemoSeeder` completa los proyectos de demostración que ya existen en bases locales (idempotente por nombre de proyecto y de interesado). El proyecto que está en Inicio queda con interesados y un acta en borrador (avance parcial, FR-021).
- **Motivo:** el seeder de la 003 completa los obligatorios a mano, lo que con R4 ya no es posible en Inicio. Las bases ya sembradas del equipo necesitan los artefactos sin borrar los proyectos.
- **Alternativas:** borrar y volver a sembrar (pierde datos locales del equipo).

## R12. Adjuntos y descarga

- **Decisión:** el adjunto de la decisión del sponsor reutiliza `Evidence::storeFile()` y `RecordApprovalRequest::ATTACHMENT_RULES` (PDF, PNG, JPG, DOCX o XLSX hasta 5 MB, disco privado). Se descarga por una ruta propia autorizada con `ProjectPolicy::downloadEvidence`.
- **Motivo:** mismos límites y mismo almacenamiento que la spec 003 (constitución XII), sin código nuevo de archivos.
