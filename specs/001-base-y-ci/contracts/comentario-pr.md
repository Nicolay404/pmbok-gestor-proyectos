# Contrato: comentario de calidad en el PR

Un único comentario por PR, identificado por la primera línea `<!-- informe-calidad -->`. Si existe, se edita; si no, se crea (FR-005). Se publica siempre, aunque fallen las verificaciones.

## Contenido

```markdown
<!-- informe-calidad -->
## Informe de calidad: ✅ Aprobado | ❌ No aprobado

Commit: `abc1234` · Duración: 6 min 12 s

| Verificación | Resultado |
|---|---|
| Formato (Pint) | ✅ Sin cambios |
| Análisis estático (Larastan) | ✅ Sin errores |
| Tests | ✅ 42 pasados · 0 fallidos · 1 omitido |
| Cobertura | 86,4 % |
| Quality Gate (SonarQube Cloud) | ✅ Superado · [ver detalle](enlace) |

<details><summary>Tests fallidos (3)</summary>

- `StatusPageTest > muestra 503 si la base de datos no responde`
- ...hasta 10 nombres, luego "y N más"
</details>

[Registro completo de la ejecución](enlace)
```

## Reglas

- Si una verificación no se ejecutó (fallo previo, tiempo agotado, falta de `SONAR_TOKEN`), su fila muestra ❌ y la causa ("No se ejecutó: tiempo agotado").
- Si no hay informe de cobertura, se muestra "No disponible" y el estado general es ❌.
- Si la cobertura total es menor al 80 %, la fila muestra ❌ con el porcentaje y "(mínimo 80 %)", y el estado general es ❌.
- El estado general es ✅ solo si todas las filas son ✅.
- Cada fila usa texto además del emoji, para no depender solo del color o del símbolo.
