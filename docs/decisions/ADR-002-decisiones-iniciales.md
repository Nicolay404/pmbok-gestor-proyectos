# ADR-002: Decisiones iniciales para cerrar vacíos del enunciado

- **Estado:** Aceptada (Nicolay delegó la propuesta y la aceptó como base; cualquier integrante puede reabrir un punto por PR)
- **Fecha:** 2026-12-06
- **Spec relacionada:** transversal; insumo de la constitución (000)
- **Autor/a:** Nicolay, con propuesta asistida por IA

## Contexto

La auditoría de `context/requirements/prompt.md` encontró siete vacíos o contradicciones. Si no se resuelven antes de la constitución, cada integrante los resolvería distinto en su spec. Las decisiones se tomaron priorizando: cumplir el enunciado al pie de la letra, no añadir alcance que no evalúan y que todo funcione sin presupuesto.

## D1. Aprobaciones del sponsor y aceptación del cliente

**Problema:** el enunciado solo define dos roles (Superadmin y gerente), pero pide aprobación del sponsor (Inicio), aceptación del cliente (Ejecución y Cierre) y aprobación de cada paso de fase.

**Decisión:** no se crea un tercer rol. El sponsor y el cliente son **interesados** del proyecto (registro de interesados, spec 004) y sus aprobaciones se registran como **evidencia** por el gerente: interesado que aprueba, fecha, decisión (aprobado o rechazado), comentario y adjunto opcional (acta firmada, correo). La aprobación de paso de fase la registra el gerente con esa misma estructura. El Superadmin la consulta en modo lectura y queda en la auditoría.

**Por qué:** respeta los dos roles y el criterio de aceptación de aislamiento, mantiene la trazabilidad que pide PMBOK 7 (dominio de Interesados) y evita construir un portal de cliente que nadie evalúa. Se deja el modelo preparado (la aprobación referencia a un interesado) por si luego se quiere un rol de aprobador.

**Afecta a:** 003, 004, 007, 009.

## D2. KPIs del CMI sin fuente de datos

**Problema:** "satisfacción del sponsor", "capacitación del equipo" y "rotación" aparecen en el CMI pero ninguna spec los captura.

**Decisión:**

| KPI | Fuente | Spec |
|---|---|---|
| Satisfacción del sponsor | Encuesta breve (1 a 5 y comentario) que el gerente registra al aprobar cada hito o entregable. KPI = promedio del periodo. | 007 captura, 010 calcula |
| Capacitación del equipo | Registro de capacitaciones por miembro (tema, horas, fecha). KPI = horas por miembro en el periodo frente a una meta. | 010 |
| Rotación | Los miembros del equipo (spec 006, matriz RACI) tienen fecha de alta y de baja. KPI = bajas del periodo / promedio de miembros. | 006 captura, 010 calcula |

Los miembros del equipo son **datos del proyecto**, no usuarios del sistema.

## D3. Entorno efímero, monitoreo y "producción"

**Problema:** se pide desplegar un entorno efímero por PR, una prueba de carga, métricas en Prometheus, un panel de Grafana y un despliegue a producción al hacer merge, sin decir dónde ni con qué presupuesto.

**Decisión:**

- **Entorno efímero por PR:** `docker compose` dentro del runner de GitHub Actions (app, MongoDB, Prometheus, Grafana). Sin nube ni costo.
- **Prueba de carga:** k6 durante unos 60 segundos contra los flujos principales.
- **Métricas:** la app expone `/metrics` (latencia por ruta, errores, peticiones); la memoria se obtiene del contenedor. El plan de la spec 011 elige el exportador concreto.
- **Comentario del PR:** p95, tasa de errores, peticiones por segundo y memoria consultadas a la API de Prometheus, más una captura PNG del panel de Grafana (renderizador de imágenes de Grafana) subida como artefacto del workflow y enlazada.
- **Producción:** al hacer merge a `main` se construye la imagen y se publica en GitHub Container Registry. "Producción" es un perfil `prod` de Docker Compose que levanta la imagen publicada con Grafana y alertas. Se ejecuta en la máquina de demostración del equipo; una VM gratuita queda como opción si sobra tiempo.

**Afecta a:** 001, 011. Precisado por [ADR-007](ADR-007-observabilidad-y-servidor-de-produccion.md): exportador con APCu, servidor FrankenPHP en la imagen de producción y el perfil `prod` como archivo `compose.prod.yaml`.

## D4. SonarQube

**Decisión:** en CI se usa **SonarQube Cloud (SonarCloud)**, gratuito para repositorios públicos (el fork lo es). Así el enlace al Quality Gate del comentario del PR es público y el check de Sonar bloquea el merge mediante la protección de rama. Quality Gate: "Sonar way" con cobertura de código nuevo de al menos 80 % y duplicación menor al 3 %. En local, SonarQube Community corre como servicio opcional de Docker Compose (perfil `calidad`) para revisar antes del PR, como pide el enunciado §6.

**Afecta a:** 001.

## D5. Repositorio de entrega

**Decisión:** el trabajo se hace en el fork `Nicolay404/pmbok-gestor-proyectos`, que conserva todo el historial de PR, revisiones y comentarios del pipeline (evidencia del proceso). Se configura el repositorio del ingeniero como remoto `upstream` para traer cambios si los hubiera. Se entrega el enlace del fork y, si el ingeniero lo pide, un único PR final hacia `xavicrip/pmbok-gestor-proyectos`. **Acción:** confirmarlo con el ingeniero en la próxima clase.

## D6. Versiones fijadas

| Componente | Versión | Motivo |
|---|---|---|
| Laravel | 13.x | Versión estable vigente (marzo de 2026), soporte de seguridad hasta marzo de 2028 |
| PHP | 8.4 | Laravel 13 soporta 8.3 a 8.5; 8.4 es la opción con más imágenes y extensiones maduras |
| `mongodb/laravel-mongodb` | ^5.7 | Primera versión compatible con Laravel 13 |
| MongoDB | 8.0 (imagen oficial) | Versión mayor actual |
| Node.js (build de Tailwind) | 22 LTS | Igual que el requisito de herramientas del equipo |

Se fijan en la spec 001 (`composer.json`, `Dockerfile`, `compose.yaml`) y no se actualiza una versión mayor durante el semestre sin un ADR.

## D7. Equipo, reparto y calendario

**Equipo:** 3 personas (Nicolay, rafapalacios5 y mpguallo). **Supuesto:** entrega a inicios de febrero de 2027. **Hay que confirmar la fecha real y ajustar los hitos.**

Reparto por especialidad, para que nadie espere a otra persona en su propia cadena:

| Integrante | Specs | Enfoque |
|---|---|---|
| Nicolay | 000, 001, 003, 011 | Base técnica, motor de fases, CI/CD y observabilidad |
| rafapalacios5 | 002, 005, 008, 010 | Seguridad y aislamiento, cálculos (EVM, KPIs) y CMI |
| mpguallo | 004, 006, 007, 009 | Fases PMBOK y sus entregables |
| Todo el equipo | 012 | Cada quien audita sus pantallas; coordina rafapalacios5 |

Hitos internos (fin de iteración = todo integrado en `main`):

| Iteración | Fecha objetivo |
|---|---|
| Constitución y spec 001 integradas | 2026-12-13 |
| 1. MVP (001 a 005) | 2026-12-23 |
| 2. Planificar y ejecutar (006, 007) | 2027-01-10 |
| 3. Controlar y cerrar (008, 009) | 2027-01-24 |
| 4. CMI completo, observabilidad, UX y entrega (010 a 012) y grabación del video | 2027-02-05 |

**Riesgo principal:** la cadena 001 → 002 → 003 → 004 es secuencial. Si 001 se retrasa, todo se retrasa. Mitigación: especificar y planificar en paralelo (ver `docs/equipo/flujo-de-trabajo.md` §6) y priorizar 001 por encima de todo.

## D8. Identidad visual y dashboard personalizable

**Decisión:** paleta con acento morado (`#6D28D9`) sobre una base clara neutra, carpetas en pastel por fase y semáforo reservado para la salud (detalle en `context/design/design-guidelines.md`). El CMI se construye como cuadrícula de widgets desde la spec 005. La spec 010 añade la personalización por usuario: mostrar, ocultar, reordenar (también con teclado), cambiar tamaño, restablecer, diseño por defecto por rol definido por el Superadmin y vistas guardadas.

**Por qué:** el azul se asocia a salud y finanzas; el morado da identidad propia y no compite con el semáforo. La personalización no está en el enunciado, pero refuerza la heurística de Nielsen de "flexibilidad y eficiencia de uso" y se limita a un alcance acotado (sin constructor libre de gráficos). Si la iteración 4 se atrasa, es lo primero que se recorta, dejando el diseño por defecto.

**Afecta a:** 005, 010, 012.

## Consecuencias

- La constitución (000) incorpora D1, D4 y D6 como restricciones.
- Los prompts de `specify` del roadmap siguen siendo válidos; al especificar, cada responsable aplica las decisiones que afectan a su spec.
- Si el ingeniero contradice D1 o D5, se reabre este ADR antes de la spec afectada.
