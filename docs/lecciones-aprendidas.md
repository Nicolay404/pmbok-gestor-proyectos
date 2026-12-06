# Lecciones aprendidas

Registro continuo (PMBOK 7, dominio de Medición y principio de mejora continua). Cualquier persona puede añadir una entrada en el PR de su spec. Sirve para el informe de cierre (spec 009) y para el video final.

| Fecha | Spec | Qué pasó | Impacto | Qué haríamos distinto | Autor/a |
|---|---|---|---|---|---|
| 2026-12-06 | Preparación | Cada integrante usa un agente de IA distinto y cada agente lee instrucciones de un archivo distinto. | Riesgo de que los agentes apliquen reglas contradictorias. | Definir desde el inicio `AGENTS.md` como fuente única (ADR-001). | Nicolay |
| 2026-12-06 | Preparación | La numeración automática de Spec Kit solo ve las carpetas de la rama actual. | Dos personas especificando a la vez podían crear specs con el mismo número. | Fijar los números en el roadmap y pasar `SPECIFY_FEATURE_DIRECTORY` al especificar. | Nicolay |
| 2026-12-06 | Preparación | Gemini CLI fue reemplazado por Antigravity CLI, y la integración `agy` de Spec Kit choca con `codex` en `.agents/skills/`. | Spec Kit marca la instalación como insegura. | Revisar el diff de los archivos en conflicto antes de forzar; documentar por qué es aceptable (ADR-001). | Nicolay |
| 2026-12-06 | 000 | La rama base del equipo nunca se subió a GitHub y la rama de la constitución se creó desde un `main` que no tenía Spec Kit. | La skill `speckit-constitution` no existía en la rama y el primer PR mezclaba la base con la constitución. | Integrar la base en `main` antes de iniciar cualquier spec y comprobar con `git log origin/main` que está. | Nicolay |
| 2026-12-06 | 000 | En el fork, el workflow "Flujo de equipo" no se ejecutó en el PR que lo añadía, porque aún no existía en `main`. | El PR de la base se fusionó sin checks (validado en local con `agents_sync.py --check`). | Esperar ese caso en el primer PR que añade CI y validar en local; desde entonces los checks corren en cada PR. | Nicolay |
| 2026-12-06 | 000 | Los PR #2 y #3 se fusionaron con merge commit y sin una aprobación registrada en GitHub, antes de activar la protección de `main`. | Entraron a `main` commits con trailers de coautor de IA que no se pueden quitar sin reescribir historial. | Activar la protección de `main` (1 aprobación, checks strict) antes del primer PR, y escribir los commits sin atribución desde el inicio (regla 7 de Git). | Nicolay |
