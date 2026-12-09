# Especificación de la funcionalidad: Auditoría de UX y accesibilidad, demo y documentación

**Carpeta de la spec**: `012-ux-accesibilidad-entrega`

**Ramas de trabajo** (una por área): `012-mejora-visual`, `012-accesibilidad-fases`, `012-demo-cmi`

**Creada**: 2026-12-09

**Estado**: Borrador

**Entrada**: Antes de la entrega final necesitamos garantizar que la aplicación es fácil de usar y accesible: evaluarla con las heurísticas de Nielsen y con WCAG 2.2 nivel AA y corregir lo encontrado (contraste, navegación por teclado, etiquetas, foco visible, mensajes de error y estados vacíos). También necesitamos datos de demostración con un Superadmin, tres gerentes y cinco proyectos en distintas fases y estados de salud, una guía breve de uso para cada rol y la documentación de instalación, arquitectura y modelo de datos.

## Reparto por áreas

| Área | Rama | Alcance |
|---|---|---|
| Mejora visual | `012-mejora-visual` | CSS, layouts, componentes compartidos, inicio de sesión, tablero y portafolio |
| Accesibilidad de fases y documentación | `012-accesibilidad-fases` | Vistas de fases, usuarios, configuración y auditoría; README, arquitectura y modelo de datos |
| Demo y CMI | `012-demo-cmi` | Datos de demostración, cuadros de mando, exportaciones y guía de uso por rol |

Cada área entrega su PR por separado; esta spec es la referencia común. Quien necesite cambiar un archivo de otra área lo hace en un commit aparte y lo avisa en el PR.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Usar toda la aplicación con teclado y lector de pantalla (Prioridad: P1)

Una persona con discapacidad visual o motriz debe poder completar los flujos de cada rol sin ratón: navegar el menú, abrir y cerrar diálogos, llenar formularios y entender los errores.

**Prueba independiente**: ejecutar una revisión automática de accesibilidad sobre todas las pantallas y sobre los diálogos abiertos, a 1280 px y a 768 px, y recorrer con teclado un flujo por fase.

**Escenarios de aceptación**:

1. **Dado** cualquier pantalla de la aplicación, **cuando** se ejecuta la revisión automática (WCAG 2.2 AA), **entonces** no hay violaciones críticas ni serias.
2. **Dado** un diálogo, **cuando** se abre con teclado, **entonces** el foco entra en él, Escape lo cierra y el foco vuelve al control que lo abrió.
3. **Dado** un formulario con datos inválidos, **cuando** se envía, **entonces** cada error aparece junto a su campo y está asociado a él para lectores de pantalla.
4. **Dado** una tabla con desplazamiento, **cuando** se navega con teclado, **entonces** se puede enfocar y desplazar.

---

### Historia 2 - Evaluar la usabilidad con las heurísticas de Nielsen (Prioridad: P1)

El equipo documenta qué heurísticas se cumplen y corrige lo que no: estado visible del sistema, prevención de errores, reconocimiento antes que recuerdo, estados vacíos con la siguiente acción.

**Prueba independiente**: leer el informe de auditoría y comprobar que cada hallazgo tiene su corrección o su justificación.

**Escenarios de aceptación**:

1. **Dado** el informe de auditoría de las vistas de fases, **cuando** se revisa, **entonces** cada hallazgo indica criterio, corrección y archivo.
2. **Dado** una lista sin datos, **cuando** se abre, **entonces** muestra un mensaje y la acción siguiente.

---

### Historia 3 - Levantar una demostración completa con un comando (Prioridad: P1)

Quien evalúa el proyecto debe ver todos los estados sin preparar datos a mano: un Superadmin, tres gerentes y proyectos en distintas fases y estados de salud.

**Prueba independiente**: partir de una base vacía, ejecutar el comando de arranque y la carga de datos, e iniciar sesión con cada rol.

**Escenarios de aceptación**:

1. **Dado** una base vacía, **cuando** se carga la demostración, **entonces** existen 1 Superadmin, 3 gerentes y proyectos en Inicio, Planificación, Ejecución y Cierre con distintos estados de salud.
2. **Dado** que la carga se repite, **cuando** se ejecuta de nuevo, **entonces** no duplica datos.

---

### Historia 4 - Entender el sistema con la documentación y una guía por rol (Prioridad: P2)

Una persona nueva debe poder instalar, usar y entender la arquitectura leyendo el README, el diagrama de arquitectura, el modelo de datos y una guía breve por rol.

**Prueba independiente**: seguir el README en una máquina limpia y comprobar que cada enlace de documentación existe.

**Escenarios de aceptación**:

1. **Dado** el README, **cuando** se siguen sus pasos, **entonces** la aplicación queda funcionando con los datos de demostración.
2. **Dado** la documentación técnica, **cuando** se revisa, **entonces** incluye diagramas de capas, Docker, CI y observabilidad, y el modelo de datos con sus índices.
3. **Dado** cada rol, **cuando** se abre su guía, **entonces** describe sus tareas principales en pocos pasos.

## Requisitos *(obligatorio)*

- **FR-001**: Toda pantalla debe superar la revisión automática de accesibilidad WCAG 2.2 AA sin violaciones críticas ni serias, incluidos los diálogos abiertos.
- **FR-002**: La interfaz debe estar en español, incluidos los mensajes de validación y la paginación.
- **FR-003**: Los controles interactivos deben tener foco visible, objetivo táctil suficiente y alternativa sin arrastre.
- **FR-004**: Debe existir un informe de auditoría con las heurísticas de Nielsen y WCAG 2.2 AA, con hallazgos, correcciones y límites.
- **FR-005**: Los datos de demostración deben incluir 1 Superadmin, 3 gerentes y proyectos en distintas fases y estados de salud, y cargarse de forma idempotente.
- **FR-006**: Debe existir una guía breve de uso por rol.
- **FR-007**: El README, el diagrama de arquitectura y el modelo de datos deben estar actualizados con el estado final del proyecto.

## Criterios de éxito *(obligatorio)*

- **SC-001**: 0 violaciones críticas o serias en la revisión automática sobre todas las pantallas a 1280 px y 768 px.
- **SC-002**: La demostración se levanta con un comando y muestra todas las fases y estados de salud.
- **SC-003**: Una persona nueva completa la instalación siguiendo solo el README.

## Fuera de alcance

- Pruebas con usuarios reales y con lector de pantalla (la revisión automática cubre una parte de los problemas).
- Funcionalidad nueva de gestión de proyectos.
