## Spec

- **Spec:** NNN · nombre (carpeta `specs/NNN-nombre/`)
- **Responsable:** @usuario
- **Tipo de PR:** [ ] Especificación (spec, plan, tasks)  [ ] Implementación  [ ] Mantenimiento

## Qué cambia

<!-- Resumen breve. Enlaza las historias o tareas de tasks.md que cubre. -->

## Checklist antes de pedir revisión

- [ ] Ejecuté `python scripts/spec.py pre-pr` y mi rama incluye lo último de `main`.
- [ ] No quedan marcas `[NEEDS CLARIFICATION]` en la spec.
- [ ] `analyze` no reporta inconsistencias críticas (si es PR de implementación).
- [ ] Los tests nuevos se escribieron antes del código y pasan en local (`docker compose`).
- [ ] Cobertura de al menos 80 % en Services y Policies nuevas o cambiadas.
- [ ] Si cambió una decisión, actualicé `spec.md`, `plan.md`, `tasks.md` o el ADR correspondiente.
- [ ] Si toqué archivos compartidos (constitución, `AGENTS.md`, CI, rutas, layouts, `composer.json`), lo explico abajo.
- [ ] Actualicé `docs/equipo/responsables.md` con el estado de la spec.
- [ ] Sin secretos ni archivos `.env` en el commit.

## Archivos compartidos tocados

<!-- Ninguno, o lista y motivo. -->

## Cómo probarlo

<!-- Pasos para que quien revisa lo compruebe. -->
