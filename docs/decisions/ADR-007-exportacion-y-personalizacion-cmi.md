# ADR-007: Exportación a PDF y Excel, persistencia de tendencias y personalización del CMI

- **Estado:** Aceptada (PR #32)
- **Fecha:** 2026-12-09
- **Spec relacionada:** 010-cmi-completo
- **Autor/a:** rafapalacios5

## Contexto y problema

La spec 010 completa los cuadros de mando de proyecto y portafolio (`prompt.md` §4) y requiere resolver tres decisiones técnicas con impacto en dependencias y esquema de datos:

1. **Exportación a PDF y Excel (`.xlsx`):** la aplicación corre en Docker con `php:8.4-cli` (`src/docker/app/Dockerfile`), Laravel 13.x y `mongodb/laravel-mongodb` ^5.7. La imagen actual ya instala las extensiones `zip`, `bcmath`, `intl`, `pcntl`, `mongodb` y `pcov`, y **no** incluye `ext-gd` ni un navegador Chromium. La constitución (Principio VII) exige justificar en `plan.md` y en un ADR cualquier paquete adicional fuera del stack base.
2. **Almacenamiento de configuración de KPIs, capturas de soporte y tendencias históricas:** el CMI completo necesita persistir metas y umbrales editables por el Superadmin, evaluaciones de satisfacción del sponsor (1 a 5), sesiones de capacitación del equipo y cortes históricos consolidados de los 13 KPIs.
3. **Personalización de tableros por usuario y diseños por rol:** cada usuario guarda visibilidad, orden, tamaño y hasta 10 vistas personalizadas con filtros, mientras el Superadmin fija diseños predeterminados por rol e indicadores obligatorios (`context/design/design-guidelines.md` §6).

## Opciones evaluadas

### 1. Generación de PDF

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. `barryvdh/laravel-dompdf` (`^3.1`) con vistas Blade en HTML/CSS puro | Renderiza plantillas Blade nativas de Laravel, 100 % PHP sin Chromium ni procesos externos, funciona sin `ext-gd` evitando imágenes rasterizadas (usando tablas, badges y barras HTML/CSS o SVG en línea), huella mínima en Docker y CI, compatible con Laravel 13 y PHP 8.4 | Soporte CSS limitado a CSS 2.1 y Flexbox básico (suficiente para informes ejecutivos estructurados) |
| B. `spatie/browsershot` (Puppeteer + Chromium) | Fidelidad CSS moderna total | Requiere instalar Chromium y librerías del sistema en `Dockerfile`, multiplica el tamaño de la imagen y vuelve lentos y frágiles los tests en CI |
| C. `tecnickcom/tcpdf` | PHP puro | API imperativa verbosa, difícil de mantener frente a plantillas Blade del proyecto |

### 2. Generación de Excel (`.xlsx`)

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. `openspout/openspout` (`^4.28`) | Librería PHP pura y ligera de escritura por flujo (bajo uso de memoria), requiere únicamente `ext-zip` y `ext-xml` (ya presentes en el contenedor), soporte nativo para múltiples hojas `.xlsx`, estilos de cabecera y tipos numéricos, sin acoplamiento a versiones de `illuminate/*` (compatible de inmediato con Laravel 13 y PHP 8.4) | No soporta gráficos nativos incrustados dentro del archivo Excel (no exigidos por la spec) |
| B. `maatwebsite/excel` | Integración conocida en Laravel | Depende de `phpoffice/phpspreadsheet` y restringe versiones de `illuminate/support`, retrasando la compatibilidad con Laravel 13; mayor consumo de memoria |
| C. Exportación CSV | Sin dependencias | No cumple el requisito de exportar a Excel (`.xlsx`) con múltiples hojas estructuradas y formato numérico |

### 3. Persistencia de personalización y configuración del CMI en MongoDB

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. Preferencias personales embebidas en `users.dashboard_preferences` + colecciones globales `kpi_settings` y `dashboard_defaults` + colecciones por proyecto `sponsor_satisfactions`, `training_records` y `kpi_snapshots` | Sigue directamente `context/design/design-guidelines.md` §6; cargar el tablero de un usuario lee sus preferencias junto al documento `User` ya autenticado (cero consultas extra); los diseños por rol y metas globales viven en colecciones pequeñas y auditables; los registros por proyecto implementan `ProjectScoped` y no inflan el documento `projects` | Requiere cast/estructura controlada en `User` y validación estricta de tamaño (máximo 10 vistas guardadas por alcance) |
| B. Colección separada `user_dashboard_preferences` | Mantiene `users` sin cambios | Añade una consulta adicional en cada carga de CMI y contradice la recomendación explícita de `design-guidelines.md` §6 |

## Decisión

1. **PDF:** adoptar **`barryvdh/laravel-dompdf`** (`^3.1`) en `src/composer.json` con plantillas Blade dedicadas bajo `resources/views/exports/cmi/` diseñadas en HTML/CSS puro (sin imágenes rasterizadas para no requerir `ext-gd` ni modificar `Dockerfile`).
2. **Excel (`.xlsx`):** adoptar **`openspout/openspout`** (`^4.28`) en `src/composer.json` encapsulado en un servicio dedicado (`ScorecardExportService`) que construye libros `.xlsx` multi-hoja desde exactamente los mismos DTOs que renderizan las vistas web.
3. **Modelo de datos en MongoDB:**
   - Embeber `dashboard_preferences` dentro de `users` (preferencias de diseño activo y hasta 10 vistas guardadas con filtros por alcance `project` y `portfolio`), conforme a `context/design/design-guidelines.md` §6.
   - Crear las colecciones globales `kpi_settings` (metas y umbrales de los 13 KPIs y parámetros operativos) y `dashboard_defaults` (diseño predeterminado e indicadores obligatorios por alcance y rol).
   - Crear las colecciones acotadas por proyecto (`ProjectScoped`) `sponsor_satisfactions`, `training_records` y `kpi_snapshots` para captura de satisfacción del sponsor (1 a 5), capacitación del equipo y cortes históricos consolidados del CMI.
4. **Gráficos de tendencia:** ampliar `src/resources/js/cmi-charts.js` registrando `LineController`, `LineElement` y `PointElement` de la instancia de `chart.js` ya instalada en la spec 005 (ADR-005), sin añadir nuevas dependencias de npm.

## Justificación

- **Constitución Principio VII (Simplicidad y stack aprobado):** agrega exactamente dos paquetes PHP puros estrictamente necesarios para PDF y `.xlsx`, sin alterar la imagen Docker ni introducir servicios externos ni librerías JavaScript adicionales.
- **Coherencia con ADR-002 D2 y protección de specs integradas:** al crear `sponsor_satisfactions` y `training_records` como colecciones propias de la spec 010, se resuelve el faltante verificado de satisfacción del sponsor en la spec 007 y se cumple la captura de capacitación asignada a la spec 010 sin tocar el código ni el esquema de las specs 006, 007 u 008.
- **Fidelidad de exportación (SC-003):** al alimentar las vistas Blade, el generador PDF y el generador `.xlsx` desde un único servicio de cálculo (`BalancedScorecardService` y `PortfolioBscService`), se elimina cualquier riesgo de divergencia entre pantalla y archivo exportado.

## Consecuencias y riesgos

- **Se gana:** compatibilidad inmediata con Laravel 13 y PHP 8.4 dentro del contenedor Docker existente, exportaciones reproducibles y probables automáticamente en Pest (verificando cabeceras HTTP, contenido PDF y celdas `.xlsx` leídas de vuelta con `openspout`), y cero consultas extra para preferencias de usuario.
- **Se pierde:** los PDF no renderizan el `<canvas>` de `chart.js` sino representaciones tabulares y barras porcentuales en HTML/CSS puro; se mitiga incluyendo las tablas exactas de serie histórica junto a cada KPI.
- **Riesgo a vigilar:** crecimiento del campo `users.dashboard_preferences` si no se limita el número de vistas guardadas. Se mitiga imponiendo un límite de 10 vistas por alcance (`project` y `portfolio`) en `FormRequest` y servicio.
- **Reversión:** tanto `barryvdh/laravel-dompdf` como `openspout/openspout` quedan encapsulados detrás de `ScorecardExportService`, por lo que reemplazar cualquiera de los motores de salida no afecta controladores, servicios de cálculo ni pruebas de dominio.
