# Contrato: página de estado

`GET /estado` · pública (sin sesión) · sin parámetros de entrada.

## Respuesta

| Situación | Código HTTP |
|---|---|
| Todos los componentes `up` | 200 |
| Algún componente `down` | 503 |

### HTML (por defecto)

- Título "Estado del sistema".
- Estado general con texto, icono y color del semáforo: "Operativo" (verde, check) o "Con fallas" (rojo, stop).
- Lista de componentes con su nombre en español ("Aplicación", "Base de datos") y su estado en texto ("Responde" o "No responde").
- Versión del sistema.
- Cumple WCAG 2.2 AA: contraste con los tokens de la guía, sin estados solo por color, encabezados en orden, `lang="es"`.

### JSON (`Accept: application/json`)

```json
{
  "overall": "operational",
  "components": [
    {"name": "app", "status": "up"},
    {"name": "database", "status": "up"}
  ],
  "version": "0.1.0",
  "checked_at": "2026-12-06T20:00:00Z"
}
```

## Garantías

- Nunca muestra excepciones, URI de conexión, nombres de servidor ni versiones de componentes.
- La comprobación de la base de datos espera como máximo 2 s.
