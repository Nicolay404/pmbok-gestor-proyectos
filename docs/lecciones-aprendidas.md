# Lecciones aprendidas

Registro continuo (PMBOK 7, dominio de Medición y principio de mejora continua). Cualquier persona puede añadir una entrada en el PR de su spec. Sirve para el informe de cierre (spec 009) y para el video final.

| Fecha | Spec | Qué pasó | Impacto | Qué haríamos distinto | Autor/a |
|---|---|---|---|---|---|
| 2026-12-06 | Preparación | Cada integrante usa un agente de IA distinto y cada agente lee instrucciones de un archivo distinto. | Riesgo de que los agentes apliquen reglas contradictorias. | Definir desde el inicio `AGENTS.md` como fuente única (ADR-001). | Nicolay |
| 2026-12-06 | Preparación | La numeración automática de Spec Kit solo ve las carpetas de la rama actual. | Dos personas especificando a la vez podían crear specs con el mismo número. | Fijar los números en el roadmap y pasar `SPECIFY_FEATURE_DIRECTORY` al especificar. | Nicolay |
| 2026-12-06 | Preparación | Gemini CLI fue reemplazado por Antigravity CLI, y la integración `agy` de Spec Kit choca con `codex` en `.agents/skills/`. | Spec Kit marca la instalación como insegura. | Revisar el diff de los archivos en conflicto antes de forzar; documentar por qué es aceptable (ADR-001). | Nicolay |
