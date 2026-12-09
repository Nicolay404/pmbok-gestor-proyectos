# Contrato: sección "Monitoreo" del comentario del PR

**Requisitos:** FR-009 a FR-011 | **Amplía:** [specs/001-base-y-ci/contracts/comentario-pr.md](../../001-base-y-ci/contracts/comentario-pr.md)

## Entrada nueva de `buildReport(input)`

| Campo | Tipo | Origen |
|---|---|---|
| `monitoring` | objeto `monitoreo.json` o `null` | Artefacto `informe-monitoreo` (`null` si no existe) |
| `monitoringResult` | `success`, `failure`, `cancelled` o `skipped` | `needs.monitoreo.result` |
| `panelUrl` | texto o `null` | Salida `panel-url` del job `monitoreo` |

Todo lo demás del contrato de la 001 (marcador `<!-- informe-calidad -->`, comentario único que se edita, tabla de verificaciones, cobertura, Quality Gate) se mantiene.

## Sección que se añade (después de la tabla de verificaciones)

Medición correcta:

```markdown
### Monitoreo (prueba de carga de 60 s)

| Métrica | Valor |
|---|---|
| Latencia p95 | 182,4 ms |
| Tasa de errores | 0,0 % |
| Peticiones por segundo | 14,8 |
| Memoria máxima | 96,3 MB |

Captura del panel: [panel.png](<panelUrl>)
```

No se pudo medir:

```markdown
### Monitoreo

No se ejecutó: <reason>. Sin métricas en este commit.
```

## Reglas

1. Números con coma decimal y un decimal, igual que la cobertura de la 001.
2. Un valor `null` se muestra como **sin datos**, nunca como 0.
3. Sin captura: "Captura del panel: no disponible (<panel.reason>)". No afecta a la aprobación.
4. `monitoringResult = cancelled` y sin JSON: motivo "tiempo agotado".
5. Sin JSON y otro resultado: motivo "el job de monitoreo no generó resultados".
6. **Aprobación:** el informe queda "Aprobado" solo si, además de las condiciones de la 001, `monitoringResult = success` y `monitoring.status = ok`. Los **valores** de las métricas nunca cambian la aprobación (FR-011).
7. Las cifras son del commit indicado en la cabecera del comentario.

## Tests que lo cubren (`node:test`, en `informe-pr.test.cjs`)

- Las cuatro métricas aparecen con su unidad y coma decimal.
- `null` → "sin datos"; `0` → "0,0 %".
- p95 de 5000 ms o errores del 50 % → sigue "Aprobado" si el resto pasa.
- Sin JSON, `status = error` o `cancelled` → "No aprobado" con el motivo correcto.
- Con y sin `panelUrl`.
- Se mantiene el marcador y se edita el comentario existente.
