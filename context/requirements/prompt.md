# Aplicación web para la gestión de proyectos de software (PMBOK 7.ª edición)

## 1. Objetivo

Construir una aplicación web para gestionar varios proyectos de desarrollo de software siguiendo la **7.ª edición del PMBOK**. La aplicación debe guiar a cada gerente de proyecto a lo largo del ciclo de vida completo (inicio → planificación → ejecución → seguimiento y control → cierre) y dar a la PMO una visión consolidada de todo el portafolio mediante cuadros de mando integrales (CMI).

## 2. Roles y permisos

| Rol | Quién es | Puede |
|---|---|---|
| **Superadmin** | Líder de la PMO | Crear proyectos y asignarles un gerente; gestionar usuarios y roles; ver todos los proyectos en modo lectura; ver el CMI consolidado del portafolio; definir plantillas, umbrales de KPI y catálogos (tipos de riesgo, estados, etc.). |
| **Administrador** | Gerente de proyecto | Gestionar de forma completa e **independiente** solo los proyectos que tiene asignados; ver el CMI de esos proyectos. No ve los proyectos de otros gerentes. |

- El aislamiento entre proyectos es obligatorio: cada consulta y cada acción se autoriza por proyecto (Policies/Gates de Laravel) y se cubre con tests.
- Toda acción relevante queda registrada en una bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo).

## 3. Flujo del proyecto (estricto)

Cada proyecto avanza por fases en orden. **No se puede pasar a la siguiente fase sin completar los entregables obligatorios de la actual y sin la aprobación registrada** (fecha, responsable y comentario). Cada entregable indica el dominio de desempeño del PMBOK 7 al que contribuye.

| Fase | Entregables y funciones mínimas | Dominios PMBOK 7 |
|---|---|---|
| **Inicio** | Acta de constitución (objetivo, justificación, alcance de alto nivel, presupuesto y fechas preliminares, sponsor); registro de interesados con poder/interés; aprobación del sponsor. | Interesados, Enfoque de desarrollo y ciclo de vida |
| **Planificación** | Elección del enfoque (predictivo, ágil o híbrido); alcance y EDT/WBS o backlog; cronograma con hitos (vista Gantt); presupuesto y línea base de costos; matriz de roles (RACI); registro de riesgos (probabilidad, impacto, respuesta, responsable); plan de comunicaciones; criterios de calidad y de aceptación. | Planificación, Equipo, Incertidumbre |
| **Ejecución** | Tareas con responsable, estado y avance (vista Kanban); registro de horas y costos reales; registro de incidentes; entregables con aceptación del cliente. | Trabajo del proyecto, Entrega, Equipo |
| **Seguimiento y control** | Valor ganado (PV, EV, AC, CPI, SPI, EAC); semáforos frente a la línea base; solicitudes de cambio con flujo de aprobación que actualiza la línea base; seguimiento de riesgos y lecciones aprendidas en curso. | Medición, Incertidumbre |
| **Cierre** | Aceptación formal de los entregables; informe final (alcance, plazo, costo y calidad frente a la línea base); lecciones aprendidas; archivo del proyecto en solo lectura. | Entrega, Medición |

## 4. Cuadros de mando integrales (CMI)

Cada CMI se organiza en las cuatro perspectivas del Balanced Scorecard, con KPIs, metas, umbrales configurables y semáforo (verde, amarillo, rojo):

| Perspectiva | KPIs de ejemplo |
|---|---|
| Financiera | CPI, desviación del presupuesto, EAC frente al BAC |
| Cliente / interesados | Entregables aceptados, satisfacción del sponsor, incidentes abiertos del cliente |
| Procesos internos | SPI, hitos cumplidos, solicitudes de cambio aprobadas o rechazadas, riesgos altos abiertos |
| Aprendizaje y crecimiento | Lecciones aprendidas registradas, capacitación del equipo, rotación |

- **CMI por proyecto** (gerente): KPIs del proyecto, tendencia en el tiempo, alertas y fase actual.
- **CMI de portafolio** (superadmin): resumen gerencial de todos los proyectos. Incluye un ranking por salud, la distribución por fase, el presupuesto total frente al ejecutado, los proyectos en rojo y la posibilidad de abrir el detalle de cada proyecto.
- Exportación a PDF y Excel.

## 5. Usabilidad, UX y UI

- Debe cumplir las 10 heurísticas de Nielsen y la accesibilidad **WCAG 2.2 nivel AA** (contraste, navegación por teclado, etiquetas en formularios, foco visible).
- Diseño responsive (escritorio y tableta como mínimo).
- Interfaz completamente en español.
- Navegación guiada por fases: un indicador de progreso del ciclo de vida, que muestre qué falta para avanzar.
- Validaciones en línea, mensajes de error claros y confirmación antes de las acciones destructivas.
- Sistema de diseño consistente (colores, tipografía, componentes) y estados vacíos que expliquen qué hacer.

## 6. Tecnología

- **Backend:** Laravel (última versión estable) con arquitectura **MVC**. Las Policies se encargan de la autorización, los Form Requests de la validación y los Services de la lógica de negocio (cálculo de EVM y KPIs).
- **Frontend:** vistas Blade con Tailwind CSS. Las gráficas del CMI se hacen con una librería de gráficos en JavaScript.
- **Base de datos:** **MongoDB** mediante el paquete oficial `mongodb/laravel-mongodb`. Documenta el modelo de documentos (qué se embebe y qué se referencia) y los índices.
- **Tests:** PHPUnit o Pest, con tests unitarios y de integración. La cobertura mínima es del 80 % en la lógica de negocio y en las Policies.
- **Entorno:** Docker Compose para levantar la aplicación, MongoDB, SonarQube, Prometheus y Grafana en local.

## 7. Pipeline de CI/CD (GitHub Actions)

En cada Pull Request el pipeline debe ejecutar, en este orden:

1. **Build** y análisis estático (Laravel Pint, PHPStan o Larastan).
2. **Tests** con informe de cobertura.
3. **SonarQube:** análisis de calidad con el informe de cobertura. Usa un *Quality Gate* que bloquee el merge si falla (bugs, vulnerabilidades, code smells, cobertura o duplicación).
4. **Monitoreo:** despliega la aplicación en un entorno efímero, ejecuta una prueba de carga corta y recoge métricas con **Prometheus** (latencia p95, tasa de errores, peticiones por segundo, memoria). Exporta un panel de **Grafana** con esos resultados.
5. **Comentario automático en el PR (obligatorio)** con el resumen de tests y cobertura, el estado del Quality Gate de SonarQube (con enlace), las métricas clave de Prometheus y el enlace o captura del panel de Grafana.

Al hacer merge a `main`: build de la imagen, despliegue y paneles de Grafana para el monitoreo en producción, con alertas básicas.

## 8. Criterios de aceptación

- [ ] Un gerente no puede ver ni modificar proyectos que no tiene asignados (cubierto por tests).
- [ ] No se puede avanzar de fase sin los entregables obligatorios y la aprobación registrada.
- [ ] Las solicitudes de cambio aprobadas actualizan la línea base y quedan en la auditoría.
- [ ] Los CMI de proyecto y de portafolio calculan correctamente los KPIs de la sección 4, con tests sobre el cálculo de EVM.
- [ ] Cada PR muestra el comentario automático de la sección 7.5, y el Quality Gate de SonarQube bloquea el merge si falla.
- [ ] La aplicación pasa una revisión de accesibilidad WCAG 2.2 AA.
- [ ] Datos de demostración (seeders): 1 superadmin, 3 gerentes y 5 proyectos en distintas fases y estados de salud.

## 9. Entregables esperados

1. Código fuente con un README (instalación, Docker Compose, variables de entorno).
2. Diagrama de arquitectura y modelo de datos de MongoDB.
3. Configuración del pipeline (`.github/workflows/`), de SonarQube, de Prometheus y de los paneles de Grafana.
4. Usuarios de prueba y guía breve de uso para cada rol.

## 10. Forma de trabajo

Antes de escribir código, presenta un plan por iteraciones (MVP primero: roles, proyectos, fase de Inicio y CMI básico) y espera mi aprobación. Si algo de este documento es ambiguo o contradictorio, pregunta en lugar de suponer.
