# Contrato: endpoint `/metrics` de la aplicación

**Requisitos:** FR-001 a FR-004 | **Investigación:** R1, R3 y R5

## Petición

| Entorno | Dónde | Protección |
|---|---|---|
| Producción y PR (imagen `prod`) | `http://app:9180/metrics`, solo en la red interna de Compose (`expose`, nunca `ports`) | Puerto sin publicar + cabecera `Authorization: Bearer <METRICS_TOKEN>` |
| Desarrollo (`artisan serve`) | `http://app:8000/metrics` | Ninguna por defecto (`METRICS_TOKEN` vacío en `.env.example`); token si se define |
| Puerto público de la imagen `prod` (`:8080`) | `/metrics` | Responde **404** siempre |

- Método: `GET`. Registrada fuera del grupo `web`: sin sesión, sin cookies, sin CSRF y sin `auth`. La respuesta no lleva `Set-Cookie`.
- Prometheus recibe el token como secret de Compose en `/run/secrets/metrics_token` (`authorization.credentials_file`).
- Si `METRICS_TOKEN` no está vacío y la cabecera falta o no coincide (`hash_equals`): **403**.
- La propia petición a `/metrics` no se registra en las métricas.

## Respuesta

- `200`, `Content-Type: text/plain; version=0.0.4; charset=utf-8` (formato de exposición de Prometheus).
- Cuerpo con, al menos, la familia `pmbok_http_request_duration_seconds` (histograma) descrita en [data-model.md §1](../data-model.md):

```text
# HELP pmbok_http_request_duration_seconds Duración de las peticiones HTTP por ruta, método y código.
# TYPE pmbok_http_request_duration_seconds histogram
pmbok_http_request_duration_seconds_bucket{route="proyectos/{project}",method="GET",status="200",le="0.1"} 41
...
pmbok_http_request_duration_seconds_sum{route="proyectos/{project}",method="GET",status="200"} 3.82
pmbok_http_request_duration_seconds_count{route="proyectos/{project}",method="GET",status="200"} 45
```

- Si APCu no está disponible o falla la lectura: `200` con cuerpo vacío y un aviso en el log (el monitoreo marca "sin datos"; la aplicación no se cae).

## Garantías del middleware de registro

1. Mide desde que la petición entra en el kernel HTTP hasta que la respuesta está construida (`hrtime(true)`).
2. Registra también las respuestas de error generadas por el manejador de excepciones (5xx y 4xx).
3. Cualquier excepción al registrar se captura (`\Throwable`), se escribe un aviso en el log y la respuesta sigue igual (FR-004).
4. Coste añadido objetivo: menos de 1 ms por petición; tope verificable en SC-007 (5 ms en el p95).

## Tests que lo cubren (Pest)

- Petición a una ruta con parámetro: la etiqueta `route` es la plantilla, no la URL.
- Ruta inexistente: `route="unmatched"`, `status="404"`.
- Excepción en un controlador: se registra `status="500"`.
- Método no estándar: `method="OTHER"`.
- Fallo del almacenamiento: la petición responde igual y se escribe el aviso.
- `/metrics` con y sin token, y sin registrar la propia petición.
- El histograma incluye el bucket `le="1"` (lo usa la alerta de latencia).
