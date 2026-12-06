# Modelo de datos: Base técnica y pipeline de calidad

Esta spec **no crea colecciones ni índices en MongoDB**. Solo configura la conexión, que la página de estado verifica con el comando `ping`.

## Estructuras en memoria

### Estado del sistema (`SystemStatus`)

Valor que calcula `SystemStatusService::check()` en cada petición; no se persiste.

| Campo | Tipo | Regla |
|---|---|---|
| `overall` | `operational` \| `degraded` | `operational` solo si todos los componentes están `up`. |
| `components` | lista de `{name, status}` | `name` ∈ {`app`, `database`}; `status` ∈ {`up`, `down`}. |
| `version` | texto | Contenido del archivo `VERSION` (por ejemplo `0.1.0`). |
| `checked_at` | fecha y hora ISO 8601 | Momento de la comprobación. |

No se incluyen mensajes de error, nombres de servidor ni tiempos de respuesta (clarificación 2).

## Datos fuera de la aplicación

- **Ejecución de verificación** e **Informe del PR** (entidades de la spec) viven en GitHub Actions y en el PR. El formato del comentario está en [contracts/comentario-pr.md](contracts/comentario-pr.md).

## MongoDB

- Conexión `mongodb` con base de datos `pmbok` (variable `DB_DATABASE`) y URI en `DB_URI` (`.env.example`).
- Colecciones e índices: ninguno en esta spec. La spec 002 crea las primeras (usuarios y auditoría) y documenta qué se embebe, qué se referencia y sus índices.
