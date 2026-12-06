# Especificación de la funcionalidad: Base técnica y pipeline de calidad

**Rama de la funcionalidad**: `001-base-y-ci`

**Creada**: 2026-12-06

**Estado**: Borrador

**Entrada**: Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse. Cada PR debe ejecutar el análisis estático del código, la suite de tests con informe de cobertura y un análisis de calidad con un umbral (quality gate) que bloquee la integración si no se cumple. Al terminar, el PR debe recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del quality gate con un enlace al detalle. El sistema debe poder levantarse en local con un solo comando y mostrar una página de estado.

## Clarifications

### Session 2026-12-06

- Q: ¿Se bloquea la integración de un PR si el análisis de calidad no pudo ejecutarse? → A: Sí, siempre. La verificación falla y el PR no se integra hasta que el análisis se vuelva a ejecutar con éxito; no hay excepción manual.
- Q: ¿Quién puede ver la página de estado y qué muestra? → A: Es pública y muestra solo el estado general (operativo o con fallas), el estado de cada componente (aplicación y base de datos) y la versión del sistema, sin detalles técnicos internos.
- Q: ¿Cuánto puede tardar como máximo el pipeline en publicar el comentario? → A: 10 minutos; si una verificación lo excede, se marca como fallida por tiempo agotado (aplica FR-006).
- Q: ¿Qué muestra el comentario cuando fallan tests? → A: Los números (pasados, fallidos, omitidos), los nombres de los tests fallidos hasta 10 (con "y N más" si hay más) y el enlace al registro completo.
- Q: ¿La spec 001 publica la imagen del sistema al integrar en `main`? → A: No. La construcción y publicación de la imagen y el perfil de producción quedan para la spec 011; la 001 lo declara fuera de alcance.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Retroalimentación automática de calidad en cada PR (Prioridad: P1)

Quien abre o actualiza un Pull Request recibe, sin hacer nada más, el resultado de las verificaciones de calidad: análisis estático, tests con cobertura y análisis de calidad con umbral. Al terminar, el PR muestra un comentario con el resumen.

**Por qué esta prioridad**: es el objetivo central de la spec y lo que el enunciado exige desde el primer PR. Sin esto, ninguna spec posterior tiene red de seguridad.

**Prueba independiente**: abrir un PR de prueba con un cambio mínimo y comprobar que aparecen las verificaciones y el comentario con tests, cobertura y estado del umbral, con su enlace al detalle.

**Escenarios de aceptación**:

1. **Dado** un PR abierto hacia `main`, **cuando** se publica su último commit, **entonces** se ejecutan el análisis estático, los tests con cobertura y el análisis de calidad.
2. **Dado** que las verificaciones terminaron, **cuando** se consulta el PR, **entonces** hay un comentario con el número de tests (pasados, fallidos y omitidos), los nombres de los fallidos, el porcentaje de cobertura y el estado del umbral de calidad con un enlace al detalle.
3. **Dado** un PR que ya tiene el comentario, **cuando** se sube un commit nuevo, **entonces** el mismo comentario se actualiza en lugar de crear uno nuevo.

---

### Historia 2 - El umbral de calidad bloquea la integración (Prioridad: P1)

Si el código nuevo no cumple el umbral de calidad (cobertura del código nuevo de al menos 80 % y duplicación de como máximo 3 %), o si alguna verificación falla, el PR no puede integrarse.

**Por qué esta prioridad**: sin bloqueo, la retroalimentación es solo informativa y la calidad se degrada con cada PR.

**Prueba independiente**: abrir un PR de prueba con código sin tests suficientes y comprobar que el comentario muestra el umbral en rojo y que el botón de integrar queda deshabilitado.

**Escenarios de aceptación**:

1. **Dado** un PR cuyo código nuevo tiene cobertura inferior al umbral, **cuando** termina el análisis, **entonces** el umbral aparece como no superado y la integración queda bloqueada.
2. **Dado** un PR con un test fallido o con errores de análisis estático, **cuando** terminan las verificaciones, **entonces** el PR aparece con verificación fallida y no puede integrarse.
3. **Dado** un PR que cumple todo, **cuando** terminan las verificaciones, **entonces** el umbral aparece como superado y la integración queda habilitada (con la aprobación requerida por la regla de la rama principal).

---

### Historia 3 - Levantar el sistema en local con un solo comando (Prioridad: P2)

Cualquier integrante del equipo, sin tener instalado el lenguaje ni la base de datos, levanta el sistema con un único comando y ve una página de estado que confirma que todo funciona.

**Por qué esta prioridad**: da un entorno reproducible para las tres personas y los tres agentes de IA, y es el esqueleto sobre el que se construyen las demás specs.

**Prueba independiente**: en un equipo recién clonado, ejecutar el comando único y abrir la página de estado en el navegador.

**Escenarios de aceptación**:

1. **Dado** un repositorio recién clonado con solo las herramientas de contenedores instaladas, **cuando** se ejecuta el comando único de arranque, **entonces** el sistema queda disponible en una dirección local indicada en la documentación.
2. **Dado** el sistema en marcha, **cuando** se abre la página de estado, **entonces** se ve de forma clara que la aplicación y la base de datos responden, junto con la versión del sistema.
3. **Dado** que la base de datos no responde, **cuando** se abre la página de estado, **entonces** se indica con texto (no solo con color) qué componente falla.

---

### Historia 4 - Ejecutar las mismas verificaciones antes de abrir el PR (Prioridad: P3)

El equipo ejecuta en local, con comandos documentados, el análisis estático, los tests y la cobertura, y puede revisar la calidad con la herramienta de análisis local opcional antes de abrir el PR.

**Por qué esta prioridad**: acorta el ciclo de corrección, pero el pipeline del PR ya garantiza el resultado.

**Prueba independiente**: ejecutar en local cada comando documentado y comprobar que su resultado coincide con el del pipeline.

**Escenarios de aceptación**:

1. **Dado** el sistema levantado en local, **cuando** se ejecutan los comandos documentados de análisis estático, tests y cobertura, **entonces** se obtiene el mismo resultado que en el PR.
2. **Dado** un integrante nuevo, **cuando** lee la documentación, **entonces** encuentra todos los comandos del proyecto en un solo lugar.

---

### Casos límite

- ¿Qué pasa si el servicio de análisis de calidad no responde o excede su tiempo? El PR debe mostrar la verificación como fallida con un mensaje claro, sin quedar "pendiente" para siempre, y no puede integrarse hasta que se vuelva a ejecutar con éxito.
- ¿Qué pasa si un PR viene de un fork o de una cuenta sin acceso a los secretos del análisis de calidad? El comentario debe indicar que el análisis no pudo ejecutarse y por qué, y la integración no queda habilitada por omisión.
- ¿Qué pasa si no hay tests o la cobertura no se puede calcular? El comentario debe mostrar la cobertura como "no disponible" y el umbral como no superado.
- ¿Qué pasa si dos commits se publican casi a la vez? Solo el resultado del commit más reciente debe quedar visible en el comentario.
- ¿Qué pasa si el comando de arranque se ejecuta con el puerto ya ocupado o sin contenedores iniciados? Debe fallar con un mensaje que indique cómo resolverlo.
- ¿Qué pasa si el PR solo cambia documentación? Las verificaciones deben terminar igualmente y reportar su estado.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: Cada PR hacia la rama principal DEBE ejecutar automáticamente el análisis estático del código, los tests con informe de cobertura y el análisis de calidad con umbral.
- **FR-002**: El análisis de calidad DEBE aplicar un umbral que exija al menos 80 % de cobertura en el código nuevo y como máximo 3 % de duplicación.
- **FR-003**: Si el umbral no se cumple, o falla alguna verificación, el sistema DEBE impedir la integración del PR.
- **FR-004**: Al terminar las verificaciones, el sistema DEBE publicar en el PR un comentario con: cantidad de tests pasados, fallidos y omitidos; los nombres de los tests fallidos (como máximo 10, seguidos de "y N más" si hay más); porcentaje de cobertura; estado del umbral de calidad; un enlace al detalle del análisis y otro al registro completo de la ejecución.
- **FR-005**: Cuando se publica un commit nuevo en el mismo PR, el sistema DEBE actualizar el comentario existente y no crear uno nuevo.
- **FR-006**: Si alguna verificación no puede ejecutarse (servicio caído, tiempo agotado, falta de acceso), DEBE marcarse como fallida, el comentario DEBE indicar la causa y el PR NO DEBE poder integrarse hasta que la verificación se vuelva a ejecutar con éxito. No existe excepción manual para saltarse este bloqueo.
- **FR-007**: El sistema DEBE poder levantarse en un equipo recién clonado con un único comando documentado, sin instalar el lenguaje ni la base de datos.
- **FR-008**: El sistema DEBE ofrecer una página de estado, accesible sin iniciar sesión, que muestre solo: el estado general (operativo o con fallas), el estado de cada componente (aplicación y base de datos) y la versión del sistema. NO DEBE mostrar detalles técnicos internos (versiones de componentes, nombres de servidores, configuración, tiempos de respuesta ni mensajes de error crudos).
- **FR-009**: La página de estado DEBE comunicar el estado con texto además de color, cumplir contraste AA y ser usable por teclado, siguiendo la guía de diseño del proyecto.
- **FR-010**: El proyecto DEBE documentar en un solo lugar los comandos para levantar el entorno, ejecutar tests, análisis estático y cobertura.
- **FR-011**: El equipo DEBE poder ejecutar en local las mismas verificaciones que el pipeline, y revisar la calidad con una herramienta de análisis local opcional.
- **FR-012**: El repositorio DEBE incluir una configuración de ejemplo para los valores sensibles; los secretos reales NO DEBEN versionarse.
- **FR-013**: El esqueleto DEBE incluir al menos un test de ejemplo que pase, para que el pipeline tenga qué ejecutar desde el primer PR.
- **FR-014**: La regla de la rama principal DEBE exigir que las verificaciones del pipeline de calidad estén en verde, además de las ya existentes.
- **FR-015**: Las verificaciones del pipeline DEBEN terminar en 10 minutos como máximo y el informe del PR DEBE publicarse en los 2 minutos siguientes; si una verificación supera ese tiempo, DEBE marcarse como fallida por tiempo agotado y aplicarse FR-006.

### Entidades clave

- **Ejecución de verificación**: resultado de correr el pipeline sobre un commit de un PR; incluye estado de análisis estático, tests, cobertura y umbral de calidad.
- **Informe del PR**: comentario único por PR que resume la última ejecución y enlaza al detalle.
- **Estado del sistema**: información que muestra la página de estado (componentes y su salud, versión).

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El 100 % de los PR hacia la rama principal reciben el comentario de resultados sin intervención manual.
- **SC-002**: El comentario aparece en 10 minutos o menos desde que se publica el commit en al menos el 95 % de los PR; ninguna ejecución queda en curso más de 10 minutos sin resultado.
- **SC-003**: El 100 % de los PR que incumplen el umbral de calidad quedan imposibilitados de integrarse, comprobado con un PR de prueba que lo incumple.
- **SC-004**: Una persona con un equipo recién clonado levanta el sistema y ve la página de estado en menos de 10 minutos siguiendo solo la documentación.
- **SC-005**: Los tres integrantes del equipo obtienen el mismo resultado de tests y análisis al ejecutarlos en local que el que muestra el pipeline.
- **SC-006**: Un PR de prueba con código sin cobertura suficiente demuestra el bloqueo, y uno que cumple demuestra la integración habilitada, ambos con evidencia en el PR.

## Supuestos

- El equipo (tres personas) y sus agentes de IA trabajan en equipos con sistemas distintos, por eso el entorno local usa contenedores y no requiere instalaciones adicionales.
- El análisis de calidad en el pipeline usa el servicio en la nube gratuito para repositorios públicos definido en el ADR-002 (D4); el análisis local es opcional.
- El umbral de calidad es el definido en la constitución y el ADR-002: cobertura del código nuevo de al menos 80 % y duplicación de como máximo 3 %.
- Las versiones del stack son las fijadas en la constitución (principio IX) y se concretan en el plan.
- Esta spec no incluye monitoreo ni paneles de métricas, ni la construcción y publicación de la imagen del sistema al integrar en `main`, ni el perfil de producción (todo eso es de la spec 011). Tampoco incluye usuarios, roles ni autenticación (spec 002).
- Las reglas de aprobación de la rama principal ya existen (una aprobación y verificaciones obligatorias); esta spec añade las verificaciones nuevas a esa lista.
- Los PR de forks sin acceso a secretos son un caso excepcional; el equipo trabaja con ramas del mismo repositorio.
