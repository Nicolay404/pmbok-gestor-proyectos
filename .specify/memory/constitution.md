# Constitución del Gestor de proyectos de software PMBOK

Principios no negociables que **todas** las specs, planes, tareas e implementaciones deben cumplir.
En el texto, DEBE indica una obligación sin excepciones y DEBERÍA una recomendación fuerte que solo
se omite con una justificación escrita en el `plan.md` de la spec.

## Core Principles

### I. Marco PMBOK 7.ª edición

- El ciclo de vida de cada proyecto DEBE ser Inicio → Planificación → Ejecución →
  Seguimiento y control → Cierre, en ese orden.
- Cada entregable DEBE asociarse a uno o más de los 8 dominios de desempeño (interesados, equipo,
  enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición,
  incertidumbre).
- Un proyecto NO DEBE avanzar de fase sin sus entregables obligatorios completos y una aprobación
  registrada.
- La terminología y los artefactos DEBEN ser los de la 7.ª edición (principios, dominios, modelos,
  métodos, artefactos y adaptación). No se estructura el trabajo por los 49 procesos ni las
  10 áreas de conocimiento de la 6.ª edición.

**Por qué:** es el marco que exige el enunciado, y el flujo estricto por fases es su
criterio de aceptación central.

### II. Aislamiento por proyecto y mínimo privilegio

- El Superadmin (líder de la PMO) ve todo el portafolio. El Administrador (gerente de proyecto)
  solo ve y gestiona los proyectos que tiene asignados.
- Toda acción sobre datos de un proyecto DEBE autorizarse por proyecto con una Policy de Laravel.
  No basta con ocultar el elemento en la vista.
- Cada Policy DEBE tener tests que prueben el acceso permitido y el denegado, incluido el intento
  de un gerente sobre un proyecto ajeno.

**Por qué:** el aislamiento entre gerentes es un criterio de aceptación explícito, y una fuga de
datos entre proyectos invalida la demostración.

### III. Trazabilidad y control de líneas base

- Toda acción relevante (crear, modificar, eliminar, aprobar, cambiar de fase) DEBE quedar en una
  bitácora de auditoría con quién, qué, cuándo, el valor anterior y el nuevo.
- La bitácora es de solo anexado: ningún rol puede editarla ni borrarla desde la aplicación.
- Las líneas base de alcance, cronograma y costo NO DEBEN cambiar salvo mediante una solicitud de
  cambio aprobada, que queda enlazada al cambio.

**Por qué:** PMBOK exige control integrado de cambios, y la auditoría es la evidencia de
gobernanza que revisa la PMO.

### IV. Test-first (NO NEGOCIABLE)

- Los tests DEBEN escribirse antes de la implementación y fallar primero (rojo, verde,
  refactorizar). En `tasks.md`, las tareas de test preceden a las de implementación.
- La cobertura DEBE ser de al menos 80 % en Services y Policies, y en el código nuevo de cada PR.
- Los cálculos de EVM (PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC) y de los KPIs DEBEN probarse
  con casos numéricos conocidos, incluidos los bordes (divisiones por cero, valores vacíos).
- Una tarea NO DEBE declararse terminada sin ejecutar sus tests.

**Por qué:** los indicadores alimentan decisiones de la PMO; un cálculo erróneo destruye la
confianza en el CMI.

### V. Calidad continua en cada Pull Request

- Cada PR DEBE ejecutar en GitHub Actions: formato (Pint), análisis estático (Larastan), tests
  con cobertura y análisis de SonarQube Cloud con Quality Gate bloqueante ("Sonar way", cobertura
  de código nuevo ≥ 80 %, duplicación < 3 %).
- El pipeline DEBE publicar un comentario automático en el PR con los resultados.
- A partir de la spec 011, el pipeline DEBE además levantar el entorno efímero, ejecutar la prueba
  de carga y publicar las métricas de Prometheus y la captura de Grafana. Las specs anteriores no
  incumplen este principio por no tenerlo.
- Ningún PR se integra con el pipeline en rojo.

**Por qué:** el enunciado evalúa el pipeline de calidad, y bloquear temprano es más barato que
corregir al final.

### VI. Usabilidad y accesibilidad

- Toda vista DEBE cumplir WCAG 2.2 nivel AA: contraste, foco visible, navegación por teclado,
  etiquetas en los controles y ningún estado comunicado solo con color.
- Las vistas DEBEN aplicar las heurísticas de Nielsen, en especial visibilidad del estado,
  prevención de errores y reconocimiento antes que recuerdo.
- La interfaz DEBE estar en español, ser responsive (escritorio y tableta; nada se rompe por
  debajo de 768 px) y guiar al usuario por las fases del proyecto.
- Toda interacción de arrastre DEBE tener una alternativa sin arrastre (criterio 2.5.7).

**Por qué:** los usuarios son gerentes y la PMO, no técnicos; la usabilidad es un criterio de
evaluación y la spec 012 la audita.

### VII. Arquitectura MVC simple en Laravel

- Controllers delgados: reciben, delegan y responden.
- Policies para la autorización, Form Requests para la validación y Services para la lógica de
  negocio (EVM, KPIs, motor de fases).
- MongoDB es la única base de datos, a través de `mongodb/laravel-mongodb`.
- NO DEBEN añadirse dependencias, capas (repositorios, buses, microservicios) ni tecnologías fuera
  de este stack sin justificarlas en el `plan.md` de la spec y en un ADR.

**Por qué:** un equipo de tres personas con un semestre de plazo necesita una estructura que todos
entiendan; la complejidad se justifica, no se supone.

### VIII. Specs pequeñas y entrega incremental

- Cada spec DEBE producir valor utilizable y demostrable por sí sola, con datos semilla que
  permitan mostrarla sin cargar nada a mano.
- Las specs siguen la numeración y las dependencias de `docs/roadmap.md`; no se crean números
  nuevos.
- Si una spec crece más allá de uno o dos PR, DEBE dividirse.

**Por qué:** las entregas pequeñas reducen conflictos entre ramas paralelas y garantizan que
cada iteración tenga algo que mostrar.

### IX. Decisiones de base (ADR-002)

- Solo existen dos roles: Superadmin y Administrador. Sponsor, cliente y miembros del equipo
  son interesados o datos del proyecto, no usuarios del sistema.
- Las aprobaciones del sponsor, la aceptación del cliente y las aprobaciones de paso de fase se
  registran como evidencia ligada a un interesado: interesado, fecha, decisión, comentario y
  adjunto opcional.
- Versiones fijadas: Laravel 13.x, PHP 8.4, `mongodb/laravel-mongodb` ^5.7, MongoDB 8.0 y
  Node.js 22 LTS. No se cambia una versión mayor durante el semestre sin un ADR.
- El Quality Gate de CI se ejecuta en SonarQube Cloud; SonarQube Community queda como servicio
  local opcional.

**Por qué:** cierra los vacíos del enunciado de una sola forma para todo el equipo.

### X. Diseño coherente

- Toda vista DEBE seguir `context/design/design-guidelines.md`: metáfora de carpetas, acento
  morado, pastel por fase, semáforo reservado para la salud y tokens con contraste AA.
- NO DEBEN introducirse colores fuera de las tablas de tokens sin añadirlos a la guía y verificar
  su contraste.
- El CMI se construye como cuadrícula de widgets desde la spec 005.

**Por qué:** la consistencia visual entre pantallas hechas por personas distintas solo se logra
con una fuente común.

### XI. Modelo de datos documentado

- El `data-model.md` de toda spec que toque datos DEBE explicar qué se embebe, qué se referencia
  y qué índices se crean, con el motivo de cada decisión.
- Las consultas frecuentes DEBEN tener índice, y los filtros por proyecto DEBEN usar el campo del
  proyecto indexado.

**Por qué:** elegir MongoDB se defiende en el video; sin esta documentación el equipo no puede
justificarlo y las consultas degradan sin aviso.

### XII. Seguridad de base

- NO DEBEN versionarse secretos (`.env`, tokens, contraseñas); se usa `.env.example`.
- Toda entrada del usuario DEBE validarse con un Form Request.
- Las contraseñas se guardan con el hash de Laravel; los formularios usan protección CSRF; los
  adjuntos se validan por tipo y tamaño y no se sirven desde una ruta pública sin autorización.

**Por qué:** la aplicación guarda presupuestos y evidencias de aprobación; un error de seguridad
básico anula los demás atributos de calidad.

### XIII. Entorno reproducible

- Todo (aplicación, tests, análisis estático, cobertura y servicios de calidad y monitoreo) DEBE
  ejecutarse con `docker compose`. Nadie necesita PHP ni MongoDB instalados en su equipo.
- Los comandos del proyecto se documentan en `AGENTS.md` desde la spec 001.

**Por qué:** tres integrantes con sistemas distintos y tres agentes de IA solo obtienen el mismo
resultado si el entorno es el mismo.

### XIV. Spec-Driven Development y flujo de equipo

- Cada spec sigue el ciclo specify → clarify → plan → (checklist) → tasks → analyze →
  implement, con un responsable, una rama `NNN-nombre` y una carpeta `specs/NNN-nombre/`.
- `spec.md` describe solo el qué y el por qué; la tecnología entra en `plan.md`.
- NO DEBEN quedar marcas `[NEEDS CLARIFICATION]` abiertas antes de `plan`, ni implementarse si
  `analyze` reporta inconsistencias críticas.
- Todo cambio entra por Pull Request: nunca commit directo a `main`, `main` se integra con merge
  (no rebase) y nunca se usa `git push --force` en ramas compartidas.
- Las decisiones de arquitectura quedan en un ADR en `docs/decisions/`. Si una decisión aprobada
  cambia, se actualizan en el mismo PR la spec, el plan, las tareas y el ADR afectados.

**Por qué:** el proceso es parte de lo que se evalúa, y con trabajo paralelo es la única forma
de evitar contradicciones entre specs.

### XV. Idioma y conocimiento compartido

- La documentación y la interfaz están en español; los identificadores, comandos, nombres de
  archivo y el código, en inglés.
- No se usa el guion largo en documentos ni comentarios.
- Quien aprende algo útil en una spec DEBERÍA añadir una entrada en
  `docs/lecciones-aprendidas.md` en su PR.

**Por qué:** un código uniforme es más fácil de revisar, y las lecciones son insumo del cierre del
proyecto y del video.

## Restricciones técnicas

| Ámbito | Restricción |
|---|---|
| Backend | Laravel 13.x sobre PHP 8.4, patrón MVC (principio VII) |
| Frontend | Blade con Tailwind CSS y una librería de gráficos en JavaScript para el CMI |
| Datos | MongoDB 8.0 con `mongodb/laravel-mongodb` ^5.7 |
| Tests | Pest o PHPUnit; cobertura ≥ 80 % en Services, Policies y código nuevo |
| Entorno | Docker Compose: app y MongoDB desde la spec 001; SonarQube Community local opcional (perfil `calidad`); Prometheus y Grafana obligatorios desde la spec 011 (principio V) |
| CI/CD | GitHub Actions: Pint, Larastan, tests con cobertura, SonarQube Cloud, comentario en el PR; al integrar en `main`, imagen publicada en GitHub Container Registry |
| Fuera de alcance | Roles adicionales, portal de cliente, constructor libre de gráficos, despliegue en nube de pago |

## Flujo de trabajo y puertas de calidad

**Definición de terminado de cada spec:**

1. Criterios de aceptación cubiertos por tests que pasan.
2. Cobertura ≥ 80 % en la lógica nueva.
3. Quality Gate de SonarQube Cloud en verde y comentario del pipeline publicado en el PR.
4. Sin regresiones de accesibilidad en las vistas tocadas.
5. `AGENTS.md`, el README o el ADR correspondiente actualizados si cambió algo relevante.

**Antes de abrir o actualizar un PR** se ejecuta `python scripts/spec.py pre-pr`, que integra
`origin/main` y verifica los artefactos. El PR necesita la revisión aprobada de al menos otra
persona del equipo. Los cambios a archivos compartidos (rutas, `composer.json`, layouts, modelos
base) se avisan en el PR y se mantienen mínimos.

## Governance

- Esta constitución prevalece sobre cualquier otra práctica o instrucción del repositorio. Si
  `AGENTS.md`, una guía o un ADR la contradicen, manda la constitución hasta que se enmiende.
- **Enmiendas:** solo mediante un PR propio, con la justificación del cambio, aprobado por el
  equipo. Si la enmienda afecta specs en curso, el PR indica cómo se adaptan.
- **Versionado (SemVer):** MAJOR si se elimina o redefine un principio de forma incompatible;
  MINOR si se añade un principio o sección o se amplía una guía; PATCH si solo se aclara la
  redacción.
- **Cumplimiento:** el paso "Constitution Check" de cada `plan.md` y el `analyze` de cada spec
  verifican estos principios; las revisiones de PR también. Toda excepción se justifica en la
  tabla de complejidad del `plan.md`.
- Las reglas operativas del día a día para personas y agentes están en `AGENTS.md`.

**Version**: 1.0.1 | **Ratified**: 2026-12-06 | **Last Amended**: 2026-12-06
