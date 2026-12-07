# Contrato de rutas, filtros y autorización del CMI básico

**Spec**: `specs/005-cmi-basico/spec.md`

## 1. Rutas HTTP (`middleware: ['auth', 'active']`)

| Método | Ruta | Nombre | Controlador | Autorización | Respuesta |
|---|---|---|---|---|---|
| `GET` | `/cmi` | `scorecards.index` | `ScorecardController@index` | `ScorecardPolicy::viewIndex` (Superadmin o Administrador activo) | Si Superadmin: redirige 302 a `scorecards.portfolio`. Si Administrador: 200 con vista `scorecards.manager` mostrando solo sus proyectos asignados. |
| `GET` | `/cmi/portafolio` | `scorecards.portfolio` | `PortfolioScorecardController@show` | `ScorecardPolicy::viewPortfolio` (solo Superadmin activo) + `PortfolioScorecardFilterRequest` | 200 con CMI del portafolio (widgets, gráficos y tabla filtrable por `salud` y `fase`). Administrador recibe **403** (`errors/403.blade.php`). |
| `GET` | `/proyectos/{project}/cmi` | `projects.scorecard` | `ProjectScorecardController@show` | `ScorecardPolicy::viewProject` (delega en `ProjectPolicy::view`) | 200 con CMI del proyecto para Superadmin (lectura) y gerente asignado. Gerente ajeno recibe **403** (`errors/403.blade.php`). |

## 2. Validación de filtros (`PortfolioScorecardFilterRequest`)

| Parámetro query | Reglas | Comportamiento |
|---|---|---|
| `salud` | `nullable`, `string`, `in:green,amber,red` | Filtra la tabla de proyectos del portafolio por semáforo; la franja superior de KPIs y alertas mantiene la visión completa del portafolio. |
| `fase` | `nullable`, `string`, `in:initiation,planning,execution,monitoring_control,closing` | Filtra la tabla de proyectos del portafolio por fase. |

Si se envía un parámetro fuera del conjunto permitido, `PortfolioScorecardFilterRequest` falla con error de validación claro en español (sin errores 500 ni exposición de datos).

## 3. Matriz de autorización (`ScorecardPolicy`)

| Acción | Superadmin activo | Gerente del proyecto | Gerente ajeno | Usuario inactivo | Invitado |
|---|---|---|---|---|---|
| `GET /cmi` (`viewIndex`) | 302 a `/cmi/portafolio` | 200 (solo sus proyectos) | 200 (solo sus proyectos) | 302 a `login` | 302 a `login` |
| `GET /cmi/portafolio` (`viewPortfolio`) | 200 | **403** | **403** | 302 a `login` | 302 a `login` |
| `GET /proyectos/{project}/cmi` (`viewProject`) | 200 (lectura) | 200 | **403** | 302 a `login` | 302 a `login` |
