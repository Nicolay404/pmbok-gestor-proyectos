# Evidencia del bloqueo del pipeline (T028, SC-003 y SC-006)

Capturada el 2026-12-06 con `gh`. Los PR de prueba se cerraron sin fusionar y sus ramas se borraron.

## PR #6: caso que cumple todo (esta spec)

- Checks: `verificaciones` en verde y Quality Gate superado (100 % de cobertura en código nuevo).
- Estado de integración: habilitada con una aprobación.
- Enlace: https://github.com/Nicolay404/pmbok-gestor-proyectos/pull/6

## PR #7: código nuevo sin tests (Quality Gate no superado)

- Enlace: https://github.com/Nicolay404/pmbok-gestor-proyectos/pull/7
- Estado de integración: **BLOCKED** (el botón de integrar queda bloqueado).

### Checks

```text
Artefactos de la spec y AGENTS.md	fail
La rama incluye lo último de main	pass
SonarCloud Code Analysis	fail
informe	pass
verificaciones	fail
```

### Comentario del pipeline

> <!-- informe-calidad -->
> ## Informe de calidad: ❌ No aprobado
> 
> Commit: `5bf4beb`
> 
> | Verificación | Resultado |
> |---|---|
> | Formato (Pint) | ✅ Sin cambios |
> | Análisis estático (Larastan) | ✅ Sin errores |
> | Tests | ✅ 12 pasados · 0 fallidos · 0 omitidos |
> | Cobertura | ✅ 14,6 % |
> | Quality Gate (SonarQube Cloud) | ❌ No superado o análisis no completado · [ver detalle](https://sonarcloud.io/dashboard?id=Nicolay404_pmbok-gestor-proyectos&pullRequest=7) |
> 
> [Registro completo de la ejecución](https://github.com/Nicolay404/pmbok-gestor-proyectos/actions/runs/47698638474)

## PR #8: un test falla

- Enlace: https://github.com/Nicolay404/pmbok-gestor-proyectos/pull/8
- Estado de integración: **BLOCKED** (el botón de integrar queda bloqueado).

### Checks

```text
Artefactos de la spec y AGENTS.md	fail
La rama incluye lo último de main	pass
informe	pass
verificaciones	fail
```

### Comentario del pipeline

> <!-- informe-calidad -->
> ## Informe de calidad: ❌ No aprobado
> 
> Commit: `8bb6952`
> 
> | Verificación | Resultado |
> |---|---|
> | Formato (Pint) | ✅ Sin cambios |
> | Análisis estático (Larastan) | ✅ Sin errores |
> | Tests | ❌ 12 pasados · 1 fallido · 0 omitidos |
> | Cobertura | ✅ 87,5 % |
> | Quality Gate (SonarQube Cloud) | ❌ No se ejecutó: una verificación anterior falló |
> 
> <details><summary>Tests fallidos (1)</summary>
> 
> - `FalloDeDemostracionTest > it falla a propósito para demostrar el bloqueo del PR (PR de prueba)`
> 
> </details>
> 
> [Registro completo de la ejecución](https://github.com/Nicolay404/pmbok-gestor-proyectos/actions/runs/47698642402)

Nota sobre el PR #7: la fila de cobertura mostró "✅ 14,6 %" porque entonces el comentario no comparaba contra el mínimo; se corrigió después (ahora muestra ❌ bajo 80 %) y el bloqueo ya lo producía el Quality Gate.

Nota: el check "Artefactos de la spec y AGENTS.md" falla en los PR de prueba solo porque sus ramas no son de una spec (`prueba/...`); no forma parte de la evidencia.
