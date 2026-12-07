# Guía de diseño base: carpetas, morado y dashboard personalizable

Dirección visual inicial de la aplicación. Es **ilustración base**, no un requisito aprobado: las specs con vistas (003 a 010 y 012) la aplican y la ajustan en su `plan.md`, y la spec 012 la valida con Nielsen y WCAG 2.2 AA.

## 1. Principios visuales

1. **Metáfora de carpetas:** un proyecto es una carpeta; sus fases son las pestañas; sus entregables son los archivos.
2. **Base clara y neutra, un solo acento morado.** El morado diferencia la app de las interfaces de salud y finanzas, que suelen ser azules, y no compite con los colores del semáforo.
3. **Color con significado:** el pastel identifica la **fase**; el rojo, ámbar y verde se reservan para la **salud**. Ningún estado se comunica solo con color.
4. **Primero lo que pide atención:** franja de KPIs y alertas arriba, el detalle debajo.
5. **El usuario arma su tablero:** el CMI se personaliza con widgets (sección 6).

## 2. Referencias

Todas son conceptos de terceros, usados **solo** como inspiración de composición. No se copian sus nombres, logotipos, ilustraciones, fotografías ni textos.

| Archivo | Qué tomamos | Dónde se aplica |
|---|---|---|
| `ref-01-carpetas-drive.png` | Tarjeta carpeta con pestaña; "Acceso rápido" arriba y tabla completa abajo; resumen con barras en la barra lateral. | Portafolio (003), detalle de proyecto |
| `ref-02-carpetas-pastel.png` | Carpetas en pastel con contador ("17 ítems") y avatares; chips de filtro (Estado, Fecha, Etiquetas); sección de favoritos en la barra lateral; insignia de notificaciones. | Portafolio con carpetas coloreadas **por fase**, filtros, proyectos favoritos |
| `ref-03-arbol-y-archivos.png` | Árbol de carpetas en la barra lateral con contadores; migas de pan; tabla de archivos con "añadido por". | Navegación Proyecto > Fase > Entregables, migas de pan, tabla de entregables |
| `ref-04-cronograma.png` | Línea de tiempo por filas con estados en leyenda, línea de "hoy", popover de detalle, banner de resumen ("todo cubierto"), números en fuente monoespaciada, usuario y rol al pie de la barra lateral. | Cronograma Gantt (006), hitos, popover de actividad, pie con rol |
| `ref-05-kanban-kpis.png` | Franja superior de KPIs con insignia de estado ("en meta", "incumple"); chips de filtro con contadores; columnas Kanban con meta por columna; tarjetas de alerta en ámbar dentro de la columna. | Kanban de ejecución (007), franja de KPIs del CMI (005, 010), incidentes |
| `ref-06-dashboard-personal.png` | Saludo con el nombre; lista "en progreso" con anillos de avance; panel lateral con resumen y donut; botones de acción por fila. | Inicio del gerente: "Mis proyectos" con avance por fase |
| `ref-07-tarjetas-color.png` | Tarjetas de acción rápida grandes; historial en tabla con acciones por fila. | Solo la idea de **acciones rápidas** (Nuevo riesgo, Registrar horas, Solicitar cambio). No tomamos los colores saturados ni el tinte de filas: rompe la jerarquía y el contraste. |

**Fallas de las referencias que no repetimos:** textos grises claros sobre blanco (en ref-01 las fechas tienen 2.44:1, AA exige 4.5:1); texto translúcido sobre fondos de color (3.94:1 en ref-01); iconos de acción sin etiqueta (ref-07); estados que solo se distinguen por color; arrastrar como única forma de mover tarjetas (WCAG 2.2, criterio 2.5.7).

## 3. La metáfora aplicada al gestor PMBOK

| Elemento | En nuestra app | Spec |
|---|---|---|
| Carpeta | **Proyecto**: nombre, gerente (avatar), fase actual, semáforo de salud, "3 de 4 entregables". El color pastel de la carpeta es el de su fase actual. | 003, 005 |
| Acceso rápido | **Proyectos destacados**: favoritos, en rojo o ámbar, recientes. | 003, 005 |
| Tabla de archivos | **Portafolio** en tabla: proyecto, gerente, fase, salud, presupuesto ejecutado, última modificación, acciones. Con chips de filtro (Fase, Gerente, Salud) que muestran contadores. | 003 |
| Pestañas de la carpeta | **Fases del ciclo de vida** como pestañas dentro del proyecto. Las futuras aparecen bloqueadas (candado + "Bloqueada hasta aprobar Inicio"). | 003 a 009 |
| Archivos de la carpeta | **Entregables** de la fase: nombre, dominio PMBOK, responsable, estado, última modificación. Arriba, un banner "Te faltan 2 de 4 entregables para avanzar". | 003 a 009 |
| Árbol lateral | **Navegación**: Portafolio > Proyecto > Fase, con contadores de pendientes. | 003 |
| Carpeta archivada | **Proyecto cerrado**: carpeta gris con candado, solo lectura. | 009 |
| Kanban | **Tareas de ejecución** por estado, con alertas inline de atraso. | 007 |
| Línea de tiempo | **Cronograma** con hitos y línea de hoy. | 006, 008 |

Barra lateral (blanca, con el ítem activo en morado suave): Inicio, Portafolio, Mis proyectos, Cuadro de mando, Lecciones aprendidas, Auditoría (Superadmin), Usuarios (Superadmin), Configuración (Superadmin). Debajo, favoritos y el resumen con barras (presupuesto ejecutado, proyectos en rojo). Al pie, el usuario con su rol visible. Barra superior: migas de pan, búsqueda (`Ctrl K`), alertas con contador, ayuda y botón principal "Nuevo".

## 4. Tokens

Contrastes calculados con la fórmula de WCAG 2.2 (AA: 4.5:1 para texto normal, 3:1 para texto grande y componentes).

### Base

| Token | Valor | Uso | Contraste |
|---|---|---|---|
| `--color-primario` | `#6D28D9` | Botón principal, ítem activo, enlaces, foco | blanco sobre primario 7.10:1 |
| `--color-primario-hover` | `#5B21B6` | Hover y pulsado | blanco 8.98:1 |
| `--color-primario-suave` | `#F3EEFF` | Fondo del ítem activo, chips seleccionados | primario sobre suave 6.25:1 |
| `--color-fondo` | `#F6F5FA` | Fondo de la aplicación | primario 6.55:1; texto 15.43:1 |
| `--color-superficie` | `#FFFFFF` | Tarjetas, tablas, barra lateral | |
| `--color-borde` | `#DDD3F7` | Separadores decorativos (no delimitan solos un control) | |
| `--color-texto` | `#1F1B2E` | Texto principal | |
| `--color-texto-secundario` | `#5E5873` | Metadatos, fechas, encabezados de tabla | 6.73:1 sobre blanco, 6.21:1 sobre fondo |

### Fases (carpetas pastel)

| Fase | Fondo | Acento (texto, icono, pestaña activa) | Texto principal sobre fondo | Acento sobre fondo |
|---|---|---|---|---|
| Inicio | `#EDE7FE` | `#5B21B6` | 13.92:1 | 7.47:1 |
| Planificación | `#E3EEFD` | `#1D4ED8` | 14.28:1 | 5.72:1 |
| Ejecución | `#FDECE0` | `#9A3412` | 14.55:1 | 6.35:1 |
| Seguimiento y control | `#E2F5EC` | `#047857` | 14.75:1 | 4.83:1 |
| Cierre | `#EEEEF2` | `#4B5563` | 14.47:1 | 6.53:1 |

La fase siempre se nombra en texto en la carpeta y en la pestaña; el color solo ayuda a reconocerla.

### Estados de proyecto (insignias)

Estado administrativo del proyecto (Activo, En pausa, Cerrado, Cancelado). El Superadmin puede asignar a cada estado uno de estos pares (spec 003, FR-019a). No usan los pasteles de fase ni el semáforo, y la insignia siempre lleva el nombre del estado y un icono.

| Token | Texto | Fondo | Contraste | Uso por defecto |
|---|---|---|---|---|
| `primary` | `#6D28D9` | `#F3EEFF` | 6.25:1 | Activo |
| `primary-strong` | `#FFFFFF` | `#5B21B6` | 8.98:1 | |
| `neutral` | `#5E5873` | `#FFFFFF` con borde `#5E5873` | 6.73:1 | En pausa |
| `dark` | `#FFFFFF` | `#1F1B2E` | 16.74:1 | Cerrado |
| `outline` | `#1F1B2E` | `#F6F5FA` con borde `#1F1B2E` | 15.43:1 | Cancelado |

### Salud (semáforo)

| Estado | Texto | Fondo | Contraste | Etiqueta obligatoria |
|---|---|---|---|---|
| Verde | `#166534` | `#DCFCE7` | 6.49:1 | "En curso" + icono de check |
| Ámbar | `#92400E` | `#FEF3C7` | 6.37:1 | "En riesgo" + icono de alerta |
| Rojo | `#991B1B` | `#FEE2E2` | 6.80:1 | "Crítico" + icono de stop |

### Forma, tipografía y espaciado

- Radios: contenedor principal 24 px, tarjetas 16 px, chips y botones 999 px (píldora).
- La pestaña de la carpeta se dibuja con CSS (`clip-path` o un pseudo-elemento), no con imágenes, para que escale y respete el modo de alto contraste.
- Espaciado base de 8 px. Carpetas en cuadrícula de 4 columnas en escritorio y 2 en tableta.
- Sombras muy suaves solo en tarjetas elevadas (popover, widget arrastrándose).
- Foco visible: anillo de 3 px en `--color-primario` con 2 px de separación, en todos los elementos interactivos.
- Tipografía: una sans de interfaz (Inter o Plus Jakarta Sans) para todo; una monoespaciada (JetBrains Mono o IBM Plex Mono) **solo** para cifras de KPIs, fechas y horas, como en ref-04. Se decide en el plan de la primera spec con vistas. Mínimo 14 px; cuerpo y formularios en 16 px.

## 5. Responsive

- **Escritorio (1280 px o más):** barra lateral fija con árbol y favoritos, 4 carpetas por fila, panel lateral derecho opcional en el inicio del gerente (ref-06).
- **Tableta (768 a 1279 px):** barra lateral colapsable a iconos con etiqueta emergente, 2 carpetas por fila; el portafolio oculta columnas secundarias; el Kanban se desplaza en horizontal con indicador de scroll.
- Móvil no es obligatorio (enunciado §5), pero nada debe romperse por debajo de 768 px.

## 6. Dashboard personalizable

El CMI se arma con **widgets**. Cada KPI, gráfico o lista es un widget independiente con su propio componente Blade y su servicio de datos.

**Arquitectura desde el inicio (spec 005):** aunque el CMI básico tenga un diseño fijo, se construye ya como una cuadrícula de widgets declarados en un catálogo. Así la spec 010 añade la personalización sin rehacer nada.

| Capacidad | Detalle | Spec |
|---|---|---|
| Catálogo de widgets | Agrupado por perspectiva del Balanced Scorecard: financiera (CPI, desviación, EAC frente a BAC), cliente (aceptados, satisfacción), procesos (SPI, hitos, cambios, riesgos altos), aprendizaje (lecciones, capacitación, rotación), más listas (alertas, próximos hitos, proyectos en rojo). | 005 (base), 010 (completo) |
| Mostrar u ocultar | Desde un panel "Personalizar tablero". | 010 |
| Reordenar | Arrastrar **y** botones "Mover antes" y "Mover después" con teclado (WCAG 2.2, criterio 2.5.7). Anunciar el cambio con `aria-live`. | 010 |
| Tamaño | Pequeño, mediano o grande (1, 2 o 4 columnas). | 010 |
| Guardar por usuario | El diseño de cada tablero (proyecto y portafolio) se guarda por usuario; botón "Restablecer". | 010 |
| Diseño por defecto por rol | El Superadmin define el diseño inicial de gerentes y de la PMO, y puede **fijar** widgets que no se pueden ocultar (por ejemplo CPI y SPI). | 010 |
| Vistas guardadas | Combinaciones de filtros con nombre ("Mis proyectos en rojo"). | 010 |
| Preferencias de interfaz | Densidad cómoda o compacta. Modo oscuro solo si sobra tiempo. | 012 |

**Fuera de alcance:** constructor libre de gráficos o fórmulas propias. Aumenta mucho el trabajo y el riesgo de KPIs mal calculados.

**Modelo de datos sugerido (lo decide el plan de 010):** las preferencias se embeben en el documento del usuario, por ejemplo `preferencias.tableros.portafolio = [{widget, orden, tamaño, visible}]`. Es un buen caso para justificar MongoDB en el video: es una estructura flexible por usuario que se lee entera y nunca se consulta por partes.

## 7. Cómo la usan los agentes

En `plan` e `implement` de cualquier spec con vistas, el agente lee este archivo junto con las skills `frontend-design` y `modern-web-guidance`, implementa los tokens como variables de Tailwind (`@theme`) y no introduce colores fuera de estas tablas sin actualizarlas. Toda combinación nueva de color se verifica con la fórmula de contraste de WCAG antes de usarla.
