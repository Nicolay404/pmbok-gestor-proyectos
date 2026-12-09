# Especificación de la funcionalidad: Observabilidad en CI/CD

**Rama de la funcionalidad**: `011-observabilidad`

**Creada**: 2026-12-08

**Estado**: Borrador

**Entrada**: Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción. En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos. (Decisiones previas en ADR-002 D3: entorno temporal dentro del propio pipeline, sin nube ni costo; prueba de carga de unos 60 segundos sobre los flujos principales; imagen publicada al fusionar en `main`; "producción" es un perfil del entorno que corre en la máquina de demostración del equipo.)

## Clarifications

### Session 2026-12-08

- Q: ¿Por qué canal se notifican las alertas? → A: Por un canal de chat del equipo, además de verse en el panel con su historial.
- Q: ¿Las métricas del PR bloquean la integración si superan un umbral? → A: No. Son informativas; solo bloquea que el monitoreo no se haya podido ejecutar.
- Q: ¿Quién puede ver el panel de producción? → A: El equipo con un usuario administrador y el ingeniero evaluador con un usuario de solo lectura; nadie sin iniciar sesión.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Ver el rendimiento de cada Pull Request en su comentario (Prioridad: P1)

Quien abre o revisa un PR quiere saber, sin levantar nada en su equipo, si el cambio empeora el comportamiento de la aplicación en ejecución. El pipeline levanta la aplicación en un entorno temporal con datos de demostración, le aplica una carga corta y realista sobre los flujos principales, y el comentario automático del PR muestra la latencia p95, la tasa de errores, las peticiones por segundo y el consumo de memoria, junto con una captura del panel de monitoreo y un enlace para descargarla.

**Por qué esta prioridad**: es lo que exige el enunciado (§7.4 y §7.5) en cada PR y lo que el ingeniero evaluará primero; sin esto la spec no cumple su objetivo.

**Prueba independiente**: abrir un PR cualquiera y comprobar que el comentario automático incluye una sección de monitoreo con las cuatro métricas con su unidad y la captura del panel, y que las cifras corresponden a la ejecución de ese PR.

**Escenarios de aceptación**:

1. **Dado** un PR abierto con el pipeline en marcha, **cuando** se ejecutan las verificaciones de calidad, **entonces**, en la misma ejecución, el pipeline levanta el entorno temporal, ejecuta la prueba de carga durante unos 60 segundos y el comentario del PR muestra latencia p95 (ms), tasa de errores (%), peticiones por segundo y memoria máxima (MB).
2. **Dado** el mismo PR, **cuando** se publica el comentario, **entonces** incluye una imagen o un enlace a la captura del panel de monitoreo tomada al final de la prueba de carga.
3. **Dado** un PR que ya tenía comentario, **cuando** se sube un nuevo commit, **entonces** se actualiza el mismo comentario (no se crea uno nuevo) con las métricas del último commit.
4. **Dado** que el entorno temporal no arranca o la prueba de carga no se puede ejecutar, **cuando** se publica el comentario, **entonces** la sección de monitoreo indica que no hay métricas y el motivo, y el PR no queda integrable (igual que cualquier otra verificación que no se pudo ejecutar).

---

### Historia 2 - Usar el panel de monitoreo en local (Prioridad: P2)

Una persona del equipo quiere ver en su equipo el mismo panel que aparece en el PR, para investigar un problema de rendimiento antes de subir su cambio. Con un solo comando levanta el monitoreo junto a la aplicación y abre el panel, que ya viene configurado y muestra las métricas mientras usa la aplicación o ejecuta la prueba de carga.

**Por qué esta prioridad**: el enunciado pide levantar el monitoreo en local con el resto del entorno, y el panel versionado es el mismo que se usa en el PR y en producción; definirlo una vez evita tres versiones distintas.

**Prueba independiente**: en un equipo con solo Docker, levantar el monitoreo con el comando documentado, navegar por la aplicación y ver que el panel muestra peticiones, latencia, errores y memoria sin configurarlo a mano.

**Escenarios de aceptación**:

1. **Dado** el entorno local levantado con el monitoreo activado, **cuando** la persona abre el panel, **entonces** encuentra ya cargado el panel del proyecto con las cuatro métricas, sin importar ni configurar nada.
2. **Dado** el panel abierto, **cuando** la persona navega por la aplicación, **entonces** las métricas se actualizan en menos de 30 segundos.
3. **Dado** el entorno local sin el monitoreo activado, **cuando** la persona usa la aplicación, **entonces** funciona igual que antes y no consume recursos de monitoreo (el monitoreo es opcional en local).
4. **Dado** que la persona quiere reproducir la prueba del PR, **cuando** ejecuta el comando documentado de la prueba de carga, **entonces** obtiene las mismas cuatro métricas que en el comentario del PR.

---

### Historia 3 - Publicar cada versión integrada y verla en producción (Prioridad: P3)

Cuando un PR se fusiona en `main`, el equipo quiere que esa versión quede empaquetada y publicada automáticamente, y que la máquina de demostración pueda levantarla en modo producción con el panel de monitoreo siempre disponible.

**Por qué esta prioridad**: el enunciado pide build, despliegue y paneles de producción al fusionar; depende de que las métricas y el panel (historias 1 y 2) ya existan.

**Prueba independiente**: fusionar un PR en `main`, comprobar que la versión queda publicada con un identificador que la vincula al commit, levantar el modo producción con el comando documentado en la máquina de demostración y abrir el panel.

**Escenarios de aceptación**:

1. **Dado** un PR fusionado en `main`, **cuando** termina el pipeline de `main`, **entonces** la nueva versión de la aplicación queda publicada en el registro del repositorio, identificada por el commit y marcada como la última.
2. **Dado** la máquina de demostración con Docker, **cuando** se levanta el modo producción con el comando documentado, **entonces** arranca la última versión publicada (sin compilar nada en la máquina), con su base de datos, el monitoreo y el panel.
3. **Dado** el modo producción en marcha, **cuando** alguien con acceso abre el panel, **entonces** ve las métricas reales de uso de esa instancia.
4. **Dado** que el pipeline de `main` falla al construir o publicar, **cuando** termina, **entonces** la versión anterior sigue siendo la última publicada y el fallo queda visible en el historial del pipeline.

---

### Historia 4 - Recibir alertas cuando producción se degrada (Prioridad: P4)

El equipo quiere enterarse sin vigilar el panel cuando la aplicación en producción empieza a fallar o a responder lento, para reaccionar antes de una demostración o una revisión.

**Por qué esta prioridad**: cierra el requisito de "alertas básicas" del enunciado; aporta valor solo cuando producción ya existe (historia 3).

**Prueba independiente**: con el modo producción en marcha, provocar errores o lentitud de forma controlada y comprobar que la alerta pasa a estado disparado y se notifica, y que vuelve a estado normal cuando la situación se corrige.

**Escenarios de aceptación**:

1. **Dado** el modo producción en marcha, **cuando** la tasa de errores del servidor supera el 5 % de las peticiones durante 5 minutos seguidos, **entonces** se dispara la alerta de tasa de errores.
2. **Dado** el modo producción en marcha, **cuando** la latencia p95 supera 1 segundo durante 5 minutos seguidos, **entonces** se dispara la alerta de latencia.
3. **Dado** una alerta disparada, **cuando** la métrica vuelve por debajo del umbral, **entonces** la alerta se resuelve sola y queda registrado cuándo empezó y cuándo terminó.
4. **Dado** una alerta disparada, **cuando** se notifica, **entonces** llega un mensaje al canal de chat del equipo con el nombre de la alerta, el valor actual, el umbral y un enlace al panel, y otro mensaje cuando se resuelve.

---

### Casos límite

- **Pipeline sin el entorno temporal disponible** (por ejemplo, la imagen no compila): la sección de monitoreo del comentario dice "sin métricas" con el motivo y el PR no queda integrable.
- **Prueba de carga con errores de la aplicación**: no es un fallo del pipeline; la tasa de errores se informa tal cual en el comentario para que el revisor la valore.
- **Métrica sin datos** (por ejemplo, ninguna petición registrada): el comentario muestra "sin datos" en esa métrica en lugar de 0, para no confundir ausencia de datos con un buen resultado.
- **PR desde un fork** sin permisos para comentar o publicar: se aplica el mismo comportamiento que ya tiene el comentario de la spec 001 (el resumen queda en el resumen del pipeline).
- **Varias ejecuciones del mismo PR en paralelo**: solo se conserva el comentario de la ejecución más reciente.
- **Acceso a las métricas en bruto**: la página de métricas de la aplicación no es accesible desde fuera del entorno en producción; solo la consulta el monitoreo.
- **Reinicio de la máquina de demostración**: al volver a levantar el modo producción, el panel y las reglas de alerta vuelven a estar disponibles sin configurarlos a mano (el historial de métricas puede perderse si se borra el volumen).
- **Rutas con identificadores** (por ejemplo, un proyecto concreto): las métricas se agrupan por ruta genérica, no por cada identificador, para que el número de series no crezca sin control.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Métricas de la aplicación**

- **FR-001**: La aplicación DEBE exponer métricas de su funcionamiento: número de peticiones, duración de las peticiones y respuestas con error, agrupadas por ruta genérica, método y código de respuesta.
- **FR-002**: El consumo de memoria DEBE obtenerse del entorno donde corre la aplicación (el contenedor), no estimarse desde la propia aplicación.
- **FR-003**: Las métricas de la aplicación NO DEBEN ser accesibles desde fuera del entorno en producción; solo las consulta el sistema de monitoreo.
- **FR-004**: Registrar las métricas NO DEBE añadir más de 5 ms a la latencia p95 de una petición ni hacer fallar una petición si el registro falla.

**Pull Request**

- **FR-005**: En cada PR, en la misma ejecución que las verificaciones de calidad, el pipeline DEBE levantar un entorno temporal completo (aplicación, base de datos con datos de demostración y monitoreo) sin depender de servicios externos de pago.
- **FR-006**: El pipeline DEBE ejecutar una prueba de carga de unos 60 segundos que recorra los flujos principales de la aplicación: inicio de sesión, portafolio de proyectos, carpeta de un proyecto y página de estado, con usuarios de demostración.
- **FR-007**: Al terminar la prueba, el pipeline DEBE calcular sobre la ventana de la prueba: latencia p95 en milisegundos, tasa de errores (respuestas 5xx sobre el total) en porcentaje, peticiones por segundo y memoria máxima de la aplicación en MB.
- **FR-008**: El pipeline DEBE tomar una captura del panel de monitoreo al final de la prueba y conservarla como resultado descargable de la ejecución.
- **FR-009**: El comentario automático del PR (spec 001) DEBE incluir una sección de monitoreo con las cuatro métricas (valor y unidad) y la captura del panel o su enlace, actualizando el mismo comentario en cada commit.
- **FR-010**: Si el entorno temporal o la prueba de carga no se pueden ejecutar, la sección de monitoreo DEBE indicarlo con el motivo y la verificación DEBE quedar en rojo, de modo que el PR no sea integrable.
- **FR-011**: Las métricas del PR son informativas: un valor alto de latencia o de errores NO DEBE bloquear la integración por sí mismo.
- **FR-012**: La ejecución completa de la etapa de monitoreo del PR NO DEBE añadir más de 6 minutos al pipeline.

**Panel de monitoreo**

- **FR-013**: El panel de monitoreo DEBE estar versionado en el repositorio y cargarse automáticamente, igual en local, en el PR y en producción.
- **FR-014**: El panel DEBE mostrar al menos: peticiones por segundo, latencia p50 y p95, tasa de errores, memoria de la aplicación, y las rutas más lentas.
- **FR-015**: En local, el monitoreo DEBE poder levantarse con un comando documentado junto al resto del entorno, y ser opcional (la aplicación funciona igual sin él).
- **FR-016**: La prueba de carga DEBE poder ejecutarse en local con un comando documentado y dar las mismas cuatro métricas que el PR.

**Publicación y producción**

- **FR-017**: Al fusionar en `main`, el pipeline DEBE construir la imagen de la aplicación y publicarla en el registro del repositorio, identificada por el commit y marcada como la última versión.
- **FR-018**: DEBE existir un modo producción, levantado con un comando documentado, que use la última imagen publicada (sin compilar en la máquina), con base de datos persistente, monitoreo, panel y reglas de alerta.
- **FR-019**: En el modo producción, la aplicación DEBE ejecutarse con configuración de producción (sin modo de depuración ni mensajes de error detallados) y con los secretos tomados de un archivo de entorno que no está en el repositorio.
- **FR-020**: El acceso al panel en producción DEBE requerir inicio de sesión, sin acceso anónimo. DEBE haber un usuario administrador para el equipo y un usuario de solo lectura para el ingeniero evaluador, que puede ver el panel y las alertas pero no cambiarlos. Las credenciales DEBEN configurarse por variables de entorno, nunca con valores por defecto.

**Alertas**

- **FR-021**: DEBE existir una alerta de tasa de errores que se dispare cuando los errores del servidor superen el 5 % de las peticiones durante 5 minutos seguidos.
- **FR-022**: DEBE existir una alerta de latencia que se dispare cuando la latencia p95 supere 1 segundo durante 5 minutos seguidos.
- **FR-023**: Las alertas DEBEN resolverse solas cuando la métrica vuelve por debajo del umbral, y su historial (inicio y fin) DEBE poder consultarse.
- **FR-023a**: Cada alerta disparada y cada resolución DEBE notificarse en el canal de chat del equipo con el nombre de la alerta, el valor actual, el umbral y un enlace al panel. La dirección del canal es un secreto que se configura por variable de entorno; si no está configurada, las alertas siguen visibles en el panel.
- **FR-024**: Los umbrales de las alertas DEBEN estar versionados en el repositorio y documentados, para cambiarlos con un PR.
- **FR-025**: DEBE existir una forma documentada de comprobar que las alertas funcionan (provocar errores o lentitud de forma controlada en un entorno que no sea el de un usuario real).

**Documentación**

- **FR-026**: `AGENTS.md` y el README DEBEN documentar los comandos de monitoreo local, prueba de carga y modo producción, y las variables de entorno nuevas en `.env.example`.

### Entidades clave

- **Métrica de petición**: cuenta y duración de las peticiones de la aplicación, con ruta genérica, método y código de respuesta.
- **Resultado de prueba de carga**: las cuatro métricas de una ejecución (p95, tasa de errores, peticiones por segundo, memoria máxima), la ventana de tiempo y el commit al que corresponden.
- **Panel de monitoreo**: definición versionada de las gráficas que se cargan en local, en el PR y en producción.
- **Regla de alerta**: métrica, umbral, duración mínima y estado (normal, pendiente, disparada, resuelta).
- **Versión publicada**: imagen de la aplicación identificada por el commit de `main` y la marca "última".

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El 100 % de los PR abiertos después de integrar esta spec muestran en su comentario las cuatro métricas y la captura del panel, o el motivo por el que faltan.
- **SC-002**: La etapa de monitoreo del PR termina en menos de 6 minutos en el 90 % de las ejecuciones.
- **SC-003**: Dos ejecuciones de la prueba de carga sobre el mismo commit dan una latencia p95 que difiere menos de un 30 %, para que la cifra sirva para comparar PR.
- **SC-004**: Una persona nueva del equipo, con solo Docker, levanta el monitoreo local y ve el panel con datos en menos de 5 minutos siguiendo la documentación.
- **SC-005**: Cada fusión en `main` deja una versión publicada en menos de 15 minutos, y el modo producción la levanta en la máquina de demostración con un solo comando.
- **SC-006**: Al provocar una tasa de errores del 10 % durante 6 minutos en producción, la alerta de errores se dispara en menos de 7 minutos desde el inicio, y se resuelve sola en menos de 7 minutos después de corregirlo.
- **SC-007**: Registrar las métricas no empeora la latencia p95 de la aplicación en más de 5 ms frente a la misma prueba sin métricas.

## Supuestos

- El comentario automático del PR y su script (spec 001) se amplían con una sección nueva; no se reemplazan.
- La prueba de carga usa los usuarios y los 5 proyectos de demostración que ya crean los seeders (specs 002 y 003); no se crean datos nuevos solo para la prueba.
- Los flujos principales para la carga son los que ya existen en `main` (inicio de sesión, portafolio, carpeta del proyecto, estado); las fases y los CMI que integren otras specs se pueden añadir después sin cambiar esta spec.
- Las cifras de un runner compartido de CI varían; por eso se informan y no se comparan con un valor absoluto entre PR distintos.
- La "máquina de demostración" es un equipo del equipo con Docker; una VM gratuita queda fuera del alcance (ADR-002 D3). No se configuran dominio propio ni HTTPS.
- La captura del panel se adjunta como resultado descargable de la ejecución y se enlaza desde el comentario; incrustarla como imagen visible depende de dónde pueda alojarse sin costo y se decide en el plan.
- El historial de métricas se conserva el tiempo por defecto de la herramienta de monitoreo (unos 15 días) en producción; en el PR se descarta al terminar.
- Umbrales de alerta por defecto (5 % de errores y p95 de 1 s durante 5 minutos) son valores estándar para una aplicación web pequeña y se pueden ajustar con un PR.

## Fuera de alcance

- Trazas distribuidas, centralización de logs y métricas de negocio (KPIs del CMI): son de las specs 005 y 010.
- Despliegue en una nube o VM pública, dominio propio y HTTPS.
- Pruebas de estrés o de capacidad máxima; la prueba de carga es corta y sirve para comparar PR.
- Escalado automático o alta disponibilidad de producción.
