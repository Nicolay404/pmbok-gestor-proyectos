# ADR-005: Librería de gráficos, umbrales por defecto y catálogo de widgets para el CMI

- **Estado:** Aceptada
- **Fecha:** 2026-12-07
- **Spec relacionada:** 005-cmi-basico (insumo directo para la spec 010-cmi-completo)
- **Autor/a:** rafapalacios5

## Contexto y problema

La spec 001 delegó explícitamente a la spec 005 la elección de la librería de gráficos en JavaScript exigida por el enunciado (§6) y la constitución. Además, la guía de diseño (`context/design/design-guidelines.md` §6) exige construir el CMI desde la spec 005 como una cuadrícula de widgets declarados en un catálogo para que la spec 010 agregue personalización sin reescribir los indicadores. Finalmente, en la iteración 1 aún no existen cálculos de valor ganado (specs 006 a 008), por lo que la spec 005 necesita reglas transparentes y reproducibles para el semáforo de salud básico.

## Opciones evaluadas para gráficos

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. `chart.js` (v4, modular con tree-shaking en Vite) | Ligera, sin dependencias externas, soporte nativo de barras y donas, ampliamente conocida en Laravel + Blade + Vite, respeta `prefers-reduced-motion` | Renderiza en `<canvas>`, por lo que requiere tabla o resumen HTML accesible acompañando cada gráfico |
| B. Apache ECharts | Muy potente para dashboards complejos | Tamaño de paquete elevado para los gráficos básicos del CMI |
| C. Solo barras CSS sin librería JS | Cero dependencias npm | Incumple la restricción del enunciado §6 y la constitución ("una librería de gráficos en JavaScript para los CMI") |

## Decisión

1. **Librería de gráficos:** adoptar `chart.js` (v4) como dependencia de compilación en `src/package.json`, servida desde el bundle local de Vite (sin CDN de terceros) registrando únicamente los controladores y elementos usados (`BarController`, `DoughnutController`, `CategoryScale`, `LinearScale`, `BarElement`, `ArcElement`, `Tooltip`, `Legend`). Todo `<canvas>` incluye `role="img"`, `aria-label` descriptivo y una tabla o lista HTML accesible con los mismos datos exactos.
2. **Umbrales predeterminados del semáforo básico:** centralizar en `src/config/cmi.php` los umbrales por defecto (`phase_days_warning = 15`, `phase_days_critical = 30`, `schedule_warning_days = 7`) consumidos por `App\Services\ProjectHealthEvaluator`. Toda condición Ámbar o Rojo expone el motivo textual concreto.
3. **Catálogo de widgets:** declarar los bloques independientes de los tableros de proyecto y portafolio en `App\Services\CmiWidgetCatalog` con identificador estable, título, alcance (`project` o `portfolio`), tamaño en columnas (`1`, `2` o `4`) y componente Blade dedicado. En la spec 005 el orden y visibilidad son fijos; la spec 010 reutiliza el mismo catálogo para añadir personalización por usuario.

## Consecuencias

- La spec 010 podrá incorporar tendencias en el tiempo (`LineController`) usando la misma instancia de `chart.js` sin añadir otra librería.
- La spec 010 podrá leer umbrales configurados por el Superadmin en MongoDB manteniendo `config/cmi.php` como respaldo por defecto.
- La spec 005 no introduce nuevas colecciones ni migraciones en MongoDB; todos los indicadores se calculan directamente desde los registros vigentes.
