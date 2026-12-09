# Guía breve de uso por rol

Esta guía resume las tareas principales de cada rol en el **Gestor de Proyectos PMBOK 7.ª edición**. La aplicación tiene dos roles con aislamiento estricto por proyecto: **Superadmin (PMO)** y **Administrador (Gerente de proyecto)**.

## Acceso rápido al entorno de demostración

Desde `src/`, levanta los contenedores y carga los datos de demostración con un solo comando (es idempotente: repetirlo no duplica registros):

```bash
docker compose up -d
docker compose exec app php artisan migrate --seed
```

Luego abre http://localhost:8000 e inicia sesión con cualquiera de las cuentas de demostración (la contraseña única de demostración está definida en `UserSeeder::DEMO_PASSWORD` dentro de `src/database/seeders/UserSeeder.php`):

| Rol | Correo | Nombre | Alcance |
|---|---|---|---|
| **Superadmin (PMO)** | `pmo@pmbok.local` | Ana Morales (PMO) | Portafolio completo, CMI global, usuarios, configuración y auditoría |
| **Administrador (Gerente)** | `gerente1@pmbok.local` | Carlos Mendoza | Sus proyectos asignados (Inicio y Seguimiento y control) |
| **Administrador (Gerente)** | `gerente2@pmbok.local` | Lucía Herrera | Sus proyectos asignados (Planificación en pausa y Cierre archivado) |
| **Administrador (Gerente)** | `gerente3@pmbok.local` | Diego Paredes | Sus proyectos asignados (Ejecución en estado crítico y Cierre activo) |

### Proyectos incluidos en la demostración

La carga inicial crea **6 proyectos** repartidos entre los 3 gerentes, cubriendo las **5 fases** del ciclo de vida y los **3 estados de salud** (verde, amarillo y rojo):

| Proyecto | Gerente | Fase actual | Estado | Semáforo |
|---|---|---|---|---|
| Portal de matrículas en línea | Carlos Mendoza | Inicio | Activo | Verde (En curso) |
| App móvil de biblioteca | Lucía Herrera | Planificación | En pausa | Amarillo (En riesgo) |
| Sistema de tutorías académicas | Diego Paredes | Ejecución | Activo | Rojo (Crítico: plazo vencido) |
| Migración del ERP financiero | Carlos Mendoza | Seguimiento y control | Activo | Verde (En curso) |
| Repositorio de tesis digitales | Lucía Herrera | Cierre | Cerrado (solo lectura) | Verde (En curso) |
| Plataforma de becas universitarias | Diego Paredes | Cierre | Activo (listo para cerrar) | Verde (En curso) |

---

## 1. Guía del Superadmin (PMO)

El Superadmin supervisa todo el portafolio, administra usuarios y reglas globales, pero no edita los entregables operativos diarios de un gerente (principio de separación de funciones).

### Tareas principales

1. **Supervisar el portafolio (`Portafolio`)**
   - Filtra proyectos por fase, estado administrativo o gerente.
   - Crea nuevos proyectos con **Nuevo proyecto**, asigna un gerente responsable y define las fechas planificadas.
   - Cambia el estado administrativo (Activo, En pausa, Cancelado) o reasigna el gerente si corresponde.

2. **Analizar el Cuadro de Mando del Portafolio (`Cuadro de mando`)**
   - Revisa la franja de KPIs globales (proyectos en curso, en riesgo y críticos), las alertas priorizadas, la distribución por fase y por gerente, el **ranking de salud**, el comparativo de **presupuesto planificado frente a ejecutado** y el consolidado de las **4 perspectivas del Balanced Scorecard**.
   - Filtra por salud, fase, gerente, fecha de corte u orden del ranking ("Mejor salud primero" o "Más críticos primero").
   - Abre el CMI individual de cualquier proyecto desde las alertas, el ranking o el listado gerencial.
   - Exporta el tablero tal como aparece en pantalla con **Exportar PDF** o **Exportar Excel**.

3. **Personalizar el tablero y guardar vistas**
   - Abre **Personalizar tablero** para mostrar u ocultar bloques opcionales, cambiar el ancho (1, 2 o 4 columnas) y reordenar arrastrando o usando los botones **Mover antes** / **Mover después** con teclado.
   - Guarda combinaciones de filtros y diseño en la barra **Vistas guardadas** (por ejemplo, "Proyectos críticos") y vuelve a ellas con un clic.

4. **Configurar estándares globales (`Configuración`)**
   - **Plantilla de entregables:** define qué entregables obligatorios y opcionales heredan los proyectos nuevos en cada fase.
   - **Estados de proyecto y Categorías de riesgo:** ajusta los catálogos maestros.
   - **Metas y umbrales CMI:** configura meta, umbral verde y umbral ámbar de cada indicador del Balanced Scorecard y los umbrales operativos base; los semáforos se recalculan de inmediato.
   - **Diseños por rol CMI:** establece el diseño inicial por rol y fija los indicadores **obligatorios** que ningún usuario puede ocultar.

5. **Gestionar usuarios, lecciones y auditoría**
   - **Usuarios:** crea cuentas, cambia roles o desactiva usuarios (el sistema impide dejar el entorno sin un Superadmin activo).
   - **Lecciones aprendidas:** consulta la biblioteca consolidada de proyectos cerrados.
   - **Auditoría:** revisa la bitácora inmutable de inicios de sesión, cambios de estado, aprobaciones y exportaciones.

---

## 2. Guía del Administrador (Gerente de proyecto)

El Administrador gestiona exclusivamente los proyectos que tiene asignados. Cualquier intento de acceder a proyectos de otro gerente o a pantallas de administración devuelve `403 Acceso denegado`.

### Tareas principales

1. **Consultar tus proyectos (`Mis proyectos`)**
   - Abre cualquiera de tus proyectos asignados para entrar a su carpeta de fases.
   - Los proyectos **Cerrados** permanecen visibles en modo de solo lectura (consultables y exportables, pero bloqueados para edición).

2. **Avanzar un proyecto por las 5 fases estrictas**
   Cada fase exige completar sus entregables obligatorios y registrar una aprobación formal vinculada a un interesado activo antes de desbloquear la siguiente:
   - **Inicio:** registra los interesados (matriz poder/interés) y el Acta de constitución con la decisión del sponsor.
   - **Planificación:** define el enfoque de desarrollo, alcance (EDT y backlog), cronograma, presupuesto, equipo con matriz RACI, riesgos, comunicaciones y criterios de calidad; al aprobar el paso se congelan las **líneas base v1**.
   - **Ejecución:** gestiona tareas en el tablero Kanban, registra horas y costos reales, atiende incidentes (o declara "Sin incidentes por ahora") y registra la aceptación de entregas con el cliente.
   - **Seguimiento y control:** calcula y guarda cortes de **Valor Ganado (EVM)**, tramita solicitudes de cambio (al aprobar un cambio se genera una nueva versión de línea base conservando el historial anterior), actualiza riesgos y documenta lecciones aprendidas.
   - **Cierre:** verifica las condiciones de cierre, emite el informe final versionado, consolida las lecciones aprendidas y registra la aprobación final que archiva el proyecto.

3. **Seguir el desempeño en el CMI del proyecto (`Cuadro de mando`)**
   - En **Mis cuadros de mando** verás el resumen de salud, fase actual, días en fase y avance de entregables de cada proyecto propio.
   - Dentro del CMI del proyecto consulta las **4 perspectivas** (Financiera, Cliente e interesados, Procesos internos, Aprendizaje y crecimiento) con valor, meta, umbrales, fórmula y fuente real.
   - Filtra por **Fecha de corte**, rango de tendencias (**Desde** / **Hasta**) o **Perspectiva**.
   - Registra **evaluaciones de satisfacción del sponsor** (1 a 5), **horas de capacitación del equipo** y **cortes históricos del CMI** para alimentar las tendencias.
   - Personaliza tu tablero (los bloques marcados como **Obligatorio** por la PMO no pueden ocultarse), guarda tus vistas y descarga reportes con **Exportar PDF** o **Exportar Excel**.

---

## 3. Resumen comparativo de permisos y accesibilidad

| Capacidad | Superadmin (PMO) | Administrador (Gerente) |
|---|---|---|
| Ver todos los proyectos y crear proyectos | Sí | No (solo proyectos asignados) |
| Trabajar entregables de fases y capturas del CMI | Solo lectura | Sí (en proyectos activos propios) |
| Ver CMI del portafolio y ranking global | Sí | No |
| Ver y exportar CMI de proyecto (PDF / Excel) | Sí (todos) | Sí (propios) |
| Personalizar tablero y guardar vistas propias | Sí | Sí |
| Configurar metas, umbrales y diseños por rol | Sí | No |
| Administrar usuarios, plantillas y ver auditoría | Sí | No |

### Uso con teclado y ayudas de accesibilidad

- **Saltar navegación:** pulsa `Tab` al cargar cualquier pantalla para activar el enlace **Saltar al contenido**.
- **Reordenar bloques sin ratón:** en **Personalizar tablero**, usa `Tab` y `Enter` sobre **Mover antes** o **Mover después**; cada movimiento conserva el foco y se anuncia a lectores de pantalla.
- **Tablas anchas:** en pantallas medianas o pequeñas, enfoca la tabla con `Tab` y desplázala con las flechas izquierda y derecha.
- **Gráficos:** todos los gráficos del CMI incluyen un resumen textual bajo la figura y una tabla o lista equivalente con los datos exactos.
- **Confirmaciones seguras:** las acciones destructivas o de restablecimiento abren un diálogo de confirmación con foco inicial en **Cancelar** y cierre con `Escape`.
