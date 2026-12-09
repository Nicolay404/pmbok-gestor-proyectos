# Rutas de la fase de Cierre

Todas bajo `auth`, con `{project}` acotado al proyecto (404 si no existe o no se puede ver). Lectura: gerente asignado y Superadmin, con el proyecto en Cierre o ya Cerrado (antes de llegar a Cierre responde 404). Escritura: gerente asignado con el proyecto Activo en la fase de Cierre.

| Método | Ruta | Nombre | Acceso |
|---|---|---|---|
| GET | `/proyectos/{project}/cierre` | `closing.index` | Ver. Condiciones y aprobación. |
| GET | `/proyectos/{project}/cierre/informe` | `closing.report` | Ver. Informe vigente y versiones. |
| POST | `/proyectos/{project}/cierre/informe` | `closing.report.store` | Escribir. Guarda una versión. |
| GET | `/proyectos/{project}/cierre/informe/{version}` | `closing.report.show` | Ver. |
| GET | `/proyectos/{project}/cierre/lecciones` | `closing.lessons` | Ver. Lecciones agrupadas. |
| POST | `/proyectos/{project}/cierre/lecciones` | `closing.lessons.store` | Escribir. Registra una lección durante el cierre. |
| POST | `/proyectos/{project}/cierre/lecciones/consolidacion` | `closing.lessons.confirm` | Escribir. |
| GET | `/lecciones` | `lessons.library` | Cualquier usuario activo. Filtros por dominio, categoría y texto. |

La aprobación del cierre usa la ruta existente `phases.approve`. Las acciones de escritura fuera de la fase de Cierre, o con el proyecto no Activo, responden 403.
