# Checklist de verificación de diseño: CMI completo (Spec 010)

**Propósito**: Comprobar que los artefactos de la Fase 1 (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/` y `ADR-007`) resuelven los 15 aspectos críticos de negocio, arquitectura, accesibilidad y calidad antes de aprobar el PR 1.
**Creada**: 2026-12-09
**Referencias**: `specs/010-cmi-completo/spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/cmi-completo.md`, `contracts/rutas.md`, `docs/decisions/ADR-007-exportacion-y-personalizacion-cmi.md`

## 1. Indicadores, fórmulas y reutilización

- [x] CHK001 Fórmula matemática, unidad, dirección, fuente de datos, meta y umbrales por defecto documentados para los 13 KPIs de las 4 perspectivas (`spec.md` §Catálogo maestro, `research.md` R2)
- [x] CHK002 Relación explícita con `EarnedValueService`, `EvmSnapshot`, `ChangeRequestService`, `RiskTrackingService` y `LessonLearnedService` de la spec 008 sin duplicar fórmulas (`research.md` R1, `contracts/cmi-completo.md`)
- [x] CHK003 Reutilización documentada de `ProjectScorecardService`, `PortfolioScorecardService`, `ProjectHealthEvaluator`, `CmiWidgetCatalog`, `ScorecardPolicy` y `chart.js` de la spec 005 sin romper IDs ni rutas vigentes (`research.md` R1, `contracts/cmi-completo.md`)
- [x] CHK004 Brechas verificadas en `origin/main` frente a ADR-002 D2 (satisfacción del sponsor e incidentes del cliente) resueltas sin modificar archivos ni colecciones de las specs 006 y 007 (`spec.md` Q1-Q3, `data-model.md` §2.3-§2.4)

## 2. Umbrales, semáforos y tendencias

- [x] CHK005 Configuración y restauración de metas y umbrales por el Superadmin con validación de coherencia según dirección (`higher_is_better` vs. `lower_is_better`) y auditoría (`spec.md` FR-008/FR-009, `contracts/rutas.md` §2)
- [x] CHK006 Recálculo inmediato de semáforos en proyecto, portafolio y exportaciones al modificar umbrales, más comportamiento exacto en valores frontera y división por cero (`spec.md` Casos límite, `research.md` R2)
- [x] CHK007 Estrategia de tendencias históricas definida combinando `evm_snapshots` (Spec 008) y `kpi_snapshots` (Spec 010) con tabla HTML accesible acompañando cada gráfico (`research.md` R3, `data-model.md` §2.5)

## 3. Portafolio y exportaciones

- [x] CHK008 Fórmula determinista del ranking compuesto de salud del portafolio (0 a 100 puntos), reglas de desempate y alternancia de orden documentadas (`spec.md` Q6/FR-010, `research.md` R4)
- [x] CHK009 Presupuesto planificado frente a ejecutado del portafolio con jerarquía de origen (línea base congelada -> plan abierto -> acta preliminar) y carga en bloque sin N+1 (`spec.md` Q7/FR-011, `research.md` R4)
- [x] CHK010 Exportación a PDF (`barryvdh/laravel-dompdf`) y Excel (`openspout/openspout`) justificada en ADR-007 sin añadir extensiones al `Dockerfile` ni depender de `ext-gd` (`ADR-007`, `research.md` R5)
- [x] CHK011 Consistencia garantizada entre pantalla y archivo exportado mediante fuente única de cálculo (`BalancedScorecardService` y `PortfolioBscService`), respetando filtros activos, fecha de corte y bloques visibles (`spec.md` Q8/SC-003, `research.md` R5)

## 4. Personalización, accesibilidad y seguridad

- [x] CHK012 Personalización por usuario embebida en `users.dashboard_preferences` (visibilidad, orden, tamaño 1/2/4 columnas, hasta 10 vistas guardadas con filtros y restablecimiento) (`data-model.md` §3, `contracts/cmi-completo.md`)
- [x] CHK013 Diseños predeterminados por rol (`dashboard_defaults`) e indicadores obligatorios no ocultables reforzados en interfaz y servidor (`spec.md` FR-018, `research.md` R6)
- [x] CHK014 Accesibilidad WCAG 2.2 AA incluyendo criterio 2.5.7 (controles de teclado "Mover antes"/"Mover después" con foco predecible y anuncios `aria-live`), texto+icono en semáforos y tablas accesibles (`spec.md` FR-016, `research.md` R6)
- [x] CHK015 Matriz de permisos por rol, aislamiento por proyecto (`ProjectScoped`), modo solo lectura para proyectos cerrados/cancelados, auditoría y estrategia de pruebas TDD con >= 80 % de cobertura (`contracts/rutas.md` §3, `research.md` R7-R8)
