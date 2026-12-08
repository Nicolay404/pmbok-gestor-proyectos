# Contrato de rutas y permisos: Seguimiento, control y cambios (Spec 008)

Todas las rutas requieren middleware `['auth', 'active']`. Los parámetros `{changeRequest}`, `{lesson}` y `{risk}` usan Route Model Binding acotado a `project_id` (responden HTTP 404 si el recurso pertenece a otro proyecto).

## Matriz de rutas

| Método | URI | Nombre de ruta | Acción | Autorización (`MonitoringPolicy`) |
|---|---|---|---|---|
| `GET` | `/proyectos/{project}/seguimiento` | `monitoring.show` | `MonitoringController@show` | `monitoring.view` (Superadmin o gerente asignado) |
| `GET` | `/proyectos/{project}/seguimiento/valor-ganado` | `evm.index` | `EarnedValueController@index` | `monitoring.view` |
| `POST` | `/proyectos/{project}/seguimiento/valor-ganado` | `evm.store` | `EarnedValueController@store` | `monitoring.manage-evm` (gerente asignado + proyecto Activo) |
| `GET` | `/proyectos/{project}/seguimiento/cambios` | `changes.index` | `ChangeRequestController@index` | `monitoring.view` |
| `POST` | `/proyectos/{project}/seguimiento/cambios` | `changes.store` | `ChangeRequestController@store` | `monitoring.manage-changes` (gerente asignado + proyecto Activo) |
| `POST` | `/proyectos/{project}/seguimiento/cambios/{changeRequest}/decision` | `changes.decide` | `ChangeRequestController@decide` | `monitoring.manage-changes` |
| `GET` | `/proyectos/{project}/seguimiento/cambios/{changeRequest}/adjunto` | `changes.attachment` | `ChangeRequestController@attachment` | `monitoring.view` |
| `POST` | `/proyectos/{project}/seguimiento/cambios/sin-cambios` | `changes.none` | `ChangeRequestController@declareNone` | `monitoring.manage-changes` |
| `GET` | `/proyectos/{project}/seguimiento/versiones` | `monitoring.baselines` | `BaselineHistoryController@index` | `monitoring.view` |
| `GET` | `/proyectos/{project}/seguimiento/riesgos` | `risk-tracking.index` | `RiskTrackingController@index` | `monitoring.view` |
| `POST` | `/proyectos/{project}/seguimiento/riesgos/{risk}/seguimiento` | `risk-tracking.store` | `RiskTrackingController@store` | `monitoring.manage-risks` (gerente asignado + proyecto Activo) |
| `GET` | `/proyectos/{project}/seguimiento/lecciones` | `lessons.index` | `LessonLearnedController@index` | `monitoring.view` |
| `POST` | `/proyectos/{project}/seguimiento/lecciones` | `lessons.store` | `LessonLearnedController@store` | `monitoring.manage-lessons` (gerente asignado + proyecto Activo) |
| `PUT` | `/proyectos/{project}/seguimiento/lecciones/{lesson}` | `lessons.update` | `LessonLearnedController@update` | `monitoring.manage-lessons` |
| `DELETE` | `/proyectos/{project}/seguimiento/lecciones/{lesson}` | `lessons.destroy` | `LessonLearnedController@destroy` | `monitoring.manage-lessons` |

## Reglas de autorización

- **Administrador (gerente asignado)**: lectura total en sus proyectos; escritura únicamente cuando `project.status === active` (y con líneas base congeladas para guardar cortes EVM y gestionar solicitudes de cambio).
- **Administrador (otro gerente)**: HTTP 403 en todas las rutas de proyectos no asignados.
- **Superadmin (PMO)**: lectura total en todos los proyectos (`GET`), HTTP 403 en todas las rutas de escritura (`POST`, `PUT`, `DELETE`).
- **Proyecto en pausa, cerrado o cancelado**: lectura permitida según rol; todas las escrituras responden HTTP 403.
