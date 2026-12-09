# Contrato de rutas, Form Requests y políticas: CMI completo (Spec 010)

Todas las rutas requieren middleware `['auth', 'active']`. Los recursos hijos (`sponsorSatisfaction`, `trainingRecord`) utilizan *route model binding* acotado a `project_id` (respondiendo **404** si el registro pertenece a otro proyecto).

## 1. Rutas HTTP existentes ampliadas y nuevas

### A. Consultas de CMI (existentes de Spec 005 ampliadas)

| Método | Ruta | Nombre | Controlador | Form Request | Autorización (`ScorecardPolicy`) |
|---|---|---|---|---|---|
| `GET` | `/cmi` | `scorecards.index` | `ScorecardController@index` | Ninguno | `cmi.view-index` |
| `GET` | `/cmi/portafolio` | `scorecards.portfolio` | `PortfolioScorecardController@show` | `PortfolioScorecardFilterRequest` (ampliado con `gerente`, `corte`, `orden`, `vista`) | `cmi.view-portfolio` (solo Superadmin) |
| `GET` | `/proyectos/{project}/cmi` | `projects.scorecard` | `ProjectScorecardController@show` | `ProjectScorecardFilterRequest` (`corte`, `desde`, `hasta`, `perspectiva`, `vista`) | `cmi.view-project` |

### B. Exportación PDF y Excel (nuevas)

| Método | Ruta | Nombre | Controlador | Form Request | Autorización |
|---|---|---|---|---|---|
| `GET` | `/proyectos/{project}/cmi/exportar/pdf` | `projects.scorecard.export.pdf` | `ProjectScorecardExportController@pdf` | `ProjectScorecardFilterRequest` | `cmi.export-project` (`ProjectPolicy::view`) |
| `GET` | `/proyectos/{project}/cmi/exportar/excel` | `projects.scorecard.export.excel` | `ProjectScorecardExportController@excel` | `ProjectScorecardFilterRequest` | `cmi.export-project` (`ProjectPolicy::view`) |
| `GET` | `/cmi/portafolio/exportar/pdf` | `scorecards.portfolio.export.pdf` | `PortfolioScorecardExportController@pdf` | `PortfolioScorecardFilterRequest` | `cmi.export-portfolio` (solo Superadmin) |
| `GET` | `/cmi/portafolio/exportar/excel` | `scorecards.portfolio.export.excel` | `PortfolioScorecardExportController@excel` | `PortfolioScorecardFilterRequest` | `cmi.export-portfolio` (solo Superadmin) |

### C. Captura de mediciones de soporte y cortes históricos del proyecto (nuevas)

| Método | Ruta | Nombre | Controlador | Form Request | Autorización |
|---|---|---|---|---|---|
| `POST` | `/proyectos/{project}/cmi/satisfaccion` | `projects.scorecard.satisfaction.store` | `SponsorSatisfactionController@store` | `StoreSponsorSatisfactionRequest` | `cmi.record-measurements` (gerente asignado + proyecto activo) |
| `DELETE` | `/proyectos/{project}/cmi/satisfaccion/{sponsorSatisfaction}` | `projects.scorecard.satisfaction.destroy` | `SponsorSatisfactionController@destroy` | Ninguno | `cmi.record-measurements` (gerente asignado + proyecto activo) |
| `POST` | `/proyectos/{project}/cmi/capacitacion` | `projects.scorecard.training.store` | `TeamTrainingController@store` | `StoreTeamTrainingRequest` | `cmi.record-measurements` (gerente asignado + proyecto activo) |
| `DELETE` | `/proyectos/{project}/cmi/capacitacion/{trainingRecord}` | `projects.scorecard.training.destroy` | `TeamTrainingController@destroy` | Ninguno | `cmi.record-measurements` (gerente asignado + proyecto activo) |
| `POST` | `/proyectos/{project}/cmi/cortes` | `projects.scorecard.snapshots.store` | `KpiSnapshotController@store` | `StoreKpiSnapshotRequest` | `cmi.record-measurements` (gerente asignado + proyecto activo) |

### D. Personalización por usuario y vistas guardadas (nuevas)

| Método | Ruta | Nombre | Controlador | Form Request | Autorización |
|---|---|---|---|---|---|
| `PUT` | `/cmi/preferencias/{scope}` | `scorecards.preferences.update` | `DashboardPreferenceController@update` | `UpdateDashboardPreferenceRequest` | `cmi.personalize` (`project` para todos activos; `portfolio` solo Superadmin) |
| `POST` | `/cmi/preferencias/{scope}/restablecer` | `scorecards.preferences.reset` | `DashboardPreferenceController@reset` | Ninguno | `cmi.personalize` |
| `POST` | `/cmi/preferencias/{scope}/vistas` | `scorecards.views.store` | `DashboardPreferenceController@storeView` | `StoreSavedDashboardViewRequest` | `cmi.personalize` |
| `DELETE` | `/cmi/preferencias/{scope}/vistas/{viewId}` | `scorecards.views.destroy` | `DashboardPreferenceController@destroyView` | Ninguno | `cmi.personalize` |

### E. Configuración global por el Superadmin (nuevas, bajo `/configuracion/...`)

| Método | Ruta | Nombre | Controlador | Form Request | Autorización |
|---|---|---|---|---|---|
| `GET` | `/configuracion/cmi/indicadores` | `cmi-settings.index` | `KpiSettingsController@index` | Ninguno | `cmi.configure-kpis` (solo Superadmin) |
| `PUT` | `/configuracion/cmi/indicadores` | `cmi-settings.update` | `KpiSettingsController@update` | `UpdateKpiSettingsRequest` | `cmi.configure-kpis` (solo Superadmin) |
| `POST` | `/configuracion/cmi/indicadores/restablecer` | `cmi-settings.reset` | `KpiSettingsController@reset` | `ResetKpiSettingsRequest` | `cmi.configure-kpis` (solo Superadmin) |
| `GET` | `/configuracion/cmi/disenos` | `cmi-defaults.index` | `DashboardDefaultController@index` | Ninguno | `cmi.configure-defaults` (solo Superadmin) |
| `PUT` | `/configuracion/cmi/disenos/{scope}/{role}` | `cmi-defaults.update` | `DashboardDefaultController@update` | `UpdateDashboardDefaultRequest` | `cmi.configure-defaults` (solo Superadmin) |

## 2. Reglas de validación clave en Form Requests

- **`ProjectScorecardFilterRequest`:** `corte` (`nullable|date|before_or_equal:today`), `desde` (`nullable|date|before_or_equal:today`), `hasta` (`nullable|date|after_or_equal:desde|before_or_equal:today`), `perspectiva` (`nullable|in:financial,client_stakeholders,internal_processes,learning_growth`), `vista` (`nullable|string|max:64`).
- **`PortfolioScorecardFilterRequest`:** conserva `salud` y `fase`, añade `gerente` (`nullable|string|max:64`), `corte` (`nullable|date|before_or_equal:today`), `orden` (`nullable|in:best_first,critical_first`), `vista` (`nullable|string|max:64`).
- **`StoreSponsorSatisfactionRequest`:** `stakeholder_id` (`required|string`), `score` (`required|integer|min:1|max:5`), `evaluated_on` (`required|date|before_or_equal:today`), `context` (`required|string|max:160`), `comment` (`nullable|string|max:1000`).
- **`StoreTeamTrainingRequest`:** `team_member_id` (`required|string`), `topic` (`required|string|max:180`), `hours` (`required|numeric|gt:0|max:200`), `trained_on` (`required|date|before_or_equal:today`), `notes` (`nullable|string|max:600`).
- **`StoreKpiSnapshotRequest`:** `cut_off_date` (`required|date|before_or_equal:today`), `note` (`nullable|string|max:300`).
- **`UpdateKpiSettingsRequest`:** valida los 13 códigos obligatorios; para cada KPI verifica `target`, `green_threshold`, `amber_threshold` numéricos finitos y valida en `after()` que `green_threshold > amber_threshold` si `higher_is_better` y `green_threshold < amber_threshold` si `lower_is_better`.
- **`UpdateDashboardPreferenceRequest`:** `widgets` (`required|array|min:1`), cada ítem con `id` (válido en el catálogo para `scope`), `visible` (`required|boolean`), `span` (`required|integer|in:1,2,4`), `order` (`required|integer|min:1`), y en `after()` rechaza si algún ID en `mandatory_widget_ids` tiene `visible === false`.
- **`StoreSavedDashboardViewRequest`:** `name` (`required|string|max:60`), `filters` (`nullable|array`), `widgets` (`required|array|min:1`), validando límite máximo de 10 vistas por alcance y unicidad de nombre por alcance.
- **`UpdateDashboardDefaultRequest`:** `widgets` (`required|array`), `mandatory_widget_ids` (`nullable|array`), cada elemento en `mandatory_widget_ids` válido en catálogo y con `visible === true` en `widgets`.

## 3. Matriz de autorización resumida

| Capacidad | Superadmin activo | Gerente del proyecto (activo) | Gerente ajeno | Proyecto cerrado / cancelado |
|---|---|---|---|---|
| Ver y exportar CMI del portafolio | Permitido (200) | Denegado (403) | Denegado (403) | Incluido en lectura/exportación |
| Ver y exportar CMI de proyecto | Permitido (200) | Permitido (200) | Denegado (403) | Permitido (200, solo lectura) |
| Registrar/eliminar satisfacción, capacitación o corte manual | Solo lectura (403) | Permitido (302) | Denegado (403) | Denegado (403 / error de negocio) |
| Personalizar tablero de proyecto y vistas | Permitido | Permitido | Permitido (propias) | N/A |
| Personalizar tablero de portafolio y vistas | Permitido | Denegado (403) | Denegado (403) | N/A |
| Configurar metas/umbrales y diseños por rol | Permitido | Denegado (403) | Denegado (403) | N/A |
